<?php
declare(strict_types=1);
foreach(['RentalPricing','RentalQuoteStore','DeliveryRadius','DeliveryPolicy','RentalPeriod','RentalAvailability','VehicleReservationService','VehicleCatalog'] as $class)require dirname(__DIR__).'/app/Core/'.$class.'.php';
use App\Core\RentalAvailability;
use App\Core\VehicleReservationService;
use App\Core\VehicleCatalog;
$pdo=new PDO('mysql:host=127.0.0.1;dbname=rental_test','root',getenv('MYSQL_PWD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$check=static function(bool $ok):void{if(!$ok)throw new RuntimeException('Rental reservation contract failed');};
$pdo->exec("INSERT INTO users(username,email,password_hash,role,status,created_at) VALUES ('Rental test','rental-test@example.invalid','disabled','customer','active',NOW())");$customer=(int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO vehicle_models(make,model,model_year,segment,transmission,fuel_type,seats,daily_rate,status) VALUES ('Allocation','Test',2026,'economy','automatic','petrol',5,1250.50,'published')");$model=(int)$pdo->lastInsertId();
$s=$pdo->prepare("INSERT INTO fleet_units(vehicle_model_id,registration_plate) VALUES (?,?)");$s->execute([$model,'ALLOC-1']);$unit1=(int)$pdo->lastInsertId();$s->execute([$model,'ALLOC-2']);$unit2=(int)$pdo->lastInsertId();
$day=(new DateTimeImmutable('+2 days',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
$period=RentalAvailability::period($day.'T10:00',$day.'T12:00');
$service=new VehicleReservationService($pdo);
$one=$service->hold($customer,$model,$period,str_repeat('a',32),['label'=>'Test address','lat'=>38.4,'lon'=>27.1],['label'=>'Test address','lat'=>38.4,'lon'=>27.1]);
$check((int)$one['fleet_unit_id']===$unit1&&(float)$one['total']===1250.50);
$check($service->hold($customer,$model,$period,str_repeat('a',32),['label'=>'Test address','lat'=>38.4,'lon'=>27.1],['label'=>'Test address','lat'=>38.4,'lon'=>27.1])['reference']===$one['reference']);
$two=$service->hold($customer,$model,$period,str_repeat('b',32),['label'=>'Test address','lat'=>38.4,'lon'=>27.1],['label'=>'Test address','lat'=>38.4,'lon'=>27.1]);$check((int)$two['fleet_unit_id']===$unit2);
try{$service->hold($customer,$model,$period,str_repeat('c',32),['label'=>'Test address','lat'=>38.4,'lon'=>27.1],['label'=>'Test address','lat'=>38.4,'lon'=>27.1]);throw new RuntimeException('Double booking accepted');}catch(DomainException $e){}
$catalog=new VehicleCatalog($pdo);$filters=VehicleCatalog::filters(['q'=>'Allocation Test','check_in'=>$day,'check_out'=>$day,'pickup_time'=>'10:00','return_time'=>'12:00']);
$check($catalog->search($filters)['total']===0);
$next=RentalAvailability::period($day.'T12:00',$day.'T14:00');$check((int)$service->hold($customer,$model,$next,str_repeat('d',32),['label'=>'Test address','lat'=>38.4,'lon'=>27.1],['label'=>'Test address','lat'=>38.4,'lon'=>27.1])['fleet_unit_id']===$unit1);
$pdo->prepare('UPDATE vehicle_reservations SET expires_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE) WHERE reference=?')->execute([$one['reference']]);
$check($service->find($customer,$one['reference'])['effective_status']==='expired');
$three=$service->hold($customer,$model,$period,str_repeat('e',32),['label'=>'Test address','lat'=>38.4,'lon'=>27.1],['label'=>'Test address','lat'=>38.4,'lon'=>27.1]);$check((int)$three['fleet_unit_id']===$unit1);
$service->cancelHold($customer,$three['reference']);$check($catalog->search($filters)['total']===1);
try{$service->find($customer+1,$one['reference']);throw new RuntimeException('Foreign reservation exposed');}catch(DomainException $e){}
echo "Vehicle reservation integration passed\n";
