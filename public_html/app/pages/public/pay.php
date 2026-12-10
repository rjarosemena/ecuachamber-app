<?php
/** Built-in TEST checkout used while payments.provider = 'mock'. With Stripe, payers go to Stripe Checkout instead. */
$title = 'Checkout';
$pay = row("SELECT * FROM payments WHERE id = ? AND provider = 'mock'", [(int)$params[0]]);
if (!$pay || payment_provider() !== 'mock') not_found();
// Only the payer (or a guest who just registered for an event in this browser) can use this page.
$me = current_user();
if ($pay['user_id'] && (!$me || ((int)$me['id'] !== (int)$pay['user_id'] && !is_staff()))) redirect('/login?return=' . urlencode('/pay/' . $pay['id']));

if (is_post()) {
    if ($pay['status'] !== 'pending') redirect('/');
    $sep = str_contains($pay['return_path'], '?') ? '&' : '?';
    if (p('outcome') === 'fail') {
        update('payments', (int)$pay['id'], ['status' => 'failed']);
        redirect($pay['return_path'] . $sep . 'failed=1');
    }
    mark_paid((int)$pay['id']);
    redirect($pay['return_path'] . $sep . 'paid=' . $pay['id']);
}
?>
<section class="section container tiny">
    <div class="card stack">
        <div class="notice notice-warn">Test checkout. No card is charged. Connect Stripe in app/config.php to take real payments.</div>
        <div><p class="text-sm text-muted">Paying for</p><p class="bold"><?= e($pay['description']) ?></p><p class="price"><?= money($pay['amount']) ?></p></div>
        <?php if ($pay['status'] === 'pending'): ?>
            <form method="post" class="stack-sm">
                <?= csrf_field() ?>
                <input class="input" value="4242 4242 4242 4242" aria-label="Card number" readonly>
                <div class="grid-2"><input class="input" value="12/30" aria-label="Expiry" readonly><input class="input" value="123" aria-label="CVC" readonly></div>
                <button name="outcome" value="pay" class="btn btn-gold btn-lg btn-block">Pay <?= money($pay['amount']) ?></button>
                <button name="outcome" value="fail" class="btn btn-outline btn-block">Simulate a declined card</button>
            </form>
        <?php else: ?><div class="notice">This payment is already <?= e($pay['status']) ?>.</div><?php endif ?>
    </div>
</section>
