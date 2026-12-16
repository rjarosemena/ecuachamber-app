<?php
require_staff();
$title = 'Renewals';
if (is_post()) {
    $r = run_renewal_job();
    flash("Renewal run complete: {$r['reminded']} reminder(s) sent, {$r['expired']} membership(s) marked expired, {$r['lapsed']} lapsed member(s) reminded.");
    redirect('/admin/renewals');
}
$sql = 'SELECT m.*, u.email, t.name AS tier_name FROM members m JOIN users u ON u.id = m.user_id JOIN tiers t ON t.id = m.tier_id WHERE ';
$upcoming = rows($sql . "m.status = 'active' AND m.expires_at <= ? ORDER BY m.expires_at", [utc_plus('+60 days')]);
$lapsed = rows($sql . "m.status IN ('expired', 'pending') ORDER BY m.expires_at");
function reminder_label($d): string
{
    if ($d === null) return '—';
    $d = (int)$d;
    return $d > 0 ? "$d days before" : ($d === 0 ? 'Expiry notice' : -$d . ' days after');
}
$table = function (array $list) { ?>
    <table class="table">
        <thead><tr><th>Member</th><th>Tier</th><th>Expires</th><th>Days</th><th>Last reminder</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($list as $m): ?>
            <tr><td><a href="<?= u('/admin/members/' . $m['id']) ?>"><?= e(display_name($m)) ?></a><div class="text-xs text-muted"><?= e($m['email']) ?></div></td><td><?= e($m['tier_name']) ?></td><td><?= fmt_date($m['expires_at']) ?></td>
                <td><?= days_until($m['expires_at']) ?? '—' ?></td><td><?= reminder_label($m['last_reminder_days']) ?></td><td><?= badge($m['status']) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
<?php };
$last = setting('renewals_last_run');
?>
<h1 class="h2">Renewals</h1>
<div class="card">
    <p class="text-sm">The renewal job emails reminders 30 and 7 days before expiry, marks lapsed memberships as expired, and emails lapsed members again 30 and 90 days after their expiry date (only for memberships that lapsed in the last 12 months). Members who have never signed in get a link to set their password in each email. It runs once a day (from the cPanel cron job, or automatically the first time someone opens the portal or admin each day). Last run: <strong><?= fmt_when($last) ?></strong>.</p>
    <form method="post"><?= csrf_field() ?><button class="btn btn-primary">Run renewal job now</button></form>
</div>
<div class="card flush"><div style="padding:16px 20px"><h2 class="h3">Expiring in the next 60 days (<?= count($upcoming) ?>)</h2></div><?php $table($upcoming) ?></div>
<div class="card flush"><div style="padding:16px 20px"><h2 class="h3">Expired or unpaid (<?= count($lapsed) ?>)</h2></div><?php $table($lapsed) ?></div>
