<?php
$title = 'Choose a new password';
$token = is_post() ? p('token') : g('token');
$return = safe_return(is_post() ? p('return') : g('return'), '');
$reset = $token === '' ? null : row('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?', [hash('sha256', $token), now_utc()]);
$errors = [];
if (!$reset) $errors[] = 'This reset link has expired or was already used. Request a new one from the log in page.';
if ($reset && is_post()) {
    $pw = $_POST['password'] ?? '';
    if (strlen($pw) < MIN_PASSWORD) $errors[] = 'Password must be at least ' . MIN_PASSWORD . ' characters.';
    else {
        set_password((int)$reset['user_id'], $pw);
        q('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [now_utc(), $reset['user_id']]);
        flash('Password updated. You can log in now.');
        redirect($return !== '' ? '/login?return=' . urlencode($return) : '/login');
    }
}
?>
<section class="section container tiny">
    <h1 class="title text-center mb-3">Choose a new password</h1>
    <div class="card">
        <form method="post" class="stack">
            <?= csrf_field() ?>
            <?php render_flash($errors) ?>
            <input type="hidden" name="token" value="<?= e($token) ?>"><input type="hidden" name="return" value="<?= e($return) ?>">
            <?php if ($reset): ?>
                <label class="label">New password (<?= MIN_PASSWORD ?>+ characters)<input name="password" type="password" class="input" minlength="<?= MIN_PASSWORD ?>" autocomplete="new-password" required></label>
                <button class="btn btn-primary btn-block">Save password</button>
            <?php else: ?><a href="<?= u('/forgot') ?>" class="btn btn-primary btn-block">Request a new link</a><?php endif ?>
        </form>
    </div>
</section>
