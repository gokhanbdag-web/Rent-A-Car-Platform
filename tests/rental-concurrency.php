<?php
declare(strict_types=1);
foreach(['RentalPricing','RentalQuoteStore','DeliveryRadius','DeliveryPolicy','RentalPeriod','RentalAvailability','VehicleReservationService'] as $class)require dirname(__DIR__).'/app/Core/'.$class.'.php';
use App\Core\RentalAvailability;
use App\Core\VehicleReservationService;
function connection():PDO{return new PDO('mysql:host=127.0.0.1;dbname=rental_test','root',getenv('MYSQL_PWD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);}
if(($argv[1]??'')==='worker'){
    [$unused,$mode,$customer,$model,$day,$key,$gate]=$argv;
    $pdo=connection();$pdo->exec('SET SESSION innodb_lock_wait_timeout=15');
    file_put_contents($gate.'.'.$key,'ready');
    $deadline=microtime(true)+10;
    while(!is_file($gate)){if(microtime(true)>$deadline)exit(3);usleep(10000);}
    try{$r=(new VehicleReservationService($pdo))->hold((int)$customer,(int)$model,RentalAvailability::period($day.'T10:00',$day.'T12:00'),$key,['label'=>'Test address','lat'=>38.4,'lon'=>27.1],['label'=>'Test address','lat'=>38.4,'lon'=>27.1]);echo json_encode(['result'=>'held','unit'=>(int)$r['fleet_unit_id']]);}
    catch(DomainException $e){if($e->getMessage()!=='No fleet unit is available for these times.')throw $e;echo json_encode(['result'=>'unavailable']);}
    exit;
}
$pdo=connection();$customers=[];
for($i=0;$i<4;$i++){$s=$pdo->prepare("INSERT INTO users(username,email,password_hash,role,status,created_at) VALUES (?,?,'disabled','customer','active',NOW())");$s->execute(['Race '.$i,'race-'.$i.'@example.invalid']);$customers[]=(int)$pdo->lastInsertId();}
$pdo->exec("INSERT INTO vehicle_models(make,model,model_year,segment,transmission,fuel_type,seats,daily_rate,status) VALUES ('Race','Test',2026,'economy','automatic','petrol',5,100,'published')");$model=(int)$pdo->lastInsertId();
$s=$pdo->prepare('INSERT INTO fleet_units(vehicle_model_id,registration_plate) VALUES (?,?)');foreach(['RACE1','RACE2'] as $plate)$s->execute([$model,$plate]);
$day=(new DateTimeImmutable('+4 days',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
$gate=sys_get_temp_dir().'/rental-race-'.bin2hex(random_bytes(8));$workers=[];
try{
    // Parent holds the model lock until all four independent PDO sessions are ready.
    $pdo->beginTransaction();$s=$pdo->prepare('SELECT id FROM vehicle_models WHERE id=? FOR UPDATE');$s->execute([$model]);
    foreach($customers as $customer){
        $key=bin2hex(random_bytes(16));
        $proc=proc_open([PHP_BINARY,__FILE__,'worker',(string)$customer,(string)$model,$day,$key,$gate],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($proc))throw new RuntimeException('Cannot spawn worker');
        fclose($pipes[0]);$workers[]=[$proc,$pipes,$key];
    }
    $deadline=microtime(true)+10;
    foreach($workers as [$proc,$pipes,$key])while(!is_file($gate.'.'.$key)){if(microtime(true)>$deadline)throw new RuntimeException('Worker readiness timeout');usleep(10000);}
    touch($gate);usleep(250000);$pdo->commit();
    $allocated=[];$rejected=0;
    foreach($workers as $i=>[$proc,$pipes,$key]){
        $raw=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($proc);unset($workers[$i]);@unlink($gate.'.'.$key);
        if($code!==0)throw new RuntimeException('Worker failed: '.$err);
        $r=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        if($r['result']==='held')$allocated[]=$r['unit'];elseif($r['result']==='unavailable')$rejected++;else throw new RuntimeException('Unexpected worker result.');
    }
    if(count($allocated)!==2||count(array_unique($allocated))!==2||$rejected!==2)throw new RuntimeException('Concurrent allocation overbooked or underallocated.');
    $s=$pdo->prepare("SELECT COUNT(*) FROM vehicle_reservations WHERE vehicle_model_id=? AND status='held'");$s->execute([$model]);if((int)$s->fetchColumn()!==2)throw new RuntimeException('Unexpected committed reservation count.');
    echo "Four concurrent requests, two distinct allocations, two rejected: passed\n";
}finally{
    if($pdo->inTransaction())$pdo->rollBack();
    foreach($workers as [$proc,$pipes,$key]){proc_terminate($proc);foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($proc);@unlink($gate.'.'.$key);}
    @unlink($gate);
}
