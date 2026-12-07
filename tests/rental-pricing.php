<?php
declare(strict_types=1);
foreach(['RentalPeriod','RentalPricing'] as $class)require dirname(__DIR__).'/app/Core/'.$class.'.php';
use App\Core\RentalPricing as P;
use App\Core\RentalPeriod;
$tz=new DateTimeZone('Europe/Istanbul');
$period=static fn(string $a,string $b)=>new RentalPeriod(new DateTimeImmutable($a,$tz),new DateTimeImmutable($b,$tz));
$assert=static function(bool $ok):void{if(!$ok)throw new RuntimeException('Pricing assertion failed');};
$default=P::defaults();
$assert(P::quote($period('2027-01-04 10:00','2027-01-05 11:00'),10000,'TRY',$default,0,0)['total']===20000);
$r=P::parse(['weekly'=>'500','monthly'=>'1800','weekend'=>'150','min_days'=>'2','max_days'=>'60','km_per_day'=>'100','extra_km'=>'3.50','discount'=>'10','tax'=>'20','delivery_flat'=>'50','delivery_per_km'=>'2','seasons'=>'2027-01-05 | 2027-01-05 | 200']);
$q=P::quote($period('2027-01-04 10:00','2027-01-11 10:00'),10000,'TRY',$r,5,10);
$assert($q['days']===7&&$q['included_km']===700&&$q['extra_km_rate']===350);
$assert($q['lines'][1]['source']==='season'&&$q['lines'][5]['source']==='weekend');
$assert($q['subtotal']===78571&&$q['discount']===7857&&$q['delivery']===13000&&$q['tax']===16743&&$q['total']===100457);
$r=P::parse(['monthly'=>'1800','weekly'=>'500']);$q=P::quote($period('2027-01-04','2027-02-11'),10000,'TRY',$r,0,0);$assert($q['days']===38&&$q['total']===240000);
try{P::parse(['seasons'=>"2027-01-01 | 2027-01-05 | 100\n2027-01-05 | 2027-01-06 | 100"]);throw new RuntimeException('Overlapping season accepted');}catch(InvalidArgumentException $e){}
try{P::quote($period('2027-01-04','2027-01-05'),10000,'TRY',P::parse(['min_days'=>'2']),0,0);throw new RuntimeException('Short rental accepted');}catch(DomainException $e){}
echo "Pricing calculations passed\n";
