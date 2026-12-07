<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;

final class DeliveryPolicy
{
    public function __construct(private PDO $pdo) {}

    public static function address(array $data): array
    {
        $label=$data['label']??null;$lat=$data['lat']??null;$lon=$data['lon']??null;
        if(!is_string($label)||trim($label)===''||mb_strlen($label)>500||!is_numeric($lat)||!is_numeric($lon))throw new InvalidArgumentException('Select a valid address.');
        $lat=(float)$lat;$lon=(float)$lon;
        DeliveryRadius::distanceKm($lat,$lon,$lat,$lon);
        return ['label'=>trim($label),'lat'=>round($lat,7),'lon'=>round($lon,7)];
    }

    public function get(int $owner,bool $lock=false): ?array
    {
        $s=$this->pdo->prepare('SELECT * FROM rental_delivery_policies WHERE owner_id=?'.($lock?' FOR UPDATE':''));
        $s->execute([$owner]);$row=$s->fetch(PDO::FETCH_ASSOC);
        if(!$row)return null;
        $row['weekly_hours']=json_decode($row['weekly_hours'],true,512,JSON_THROW_ON_ERROR);
        $row['holidays']=json_decode($row['holidays'],true,512,JSON_THROW_ON_ERROR);
        return $row;
    }

    /** Vendor scope is derived exclusively from the authenticated account and installation mode. */
    public function vendorOwner(int $userId): int
    {
        if($this->pdo->query("SELECT setting_value FROM settings WHERE setting_key='app.mode'")->fetchColumn()!=='multi_vendor')throw new DomainException('Marketplace mode required.');
        $s=$this->pdo->prepare("SELECT id FROM vendors WHERE user_id=? AND status='approved'");
        $s->execute([$userId]);$owner=(int)$s->fetchColumn();
        if(!$owner)throw new DomainException('Approved rental partner required.');
        return $owner;
    }

    public static function defaultHours(): array
    {
        return array_fill(0,7,['open'=>'00:00','close'=>'24:00','closed'=>false]);
    }

    public function save(int $owner,array $address,string $radius,array $hours,array $holidays): void
    {
        if($owner<0)throw new InvalidArgumentException('Invalid company.');
        if($owner>0){$s=$this->pdo->prepare('SELECT id FROM vendors WHERE id=?');$s->execute([$owner]);if(!$s->fetchColumn())throw new InvalidArgumentException('Unknown company.');}
        $address=self::address($address);
        if(!in_array($radius,['20','30','40','unlimited'],true))throw new InvalidArgumentException('Choose a delivery radius.');
        $clean=[];
        for($i=0;$i<7;$i++){
            $day=$hours[$i]??null;
            if(!is_array($day))throw new InvalidArgumentException('Set all seven working days.');
            $closed=($day['closed']??false)===true||($day['closed']??null)==='1';
            $open=$day['open']??'';$close=$day['close']??'';
            if(!is_string($open)||!is_string($close)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$open)||!preg_match('/^(?:(?:[01]\d|2[0-3]):[0-5]\d|24:00)$/D',$close)||(!$closed&&$close<=$open))throw new InvalidArgumentException('Invalid working hours. Overnight hours must be split across days.');
            $clean[]=['open'=>$open,'close'=>$close,'closed'=>$closed];
        }
        $dates=[];
        if(count($holidays)>366)throw new InvalidArgumentException('Too many holiday dates.');
        foreach($holidays as $date){
            if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date))throw new InvalidArgumentException('Use YYYY-MM-DD holiday dates.');
            $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
            if(!$d||$d->format('Y-m-d')!==$date)throw new InvalidArgumentException('Invalid holiday date.');
            $dates[$date]=$date;
        }
        $s=$this->pdo->prepare('INSERT INTO rental_delivery_policies(owner_id,address,latitude,longitude,radius_km,weekly_hours,holidays,updated_at) VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE address=VALUES(address),latitude=VALUES(latitude),longitude=VALUES(longitude),radius_km=VALUES(radius_km),weekly_hours=VALUES(weekly_hours),holidays=VALUES(holidays),updated_at=UTC_TIMESTAMP()');
        $s->execute([$owner,$address['label'],$address['lat'],$address['lon'],$radius==='unlimited'?null:(int)$radius,json_encode($clean,JSON_THROW_ON_ERROR),json_encode(array_values($dates),JSON_THROW_ON_ERROR)]);
    }

    public static function distance(array $policy,array $address): array
    {
        $address=self::address($address);
        $distance=DeliveryRadius::distanceKm((float)$policy['latitude'],(float)$policy['longitude'],$address['lat'],$address['lon']);
        return ['distance'=>$distance,'allowed'=>$policy['radius_km']===null||$distance<=(float)$policy['radius_km']];
    }

    public static function assertTime(array $policy,DateTimeImmutable $time): void
    {
        $time=$time->setTimezone(new DateTimeZone('Europe/Istanbul'));
        $hours=$policy['weekly_hours'][(int)$time->format('N')-1]??null;
        $clock=$time->format('H:i:s');
        if(in_array($time->format('Y-m-d'),$policy['holidays'],true)||!$hours||$hours['closed']||$clock<$hours['open'].':00'||$clock>=$hours['close'].':00')throw new DomainException('Pickup or return is outside working hours or on a holiday.');
    }

    public function validate(int $owner,RentalPeriod $period,array $address): array
    {
        $policy=$this->get($owner,true);
        if(!$policy)throw new DomainException('Delivery settings have not been configured for this company.');
        return self::validateAddress($policy,$period,$address);
    }

    private static function validateAddress(array $policy,RentalPeriod $period,array $address): array
    {
        $address=self::address($address);
        $distance=self::distance($policy,$address);
        if(!$distance['allowed'])throw new DomainException('Delivery or return address is outside the allowed radius.');
        self::assertTime($policy,$period->pickup);
        self::assertTime($policy,$period->return);
        return ['address'=>$address,'policy'=>$policy,'distance'=>$distance['distance']];
    }

    public function validatePair(int $owner,RentalPeriod $period,array $pickup,array $return): array
    {
        $policy=$this->get($owner,true);
        if(!$policy)throw new DomainException('Delivery settings have not been configured for this company.');
        return ['pickup'=>self::validateAddress($policy,$period,$pickup),'return'=>self::validateAddress($policy,$period,$return)];
    }

    public function savedPair(int $reservationId): array
    {
        $result=[];
        foreach(['pickup'=>'rental_delivery_addresses','return'=>'rental_return_addresses'] as $key=>$table){
            $s=$this->pdo->prepare('SELECT address AS label,latitude AS lat,longitude AS lon FROM '.$table.' WHERE reservation_id=? FOR UPDATE');
            $s->execute([$reservationId]);$row=$s->fetch(PDO::FETCH_ASSOC);
            if(!$row)throw new DomainException('Both delivery addresses are required. Create a new reservation.');
            $result[$key]=self::address($row);
        }
        return $result;
    }

    public function revalidate(int $owner,array $reservation): void
    {
        $tz=new DateTimeZone('Europe/Istanbul');
        $period=new RentalPeriod(new DateTimeImmutable($reservation['pickup_at'],$tz),new DateTimeImmutable($reservation['return_at'],$tz));
        $pair=$this->savedPair((int)$reservation['id']);
        $this->validatePair($owner,$period,$pair['pickup'],$pair['return']);
    }

    public function recordPair(int $reservationId,array $pair): void
    {
        $this->record($reservationId,$pair['pickup']);
        $a=$pair['return']['address'];$p=$pair['return']['policy'];
        $s=$this->pdo->prepare('INSERT INTO rental_return_addresses(reservation_id,address,latitude,longitude,distance_km,origin_address,radius_km) VALUES (?,?,?,?,?,?,?)');
        $s->execute([$reservationId,$a['label'],$a['lat'],$a['lon'],round($pair['return']['distance'],4),$p['address'],$p['radius_km']]);

    }

    public function record(int $reservationId,array $delivery): void
    {
        $a=$delivery['address'];$p=$delivery['policy'];
        $s=$this->pdo->prepare('INSERT INTO rental_delivery_addresses(reservation_id,address,latitude,longitude,distance_km,origin_address,radius_km) VALUES (?,?,?,?,?,?,?)');
        $s->execute([$reservationId,$a['label'],$a['lat'],$a['lon'],round($delivery['distance'],4),$p['address'],$p['radius_km']]);
    }
}
