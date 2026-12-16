<?php
require_staff();
$title = 'Members';
$statuses = ['pending', 'active', 'expired', 'cancelled'];
$tiers = rows('SELECT * FROM tiers ORDER BY price DESC');

if (is_post() && p('action') === 'import') {
    // CSV: email, tier, expires, joined (optional), name, company, phone. Header row optional; existing members are updated.
    $text = p('csv');
    if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) $text = (string)file_get_contents($_FILES['file']['tmp_name']);
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    $counts = ['active' => 0, 'expired' => 0, 'cancelled' => 0]; $problems = [];
    foreach (lines($text) as $i => $line) {
        $cols = array_map(fn($x) => trim($x, " \t\""), str_getcsv($line));
        $email = strtolower($cols[0] ?? '');
        if (!valid_email($email)) { if ($i > 0) $problems[] = 'Line ' . ($i + 1) . ': no valid email'; continue; }
        $tier = find_tier($cols[1] ?? '');
        $expires = parse_member_date($cols[2] ?? '');
        $joined = parse_member_date($cols[3] ?? '');
        if (!$tier) { $problems[] = "$email: unknown tier \"" . ($cols[1] ?? '') . '"'; continue; }
        if (!$expires) { $problems[] = "$email: missing or unreadable expiry date \"" . ($cols[2] ?? '') . '"'; continue; }
        $r = make_member($email, ['tier_id' => $tier['id'], 'expires' => $expires, 'joined' => $joined, 'name' => $cols[4] ?? '', 'company' => $cols[5] ?? '', 'phone' => $cols[6] ?? '']);
        $counts[$r['status']]++;
    }
    $n = $counts['active'] + $counts['expired'];
    if ($n) flash("Imported $n member(s): {$counts['active']} active, {$counts['expired']} expired. Renewal reminders will go out automatically.");
    if ($problems) flash_error('Skipped ' . count($problems) . ' row(s): ' . implode('; ', array_slice($problems, 0, 10)) . (count($problems) > 10 ? '; …' : ''));
    if (!$n && !$problems) flash_error('No rows found. The first column must be an email address.');
    redirect('/admin/members');
}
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
<details class="card" id="import"<?= g('import') !== '' ? ' open' : '' ?>>
    <summary>+ Import members from a spreadsheet (current and lapsed members, with expiry dates)</summary>
    <p class="text-sm mt-2">Save your spreadsheet as CSV with these columns, in this order: <strong>email, tier, expires, joined, name, company, phone</strong>. Only the first three are required. Tier can be the name or the price (Benefactor, Corporativo, Empresarial, Emprendedor, Estudiante, or 2000, 750, 450, 150, 50). Dates can be written 2027-03-31 or 3/31/2027.</p>
    <p class="text-xs text-muted">A future expiry date makes the member active; they get renewal reminders 30 and 7 days before it. A past date makes them expired; they get reminders 30 and 90 days after it (if it lapsed within the last year). Nobody is emailed at import. People already in Contacts keep their details, and existing members are updated rather than duplicated.</p>
    <form method="post" enctype="multipart/form-data" class="stack-sm">
        <?= csrf_field() ?><input type="hidden" name="action" value="import">
        <input type="file" name="file" accept=".csv,text/csv" class="input">
        <textarea name="csv" rows="4" placeholder="…or paste rows:&#10;ana@example.com,Empresarial,2027-03-31,2026-03-31,Ana Pérez,Andes Imports,305-555-0100&#10;luis@example.com,150,8/15/2026" class="input"></textarea>
        <div><button class="btn btn-primary">Import members</button></div>
    </form>
</details>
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
