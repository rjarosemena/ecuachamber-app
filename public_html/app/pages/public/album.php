<?php
$album = row('SELECT * FROM albums WHERE id = ?', [(int)$params[0]]);
if (!$album) not_found();
$title = $album['title'];
$photos = rows('SELECT * FROM photos WHERE album_id = ? ORDER BY id', [$album['id']]);
?>
<section class="section container">
    <a href="<?= u('/gallery') ?>" class="text-sm">← Gallery</a>
    <h1 class="title mt-2"><?= e($album['title']) ?></h1>
    <p class="text-muted"><?= fmt_date($album['album_date']) ?> · <?= e($album['description']) ?></p>
    <div class="grid-3 mt-3">
        <?php foreach ($photos as $ph): ?>
            <figure style="margin:0">
                <?php if ($ph['url'] !== ''): ?><img src="<?= e(photo_src($ph['url'])) ?>" alt="<?= e($ph['caption']) ?>" class="tile-img" loading="lazy"><?php else: ?><?= tile(null, $album['cover_color'], 'h-56') ?><?php endif ?>
                <?php if ($ph['caption'] !== ''): ?><figcaption class="text-sm text-muted mt-1"><?= e($ph['caption']) ?></figcaption><?php endif ?>
            </figure>
        <?php endforeach ?>
    </div>
</section>
