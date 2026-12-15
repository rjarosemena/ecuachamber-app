<?php
require_staff();
$title = 'Campaigns';
if (is_post()) {
    if (p('name') === '' || p('subject') === '' || p('body') === '') { flash_error('Name, subject and body are required.'); redirect('/admin/crm/campaigns'); }
    $segId = (int)(val('SELECT id FROM segments WHERE id = ?', [p_int('segment_id')]) ?? 0);
    $id = insert('campaigns', ['name' => p('name'), 'subject' => p('subject'), 'body' => $_POST['body'], 'segment_id' => $segId ?: null, 'status' => 'draft', 'created_at' => now_utc()]);
    redirect("/admin/crm/campaigns/$id");
}
$campaigns = rows('SELECT c.*, s.name AS segment_name FROM campaigns c LEFT JOIN segments s ON s.id = c.segment_id WHERE c.kind = ? ORDER BY c.created_at DESC, c.id DESC', ['campaign']);
$segments = rows('SELECT * FROM segments ORDER BY name');
?>
<h1 class="h2">Campaigns</h1>
<p class="text-sm text-muted">One-off emails. Monthly newsletters, which need an admin's approval, are under <a href="<?= u('/admin/crm/newsletters') ?>">Newsletters</a>.</p>
<div class="card flush">
    <table class="table">
        <thead><tr><th>Campaign</th><th>Audience</th><th>Status</th><th>Sent</th><th>Recipients</th></tr></thead>
        <tbody>
        <?php foreach ($campaigns as $c): ?>
            <tr><td><a href="<?= u('/admin/crm/campaigns/' . $c['id']) ?>" class="bold"><?= e($c['name']) ?></a><div class="text-xs text-muted"><?= e($c['subject']) ?></div></td><td><?= e($c['segment_name'] ?? 'All subscribed') ?></td>
                <td><?= badge($c['status']) ?></td><td><?= fmt_date($c['sent_at']) ?></td><td><?= $c['recipient_count'] > 0 ? $c['recipient_count'] : '—' ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<details class="card"<?= $campaigns ? '' : ' open' ?>>
    <summary>+ New campaign</summary>
    <form method="post" class="stack-sm">
        <?= csrf_field() ?>
        <div class="form-grid">
            <input name="name" placeholder="Internal name" class="input" required>
            <select name="segment_id" class="input"><option value="">All subscribed contacts</option><?php foreach ($segments as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach ?></select>
        </div>
        <input name="subject" placeholder="Email subject" class="input" required>
        <textarea name="body" rows="8" placeholder="Hi {{firstName}},&#10;&#10;Write your message. Blank lines separate paragraphs, **bold** works." class="input" required></textarea>
        <div><button class="btn btn-primary">Save draft</button></div>
    </form>
</details>
