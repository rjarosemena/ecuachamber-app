<?php
$me = require_login();
$title = 'My events';
$regs = rows('SELECT r.*, e.title, e.slug, e.starts_at FROM registrations r JOIN events e ON e.id = r.event_id
              WHERE r.user_id = ? OR r.email = ? ORDER BY e.starts_at DESC', [$me['id'], strtolower($me['email'])]);
?>
<h1 class="h2">My events</h1>
<?php if (!$regs): ?><div class="empty">No registrations yet. <a href="<?= u('/events') ?>">Browse events</a></div>
<?php else: ?>
    <div class="card flush">
        <table class="table">
            <thead><tr><th>Event</th><th>When</th><th>Tickets</th><th>Paid</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($regs as $r): ?>
                <tr><td><a href="<?= u('/events/' . $r['slug']) ?>"><?= e($r['title']) ?></a></td><td><?= fmt_when($r['starts_at']) ?></td><td><?= $r['tickets'] ?></td><td><?= money($r['amount']) ?></td><td><?= badge($r['status']) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
