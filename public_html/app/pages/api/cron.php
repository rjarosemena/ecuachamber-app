<?php
/** Renewal job for an external scheduler: GET <base_url>/api/cron/renewals?key=<cron_secret> (or header "Authorization: Bearer <cron_secret>"). */
$layout = 'none';
header('Content-Type: application/json');
$secret = (string)config('integrations', 'cron_secret');
$sent = $_GET['key'] ?? preg_replace('/^Bearer\s+/i', '', $_SERVER['HTTP_AUTHORIZATION'] ?? '');
if ($secret === '' || !is_string($sent) || !hash_equals($secret, $sent)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    return;
}
echo json_encode(run_renewal_job());
