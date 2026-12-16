# Ecuachamber web app (PHP edition)

Website, member portal, events, mailing CRM and admin for the Ecuadorian American Chamber of Commerce,
built in **plain PHP 8.1+ and MySQL** so it runs on ordinary cPanel shared hosting such as **GoDaddy**.

- No framework, no Composer, no build step: you upload the files and run the installer in your browser.
- Everything the site serves lives in [`public_html/`](public_html). That folder is what you upload.
- Payments and email are mocked by default so the whole site works before any account is connected.

![Home page](docs/screenshots/php-home.png)

## What's inside

- **Public site**: home, about, membership tiers, online signup with payment, events with registration and tickets, news, gallery, benefits, public directory, contact form, newsletter signup.
- **Member portal** (`/portal`): dashboard, billing and renewal (early renewal, change tier, auto-renew preference), benefits unlocked by tier, vendor apps (plain link or signed single sign-on token), member directory with contact details, needs and offers board, my events, profile and password.
- **Admin** (`/admin`, staff and admins): dashboard with a "before going live" checklist, members (add by hand, record checks/cash/Zelle), renewals, payments, tiers, events with check-in and attendee CSV, needs and offers moderation, benefits, vendor apps, news, gallery uploads, contact inbox, email log, staff and roles, CSV exports.
- **Mailing CRM** (`/admin/crm`): contacts with tags and CSV import, rule-based segments (tags, member status, tier, source), campaigns with `{{firstName}}` and `{{company}}` merge fields and one-click unsubscribe.
- **Renewals**: reminders 30 and 7 days before expiry, and lapsed memberships marked expired, once a day.

Membership tiers (annual): Benefactor $2,000 · Corporativo $750 · Empresarial $450 · Emprendedor / Individual $150 · Estudiante $50.

## Deploy to GoDaddy (cPanel hosting)

You need a GoDaddy **Web Hosting (cPanel)** plan. Windows/Plesk plans and the GoDaddy Website Builder can't run it.

1. **Pick PHP 8.1 or newer.** In cPanel, open **Select PHP Version** (or **MultiPHP Manager**) and choose PHP 8.2 or 8.3 for the domain. Make sure the `pdo_mysql`, `mbstring`, `curl` and `intl` extensions are ticked (they normally are).
2. **Create the database.** In cPanel > **MySQL Databases**:
   - create a database (for example `cpuser_ecuachamber`),
   - create a user with a strong password,
   - add the user to the database with **ALL PRIVILEGES**.
   Write down the three names and the password.
3. **Upload the files.** Download `ecuachamber-php.zip` (or zip the *contents* of `public_html/` yourself). In cPanel > **File Manager**, open `public_html` (or the folder of an addon domain or subfolder), click **Upload**, upload the zip, then right-click it and choose **Extract**. You should now see `index.php`, `.htaccess`, `app/`, `assets/` and `uploads/` directly inside the folder. Delete the zip.
   - Turn on **Settings > Show Hidden Files** in File Manager to see `.htaccess`. It must be there: it routes the pages and blocks access to `app/`.
   - Installing in a subfolder (for example `public_html/chamber`, reached at `yourdomain.com/chamber`) also works; the app detects the folder.
4. **Run the installer right away.** Visit `https://yourdomain.com/install`. Enter the database name, user and password (host is `localhost` on GoDaddy), and confirm the site address. Leave **Load demo data** ticked to try everything with fictional members, or untick it for a clean live site. The installer writes `app/config.php`, creates the tables and then locks itself.
   - If it says it can't write `app/config.php`, it shows the file's text: create `app/config.php` in File Manager, paste the text, save, and reload `/install`.
5. **Log in and secure the admin.** Log in at `/login` with `admin@ecuachamber.example` / `ChangeMe123!`. You'll be made to choose a new password before anything else. Then, on the same Profile page, change the email to your real address (or create your own admin under Admin > Staff & roles and remove the demo one).
6. **Fill in the chamber's details** in `app/config.php` (File Manager > right-click > Edit): name, address, phone, email, office hours. See [Settings](#settings) for payments and email.
7. **Turn on HTTPS.** GoDaddy cPanel plans include a free SSL certificate (cPanel > **SSL/TLS Status** > Run AutoSSL). Once `https://` works, uncomment the two "force HTTPS" lines at the top of `.htaccess`, and make sure `base_url` in `app/config.php` starts with `https://`.
8. **Schedule the cron job** (renewal reminders and monthly newsletters). cPanel > **Cron Jobs** > Add New Cron Job, "Once Per Hour" (`0 * * * *`), command:
   ```
   /usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/app/cron.php >/dev/null 2>&1
   ```
   (Replace the user name, and the folder if you installed in a subfolder.) Renewals run at most once a day; newsletters an admin approved are sent at their scheduled time. Without the cron job the renewal job still runs the first time someone opens the portal or admin each day, but approved newsletters wait for the cron job (or "Send now").
9. **Before launch:** if you installed with demo data, start over clean: in phpMyAdmin select the database, check all tables and choose **Drop**, delete `app/config.php`, and visit `/install` again with demo data unticked. The admin dashboard lists anything still left to do.

**Logo and favicon**: upload your logo to `assets/img/` named `logo.png` (or `logo.svg`, `logo.webp`, `logo.jpg`). It replaces the built-in emblem and name in the header, portal, admin and footer. Optional: `logo-light.png` (a white or light version for the dark navy footer) and `favicon.png` (a square icon for the browser tab, 512×512 px). A transparent PNG about 480 px wide and 88 px tall (shown at 44 px high) works best.

**Front page and other pictures**: drop images in `assets/img/` with these names: `home-1.jpg` (large top picture on the home page), `home-2.jpg` and `home-3.jpg` (the two smaller ones), `about.jpg`, `event-<slug>.jpg` for an event and `news-<slug>.jpg` for an article (the slug is the end of the page's address). Without a file the page shows the navy/gold placeholder. See `assets/img/README.txt` for sizes. Gallery photos are uploaded in Admin > Gallery instead.

**Backups**: the data lives in the MySQL database plus any photos in `uploads/`. cPanel > **Backup** can download both. Keep a copy of `app/config.php` somewhere safe.

**Updating** to a newer version of the code: upload and overwrite the files, but keep your `app/config.php` and `uploads/` folder. Database changes are applied automatically on the next page view (the `schema_version` setting tracks them), so no phpMyAdmin step is needed.

## Monthly newsletters

Admin > Mailing CRM > **Newsletters**. One newsletter per month (`campaigns.kind = 'newsletter'`, `period = 'YYYY-MM'`):

1. **A draft arrives**, in one of three ways: uploaded through the API (below), imported from a `.json` file on the Newsletters page, or created by the app from a template on the "create day" (default the 3rd) if nothing arrived. Admins get an email.
2. **Review**: staff can edit the draft; the reviewer notes and sources show above the editor and are never emailed. `{{new_members}}` (active, directory-listed members who joined the month before the newsletter's month) and `{{upcoming_events}}` (published events in the next 60 days) are filled in from the database in the preview and when sending, so member data is never typed by hand.
3. **Approve** (admins only) with a send date and time. The cron job sends it after that time. Unapprove to go back to draft. A draft newsletter can never be sent.

Upload API (the key is made in Newsletters > "Upload key for Claude"; only its hash is stored, and it can only create or replace a **draft**):

```
POST /api/newsletters
Authorization: Bearer ecnl_...        (or X-Api-Key: ecnl_...)
Content-Type: application/json

{"period": "2027-01", "subject": "...", "body": "...", "notes": "for the reviewer", "sources": [{"title": "...", "url": "https://..."}]}
```

201 created / 200 replaced (an existing draft for that month) / 409 if that month is already approved or sent / 401 bad key. `GET /api/newsletters?period=2027-01` returns that month's status. Add `"edition": "special"` (and optionally `"name"`) to upload one extra issue for the month, such as a holiday greeting; it goes through the same approval and scheduled send (`?edition=special` for its status). The `.json` import file uses the same fields.

Email body markup (campaigns and newsletters): blank line = paragraph, `**bold**`, `_italic_`, `## Heading`, `### Subheading`, lines starting `- ` = list, `[text](https://link)`, `---` = divider, `![description](/assets/img/picture.jpg)` alone in a paragraph = full-width picture, plus `{{firstName}}` and `{{company}}`.

## Settings

All settings live in `app/config.php` (created by the installer from [`app/config.sample.php`](public_html/app/config.sample.php)). It is blocked from the web by `.htaccess`. Never commit it.

| Setting | Values | Notes |
|---|---|---|
| `payments.provider` | `mock`, `stripe` | `mock` is a built-in test checkout: no money moves. For Stripe set `stripe_secret_key` and `stripe_webhook_secret`, and in the Stripe dashboard add a webhook to `https://yourdomain.com/api/webhooks/stripe` for the `checkout.session.completed` event. |
| `email.provider` | `mock`, `mail`, `resend` | `mock` only records messages in Admin > Email log. `mail` uses the hosting's built-in mail (works on GoDaddy; set `from` to an address on your domain, created in cPanel > Email Accounts). `resend` uses the [Resend](https://resend.com) API with `resend_api_key` (better delivery and better for campaigns to large lists). Every email is logged either way. |
| `integrations.vendor_sso_secret` | string | Signs the `ec_token` (HS256 JWT, 5 minutes) passed to "token" vendor apps. Share it with the vendor. |
| `integrations.cron_secret` | string | Lets an outside scheduler run the jobs: `GET /api/cron/renewals?key=<secret>` (renewals only) or `GET /api/cron/daily?key=<secret>` (renewals and newsletters). |
| `site.base_url` | URL | Used for links inside emails and payment redirects. Include the subfolder if there is one. |
| `site.timezone` | IANA zone | Dates are stored in UTC and shown in this zone (default `America/New_York`). |
| `debug` | `true`/`false` | Shows error details in the browser. Keep `false` on the live site. |

Every payment, whether test checkout, Stripe webhook, or staff recording a check, is fulfilled by `mark_paid()` in [`app/lib/services.php`](public_html/app/lib/services.php), and every email goes through `send_email()` in the same file, so adding another provider means adding a branch there.

## Run it on your computer

You need PHP 8.1+ with `pdo_mysql`, and MySQL or MariaDB (XAMPP, MAMP, Laragon or Homebrew all work).

```bash
# 1. Create a database and user
mysql -u root -e "CREATE DATABASE ecuachamber CHARACTER SET utf8mb4;
  CREATE USER 'ecua'@'localhost' IDENTIFIED BY 'ecua';
  GRANT ALL ON ecuachamber.* TO 'ecua'@'localhost';"

# 2. Start PHP's built-in server
cd public_html
php -S localhost:8000 index.php

# 3. Open http://localhost:8000/install and enter ecuachamber / ecua / ecua (host 127.0.0.1)
```

To start over, drop and recreate the database and delete `public_html/app/config.php`.

### Demo logins (with demo data)

| Role | Email | Password |
|---|---|---|
| Admin | admin@ecuachamber.example | ChangeMe123! (must be changed at first log in) |
| Staff | staff@ecuachamber.example | ChangeMe123! (must be changed at first log in) |
| Member | maria@andescoffee.example | Member123! |

The membership tiers and the chamber's address are real; every member, event, post, partner and photo in the demo data is fictional.

## Tests

[`tests/smoke.php`](tests/smoke.php) drives a running copy end to end (about 80 checks: every page, signup and test payment, event tickets, member portal, forced admin password change, admin edits, CSV import and export, campaigns, renewals, vendor token launch, CSRF and access rules). Run it against a **fresh install with demo data**:

```bash
php tests/smoke.php http://localhost:8000
```

## Code layout

```
public_html/            <- upload the contents of this folder
  index.php             front controller (all pages go through it)
  .htaccess             URL routing and protection for app/
  assets/css/site.css   design (navy / gold / red, no build step)
  uploads/              gallery photos uploaded from the admin
  app/                  not web-accessible
    bootstrap.php       config, session, routes
    config.sample.php   settings template (the installer writes config.php)
    cron.php            hourly cron job: renewals + monthly newsletters
    lib/                database, auth, helpers, email/payments/billing/CRM, newsletters, installer and demo data
    pages/              one file per page: public/, account/, portal/, admin/, api/
    views/layouts.php   page chrome for the site, portal and admin
    sql/schema.sql      MySQL schema (also importable in phpMyAdmin)
```

Security basics included: password hashing (`password_hash`), CSRF tokens on every form, prepared statements everywhere, output escaping, login throttling, session reset on password change, uploads checked as real images and never executed, and `app/` blocked from the web.
