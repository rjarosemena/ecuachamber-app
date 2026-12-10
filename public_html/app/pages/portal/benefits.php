<?php
require_active_member();
$title = 'Exclusive benefits';
$level = access_level();
$benefits = rows('SELECT * FROM benefits WHERE active = 1 ORDER BY min_level, category');
?>
<h1 class="h2">Exclusive benefits</h1>
<p class="text-sm text-muted">Show your member code or mention the chamber when redeeming.</p>
<div class="grid-2">
    <?php foreach ($benefits as $b): $unlocked = $b['min_level'] <= $level; ?>
        <div class="card<?= $unlocked ? '' : ' dim' ?>">
            <p class="eyebrow"><?= e($b['category']) ?></p>
            <h2 class="h3"><?= e($b['title']) ?></h2>
            <p class="text-sm text-blue"><?= e($b['partner']) ?></p>
            <p class="text-sm mt-1"><?= e($b['description']) ?></p>
            <?php if ($unlocked): ?>
                <div class="row mt-2">
                    <?php if ($b['code'] !== ''): ?><span class="code-chip"><?= e($b['code']) ?></span><?php endif ?>
                    <?php if ($b['url'] !== ''): ?><a href="<?= e($b['url']) ?>" target="_blank" rel="noreferrer" class="btn btn-outline btn-sm">Redeem ↗</a><?php endif ?>
                </div>
            <?php else: ?><p class="text-xs bold text-muted mt-2">🔒 Available on higher tiers. Upgrade from Billing.</p><?php endif ?>
        </div>
    <?php endforeach ?>
</div>
