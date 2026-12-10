<?php
$title = 'Email preferences';
$c = row('SELECT * FROM contacts WHERE unsubscribe_token = ?', [$params[0]]);
$done = false;
if ($c && is_post()) { update('contacts', (int)$c['id'], ['subscribed' => 0]); $done = true; }
?>
<section class="section container tiny text-center">
    <h1 class="title mb-3">Email preferences</h1>
    <?php if (!$c): ?><p>This link is not valid.</p>
    <?php elseif ($done || !$c['subscribed']): ?><p><?= e($c['email']) ?> has been unsubscribed from chamber mailings.</p>
    <?php else: ?>
        <form method="post" class="stack"><?= csrf_field() ?><p>Unsubscribe <strong><?= e($c['email']) ?></strong> from chamber mailings?</p><div><button class="btn btn-primary">Unsubscribe</button></div></form>
    <?php endif ?>
</section>
