<?php declare(strict_types=1); ?>
<article class="rental-vehicle-card" style="border:1px solid #dce5e4;border-radius:14px;padding:20px;background:var(--villa-surface,#fff);color:var(--villa-text,#20332c)">
    <?php if(!empty($vehicle['cover_id'])): ?><img loading="lazy" style="width:100%;height:180px;object-fit:cover;border-radius:8px" src="<?= e(app_url('/vehicle-media/'.(int)$vehicle['cover_id'])) ?>" alt="<?= e($vehicle['make'].' '.$vehicle['model']) ?>"><?php endif; ?>
    <p><?= e($vehicle['segment']) ?> · <?= (int)$vehicle['model_year'] ?></p>
    <h3><?= e($vehicle['make'].' '.$vehicle['model']) ?></h3>
    <p><?= e($vehicle['transmission']) ?> · <?= e($vehicle['fuel_type']) ?> · <?= (int)$vehicle['seats'] ?> seats</p>
    <p><strong><?= e(number_format((float)$vehicle['daily_rate'],2)) ?> <?= e($vehicle['currency']) ?></strong> / day</p>
</article>
