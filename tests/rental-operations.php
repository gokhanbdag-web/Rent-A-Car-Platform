<?php
declare(strict_types=1);
foreach(['RentalPricing','RentalQuoteStore','DeliveryRadius','DeliveryPolicy','RentalPeriod','RentalAvailability','VehicleReservationService','RentalOperations','VehicleCatalog'] as $class)require dirname(__DIR__).'/app/Core/'.$class.'.php';
use App\Core\RentalAvailability;
use App\Core\VehicleReservationService;
use App\Core\RentalOperations;
use App\Core\VehicleCatalog;
$pdo=new PDO('mysql:host=127.0.0.1;dbname=rental_test','root',getenv('MYSQL_PWD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$ok=static function(bool $v):void{if(!$v)throw new RuntimeException('Rental operations contract failed');};
$pdo->exec("INSERT INTO users(username,email,password_hash,role,status,created_at) VALUES ('Ops test','ops-test@example.invalid','disabled','customer','active',NOW())");$customer=(int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO vehicle_models(make,model,model_year,segment,transmission,fuel_type,seats,daily_rate,status) VALUES ('Operations','Test',2026,'economy','automatic','petrol',5,100.25,'published')");$model=(int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO fleet_units(vehicle_model_id,registration_plate) VALUES (?,'OPS-1')")->execute([$model]);$unit=(int)$pdo->lastInsertId();
$day=(new DateTimeImmutable('+3 days',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
$period=static fn(string $a,string $b)=>RentalAvailability::period($day.'T'.$a,$day.'T'.$b);
$service=new VehicleReservationService($pdo);$ops=new RentalOperations($pdo);
$r=$service->hold($customer,$model,$period('10:00','12:00'),str_repeat('f',32),['label'=>'Test address','lat'=>38.4,'lon'=>27.1],['label'=>'Test address','lat'=>38.4,'lon'=>27.1]);
$ops->confirm($r['reference']);$ok($service->find($customer,$r['reference'])['effective_status']==='confirmed');
try{$ops->block($model,$unit,$period('11:00','13:00'),'Service');throw new RuntimeException('Overlapping maintenance accepted');}catch(DomainException $e){}
$block=$ops->block($model,$unit,$period('12:00','14:00'),'Service');
try{$ops->extend($r['reference'],$day.'T13:00');throw new RuntimeException('Overlapping extension accepted');}catch(DomainException $e){}
try{$service->hold($customer,$model,$period('12:00','13:00'),bin2hex(random_bytes(16)),['label'=>'Test address','lat'=>38.4,'lon'=>27.1],['label'=>'Test address','lat'=>38.4,'lon'=>27.1]);throw new RuntimeException('Maintenance reservation accepted');}catch(DomainException $e){}
$catalog=new VehicleCatalog($pdo);$filter=VehicleCatalog::filters(['q'=>'Operations Test','check_in'=>$day,'check_out'=>$day,'pickup_time'=>'12:00','return_time'=>'13:00']);$ok($catalog->search($filter)['total']===0);
$ops->removeBlock($block);$ops->extend($r['reference'],$day.'T13:00');$ok($service->find($customer,$r['reference'])['return_at']===$day.' 13:00:00');
$ops->cancel($r['reference']);$ok($catalog->search($filter)['total']===1);
echo "Rental operations passed\n";
