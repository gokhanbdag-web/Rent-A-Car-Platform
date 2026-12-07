<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\RentalAvailability;
use App\Core\VehicleReservationService;
use App\Core\ThemeManager;

$renderRentalRequest=static function(int $modelId,string $error=''):void {
    Auth::requireRole(['customer']);
    $pdo=Database::connection();
    $s=$pdo->prepare("SELECT v.id,v.make,v.model,v.daily_rate,v.currency FROM vehicle_models v WHERE v.id=? AND v.status='published' AND (v.vendor_id IS NULL OR EXISTS (SELECT 1 FROM vendors b WHERE b.id=v.vendor_id AND b.status='approved'))");
    $s->execute([$modelId]);$vehicle=$s->fetch(PDO::FETCH_ASSOC);
    if(!$vehicle){http_response_code(404);echo 'Vehicle not found.';return;}
    $requestKey=bin2hex(random_bytes(16));
    $addressModelId=$modelId;
    ThemeManager::renderTemplate('templates/pages/vehicle-reservation.php',get_defined_vars());
};
$router->get('/araclar/{id}/reserve',static function(array $params)use($renderRentalRequest):void{
    $renderRentalRequest((int)$params['id']);
});
$router->post('/araclar/{id}/reserve',static function(array $params)use($renderRentalRequest):void{
    Auth::requireRole(['customer']);verify_csrf();$id=(int)$params['id'];
    try{
        $period=RentalAvailability::period((string)($_POST['pickup_at']??''),(string)($_POST['return_at']??''));
        $offer=(new \App\Core\RentalPriceOffer(Database::connection()))->create((int)Auth::user()['id'],$id,$period,\App\Core\PhotonAddressSearch::resolve((string)($_POST['address_token']??'')),\App\Core\PhotonAddressSearch::resolve((string)($_POST['return_address_token']??'')),(string)($_POST['coupon']??''));
        redirect('/araclar/'.$id.'/quote/'.$offer['token']);
    }catch(InvalidArgumentException|DomainException $e){http_response_code(422);$renderRentalRequest($id,$e->getMessage());}
});
$router->get('/araclar/{id}/quote/{token}',static function(array $params)use($renderRentalRequest):void{
    Auth::requireRole(['customer']);$id=(int)$params['id'];
    try{$offer=(new \App\Core\RentalPriceOffer(Database::connection()))->find((int)Auth::user()['id'],$id,(string)$params['token']);}
    catch(DomainException $e){http_response_code(422);$renderRentalRequest($id,$e->getMessage());return;}
    ThemeManager::renderTemplate('templates/pages/vehicle-reservation.php',get_defined_vars());
});
$router->post('/araclar/{id}/quote/{token}/accept',static function(array $params)use($renderRentalRequest):void{
    Auth::requireRole(['customer']);verify_csrf();$id=(int)$params['id'];
    try{
        if(($_POST['accept']??'')!=='1')throw new InvalidArgumentException('Accept the quoted price to continue.');
        $r=(new \App\Core\RentalPriceOffer(Database::connection()))->accept((int)Auth::user()['id'],$id,(string)$params['token']);
        redirect('/rental-reservations/'.$r['reference']);
    }catch(InvalidArgumentException|DomainException $e){http_response_code(422);$renderRentalRequest($id,$e->getMessage());}
});
$router->get('/rental-reservations/{reference}',static function(array $params):void{
    Auth::requireRole(['customer']);
    try{$reservation=(new VehicleReservationService(Database::connection()))->find((int)Auth::user()['id'],(string)$params['reference']);}
    catch(DomainException $e){http_response_code(404);echo 'Reservation not found.';return;}
    ThemeManager::renderTemplate('templates/pages/vehicle-reservation.php',get_defined_vars());
});
$router->post('/rental-reservations/{reference}/cancel',static function(array $params):void{
    Auth::requireRole(['customer']);verify_csrf();
    $reference=(string)$params['reference'];
    if(!preg_match('/^[a-f0-9]{32}$/D',$reference)){http_response_code(404);return;}
    (new VehicleReservationService(Database::connection()))->cancelHold((int)Auth::user()['id'],$reference);
    redirect('/rental-reservations/'.$reference);
});

require __DIR__.'/delivery-routes.php';
require __DIR__.'/admin-rental-routes.php';
