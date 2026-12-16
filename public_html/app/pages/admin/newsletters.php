<?php
$me = require_staff();
$title = 'Newsletters';
$self = '/admin/crm/newsletters';
$newKey = null;

if (is_post()) {
    $action = p('action');
    if ($action === 'import') {
        $raw = '';
        if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) $raw = (string)file_get_contents($_FILES['file']['tmp_name']);
        if (trim($raw) === '') $raw = (string)($_POST['json'] ?? '');
        $data = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $raw), true);
        if (!is_array($data)) { flash_error('That file is not a newsletter file (.json). Choose the file Claude prepared and try again.'); redirect($self); }
        try {
            [$id, $result] = nl_import($data, 'import');
            flash('Newsletter ' . ($result === 'created' ? 'imported' : 'replaced') . ' as a draft. Review it, then approve it.');
            redirect('/admin/crm/campaigns/' . $id);
        } catch (RuntimeException $ex) { flash_error($ex->getMessage()); redirect($self); }
    }
    if ($action === 'create') {
        $period = p('period');
        try {
            if (!nl_valid_period($period)) throw new RuntimeException('Pick a month.');
            if ($n = nl_find($period)) redirect('/admin/crm/campaigns/' . $n['id']);
            [$id] = nl_save_draft($period, 'Boletín ' . nl_period_label($period, 'es') . ' | ' . site('short_name') . ' Newsletter', nl_template($period), 'manual');
            redirect('/admin/crm/campaigns/' . $id);
        } catch (RuntimeException $ex) { flash_error($ex->getMessage()); redirect($self); }
    }
    // Settings and API key: admins only.
    require_admin();
    if ($action === 'settings') {
        set_setting('newsletter_enabled', p_bool('enabled') ? '1' : '0');
        set_setting('newsletter_create_day', (string)max(1, min(28, p_int('create_day', 3))));
        set_setting('newsletter_send_day', (string)max(1, min(28, p_int('send_day', 10))));
        set_setting('newsletter_send_hour', (string)max(0, min(23, p_int('send_hour', 9))));
        $segId = (int)(val('SELECT id FROM segments WHERE id = ?', [p_int('segment_id')]) ?? 0);
        set_setting('newsletter_segment_id', $segId ? (string)$segId : '');
        flash('Newsletter settings saved.');
        redirect($self);
    }
    if ($action === 'key') $newKey = nl_generate_api_key();
    if ($action === 'revoke') { set_setting('newsletter_api_key_hash', ''); set_setting('newsletter_api_key_hint', ''); flash('Upload key turned off.'); redirect($self); }
}

$list = rows("SELECT c.*, s.name AS segment_name FROM campaigns c LEFT JOIN segments s ON s.id = c.segment_id WHERE c.kind IN ('newsletter', 'special') ORDER BY c.period DESC, c.kind");
$segments = rows('SELECT * FROM segments ORDER BY name');
$cronLast = setting('newsletter_cron_last_run');
$waiting = (int)val("SELECT COUNT(*) FROM campaigns WHERE kind IN ('newsletter', 'special') AND status = 'approved'");
$hint = (string)setting('newsletter_api_key_hint', '');
$period = nl_current_period();
$originLabel = ['api' => 'Uploaded by Claude', 'import' => 'Imported file', 'auto' => 'Template (automatic)', 'manual' => 'Written in admin'];
?>
<div class="row"><h1 class="h2">Monthly newsletters</h1></div>
<p class="text-sm text-muted">Each month a newsletter draft arrives here (uploaded by Claude, imported from a file, or created from the template on day <?= e(nl_setting('newsletter_create_day')) ?>). Admins are emailed, an admin reviews and approves it, and the cron job sends it at the approved time. <strong>Nothing is sent without approval.</strong></p>

<?php if (!$cronLast): ?>
    <div class="notice notice-error">The cron job has not run yet, so approved newsletters will not go out on their own. Set it up in cPanel &gt; Cron Jobs (see the upgrade guide), or use "Send now" on an approved newsletter.</div>
<?php elseif ($waiting && strtotime($cronLast . ' UTC') < time() - 3 * 3600): ?>
    <div class="notice notice-error">The cron job last ran <?= fmt_when($cronLast) ?>. Check cPanel &gt; Cron Jobs: approved newsletters are waiting.</div>
<?php endif ?>

<?php if ($newKey): ?>
    <div class="notice notice-success stack-sm">
        <strong>New upload key. Copy it now: it is shown only once.</strong>
        <input class="input" readonly value="<?= e($newKey) ?>" onclick="this.select()">
        <span class="text-xs">Give it to Claude in the project chat so the monthly newsletter can be uploaded here as a draft. Any older key stopped working.</span>
    </div>
<?php endif ?>

<div class="card flush">
    <table class="table">
        <thead><tr><th>Month</th><th>Subject</th><th>Source</th><th>Status</th><th>Send time</th><th>Recipients</th></tr></thead>
        <tbody>
        <?php foreach ($list as $n): ?>
            <tr>
                <td><a href="<?= u('/admin/crm/campaigns/' . $n['id']) ?>" class="bold"><?= e(nl_period_label($n['period'], 'en')) ?></a><?php if ($n['kind'] === 'special'): ?><div class="text-xs text-muted"><?= e($n['name']) ?></div><?php endif ?></td>
                <td class="text-sm"><?= e($n['subject']) ?></td>
                <td class="text-xs"><?= e($originLabel[$n['origin']] ?? $n['origin']) ?></td>
                <td><?= $n['status'] === 'draft' ? '<span class="badge badge-amber">needs approval</span>' : badge($n['status']) ?></td>
                <td class="text-sm"><?= $n['status'] === 'sent' ? fmt_when($n['sent_at']) : ($n['scheduled_at'] ? fmt_when($n['scheduled_at']) : '—') ?></td>
                <td><?= $n['recipient_count'] > 0 ? $n['recipient_count'] : '—' ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$list): ?><tr><td colspan="6" class="text-muted text-sm">No newsletters yet.</td></tr><?php endif ?>
        </tbody>
    </table>
</div>

<div class="grid-2">
    <div class="card stack-sm">
        <h2 class="h3">Import a newsletter file</h2>
        <p class="text-sm text-muted">Choose the <code>.json</code> file Claude prepared (for example <em>newsletter-2027-01.json</em>). It becomes a draft for approval.</p>
        <form method="post" enctype="multipart/form-data" class="stack-sm">
            <?= csrf_field() ?><input type="hidden" name="action" value="import">
            <input type="file" name="file" accept=".json,application/json" class="input" required>
            <div><button class="btn btn-primary">Import as draft</button></div>
        </form>
    </div>
    <div class="card stack-sm">
        <h2 class="h3">Start one by hand</h2>
        <p class="text-sm text-muted">Creates a draft from the template, with the new members and upcoming events filled in from the app.</p>
        <form method="post" class="row">
            <?= csrf_field() ?><input type="hidden" name="action" value="create">
            <input type="month" name="period" value="<?= e($period) ?>" class="input" required style="max-width:12rem">
            <button class="btn btn-outline">Create draft</button>
        </form>
    </div>
</div>

<?php if (is_admin()): ?>
<div class="grid-2">
    <details class="card">
        <summary>Settings</summary>
        <form method="post" class="stack-sm">
            <?= csrf_field() ?><input type="hidden" name="action" value="settings">
            <label class="row text-sm"><input type="checkbox" name="enabled" value="1"<?= chk(nl_setting('newsletter_enabled') === '1') ?>> Create a template draft automatically if none has arrived</label>
            <label class="text-sm">Day of the month to create it <input type="number" name="create_day" min="1" max="28" value="<?= e(nl_setting('newsletter_create_day')) ?>" class="input"></label>
            <label class="text-sm">Suggested send day <input type="number" name="send_day" min="1" max="28" value="<?= e(nl_setting('newsletter_send_day')) ?>" class="input"></label>
            <label class="text-sm">Suggested send hour (0–23, <?= e(site('timezone')) ?>) <input type="number" name="send_hour" min="0" max="23" value="<?= e(nl_setting('newsletter_send_hour')) ?>" class="input"></label>
            <label class="text-sm">Audience
                <select name="segment_id" class="input"><option value="">All subscribed contacts</option><?php foreach ($segments as $s): ?><option value="<?= $s['id'] ?>"<?= sel((string)$s['id'] === nl_setting('newsletter_segment_id')) ?>><?= e($s['name']) ?></option><?php endforeach ?></select>
            </label>
            <div><button class="btn btn-primary">Save settings</button></div>
        </form>
    </details>
    <details class="card"<?= $newKey ? ' open' : '' ?>>
        <summary>Upload key for Claude</summary>
        <div class="stack-sm">
            <p class="text-sm">Lets Claude upload each month's newsletter here <strong>as a draft</strong>. The key cannot approve or send anything.</p>
            <p class="text-sm">Status: <?= $hint !== '' ? '<strong>on</strong> (' . e($hint) . ')' : '<strong>off</strong>' ?></p>
            <p class="text-xs text-muted">Upload address: <code><?= e(abs_url('/api/newsletters')) ?></code></p>
            <form method="post" class="row">
                <?= csrf_field() ?>
                <button class="btn btn-outline" name="action" value="key"><?= $hint !== '' ? 'Make a new key' : 'Make a key' ?></button>
                <?php if ($hint !== ''): ?><button class="btn btn-outline" name="action" value="revoke">Turn off</button><?php endif ?>
            </form>
        </div>
    </details>
</div>
<?php endif ?>
