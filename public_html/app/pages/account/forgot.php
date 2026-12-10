<?php
$title = 'Password help';
if (is_post()) {
    $user = row('SELECT * FROM users WHERE email = ?', [strtolower(p('email'))]);
    if ($user) {
        $token = bin2hex(random_bytes(32));
        insert('password_resets', ['user_id' => $user['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => utc_plus('+24 hours')]);
        $link = abs_url('/reset?token=' . $token);
        send_email($user['email'], 'Reset your password', render_email(
            "Hi {$user['full_name']},\n\nWe received a request to reset your password. Use this link within 24 hours:\n\n$link\n\nIf you didn't ask for this, you can ignore this email."));
    }
    flash("If that email has an account, we've sent a reset link.");
    redirect('/forgot');
}
?>
<section class="section container tiny">
    <h1 class="title text-center mb-3">Password help</h1>
    <div class="card">
        <form method="post" class="stack">
            <?= csrf_field() ?>
            <?php render_flash() ?>
            <label class="label">Email<input name="email" type="email" class="input" required></label>
            <button class="btn btn-primary btn-block">Send reset link</button>
        </form>
    </div>
</section>
