<?php
require_active_member();
$title = 'Member directory';
$search = g('q'); $industry = g('industry');
$all = rows("SELECT m.*, t.name AS tier_name, u.email FROM members m JOIN tiers t ON t.id = m.tier_id JOIN users u ON u.id = m.user_id
             WHERE m.status = 'active' AND m.show_in_directory = 1 ORDER BY COALESCE(NULLIF(m.company_name, ''), m.contact_name)");
$industries = array_values(array_unique(array_filter(array_column($all, 'industry'))));
sort($industries);
$list = array_filter($all, fn($m) => ($industry === '' || $m['industry'] === $industry)
    && ($search === '' || mb_stripos("{$m['company_name']} {$m['contact_name']} {$m['industry']} {$m['city']} {$m['bio']}", $search) !== false));
?>
<h1 class="h2">Member directory</h1>
<form class="filters">
    <input name="q" value="<?= e($search) ?>" placeholder="Search members" class="input">
    <select name="industry" class="input">
        <option value="">All industries</option>
        <?php foreach ($industries as $i): ?><option<?= sel($i === $industry) ?>><?= e($i) ?></option><?php endforeach ?>
    </select>
    <button class="btn btn-primary">Filter</button>
</form>
<p class="text-sm text-muted"><?= count($list) ?> members</p>
<div class="grid-2">
    <?php foreach ($list as $m): ?>
        <div class="card">
            <div class="row-between"><div><p class="bold text-navy"><?= e(display_name($m)) ?></p><p class="text-sm"><?= e($m['contact_name']) ?></p></div><span class="tag"><?= e($m['tier_name']) ?></span></div>
            <p class="text-xs text-muted"><?= e(implode(' · ', array_filter([$m['industry'], $m['city']]))) ?></p>
            <?php if ($m['bio'] !== ''): ?><p class="text-sm mt-1"><?= e($m['bio']) ?></p><?php endif ?>
            <div class="row text-sm mt-1">
                <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>
                <?php if ($m['phone'] !== ''): ?><a href="tel:<?= e($m['phone']) ?>"><?= e($m['phone']) ?></a><?php endif ?>
                <?php if (preg_match('#^https?://#', $m['website'])): ?><a href="<?= e($m['website']) ?>" target="_blank" rel="noreferrer">Website ↗</a><?php endif ?>
            </div>
        </div>
    <?php endforeach ?>
</div>
