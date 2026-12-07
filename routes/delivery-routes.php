<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\DeliveryPolicy;
use App\Core\PhotonAddressSearch;
use App\Core\ThemeManager;

$router->get('/api/rental-addresses',static function():void{
    $user=Auth::user();
    header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
    if(!$user||(!Auth::roleCan((string)$user['role'],'admin.rentals.manage')&&!in_array($user['role'],['customer','vendor'],true))){http_response_code(403);echo '{"error":"Sign in required."}';return;}
    $admin=Auth::roleCan((string)$user['role'],'admin.rentals.manage');
    $query=is_string($_GET['q']??null)?trim($_GET['q']):'';
    $model=(int)($_GET['model_id']??0);$policy=null;
    try{
        if($user['role']==='vendor'){
            if($model!==0)throw new DomainException('Use your company settings to search for a business address.');
            (new DeliveryPolicy(Database::connection()))->vendorOwner((int)$user['id']);
        }elseif($model>0){
            $pdo=Database::connection();$s=$pdo->prepare("SELECT COALESCE(vendor_id,0) FROM vehicle_models WHERE id=? AND status='published'");$s->execute([$model]);$owner=$s->fetchColumn();
            if($owner===false)throw new DomainException('Vehicle not found.');
            $policy=(new DeliveryPolicy($pdo))->get((int)$owner);
            if(!$policy)throw new DomainException('Delivery settings have not been configured.');
        }elseif(!$admin)throw new DomainException('Select a vehicle first.');
        $now=microtime(true);
        if($now-(float)($_SESSION['rental_address_last_search']??0)<1.0){http_response_code(429);echo '{"error":"Please wait briefly before searching again."}';return;}
        $_SESSION['rental_address_last_search']=$now;
        $items=[];
        foreach((new PhotonAddressSearch())->search($query) as $a){
            $result=$policy?DeliveryPolicy::distance($policy,$a):null;
            $items[]=['label'=>$a['label'],'token'=>PhotonAddressSearch::issue($a),'distance'=>$result?round($result['distance'],2):null,'allowed'=>$result['allowed']??true];
        }
        echo json_encode(['items'=>$items],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }catch(InvalidArgumentException|DomainException $e){http_response_code(422);echo json_encode(['error'=>$e->getMessage()],JSON_THROW_ON_ERROR);}
});

$deliveryOwner=static function(bool $vendor,array $data): int {
    if($vendor){
        Auth::requireRole(['vendor']);
        try{return (new DeliveryPolicy(Database::connection()))->vendorOwner((int)Auth::user()['id']);}
        catch(DomainException $e){http_response_code(403);exit('Approved rental partner required in marketplace mode.');}
    }
    Auth::requirePermission('admin.rentals.manage');
    return max(0,(int)($data['owner']??0));
};
foreach(['/admin/delivery-policy'=>false,'/vendor/delivery-policy'=>true] as $policyPath=>$vendorScope){
    $render=static function(int $owner,string $error='')use($policyPath,$vendorScope):void{
        $pdo=Database::connection();$service=new DeliveryPolicy($pdo);
        $vendors=$vendorScope?[]:$pdo->query('SELECT id,business_name FROM vendors ORDER BY business_name')->fetchAll(PDO::FETCH_ASSOC);
        if(!$vendorScope&&$owner!==0&&!in_array($owner,array_map('intval',array_column($vendors,'id')),true)){http_response_code(404);return;}
        $policy=$service->get($owner);
        $hours=$policy['weekly_hours']??DeliveryPolicy::defaultHours();
        ThemeManager::renderTemplate('templates/pages/admin/delivery-policy.php',get_defined_vars());
    };
    $router->get($policyPath,static function()use($deliveryOwner,$vendorScope,$render):void{$render($deliveryOwner($vendorScope,$_GET));});
    $router->post($policyPath,static function()use($deliveryOwner,$vendorScope,$policyPath,$render):void{
        $owner=$deliveryOwner($vendorScope,$_POST);verify_csrf();$service=new DeliveryPolicy(Database::connection());
        try{
            $existing=$service->get($owner);$token=(string)($_POST['address_token']??'');
            $address=$token!==''?PhotonAddressSearch::resolve($token):($existing?['label'=>$existing['address'],'lat'=>$existing['latitude'],'lon'=>$existing['longitude']]:[]);
            $holidays=preg_split('/[\s,]+/',trim((string)($_POST['holidays']??'')),-1,PREG_SPLIT_NO_EMPTY);
            $service->save($owner,$address,(string)($_POST['radius']??''),is_array($_POST['hours']??null)?$_POST['hours']:[],$holidays);
            redirect($policyPath.($vendorScope?'?saved=1':'?owner='.$owner.'&saved=1'));
        }catch(InvalidArgumentException|DomainException $e){http_response_code(422);$render($owner,$e->getMessage());}
    });
}
