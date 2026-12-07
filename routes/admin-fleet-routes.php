<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\FleetManager;
use App\Core\VehicleExtras;
use App\Core\ThemeManager;

$fleetContext=static function(bool $vendor): array {
    $pdo=Database::connection();
    $vendorId=null;
    if($vendor){
        Auth::requireRole(['vendor']);
        if($pdo->query("SELECT setting_value FROM settings WHERE setting_key='app.mode'")->fetchColumn()!=='multi_vendor'){http_response_code(403);exit('Marketplace mode required.');}
        $s=$pdo->prepare("SELECT id FROM vendors WHERE user_id=? AND status='approved'");
        $s->execute([(int)Auth::user()['id']]);$vendorId=(int)$s->fetchColumn();
        if(!$vendorId){http_response_code(403);exit('Approved rental partner required.');}
    }else Auth::requirePermission('admin.fleet.edit');
    $fleet=new FleetManager($pdo,$vendorId);
    return [$pdo,$fleet,new VehicleExtras($pdo,$fleet,APP_ROOT.'/storage/vehicle-media'),$vendorId];
};
foreach(['/admin/vehicles'=>false,'/vendor/vehicles'=>true] as $fleetBase=>$vendorScope){
    $renderModel=static function(int $id,string $error='') use($fleetContext,$vendorScope,$fleetBase):void {
        [$pdo,$fleet,$extras,$vendorId]=$fleetContext($vendorScope);
        try{
            $model=$id?$fleet->model($id):[];
            $units=$id?$fleet->units($id):[];
            $details=$id?$extras->details($id):[];
            $media=$id?$extras->media($id):[];
        }catch(DomainException $e){http_response_code(404);echo 'Vehicle not found.';return;}
        $equipment=$extras->equipment();
        $pricing=$id?(new \App\Core\RentalQuoteStore($pdo))->rules($id):[];
        $coupons=$id?(new \App\Core\RentalCoupons($pdo))->list($id):[];
        $vendors=$vendorScope?[]:$pdo->query('SELECT id,business_name FROM vendors ORDER BY business_name')->fetchAll(PDO::FETCH_ASSOC);
        ThemeManager::renderTemplate('templates/pages/admin/vehicle-form.php',get_defined_vars());
    };
    $router->get($fleetBase,static function()use($fleetContext,$vendorScope,$fleetBase):void{
        [, $fleet]=$fleetContext($vendorScope);$models=$fleet->models();
        ThemeManager::renderTemplate('templates/pages/admin/vehicles.php',get_defined_vars());
    });
    $router->get($fleetBase.'/new',static function()use($renderModel):void{$renderModel(0);});
    $router->get($fleetBase.'/{id}',static function(array $params)use($renderModel):void{$renderModel((int)$params['id']);});
    foreach(['/save'=>'model','/unit/save'=>'unit','/details/save'=>'details','/pricing/save'=>'pricing','/coupon/save'=>'coupon','/media/upload'=>'upload','/media/manage'=>'media','/media/reorder'=>'reorder'] as $suffix=>$operation){
        $router->post($fleetBase.$suffix,static function()use($fleetContext,$vendorScope,$fleetBase,$renderModel,$operation):void{
            [, $fleet,$extras]=$fleetContext($vendorScope);verify_csrf();
            $id=max(0,(int)($_POST[$operation==='model'?'id':'model_id']??0));
            try{
                switch($operation){
                    case 'model':$id=$fleet->saveModel($id,$_POST);break;
                    case 'unit':$fleet->saveUnit($id,max(0,(int)($_POST['id']??0)),$_POST);break;
                    case 'details':$extras->saveDetails($id,$_POST);break;
                    case 'pricing':(new \App\Core\RentalQuoteStore(Database::connection()))->saveRules($fleet,$id,$_POST);break;
                    case 'coupon':(new \App\Core\RentalCoupons(Database::connection()))->save($fleet,$id,$_POST);break;
                    case 'upload':$extras->uploadBatch($id,VehicleExtras::normalizeUploads($_FILES['photos']??$_FILES['photo']??[]));break;
                    case 'reorder':$extras->reorderMedia($id,is_array($_POST['order']??null)?$_POST['order']:[]);break;
                    case 'media':$extras->manageMedia($id,(int)($_POST['media_id']??0),(string)($_POST['action']??''));break;
                }
                redirect($fleetBase.'/'.$id.'?saved=1');
            }catch(InvalidArgumentException|DomainException $e){http_response_code(422);$renderModel($id,$e->getMessage());}
            catch(PDOException $e){if((int)($e->errorInfo[1]??0)!==1062)throw $e;http_response_code(422);$renderModel($id,'Duplicate registration plate or record.');}
        });
    }
}
$router->get('/vehicle-media/{id}',static function(array $params):void{
    $pdo=Database::connection();$s=$pdo->prepare('SELECT m.filename,v.status,v.vendor_id,b.status AS vendor_status,EXISTS(SELECT 1 FROM fleet_units u WHERE u.vehicle_model_id=v.id AND u.status=\'active\') AS active_unit FROM vehicle_media m JOIN vehicle_models v ON v.id=m.vehicle_model_id LEFT JOIN vendors b ON b.id=v.vendor_id WHERE m.id=?');
    $s->execute([(int)$params['id']]);$row=$s->fetch(PDO::FETCH_ASSOC);
    if(!$row){http_response_code(404);return;}
    $public=(bool)$row['active_unit']&&$row['status']==='published'&&($row['vendor_id']===null||$row['vendor_status']==='approved');
    if(!$public){
        $user=Auth::user();$allowed=$user&&Auth::roleCan((string)$user['role'],'admin.fleet.edit');
        if(!$allowed&&$user&&$user['role']==='vendor'){
            $s=$pdo->prepare("SELECT id FROM vendors WHERE user_id=? AND status='approved'");$s->execute([(int)$user['id']]);
            $owner=(int)$s->fetchColumn();$allowed=$owner>0&&$owner===(int)$row['vendor_id'];
        }
        if(!$allowed){http_response_code(404);return;}
    }
    if(!preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D',$row['filename'])){http_response_code(404);return;}
    $path=APP_ROOT.'/storage/vehicle-media/'.$row['filename'];
    if(!is_file($path)){http_response_code(404);return;}
    $types=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
    header('Content-Type: '.$types[pathinfo($path,PATHINFO_EXTENSION)]);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');readfile($path);
});
