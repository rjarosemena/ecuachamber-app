<?php
/**
 * Daily renewal job for cPanel > Cron Jobs. Example command (once a day):
 *   /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/app/cron.php
 * Sends 30- and 7-day renewal reminders and marks lapsed memberships expired.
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
$r = run_renewal_job();
echo date('c') . " renewals: {$r['reminded']} reminder(s), {$r['expired']} expired\n";
