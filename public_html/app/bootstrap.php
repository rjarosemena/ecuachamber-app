<?php
/** Loads config, starts the session and routes the request to a page in app/pages. */

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    http_response_code(500);
    exit('Ecuachamber needs PHP 8.1 or newer. In cPanel, open "Select PHP Version" (or "MultiPHP Manager") and choose PHP 8.1, 8.2 or 8.3.');
}

$configFile = APP_DIR . '/config.php';
$GLOBALS['CONFIG'] = is_file($configFile) ? require $configFile : require APP_DIR . '/config.sample.php';
define('CONFIGURED', is_file($configFile));

$debug = !empty($GLOBALS['CONFIG']['debug']);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

// Folder the app is installed in ('' at the domain root, '/chamber' in a subfolder).
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
define('BASE_PATH', $base === '.' ? '' : $base);

require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/lib/db.php';
require APP_DIR . '/lib/auth.php';
require APP_DIR . '/lib/services.php';
require APP_DIR . '/lib/newsletters.php';
require APP_DIR . '/lib/install.php';
require APP_DIR . '/views/layouts.php';

set_exception_handler(function (Throwable $ex) use ($debug) {
    error_log((string)$ex);
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code(500);
    $detail = $debug ? '<pre class="text-xs" style="white-space:pre-wrap;text-align:left">' . e((string)$ex) . '</pre>' : '';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Something went wrong</title>'
        . '<link rel="stylesheet" href="' . e(u('/assets/css/site.css')) . '"></head><body><div class="flag-bar"></div>'
        . '<section class="section container narrow text-center"><h1 class="title mb-3">Something went wrong</h1>'
        . '<p class="text-muted">Please try again in a moment. If it keeps happening, contact the chamber office.</p>' . $detail . '</section></body></html>';
});

// ---------- Routing ----------
$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (BASE_PATH !== '' && str_starts_with($path, BASE_PATH)) $path = substr($path, strlen(BASE_PATH));
$path = strtolower(trim(rawurldecode($path), '/'));
if ($path === 'index.php') $path = '';

const ROUTES = [
    // Public site
    '' => 'public/home',
    'about' => 'public/about',
    'membership' => 'public/membership',
    'join' => 'public/join',
    'events' => 'public/events',
    'events/([a-z0-9-]+)' => 'public/event',
    'benefits' => 'public/benefits',
    'directory' => 'public/directory',
    'news' => 'public/news',
    'news/([a-z0-9-]+)' => 'public/article',
    'gallery' => 'public/gallery',
    'gallery/(\d+)' => 'public/album',
    'contact' => 'public/contact',
    'newsletter' => 'public/newsletter',
    'unsubscribe/([a-f0-9]{32})' => 'public/unsubscribe',
    'pay/(\d+)' => 'public/pay',
    // Accounts
    'login' => 'account/login',
    'logout' => 'account/logout',
    'forgot' => 'account/forgot',
    'reset' => 'account/reset',
    // Member portal
    'portal' => 'portal/index',
    'portal/billing' => 'portal/billing',
    'portal/benefits' => 'portal/benefits',
    'portal/apps' => 'portal/apps',
    'portal/apps/launch/(\d+)' => 'portal/launch',
    'portal/directory' => 'portal/directory',
    'portal/board' => 'portal/board',
    'portal/events' => 'portal/events',
    'portal/profile' => 'portal/profile',
    // Admin (staff and admins)
    'admin' => 'admin/index',
    'admin/members' => 'admin/members',
    'admin/members/(\d+)' => 'admin/member',
    'admin/renewals' => 'admin/renewals',
    'admin/payments' => 'admin/payments',
    'admin/tiers' => 'admin/tiers',
    'admin/events' => 'admin/events',
    'admin/events/edit(?:/(\d+))?' => 'admin/event_edit',
    'admin/board' => 'admin/board',
    'admin/benefits' => 'admin/benefits',
    'admin/apps' => 'admin/apps',
    'admin/crm/contacts' => 'admin/contacts',
    'admin/crm/segments' => 'admin/segments',
    'admin/crm/campaigns' => 'admin/campaigns',
    'admin/crm/campaigns/(\d+)' => 'admin/campaign',
    'admin/emails' => 'admin/emails',
    'admin/news' => 'admin/news',
    'admin/news/edit(?:/(\d+))?' => 'admin/news_edit',
    'admin/gallery' => 'admin/gallery',
    'admin/messages' => 'admin/messages',
    'admin/staff' => 'admin/staff',
    'admin/export' => 'admin/export',
    // Integrations
    'api/webhooks/stripe' => 'api/stripe',
    'api/cron/renewals' => 'api/cron',
    'api/cron/daily' => 'api/cron',
    'api/newsletters' => 'api/newsletters',
    'admin/crm/newsletters' => 'admin/newsletters',
    // Setup
    'install' => 'install',
];

$page = null; $params = [];
foreach (ROUTES as $pattern => $target) {
    if (preg_match('#^' . $pattern . '$#', $path, $m)) { $page = $target; $params = array_slice($m, 1); break; }
}
define('ROUTE', $path);

$isApi = in_array($page, ['api/stripe', 'api/cron', 'api/newsletters'], true);
if (!$isApi) start_session();

// Send everything to the installer until the database is set up.
if ($page !== 'install' && (!CONFIGURED || !is_installed())) {
    if ($isApi) { http_response_code(503); header('Content-Type: application/json'); exit('{"error":"Not installed"}'); }
    redirect('/install');
}
if ($page !== 'install') migrate_schema();

if ($page === null) not_found();
if (is_post() && !$isApi) csrf_check();
if (str_starts_with($page, 'portal/') || str_starts_with($page, 'admin/')) maybe_run_daily_jobs();

dispatch($page, $params);

function dispatch(string $page, array $params): void
{
    $layout = str_starts_with($page, 'admin/') ? 'admin' : (str_starts_with($page, 'portal/') ? 'portal' : 'public');
    $title = null;
    ob_start();
    require APP_DIR . '/pages/' . $page . '.php';
    $content = ob_get_clean();
    render_layout($layout, $title, $content);
}
