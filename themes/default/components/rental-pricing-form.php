<?php declare(strict_types=1); ?>
<section><h2>Rental pricing rules</h2><p>Base daily price and currency are set above. All amounts below use <?= e($model['currency']) ?>. Monthly means 30 days and weekly means 7 days. Seasonal rates take precedence over weekend rates, then package rates.</p>
<form method="post" action="<?= e(app_url($fleetBase.'/pricing/save')) ?>"><?= csrf_field() ?><input type="hidden" name="model_id" value="<?= $id ?>">
<div class="fleet-fields">
<?php foreach(['weekly'=>'Weekly package','monthly'=>'Monthly package','weekend'=>'Weekend daily rate','extra_km'=>'Extra kilometre rate','delivery_flat'=>'Fixed delivery fee per leg','delivery_per_km'=>'Fee per kilometre per leg'] as $key=>$label): ?><label><?= e($label) ?><input type="number" min="0" max="9999999999.99" step="0.01" name="<?= e($key) ?>" value="<?= $pricing[$key]===null?'':e(\App\Core\RentalPricing::money($pricing[$key])) ?>"></label><?php endforeach; ?>
<?php foreach(['min_days'=>'Minimum rental days','max_days'=>'Maximum rental days','km_per_day'=>'Included km per day (0 = unlimited)'] as $key=>$label): ?><label><?= e($label) ?><input required type="number" min="<?= $key==='km_per_day'?0:1 ?>" max="<?= $key==='km_per_day'?100000:365 ?>" name="<?= e($key) ?>" value="<?= (int)$pricing[$key] ?>"></label><?php endforeach; ?>
<?php foreach(['discount'=>'discount_bp','tax'=>'tax_bp'] as $field=>$key): ?><label><?= e(ucfirst($field)) ?> (%)<input required type="number" min="0" max="100" step="0.01" name="<?= e($field) ?>" value="<?= e(\App\Core\RentalPricing::money($pricing[$key])) ?>"></label><?php endforeach; ?>
</div>
<label>Seasonal daily rates (one per line: YYYY-MM-DD | YYYY-MM-DD | amount; inclusive dates)<textarea name="seasons" rows="5"><?= e(implode("\n",array_map(static fn($s)=>$s['from'].' | '.$s['to'].' | '.\App\Core\RentalPricing::money($s['rate']),$pricing['seasons']))) ?></textarea></label>
<button type="submit">Save pricing rules</button></form></section>

<section><h2>Discount coupons</h2><p>Model-specific percentage coupons apply after the regular discount and before tax. Validity uses Türkiye time. Existing accepted offers retain the coupon.</p>
<?php foreach(array_merge($coupons??[],[[]]) as $coupon): ?>
<form method="post" action="<?= e(app_url($fleetBase.'/coupon/save')) ?>"><?= csrf_field() ?><input type="hidden" name="model_id" value="<?= $id ?>">
<div class="fleet-fields"><label>Code<input required name="code" maxlength="40" value="<?= e($coupon['code']??'') ?>" <?= isset($coupon['code'])?'readonly':'' ?>></label>
<label>Discount (%)<input required type="number" min="0.01" max="100" step="0.01" name="discount" value="<?= isset($coupon['discount_bp'])?e(\App\Core\RentalPricing::money((int)$coupon['discount_bp'])):'' ?>"></label>
<?php foreach(['starts_at'=>'Starts','ends_at'=>'Ends'] as $key=>$label): ?><label><?= e($label) ?><input required type="datetime-local" name="<?= e($key) ?>" value="<?= isset($coupon[$key])?e((new DateTimeImmutable($coupon[$key],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Istanbul'))->format('Y-m-d\TH:i')):'' ?>"></label><?php endforeach; ?>
<label>Enabled<select name="enabled"><option value="1" <?= ($coupon['enabled']??1)==1?'selected':'' ?>>Yes</option><option value="0" <?= ($coupon['enabled']??1)==0?'selected':'' ?>>No</option></select></label></div><button>Save coupon</button></form><?php endforeach; ?>
</section>
