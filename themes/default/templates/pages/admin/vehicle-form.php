<?php declare(strict_types=1);
$val=static fn(string $key,string $fallback=''): string=>e((string)($model[$key]??$fallback));
$id=(int)($model['id']??0);
?>
<style>.fleet-admin{padding:20px}.fleet-admin form{display:grid;gap:12px;margin:18px 0;padding:16px;border:1px solid #ddd;border-radius:10px}.fleet-fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}.fleet-admin label{display:grid;gap:5px}.fleet-admin input,.fleet-admin select,.fleet-admin button{padding:9px;border:1px solid #bbb;border-radius:6px;min-width:0;font:inherit}.fleet-admin button{cursor:pointer;justify-self:start}</style>
<main class="fleet-admin">
<a href="<?= e(app_url($fleetBase)) ?>">Back to fleet</a>
<h1><?= $id?'Edit vehicle model':'New vehicle model' ?></h1>
<?php if($error!==''): ?><p role="alert"><?= e($error) ?></p><?php elseif(isset($_GET['saved'])): ?><p role="status">Saved.</p><?php endif; ?>
<form method="post" action="<?= e(app_url($fleetBase.'/save')) ?>">
<?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
<div class="fleet-fields">
<label>Make<input required maxlength="100" name="make" value="<?= $val('make') ?>"></label>
<label>Model<input required maxlength="100" name="model" value="<?= $val('model') ?>"></label>
<label>Year<input required type="number" name="model_year" min="1900" max="<?= (int)date('Y')+2 ?>" value="<?= $val('model_year',date('Y')) ?>"></label>
<label>Segment<input required name="segment" maxlength="80" value="<?= $val('segment') ?>"></label>
<?php foreach(['transmission'=>['manual','automatic'],'fuel_type'=>['petrol','diesel','hybrid','electric','lpg','other'],'status'=>['draft','published','archived']] as $field=>$choices): ?><label><?= e(ucfirst(str_replace('_',' ',$field))) ?><select name="<?= e($field) ?>"><?php foreach($choices as $choice): ?><option value="<?= e($choice) ?>" <?= ($model[$field]??$choices[0])===$choice?'selected':'' ?>><?= e(ucfirst($choice)) ?></option><?php endforeach; ?></select></label><?php endforeach; ?>
<label>Seats<input required type="number" min="1" max="255" name="seats" value="<?= $val('seats','5') ?>"></label>
<label>Daily rate<input required type="number" min="0.01" max="9999999999.99" step="0.01" name="daily_rate" value="<?= $val('daily_rate') ?>"></label>
<label>Currency<input required name="currency" maxlength="3" minlength="3" value="<?= $val('currency','TRY') ?>"></label>
<?php if(!$vendorScope): ?><label>Rental partner<select name="vendor_id" <?= $id?'disabled':'' ?>><option value="0">Company fleet</option><?php foreach($vendors as $vendor): ?><option value="<?= (int)$vendor['id'] ?>" <?= (int)($model['vendor_id']??0)===(int)$vendor['id']?'selected':'' ?>><?= e($vendor['business_name']) ?></option><?php endforeach; ?></select></label>
<?php if($id): ?><input type="hidden" name="vendor_id" value="<?= (int)($model['vendor_id']??0) ?>"><?php endif; ?><?php endif; ?>
</div><button type="submit">Save vehicle model</button></form>
<?php if($id): ?>
<h2>Physical fleet units</h2>
<p>Archive a vehicle instead of deleting its record. Registration plates are unique.</p>
<?php foreach(array_merge($units,[[]]) as $unit): ?>
<form method="post" action="<?= e(app_url($fleetBase.'/unit/save')) ?>">
<?= csrf_field() ?><input type="hidden" name="model_id" value="<?= $id ?>"><input type="hidden" name="id" value="<?= (int)($unit['id']??0) ?>">
<div class="fleet-fields">
<label>Registration plate<input required name="registration_plate" maxlength="32" value="<?= e($unit['registration_plate']??'') ?>"></label>
<label>Odometer (km)<input required type="number" min="<?= (int)($unit['odometer_km']??0) ?>" max="4294967295" name="odometer_km" value="<?= (int)($unit['odometer_km']??0) ?>"></label>
<label>Status<select name="status"><?php foreach(['active','maintenance','inactive','archived'] as $status): ?><option value="<?= e($status) ?>" <?= ($unit['status']??'active')===$status?'selected':'' ?>><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select></label></div>
<button type="submit"><?= isset($unit['id'])?'Save unit':'Add fleet unit' ?></button>
</form><?php endforeach; endif; ?>
<?php if($id): ?>
<h2>Vehicle details and equipment</h2>
<form method="post" action="<?= e(app_url($fleetBase.'/details/save')) ?>"><?= csrf_field() ?><input type="hidden" name="model_id" value="<?= $id ?>">
<div class="fleet-fields"><label>Color<input maxlength="80" name="color" value="<?= e($details['color']) ?>"></label><label>Luggage capacity<input type="number" min="0" max="255" name="luggage" value="<?= (int)$details['luggage'] ?>"></label></div>
<div class="fleet-fields"><?php foreach($equipment as $item): ?><label style="display:flex;align-items:center"><input type="checkbox" name="equipment[]" value="<?= (int)$item['id'] ?>" <?= in_array((int)$item['id'],$details['equipment'],true)?'checked':'' ?>><?= e($item['name']) ?></label><?php endforeach; ?></div><button type="submit">Save equipment</button></form>
<h2>Photo gallery</h2><p>The first photo is the cover. Maximum 30 photos, 15 MB each.</p>
<form method="post" enctype="multipart/form-data" action="<?= e(app_url($fleetBase.'/media/upload')) ?>"><?= csrf_field() ?><input type="hidden" name="model_id" value="<?= $id ?>"><input required type="file" name="photo" accept="image/jpeg,image/png,image/webp"><button type="submit">Upload photo</button></form>
<div class="fleet-fields"><?php foreach($media as $i=>$photo): ?><form method="post" action="<?= e(app_url($fleetBase.'/media/manage')) ?>"><?= csrf_field() ?><input type="hidden" name="model_id" value="<?= $id ?>"><input type="hidden" name="media_id" value="<?= (int)$photo['id'] ?>"><img style="max-width:100%;height:130px;object-fit:contain" src="<?= e(app_url('/vehicle-media/'.(int)$photo['id'])) ?>" alt="<?= e($model['make'].' '.$model['model']) ?>"><span><?= $i===0?'Cover photo':'Photo '.($i+1) ?></span><div><?php foreach(['cover'=>'Set cover','up'=>'Move up','down'=>'Move down','delete'=>'Delete'] as $action=>$label): ?><button name="action" value="<?= e($action) ?>"><?= e($label) ?></button><?php endforeach; ?></div></form><?php endforeach; ?></div>
<?php endif; ?>
</main>
