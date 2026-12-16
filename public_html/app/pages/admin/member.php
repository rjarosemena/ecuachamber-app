<?php
require_staff();
$id = (int)$params[0];
$m = row('SELECT m.*, u.email, u.created_at AS user_created FROM members m JOIN users u ON u.id = m.user_id WHERE m.id = ?', [$id]);
if (!$m) not_found();
$tiers = rows('SELECT * FROM tiers ORDER BY price DESC');

if (is_post() && p('action') === 'payment') {
    // Record an offline payment (check, cash, Zelle, wire) and fulfil it like an online one.
    $tier = row('SELECT * FROM tiers WHERE id = ?', [p_int('tier_id')]) ?? row('SELECT * FROM tiers WHERE id = ?', [$m['tier_id']]);
    $other = p('kind') === 'other';
    $kind = $other ? 'other' : ($m['joined_at'] === null ? 'membership' : 'renewal');
    $amount = is_numeric(p('amount')) ? (float)p('amount') : (float)$tier['price'];
    $method = in_array(p('method'), ['check', 'cash', 'zelle', 'wire', 'card (terminal)'], true) ? p('method') : 'check';
    $desc = p('description') !== '' ? p('description') : "{$tier['name']} membership " . ($kind === 'renewal' ? 'renewal ' : '') . '(1 year)';
    $pid = insert('payments', ['user_id' => $m['user_id'], 'member_id' => $id, 'kind' => $kind, 'amount' => $amount, 'provider' => 'manual', 'method' => $method,
        'tier_id' => $other ? null : $tier['id'], 'description' => $desc, 'status' => 'pending', 'created_at' => now_utc()]);
    mark_paid($pid, $method);
    flash('Recorded ' . money($amount) . ' payment.' . ($other ? '' : ' Membership extended one year.'));
    redirect("/admin/members/$id");
}
if (is_post()) {
    $status = in_array(p('status'), ['pending', 'active', 'expired', 'cancelled'], true) ? p('status') : $m['status'];
    update('members', $id, [
        'tier_id' => (int)(val('SELECT id FROM tiers WHERE id = ?', [p_int('tier_id')]) ?? $m['tier_id']), 'status' => $status,
        'company_name' => p('company_name'), 'contact_name' => p('contact_name'), 'phone' => p('phone'), 'website' => p('website'), 'industry' => p('industry'),
        'city' => p('city'), 'bio' => p('bio'), 'notes' => p('notes'), 'show_in_directory' => p_bool('show_in_directory') ? 1 : 0, 'auto_renew' => p_bool('auto_renew') ? 1 : 0,
        'joined_at' => p('joined') !== '' ? to_utc(p('joined') . ' 00:00') : null,
        'expires_at' => $expires = (p('expires') !== '' ? to_utc(p('expires') . ' 23:59') : null),
    ] + ($expires !== $m['expires_at'] ? ['last_reminder_days' => null] : []));
    flash('Member saved.');
    redirect("/admin/members/$id");
}
$title = display_name($m);
$payments = rows('SELECT * FROM payments WHERE member_id = ? ORDER BY created_at DESC', [$id]);
$postCount = (int)val('SELECT COUNT(*) FROM board_posts WHERE member_id = ?', [$id]);
?>
<a href="<?= u('/admin/members') ?>" class="text-sm">← Members</a>
<div class="row"><h1 class="h2"><?= e(display_name($m)) ?></h1><?= badge($m['status']) ?></div>
<p class="text-sm text-muted"><?= e($m['email']) ?> · account since <?= fmt_date($m['user_created']) ?> · <?= $postCount ?> board posts</p>
<div class="split">
    <div class="card">
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <label class="label">Tier<select name="tier_id" class="input"><?php foreach ($tiers as $t): ?><option value="<?= $t['id'] ?>"<?= sel($t['id'] == $m['tier_id']) ?>><?= e($t['name']) ?></option><?php endforeach ?></select></label>
            <label class="label">Status<select name="status" class="input"><?php foreach (['pending', 'active', 'expired', 'cancelled'] as $s): ?><option value="<?= $s ?>"<?= sel($s === $m['status']) ?>><?= ucfirst($s) ?></option><?php endforeach ?></select></label>
            <label class="label">Joined<input type="date" name="joined" value="<?= input_date($m['joined_at']) ?>" class="input"></label>
            <label class="label">Expires<input type="date" name="expires" value="<?= input_date($m['expires_at']) ?>" class="input"></label>
            <label class="label">Company<input name="company_name" value="<?= e($m['company_name']) ?>" class="input"></label>
            <label class="label">Contact name<input name="contact_name" value="<?= e($m['contact_name']) ?>" class="input"></label>
            <label class="label">Phone<input name="phone" value="<?= e($m['phone']) ?>" class="input"></label>
            <label class="label">Website<input name="website" value="<?= e($m['website']) ?>" class="input"></label>
            <label class="label">Industry<input name="industry" value="<?= e($m['industry']) ?>" class="input"></label>
            <label class="label">City<input name="city" value="<?= e($m['city']) ?>" class="input"></label>
            <label class="label span-all">Directory bio<textarea name="bio" rows="3" class="input"><?= e($m['bio']) ?></textarea></label>
            <label class="label span-all">Staff notes (private)<textarea name="notes" rows="3" class="input"><?= e($m['notes']) ?></textarea></label>
            <label class="check"><input type="checkbox" name="show_in_directory" value="1"<?= chk((bool)$m['show_in_directory']) ?>> Listed in directory</label>
            <label class="check"><input type="checkbox" name="auto_renew" value="1"<?= chk((bool)$m['auto_renew']) ?>> Auto-renew</label>
            <div><button class="btn btn-primary">Save member</button></div>
        </form>
    </div>
    <div class="card">
        <h2 class="h3 mb-2">Record offline payment</h2>
        <form method="post" class="stack-sm">
            <?= csrf_field() ?><input type="hidden" name="action" value="payment">
            <select name="kind" class="input"><option value="membership">Membership / renewal (extends 1 year)</option><option value="other">Other (no extension)</option></select>
            <select name="tier_id" class="input"><?php foreach ($tiers as $t): ?><option value="<?= $t['id'] ?>"<?= sel($t['id'] == $m['tier_id']) ?>><?= e($t['name']) ?> · <?= money($t['price']) ?></option><?php endforeach ?></select>
            <input name="amount" type="number" step="0.01" min="0" placeholder="Amount in USD (blank = tier price)" class="input">
            <select name="method" class="input"><?php foreach (['check', 'cash', 'zelle', 'wire', 'card (terminal)'] as $x): ?><option><?= $x ?></option><?php endforeach ?></select>
            <input name="description" placeholder="Description (optional)" class="input">
            <button class="btn btn-gold btn-block">Record payment</button>
        </form>
    </div>
</div>
<div class="card flush">
    <div style="padding:16px 20px"><h2 class="h3">Payments</h2></div>
    <table class="table">
        <thead><tr><th>#</th><th>Date</th><th>Description</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($payments as $pay): ?><tr><td><?= $pay['id'] ?></td><td><?= fmt_date($pay['paid_at'] ?? $pay['created_at']) ?></td><td><?= e($pay['description']) ?></td><td><?= money($pay['amount']) ?></td><td><?= e($pay['method']) ?> (<?= e($pay['provider']) ?>)</td><td><?= badge($pay['status']) ?></td></tr><?php endforeach ?></tbody>
    </table>
</div>
