<?php
require_staff();
$title = 'Members';
$statuses = ['pending', 'active', 'expired', 'cancelled'];
$tiers = rows('SELECT * FROM tiers ORDER BY price DESC');

if (is_post()) {
    // Add a member by hand (paid by check, or migrated from another system).
    $name = p('name'); $email = strtolower(p('email'));
    if (mb_strlen($name) < 2 || !valid_email($email)) { flash_error('Name and a valid email are required.'); redirect('/admin/members'); }
    if (val('SELECT id FROM users WHERE email = ?', [$email])) { flash_error('A user with that email already exists.'); redirect('/admin/members'); }
    $password = p('password') !== '' ? p('password') : 'Ec' . bin2hex(random_bytes(5));
    if (strlen($password) < MIN_PASSWORD) { flash_error('Temporary password must be at least ' . MIN_PASSWORD . ' characters.'); redirect('/admin/members'); }
    $tierId = (int)(val('SELECT id FROM tiers WHERE id = ?', [p_int('tier_id')]) ?? $tiers[0]['id']);
    $uid = create_user($email, $name, $password, 'member', true);
    $mid = insert('members', ['user_id' => $uid, 'tier_id' => $tierId, 'contact_name' => $name, 'company_name' => p('company_name'), 'phone' => p('phone'),
        'industry' => p('industry'), 'city' => p('city'), 'bio' => '', 'notes' => '', 'created_at' => now_utc()]);
    if (p_bool('activate')) extend_membership($mid);
    crm_upsert($email, ['first_name' => first_name($name), 'last_name' => last_name($name), 'company' => p('company_name'), 'phone' => p('phone'), 'tags' => ['member'], 'source' => 'manual', 'user_id' => $uid]);
    flash("Created $name. Temporary password: $password (they'll be asked to change it at first log in).");
    redirect('/admin/members/' . $mid);
}

$search = g('q'); $status = g('status'); $tierId = (int)g('tier_id');
$members = rows("SELECT m.*, u.email, t.name AS tier_name FROM members m JOIN users u ON u.id = m.user_id JOIN tiers t ON t.id = m.tier_id
                 WHERE (? = '' OR m.status = ?) AND (? = 0 OR m.tier_id = ?)
                   AND (? = '' OR CONCAT_WS(' ', m.company_name, m.contact_name, u.email, m.industry) LIKE ?)
                 ORDER BY m.created_at DESC", [$status, $status, $tierId, $tierId, $search, "%$search%"]);
?>
<div class="row-between"><h1 class="h2">Members</h1><a href="<?= u('/admin/export?type=members') ?>" class="btn btn-outline btn-sm">Export CSV</a></div>
<form class="filters">
    <input name="q" value="<?= e($search) ?>" placeholder="Search name, company, email" class="input">
    <select name="status" class="input"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= sel($s === $status) ?>><?= ucfirst($s) ?></option><?php endforeach ?></select>
    <select name="tier_id" class="input"><option value="">All tiers</option><?php foreach ($tiers as $t): ?><option value="<?= $t['id'] ?>"<?= sel($t['id'] == $tierId) ?>><?= e($t['name']) ?></option><?php endforeach ?></select>
    <button class="btn btn-primary">Filter</button>
</form>
<div class="card flush">
    <table class="table">
        <thead><tr><th>Member</th><th>Email</th><th>Tier</th><th>Status</th><th>Expires</th></tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
            <tr><td><a href="<?= u('/admin/members/' . $m['id']) ?>" class="bold"><?= e(display_name($m)) ?></a><div class="text-xs text-muted"><?= e($m['contact_name']) ?></div></td><td><?= e($m['email']) ?></td><td><?= e($m['tier_name']) ?></td><td><?= badge($m['status']) ?></td><td><?= fmt_date($m['expires_at']) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php if (!$members): ?><div class="empty" style="margin:0 20px 20px">No members match.</div><?php endif ?>
</div>
<details class="card">
    <summary>+ Add a member manually (paid by check, or migrating from another system)</summary>
    <form method="post" class="form-grid cols-3">
        <?= csrf_field() ?>
        <input name="name" placeholder="Contact name" class="input" required>
        <input name="email" type="email" placeholder="Email" class="input" required>
        <input name="company_name" placeholder="Company" class="input">
        <input name="phone" placeholder="Phone" class="input">
        <input name="industry" placeholder="Industry" class="input">
        <input name="city" placeholder="City" class="input">
        <select name="tier_id" class="input"><?php foreach ($tiers as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach ?></select>
        <input name="password" placeholder="Temporary password (optional)" class="input">
        <label class="check"><input type="checkbox" name="activate" value="1" checked> Activate for 1 year now</label>
        <div><button class="btn btn-primary">Create member</button></div>
    </form>
</details>
