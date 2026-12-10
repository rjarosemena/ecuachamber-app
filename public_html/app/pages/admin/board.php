<?php
require_staff();
$title = 'Needs & offers moderation';
if (is_post()) {
    q('UPDATE board_posts SET status = ? WHERE id = ?', [p('status') === 'hidden' ? 'hidden' : 'open', p_int('id')]);
    redirect('/admin/board');
}
$posts = rows('SELECT b.*, m.company_name, m.contact_name FROM board_posts b JOIN members m ON m.id = b.member_id ORDER BY b.created_at DESC');
?>
<h1 class="h2">Needs &amp; offers moderation</h1>
<div class="card flush">
    <table class="table">
        <thead><tr><th>Post</th><th>Member</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($posts as $post): ?>
            <tr><td><?= badge($post['type']) ?> <strong><?= e($post['title']) ?></strong><div class="text-xs text-muted clamp-3"><?= e($post['body']) ?></div></td><td><?= e(display_name($post)) ?></td><td><?= fmt_date($post['created_at']) ?></td><td><?= badge($post['status']) ?></td>
                <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $post['id'] ?>">
                    <?php if ($post['status'] !== 'hidden'): ?><button name="status" value="hidden" class="btn btn-outline btn-sm">Hide</button><?php else: ?><button name="status" value="open" class="btn btn-outline btn-sm">Restore</button><?php endif ?></form></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
