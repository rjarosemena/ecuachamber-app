<?php
$title = 'Membership';
$tiers = rows('SELECT * FROM tiers WHERE active = 1 ORDER BY price DESC');
?>
<section class="page-hero"><div class="container"><p class="eyebrow">Membresías</p><h1 class="title">Choose your membership</h1>
    <p class="lead">All memberships are annual. Pay online by card and get immediate access to your member portal, the directory, member benefits and vendor apps.</p></div></section>
<section class="section container">
    <div class="grid-3">
        <?php foreach ($tiers as $t): ?>
            <div id="<?= e($t['slug']) ?>" class="card card-col<?= $t['featured'] ? ' card-featured' : '' ?>">
                <?php if ($t['featured']): ?><span class="badge badge-gold mb-2" style="align-self:flex-start">Most popular</span><?php endif ?>
                <h2 class="h2"><?= e($t['name']) ?></h2>
                <p class="text-sm text-muted"><?= e($t['tagline']) ?></p>
                <p class="mt-2"><span class="price"><?= money($t['price']) ?></span><span class="text-muted"> / year</span></p>
                <p class="text-sm"><?= e($t['description']) ?></p>
                <ul class="feature-list"><?php foreach (lines($t['features']) as $f): ?><li><?= e($f) ?></li><?php endforeach ?></ul>
                <a href="<?= u('/join?tier=' . urlencode($t['slug'])) ?>" class="btn <?= $t['featured'] ? 'btn-gold' : 'btn-primary' ?> push">Join as <?= e($t['name']) ?></a>
            </div>
        <?php endforeach ?>
    </div>
    <div class="card bg-paper mt-4">
        <h3 class="h3">Questions about which tier fits?</h3>
        <p class="text-sm text-muted mt-1">We're happy to help. <a href="<?= u('/contact') ?>" class="bold">Contact the chamber office</a> and we'll recommend the best option for your business.</p>
    </div>
</section>
