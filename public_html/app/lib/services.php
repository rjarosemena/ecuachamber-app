<?php
/**
 * Email, payments, billing, CRM and vendor sign-on.
 * Payments and email are mocked by default (config.php) so everything works before any account is connected.
 */

// =====================================================================
// Email: providers 'mock' (log only), 'mail' (PHP mail()), 'resend' (API)
// =====================================================================

/** Sends an email through the configured provider and records it in the email log. Returns [ok, providerRef]. */
function send_email(string $to, string $subject, string $html): array
{
    $provider = strtolower((string)config('email', 'provider') ?: 'mock');
    $ref = null;
    $status = 'sent';
    try {
        $ref = match ($provider) {
            'resend' => resend_send($to, $subject, $html),
            'mail' => phpmail_send($to, $subject, $html),
            default => 'mock_' . bin2hex(random_bytes(6)),
        };
    } catch (Throwable $ex) {
        error_log("Email to $to failed: " . $ex->getMessage());
        $status = 'failed: ' . mb_substr($ex->getMessage(), 0, 180);
    }
    insert('email_log', ['to_email' => $to, 'subject' => $subject, 'html' => $html, 'provider' => $provider, 'provider_ref' => $ref, 'status' => $status, 'created_at' => now_utc()]);
    return [$status === 'sent', $ref];
}

function phpmail_send(string $to, string $subject, string $html): string
{
    $from = (string)config('email', 'from');
    $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: $from\r\n";
    if (!mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, $headers)) throw new RuntimeException('mail() returned false');
    return 'mail_' . bin2hex(random_bytes(6));
}

function resend_send(string $to, string $subject, string $html): string
{
    [$code, $body] = http_json('POST', 'https://api.resend.com/emails', [
        'Authorization: Bearer ' . config('email', 'resend_api_key'), 'Content-Type: application/json',
    ], json_encode(['from' => config('email', 'from'), 'to' => [$to], 'subject' => $subject, 'html' => $html]));
    if ($code >= 300 || empty($body['id'])) throw new RuntimeException("Resend error $code");
    return (string)$body['id'];
}

/**
 * Wraps plain text in the chamber's email template. Markup (all optional):
 *   blank line = new paragraph, **bold**, _italic_, [link text](https://...),
 *   "## Heading" / "### Subheading" on their own line, lines starting "- " = bullet list, "---" = divider,
 *   ![description](/assets/img/picture.jpg or https://...) alone in a paragraph = full-width picture.
 */
function render_email(string $body, ?string $unsubscribeUrl = null): string
{
    $html = email_markup($body);
    $footer = $unsubscribeUrl === null ? '' :
        '<p style="font-size:12px;color:#6b7280">You receive this because you are on the ' . e(site('short_name')) . ' mailing list. <a href="' . e($unsubscribeUrl) . '">Unsubscribe</a>.</p>';
    return '<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;border:1px solid #e5e7eb">'
        . '<div style="background:#0b2a5b;color:#fff;padding:16px 24px;border-bottom:4px solid #f2b705"><strong>' . e(site('name')) . '</strong></div>'
        . '<div style="padding:24px;color:#111827;line-height:1.5">' . $html . '</div>'
        . '<div style="padding:0 24px 16px">' . $footer . '<p style="font-size:12px;color:#6b7280">' . e(site('address')) . '</p></div></div>';
}

/** Escapes the text, then turns the small markup above into inline-styled HTML. */
function email_markup(string $body): string
{
    $inline = function (string $s): string {
        $s = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $s);
        $s = preg_replace('/(?<![\w\/])_(\S(?:.*?\S)?)_(?![\w])/s', '<em>$1</em>', $s);
        return preg_replace('/\[([^\]\n]+)\]\((https?:\/\/[^\s)]+)\)/', '<a href="$2" style="color:#0b2a5b">$1</a>', $s);
    };
    $out = '';
    foreach (preg_split("/\n{2,}/", e(str_replace("\r", '', trim($body)))) as $block) {
        $block = trim($block, "\n");
        if (trim($block) === '') continue;
        $ls = explode("\n", $block);
        $first = trim($ls[0]);
        if ($first === '---') { $out .= '<hr style="border:0;border-top:1px solid #e5e7eb;margin:20px 0">'; continue; }
        if (count($ls) === 1 && preg_match('/^!\[([^\]\n]*)\]\(((?:https?:\/\/|\/)[^\s)]+)\)$/', $first, $m)) {
            $src = str_starts_with($m[2], '/') ? e(abs_url(html_entity_decode($m[2], ENT_QUOTES))) : $m[2];
            $out .= '<p style="margin:0 0 16px"><img src="' . $src . '" alt="' . $m[1] . '" width="552" style="display:block;width:100%;max-width:552px;height:auto;border:0;border-radius:6px"></p>';
            continue;
        }
        if (preg_match('/^(#{2,3})\s+(.+)$/', $first, $m)) {
            $out .= $m[1] === '##'
                ? '<h2 style="font-size:18px;color:#0b2a5b;margin:22px 0 10px;border-bottom:2px solid #f2b705;padding-bottom:4px">' . $inline($m[2]) . '</h2>'
                : '<h3 style="font-size:15px;color:#0b2a5b;margin:16px 0 6px">' . $inline($m[2]) . '</h3>';
            array_shift($ls);
            if (!$ls) continue;
            $block = implode("\n", $ls);
        }
        if (count(array_filter($ls, fn($l) => preg_match('/^\s*[-*]\s+/', $l))) === count($ls)) {
            $out .= '<ul style="margin:0 0 14px;padding-left:20px">';
            foreach ($ls as $l) $out .= '<li style="margin:0 0 6px">' . $inline(preg_replace('/^\s*[-*]\s+/', '', $l)) . '</li>';
            $out .= '</ul>';
            continue;
        }
        $out .= '<p style="margin:0 0 14px">' . str_replace("\n", '<br>', $inline($block)) . '</p>';
    }
    return $out;
}

/** Small cURL helper for JSON APIs. Returns [httpCode, decodedBody]. */
function http_json(string $method, string $url, array $headers, ?string $body = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 20]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $res = curl_exec($ch);
    if ($res === false) { $err = curl_error($ch); curl_close($ch); throw new RuntimeException($err); }
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, json_decode($res, true) ?: []];
}

// =====================================================================
// Payments: 'mock' sends payers to the built-in test checkout (/pay/{id});
// 'stripe' uses Stripe Checkout + webhook (/api/webhooks/stripe).
// Either way, fulfilment happens in mark_paid().
// =====================================================================

function payment_provider(): string { return strtolower((string)config('payments', 'provider')) === 'stripe' ? 'stripe' : 'mock'; }

/** Creates a pending payment and returns where to send the payer (an app path for the test checkout, or Stripe's URL). */
function start_checkout(array $payment, string $customerEmail): string
{
    $payment += ['status' => 'pending', 'method' => 'card', 'return_path' => '/portal', 'created_at' => now_utc()];
    $payment['provider'] = payment_provider();
    $id = insert('payments', $payment);
    $ret = $payment['return_path'];
    $sep = str_contains($ret, '?') ? '&' : '?';
    if ($payment['provider'] === 'mock') {
        update('payments', $id, ['provider_ref' => 'mock_' . bin2hex(random_bytes(6))]);
        return '/pay/' . $id;
    }
    $fields = [
        'mode' => 'payment',
        'success_url' => abs_url($ret . $sep . 'paid=' . $id),
        'cancel_url' => abs_url($ret),
        'customer_email' => $customerEmail,
        'client_reference_id' => (string)$id,
        'metadata[paymentId]' => (string)$id,
        'line_items[0][quantity]' => '1',
        'line_items[0][price_data][currency]' => config('payments', 'currency') ?: 'usd',
        'line_items[0][price_data][unit_amount]' => (string)(int)round($payment['amount'] * 100),
        'line_items[0][price_data][product_data][name]' => $payment['description'],
    ];
    [$code, $body] = http_json('POST', 'https://api.stripe.com/v1/checkout/sessions',
        ['Authorization: Bearer ' . config('payments', 'stripe_secret_key'), 'Content-Type: application/x-www-form-urlencoded'], http_build_query($fields));
    if ($code >= 300 || empty($body['url'])) throw new RuntimeException($body['error']['message'] ?? 'Stripe checkout failed');
    update('payments', $id, ['provider_ref' => $body['id']]);
    return $body['url'];
}

/** Verifies the Stripe-Signature header (t=...,v1=...). */
function stripe_verify(string $payload, string $header, string $secret, int $tolerance = 300): bool
{
    if ($header === '' || $secret === '') return false;
    $t = null; $sigs = [];
    foreach (explode(',', $header) as $part) {
        [$k, $v] = array_pad(explode('=', $part, 2), 2, '');
        if ($k === 't') $t = $v; elseif ($k === 'v1') $sigs[] = $v;
    }
    if (!ctype_digit((string)$t) || abs(time() - (int)$t) > $tolerance) return false;
    $expected = hash_hmac('sha256', "$t.$payload", $secret);
    foreach ($sigs as $s) if (hash_equals($expected, $s)) return true;
    return false;
}

// =====================================================================
// Billing
// =====================================================================

/**
 * Single fulfilment path for every payment (test checkout, Stripe webhook, or staff recording a check):
 * activates/extends memberships, confirms event registrations and emails a receipt.
 */
function mark_paid(int $paymentId, ?string $method = null): ?array
{
    $p = row('SELECT p.*, u.email AS user_email, u.full_name AS user_name FROM payments p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = ?', [$paymentId]);
    if (!$p || $p['status'] === 'paid') return $p;
    $changes = ['status' => 'paid', 'paid_at' => now_utc()];
    if ($method) $changes['method'] = $method;
    update('payments', $paymentId, $changes);

    if (in_array($p['kind'], ['membership', 'renewal'], true) && $p['member_id']) extend_membership((int)$p['member_id'], $p['tier_id'] ? (int)$p['tier_id'] : null);
    if ($p['kind'] === 'event' && $p['registration_id']) confirm_registration((int)$p['registration_id']);
    if ($p['user_email']) {
        send_email($p['user_email'], 'Receipt: ' . $p['description'], render_email(
            "Hi {$p['user_name']},\n\nThank you! We received your payment of **" . money($p['amount']) . "** for {$p['description']}.\n\nReceipt #{$p['id']} · " . fmt_date(now_utc())));
    }
    return $p;
}

/** Activates or extends a membership one year from the later of today or the current expiry. */
function extend_membership(int $memberId, ?int $tierId = null): void
{
    $m = row('SELECT m.*, u.email, u.full_name FROM members m JOIN users u ON u.id = m.user_id WHERE m.id = ?', [$memberId]);
    if (!$m) return;
    $now = now_utc();
    $start = ($m['status'] === 'active' && $m['expires_at'] && $m['expires_at'] > $now) ? $m['expires_at'] : $now;
    $changes = ['status' => 'active', 'joined_at' => $m['joined_at'] ?: $now, 'expires_at' => utc_plus('+1 year', $start), 'last_reminder_days' => null];
    if ($tierId) $changes['tier_id'] = $tierId;
    update('members', $memberId, $changes);
    crm_upsert($m['email'], ['user_id' => (int)$m['user_id'], 'source' => 'signup']);
    crm_set_member_tag($m['email'], true);
}

function confirm_registration(int $registrationId): void
{
    $r = row('SELECT r.*, e.title, e.starts_at, e.location FROM registrations r JOIN events e ON e.id = r.event_id WHERE r.id = ?', [$registrationId]);
    if (!$r) return;
    update('registrations', $registrationId, ['status' => 'confirmed']);
    $t = (int)$r['tickets'];
    send_email($r['email'], "You're registered: {$r['title']}", render_email(
        "Hi {$r['name']},\n\nYou're confirmed for **{$r['title']}** ($t ticket" . ($t > 1 ? 's' : '') . ").\n\nWhen: " . fmt_when($r['starts_at']) . "\nWhere: {$r['location']}\n\nSee you there!"));
}

/** Lapsed-member reminders: days after expiry, largest first. Only memberships that lapsed within the last year get them. */
const LAPSED_REMINDER_DAYS = [90, 30];

/**
 * Sends renewal reminders 30 and 7 days before expiry, marks lapsed memberships expired,
 * and reminds lapsed members 30 and 90 days after expiry.
 * Runs from the cPanel cron job (app/cron.php), the cron URL, Admin > Renewals, or at most once a day on page views.
 * last_reminder_days: 30 or 7 = reminder before expiry, 0 = expired notice, -30 or -90 = reminder after expiry.
 */
function run_renewal_job(): array
{
    $now = now_utc();
    $reminded = 0; $expired = 0; $lapsed = 0;
    $select = 'SELECT m.*, u.email, u.full_name, u.last_login_at FROM members m JOIN users u ON u.id = m.user_id WHERE ';

    foreach (rows($select . "m.status = 'active' AND m.expires_at <= ?", [$now]) as $m) {
        update('members', (int)$m['id'], ['status' => 'expired', 'last_reminder_days' => 0]);
        crm_set_member_tag($m['email'], false);
        send_email($m['email'], 'Your chamber membership has expired', render_email(
            "Hi {$m['full_name']},\n\nYour membership expired on " . fmt_date($m['expires_at']) . ". Renew any time to restore access to member benefits, the directory and vendor apps:\n\n" . renewal_link_text($m)));
        $expired++;
    }
    // Closest deadline first, so a member who is already inside 7 days gets one reminder, not two in the same run.
    foreach ([7, 30] as $days) {
        $due = rows($select . "m.status = 'active' AND m.expires_at > ? AND m.expires_at <= ? AND (m.last_reminder_days IS NULL OR m.last_reminder_days > ?)",
            [$now, utc_plus("+$days days"), $days]);
        foreach ($due as $m) {
            update('members', (int)$m['id'], ['last_reminder_days' => $days]);
            send_email($m['email'], 'Your membership renews on ' . fmt_date($m['expires_at']), render_email(
                "Hi {$m['full_name']},\n\nYour chamber membership expires on **" . fmt_date($m['expires_at']) . "**. Renew now to keep your benefits without interruption:\n\n" . renewal_link_text($m)));
            $reminded++;
        }
    }
    foreach (LAPSED_REMINDER_DAYS as $days) {
        $due = rows($select . "m.status = 'expired' AND m.expires_at <= ? AND m.expires_at > ? AND (m.last_reminder_days IS NULL OR m.last_reminder_days > ?)",
            [utc_plus("-$days days"), utc_plus('-1 year'), -$days]);
        foreach ($due as $m) {
            update('members', (int)$m['id'], ['last_reminder_days' => -$days]);
            send_email($m['email'], 'We miss you at the chamber: renew your membership', render_email(
                "Hi {$m['full_name']},\n\nYour chamber membership expired on " . fmt_date($m['expires_at']) . ". We'd love to have you back. Renewing restores your member benefits, your directory listing and access to vendor apps:\n\n"
                . renewal_link_text($m) . "\n\nIf you've already renewed by check or another way, please reply to this email and we'll update your record."));
            $lapsed++;
        }
    }
    set_setting('renewals_last_run', $now);
    return ['reminded' => $reminded, 'expired' => $expired, 'lapsed' => $lapsed];
}

/**
 * The renew link for an email. Members who never signed in (for example, ones added from imported contacts)
 * also get a link to set their password first, valid 30 days, that then takes them to the renewal page.
 */
function renewal_link_text(array $m): string
{
    $renewUrl = abs_url('/portal/billing');
    if (!empty($m['last_login_at'])) return $renewUrl;
    $token = bin2hex(random_bytes(32));
    insert('password_resets', ['user_id' => (int)$m['user_id'], 'token_hash' => hash('sha256', $token), 'expires_at' => utc_plus('+30 days')]);
    return "Renew here: $renewUrl\n\nFirst time signing in to the member portal? Set your password here first (link valid 30 days):\n\n"
        . abs_url('/reset?token=' . $token . '&return=' . urlencode('/portal/billing'));
}

/** Tags a contact "member" (active) or "lapsed-member" (expired), removing the other tag. */
function crm_set_member_tag(string $email, bool $active): void
{
    $c = row('SELECT * FROM contacts WHERE email = ?', [strtolower(trim($email))]);
    if (!$c) return;
    $tags = array_values(array_diff(json_list($c['tags']), ['member', 'lapsed-member']));
    $tags[] = $active ? 'member' : 'lapsed-member';
    update('contacts', (int)$c['id'], ['tags' => json_encode($tags, JSON_UNESCAPED_UNICODE)]);
}

/** Reads a date typed by staff or found in a spreadsheet: 2026-03-31, 3/31/2026 or 3/31/26. Returns Y-m-d or null. */
function parse_member_date(?string $text): ?string
{
    $text = trim((string)$text);
    if ($text === '') return null;
    foreach (['Y-m-d', 'n/j/Y', 'n/j/y', 'n-j-Y', 'Y/n/j'] as $f) {
        $d = DateTimeImmutable::createFromFormat('!' . $f, $text);
        $err = DateTimeImmutable::getLastErrors();
        if ($d && (!$err || ($err['warning_count'] === 0 && $err['error_count'] === 0)) && (int)$d->format('Y') >= 1950) return $d->format('Y-m-d');
    }
    return null;
}

/** Finds a tier by name, slug or annual price ("Empresarial", "emprendedor", "450"). */
function find_tier(string $text): ?array
{
    $key = mb_strtolower(trim($text), 'UTF-8');
    if ($key === '') return null;
    $key = strtr($key, ['$' => '', ',' => '']);
    foreach (rows('SELECT * FROM tiers ORDER BY price DESC') as $t) {
        $name = mb_strtolower($t['name'], 'UTF-8');
        if ($key === $t['slug'] || $key === $name || (is_numeric($key) && (float)$key === (float)$t['price'])
            || str_starts_with($name, $key) || str_starts_with($key, $t['slug'])) return $t;
    }
    return null;
}

/**
 * Makes a contact (or any email) a member with a tier and dates, or updates the membership if it exists.
 * Creates their portal account if needed, without emailing them: the first renewal email carries a link to set a password.
 * Status follows the expiry date: active if it is in the future, expired if it has passed.
 * $f: tier_id, expires (Y-m-d), joined (Y-m-d, optional), name, company, phone, status ('cancelled' to override).
 * Returns ['member_id' => int, 'status' => string, 'created' => bool].
 */
function make_member(string $email, array $f): array
{
    $email = strtolower(trim($email));
    $c = row('SELECT * FROM contacts WHERE email = ?', [$email]);
    $name = trim((string)($f['name'] ?? '')) ?: trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
    $company = trim((string)($f['company'] ?? '')) ?: ($c['company'] ?? '');
    $phone = trim((string)($f['phone'] ?? '')) ?: ($c['phone'] ?? '');
    if ($name === '') $name = $company !== '' ? $company : explode('@', $email)[0];

    $expires = to_utc($f['expires'] . ' 23:59');
    $joined = !empty($f['joined']) ? to_utc($f['joined'] . ' 00:00') : utc_plus('-1 year', $expires);
    $status = ($f['status'] ?? '') === 'cancelled' ? 'cancelled' : ($expires > now_utc() ? 'active' : 'expired');

    $uid = (int)(val('SELECT id FROM users WHERE email = ?', [$email]) ?? 0);
    if (!$uid) $uid = create_user($email, $name, bin2hex(random_bytes(16)));
    $m = row('SELECT * FROM members WHERE user_id = ?', [$uid]);
    // Imported lapsed members count as already told about the expiry; the after-expiry reminders still go out.
    $fields = ['tier_id' => (int)$f['tier_id'], 'status' => $status, 'joined_at' => $joined, 'expires_at' => $expires,
        'last_reminder_days' => $status === 'active' ? null : 0];
    if ($m) {
        if ($company !== '' && $m['company_name'] === '') $fields['company_name'] = $company;
        if ($phone !== '' && $m['phone'] === '') $fields['phone'] = $phone;
        update('members', (int)$m['id'], $fields);
        $mid = (int)$m['id'];
    } else {
        $mid = insert('members', $fields + ['user_id' => $uid, 'contact_name' => $name, 'company_name' => $company, 'phone' => $phone,
            'bio' => '', 'notes' => '', 'created_at' => now_utc()]);
    }
    crm_upsert($email, ['user_id' => $uid, 'source' => 'import', 'first_name' => first_name($name), 'last_name' => last_name($name), 'company' => $company, 'phone' => $phone]);
    crm_set_member_tag($email, $status === 'active');
    return ['member_id' => $mid, 'status' => $status, 'created' => !$m];
}

/** Shared hosting has no background workers, so also run the renewal job lazily once a day. */
function maybe_run_daily_jobs(): void
{
    try {
        $last = setting('renewals_last_run');
        if (!$last || strtotime($last . ' UTC') < time() - 86400) run_renewal_job();
    } catch (Throwable $ex) {
        error_log('Renewal job failed: ' . $ex->getMessage());
    }
    try {
        // Only creates the month's draft here; approved newsletters are sent by the cron job.
        $last = setting('newsletter_check_last_run');
        if (!$last || strtotime($last . ' UTC') < time() - 3600) { set_setting('newsletter_check_last_run', now_utc()); run_newsletter_job(false); }
    } catch (Throwable $ex) {
        error_log('Newsletter job failed: ' . $ex->getMessage());
    }
}

// =====================================================================
// Mailing CRM
// =====================================================================

/**
 * Creates or updates a contact by email, merging tags. Doesn't overwrite filled fields with blanks.
 * $f: first_name, last_name, company, phone, tags[], source, user_id, subscribed (bool)
 */
function crm_upsert(string $email, array $f = []): int
{
    $email = strtolower(trim($email));
    $c = row('SELECT * FROM contacts WHERE email = ?', [$email]);
    $isNew = !$c;
    if ($isNew) {
        $id = insert('contacts', ['email' => $email, 'source' => $f['source'] ?? 'manual', 'subscribed' => isset($f['subscribed']) ? (int)$f['subscribed'] : 1,
            'tags' => '[]', 'unsubscribe_token' => bin2hex(random_bytes(16)), 'created_at' => now_utc()]);
        $c = row('SELECT * FROM contacts WHERE id = ?', [$id]);
    }
    $changes = [];
    if (!$isNew && isset($f['subscribed'])) $changes['subscribed'] = (int)$f['subscribed'];
    foreach (['first_name', 'last_name', 'company', 'phone'] as $k) if (trim((string)($f[$k] ?? '')) !== '') $changes[$k] = trim($f[$k]);
    if (!empty($f['user_id'])) $changes['user_id'] = (int)$f['user_id'];
    if (!empty($f['tags'])) {
        $tags = json_list($c['tags']);
        foreach ($f['tags'] as $t) { $t = mb_strtolower($t, 'UTF-8'); if (!in_array($t, $tags, true)) $tags[] = $t; }
        $changes['tags'] = json_encode($tags, JSON_UNESCAPED_UNICODE);
    }
    update('contacts', (int)$c['id'], $changes);
    return (int)$c['id'];
}

/** Subscribed contacts matching segment rules (all subscribed contacts when $rules is null). */
function crm_resolve(?array $rules): array
{
    $list = rows('SELECT c.*, m.status AS member_status, m.tier_id FROM contacts c LEFT JOIN members m ON m.user_id = c.user_id AND c.user_id IS NOT NULL
                  WHERE c.subscribed = 1 ORDER BY c.id');
    if ($rules === null) return $list;
    $tags = $rules['tags'] ?? []; $statuses = $rules['statuses'] ?? []; $tierIds = array_map('intval', $rules['tier_ids'] ?? []); $sources = $rules['sources'] ?? [];
    return array_values(array_filter($list, function ($c) use ($tags, $statuses, $tierIds, $sources) {
        $ct = json_list($c['tags']);
        return (!$tags || array_intersect($tags, $ct))
            && (!$sources || in_array($c['source'], $sources, true))
            && (!$statuses || in_array($c['member_status'] ?? 'non-member', $statuses, true))
            && (!$tierIds || ($c['tier_id'] && in_array((int)$c['tier_id'], $tierIds, true)));
    }));
}

function crm_personalize(string $body, array $c): string
{
    return str_replace(['{{firstName}}', '{{company}}'], [($c['first_name'] ?? '') !== '' ? $c['first_name'] : 'friend', $c['company'] ?? ''], $body);
}

function segment_rules(?array $segment): ?array { return $segment ? json_list($segment['rules']) : null; }

function crm_send_campaign(int $campaignId): int
{
    $c = row('SELECT * FROM campaigns WHERE id = ?', [$campaignId]);
    if (!$c) throw new RuntimeException('Campaign not found.');
    if ($c['status'] === 'sent') throw new RuntimeException('This campaign was already sent.');
    // Newsletters go out only after an admin approved them; other campaigns are sent straight from their draft.
    $from = in_array($c['kind'], ['newsletter', 'special'], true) ? 'approved' : 'draft';
    if ($c['status'] !== $from) throw new RuntimeException('This newsletter must be approved by an admin before it can be sent.');
    // Claim the campaign first so a double click (or two cron runs) can't send it twice.
    if (q("UPDATE campaigns SET status = 'sent', sent_at = ? WHERE id = ? AND status = ?", [now_utc(), $campaignId, $from])->rowCount() === 0)
        throw new RuntimeException('This campaign was already sent.');
    @set_time_limit(0);
    $segment = $c['segment_id'] ? row('SELECT * FROM segments WHERE id = ?', [$c['segment_id']]) : null;
    $sent = 0;
    $body = nl_expand($c['body'], $c['period']);
    foreach (crm_resolve(segment_rules($segment)) as $contact) {
        $html = render_email(crm_personalize($body, $contact), abs_url('/unsubscribe/' . $contact['unsubscribe_token']));
        [$ok, $ref] = send_email($contact['email'], $c['subject'], $html);
        insert('campaign_sends', ['campaign_id' => $campaignId, 'contact_id' => $contact['id'], 'success' => $ok ? 1 : 0, 'provider_ref' => $ref, 'created_at' => now_utc()]);
        if ($ok) $sent++;
    }
    update('campaigns', $campaignId, ['recipient_count' => $sent]);
    return $sent;
}

function crm_all_tags(): array
{
    $all = [];
    foreach (rows('SELECT tags FROM contacts') as $r) foreach (json_list($r['tags']) as $t) $all[$t] = true;
    $tags = array_keys($all);
    sort($tags);
    return $tags;
}

// =====================================================================
// Vendor app sign-on: HS256 JWT valid 5 minutes, appended as ?ec_token=
// =====================================================================

function vendor_token(array $user, array $app): string
{
    $b64 = fn($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    $now = time();
    $header = $b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = $b64(json_encode([
        'iss' => 'ecuachamber', 'aud' => 'vendor-app-' . $app['id'], 'sub' => (string)$user['id'], 'email' => $user['email'], 'name' => $user['full_name'],
        'company' => $user['company_name'] ?? '', 'tier' => $user['tier_slug'] ?? 'staff', 'iat' => $now, 'exp' => $now + 300,
    ]));
    $sig = $b64(hash_hmac('sha256', "$header.$payload", (string)config('integrations', 'vendor_sso_secret'), true));
    return "$header.$payload.$sig";
}
