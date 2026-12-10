<?php
require_active_member();
$title = 'Vendor apps';
$level = access_level();
$apps = rows('SELECT * FROM vendor_apps WHERE active = 1 ORDER BY min_level, name');
?>
<h1 class="h2">Vendor apps</h1>
<p class="text-sm text-muted">Business tools from partner vendors. Launching an app signs you in with your chamber membership.</p>
<div class="grid-2">
    <?php foreach ($apps as $a): ?>
        <div class="card card-col">
            <h2 class="h3"><?= e($a['name']) ?></h2>
            <p class="text-sm text-blue">by <?= e($a['vendor']) ?></p>
            <p class="text-sm mt-1"><?= e($a['description']) ?></p>
            <?php if ($a['min_level'] <= $level): ?><a href="<?= u('/portal/apps/launch/' . $a['id']) ?>" target="_blank" rel="noreferrer" class="btn btn-primary push" style="align-self:flex-start">Launch app ↗</a>
            <?php else: ?><p class="text-xs bold text-muted push">🔒 Requires a higher tier</p><?php endif ?>
        </div>
    <?php endforeach ?>
</div>
