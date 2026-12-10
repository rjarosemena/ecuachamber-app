<?php
require_staff();
$title = 'Payments';
$status = g('status'); $kind = g('kind');
if (is_post()) {
    $id = p_int('id');
    $new = p('new_status');
    if ($new === 'paid') mark_paid($id, 'manual');
    elseif ($new === 'refunded') q("UPDATE payments SET status = 'refunded' WHERE id = ? AND status = 'paid'", [$id]);
    flash("Payment #$id marked $new.");
    redirect('/admin/payments?' . http_build_query(['status' => $status, 'kind' => $kind]));
}
$payments = rows("SELECT p.*, u.full_name FROM payments p LEFT JOIN users u ON u.id = p.user_id
                  WHERE (? = '' OR p.status = ?) AND (? = '' OR p.kind = ?) ORDER BY p.created_at DESC LIMIT 1000", [$status, $status, $kind, $kind]);
$total = array_sum(array_map(fn($x) => $x['status'] === 'paid' ? (float)$x['amount'] : 0, $payments));
?>
<h1 class="h2">Payments</h1>
<form class="filters">
    <select name="status" class="input"><option value="">All statuses</option><?php foreach (['pending', 'paid', 'failed', 'refunded'] as $s): ?><option value="<?= $s ?>"<?= sel($s === $status) ?>><?= ucfirst($s) ?></option><?php endforeach ?></select>
    <select name="kind" class="input"><option value="">All types</option><?php foreach (['membership', 'renewal', 'event', 'other'] as $k): ?><option value="<?= $k ?>"<?= sel($k === $kind) ?>><?= ucfirst($k) ?></option><?php endforeach ?></select>
    <button class="btn btn-primary">Filter</button>
    <span class="ml-auto text-sm" style="align-self:center">Paid total: <strong><?= money($total) ?></strong></span>
</form>
<div class="card flush">
    <table class="table">
        <thead><tr><th>#</th><th>Date</th><th>Payer</th><th>Description</th><th>Type</th><th>Amount</th><th>Via</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($payments as $pay): ?>
            <tr>
                <td><?= $pay['id'] ?></td><td><?= fmt_date($pay['paid_at'] ?? $pay['created_at']) ?></td><td><?= e($pay['full_name'] ?? 'Guest') ?></td><td><?= e($pay['description']) ?></td>
                <td><?= e($pay['kind']) ?></td><td><?= money($pay['amount']) ?></td><td><?= e($pay['provider']) ?>/<?= e($pay['method']) ?></td><td><?= badge($pay['status']) ?></td>
                <td>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $pay['id'] ?>">
                        <?php if ($pay['status'] === 'pending'): ?><button name="new_status" value="paid" class="btn btn-outline btn-sm">Mark paid</button><?php endif ?>
                        <?php if ($pay['status'] === 'paid'): ?><button name="new_status" value="refunded" class="btn btn-outline btn-sm" onclick="return confirm('Mark as refunded? Refund the money in Stripe or by check separately.')">Mark refunded</button><?php endif ?>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
