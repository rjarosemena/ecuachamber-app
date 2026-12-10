<?php
require_staff();
$id = isset($params[0]) && $params[0] !== '' ? (int)$params[0] : null;
$n = $id ? row('SELECT * FROM news WHERE id = ?', [$id]) : null;
if ($id && !$n) not_found();
$self = '/admin/news/edit' . ($id ? "/$id" : '');
if (is_post() && p('action') === 'delete') {
    q('DELETE FROM news WHERE id = ?', [$id]);
    flash('Article deleted.');
    redirect('/admin/news');
}
if (is_post()) {
    if (p('title') === '' || p('body') === '') { flash_error('Title and body are required.'); redirect($self); }
    $slug = slugify(p('slug') !== '' ? p('slug') : p('title'));
    if (val('SELECT id FROM news WHERE slug = ? AND id <> ?', [$slug, $id ?? 0])) { flash_error('Another article already uses that URL slug.'); redirect($self); }
    $data = ['title' => p('title'), 'slug' => $slug, 'excerpt' => p('excerpt'), 'body' => p('body'), 'published' => p_bool('published') ? 1 : 0,
        'published_at' => p('date') !== '' ? to_utc(p('date') . ' 09:00') : ($n['published_at'] ?? now_utc())];
    if ($id) update('news', $id, $data); else $id = insert('news', $data);
    flash('Article saved.');
    redirect("/admin/news/edit/$id");
}
$title = $n['title'] ?? 'New article';
?>
<a href="<?= u('/admin/news') ?>" class="text-sm">← News</a>
<h1 class="h2"><?= e($title) ?></h1>
<div class="card">
    <form method="post" class="stack-sm">
        <?= csrf_field() ?>
        <label class="label">Title<input name="title" value="<?= e($n['title'] ?? '') ?>" class="input" required></label>
        <div class="form-grid">
            <label class="label">URL slug<input name="slug" value="<?= e($n['slug'] ?? '') ?>" placeholder="auto" class="input"></label>
            <label class="label">Date<input type="date" name="date" value="<?= input_date($n['published_at'] ?? now_utc()) ?>" class="input"></label>
        </div>
        <label class="label">Excerpt<input name="excerpt" value="<?= e($n['excerpt'] ?? '') ?>" class="input"></label>
        <label class="label">Body (blank line between paragraphs)<textarea name="body" rows="12" class="input" required><?= e($n['body'] ?? '') ?></textarea></label>
        <label class="check"><input type="checkbox" name="published" value="1"<?= chk(!$n || $n['published']) ?>> Published</label>
        <div><button class="btn btn-primary">Save article</button></div>
    </form>
    <?php if ($n): ?>
        <form method="post" class="mt-3" onsubmit="return confirm('Delete this article?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><button class="btn btn-danger btn-sm">Delete article</button></form>
    <?php endif ?>
</div>
