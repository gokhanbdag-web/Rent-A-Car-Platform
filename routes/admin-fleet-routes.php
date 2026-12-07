<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\FleetManager;
use App\Core\ThemeManager;

$router->get('/admin/vehicles', static function (): void {
    Auth::requirePermission('admin.fleet.view');
    $models=(new FleetManager(Database::connection()))->models();
    ThemeManager::renderTemplate('templates/pages/admin/vehicles.php',get_defined_vars());
});

$renderFleetModel = static function(int $id, string $error=''): void {
    Auth::requirePermission('admin.fleet.edit');
    $pdo=Database::connection();
    $fleet=new FleetManager($pdo);
    try {
        $model=$id>0?$fleet->model($id):[];
        $units=$id>0?$fleet->units($id):[];
    } catch (DomainException $e) {
        http_response_code(404);
        echo e($e->getMessage());
        return;
    }
    $vendors=$pdo->query('SELECT id,business_name FROM vendors ORDER BY business_name')->fetchAll(PDO::FETCH_ASSOC);
    ThemeManager::renderTemplate('templates/pages/admin/vehicle-form.php',get_defined_vars());
};

$router->get('/admin/vehicles/new', static function () use ($renderFleetModel): void { $renderFleetModel(0); });
$router->get('/admin/vehicles/{id}', static function (array $params) use ($renderFleetModel): void { $renderFleetModel((int)$params['id']); });

$router->post('/admin/vehicles/save', static function () use ($renderFleetModel): void {
    Auth::requirePermission('admin.fleet.edit');
    verify_csrf();
    $id=max(0,(int)($_POST['id']??0));
    try {
        $id=(new FleetManager(Database::connection()))->saveModel($id,$_POST);
        redirect('/admin/vehicles/'.$id.'?saved=1');
    } catch (InvalidArgumentException|DomainException $e) {
        http_response_code(422);
        $renderFleetModel($id,$e->getMessage());
    }
});

$router->post('/admin/vehicles/unit/save', static function () use ($renderFleetModel): void {
    Auth::requirePermission('admin.fleet.edit');
    verify_csrf();
    $modelId=max(0,(int)($_POST['model_id']??0));
    try {
        (new FleetManager(Database::connection()))->saveUnit($modelId,max(0,(int)($_POST['id']??0)),$_POST);
        redirect('/admin/vehicles/'.$modelId.'?saved=1');
    } catch (InvalidArgumentException|DomainException $e) {
        http_response_code(422);
        $renderFleetModel($modelId,$e->getMessage());
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1]??0)!==1062) throw $e;
        http_response_code(422);
        $renderFleetModel($modelId,'Registration plate already exists.');
    }
});
