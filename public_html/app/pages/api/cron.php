<?php
/**
 * Scheduled jobs for an outside scheduler (use the cPanel cron job instead when you can):
 *   GET <base_url>/api/cron/renewals?key=<cron_secret>   renewal reminders only
 *   GET <base_url>/api/cron/daily?key=<cron_secret>      renewals + monthly newsletters (drafts and approved sends)
 * The key may also be sent as the header "Authorization: Bearer <cron_secret>".
 */
$layout = 'none';
header('Content-Type: application/json');
$secret = (string)config('integrations', 'cron_secret');
$sent = $_GET['key'] ?? preg_replace('/^Bearer\s+/i', '', $_SERVER['HTTP_AUTHORIZATION'] ?? '');
if ($secret === '' || !is_string($sent) || !hash_equals($secret, $sent)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    return;
}
if (ROUTE === 'api/cron/daily') {
    @set_time_limit(0);
    echo json_encode(['renewals' => run_renewal_job(), 'newsletters' => run_newsletter_job()]);
    return;
}
echo json_encode(run_renewal_job());
