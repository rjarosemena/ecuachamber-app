<?php
/**
 * Ecuachamber configuration.
 *
 * The web installer (/install) writes app/config.php for you. To do it by hand,
 * copy this file to app/config.php and fill in your database details.
 * Never commit app/config.php: it holds passwords and API keys.
 */
return [
    // ---- Database (cPanel > MySQL Databases) ----
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'cpaneluser_ecuachamber',
        'user'     => 'cpaneluser_ecua',
        'password' => '',
    ],

    // ---- Organization details used across the site and in emails ----
    'site' => [
        'name'       => 'Ecuadorian American Chamber of Commerce',
        'short_name' => 'Ecuachamber',
        'founded'    => 1998,
        'address'    => '1640 Town Center Circle, Suite #210, Weston, FL 33326',
        'phone'      => '(954) 659-1709',
        'email'      => 'info@ecuachamber.example',
        'hours'      => 'Monday to Friday, 9am to 5pm',
        // Public address of the site, no trailing slash. Used in email links and payment redirects.
        // Include the folder if the app lives in one, e.g. https://ecuachamber.org/app
        'base_url'   => 'https://www.example.com',
        'timezone'   => 'America/New_York',
    ],

    // ---- Payments: 'mock' (built-in test checkout, no money moves) or 'stripe' ----
    'payments' => [
        'provider'              => 'mock',
        'stripe_secret_key'     => '',   // sk_live_... or sk_test_...
        'stripe_webhook_secret' => '',   // whsec_...  (webhook URL: <base_url>/api/webhooks/stripe)
        'currency'              => 'usd',
    ],

    // ---- Email: 'mock' (logged in Admin > Email log only), 'mail' (PHP mail(), works on most cPanel hosts) or 'resend' ----
    'email' => [
        'provider'       => 'mock',
        'from'           => 'Ecuachamber <no-reply@your-domain.org>',
        'resend_api_key' => '',
    ],

    // ---- Integrations ----
    'integrations' => [
        // Secret for the renewal cron URL: <base_url>/api/cron/renewals?key=<cron_secret>
        'cron_secret'       => '',
        // Signs the member token (?ec_token=) handed to "token" vendor apps. Share it with the vendor.
        'vendor_sso_secret' => 'change-me',
    ],

    // Show PHP errors in the browser. Keep false on the live site.
    'debug' => false,
];
