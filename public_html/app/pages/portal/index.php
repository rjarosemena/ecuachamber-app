<?php
$me = require_login();
$title = 'Dashboard';
$m = $me['member_id'] ? row('SELECT m.*, t.name AS tier_name, t.price AS tier_price FROM members m JOIN tiers t ON t.id = m.tier_id WHERE m.id = ?', [$me['member_id']]) : null;
$events = rows('SELECT * FROM events WHERE published = 1 AND starts_at >= ? ORDER BY starts_at LIMIT 3', [now_utc()]);
$posts = rows("SELECT b.*, m.company_name, m.contact_name FROM board_posts b JOIN members m ON m.id = b.member_id WHERE b.status = 'open' ORDER BY b.created_at DESC LIMIT 4");
$left = $m ? days_until($m['expires_at']) : null;
?>
<h1 class="h2">Welcome, <?= e(first_name($me['full_name'])) ?></h1>
<?php if (isset($_GET['welcome'], $_GET['paid'])): ?><div class="notice notice-success">Welcome to the chamber! Your membership is active and a receipt was emailed to you.</div><?php endif ?>
<?php if (isset($_GET['failed'])): ?><div class="notice notice-warn">Your payment didn't go through. You can try again from <a href="<?= u('/portal/billing') ?>">billing</a>.</div><?php endif ?>
<?php if (isset($_GET['inactive'])): ?><div class="notice notice-warn">That area is for active members. Complete or renew your membership to unlock it.</div><?php endif ?>

<?php if (!$m): ?>
    <div class="notice">You don't have a membership yet. <a href="<?= u('/membership') ?>" class="bold">Choose a tier to join →</a></div>
<?php elseif ($m['status'] !== 'active'): ?>
    <div class="card card-left-red row-between">
        <div><p class="bold">Your <?= e($m['tier_name']) ?> membership is <?= e($m['status']) ?>.</p>
            <p class="text-sm text-muted"><?= $m['status'] === 'pending' ? 'Complete your payment to activate it.' : 'Renew to restore your member access.' ?></p></div>
        <a href="<?= u('/portal/billing') ?>" class="btn btn-gold"><?= $m['status'] === 'pending' ? 'Complete payment' : 'Renew now' ?></a>
    </div>
<?php elseif ($left !== null && $left <= 30): ?>
    <div class="card card-left-gold row-between"><p><strong>Your membership expires in <?= $left ?> days</strong> (<?= fmt_date($m['expires_at']) ?>).</p><a href="<?= u('/portal/billing') ?>" class="btn btn-gold">Renew</a></div>
<?php endif ?>

<?php if ($m): ?>
    <div class="grid-3">
        <a href="<?= u('/portal/billing') ?>" class="card card-link kpi"><div class="label-sm">Tier</div><div class="value"><?= e($m['tier_name']) ?></div><div class="text-xs text-muted"><?= money($m['tier_price']) ?>/year</div></a>
        <div class="card kpi"><div class="label-sm">Status</div><div class="value"><?= badge($m['status']) ?></div><div class="text-xs text-muted"><?= $m['joined_at'] ? 'Member since ' . fmt_date($m['joined_at']) : '' ?></div></div>
        <a href="<?= u('/portal/billing') ?>" class="card card-link kpi"><div class="label-sm">Renews / expires</div><div class="value"><?= fmt_date($m['expires_at']) ?></div><div class="text-xs text-muted">Auto-renew <?= $m['auto_renew'] ? 'on' : 'off' ?></div></a>
    </div>
<?php endif ?>
<div class="grid-2">
    <div class="card">
        <div class="row-between mb-2"><h2 class="h3">Upcoming events</h2><a href="<?= u('/events') ?>" class="text-sm">All</a></div>
        <?php foreach ($events as $ev): ?>
            <div class="mb-2"><a href="<?= u('/events/' . $ev['slug']) ?>" class="bold"><?= e($ev['title']) ?></a><div class="text-xs text-muted"><?= fmt_when($ev['starts_at']) ?> · Members <?= (float)$ev['member_price'] == 0 ? 'free' : money($ev['member_price']) ?></div></div>
        <?php endforeach ?>
        <?php if (!$events): ?><p class="text-sm text-muted">No upcoming events yet.</p><?php endif ?>
    </div>
    <div class="card">
        <div class="row-between mb-2"><h2 class="h3">Latest on the board</h2><a href="<?= u('/portal/board') ?>" class="text-sm">Open board</a></div>
        <?php foreach ($posts as $post): ?>
            <div class="mb-2"><?= badge($post['type']) ?> <span class="bold"><?= e($post['title']) ?></span><div class="text-xs text-muted"><?= e(display_name($post)) ?> · <?= fmt_date($post['created_at']) ?></div></div>
        <?php endforeach ?>
        <?php if (!$posts): ?><p class="text-sm text-muted">Nothing posted yet.</p><?php endif ?>
    </div>
</div>
