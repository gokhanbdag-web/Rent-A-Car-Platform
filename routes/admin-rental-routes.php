<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\RentalAvailability;
use App\Core\RentalOperations;
use App\Core\VehicleReservationService;
use App\Core\ThemeManager;

$renderRentalAdmin=static function(string $error=''):void{
    Auth::requirePermission('admin.rentals.manage');
    $pdo=Database::connection();
    $reservations=$pdo->query("SELECT r.*,ma.assessment AS mileage_assessment,d.address AS delivery_address,ret.address AS return_address,v.make,v.model,u.registration_plate,c.username,CASE WHEN r.status='held' AND r.expires_at<=UTC_TIMESTAMP() THEN 'expired' ELSE r.status END AS effective_status FROM vehicle_reservations r JOIN vehicle_models v ON v.id=r.vehicle_model_id JOIN fleet_units u ON u.id=r.fleet_unit_id JOIN users c ON c.id=r.customer_id LEFT JOIN rental_mileage_assessments ma ON ma.reservation_id=r.id LEFT JOIN rental_delivery_addresses d ON d.reservation_id=r.id LEFT JOIN rental_return_addresses ret ON ret.reservation_id=r.id ORDER BY r.id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
    $models=$pdo->query("SELECT id,make,model FROM vehicle_models WHERE status='published' ORDER BY make,model")->fetchAll(PDO::FETCH_ASSOC);
    $units=$pdo->query('SELECT u.id,u.vehicle_model_id,u.registration_plate,v.make,v.model FROM fleet_units u JOIN vehicle_models v ON v.id=u.vehicle_model_id ORDER BY v.make,v.model,u.id')->fetchAll(PDO::FETCH_ASSOC);
    $blocks=$pdo->query('SELECT b.*,u.registration_plate FROM fleet_maintenance_blocks b JOIN fleet_units u ON u.id=b.fleet_unit_id ORDER BY b.starts_at DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
    $customers=$pdo->query("SELECT id,username,email FROM users WHERE role='customer' AND status='active' ORDER BY id DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    ThemeManager::renderTemplate('templates/pages/admin/rental-reservations.php',get_defined_vars());
};
$router->get('/admin/rental-reservations',static function()use($renderRentalAdmin):void{$renderRentalAdmin();});
$router->post('/admin/rental-reservations/action',static function()use($renderRentalAdmin):void{
    Auth::requirePermission('admin.rentals.manage');verify_csrf();
    $pdo=Database::connection();$ops=new RentalOperations($pdo);$service=new VehicleReservationService($pdo);
    try{
        $reference=(string)($_POST['reference']??'');
        switch($_POST['action']??''){
            case 'create':$period=RentalAvailability::period((string)($_POST['pickup_at']??''),(string)($_POST['return_at']??''));$service->hold((int)($_POST['customer_id']??0),(int)($_POST['model_id']??0),$period,(string)($_POST['request_key']??''),\App\Core\PhotonAddressSearch::resolve((string)($_POST['address_token']??'')),\App\Core\PhotonAddressSearch::resolve((string)($_POST['return_address_token']??'')));break;
            case 'confirm':$ops->confirm($reference);break;
            case 'cancel':$ops->cancel($reference);break;
            case 'mileage':
                $a=filter_var($_POST['pickup_odometer']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>4294967295]]);
                $z=filter_var($_POST['return_odometer']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>4294967295]]);
                if($a===false||$z===false)throw new InvalidArgumentException('Invalid odometer readings.');
                $ops->assessMileage($reference,$a,$z);break;
            case 'extend':$ops->extend($reference,(string)($_POST['return_at']??''));break;
            case 'block':$unit=(int)($_POST['unit_id']??0);$s=$pdo->prepare('SELECT vehicle_model_id FROM fleet_units WHERE id=?');$s->execute([$unit]);$model=(int)$s->fetchColumn();$ops->block($model,$unit,RentalAvailability::period((string)($_POST['pickup_at']??''),(string)($_POST['return_at']??'')),(string)($_POST['reason']??''));break;
            case 'unblock':$ops->removeBlock((int)($_POST['block_id']??0));break;
            default:throw new InvalidArgumentException('Unknown action.');
        }
        redirect('/admin/rental-reservations?saved=1');
    }catch(DomainException|InvalidArgumentException $e){http_response_code(422);$renderRentalAdmin($e->getMessage());}
});
