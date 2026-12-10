<?php
require_staff();
$id = isset($params[0]) && $params[0] !== '' ? (int)$params[0] : null;
$ev = $id ? row('SELECT * FROM events WHERE id = ?', [$id]) : null;
if ($id && !$ev) not_found();
$self = '/admin/events/edit' . ($id ? "/$id" : '');

if (is_post()) {
    $action = p('action');
    if ($action === 'checkin') {
        q('UPDATE registrations SET checked_in = 1 - checked_in WHERE id = ? AND event_id = ?', [p_int('reg_id'), $id]);
        redirect($self);
    }
    if ($action === 'status') {
        $s = p('status') === 'cancelled' ? 'cancelled' : 'confirmed';
        q('UPDATE registrations SET status = ? WHERE id = ? AND event_id = ?', [$s, p_int('reg_id'), $id]);
        redirect($self);
    }
    $titleIn = p('title');
    if ($titleIn === '' || p('starts') === '') { flash_error('Title and start date/time are required.'); redirect($self); }
    $slug = slugify(p('slug') !== '' ? p('slug') : $titleIn);
    if (val('SELECT id FROM events WHERE slug = ? AND id <> ?', [$slug, $id ?? 0])) { flash_error('Another event already uses that URL slug.'); redirect($self); }
    $data = ['title' => $titleIn, 'slug' => $slug, 'summary' => p('summary'), 'description' => p('description'), 'location' => p('location'),
        'starts_at' => to_utc(p('starts')), 'ends_at' => p('ends') !== '' ? to_utc(p('ends')) : null,
        'capacity' => p_int('capacity') > 0 ? p_int('capacity') : null, 'member_price' => max(0, (float)p('member_price')), 'public_price' => max(0, (float)p('public_price')),
        'members_only' => p_bool('members_only') ? 1 : 0, 'published' => p_bool('published') ? 1 : 0];
    if ($id) update('events', $id, $data); else $id = insert('events', $data);
    flash('Event saved.');
    redirect("/admin/events/edit/$id");
}
$title = $ev['title'] ?? 'New event';
$regs = $ev ? rows('SELECT * FROM registrations WHERE event_id = ? ORDER BY name', [$id]) : [];
$activeRegs = array_filter($regs, fn($r) => $r['status'] !== 'cancelled');
?>
<a href="<?= u('/admin/events') ?>" class="text-sm">← Events</a>
<div class="row-between">
    <h1 class="h2"><?= e($title) ?></h1>
    <?php if ($ev): ?>
        <div class="row"><a href="<?= u('/events/' . $ev['slug']) ?>" target="_blank" class="btn btn-outline btn-sm">View public page ↗</a><a href="<?= u('/admin/export?type=attendees&event_id=' . $id) ?>" class="btn btn-outline btn-sm">Export attendees CSV</a></div>
    <?php endif ?>
</div>
<div class="card">
    <form method="post" class="form-grid cols-4">
        <?= csrf_field() ?>
        <label class="label" style="grid-column:span 3">Title<input name="title" value="<?= e($ev['title'] ?? '') ?>" class="input" required></label>
        <label class="label">URL slug<input name="slug" value="<?= e($ev['slug'] ?? '') ?>" placeholder="auto" class="input"></label>
        <label class="label">Starts<input type="datetime-local" name="starts" value="<?= input_datetime($ev['starts_at'] ?? null) ?>" class="input" required></label>
        <label class="label">Ends<input type="datetime-local" name="ends" value="<?= input_datetime($ev['ends_at'] ?? null) ?>" class="input"></label>
        <label class="label" style="grid-column:span 2">Location<input name="location" value="<?= e($ev['location'] ?? '') ?>" class="input"></label>
        <label class="label">Member price (USD)<input name="member_price" type="number" step="0.01" min="0" value="<?= e($ev['member_price'] ?? 0) ?>" class="input"></label>
        <label class="label">Public price (USD)<input name="public_price" type="number" step="0.01" min="0" value="<?= e($ev['public_price'] ?? 0) ?>" class="input"></label>
        <label class="label">Capacity<input name="capacity" type="number" min="0" value="<?= e($ev['capacity'] ?? '') ?>" placeholder="unlimited" class="input"></label>
        <div class="stack-sm" style="align-self:end">
            <label class="check"><input type="checkbox" name="members_only" value="1"<?= chk(!empty($ev['members_only'])) ?>> Members only</label>
            <label class="check"><input type="checkbox" name="published" value="1"<?= chk(!$ev || $ev['published']) ?>> Published</label>
        </div>
        <label class="label span-all">Summary<input name="summary" value="<?= e($ev['summary'] ?? '') ?>" class="input"></label>
        <label class="label span-all">Description<textarea name="description" rows="6" class="input"><?= e($ev['description'] ?? '') ?></textarea></label>
        <div><button class="btn btn-primary"><?= $ev ? 'Save event' : 'Create event' ?></button></div>
    </form>
</div>
<?php if ($ev): ?>
    <div class="card flush">
        <div style="padding:16px 20px"><h2 class="h3">Registrations</h2>
            <p class="text-sm text-muted"><?= array_sum(array_column($activeRegs, 'tickets')) ?> tickets<?= $ev['capacity'] !== null ? ' of ' . $ev['capacity'] : '' ?> · <?= count(array_filter($activeRegs, fn($r) => $r['checked_in'])) ?>/<?= count($activeRegs) ?> parties checked in</p></div>
        <table class="table">
            <thead><tr><th>Name</th><th>Company</th><th>Email</th><th>Tickets</th><th>Paid</th><th>Status</th><th>Check-in</th></tr></thead>
            <tbody>
            <?php foreach ($regs as $r): ?>
                <tr>
                    <td><?= e($r['name']) ?></td><td><?= e($r['company']) ?></td><td><?= e($r['email']) ?></td><td><?= $r['tickets'] ?></td><td><?= money($r['amount']) ?></td>
                    <td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="reg_id" value="<?= $r['id'] ?>"><?= badge($r['status']) ?>
                        <?php if ($r['status'] !== 'cancelled'): ?><button name="status" value="cancelled" class="link-btn danger">cancel</button><?php else: ?><button name="status" value="confirmed" class="link-btn">restore</button><?php endif ?></form></td>
                    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="checkin"><input type="hidden" name="reg_id" value="<?= $r['id'] ?>"><button class="btn btn-sm <?= $r['checked_in'] ? 'check-in' : 'btn-outline' ?>"><?= $r['checked_in'] ? '✔ In' : 'Check in' ?></button></form></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
        <?php if (!$regs): ?><div class="empty" style="margin:0 20px 20px">No registrations yet.</div><?php endif ?>
    </div>
<?php endif ?>
