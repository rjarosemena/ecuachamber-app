<?php
/** Stripe webhook: on checkout.session.completed, fulfil the matching payment. Point Stripe at <base_url>/api/webhooks/stripe. */
$layout = 'none';
header('Content-Type: application/json');
$payload = (string)file_get_contents('php://input');
if (!stripe_verify($payload, $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '', (string)config('payments', 'stripe_webhook_secret'))) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid signature']);
    return;
}
$event = json_decode($payload, true);
if (($event['type'] ?? '') === 'checkout.session.completed') {
    $obj = $event['data']['object'] ?? [];
    $id = (int)($obj['client_reference_id'] ?? 0);
    if (($obj['payment_status'] ?? '') === 'paid' && $id && val("SELECT id FROM payments WHERE id = ? AND provider = 'stripe'", [$id])) mark_paid($id, 'card');
}
echo json_encode(['received' => true]);
