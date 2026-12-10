<?php
require_staff();
$title = 'Contact inbox';
if (is_post()) { q('UPDATE contact_messages SET handled = ? WHERE id = ?', [p_bool('handled') ? 1 : 0, p_int('id')]); redirect('/admin/messages'); }
$messages = rows('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 500');
?>
<h1 class="h2">Contact inbox</h1>
<?php if (!$messages): ?><div class="empty">No messages yet.</div><?php endif ?>
<?php foreach ($messages as $msg): ?>
    <div class="card <?= $msg['handled'] ? 'dim' : 'card-left-gold' ?>">
        <div class="row-between text-sm"><strong><?= e($msg['name']) ?> · <a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a></strong><span class="text-muted"><?= fmt_when($msg['created_at']) ?></span></div>
        <?php if ($msg['subject'] !== ''): ?><p class="bold mt-1"><?= e($msg['subject']) ?></p><?php endif ?>
        <p class="text-sm pre mt-1"><?= e($msg['message']) ?></p>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $msg['id'] ?>"><input type="hidden" name="handled" value="<?= $msg['handled'] ? '' : '1' ?>"><button class="btn btn-outline btn-sm"><?= $msg['handled'] ? 'Mark unread' : 'Mark handled' ?></button></form>
    </div>
<?php endforeach ?>
