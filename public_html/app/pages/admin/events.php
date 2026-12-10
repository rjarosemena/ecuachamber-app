<?php
require_staff();
$title = 'Events';
$list = rows("SELECT e.*,
    (SELECT COALESCE(SUM(r.tickets), 0) FROM registrations r WHERE r.event_id = e.id AND r.status <> 'cancelled') AS tickets,
    (SELECT COALESCE(SUM(r.amount), 0) FROM registrations r WHERE r.event_id = e.id AND r.status = 'confirmed') AS revenue
    FROM events e ORDER BY e.starts_at DESC");
?>
<div class="row-between"><h1 class="h2">Events</h1><a href="<?= u('/admin/events/edit') ?>" class="btn btn-primary">+ New event</a></div>
<div class="card flush">
    <table class="table">
        <thead><tr><th>Event</th><th>When</th><th>Registered</th><th>Revenue</th><th>Visibility</th></tr></thead>
        <tbody>
        <?php foreach ($list as $ev): ?>
            <tr><td><a href="<?= u('/admin/events/edit/' . $ev['id']) ?>" class="bold"><?= e($ev['title']) ?></a></td><td><?= fmt_when($ev['starts_at']) ?></td>
                <td><?= $ev['tickets'] ?><?= $ev['capacity'] !== null ? ' / ' . $ev['capacity'] : '' ?></td><td><?= money($ev['revenue']) ?></td>
                <td><?= $ev['published'] ? 'Published' : 'Draft' ?><?= $ev['members_only'] ? ' · members only' : '' ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
