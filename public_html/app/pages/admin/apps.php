<?php
require_staff();
$title = 'Vendor apps';
if (is_post()) {
    $id = p_int('id'); $url = p('url');
    if (p('name') === '' || !preg_match('#^https?://[^\s]+$#i', $url)) { flash_error('Name and a full https:// URL are required.'); redirect('/admin/apps'); }
    $data = ['name' => p('name'), 'vendor' => p('vendor'), 'description' => p('description'), 'url' => $url,
        'access_type' => p('access_type') === 'token' ? 'token' : 'link', 'min_level' => max(1, p_int('min_level', 1)), 'active' => p_bool('active') ? 1 : 0];
    if ($id) update('vendor_apps', $id, $data); else insert('vendor_apps', $data);
    flash('App saved.');
    redirect('/admin/apps');
}
$list = rows('SELECT a.*, (SELECT COUNT(*) FROM app_launches l WHERE l.vendor_app_id = a.id) AS launches FROM vendor_apps a ORDER BY a.name');
$list[] = null;
?>
<h1 class="h2">Vendor apps</h1>
<p class="text-sm text-muted">Member-only web apps from vendor partners. With "signed member token", members arrive at the vendor URL with <code>?ec_token=</code>, an HS256 JWT signed with <code>vendor_sso_secret</code> from <code>app/config.php</code> that the vendor verifies to sign them in.</p>
<?php foreach ($list as $a): ?>
    <details class="card">
        <summary><?= $a === null ? '+ New vendor app' : e("{$a['name']} · {$a['vendor']} · {$a['launches']} launches") ?></summary>
        <form method="post" class="form-grid cols-3">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?? 0 ?>">
            <input name="name" value="<?= e($a['name'] ?? '') ?>" placeholder="App name" class="input" required>
            <input name="vendor" value="<?= e($a['vendor'] ?? '') ?>" placeholder="Vendor" class="input">
            <input name="url" value="<?= e($a['url'] ?? '') ?>" placeholder="https://app.vendor.com/login" class="input" required>
            <textarea name="description" rows="2" placeholder="Description" class="input span-all"><?= e($a['description'] ?? '') ?></textarea>
            <label class="label">Sign-in method<select name="access_type" class="input"><option value="link"<?= sel(($a['access_type'] ?? '') === 'link') ?>>Plain link</option><option value="token"<?= sel(($a['access_type'] ?? '') === 'token') ?>>Signed member token (SSO handoff)</option></select></label>
            <label class="label">Min. tier level<input name="min_level" type="number" min="1" value="<?= e($a['min_level'] ?? 1) ?>" class="input"></label>
            <label class="check"><input type="checkbox" name="active" value="1"<?= chk($a === null || $a['active']) ?>> Active</label>
            <div><button class="btn btn-primary">Save</button></div>
        </form>
    </details>
<?php endforeach ?>
