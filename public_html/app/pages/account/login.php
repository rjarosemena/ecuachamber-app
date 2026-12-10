<?php
$title = 'Log in';
$return = safe_return(is_post() ? p('return') : g('return'));
$error = null;
if (current_user() && !is_post()) redirect($return);
if (is_post()) {
    $res = attempt_login(p('email'), $_POST['password'] ?? '');
    if (is_array($res)) { login_user($res); redirect($res['must_change_password'] ? '/portal/profile#password' : $return); }
    $error = $res;
}
?>
<section class="section container tiny">
    <h1 class="title text-center mb-3">Member log in</h1>
    <div class="card">
        <form method="post" class="stack">
            <?= csrf_field() ?>
            <?php render_flash($error ? [$error] : []) ?>
            <input type="hidden" name="return" value="<?= e($return) ?>">
            <label class="label">Email<input name="email" type="email" value="<?= e(p('email')) ?>" class="input" autocomplete="email" required></label>
            <label class="label">Password<input name="password" type="password" class="input" autocomplete="current-password" required></label>
            <button class="btn btn-primary btn-block">Log in</button>
        </form>
        <div class="row-between text-sm mt-2"><a href="<?= u('/forgot') ?>">Forgot password?</a><a href="<?= u('/membership') ?>">Become a member</a></div>
    </div>
</section>
