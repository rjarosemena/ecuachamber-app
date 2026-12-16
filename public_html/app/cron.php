<?php
/**
 * Scheduled jobs for cPanel > Cron Jobs. Recommended: once an hour, so approved newsletters go out close to their send time.
 *   /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/app/cron.php
 * - Renewals (at most once a day): 30- and 7-day reminders, marks lapsed memberships expired, reminds lapsed members 30 and 90 days later.
 * - Newsletters (every run): creates the month's template draft on the create day if none was uploaded,
 *   and sends newsletters an admin approved once their send time has passed.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('APP_DIR', __DIR__);
define('PUBLIC_DIR', dirname(__DIR__));
define('BASE_PATH', '');
define('ROUTE', 'cron');
date_default_timezone_set('UTC');
$GLOBALS['CONFIG'] = require APP_DIR . '/config.php';
require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/lib/db.php';
require APP_DIR . '/lib/auth.php';
require APP_DIR . '/lib/services.php';
require APP_DIR . '/lib/newsletters.php';
require APP_DIR . '/lib/install.php';
migrate_schema();

$last = setting('renewals_last_run');
if (!$last || strtotime($last . ' UTC') < time() - 20 * 3600 || in_array('--renewals', $argv, true)) {
    $r = run_renewal_job();
    echo date('c') . " renewals: {$r['reminded']} reminder(s), {$r['expired']} expired, {$r['lapsed']} lapsed-member reminder(s)\n";
}
$n = run_newsletter_job();
echo date('c') . ' newsletters: ' . ($n['created'] ? "draft #{$n['created']} created, " : '') . count($n['sent']) . " sent\n";
foreach ($n['sent'] as $id => $count) echo "  newsletter #$id sent to $count recipient(s)\n";
