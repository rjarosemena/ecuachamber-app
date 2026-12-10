<?php
require_staff();
$title = 'Gallery';
$maxBytes = 10_000_000;

if (is_post()) {
    $action = p('action');
    if ($action === 'album') {
        if (p('title') === '') { flash_error('Title is required.'); redirect('/admin/gallery'); }
        $color = preg_match('/^#[0-9a-f]{6}$/i', p('cover_color')) ? p('cover_color') : '#0b2a5b';
        insert('albums', ['title' => p('title'), 'description' => p('description'), 'album_date' => p('date') !== '' ? to_utc(p('date') . ' 12:00') : now_utc(), 'cover_color' => $color]);
        flash('Album created.');
    } elseif ($action === 'photos') {
        // Uploads are saved in uploads/<album id>/ on the server (back this folder up along with the database).
        $albumId = (int)val('SELECT id FROM albums WHERE id = ?', [p_int('album_id')]);
        if (!$albumId) not_found();
        $added = 0;
        $files = $_FILES['files'] ?? null;
        $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        if ($files && is_array($files['name'])) {
            foreach ($files['name'] as $i => $origName) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK || $files['size'][$i] > $maxBytes) continue;
                $info = @getimagesize($files['tmp_name'][$i]);
                if (!$info || !isset($allowed[$info[2]])) continue;
                $dir = PUBLIC_DIR . "/uploads/$albumId";
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $name = bin2hex(random_bytes(12)) . '.' . $allowed[$info[2]];
                if (!move_uploaded_file($files['tmp_name'][$i], "$dir/$name")) continue;
                insert('photos', ['album_id' => $albumId, 'url' => "uploads/$albumId/$name", 'caption' => mb_substr(pathinfo($origName, PATHINFO_FILENAME), 0, 200)]);
                $added++;
            }
        }
        foreach (lines(p('urls')) as $line) {
            $parts = explode('|', $line, 2);
            $url = trim($parts[0]);
            if (!preg_match('#^https://[^\s"\'<>]+$#i', $url)) continue;
            insert('photos', ['album_id' => $albumId, 'url' => $url, 'caption' => trim($parts[1] ?? '')]);
            $added++;
        }
        if ($added === 0) flash_error('No photos added. Use JPG, PNG, WebP or GIF files under 10 MB, or https:// image links.');
        else flash("Added $added photo(s).");
    } elseif ($action === 'delete_photo') {
        $ph = row('SELECT * FROM photos WHERE id = ?', [p_int('id')]);
        if ($ph) {
            if (str_starts_with($ph['url'], 'uploads/')) @unlink(PUBLIC_DIR . '/' . $ph['url']);
            q('DELETE FROM photos WHERE id = ?', [$ph['id']]);
        }
    } elseif ($action === 'delete_album') {
        $aid = p_int('id');
        foreach (rows("SELECT url FROM photos WHERE album_id = ? AND url LIKE 'uploads/%'", [$aid]) as $ph) @unlink(PUBLIC_DIR . '/' . $ph['url']);
        @rmdir(PUBLIC_DIR . "/uploads/$aid");
        q('DELETE FROM albums WHERE id = ?', [$aid]);
        flash('Album deleted.');
    }
    redirect('/admin/gallery');
}
$albums = rows('SELECT * FROM albums ORDER BY album_date DESC');
$maxUpload = ini_get('upload_max_filesize');
?>
<h1 class="h2">Gallery</h1>
<div class="card">
    <h2 class="h3 mb-2">New album</h2>
    <form method="post" class="form-grid cols-4">
        <?= csrf_field() ?><input type="hidden" name="action" value="album">
        <input name="title" placeholder="Album title" class="input" style="grid-column:span 2" required>
        <input type="date" name="date" class="input" aria-label="Date">
        <input type="color" name="cover_color" value="#0b2a5b" class="input" style="height:40px" aria-label="Cover color">
        <input name="description" placeholder="Description" class="input span-all">
        <div><button class="btn btn-primary">Create album</button></div>
    </form>
</div>
<?php foreach ($albums as $a): $photos = rows('SELECT * FROM photos WHERE album_id = ? ORDER BY id', [$a['id']]); ?>
    <details class="card">
        <summary><?= e($a['title']) ?> · <?= fmt_date($a['album_date']) ?> · <?= count($photos) ?> photos</summary>
        <div class="grid-6">
            <?php foreach ($photos as $ph): ?>
                <div>
                    <?php if ($ph['url'] !== ''): ?><img src="<?= e(photo_src($ph['url'])) ?>" alt="<?= e($ph['caption']) ?>" class="tile-img" style="height:90px"><?php else: ?><?= tile(null, $a['cover_color'], '') ?><?php endif ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete_photo"><input type="hidden" name="id" value="<?= $ph['id'] ?>"><button class="link-btn danger">remove</button></form>
                </div>
            <?php endforeach ?>
        </div>
        <form method="post" enctype="multipart/form-data" class="stack-sm mt-2">
            <?= csrf_field() ?><input type="hidden" name="action" value="photos"><input type="hidden" name="album_id" value="<?= $a['id'] ?>">
            <label class="label">Upload photos (up to <?= e($maxUpload) ?> each on this server)<input type="file" name="files[]" multiple accept="image/*" class="input"></label>
            <textarea name="urls" rows="2" placeholder="…or paste image links, one per line: https://…/photo.jpg | Caption" class="input"></textarea>
            <div><button class="btn btn-outline btn-sm">Add photos</button></div>
        </form>
        <form method="post" class="mt-2" onsubmit="return confirm('Delete this album and its photos?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_album"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="link-btn danger">Delete album</button></form>
    </details>
<?php endforeach ?>
