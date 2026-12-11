<?php
$upcoming = rows('SELECT * FROM events WHERE published = 1 AND starts_at >= ? ORDER BY starts_at LIMIT 3', [now_utc()]);
$latest = rows('SELECT * FROM news WHERE published = 1 AND published_at <= ? ORDER BY published_at DESC LIMIT 3', [now_utc()]);
$tiers = rows('SELECT * FROM tiers WHERE active = 1 ORDER BY price DESC');
$activeMembers = (int)val("SELECT COUNT(*) FROM members WHERE status = 'active'");
?>
<?php if (isset($_GET['subscribed'])): ?>
<div class="container mt-2"><div class="notice notice-success">Thanks for subscribing! You'll hear about our next events and news.</div></div>
<?php endif ?>
<section class="hero">
    <div class="container">
        <div>
            <p class="eyebrow">Since <?= e(site('founded')) ?> · Florida</p>
            <h1>Connecting Ecuadorian and American business.</h1>
            <p class="lead">Networking, binational trade, and a community of entrepreneurs that opens doors between Ecuador and the United States.</p>
            <div class="row mt-3">
                <a href="<?= u('/membership') ?>" class="btn btn-gold btn-lg">Become a member</a>
                <a href="<?= u('/events') ?>" class="btn btn-ghost-light btn-lg">Upcoming events</a>
            </div>
        </div>
        <div class="grid-2">
            <div class="span-all"><?= tile('Networking night', '#0b2a5b', 'h-44', 'home-1') ?></div>
            <?= tile('Business awards', '#c8102e', '', 'home-2') ?>
            <?= tile('Trade mission', '#1d4e9e', '', 'home-3') ?>
        </div>
    </div>
</section>
<div class="container stats">
    <div><strong><?= local_year() - (int)site('founded') ?>+</strong><span>years serving the community</span></div>
    <div><strong>750+</strong><span>networking events held</span></div>
    <div><strong><?= $activeMembers > 0 ? $activeMembers : '100s' ?></strong><span>active member businesses</span></div>
    <div><strong>FEBICHAM</strong><span>access to binational chambers</span></div>
</div>
<section class="section container">
    <div class="grid-3">
        <div class="card card-accent"><h3 class="h3">Grow your network</h3><p class="text-sm text-muted mt-1">Meet decision-makers at monthly networking events, business roundtables and our annual awards.</p></div>
        <div class="card card-accent"><h3 class="h3">Get discovered</h3><p class="text-sm text-muted mt-1">Your business listed in our member directory and promoted through chamber channels.</p></div>
        <div class="card card-accent"><h3 class="h3">Save with partners</h3><p class="text-sm text-muted mt-1">Exclusive discounts and member-only apps from vendors who support our community.</p></div>
    </div>
</section>
<section class="section bg-paper">
    <div class="container">
        <div class="row-between mb-3"><div><p class="eyebrow">Calendar</p><h2 class="h2">Upcoming events</h2></div><a href="<?= u('/events') ?>" class="text-sm bold">All events →</a></div>
        <div class="grid-3">
            <?php foreach ($upcoming as $ev): ?>
                <a href="<?= u('/events/' . $ev['slug']) ?>" class="card card-link">
                    <p class="text-xs bold text-red"><?= e(strtoupper(fmt_when($ev['starts_at']))) ?></p>
                    <h3 class="h3 mt-1"><?= e($ev['title']) ?></h3>
                    <p class="text-sm text-muted mt-1 clamp-3"><?= e($ev['summary']) ?></p>
                    <p class="text-sm bold"><?= (float)$ev['member_price'] == 0 ? 'Free for members' : 'Members ' . money($ev['member_price']) ?><?= $ev['members_only'] ? ' · Members only' : '' ?></p>
                </a>
            <?php endforeach ?>
        </div>
        <?php if (!$upcoming): ?><p class="text-muted">New events are announced soon.</p><?php endif ?>
    </div>
</section>
<section class="section container text-center">
    <p class="eyebrow">Membership</p>
    <h2 class="h2 mb-3">A tier for every stage of business</h2>
    <div class="row" style="justify-content:center">
        <?php foreach ($tiers as $t): ?>
            <a href="<?= u('/membership') ?>#<?= e($t['slug']) ?>" class="pill<?= $t['featured'] ? ' featured' : '' ?>"><?= e($t['name']) ?> · <?= money($t['price']) ?>/yr</a>
        <?php endforeach ?>
    </div>
</section>
<section class="section bg-paper">
    <div class="container">
        <div class="row-between mb-3"><div><p class="eyebrow">News</p><h2 class="h2">From the chamber</h2></div><a href="<?= u('/news') ?>" class="text-sm bold">All news →</a></div>
        <div class="grid-3">
            <?php foreach ($latest as $n): ?>
                <a href="<?= u('/news/' . $n['slug']) ?>" class="card card-link">
                    <p class="text-xs text-muted"><?= fmt_date($n['published_at']) ?></p>
                    <h3 class="h3"><?= e($n['title']) ?></h3>
                    <p class="text-sm text-muted mt-1 clamp-3"><?= e($n['excerpt']) ?></p>
                </a>
            <?php endforeach ?>
        </div>
    </div>
</section>
<section class="cta-band">
    <div class="container"><p>Ready to grow with the chamber?</p><a href="<?= u('/membership') ?>" class="btn btn-outline btn-lg">See membership options</a></div>
</section>
