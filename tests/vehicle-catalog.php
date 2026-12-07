<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Core/VehicleCatalog.php';
use App\Core\VehicleCatalog;
$pdo = new PDO('mysql:host=127.0.0.1;dbname=rental_test','root',getenv('MYSQL_PWD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec("UPDATE vehicle_models SET status='published' WHERE make='Test'");
$pdo->exec("INSERT INTO vehicle_models(make,model,model_year,segment,transmission,fuel_type,seats,daily_rate,status) VALUES ('Hidden','No units',2026,'economy','automatic','petrol',5,900,'published')");
$c = new VehicleCatalog($pdo);
$check = static function(bool $ok): void { if (!$ok) throw new RuntimeException('Vehicle catalog contract failed'); };
$r = $c->search(VehicleCatalog::filters(['q'=>'Test Compact','guests'=>'5']));
$check($r['total']===1 && $r['items'][0]['make']==='Test' && (float)$r['items'][0]['daily_rate']===1000.0);
$check($c->search(VehicleCatalog::filters(['q'=>'Hidden']))['total']===0);
$check($c->search(VehicleCatalog::filters(['guests'=>'6']))['total']===0);
$pdo->exec("UPDATE fleet_units SET status='maintenance'");
$check($c->search(VehicleCatalog::filters([]))['total']===0);
$pdo->exec("UPDATE fleet_units SET status='active'");
try { VehicleCatalog::filters(['check_in'=>'invalid']); throw new RuntimeException('Invalid dates accepted'); } catch (InvalidArgumentException $e) {}
echo "Vehicle catalog integration passed\n";
