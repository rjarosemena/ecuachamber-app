<?php
require_staff();
$title = 'Segments';
$statusOptions = ['active', 'expired', 'pending', 'cancelled', 'non-member'];
$sourceOptions = ['signup', 'event', 'newsletter', 'contact-form', 'import', 'manual'];
if (is_post()) {
    $id = p_int('id');
    if (p('name') === '') { flash_error('Name is required.'); redirect('/admin/crm/segments'); }
    $rules = ['tags' => parse_tags(p('tags')), 'statuses' => array_values(array_intersect(p_array('statuses'), $statusOptions)),
        'tier_ids' => array_map('intval', p_array('tier_ids')), 'sources' => array_values(array_intersect(p_array('sources'), $sourceOptions))];
    $data = ['name' => p('name'), 'description' => p('description'), 'rules' => json_encode($rules, JSON_UNESCAPED_UNICODE)];
    if ($id) update('segments', $id, $data); else insert('segments', $data + ['created_at' => now_utc()]);
    flash('Segment saved.');
    redirect('/admin/crm/segments');
}
$tiers = rows('SELECT * FROM tiers ORDER BY price DESC');
$tags = crm_all_tags();
$segments = rows('SELECT * FROM segments ORDER BY created_at DESC, id DESC');
$segments[] = null;
?>
<h1 class="h2">Segments</h1>
<p class="text-sm text-muted">Dynamic audiences for campaigns. Counts update automatically as members join, renew or lapse. Known tags: <?= $tags ? e(implode(', ', $tags)) : 'none yet' ?>.</p>
<?php foreach ($segments as $s): $r = $s ? json_list($s['rules']) : []; ?>
    <details class="card">
        <summary><?= $s === null ? '+ New segment' : e("{$s['name']} · " . count(crm_resolve($r)) . " recipients · {$s['description']}") ?></summary>
        <form method="post" class="stack-sm">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?? 0 ?>">
            <div class="form-grid">
                <input name="name" value="<?= e($s['name'] ?? '') ?>" placeholder="Segment name" class="input" required>
                <input name="description" value="<?= e($s['description'] ?? '') ?>" placeholder="Description" class="input">
            </div>
            <input name="tags" value="<?= e(implode(', ', $r['tags'] ?? [])) ?>" placeholder="Has any of these tags (comma separated)" class="input">
            <div><div class="label">Membership status</div><div class="row"><?php foreach ($statusOptions as $x): ?><label class="check"><input type="checkbox" name="statuses[]" value="<?= $x ?>"<?= chk(in_array($x, $r['statuses'] ?? [], true)) ?>><?= $x ?></label><?php endforeach ?></div></div>
            <div><div class="label">Tier</div><div class="row"><?php foreach ($tiers as $t): ?><label class="check"><input type="checkbox" name="tier_ids[]" value="<?= $t['id'] ?>"<?= chk(in_array((int)$t['id'], array_map('intval', $r['tier_ids'] ?? []), true)) ?>><?= e($t['name']) ?></label><?php endforeach ?></div></div>
            <div><div class="label">Source</div><div class="row"><?php foreach ($sourceOptions as $x): ?><label class="check"><input type="checkbox" name="sources[]" value="<?= $x ?>"<?= chk(in_array($x, $r['sources'] ?? [], true)) ?>><?= $x ?></label><?php endforeach ?></div></div>
            <p class="text-xs text-muted">Empty filters match everyone. Only subscribed contacts are ever included.</p>
            <div><button class="btn btn-primary">Save segment</button></div>
        </form>
    </details>
<?php endforeach ?>
