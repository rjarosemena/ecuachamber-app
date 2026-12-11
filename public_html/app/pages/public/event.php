<?php
$ev = row('SELECT * FROM events WHERE slug = ? AND published = 1', [$params[0]]);
if (!$ev) not_found();
$title = $ev['title'];
$me = current_user();
$isMember = is_active_member();
$remaining = null;
if ($ev['capacity'] !== null) {
    $taken = (int)val("SELECT COALESCE(SUM(tickets), 0) FROM registrations WHERE event_id = ? AND status <> 'cancelled'", [$ev['id']]);
    $remaining = max(0, (int)$ev['capacity'] - $taken);
}
$closed = $ev['starts_at'] < now_utc();
$price = (float)($isMember ? $ev['member_price'] : $ev['public_price']);
$errors = [];
$f = ['name' => p('name', $me['full_name'] ?? ''), 'email' => p('email', $me['email'] ?? ''), 'company' => p('company', $me['company_name'] ?? ''), 'tickets' => max(1, p_int('tickets', 1))];

if (is_post()) {
    if ($closed) $errors[] = 'Registration for this event has closed.';
    if ($ev['members_only'] && !$isMember) $errors[] = 'This event is for active members. Please log in or join the chamber.';
    if ($f['name'] === '') $errors[] = 'Please enter your name.';
    if (!valid_email($f['email'])) $errors[] = 'Please enter a valid email.';
    if ($f['tickets'] > 10) $errors[] = 'You can book up to 10 tickets at a time.';
    if ($remaining !== null && $f['tickets'] > $remaining) $errors[] = "Sorry, only $remaining seats remain.";
    if (!$errors) {
        $email = strtolower($f['email']);
        $amount = $price * $f['tickets'];
        $regId = insert('registrations', ['event_id' => $ev['id'], 'user_id' => $me['id'] ?? null, 'name' => $f['name'], 'email' => $email, 'company' => $f['company'],
            'tickets' => $f['tickets'], 'amount' => $amount, 'status' => 'pending', 'created_at' => now_utc()]);
        crm_upsert($email, ['first_name' => first_name($f['name']), 'last_name' => last_name($f['name']), 'company' => $f['company'], 'tags' => ['event:' . $ev['slug']],
            'source' => 'event', 'user_id' => $me['id'] ?? null]);
        $back = '/events/' . $ev['slug'] . '?registered=' . $regId;
        if ($amount == 0) { confirm_registration($regId); redirect($back); }
        $t = $f['tickets'];
        redirect(start_checkout(['user_id' => $me['id'] ?? null, 'member_id' => $me['member_id'] ?? null, 'kind' => 'event', 'amount' => $amount, 'registration_id' => $regId,
            'description' => "{$ev['title']} ($t ticket" . ($t > 1 ? 's' : '') . ')', 'return_path' => $back], $email));
    }
}
$registered = isset($_GET['registered']) ? row('SELECT * FROM registrations WHERE id = ? AND event_id = ?', [(int)$_GET['registered'], $ev['id']]) : null;
$fmtPrice = fn($v) => (float)$v == 0 ? 'Free' : money($v);
$returnTo = urlencode('/events/' . $ev['slug']);
?>
<section class="section container split">
    <div>
        <a href="<?= u('/events') ?>" class="text-sm">← All events</a>
        <h1 class="title mt-2"><?= e($ev['title']) ?></h1>
        <p class="text-muted mt-1"><?= fmt_when($ev['starts_at']) ?> · <?= e($ev['location']) ?></p>
        <div class="mt-3 mb-3"><?= tile($ev['title'], '#0b2a5b', 'h-56', 'event-' . $ev['slug']) ?></div>
        <div class="prose"><?= paragraphs($ev['description']) ?></div>
    </div>
    <aside>
        <div class="card stack" style="position:sticky;top:90px">
            <?php if (($registered['status'] ?? '') === 'confirmed'): ?><div class="notice notice-success">You're registered! A confirmation was sent to <?= e($registered['email']) ?>.</div><?php endif ?>
            <?php if (isset($_GET['failed'])): ?><div class="notice notice-warn">The payment didn't go through. You can try again below.</div><?php endif ?>
            <div class="text-sm">
                <div>Members: <strong><?= $fmtPrice($ev['member_price']) ?></strong></div>
                <?php if (!$ev['members_only']): ?><div>General admission: <strong><?= $fmtPrice($ev['public_price']) ?></strong></div><?php endif ?>
                <?php if ($remaining !== null): ?><div class="text-muted mt-1"><?= $remaining ?> seats remaining</div><?php endif ?>
            </div>
            <?php if ($closed): ?>
                <div class="notice">Registration is closed.</div>
            <?php elseif ($remaining === 0): ?>
                <div class="notice notice-warn">This event is sold out.</div>
            <?php elseif ($ev['members_only'] && !$isMember): ?>
                <div class="notice">This event is for active members. <a href="<?= u('/login?return=' . $returnTo) ?>" class="bold">Log in</a> or <a href="<?= u('/membership') ?>" class="bold">join the chamber</a>.</div>
            <?php else: ?>
                <form method="post" class="stack-sm">
                    <?= csrf_field() ?>
                    <h2 class="h3">Register</h2>
                    <?php render_errors($errors) ?>
                    <input name="name" value="<?= e($f['name']) ?>" class="input" placeholder="Full name" required>
                    <input name="email" type="email" value="<?= e($f['email']) ?>" class="input" placeholder="Email" required>
                    <input name="company" value="<?= e($f['company']) ?>" class="input" placeholder="Company">
                    <label class="label">Tickets
                        <select name="tickets" class="input">
                            <?php for ($i = 1; $i <= min(10, $remaining ?? 10); $i++): ?><option value="<?= $i ?>"<?= sel($i === $f['tickets']) ?>><?= $i ?></option><?php endfor ?>
                        </select>
                    </label>
                    <button class="btn btn-gold btn-block"><?= $price > 0 ? 'Register · ' . money($price) . ' per ticket' : 'Register for free' ?></button>
                    <?php if (!$isMember && $ev['member_price'] < $ev['public_price']): ?>
                        <p class="text-xs text-muted">Members save <?= money($ev['public_price'] - $ev['member_price']) ?> per ticket. <a href="<?= u('/login?return=' . $returnTo) ?>">Log in</a></p>
                    <?php endif ?>
                </form>
            <?php endif ?>
        </div>
    </aside>
</section>
