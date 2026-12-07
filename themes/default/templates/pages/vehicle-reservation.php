<?php declare(strict_types=1); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Vehicle reservation</title><style>body{font:16px system-ui;margin:0;background:#f4f7f6;color:#20332c}main{max-width:680px;margin:32px auto;padding:24px;background:white;border-radius:12px}form,label{display:grid;gap:12px}input,button{font:inherit;padding:12px;border-radius:6px;border:1px solid #aaa}button{background:#176b50;color:white;cursor:pointer}</style></head><body><main>
<a href="<?= e(app_url('/araclar')) ?>">Back to vehicles</a>
<?php if(isset($reservation)): ?>
<h1><?= e($reservation['make'].' '.$reservation['model']) ?></h1>
<p>Reference: <?= e($reservation['reference']) ?></p>
<?php if(!empty($reservation['delivery_address'])): ?><p>Delivery address: <?= e($reservation['delivery_address']) ?> (<?= e($reservation['distance_km']) ?> km)</p><?php endif; ?>
<?php if(!empty($reservation['return_address'])): ?><p>Return address: <?= e($reservation['return_address']) ?> (<?= e($reservation['return_distance_km']) ?> km)</p><?php endif; ?>
<p>Status: <?= e($reservation['effective_status']) ?></p>
<p>Pickup: <?= e($reservation['pickup_at']) ?> · Return: <?= e($reservation['return_at']) ?> (Türkiye time)</p>
<p><?= (int)$reservation['billable_days'] ?> days · <?= e($reservation['total'].' '.$reservation['currency']) ?> locked rental total</p>
<?php if(!empty($reservation['quote'])): $q=$reservation['quote']; ?><dl><?php foreach(['subtotal'=>'Rental subtotal','discount'=>'Discount','delivery'=>'Delivery and return','tax'=>'Tax','total'=>'Total'] as $key=>$label): ?><dt><?= e($label) ?></dt><dd><?= e(\App\Core\RentalPricing::money($q[$key]).' '.$q['currency']) ?></dd><?php endforeach; ?></dl><p>Included distance: <?= $q['included_km']===null?'Unlimited':(int)$q['included_km'].' km' ?>. Additional km: <?= e(\App\Core\RentalPricing::money($q['extra_km_rate']).' '.$q['currency']) ?> per km, if applicable.</p><?php endif; ?>
<?php if($reservation['effective_status']==='held'): ?><p>This temporary hold expires at <?= e($reservation['expires_at']) ?> UTC. The rental operator may confirm this hold manually. Online payment is not enabled yet.</p>
<form method="post" action="<?= e(app_url('/rental-reservations/'.$reservation['reference'].'/cancel')) ?>"><?= csrf_field() ?><button type="submit">Release reservation hold</button></form><?php endif; ?>
<?php else: ?>
<h1><?= e($vehicle['make'].' '.$vehicle['model']) ?></h1><p><?= e($vehicle['daily_rate'].' '.$vehicle['currency']) ?> / day. Base daily rate; package, seasonal, weekend, tax, discount and delivery rules may change the final quote. Rental days are rounded up per 24 hours.</p>
<p>Choose pickup and return times in Türkiye time. A successful request holds one vehicle for 15 minutes, without payment.</p>
<?php if($error!==''): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" action="<?= e(app_url('/araclar/'.(int)$vehicle['id'].'/reserve')) ?>"><?= csrf_field() ?><input type="hidden" name="request_key" value="<?= e($requestKey) ?>">
<?php $addressLabel='Vehicle delivery address';$addressTokenName='address_token';\App\Core\ThemeManager::renderPartial('components/address-picker.php',get_defined_vars()); $addressLabel='Vehicle return address';$addressTokenName='return_address_token';\App\Core\ThemeManager::renderPartial('components/address-picker.php',get_defined_vars()); ?>
<label>Pickup time<input required type="datetime-local" name="pickup_at"></label><label>Return time<input required type="datetime-local" name="return_at"></label><button type="submit">Hold vehicle</button></form>
<?php endif; ?></main></body></html>
