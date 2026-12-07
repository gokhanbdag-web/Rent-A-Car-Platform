<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Core/FleetManager.php';
require dirname(__DIR__).'/app/Core/VehicleExtras.php';
use App\Core\FleetManager;
use App\Core\VehicleExtras;
$pdo=new PDO('mysql:host=127.0.0.1;dbname=rental_test','root',getenv('MYSQL_PWD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$check=static function(bool $ok):void{if(!$ok)throw new RuntimeException('Vehicle extras contract failed');};
$pdo->exec("INSERT INTO users(username,email,password_hash,role,status,created_at) VALUES ('Fleet partner','fleet-partner@example.invalid','disabled','vendor','active',NOW())");
$user=$pdo->lastInsertId();
$s=$pdo->prepare("INSERT INTO vendors(user_id,business_name,status,created_at) VALUES (?,'Fleet partner','approved',NOW())");$s->execute([$user]);$vendor=(int)$pdo->lastInsertId();
$admin=new FleetManager($pdo);$scoped=new FleetManager($pdo,$vendor);
$data=['vendor_id'=>'0','make'=>'Scoped','model'=>'Test','model_year'=>date('Y'),'segment'=>'suv','transmission'=>'automatic','fuel_type'=>'hybrid','seats'=>'5','daily_rate'=>'100','currency'=>'TRY','status'=>'published'];
$id=$scoped->saveModel(0,$data);
$check((int)$admin->model($id)['vendor_id']===$vendor&&count($scoped->models())===1);
$foreign=$admin->saveModel(0,$data);
try{$scoped->model($foreign);throw new RuntimeException('Foreign model accessible');}catch(DomainException $e){}
try{$scoped->saveModel($foreign,$data);throw new RuntimeException('Foreign update accepted');}catch(DomainException $e){}
try{$scoped->saveUnit($foreign,0,['registration_plate'=>'SCOPE1','odometer_km'=>'0','status'=>'active']);throw new RuntimeException('Foreign unit accepted');}catch(DomainException $e){}
$x=new VehicleExtras($pdo,$scoped,sys_get_temp_dir());
$eq=$x->equipment();$check(count($eq)>=40);
$x->saveDetails($id,['color'=>'Blue','luggage'=>'3','equipment'=>[(string)$eq[0]['id']]]);
$details=$x->details($id);$check($details['color']==='Blue'&&(int)$details['luggage']===3&&count($details['equipment'])===1);
try{$x->saveDetails($foreign,['color'=>'Red','luggage'=>'0']);throw new RuntimeException('Foreign equipment accepted');}catch(DomainException $e){}
$s=$pdo->prepare('INSERT INTO vehicle_media(vehicle_model_id,filename,sort_order) VALUES (?,?,?)');$s->execute([$id,str_repeat('a',48).'.jpg',1]);$first=(int)$pdo->lastInsertId();$s->execute([$id,str_repeat('b',48).'.jpg',2]);$second=(int)$pdo->lastInsertId();
$x->reorderMedia($id,[$second,$first]);$check((int)$x->media($id)[0]['id']===$second);
try{$x->reorderMedia($id,[$first,$first]);throw new RuntimeException('Duplicate order accepted');}catch(InvalidArgumentException $e){}
try{$x->reorderMedia($id,[$first]);throw new RuntimeException('Incomplete order accepted');}catch(InvalidArgumentException $e){}
try{$x->reorderMedia($foreign,[$first]);throw new RuntimeException('Foreign order accepted');}catch(DomainException $e){}
$check((int)$x->media($id)[0]['id']===$second);
$check(count(VehicleExtras::normalizeUploads(['tmp_name'=>['one','two'],'error'=>[0,0]]))===2);
$x->manageMedia($id,$second,'cover');$check((int)$x->media($id)[0]['id']===$second);
$x->manageMedia($id,$second,'delete');$check(count($x->media($id))===1);
try{$x->manageMedia($foreign,$first,'delete');throw new RuntimeException('Foreign media accepted');}catch(DomainException $e){}
require dirname(__DIR__).'/app/Core/VehicleCatalog.php';
$scoped->saveUnit($id,0,['registration_plate'=>'SCOPE-PUBLIC','odometer_km'=>'0','status'=>'active']);
$catalog=new \App\Core\VehicleCatalog($pdo);
$filters=\App\Core\VehicleCatalog::filters(['q'=>'Scoped Test']);
$result=$catalog->search($filters);
$check($result['total']===1);
$check($result['items'][0]['gallery_ids']===[$first]&&$result['items'][0]['color']==='Blue'&&$result['items'][0]['luggage']===3);
$check($result['items'][0]['equipment']===[$eq[0]['name']]);
$pdo->prepare("UPDATE vendors SET status='rejected' WHERE id=?")->execute([$vendor]);
$check($catalog->search($filters)['total']===0);
echo "Vehicle extras, tenant isolation and public gallery passed\n";
