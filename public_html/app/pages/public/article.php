<?php
$n = row('SELECT * FROM news WHERE slug = ? AND published = 1', [$params[0]]);
if (!$n) not_found();
$title = $n['title'];
?>
<article class="section container narrow">
    <a href="<?= u('/news') ?>" class="text-sm">← All news</a>
    <p class="text-sm text-muted mt-3"><?= fmt_date($n['published_at']) ?></p>
    <h1 class="title"><?= e($n['title']) ?></h1>
    <div class="prose text-lg mt-3"><?= paragraphs($n['body']) ?></div>
</article>
