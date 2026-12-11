<?php $title = 'About the chamber'; ?>
<section class="page-hero"><div class="container"><p class="eyebrow">La Cámara</p><h1 class="title">About the chamber</h1><p class="lead">A nonprofit organization founded in <?= e(site('founded')) ?> by Ecuadorian-American businesses in South Florida.</p></div></section>
<section class="section container split">
    <div class="prose">
        <h2 class="h2 mb-2">Our mission</h2>
        <p>We strengthen commercial, cultural and professional ties between Ecuador and the United States. We create opportunities for our members, share information that helps them grow, and build networks that open doors in both countries.</p>
        <p>Through our affiliation with binational chambers across Latin America (FEBICHAM), our members reach a wider network of companies, trade missions and partners.</p>
        <h2 class="h2 mb-2 mt-4">What we do</h2>
        <ul>
            <li>Monthly networking events and business roundtables</li>
            <li>The annual Ecuachamber Business Awards</li>
            <li>Trade missions, seminars and workshops</li>
            <li>A member business directory and promotion channels</li>
            <li>Partnerships with organizations that share our goals</li>
        </ul>
    </div>
    <aside class="stack">
        <?= tile('Board of directors', '#0b2a5b', 'h-56', 'about') ?>
        <div class="card">
            <h3 class="h3">Visit us</h3>
            <p class="text-sm text-muted mt-1"><?= e(site('address')) ?><br><?= e(site('phone')) ?> · <?= e(site('hours')) ?></p>
            <a href="<?= u('/contact') ?>" class="btn btn-primary">Contact us</a>
        </div>
    </aside>
</section>
<section class="section bg-paper">
    <div class="container">
        <h2 class="h2 mb-3">Board of directors</h2>
        <div class="grid-4">
            <?php foreach (['President', 'Vice President', 'Treasurer', 'Secretary'] as $role): ?>
                <div class="card text-center"><div class="avatar"></div><p class="bold">Name to be added</p><p class="text-sm text-muted"><?= $role ?></p></div>
            <?php endforeach ?>
        </div>
    </div>
</section>
