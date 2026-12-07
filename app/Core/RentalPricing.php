<?php
declare(strict_types=1);
namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;

final class RentalPricing
{
    public const MAX_CENTS=99999999999999;

    public static function cents(string $value): int
    {
        if(!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$value))throw new InvalidArgumentException('Invalid monetary amount.');
        [$whole,$fraction]=array_pad(explode('.',$value,2),2,'');
        return (int)$whole*100+(int)str_pad($fraction,2,'0');
    }

    public static function money(int $cents): string
    {
        return intdiv($cents,100).'.'.str_pad((string)($cents%100),2,'0',STR_PAD_LEFT);
    }

    public static function defaults(): array
    {
        return ['weekly'=>null,'monthly'=>null,'weekend'=>null,'min_days'=>1,'max_days'=>365,'km_per_day'=>0,'extra_km'=>0,'discount_bp'=>0,'tax_bp'=>0,'delivery_flat'=>0,'delivery_per_km'=>0,'seasons'=>[]];
    }

    public static function parse(array $input): array
    {
        $r=self::defaults();
        foreach(['weekly','monthly','weekend','extra_km','delivery_flat','delivery_per_km'] as $k){
            $v=$input[$k]??'';
            if(!is_string($v))throw new InvalidArgumentException('Invalid price field.');
            $r[$k]=$v===''?(in_array($k,['weekly','monthly','weekend'],true)?null:0):self::cents($v);
            if(in_array($k,['weekly','monthly','weekend'],true)&&$r[$k]===0)throw new InvalidArgumentException('Optional rates must be positive.');
        }
        foreach(['min_days'=>[1,365],'max_days'=>[1,365],'km_per_day'=>[0,100000]] as $k=>[$min,$max]){
            $n=filter_var($input[$k]??$r[$k],FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
            if($n===false)throw new InvalidArgumentException('Invalid rental limit.');
            $r[$k]=$n;
        }
        if($r['max_days']<$r['min_days'])throw new InvalidArgumentException('Maximum days cannot be below minimum days.');
        foreach(['discount_bp'=>'discount','tax_bp'=>'tax'] as $key=>$field){
            $value=$input[$field]??'0';
            if(!is_string($value))throw new InvalidArgumentException('Invalid percentage.');
            $bp=self::cents($value);
            if($bp>10000)throw new InvalidArgumentException('Percentage must be between 0 and 100.');
            $r[$key]=$bp;
        }
        $raw=$input['seasons']??'';
        if(!is_string($raw)||strlen($raw)>10000)throw new InvalidArgumentException('Invalid seasonal rates.');
        foreach(preg_split('/\R/',trim($raw),-1,PREG_SPLIT_NO_EMPTY) as $line){
            if(count($r['seasons'])>=100)throw new InvalidArgumentException('Maximum 100 seasons.');
            $parts=array_map('trim',explode('|',$line));
            if(count($parts)!==3)throw new InvalidArgumentException('Season format: YYYY-MM-DD | YYYY-MM-DD | daily price.');
            [$from,$to,$price]=$parts;
            foreach([$from,$to] as $date){
                $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
                if(!$d||$d->format('Y-m-d')!==$date)throw new InvalidArgumentException('Invalid season date.');
            }
            if($to<$from||self::cents($price)<=0)throw new InvalidArgumentException('Invalid season range or rate.');
            foreach($r['seasons'] as $existing)if($from<=$existing['to']&&$to>=$existing['from'])throw new InvalidArgumentException('Season dates must not overlap.');
            $r['seasons'][]=['from'=>$from,'to'=>$to,'rate'=>self::cents($price)];
        }
        usort($r['seasons'],static fn($a,$b)=>strcmp($a['from'],$b['from']));
        return $r;
    }

    private static function percent(int $cents,int $bp): int
    {
        return intdiv($cents*$bp+5000,10000);
    }

    /** Thirty-day and seven-day packages are distributed over their constituent days.
     * Seasonal prices override weekend prices, which override package/daily rates. */
    public static function quote(RentalPeriod $period,int $daily,string $currency,array $rules,float $pickupKm,float $returnKm,?array $coupon=null): array
    {
        $days=$period->billableDays();
        if($daily<=0||!preg_match('/^[A-Z]{3}$/D',$currency))throw new DomainException('Invalid vehicle rate or currency.');
        if($days<$rules['min_days']||$days>$rules['max_days'])throw new DomainException('Rental duration is outside the allowed limits.');
        $start=$period->pickup->setTimezone(new DateTimeZone('Europe/Istanbul'));
        $base=[];$left=$days;
        foreach([30=>'monthly',7=>'weekly',1=>null] as $size=>$key){
            $rate=$key===null?$daily:$rules[$key];
            if($rate===null)continue;
            while($left>=$size){
                for($i=0;$i<$size;$i++)$base[]=['rate'=>intdiv($rate*($i+1),$size)-intdiv($rate*$i,$size),'source'=>$key??'daily'];
                $left-=$size;
            }
        }
        $lines=[];$subtotal=0;
        foreach($base as $i=>$slot){
            $date=$start->modify('+'.$i.' days');$day=$date->format('Y-m-d');
            if($rules['weekend']!==null&&(int)$date->format('N')>=6)$slot=['rate'=>$rules['weekend'],'source'=>'weekend'];
            foreach($rules['seasons'] as $season)if($day>=$season['from']&&$day<=$season['to']){$slot=['rate'=>$season['rate'],'source'=>'season'];break;}
            $subtotal+=$slot['rate'];$lines[]=['date'=>$day,'amount'=>$slot['rate'],'source'=>$slot['source']];
        }
        foreach([$pickupKm,$returnKm] as $km)if(!is_finite($km)||$km<0||$km>20100)throw new InvalidArgumentException('Invalid delivery distance.');
        $delivery=2*$rules['delivery_flat']+(int)round(($pickupKm+$returnKm)*$rules['delivery_per_km'],0,PHP_ROUND_HALF_UP);
        if($subtotal+$delivery>self::MAX_CENTS)throw new DomainException('Rental total exceeds supported limit.');
        $discount=self::percent($subtotal,$rules['discount_bp']);
        $couponDiscount=$coupon===null?0:self::percent($subtotal-$discount,$coupon['discount_bp']);
        $tax=self::percent($subtotal-$discount-$couponDiscount+$delivery,$rules['tax_bp']);
        $total=$subtotal-$discount-$couponDiscount+$delivery+$tax;
        if($total>self::MAX_CENTS)throw new DomainException('Rental total exceeds supported limit.');
        return ['version'=>1,'currency'=>$currency,'daily'=>$daily,'rules'=>$rules,'days'=>$days,'pickup'=>$start->format('Y-m-d H:i:s'),'return'=>$period->return->setTimezone(new DateTimeZone('Europe/Istanbul'))->format('Y-m-d H:i:s'),'pickup_km'=>$pickupKm,'return_km'=>$returnKm,'lines'=>$lines,'subtotal'=>$subtotal,'discount'=>$discount,'coupon'=>$coupon,'coupon_discount'=>$couponDiscount,'delivery'=>$delivery,'tax'=>$tax,'total'=>$total,'included_km'=>$rules['km_per_day']===0?null:$days*$rules['km_per_day'],'extra_km_rate'=>$rules['extra_km']];
    }
}
