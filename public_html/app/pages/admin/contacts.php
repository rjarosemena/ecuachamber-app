<?php
require_staff();
$title = 'Contacts';
if (is_post() && p('action') === 'import') {
    // CSV: email, first_name, last_name, company, phone, tags (separated by ;). Header row optional; existing emails are updated.
    $text = p('csv');
    if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) $text = (string)file_get_contents($_FILES['file']['tmp_name']);
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    $extra = parse_tags(p('tags'));
    $n = 0;
    foreach (lines($text) as $line) {
        $cols = array_map(fn($x) => trim($x, " \t\""), str_getcsv($line));
        if (!valid_email($cols[0] ?? '')) continue;
        crm_upsert($cols[0], ['first_name' => $cols[1] ?? '', 'last_name' => $cols[2] ?? '', 'company' => $cols[3] ?? '', 'phone' => $cols[4] ?? '',
            'tags' => array_merge(parse_tags(str_replace(';', ',', $cols[5] ?? '')), $extra), 'source' => 'import']);
        $n++;
    }
    if ($n === 0) flash_error('No valid rows found. The first column must be an email address.'); else flash("Imported $n contact(s).");
    redirect('/admin/crm/contacts');
}
if (is_post() && in_array(p('action'), ['member', 'bulk_member'], true)) {
    // Mark one contact, or the ticked contacts, as members (current or lapsed) so renewal reminders go to them.
    $tier = row('SELECT * FROM tiers WHERE id = ?', [p_int('tier_id')]);
    $expires = parse_member_date(p('expires'));
    $ids = p('action') === 'member' ? [p_int('id')] : array_map('intval', (array)($_POST['ids'] ?? []));
    $back = p('action') === 'member' ? '/admin/crm/contacts?edit=' . p_int('id') . '#edit' : '/admin/crm/contacts';
    if (!$tier || !$expires) { flash_error('Choose a tier and the membership expiry date.'); redirect($back); }
    if (!$ids) { flash_error('Tick at least one contact first.'); redirect($back); }
    $done = ['active' => 0, 'expired' => 0, 'cancelled' => 0];
    foreach ($ids as $cid) {
        $c = row('SELECT * FROM contacts WHERE id = ?', [$cid]);
        if (!$c) continue;
        $r = make_member($c['email'], ['tier_id' => $tier['id'], 'expires' => $expires, 'joined' => parse_member_date(p('joined'))]);
        $done[$r['status']]++;
        $last = $r['member_id'];
    }
    flash("Saved as {$tier['name']} members: {$done['active']} active, {$done['expired']} expired. Renewal reminders will go out automatically.");
    redirect(count($ids) === 1 && isset($last) ? '/admin/members/' . $last : '/admin/crm/contacts');
}
if (is_post()) {
    $id = p_int('id');
    if ($id) {
        update('contacts', $id, ['first_name' => p('first_name'), 'last_name' => p('last_name'), 'company' => p('company'), 'phone' => p('phone'),
            'tags' => json_encode(parse_tags(p('tags')), JSON_UNESCAPED_UNICODE), 'subscribed' => p_bool('subscribed') ? 1 : 0]);
    } else {
        if (!valid_email(p('email'))) { flash_error('A valid email is required.'); redirect('/admin/crm/contacts'); }
        crm_upsert(p('email'), ['first_name' => p('first_name'), 'last_name' => p('last_name'), 'company' => p('company'), 'phone' => p('phone'),
            'tags' => parse_tags(p('tags')), 'source' => 'manual', 'subscribed' => p_bool('subscribed')]);
    }
    flash('Contact saved.');
    redirect('/admin/crm/contacts');
}
$search = g('q'); $tag = g('tag'); $sub = g('subscribed');
$all = rows('SELECT c.*, m.id AS member_id, m.status AS member_status, m.expires_at AS member_expires, t.name AS tier_name FROM contacts c
             LEFT JOIN members m ON m.user_id = c.user_id LEFT JOIN tiers t ON t.id = m.tier_id ORDER BY c.created_at DESC, c.id DESC');
$tierList = rows('SELECT * FROM tiers ORDER BY price DESC');
$total = count($all);
$tags = crm_all_tags();
$editing = null;
foreach ($all as $c) if ($c['id'] == g('edit')) $editing = $c;
$list = array_slice(array_values(array_filter($all, fn($c) =>
    ($tag === '' || in_array($tag, json_list($c['tags']), true))
    && ($sub === '' || (string)$c['subscribed'] === $sub)
    && ($search === '' || mb_stripos("{$c['email']} {$c['first_name']} {$c['last_name']} {$c['company']}", $search) !== false))), 0, 500);
?>
<div class="row-between"><h1 class="h2">Contacts <span class="text-muted text-lg">(<?= $total ?>)</span></h1><a href="<?= u('/admin/export?type=contacts&tag=' . urlencode($tag)) ?>" class="btn btn-outline btn-sm">Export CSV</a></div>
<p class="text-sm text-muted">Contacts are added automatically from signups, event registrations, the newsletter form and the contact form. You can also add or import them here.</p>
<form class="filters">
    <input name="q" value="<?= e($search) ?>" placeholder="Search" class="input">
    <select name="tag" class="input"><option value="">All tags</option><?php foreach ($tags as $t): ?><option<?= sel($t === $tag) ?>><?= e($t) ?></option><?php endforeach ?></select>
    <select name="subscribed" class="input"><option value="">Any subscription</option><option value="1"<?= sel($sub === '1') ?>>Subscribed</option><option value="0"<?= sel($sub === '0') ?>>Unsubscribed</option></select>
    <button class="btn btn-primary">Filter</button>
</form>
<form method="post" class="card flush">
    <?= csrf_field() ?><input type="hidden" name="action" value="bulk_member">
    <div class="filters" style="padding:12px 20px;margin:0">
        <span class="text-sm bold">Mark ticked contacts as members:</span>
        <select name="tier_id" class="input" aria-label="Tier"><option value="">Tier…</option><?php foreach ($tierList as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?> · <?= money($t['price']) ?></option><?php endforeach ?></select>
        <label class="text-sm">Expires <input type="date" name="expires" class="input"></label>
        <button class="btn btn-outline btn-sm">Mark as members</button>
    </div>
    <table class="table">
        <thead><tr><th><input type="checkbox" aria-label="Tick all" onclick="for (const b of this.form.querySelectorAll('input[name=&quot;ids[]&quot;]')) b.checked = this.checked"></th><th>Contact</th><th>Company</th><th>Membership</th><th>Tags</th><th>Source</th><th>Subscribed</th><th>Added</th></tr></thead>
        <tbody>
        <?php foreach ($list as $c): ?>
            <tr><td><input type="checkbox" name="ids[]" value="<?= $c['id'] ?>" aria-label="Tick <?= e($c['email']) ?>"></td><td><a href="?edit=<?= $c['id'] ?>#edit"><?= e($c['email']) ?></a><div class="text-xs text-muted"><?= e(trim($c['first_name'] . ' ' . $c['last_name'])) ?></div></td><td><?= e($c['company']) ?></td>
                <td><?php if ($c['member_id']): ?><a href="<?= u('/admin/members/' . $c['member_id']) ?>"><?= badge($c['member_status']) ?></a><div class="text-xs text-muted"><?= e($c['tier_name']) ?> · <?= fmt_date($c['member_expires']) ?></div><?php else: ?><span class="text-muted">—</span><?php endif ?></td>
                <td><?php foreach (json_list($c['tags']) as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach ?></td><td><?= e($c['source']) ?></td><td><?= $c['subscribed'] ? 'Yes' : 'No' ?></td><td><?= fmt_date($c['created_at']) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <p class="text-xs text-muted" style="padding:0 20px 16px">Status follows the expiry date: a future date makes them active (renewal reminders 30 and 7 days before), a past date makes them expired (reminders 30 and 90 days after). They are not emailed when you mark them. Different dates per person? Use <a href="<?= u('/admin/members?import=1#import') ?>">Import members</a> on the Members page.</p>
</form>
<div class="grid-2">
    <div class="card" id="edit">
        <h2 class="h3 mb-2"><?= $editing ? 'Edit ' . e($editing['email']) : 'Add contact' ?></h2>
        <form method="post" class="form-grid">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $editing['id'] ?? 0 ?>">
            <input name="email" type="email" value="<?= e($editing['email'] ?? '') ?>"<?= $editing ? ' readonly' : '' ?> placeholder="Email" class="input span-all" required>
            <input name="first_name" value="<?= e($editing['first_name'] ?? '') ?>" placeholder="First name" class="input">
            <input name="last_name" value="<?= e($editing['last_name'] ?? '') ?>" placeholder="Last name" class="input">
            <input name="company" value="<?= e($editing['company'] ?? '') ?>" placeholder="Company" class="input">
            <input name="phone" value="<?= e($editing['phone'] ?? '') ?>" placeholder="Phone" class="input">
            <input name="tags" value="<?= e(implode(', ', json_list($editing['tags'] ?? '[]'))) ?>" placeholder="Tags, comma separated" class="input span-all">
            <label class="check"><input type="checkbox" name="subscribed" value="1"<?= chk(!$editing || $editing['subscribed']) ?>> Subscribed to mailings</label>
            <div><button class="btn btn-primary">Save contact</button></div>
        </form>
        <?php if ($editing): ?>
            <hr>
            <h3 class="h3 mb-2"><?= $editing['member_id'] ? 'Membership' : 'Mark as member' ?></h3>
            <?php if ($editing['member_id']): ?>
                <p class="text-sm"><?= badge($editing['member_status']) ?> <?= e($editing['tier_name']) ?>, expires <?= fmt_date($editing['member_expires']) ?>. <a href="<?= u('/admin/members/' . $editing['member_id']) ?>">Open member record</a></p>
            <?php else: ?>
                <p class="text-xs text-muted mb-2">For a current or past member. A future expiry date makes them active; a past one makes them expired, and they'll get reminders to renew.</p>
                <form method="post" class="form-grid">
                    <?= csrf_field() ?><input type="hidden" name="action" value="member"><input type="hidden" name="id" value="<?= $editing['id'] ?>">
                    <label class="label span-all">Tier<select name="tier_id" class="input" required><?php foreach ($tierList as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?> · <?= money($t['price']) ?></option><?php endforeach ?></select></label>
                    <label class="label">Member since (optional)<input type="date" name="joined" class="input"></label>
                    <label class="label">Membership expires<input type="date" name="expires" class="input" required></label>
                    <div><button class="btn btn-gold">Save as member</button></div>
                </form>
            <?php endif ?>
        <?php endif ?>
    </div>
    <div class="card">
        <h2 class="h3">Import CSV</h2>
        <p class="text-xs text-muted mb-2">Columns: email, first_name, last_name, company, phone, tags (separate tags with ;). Existing emails are updated, not duplicated.</p>
        <form method="post" enctype="multipart/form-data" class="stack-sm">
            <?= csrf_field() ?><input type="hidden" name="action" value="import">
            <input type="file" name="file" accept=".csv,text/csv" class="input">
            <textarea name="csv" rows="4" placeholder="…or paste rows:&#10;ana@example.com,Ana,Pérez,Andes Imports,305-555-0100,importer;miami" class="input"></textarea>
            <input name="tags" placeholder="Add these tags to every imported contact (optional)" class="input">
            <div><button class="btn btn-outline">Import</button></div>
        </form>
    </div>
</div>
