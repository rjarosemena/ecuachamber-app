<?php
/**
 * One-time web installer: saves the database details to app/config.php, creates the tables and the starting data.
 * It locks itself once the database has tables, so it can't be run again on a live site.
 */
$layout = 'none';
$errors = [];
$done = null;
$configText = null;

$dbOk = false;
if (CONFIGURED) {
    try { db(); $dbOk = true; } catch (Throwable $ex) { $errors[] = 'app/config.php exists but the database connection failed: ' . $ex->getMessage(); }
}
$installed = $dbOk && is_installed();

$detectedUrl = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_PATH;
$f = [
    'host' => p('host', 'localhost'), 'port' => p('port', '3306'), 'name' => p('name'), 'user' => p('user'),
    'base_url' => rtrim(p('base_url', $detectedUrl), '/'), 'demo' => is_post() ? p_bool('demo') : true,
];

if (is_post() && !$installed) {
    if (!CONFIGURED) {
        if ($f['name'] === '' || $f['user'] === '') $errors[] = 'Enter the database name and user from cPanel > MySQL Databases.';
        if (!preg_match('#^https?://#', $f['base_url'])) $errors[] = 'The site address must start with https:// or http://';
        if (!$errors) {
            $cfg = require APP_DIR . '/config.sample.php';
            $cfg['db'] = ['host' => $f['host'], 'port' => (int)$f['port'], 'name' => $f['name'], 'user' => $f['user'], 'password' => (string)($_POST['password'] ?? '')];
            $cfg['site']['base_url'] = $f['base_url'];
            $cfg['integrations']['cron_secret'] = bin2hex(random_bytes(16));
            $cfg['integrations']['vendor_sso_secret'] = bin2hex(random_bytes(32));
            $GLOBALS['CONFIG'] = $cfg;
            try {
                db();
                $configText = "<?php\n// Written by the Ecuachamber installer on " . gmdate('Y-m-d') . ". Keep this file private.\nreturn " . var_export($cfg, true) . ";\n";
                if (@file_put_contents(APP_DIR . '/config.php', $configText) === false) {
                    $errors[] = "The installer couldn't write app/config.php (the folder isn't writable). Create that file in cPanel File Manager with the text below, then reload this page.";
                } else {
                    @chmod(APP_DIR . '/config.php', 0640);
                    $configText = null;
                }
            } catch (Throwable $ex) {
                $configText = null;
                $errors[] = 'Could not connect to the database: ' . $ex->getMessage() . '. Check the name, user and password, and that the user was added to the database with ALL PRIVILEGES.';
            }
        }
    }
    if (!$errors) {
        try {
            run_schema();
            if (!is_installed()) {
                db()->beginTransaction();
                seed_data($f['demo']);
                db()->commit();
            }
            $done = $f['demo'];
            $installed = true;
        } catch (Throwable $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $errors[] = 'Setting up the database failed: ' . $ex->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Install · Ecuachamber</title>
<link rel="stylesheet" href="<?= e(u('/assets/css/site.css')) ?>"><meta name="robots" content="noindex"></head>
<body>
<div class="flag-bar"></div>
<section class="section container narrow">
    <h1 class="title mb-3">Set up Ecuachamber</h1>
    <?php render_errors($errors) ?>
    <?php if ($configText): ?>
        <div class="card mt-2"><p class="text-sm bold">app/config.php</p><textarea class="input" rows="14" readonly style="font-family:monospace;font-size:12px"><?= e($configText) ?></textarea></div>
    <?php endif ?>

    <?php if ($installed): ?>
        <div class="card stack-sm">
            <?php if ($done !== null): ?><div class="notice notice-success">All set! The database is ready<?= $done ? ' with demo data' : '' ?>.</div><?php else: ?><div class="notice">This site is already installed. The installer is locked.</div><?php endif ?>
            <p>Log in as the admin:</p>
            <p class="text-sm">Email: <code><?= DEMO_ADMIN_EMAIL ?></code><br>Password: <code><?= DEMO_ADMIN_PASSWORD ?></code></p>
            <p class="text-sm text-muted">You'll be asked to choose a new password right away. Then change the admin email to yours under Profile, and fill in the chamber's details, payment and email settings in <code>app/config.php</code>.</p>
            <?php if ($done): ?><p class="text-sm text-muted">Demo members use the password <code><?= DEMO_MEMBER_PASSWORD ?></code> (for example maria@andescoffee.example). All demo members, events and partners are fictional.</p><?php endif ?>
            <div><a href="<?= u('/login') ?>" class="btn btn-primary">Go to log in</a> <a href="<?= u('/') ?>" class="btn btn-outline">View the site</a></div>
        </div>
    <?php else: ?>
        <form method="post" class="card stack">
            <?= csrf_field() ?>
            <?php if (!CONFIGURED): ?>
                <p class="text-sm text-muted">Create a MySQL database and user in <strong>cPanel &gt; MySQL Databases</strong> (add the user to the database with ALL PRIVILEGES), then enter them here. They're saved to <code>app/config.php</code>.</p>
                <div class="form-grid">
                    <label class="label">Database name<input name="name" value="<?= e($f['name']) ?>" class="input" placeholder="cpaneluser_ecuachamber" required></label>
                    <label class="label">Database user<input name="user" value="<?= e($f['user']) ?>" class="input" placeholder="cpaneluser_ecua" required autocomplete="off"></label>
                    <label class="label">Database password<input name="password" type="password" class="input" autocomplete="new-password"></label>
                    <label class="label">Database host<input name="host" value="<?= e($f['host']) ?>" class="input"></label>
                    <label class="label span-all">Site address (used in email links and payment redirects)<input name="base_url" value="<?= e($f['base_url']) ?>" class="input"></label>
                </div>
            <?php elseif ($dbOk): ?>
                <p class="text-sm">Database connection works. Create the tables and starting data now.</p>
            <?php endif ?>
            <?php if (!CONFIGURED || $dbOk): ?>
                <label class="check"><input type="checkbox" name="demo" value="1"<?= chk($f['demo']) ?>> Load demo data (fictional members, events, posts and partners so you can try everything). Leave unchecked for a clean live site: only the 5 membership tiers and the admin account are created.</label>
                <div><button class="btn btn-gold btn-lg">Install</button></div>
            <?php endif ?>
        </form>
    <?php endif ?>
</section>
</body>
</html>
