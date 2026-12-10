<?php
require_staff();
$title = 'Email log';
$list = rows('SELECT id, to_email, subject, provider, status, created_at FROM email_log ORDER BY id DESC LIMIT 200');
$openId = (int)g('id');
$open = $openId ? row('SELECT * FROM email_log WHERE id = ?', [$openId]) : null;
?>
<h1 class="h2">Email log</h1>
<p class="text-sm text-muted">Every email the app sends. While the email provider is "mock" in <code>app/config.php</code>, messages are recorded here instead of being delivered.</p>
<div class="grid-2">
    <div class="card flush">
        <table class="table">
            <thead><tr><th>When</th><th>To</th><th>Subject</th><th>Via</th></tr></thead>
            <tbody>
            <?php foreach ($list as $em): ?>
                <tr class="<?= $em['id'] == $openId ? 'highlight' : '' ?>"><td style="white-space:nowrap"><?= fmt_when($em['created_at']) ?></td><td><?= e($em['to_email']) ?></td><td><a href="?id=<?= $em['id'] ?>"><?= e($em['subject']) ?></a></td><td><?= e($em['provider']) ?><?= $em['status'] !== 'sent' ? ' · ' . e($em['status']) : '' ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
        <?php if (!$list): ?><div class="empty" style="margin:0 20px 20px">No emails yet.</div><?php endif ?>
    </div>
    <?php if ($open): ?><iframe title="Email preview" srcdoc="<?= e($open['html']) ?>" sandbox="" class="preview-frame"></iframe><?php endif ?>
</div>
