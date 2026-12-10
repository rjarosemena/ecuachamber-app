<?php
require_staff();
$title = 'Dashboard';
$now = now_utc();
$active = (int)val("SELECT COUNT(*) FROM members WHERE status = 'active'");
$pending = (int)val("SELECT COUNT(*) FROM members WHERE status = 'pending'");
$expiring = (int)val("SELECT COUNT(*) FROM members WHERE status = 'active' AND expires_at <= ?", [utc_plus('+30 days')]);
$contacts = (int)val('SELECT COUNT(*) FROM contacts WHERE subscribed = 1');
$unread = (int)val('SELECT COUNT(*) FROM contact_messages WHERE handled = 0');
$yearStart = to_utc(local_year() . '-01-01 00:00:00');
$revenue = (float)val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid' AND paid_at >= ?", [$yearStart]);
$byTier = rows("SELECT t.name, (SELECT COUNT(*) FROM members m WHERE m.tier_id = t.id AND m.status = 'active') AS n FROM tiers t ORDER BY t.price DESC");
$max = max(1, ...array_map(fn($t) => (int)$t['n'], $byTier ?: [['n' => 1]]));
$recent = rows('SELECT * FROM payments ORDER BY created_at DESC LIMIT 6');
$events = rows("SELECT e.*, (SELECT COALESCE(SUM(r.tickets), 0) FROM registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS tickets
                FROM events e WHERE e.starts_at >= ? ORDER BY e.starts_at LIMIT 5", [$now]);
$demoAdmin = val('SELECT id FROM users WHERE email = ?', [DEMO_ADMIN_EMAIL]);
$demoData = val("SELECT id FROM users WHERE email LIKE '%.example' AND email <> ? LIMIT 1", [DEMO_ADMIN_EMAIL]);
?>
<h1 class="h2">Dashboard</h1>
<?php if ($demoAdmin || $demoData || payment_provider() === 'mock'): ?>
    <div class="card card-left-gold stack-sm">
        <p class="bold">Before going live</p>
        <ul class="text-sm" style="margin:0;padding-left:1.1rem">
            <?php if ($demoAdmin): ?><li>The demo admin account <code><?= DEMO_ADMIN_EMAIL ?></code> still exists. <a href="<?= u('/portal/profile') ?>">Change its email</a> to your own, or create your admin under <a href="<?= u('/admin/staff') ?>">Staff &amp; roles</a>.</li><?php endif ?>
            <?php if ($demoData): ?><li>Fictional demo members, events and posts are loaded. Delete them, or reinstall without demo data, before launch.</li><?php endif ?>
            <?php if (payment_provider() === 'mock'): ?><li>Payments use the built-in test checkout. Add your Stripe keys in <code>app/config.php</code> to take real payments.</li><?php endif ?>
            <?php if (strtolower((string)config('email', 'provider')) === 'mock'): ?><li>Email is not being delivered yet (it's only recorded in the <a href="<?= u('/admin/emails') ?>">email log</a>). Set the email provider in <code>app/config.php</code>.</li><?php endif ?>
        </ul>
    </div>
<?php endif ?>
<div class="grid-6">
    <a href="<?= u('/admin/members?status=active') ?>" class="card card-link kpi"><div class="label-sm">Active members</div><div class="value"><?= $active ?></div></a>
    <a href="<?= u('/admin/members?status=pending') ?>" class="card card-link kpi"><div class="label-sm">Pending signups</div><div class="value"><?= $pending ?></div><div class="text-xs text-muted">awaiting payment</div></a>
    <a href="<?= u('/admin/renewals') ?>" class="card card-link kpi"><div class="label-sm">Expiring ≤ 30 days</div><div class="value"><?= $expiring ?></div></a>
    <a href="<?= u('/admin/payments') ?>" class="card card-link kpi"><div class="label-sm">Revenue <?= local_year() ?></div><div class="value"><?= money($revenue) ?></div></a>
    <a href="<?= u('/admin/crm/contacts') ?>" class="card card-link kpi"><div class="label-sm">Subscribed contacts</div><div class="value"><?= $contacts ?></div></a>
    <a href="<?= u('/admin/messages') ?>" class="card card-link kpi"><div class="label-sm">Unread messages</div><div class="value"><?= $unread ?></div></a>
</div>
<div class="grid-2">
    <div class="card">
        <h2 class="h3 mb-2">Active members by tier</h2>
        <?php foreach ($byTier as $t): ?>
            <div class="mb-2"><div class="row-between text-sm"><span><?= e($t['name']) ?></span><strong><?= $t['n'] ?></strong></div><div class="bar-track"><div class="bar-fill" style="width:<?= (int)($t['n'] * 100 / $max) ?>%"></div></div></div>
        <?php endforeach ?>
    </div>
    <div class="card">
        <div class="row-between mb-2"><h2 class="h3">Upcoming events</h2><a href="<?= u('/admin/events') ?>" class="text-sm">Manage</a></div>
        <table class="table">
            <?php foreach ($events as $ev): ?>
                <tr><td><a href="<?= u('/admin/events/edit/' . $ev['id']) ?>"><?= e($ev['title']) ?></a><div class="text-xs text-muted"><?= fmt_when($ev['starts_at']) ?></div></td><td class="text-right"><?= $ev['tickets'] ?><?= $ev['capacity'] !== null ? ' / ' . $ev['capacity'] : '' ?> registered</td></tr>
            <?php endforeach ?>
        </table>
        <?php if (!$events): ?><p class="text-sm text-muted">No upcoming events.</p><?php endif ?>
    </div>
</div>
<div class="card flush">
    <div class="row-between" style="padding:16px 20px"><h2 class="h3">Recent payments</h2><a href="<?= u('/admin/payments') ?>" class="text-sm">All payments</a></div>
    <table class="table">
        <thead><tr><th>Date</th><th>Description</th><th>Amount</th><th>Provider</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($recent as $pay): ?><tr><td><?= fmt_date($pay['created_at']) ?></td><td><?= e($pay['description']) ?></td><td><?= money($pay['amount']) ?></td><td><?= e($pay['provider']) ?></td><td><?= badge($pay['status']) ?></td></tr><?php endforeach ?></tbody>
    </table>
</div>
