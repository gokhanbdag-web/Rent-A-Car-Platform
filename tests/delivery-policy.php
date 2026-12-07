<?php
declare(strict_types=1);
foreach(['DeliveryRadius','DeliveryPolicy','PhotonAddressSearch','RentalPeriod','RentalAvailability'] as $class)require dirname(__DIR__).'/app/Core/'.$class.'.php';
use App\Core\DeliveryPolicy;
use App\Core\PhotonAddressSearch;
use App\Core\RentalAvailability;
$pdo=new PDO('mysql:host=127.0.0.1;dbname=rental_test','root',getenv('MYSQL_PWD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$p=new DeliveryPolicy($pdo);$a=['label'=>'Test address','lat'=>38.4,'lon'=>27.1];$hours=DeliveryPolicy::defaultHours();
$day=(new DateTimeImmutable('+2 days',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
$period=RentalAvailability::period($day.'T10:00',$day.'T12:00');
$pdo->beginTransaction();
try{$p->validate(0,$period,$a);throw new RuntimeException('Missing policy accepted');}catch(DomainException $e){}finally{$pdo->rollBack();}
$p->save(0,$a,'20',$hours,[]);
$pdo->beginTransaction();
try{
 if(!$p->validate(0,$period,$a))throw new RuntimeException('Inside address rejected');
 try{$p->validate(0,$period,['label'=>'Far','lat'=>39.0,'lon'=>27.1]);throw new RuntimeException('Outside address accepted');}catch(DomainException $e){}
 try{$p->validate(0,$period,[]);throw new RuntimeException('Missing coordinates accepted');}catch(InvalidArgumentException $e){}
}finally{$pdo->rollBack();}
$p->save(0,$a,'unlimited',$hours,[$day]);
$pdo->beginTransaction();
try{$p->validate(0,$period,$a);throw new RuntimeException('Holiday accepted');}catch(DomainException $e){}finally{$pdo->rollBack();}
$hours[(int)$period->pickup->format('N')-1]=['open'=>'11:00','close'=>'18:00','closed'=>false];
$p->save(0,$a,'20',$hours,[]);
$pdo->beginTransaction();
try{$p->validate(0,$period,$a);throw new RuntimeException('Closed hours accepted');}catch(DomainException $e){}finally{$pdo->rollBack();}
$items=PhotonAddressSearch::parse(['features'=>[['geometry'=>['type'=>'Point','coordinates'=>[27.1,38.4]],'properties'=>['street'=>'Test street','city'=>'Izmir']]]]);
if(count($items)!==1||$items[0]['lat']!==38.4)throw new RuntimeException('Photon parse failed');
$_SESSION=[];$token=PhotonAddressSearch::issue($items[0]);if(PhotonAddressSearch::resolve($token)!==$items[0])throw new RuntimeException('Address token failed');
try{PhotonAddressSearch::resolve(str_repeat('a',32));throw new RuntimeException('Forged token accepted');}catch(InvalidArgumentException $e){}
// Fixture for later reservation integration tests.
$p->save(0,$a,'unlimited',DeliveryPolicy::defaultHours(),[]);
echo "Delivery radius, address token and schedule tests passed\n";
