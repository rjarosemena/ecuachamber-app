<?php
$title = 'Gallery';
$albums = rows("SELECT a.*, (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id) AS photo_count,
                       (SELECT p.url FROM photos p WHERE p.album_id = a.id AND p.url <> '' ORDER BY p.id LIMIT 1) AS cover
                FROM albums a ORDER BY a.album_date DESC");
?>
<section class="page-hero"><div class="container"><p class="eyebrow">Media</p><h1 class="title">Gallery</h1><p class="lead">Moments from our events, awards and trade missions.</p></div></section>
<section class="section container grid-3">
    <?php foreach ($albums as $a): ?>
        <a href="<?= u('/gallery/' . $a['id']) ?>" style="color:inherit">
            <?php if ($a['cover']): ?><img src="<?= e(photo_src($a['cover'])) ?>" alt="<?= e($a['title']) ?>" class="tile-img"><?php else: ?><?= tile($a['photo_count'] . ' photos', $a['cover_color'], 'h-56') ?><?php endif ?>
            <h2 class="h3 mt-2"><?= e($a['title']) ?></h2>
            <p class="text-sm text-muted"><?= fmt_date($a['album_date']) ?></p>
        </a>
    <?php endforeach ?>
    <?php if (!$albums): ?><div class="empty">Photos coming soon.</div><?php endif ?>
</section>
