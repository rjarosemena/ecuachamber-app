<?php
$title = 'Contact';
$errors = [];
$f = ['name' => p('name'), 'email' => p('email'), 'subject' => p('subject'), 'message' => p('message')];
if (is_post()) {
    if ($f['name'] === '') $errors[] = 'Please enter your name.';
    if (!valid_email($f['email'])) $errors[] = 'Please enter a valid email.';
    if (mb_strlen($f['message']) < 5) $errors[] = 'Please write a short message.';
    if (p('website') !== '') $errors[] = 'Message not sent.'; // honeypot for spam bots
    if (!$errors) {
        insert('contact_messages', ['name' => $f['name'], 'email' => $f['email'], 'subject' => $f['subject'], 'message' => $f['message'], 'created_at' => now_utc()]);
        crm_upsert($f['email'], ['first_name' => first_name($f['name']), 'last_name' => last_name($f['name']), 'tags' => ['inquiry'], 'source' => 'contact-form', 'subscribed' => false]);
        flash('Thank you! Our team will get back to you within one business day.');
        redirect('/contact');
    }
}
?>
<section class="page-hero"><div class="container"><p class="eyebrow">Contacto</p><h1 class="title">Contact us</h1><p class="lead">We'd love to hear from you.</p></div></section>
<section class="section container split">
    <div class="card">
        <form method="post" class="stack">
            <?= csrf_field() ?>
            <?php render_flash($errors) ?>
            <div class="form-grid">
                <label class="label">Name<input name="name" value="<?= e($f['name']) ?>" class="input" required></label>
                <label class="label">Email<input name="email" type="email" value="<?= e($f['email']) ?>" class="input" required></label>
            </div>
            <label class="label">Subject<input name="subject" value="<?= e($f['subject']) ?>" class="input"></label>
            <label class="label">Message<textarea name="message" rows="6" class="input" required><?= e($f['message']) ?></textarea></label>
            <input name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
            <div><button class="btn btn-primary">Send message</button></div>
        </form>
    </div>
    <aside class="stack">
        <div class="card"><h3 class="h3">Office</h3><p class="text-sm mt-1"><?= e(site('address')) ?></p><p class="text-sm"><?= e(site('phone')) ?></p><p class="text-sm text-muted"><?= e(site('hours')) ?></p></div>
        <div class="card" style="background:var(--navy);color:#fff"><h3 class="bold" style="color:var(--gold)">Interested in membership?</h3><p class="text-sm mt-1">Tell us about your business and we'll recommend the right tier.</p></div>
    </aside>
</section>
