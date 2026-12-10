<?php
require_staff();
$title = 'News';
$items = rows('SELECT * FROM news ORDER BY published_at DESC');
?>
<div class="row-between"><h1 class="h2">News</h1><a href="<?= u('/admin/news/edit') ?>" class="btn btn-primary">+ New article</a></div>
<div class="card flush">
    <table class="table">
        <thead><tr><th>Title</th><th>Date</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($items as $n): ?><tr><td><a href="<?= u('/admin/news/edit/' . $n['id']) ?>"><?= e($n['title']) ?></a></td><td><?= fmt_date($n['published_at']) ?></td><td><?= $n['published'] ? 'Published' : 'Draft' ?></td></tr><?php endforeach ?></tbody>
    </table>
</div>
