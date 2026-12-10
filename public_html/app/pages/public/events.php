<?php
$title = 'Events';
$upcoming = rows('SELECT * FROM events WHERE published = 1 AND starts_at >= ? ORDER BY starts_at', [now_utc()]);
$past = rows('SELECT * FROM events WHERE published = 1 AND starts_at < ? ORDER BY starts_at DESC LIMIT 6', [now_utc()]);
$price = fn($v) => (float)$v == 0 ? 'Free' : money($v);
?>
<section class="page-hero"><div class="container"><p class="eyebrow">Eventos</p><h1 class="title">Events</h1><p class="lead">Networking nights, seminars, trade missions and our annual awards.</p></div></section>
<section class="section container stack">
    <h2 class="h2">Upcoming</h2>
    <?php foreach ($upcoming as $ev): ?>
        <a href="<?= u('/events/' . $ev['slug']) ?>" class="card card-link event-row">
            <div class="event-date"><small><?= fmt_month($ev['starts_at']) ?></small><strong><?= fmt_day($ev['starts_at']) ?></strong></div>
            <div class="grow">
                <h3 class="h3"><?= e($ev['title']) ?> <?php if ($ev['members_only']): ?><span class="badge badge-gold">Members only</span><?php endif ?></h3>
                <p class="text-sm text-muted"><?= fmt_when($ev['starts_at']) ?> · <?= e($ev['location']) ?></p>
                <p class="text-sm"><?= e($ev['summary']) ?></p>
            </div>
            <div class="text-sm text-right">
                <div>Members: <strong><?= $price($ev['member_price']) ?></strong></div>
                <?php if (!$ev['members_only']): ?><div>General: <strong><?= $price($ev['public_price']) ?></strong></div><?php endif ?>
            </div>
        </a>
    <?php endforeach ?>
    <?php if (!$upcoming): ?><div class="empty">No upcoming events right now. Subscribe to our newsletter to hear first.</div><?php endif ?>
    <?php if ($past): ?>
        <h2 class="h2 mt-4">Past events</h2>
        <div class="grid-3">
            <?php foreach ($past as $ev): ?><div class="card"><p class="text-xs text-muted"><?= fmt_when($ev['starts_at']) ?></p><p class="bold"><?= e($ev['title']) ?></p></div><?php endforeach ?>
        </div>
    <?php endif ?>
</section>
