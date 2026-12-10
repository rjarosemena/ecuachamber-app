<?php
require_admin();
$title = 'Membership tiers';
if (is_post()) {
    $id = p_int('id'); $name = p('name');
    if ($name === '') { flash_error('Name is required.'); redirect('/admin/tiers'); }
    $data = ['name' => $name, 'tagline' => p('tagline'), 'description' => p('description'), 'price' => (float)p('price'), 'features' => implode("\n", lines(p('features'))),
        'level' => max(1, p_int('level', 1)), 'featured' => p_bool('featured') ? 1 : 0, 'active' => p_bool('active') ? 1 : 0];
    if ($id) update('tiers', $id, $data);
    else {
        $slug = slugify($name); $base = $slug; $n = 2;
        while (val('SELECT id FROM tiers WHERE slug = ?', [$slug])) $slug = $base . '-' . $n++;
        insert('tiers', $data + ['slug' => $slug]);
    }
    flash("Saved $name.");
    redirect('/admin/tiers');
}
$tiers = rows('SELECT * FROM tiers ORDER BY price DESC');
$tiers[] = null;
?>
<h1 class="h2">Membership tiers</h1>
<p class="text-sm text-muted">Access level controls which benefits and vendor apps a tier unlocks (higher = more).</p>
<?php foreach ($tiers as $t): ?>
    <details class="card">
        <summary><?= $t === null ? '+ New tier' : e("{$t['name']} · " . money($t['price']) . "/yr · level {$t['level']}" . ($t['active'] ? '' : ' (hidden)')) ?></summary>
        <form method="post" class="form-grid cols-4">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $t['id'] ?? 0 ?>">
            <label class="label">Name<input name="name" value="<?= e($t['name'] ?? '') ?>" class="input" required></label>
            <label class="label">Price (USD/yr)<input name="price" type="number" step="0.01" min="0" value="<?= e($t['price'] ?? '') ?>" class="input" required></label>
            <label class="label">Access level<input name="level" type="number" min="1" value="<?= e($t['level'] ?? 1) ?>" class="input"></label>
            <label class="label">Tagline<input name="tagline" value="<?= e($t['tagline'] ?? '') ?>" class="input"></label>
            <label class="label span-all">Description<textarea name="description" rows="2" class="input"><?= e($t['description'] ?? '') ?></textarea></label>
            <label class="label span-all">Features (one per line)<textarea name="features" rows="4" class="input"><?= e($t['features'] ?? '') ?></textarea></label>
            <label class="check"><input type="checkbox" name="featured" value="1"<?= chk(!empty($t['featured'])) ?>> Highlight as most popular</label>
            <label class="check"><input type="checkbox" name="active" value="1"<?= chk($t === null || $t['active']) ?>> Offered for signup</label>
            <div><button class="btn btn-primary">Save tier</button></div>
        </form>
    </details>
<?php endforeach ?>
