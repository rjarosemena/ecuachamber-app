<?php
$me = require_login();
$title = 'Profile & settings';
$m = $me['member_id'] ? row('SELECT * FROM members WHERE id = ?', [$me['member_id']]) : null;

if (is_post() && p('action') === 'password') {
    $current = $_POST['current'] ?? ''; $new = $_POST['password'] ?? '';
    if (!password_verify($current, $me['password_hash'])) flash_error('Current password is incorrect.');
    elseif (strlen($new) < MIN_PASSWORD) flash_error('New password must be at least ' . MIN_PASSWORD . ' characters.');
    elseif ($new === $current) flash_error('Choose a password different from the current one.');
    else { set_password((int)$me['id'], $new); flash('Password updated.'); }
    redirect('/portal/profile');
}
if (is_post()) {
    $name = p('full_name'); $email = strtolower(p('email'));
    if (mb_strlen($name) < 2) { flash_error('Please enter your name.'); redirect('/portal/profile'); }
    if (!valid_email($email)) { flash_error('Please enter a valid email.'); redirect('/portal/profile'); }
    if ($email !== $me['email'] && val('SELECT id FROM users WHERE email = ?', [$email])) { flash_error('Another account already uses that email.'); redirect('/portal/profile'); }
    update('users', (int)$me['id'], ['full_name' => $name, 'email' => $email]);
    if ($m) {
        update('members', (int)$m['id'], ['contact_name' => $name, 'company_name' => p('company_name'), 'industry' => p('industry'), 'phone' => p('phone'), 'city' => p('city'),
            'website' => p('website'), 'bio' => mb_substr(p('bio'), 0, 1000), 'show_in_directory' => p_bool('show_in_directory') ? 1 : 0]);
    }
    flash('Profile saved.');
    redirect('/portal/profile');
}
?>
<h1 class="h2">Profile &amp; settings</h1>
<?php if ($me['must_change_password']): ?>
    <div class="notice notice-warn"><strong>Choose a new password to continue.</strong> This account still uses a temporary or demo password<?= $me['email'] === DEMO_ADMIN_EMAIL ? '. Also change the email above to your real address' : '' ?>.</div>
<?php endif ?>
<div class="card">
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <label class="label">Your name<input name="full_name" value="<?= e($me['full_name']) ?>" class="input"></label>
        <label class="label">Email (used to log in)<input name="email" type="email" value="<?= e($me['email']) ?>" class="input" required></label>
        <?php if ($m): ?>
            <label class="label">Company<input name="company_name" value="<?= e($m['company_name']) ?>" class="input"></label>
            <label class="label">Industry<input name="industry" value="<?= e($m['industry']) ?>" class="input"></label>
            <label class="label">Phone<input name="phone" value="<?= e($m['phone']) ?>" class="input"></label>
            <label class="label">City<input name="city" value="<?= e($m['city']) ?>" class="input"></label>
            <label class="label span-all">Website<input name="website" value="<?= e($m['website']) ?>" class="input"></label>
            <label class="label span-all">About your business (shown in the directory)<textarea name="bio" rows="4" class="input"><?= e($m['bio']) ?></textarea></label>
            <label class="check span-all"><input type="checkbox" name="show_in_directory" value="1"<?= chk((bool)$m['show_in_directory']) ?>> Show my business in the member directory</label>
        <?php endif ?>
        <div><button class="btn btn-primary">Save profile</button></div>
    </form>
</div>
<div class="card" id="password" style="max-width:460px">
    <h2 class="h3 mb-2">Change password</h2>
    <form method="post" class="stack-sm">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <input name="current" type="password" placeholder="Current password" required class="input" autocomplete="current-password">
        <input name="password" type="password" placeholder="New password (<?= MIN_PASSWORD ?>+ characters)" minlength="<?= MIN_PASSWORD ?>" required class="input" autocomplete="new-password">
        <button class="btn btn-outline">Update password</button>
    </form>
</div>
