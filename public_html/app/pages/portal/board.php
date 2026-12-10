<?php
$me = require_active_member();
$title = 'Needs & offers board';
$categories = ['General', 'Suppliers', 'Services', 'Hiring', 'Partnerships', 'Import/Export', 'Real estate', 'Financing'];
$myMemberId = $me['member_id'] ? (int)$me['member_id'] : null;
$errors = [];
$new = ['type' => p('type', 'need'), 'category' => p('category', 'General'), 'title' => p('title'), 'body' => p('body')];

if (is_post()) {
    if (!$myMemberId) { flash_error('Only members can post.'); redirect('/portal/board'); }
    if (p('action') === 'close') {
        q("UPDATE board_posts SET status = 'closed' WHERE id = ? AND member_id = ?", [p_int('id'), $myMemberId]);
        redirect('/portal/board');
    }
    if (!in_array($new['type'], ['need', 'offer'], true)) $new['type'] = 'need';
    if (!in_array($new['category'], $categories, true)) $new['category'] = 'General';
    if (mb_strlen($new['title']) < 4 || mb_strlen($new['title']) > 120) $errors[] = 'The title needs 4 to 120 characters.';
    if (mb_strlen($new['body']) < 10 || mb_strlen($new['body']) > 2000) $errors[] = 'The details need 10 to 2,000 characters.';
    if (!$errors) {
        insert('board_posts', $new + ['member_id' => $myMemberId, 'status' => 'open', 'created_at' => now_utc()]);
        flash('Posted! Other members can now see it.');
        redirect('/portal/board');
    }
}
$type = g('type');
$posts = rows("SELECT b.*, m.company_name, m.contact_name, u.email FROM board_posts b JOIN members m ON m.id = b.member_id JOIN users u ON u.id = m.user_id
               WHERE b.status <> 'hidden' AND (? = '' OR b.type = ?) ORDER BY b.created_at DESC", [$type, $type]);
?>
<h1 class="h2">Needs &amp; offers board</h1>
<p class="text-sm text-muted">Post what your business needs or what you can offer other members. Members reply directly by email.</p>
<?php if ($myMemberId): ?>
    <details class="card"<?= $errors ? ' open' : '' ?>>
        <summary>+ New post</summary>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <?php if ($errors): ?><div class="span-all"><?php render_errors($errors) ?></div><?php endif ?>
            <select name="type" class="input"><option value="need"<?= sel($new['type'] === 'need') ?>>I need…</option><option value="offer"<?= sel($new['type'] === 'offer') ?>>I offer…</option></select>
            <select name="category" class="input"><?php foreach ($categories as $c): ?><option<?= sel($c === $new['category']) ?>><?= e($c) ?></option><?php endforeach ?></select>
            <input name="title" value="<?= e($new['title']) ?>" placeholder="Short title" class="input span-all" required>
            <textarea name="body" placeholder="Details" rows="4" class="input span-all" required><?= e($new['body']) ?></textarea>
            <div><button class="btn btn-primary">Post to board</button></div>
        </form>
    </details>
<?php endif ?>
<div class="row">
    <?php foreach (['' => 'All', 'need' => 'Needs', 'offer' => 'Offers'] as $v => $l): ?>
        <a href="?type=<?= $v ?>" class="btn btn-sm <?= $type === $v ? 'btn-primary' : 'btn-outline' ?>"><?= $l ?></a>
    <?php endforeach ?>
</div>
<?php foreach ($posts as $post): ?>
    <div class="card<?= $post['status'] === 'closed' ? ' dim' : '' ?>">
        <div class="row"><?= badge($post['type']) ?><span class="tag" style="margin:0"><?= e($post['category']) ?></span><?= $post['status'] === 'closed' ? badge('closed') : '' ?><span class="ml-auto text-xs text-muted"><?= fmt_date($post['created_at']) ?></span></div>
        <h2 class="bold text-navy mt-1"><?= e($post['title']) ?></h2>
        <p class="text-sm pre"><?= e($post['body']) ?></p>
        <div class="row text-sm">
            <span class="text-muted"><?= e(display_name($post)) ?></span>
            <?php if ($post['status'] === 'open'): ?><a href="mailto:<?= e($post['email']) ?>?subject=<?= rawurlencode('Re: ' . $post['title']) ?>">Reply by email</a><?php endif ?>
            <?php if ((int)$post['member_id'] === $myMemberId && $post['status'] === 'open'): ?>
                <form method="post" class="ml-auto"><?= csrf_field() ?><input type="hidden" name="action" value="close"><input type="hidden" name="id" value="<?= $post['id'] ?>"><button class="btn btn-outline btn-sm">Mark as closed</button></form>
            <?php endif ?>
        </div>
    </div>
<?php endforeach ?>
<?php if (!$posts): ?><div class="empty">Nothing here yet. Be the first to post.</div><?php endif ?>
