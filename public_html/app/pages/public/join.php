<?php
/** Membership signup: creates the account and a pending membership, then sends the person to checkout. */
$title = 'Join the chamber';
$tiers = rows('SELECT * FROM tiers WHERE active = 1 ORDER BY price DESC');
$me = current_user();
$member = $me ? row('SELECT * FROM members WHERE user_id = ?', [$me['id']]) : null;
$featured = array_values(array_filter($tiers, fn($t) => $t['featured']))[0]['slug'] ?? ($tiers[0]['slug'] ?? '');
$tierSlug = is_post() ? p('tier') : g('tier', $featured);
$f = [];
foreach (['name', 'email', 'password', 'company_name', 'industry', 'phone', 'city', 'website'] as $k) $f[$k] = is_post() ? p($k) : ($member[$k] ?? '');
$errors = [];

if (is_post()) {
    $tier = array_values(array_filter($tiers, fn($t) => $t['slug'] === $tierSlug))[0] ?? null;
    if (!$tier) $errors[] = 'Please choose a membership tier.';
    $userId = $me['id'] ?? null;
    if (!$me) {
        if (mb_strlen($f['name']) < 2) $errors[] = 'Please enter your full name.';
        if (!valid_email($f['email'])) $errors[] = 'Please enter a valid email.';
        if (strlen($_POST['password'] ?? '') < MIN_PASSWORD) $errors[] = 'Password must be at least ' . MIN_PASSWORD . ' characters.';
        if (!$errors && val('SELECT id FROM users WHERE email = ?', [strtolower($f['email'])]))
            $errors[] = 'An account with this email already exists. Please log in first, then choose your tier.';
        if (!$errors) {
            $userId = create_user($f['email'], $f['name'], $_POST['password']);
            login_user(row('SELECT * FROM users WHERE id = ?', [$userId]));
        }
    }
    if (!$errors && $member && $member['status'] === 'active') {
        flash_error('You already have an active membership. Manage or upgrade it here.');
        redirect('/portal/billing');
    }
    if (!$errors) {
        $user = row('SELECT * FROM users WHERE id = ?', [$userId]);
        $data = ['tier_id' => $tier['id'], 'company_name' => $f['company_name'], 'industry' => $f['industry'], 'phone' => $f['phone'], 'city' => $f['city'], 'website' => $f['website']];
        if ($member) { update('members', (int)$member['id'], $data); $memberId = (int)$member['id']; }
        else $memberId = insert('members', $data + ['user_id' => $userId, 'contact_name' => $user['full_name'], 'bio' => '', 'notes' => '', 'created_at' => now_utc()]);
        crm_upsert($user['email'], ['first_name' => first_name($user['full_name']), 'last_name' => last_name($user['full_name']), 'company' => $f['company_name'],
            'phone' => $f['phone'], 'tags' => ['applicant'], 'source' => 'signup', 'user_id' => $userId]);
        redirect(start_checkout(['user_id' => $userId, 'member_id' => $memberId, 'kind' => 'membership', 'amount' => $tier['price'], 'tier_id' => $tier['id'],
            'description' => "{$tier['name']} membership (1 year)", 'return_path' => '/portal?welcome=1'], $user['email']));
    }
}
?>
<section class="page-hero"><div class="container"><p class="eyebrow">Join</p><h1 class="title">Become a member</h1></div></section>
<section class="section container narrow">
    <?php if (($member['status'] ?? '') === 'active'): ?>
        <div class="notice">You already have an active membership. <a href="<?= u('/portal/billing') ?>" class="bold">Manage or upgrade it in your portal.</a></div>
    <?php else: ?>
        <form method="post" class="stack">
            <?= csrf_field() ?>
            <?php if ($errors): ?><div class="notice notice-error"><?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>' ?></div><?php endif ?>
            <div class="card stack">
                <h2 class="h3">1. Membership tier</h2>
                <div class="grid-2">
                    <?php foreach ($tiers as $t): ?>
                        <label class="choice">
                            <input type="radio" name="tier" value="<?= e($t['slug']) ?>"<?= chk($t['slug'] === $tierSlug) ?>>
                            <span><span class="bold"><?= e($t['name']) ?> · <?= money($t['price']) ?>/yr</span><br><span class="text-xs text-muted"><?= e($t['tagline']) ?></span></span>
                        </label>
                    <?php endforeach ?>
                </div>
            </div>
            <?php if (!$me): ?>
                <div class="card">
                    <h2 class="h3 mb-2">2. Your account</h2>
                    <div class="form-grid">
                        <label class="label">Full name<input name="name" value="<?= e($f['name']) ?>" class="input" autocomplete="name" required></label>
                        <label class="label">Email<input name="email" type="email" value="<?= e($f['email']) ?>" class="input" autocomplete="email" required></label>
                        <label class="label span-all">Password (<?= MIN_PASSWORD ?>+ characters)<input name="password" type="password" class="input" autocomplete="new-password" minlength="<?= MIN_PASSWORD ?>" required></label>
                    </div>
                    <p class="text-xs text-muted mt-2">Already have an account? <a href="<?= u('/login?return=%2Fjoin') ?>" class="bold">Log in</a> first.</p>
                </div>
            <?php else: ?>
                <div class="notice">Signed in as <?= e($me['email']) ?>.</div>
            <?php endif ?>
            <div class="card">
                <h2 class="h3 mb-2"><?= $me ? '2' : '3' ?>. Business details (for the directory)</h2>
                <div class="form-grid">
                    <label class="label">Company / organization<input name="company_name" value="<?= e($f['company_name']) ?>" class="input"></label>
                    <label class="label">Industry<input name="industry" value="<?= e($f['industry']) ?>" class="input" placeholder="e.g. Import/Export, Legal, Real Estate"></label>
                    <label class="label">Phone<input name="phone" value="<?= e($f['phone']) ?>" class="input"></label>
                    <label class="label">City<input name="city" value="<?= e($f['city']) ?>" class="input"></label>
                    <label class="label span-all">Website<input name="website" value="<?= e($f['website']) ?>" class="input" placeholder="https://"></label>
                </div>
            </div>
            <button class="btn btn-gold btn-lg btn-block">Continue to secure payment</button>
            <p class="text-center text-xs text-muted">Your membership activates as soon as payment is confirmed.</p>
        </form>
    <?php endif ?>
</section>
