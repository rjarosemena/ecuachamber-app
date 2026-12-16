<?php
$me = require_staff();
$id = (int)$params[0];
$c = row('SELECT * FROM campaigns WHERE id = ?', [$id]);
if (!$c) not_found();
$self = "/admin/crm/campaigns/$id";
$isNl = in_array($c['kind'], ['newsletter', 'special'], true);
$action = is_post() ? p('action') : '';

if ($action === 'send') {
    // Regular campaigns: staff send from the draft. Newsletters: only an admin, and only once approved.
    if ($isNl) require_admin();
    try { flash(($isNl ? 'Newsletter' : 'Campaign') . ' sent to ' . crm_send_campaign($id) . ' recipient(s).'); }
    catch (RuntimeException $ex) { flash_error($ex->getMessage()); }
    redirect($self);
}
if ($isNl && in_array($action, ['approve', 'unapprove', 'delete'], true)) {
    require_admin();
    try {
        if ($action === 'approve') {
            $when = p('send_at');
            $sendAt = $when === '' ? now_utc() : to_utc(str_replace('T', ' ', $when) . ':00');
            if ($sendAt < now_utc()) $sendAt = now_utc();
            nl_approve($id, (int)$me['id'], $sendAt);
            flash('Approved. It will be sent ' . ($sendAt <= now_utc() ? 'on the next cron run (within the hour).' : 'on ' . fmt_when($sendAt) . '.'));
        } elseif ($action === 'unapprove') {
            nl_unapprove($id);
            flash('Approval removed. The newsletter is a draft again and will not be sent.');
        } else {
            if ($c['status'] !== 'draft') throw new RuntimeException('Only a draft can be deleted.');
            q('DELETE FROM campaigns WHERE id = ?', [$id]);
            set_setting('newsletter_skipped_' . $c['period'], now_utc()); // don't recreate the template this month
            flash('Draft deleted. No template will be created again for ' . nl_period_label($c['period'], 'en') . '.');
            redirect('/admin/crm/newsletters');
        }
    } catch (RuntimeException $ex) { flash_error($ex->getMessage()); }
    redirect($self);
}
if (is_post()) {
    if ($c['status'] !== 'draft') { flash_error($c['status'] === 'sent' ? "A sent campaign can't be edited." : 'Unapprove this newsletter before editing it.'); redirect($self); }
    $segId = (int)(val('SELECT id FROM segments WHERE id = ?', [p_int('segment_id')]) ?? 0);
    update('campaigns', $id, ['name' => p('name'), 'subject' => p('subject'), 'body' => str_replace("\r", '', (string)($_POST['body'] ?? '')), 'segment_id' => $segId ?: null, 'updated_at' => now_utc()]);
    flash('Draft saved.');
    redirect($self);
}
$title = $c['name'];
$segment = $c['segment_id'] ? row('SELECT * FROM segments WHERE id = ?', [$c['segment_id']]) : null;
$segments = rows('SELECT * FROM segments ORDER BY name');
$recipients = crm_resolve(segment_rules($segment));
$preview = render_email(crm_personalize(nl_expand($c['body'], $c['period']), ['first_name' => 'Ana', 'company' => 'Andes Imports']), '#');
$failed = (int)val('SELECT COUNT(*) FROM campaign_sends WHERE campaign_id = ? AND success = 0', [$id]);
$count = count($recipients);
$approver = $c['approved_by'] ? val('SELECT full_name FROM users WHERE id = ?', [$c['approved_by']]) : null;
?>
<a href="<?= u($isNl ? '/admin/crm/newsletters' : '/admin/crm/campaigns') ?>" class="text-sm">← <?= $isNl ? 'Newsletters' : 'Campaigns' ?></a>
<div class="row"><h1 class="h2"><?= e($c['name']) ?></h1><?= $isNl && $c['status'] === 'draft' ? '<span class="badge badge-amber">needs approval</span>' : badge($c['status']) ?></div>
<div class="grid-2">
    <div class="stack">
        <?php if ($isNl && trim((string)$c['review_notes']) !== ''): ?>
            <details class="card"<?= $c['status'] === 'draft' ? ' open' : '' ?>>
                <summary>Notes and sources for the reviewer (not emailed)</summary>
                <div class="text-sm" style="white-space:pre-wrap;overflow-wrap:anywhere"><?= e($c['review_notes']) ?></div>
            </details>
        <?php endif ?>

        <?php if ($c['status'] === 'draft'): ?>
            <div class="card">
                <form method="post" class="stack-sm">
                    <?= csrf_field() ?>
                    <input name="name" value="<?= e($c['name']) ?>" class="input" aria-label="Name">
                    <select name="segment_id" class="input"><option value="">All subscribed contacts</option><?php foreach ($segments as $s): ?><option value="<?= $s['id'] ?>"<?= sel($s['id'] == $c['segment_id']) ?>><?= e($s['name']) ?></option><?php endforeach ?></select>
                    <input name="subject" value="<?= e($c['subject']) ?>" class="input" aria-label="Subject">
                    <textarea name="body" rows="<?= $isNl ? 22 : 10 ?>" class="input" aria-label="Body"><?= e($c['body']) ?></textarea>
                    <p class="text-xs text-muted">Merge fields: {{firstName}}, {{company}}<?= $isNl ? ', {{new_members}}, {{upcoming_events}} (filled from the app when sent)' : '' ?>.
                        Formatting: blank line = new paragraph, **bold**, ## Heading, "- " for a list, [text](https://link), --- for a divider.</p>
                    <div><button class="btn btn-outline">Save draft</button></div>
                </form>
            </div>
        <?php endif ?>

        <?php if ($isNl && $c['status'] === 'draft'): ?>
            <div class="card stack-sm">
                <h2 class="h3">Approve and schedule</h2>
                <p class="text-sm">Audience: <strong><?= e($segment['name'] ?? 'All subscribed contacts') ?></strong> · <strong><?= $count ?></strong> recipients</p>
                <?php if (is_admin()): ?>
                    <form method="post" class="stack-sm" onsubmit="return confirm('Approve this newsletter for <?= $count ?> recipients?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="approve">
                        <label class="text-sm">Send on (<?= e(site('timezone')) ?>)
                            <input type="datetime-local" name="send_at" value="<?= e(input_datetime(nl_default_send_at($c['period']))) ?>" class="input"></label>
                        <div><button class="btn btn-gold"<?= $count === 0 ? ' disabled' : '' ?>>Approve</button></div>
                    </form>
                    <p class="text-xs text-muted">Save your edits first. After approval the cron job sends it at that time. You can unapprove until then.</p>
                    <form method="post" onsubmit="return confirm('Delete this draft?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
                        <button class="btn btn-outline btn-sm">Delete draft (skip this month)</button>
                    </form>
                <?php else: ?>
                    <p class="text-sm text-muted">An admin must approve this newsletter before it can be sent.</p>
                <?php endif ?>
            </div>
        <?php elseif ($isNl && $c['status'] === 'approved'): ?>
            <div class="card stack-sm">
                <div class="notice notice-success">Approved by <?= e($approver ?? 'an admin') ?> on <?= fmt_when($c['approved_at']) ?>. Sends <?= $c['scheduled_at'] <= now_utc() ? 'on the next cron run' : fmt_when($c['scheduled_at']) ?> to <?= $count ?> recipients.</div>
                <?php if (is_admin()): ?>
                    <div class="row">
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unapprove"><button class="btn btn-outline">Unapprove (back to draft)</button></form>
                        <form method="post" onsubmit="return confirm('Send this newsletter to <?= $count ?> recipients right now?')"><?= csrf_field() ?><input type="hidden" name="action" value="send"><button class="btn btn-gold">Send now</button></form>
                    </div>
                <?php endif ?>
            </div>
        <?php elseif ($c['status'] === 'draft'): ?>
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
