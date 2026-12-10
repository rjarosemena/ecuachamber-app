<?php
require_staff();
$id = (int)$params[0];
$c = row('SELECT * FROM campaigns WHERE id = ?', [$id]);
if (!$c) not_found();
$self = "/admin/crm/campaigns/$id";
if (is_post() && p('action') === 'send') {
    try { flash('Campaign sent to ' . crm_send_campaign($id) . ' recipient(s).'); }
    catch (RuntimeException $ex) { flash_error($ex->getMessage()); }
    redirect($self);
}
if (is_post()) {
    if ($c['status'] === 'sent') { flash_error("A sent campaign can't be edited."); redirect($self); }
    $segId = (int)(val('SELECT id FROM segments WHERE id = ?', [p_int('segment_id')]) ?? 0);
    update('campaigns', $id, ['name' => p('name'), 'subject' => p('subject'), 'body' => (string)($_POST['body'] ?? ''), 'segment_id' => $segId ?: null]);
    flash('Draft saved.');
    redirect($self);
}
$title = $c['name'];
$segment = $c['segment_id'] ? row('SELECT * FROM segments WHERE id = ?', [$c['segment_id']]) : null;
$segments = rows('SELECT * FROM segments ORDER BY name');
$recipients = crm_resolve(segment_rules($segment));
$preview = render_email(crm_personalize($c['body'], ['first_name' => 'Ana', 'company' => 'Andes Imports']), '#');
$failed = (int)val('SELECT COUNT(*) FROM campaign_sends WHERE campaign_id = ? AND success = 0', [$id]);
$count = count($recipients);
?>
<a href="<?= u('/admin/crm/campaigns') ?>" class="text-sm">← Campaigns</a>
<div class="row"><h1 class="h2"><?= e($c['name']) ?></h1><?= badge($c['status']) ?></div>
<div class="grid-2">
    <div class="stack">
        <?php if ($c['status'] === 'draft'): ?>
            <div class="card">
                <form method="post" class="stack-sm">
                    <?= csrf_field() ?>
                    <input name="name" value="<?= e($c['name']) ?>" class="input" aria-label="Name">
                    <select name="segment_id" class="input"><option value="">All subscribed contacts</option><?php foreach ($segments as $s): ?><option value="<?= $s['id'] ?>"<?= sel($s['id'] == $c['segment_id']) ?>><?= e($s['name']) ?></option><?php endforeach ?></select>
                    <input name="subject" value="<?= e($c['subject']) ?>" class="input" aria-label="Subject">
                    <textarea name="body" rows="10" class="input" aria-label="Body"><?= e($c['body']) ?></textarea>
                    <p class="text-xs text-muted">Merge fields: {{firstName}}, {{company}}</p>
                    <div><button class="btn btn-outline">Save draft</button></div>
                </form>
            </div>
            <div class="card stack-sm">
                <h2 class="h3">Send</h2>
                <p class="text-sm">Audience: <strong><?= e($segment['name'] ?? 'All subscribed contacts') ?></strong> · <strong><?= $count ?></strong> recipients</p>
                <p class="text-xs text-muted"><?= e(implode(', ', array_column(array_slice($recipients, 0, 8), 'email'))) ?><?= $count > 8 ? '…' : '' ?></p>
                <form method="post" onsubmit="return confirm('Send this campaign to <?= $count ?> recipients now?')">
                    <?= csrf_field() ?><input type="hidden" name="action" value="send">
                    <button class="btn btn-gold"<?= $count === 0 ? ' disabled' : '' ?>>Send to <?= $count ?> recipients now</button>
                </form>
                <p class="text-xs text-muted">Shared hosting sends one email at a time. For lists over a few hundred, use the Resend provider (see README).</p>
            </div>
        <?php else: ?>
            <div class="card stack-sm">
                <div class="notice notice-success">Sent <?= fmt_when($c['sent_at']) ?> to <?= $c['recipient_count'] ?> recipients.</div>
                <p class="text-sm">Subject: <strong><?= e($c['subject']) ?></strong></p>
                <p class="text-sm"><?= $failed ?> failed deliveries.</p>
                <p class="text-xs text-muted">Open and click tracking arrives with the real email provider (through its webhooks).</p>
            </div>
        <?php endif ?>
    </div>
    <div><div class="label">Preview</div><iframe title="Preview" srcdoc="<?= e($preview) ?>" sandbox="" class="preview-frame"></iframe></div>
</div>
