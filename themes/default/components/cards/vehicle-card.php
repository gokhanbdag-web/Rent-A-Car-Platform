<?php declare(strict_types=1); ?>
<article class="rental-vehicle-card" style="border:1px solid #dce5e4;border-radius:14px;padding:20px;background:var(--villa-surface,#fff);color:var(--villa-text,#20332c)">
    <?php if(!empty($vehicle['cover_id'])): ?><img loading="lazy" style="width:100%;height:180px;object-fit:cover;border-radius:8px" src="<?= e(app_url('/vehicle-media/'.(int)$vehicle['cover_id'])) ?>" alt="<?= e($vehicle['make'].' '.$vehicle['model']) ?>"><?php endif; ?>
    <p><?= e($vehicle['segment']) ?> · <?= (int)$vehicle['model_year'] ?></p>
    <h3><?= e($vehicle['make'].' '.$vehicle['model']) ?></h3>
    <p><?= e($vehicle['transmission']) ?> · <?= e($vehicle['fuel_type']) ?> · <?= (int)$vehicle['seats'] ?> seats</p>
    <p><strong><?= e(number_format((float)$vehicle['daily_rate'],2)) ?> <?= e($vehicle['currency']) ?></strong> / day</p>
    <?php if(!empty($vehicle['color'])): ?><p>Color: <?= e($vehicle['color']) ?></p><?php endif; ?>
    <?php if(isset($vehicle['luggage'])): ?><p>Luggage capacity: <?= (int)$vehicle['luggage'] ?></p><?php endif; ?>
    <?php if(count($vehicle['gallery_ids']??[])>1): ?><details><summary>View all photos (<?= count($vehicle['gallery_ids']) ?>)</summary>
    <?php foreach(array_slice($vehicle['gallery_ids'],1) as $mediaId): ?><img loading="lazy" style="width:100%;max-height:260px;object-fit:contain" src="<?= e(app_url('/vehicle-media/'.(int)$mediaId)) ?>" alt="<?= e($vehicle['make'].' '.$vehicle['model']) ?>"><?php endforeach; ?></details><?php endif; ?>
    <?php if(!empty($vehicle['equipment'])): ?><details><summary>Vehicle equipment (<?= count($vehicle['equipment']) ?>)</summary><ul><?php foreach($vehicle['equipment'] as $feature): ?><li><?= e($feature) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
    <p><a href="<?= e(app_url('/araclar/'.(int)$vehicle['id'].'/reserve')) ?>">Check times and reserve</a></p>
</article>
