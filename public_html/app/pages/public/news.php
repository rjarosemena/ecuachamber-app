<?php
$title = 'News';
$items = rows('SELECT * FROM news WHERE published = 1 AND published_at <= ? ORDER BY published_at DESC', [now_utc()]);
$colors = ['#0b2a5b', '#c8102e', '#1d4e9e'];
?>
<section class="page-hero"><div class="container"><p class="eyebrow">Noticias</p><h1 class="title">News &amp; announcements</h1></div></section>
<section class="section container grid-3">
    <?php foreach ($items as $i => $n): ?>
        <a href="<?= u('/news/' . $n['slug']) ?>" class="card card-link">
            <div class="mb-2"><?= tile(null, $colors[$i % 3], 'h-36', 'news-' . $n['slug']) ?></div>
            <p class="text-xs text-muted"><?= fmt_date($n['published_at']) ?></p>
            <h2 class="h3"><?= e($n['title']) ?></h2>
            <p class="text-sm text-muted mt-1"><?= e($n['excerpt']) ?></p>
        </a>
    <?php endforeach ?>
    <?php if (!$items): ?><div class="empty">No news yet.</div><?php endif ?>
</section>
