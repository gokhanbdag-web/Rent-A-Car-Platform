<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="<?= e($locale) ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Rental vehicles · <?= e($content['site_name']??'Rent a Car') ?></title>
<style>.fleet-wrap{width:min(1160px,calc(100% - 32px));margin:30px auto}.fleet-filters,.fleet-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px}.fleet-filters label{display:grid;gap:6px}.fleet-filters input,.fleet-filters select,.fleet-filters button{padding:12px;border:1px solid #cad6d5;border-radius:8px;font:inherit;min-width:0}.fleet-filters button{background:#176b50;color:white;cursor:pointer}.fleet-grid{margin:24px 0}.fleet-pages{display:flex;gap:12px;flex-wrap:wrap}</style></head>
<body>
<?php \App\Core\ThemeManager::renderPartial('partials/header.php',get_defined_vars()); ?>
<main class="fleet-wrap">
<h1>Rental vehicles</h1>
<form action="<?= e(app_url('/araclar')) ?>" method="get" class="fleet-filters">
<label>Make or model<input name="q" value="<?= e($filters['q']) ?>"></label>
<label>Segment<input name="segment" value="<?= e($filters['segment']) ?>"></label>
<label>Transmission<input name="transmission" value="<?= e($filters['transmission']) ?>"></label>
<label>Fuel type<input name="fuel_type" value="<?= e($filters['fuel_type']) ?>"></label>
<label>Minimum seats<input type="number" name="guests" min="0" max="255" value="<?= (int)$filters['guests'] ?>"></label>
<label>Pickup date<input type="date" name="check_in" min="<?= e(date('Y-m-d')) ?>" value="<?= e($filters['check_in']) ?>"></label>
<label>Return date<input type="date" name="check_out" min="<?= e(date('Y-m-d')) ?>" value="<?= e($filters['check_out']) ?>"></label>
<label>Pickup time<input type="time" name="pickup_time" value="<?= e($filters['pickup_time']??'') ?>"></label>
<label>Return time<input type="time" name="return_time" value="<?= e($filters['return_time']??'') ?>"></label>
<label>Sort<select name="sort"><?php foreach(['newest'=>'Newest','price_asc'=>'Price ascending (by currency)','price_desc'=>'Price descending (by currency)'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= $filters['sort']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
<button type="submit">Search vehicles</button></form>
<?php if($catalogError!==''): ?><p role="alert"><?= e($catalogError) ?></p><?php else: ?>
<p><?= (int)$catalog['total'] ?> vehicle models. Availability is rechecked when reserving. Online payment is not yet enabled.</p>
<div class="fleet-grid"><?php foreach($catalog['items'] as $vehicle): \App\Core\ThemeManager::renderPartial('components/cards/vehicle-card.php', ['vehicle'=>$vehicle]); endforeach; ?></div>
<?php if(!$catalog['items']): ?><p>No matching rental vehicles.</p><?php endif; ?>
<nav class="fleet-pages" aria-label="Catalog pages"><?php if($catalog['page']>1): ?><a href="?<?= e(http_build_query(array_merge($filters,['page'=>$catalog['page']-1]))) ?>">Previous</a><?php endif; ?><span><?= (int)$catalog['page'] ?> / <?= (int)$catalog['pages'] ?></span><?php if($catalog['page']<$catalog['pages']): ?><a href="?<?= e(http_build_query(array_merge($filters,['page'=>$catalog['page']+1]))) ?>">Next</a><?php endif; ?></nav>
<?php endif; ?></main>
<?php \App\Core\ThemeManager::renderPartial('partials/footer.php',get_defined_vars()); ?>
</body></html>
