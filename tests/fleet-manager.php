<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Core/FleetManager.php';
use App\Core\FleetManager;
$pdo=new PDO('mysql:host=127.0.0.1;dbname=rental_test','root',getenv('MYSQL_PWD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$fleet=new FleetManager($pdo);
$data=['vendor_id'=>'0','make'=>'AdminTest','model'=>'SUV','model_year'=>date('Y'),'segment'=>'suv','transmission'=>'automatic','fuel_type'=>'hybrid','seats'=>'5','daily_rate'=>'1250.50','currency'=>'TRY','status'=>'published'];
$check=static function(bool $ok):void {if(!$ok) throw new RuntimeException('Fleet manager contract failed');};
$id=$fleet->saveModel(0,$data);
$check($fleet->model($id)['make']==='AdminTest');
$unit=$fleet->saveUnit($id,0,['registration_plate'=>'34 TEST 01','odometer_km'=>'100','status'=>'active']);
$check($fleet->units($id)[0]['registration_plate']==='34TEST01');
$fleet->saveUnit($id,$unit,['registration_plate'=>'34TEST01','odometer_km'=>'101','status'=>'maintenance']);
$check($fleet->units($id)[0]['status']==='maintenance');
try {$fleet->saveUnit($id,$unit,['registration_plate'=>'34TEST01','odometer_km'=>'99','status'=>'active']);throw new RuntimeException('Odometer decrease accepted');} catch(InvalidArgumentException $e){}
try {$fleet->saveUnit($id,0,['registration_plate'=>'34TEST01','odometer_km'=>'0','status'=>'active']);throw new RuntimeException('Duplicate plate accepted');} catch(PDOException $e){$check((int)$e->errorInfo[1]===1062);}
$data['status']='archived';
$fleet->saveModel($id,$data);
$check($fleet->model($id)['status']==='archived');
echo "Fleet administration integration passed\n";
