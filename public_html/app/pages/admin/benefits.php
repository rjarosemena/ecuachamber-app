<?php
require_staff();
$title = 'Member benefits';
if (is_post()) {
    $id = p_int('id');
    if (p('title') === '') { flash_error('Title is required.'); redirect('/admin/benefits'); }
    $url = p('url');
    if ($url !== '' && !preg_match('#^https?://#i', $url)) { flash_error('The redeem link must start with https://'); redirect('/admin/benefits'); }
    $data = ['title' => p('title'), 'partner' => p('partner'), 'category' => p('category') !== '' ? p('category') : 'General', 'description' => p('description'),
        'code' => p('code'), 'url' => $url, 'min_level' => max(1, p_int('min_level', 1)), 'active' => p_bool('active') ? 1 : 0];
    if ($id) update('benefits', $id, $data); else insert('benefits', $data);
    flash('Benefit saved.');
    redirect('/admin/benefits');
}
$list = rows('SELECT * FROM benefits ORDER BY category, title');
$list[] = null;
?>
<h1 class="h2">Member benefits</h1>
<p class="text-sm text-muted">Min. tier level: 1 Estudiante, 2 Emprendedor, 3 Empresarial, 4 Corporativo, 5 Benefactor (see Tiers).</p>
<?php foreach ($list as $b): ?>
    <details class="card">
        <summary><?= $b === null ? '+ New benefit' : e("{$b['title']} · {$b['partner']} · level {$b['min_level']}" . ($b['active'] ? '' : ' · inactive')) ?></summary>
        <form method="post" class="form-grid cols-3">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?? 0 ?>">
            <input name="title" value="<?= e($b['title'] ?? '') ?>" placeholder="Title" class="input" required>
            <input name="partner" value="<?= e($b['partner'] ?? '') ?>" placeholder="Partner" class="input">
            <input name="category" value="<?= e($b['category'] ?? '') ?>" placeholder="Category" class="input">
            <textarea name="description" rows="2" placeholder="Description" class="input span-all"><?= e($b['description'] ?? '') ?></textarea>
            <input name="code" value="<?= e($b['code'] ?? '') ?>" placeholder="Member code" class="input">
            <input name="url" value="<?= e($b['url'] ?? '') ?>" placeholder="Redeem URL (https://)" class="input">
            <label class="label">Min. tier level<input name="min_level" type="number" min="1" value="<?= e($b['min_level'] ?? 1) ?>" class="input"></label>
            <label class="check"><input type="checkbox" name="active" value="1"<?= chk($b === null || $b['active']) ?>> Active</label>
            <div><button class="btn btn-primary">Save</button></div>
        </form>
    </details>
<?php endforeach ?>
