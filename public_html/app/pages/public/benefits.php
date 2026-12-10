<?php
$title = 'Member benefits';
$benefits = rows('SELECT * FROM benefits WHERE active = 1 ORDER BY category');
$apps = rows('SELECT * FROM vendor_apps WHERE active = 1 ORDER BY name');
?>
<section class="page-hero"><div class="container"><p class="eyebrow">Beneficios</p><h1 class="title">Member benefits</h1>
    <p class="lead">Discounts, partner offers and business tools reserved for chamber members. Codes and app access are unlocked in the member portal.</p></div></section>
<section class="section container">
    <div class="grid-3">
        <?php foreach ($benefits as $b): ?>
            <div class="card"><p class="eyebrow"><?= e($b['category']) ?></p><h3 class="h3"><?= e($b['title']) ?></h3><p class="text-sm text-blue"><?= e($b['partner']) ?></p>
                <p class="text-sm text-muted mt-1"><?= e($b['description']) ?></p><p class="text-xs bold text-muted">🔒 Code available to members</p></div>
        <?php endforeach ?>
    </div>
    <h2 class="h2 mt-4">Member-only business apps</h2>
    <p class="text-muted">Tools from vendor partners, accessible with your chamber login.</p>
    <div class="grid-3 mt-2">
        <?php foreach ($apps as $a): ?><div class="card"><h3 class="h3"><?= e($a['name']) ?></h3><p class="text-sm text-blue">by <?= e($a['vendor']) ?></p><p class="text-sm text-muted mt-1"><?= e($a['description']) ?></p></div><?php endforeach ?>
    </div>
    <div class="text-center mt-4"><a href="<?= u('/membership') ?>" class="btn btn-gold btn-lg">Become a member to unlock</a></div>
</section>
