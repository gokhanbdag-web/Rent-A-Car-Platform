<?php declare(strict_types=1); ?>
<main class="wrap" style="padding:20px">
<h1>Vehicle inventory</h1>
<p>Manage rental models and individual registered vehicles.</p>
<p><a href="<?= e(app_url('/admin/vehicles/new')) ?>">Add vehicle model</a></p>
<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
<thead><tr><th>Vehicle</th><th>Rental partner</th><th>Daily rate</th><th>Fleet units</th><th>Status</th><th>Action</th></tr></thead>
<tbody><?php foreach($models as $model): ?><tr>
<td><?= e($model['make'].' '.$model['model'].' '.$model['model_year']) ?></td>
<td><?= e($model['business_name']??'Company fleet') ?></td>
<td><?= e($model['daily_rate'].' '.$model['currency']) ?></td>
<td><?= (int)$model['active_count'] ?> active / <?= (int)$model['unit_count'] ?> total</td>
<td><?= e($model['status']) ?></td><td><a href="<?= e(app_url('/admin/vehicles/'.(int)$model['id'])) ?>">Edit</a></td>
</tr><?php endforeach; ?></tbody></table></div>
<?php if(!$models): ?><p>No vehicle models yet.</p><?php endif; ?>
</main>
