<?php
$title = 'Member directory';
$search = g('q');
$like = '%' . $search . '%';
$list = rows("SELECT m.*, t.name AS tier_name FROM members m JOIN tiers t ON t.id = m.tier_id
              WHERE m.status = 'active' AND m.show_in_directory = 1
                AND (? = '' OR CONCAT_WS(' ', m.company_name, m.industry, m.city, m.contact_name) LIKE ?)
              ORDER BY COALESCE(NULLIF(m.company_name, ''), m.contact_name)", [$search, $like]);
?>
<section class="page-hero"><div class="container"><p class="eyebrow">Directorio</p><h1 class="title">Member directory</h1><p class="lead">Find and do business with chamber members.</p></div></section>
<section class="section-sm container">
    <form class="filters mb-3"><input name="q" value="<?= e($search) ?>" placeholder="Search by company, industry or city" class="input" style="min-width:320px"><button class="btn btn-primary">Search</button></form>
    <?php if (is_active_member()): ?><p class="text-sm mb-2">You're a member: <a href="<?= u('/portal/directory') ?>" class="bold">open the full directory with contact details →</a></p>
    <?php else: ?><p class="text-sm text-muted mb-2">Contact details are visible to members. <a href="<?= u('/membership') ?>" class="bold">Join the chamber</a></p><?php endif ?>
    <div class="grid-3">
        <?php foreach ($list as $m): ?>
            <div class="card"><p class="bold text-navy"><?= e(display_name($m)) ?></p><p class="text-sm text-muted"><?= e(implode(' · ', array_filter([$m['industry'], $m['city']]))) ?></p><span class="tag mt-1"><?= e($m['tier_name']) ?></span></div>
        <?php endforeach ?>
    </div>
    <?php if (!$list): ?><div class="empty">No members match your search.</div><?php endif ?>
</section>
