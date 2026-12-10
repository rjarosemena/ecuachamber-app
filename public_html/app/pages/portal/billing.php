<?php
$me = require_login();
$title = 'Membership & billing';
$m = $me['member_id'] ? row('SELECT m.*, t.name AS tier_name, t.price AS tier_price FROM members m JOIN tiers t ON t.id = m.tier_id WHERE m.id = ?', [$me['member_id']]) : null;

if (is_post()) {
    if (!$m) redirect('/membership');
    if (p('action') === 'autorenew') {
        update('members', (int)$m['id'], ['auto_renew' => p_bool('auto_renew') ? 1 : 0]);
        flash('Renewal preference saved.');
        redirect('/portal/billing');
    }
    // Renew, complete a pending signup, or change tier on renewal.
    $tier = row('SELECT * FROM tiers WHERE id = ? AND active = 1', [p_int('tier_id')]) ?? row('SELECT * FROM tiers WHERE id = ?', [$m['tier_id']]);
    $renewal = $m['joined_at'] !== null;
    redirect(start_checkout(['user_id' => $me['id'], 'member_id' => $m['id'], 'kind' => $renewal ? 'renewal' : 'membership', 'amount' => $tier['price'], 'tier_id' => $tier['id'],
        'description' => "{$tier['name']} membership " . ($renewal ? 'renewal ' : '') . '(1 year)', 'return_path' => '/portal/billing'], $me['email']));
}
$tiers = rows('SELECT * FROM tiers WHERE active = 1 ORDER BY price DESC');
$payments = rows('SELECT * FROM payments WHERE user_id = ? ORDER BY created_at DESC', [$me['id']]);
?>
<h1 class="h2">Membership &amp; billing</h1>
<?php if (isset($_GET['paid'])): ?><div class="notice notice-success">Payment received. Thank you! Your receipt was emailed.</div><?php endif ?>
<?php if (isset($_GET['failed'])): ?><div class="notice notice-warn">The payment was declined. Please try again.</div><?php endif ?>
<?php if (!$m): ?>
    <div class="notice">No membership yet. <a href="<?= u('/membership') ?>" class="bold">Choose a tier</a></div>
<?php else: ?>
    <div class="grid-2">
        <div class="card stack-sm">
            <h2 class="h3">Current membership</h2>
            <p><span class="text-muted">Tier:</span> <strong><?= e($m['tier_name']) ?></strong> (<?= money($m['tier_price']) ?>/yr)</p>
            <p><span class="text-muted">Status:</span> <?= badge($m['status']) ?></p>
            <p><span class="text-muted">Member since:</span> <?= fmt_date($m['joined_at']) ?></p>
            <p><span class="text-muted">Expires:</span> <?= fmt_date($m['expires_at']) ?></p>
            <form method="post" class="row text-sm">
                <?= csrf_field() ?><input type="hidden" name="action" value="autorenew">
                <label class="check"><input type="checkbox" name="auto_renew" value="1"<?= chk((bool)$m['auto_renew']) ?>> Remind me and renew automatically each year</label>
                <button class="btn btn-outline btn-sm ml-auto">Save</button>
            </form>
            <p class="text-xs text-muted">Automatic card charges start once Stripe is connected; until then we'll email you a renewal link.</p>
        </div>
        <form method="post" class="card stack-sm">
            <?= csrf_field() ?><input type="hidden" name="action" value="renew">
            <h2 class="h3"><?= ['pending' => 'Complete payment', 'active' => 'Renew early or change tier'][$m['status']] ?? 'Renew membership' ?></h2>
            <p class="text-sm text-muted"><?= $m['status'] === 'active' ? 'Renewing early adds one year to your current expiry date.' : 'Your membership activates for one year as soon as payment clears.' ?></p>
            <select name="tier_id" class="input">
                <?php foreach ($tiers as $t): ?><option value="<?= $t['id'] ?>"<?= sel($t['id'] == $m['tier_id']) ?>><?= e($t['name']) ?> · <?= money($t['price']) ?>/year</option><?php endforeach ?>
            </select>
            <button class="btn btn-gold btn-block">Continue to payment</button>
        </form>
    </div>
<?php endif ?>
<div class="card flush">
    <div style="padding:16px 20px"><h2 class="h3">Payment history</h2></div>
    <?php if (!$payments): ?><div class="empty" style="margin:0 20px 20px">No payments yet.</div>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Date</th><th>Description</th><th>Amount</th><th>Method</th><th>Status</th><th>Receipt</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $pay): ?>
                <tr><td><?= fmt_date($pay['paid_at'] ?? $pay['created_at']) ?></td><td><?= e($pay['description']) ?></td><td><?= money($pay['amount']) ?></td><td><?= e($pay['method']) ?></td><td><?= badge($pay['status']) ?></td><td>#<?= $pay['id'] ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>
</div>
