<?php
/**
 * Monthly newsletters.
 *
 * A newsletter is a campaign with kind = 'newsletter' and a period ('2027-01'). Each month:
 *  1. A draft arrives: uploaded through the API (POST /api/newsletters), imported from a .json file
 *     in Admin > Newsletters, or created by the app itself from a template on the "create day".
 *  2. Admins are emailed that it is waiting. Staff can edit it; only an admin can approve it.
 *  3. Approving sets a send time. The cron job (app/cron.php) sends it once that time has passed.
 *     Nothing is ever sent without an approval.
 *
 * Merge blocks filled from the app's own data when the newsletter is previewed or sent:
 *   {{new_members}}      members who joined during the month before the newsletter's period
 *   {{upcoming_events}}  published events in the next 60 days
 *
 * Besides the monthly issue, each month can have one special edition (kind 'special', e.g. a holiday
 * greeting). It follows the same draft -> admin approval -> scheduled send path.
 */

const NEWSLETTER_DEFAULTS = [
    'newsletter_enabled' => '1',
    'newsletter_create_day' => '3',   // day of the month the app creates a template draft if none arrived
    'newsletter_send_day' => '10',    // suggested send date when approving
    'newsletter_send_hour' => '9',    // suggested send hour (chamber time zone)
    'newsletter_segment_id' => '',    // '' = all subscribed contacts
];

function nl_setting(string $key): string { return (string)setting($key, NEWSLETTER_DEFAULTS[$key] ?? ''); }

/** Current period in the chamber's time zone, e.g. '2027-01'. */
function nl_current_period(): string { return (new DateTimeImmutable('now', tz()))->format('Y-m'); }

function nl_valid_period(string $p): bool { return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p); }

/** "Enero 2027 / January 2027" */
function nl_period_label(string $period, string $lang = 'both'): string
{
    [$y, $m] = array_map('intval', explode('-', $period));
    $es = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'][$m - 1];
    $en = date('F', mktime(0, 0, 0, $m, 1, $y));
    return match ($lang) { 'es' => ucfirst($es) . " $y", 'en' => "$en $y", default => ucfirst($es) . " $y / $en $y" };
}

/** UTC [start, end) of the month before $period, in the chamber's time zone. */
function nl_previous_month_range(string $period): array
{
    $start = (new DateTimeImmutable($period . '-01 00:00:00', tz()))->modify('-1 month');
    $end = $start->modify('+1 month');
    $utc = new DateTimeZone('UTC');
    return [$start->setTimezone($utc)->format('Y-m-d H:i:s'), $end->setTimezone($utc)->format('Y-m-d H:i:s')];
}

/** Active members who joined in the month before $period and are listed in the directory. Real data only. */
function nl_new_members(string $period): array
{
    [$from, $to] = nl_previous_month_range($period);
    return rows("SELECT m.company_name, m.contact_name, m.industry, m.city, m.website, t.name AS tier_name
                 FROM members m JOIN tiers t ON t.id = m.tier_id
                 WHERE m.status = 'active' AND m.show_in_directory = 1 AND m.joined_at >= ? AND m.joined_at < ?
                 ORDER BY m.joined_at, m.id", [$from, $to]);
}

function nl_upcoming_events(int $days = 60): array
{
    return rows('SELECT * FROM events WHERE published = 1 AND starts_at >= ? AND starts_at < ? ORDER BY starts_at LIMIT 8', [now_utc(), utc_plus("+$days days")]);
}

/** Text (in the email markup) for the {{new_members}} block. */
function nl_new_members_block(string $period): string
{
    $list = nl_new_members($period);
    if (!$list) return "_Este mes no hay nuevos miembros que anunciar. / No new members to announce this month._";
    $out = [];
    foreach ($list as $m) {
        $name = display_name($m);
        $extra = array_filter([$m['industry'], $m['city']]);
        $line = '- **' . $name . '**' . ($extra ? ' · ' . implode(', ', $extra) : '');
        if ($m['website'] !== '' && preg_match('#^https?://#', $m['website'])) $line .= ' · [' . preg_replace('#^https?://(www\.)?#', '', rtrim($m['website'], '/')) . '](' . $m['website'] . ')';
        $out[] = $line;
    }
    return implode("\n", $out);
}

function nl_upcoming_events_block(): string
{
    $list = nl_upcoming_events();
    if (!$list) return "_Pronto anunciaremos nuevos eventos. / New events will be announced soon._";
    $out = [];
    foreach ($list as $ev) {
        $out[] = '- **' . $ev['title'] . '** · ' . fmt_when($ev['starts_at']) . ($ev['location'] !== '' ? ' · ' . $ev['location'] : '')
            . ' · [Info](' . abs_url('/events/' . $ev['slug']) . ')';
    }
    return implode("\n", $out);
}

/** Replaces {{new_members}} and {{upcoming_events}} with live lists. Personal merge fields are handled by crm_personalize. */
function nl_expand(string $body, ?string $period): string
{
    if (str_contains($body, '{{new_members}}')) $body = str_replace('{{new_members}}', nl_new_members_block($period ?: nl_current_period()), $body);
    if (str_contains($body, '{{upcoming_events}}')) $body = str_replace('{{upcoming_events}}', nl_upcoming_events_block(), $body);
    return $body;
}

/** Starting text for a draft the app creates itself (when no written newsletter arrived). */
function nl_template(string $period): string
{
    return "Hola {{firstName}},\n\n"
        . "Bienvenido al boletín de " . nl_period_label($period, 'es') . " de la " . site('name') . ".\n\n"
        . "## Noticias de la Cámara / Chamber news\n\n"
        . "[Escriba aquí las noticias del mes. / Write this month's news here.]\n\n"
        . "## Bienvenidos, nuevos miembros / Welcome, new members\n\n{{new_members}}\n\n"
        . "## Próximos eventos / Upcoming events\n\n{{upcoming_events}}\n\n"
        . "---\n\n"
        . "Hi {{firstName}}, welcome to the " . nl_period_label($period, 'en') . " newsletter of the " . site('name') . ".";
}

const NL_KINDS = ['newsletter', 'special'];

/** The month's regular newsletter, or (kind 'special') its special edition, e.g. a holiday greeting. */
function nl_find(string $period, string $kind = 'newsletter'): ?array
{
    return row('SELECT * FROM campaigns WHERE kind = ? AND period = ?', [$kind, $period]);
}

/**
 * Creates or replaces the draft for a period. Returns [campaignId, 'created'|'replaced'].
 * Throws RuntimeException if that period's newsletter was already approved or sent.
 */
function nl_save_draft(string $period, string $subject, string $body, string $origin, string $notes = '', string $kind = 'newsletter', ?string $name = null): array
{
    if (!in_array($kind, NL_KINDS, true)) throw new RuntimeException('edition must be "monthly" or "special".');
    if (!nl_valid_period($period)) throw new RuntimeException('period must look like 2027-01.');
    $subject = trim($subject); $body = str_replace("\r", '', trim($body));
    if ($subject === '' || $body === '') throw new RuntimeException('subject and body are required.');
    if (mb_strlen($subject) > 250) throw new RuntimeException('subject is too long (250 characters max).');
    if (strlen($body) > 200000) throw new RuntimeException('body is too long.');
    $segId = (int)nl_setting('newsletter_segment_id');
    $segId = $segId && val('SELECT id FROM segments WHERE id = ?', [$segId]) ? $segId : null;
    $existing = nl_find($period, $kind);
    $label = $kind === 'special' ? 'special edition' : 'newsletter';
    $name = trim((string)$name) !== '' ? mb_substr(trim($name), 0, 180) : ($kind === 'special' ? 'Special edition ' : 'Newsletter ') . nl_period_label($period, 'en');
    if ($existing) {
        if ($existing['status'] !== 'draft') throw new RuntimeException("The $period $label is already {$existing['status']}. Unapprove it in Admin first to replace it.");
        update('campaigns', (int)$existing['id'], ['name' => $name, 'subject' => $subject, 'body' => $body, 'origin' => $origin, 'review_notes' => $notes, 'updated_at' => now_utc()]);
        nl_notify_admins((int)$existing['id'], true);
        return [(int)$existing['id'], 'replaced'];
    }
    $id = insert('campaigns', ['name' => $name, 'subject' => $subject, 'body' => $body, 'segment_id' => $segId,
        'status' => 'draft', 'kind' => $kind, 'period' => $period, 'origin' => $origin, 'review_notes' => $notes, 'created_at' => now_utc(), 'updated_at' => now_utc()]);
    nl_notify_admins($id, false);
    return [$id, 'created'];
}

/** Emails every admin that a newsletter is waiting for approval. */
function nl_notify_admins(int $campaignId, bool $replaced): void
{
    $c = row('SELECT * FROM campaigns WHERE id = ?', [$campaignId]);
    $link = abs_url('/admin/crm/campaigns/' . $campaignId);
    foreach (rows("SELECT email, full_name FROM users WHERE role = 'admin'") as $a) {
        send_email($a['email'], 'Newsletter waiting for approval: ' . $c['name'], render_email(
            "Hi " . first_name($a['full_name']) . ",\n\nThe newsletter **{$c['name']}** was " . ($replaced ? 'updated' : 'created')
            . " and is waiting for your review. Nothing is sent until an admin approves it.\n\n[Review and approve]($link)"));
    }
}

/** Default send time offered when approving: the send day of the newsletter's month at the send hour, or now if that has passed. */
function nl_default_send_at(string $period): string
{
    $day = max(1, min(28, (int)nl_setting('newsletter_send_day')));
    $hour = max(0, min(23, (int)nl_setting('newsletter_send_hour')));
    $local = (new DateTimeImmutable(sprintf('%s-%02d %02d:00:00', $period, $day, $hour), tz()));
    $utc = $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    return $utc > now_utc() ? $utc : now_utc();
}

function nl_approve(int $campaignId, int $adminId, string $sendAtUtc): void
{
    $n = q("UPDATE campaigns SET status = 'approved', approved_by = ?, approved_at = ?, scheduled_at = ? WHERE id = ? AND status = 'draft'",
        [$adminId, now_utc(), $sendAtUtc, $campaignId])->rowCount();
    if ($n === 0) throw new RuntimeException('Only a draft can be approved.');
}

function nl_unapprove(int $campaignId): void
{
    $n = q("UPDATE campaigns SET status = 'draft', approved_by = NULL, approved_at = NULL, scheduled_at = NULL WHERE id = ? AND status = 'approved'", [$campaignId])->rowCount();
    if ($n === 0) throw new RuntimeException('This newsletter is not waiting to be sent.');
}

/**
 * Monthly job, run by app/cron.php. Creates this month's template draft on/after the create day
 * (if no newsletter for the month exists), then sends approved newsletters whose time has come.
 * $send = false only creates drafts (used on ordinary page views).
 */
function run_newsletter_job(bool $send = true): array
{
    $out = ['created' => null, 'sent' => []];
    if (nl_setting('newsletter_enabled') === '1') {
        $period = nl_current_period();
        $today = (int)(new DateTimeImmutable('now', tz()))->format('j');
        if ($today >= (int)nl_setting('newsletter_create_day') && !nl_find($period) && setting('newsletter_skipped_' . $period) === null) {
            [$id] = nl_save_draft($period, 'Boletín ' . nl_period_label($period, 'es') . ' | ' . site('short_name') . ' Newsletter', nl_template($period), 'auto',
                'Created automatically from the template because no written newsletter was uploaded. Fill in the news section before approving.');
            $out['created'] = $id;
        }
    }
    if ($send) {
        foreach (rows("SELECT id FROM campaigns WHERE status = 'approved' AND scheduled_at IS NOT NULL AND scheduled_at <= ? ORDER BY scheduled_at", [now_utc()]) as $c) {
            try { $out['sent'][(int)$c['id']] = crm_send_campaign((int)$c['id']); }
            catch (RuntimeException $ex) { error_log('Newsletter send failed: ' . $ex->getMessage()); }
        }
        set_setting('newsletter_cron_last_run', now_utc());
    }
    return $out;
}

/** API keys for uploading drafts. Only a hash is stored; the key is shown once when generated. */
function nl_generate_api_key(): string
{
    $key = 'ecnl_' . bin2hex(random_bytes(24));
    set_setting('newsletter_api_key_hash', hash('sha256', $key));
    set_setting('newsletter_api_key_hint', substr($key, 0, 9) . '…' . substr($key, -4));
    return $key;
}

function nl_check_api_key(string $sent): bool
{
    $hash = (string)setting('newsletter_api_key_hash', '');
    return $hash !== '' && $sent !== '' && hash_equals($hash, hash('sha256', $sent));
}

/** Validates an uploaded/pasted newsletter (API body or .json file) and saves it as a draft. */
function nl_import(array $data, string $origin): array
{
    $period = trim((string)($data['period'] ?? ''));
    $subject = (string)($data['subject'] ?? '');
    $body = (string)($data['body'] ?? '');
    $notes = $data['notes'] ?? '';
    if (is_array($notes)) $notes = implode("\n", array_map('strval', $notes));
    if (!empty($data['sources']) && is_array($data['sources'])) {
        $notes = trim($notes . "\n\nSources:\n" . implode("\n", array_map(fn($s) => is_array($s) ? trim(($s['title'] ?? '') . ' ' . ($s['url'] ?? '')) : (string)$s, $data['sources'])));
    }
    $edition = strtolower(trim((string)($data['edition'] ?? 'monthly')));
    if (!in_array($edition, ['monthly', 'special'], true)) throw new RuntimeException('edition must be "monthly" or "special".');
    return nl_save_draft($period, $subject, $body, $origin, mb_substr((string)$notes, 0, 20000), $edition === 'special' ? 'special' : 'newsletter', isset($data['name']) ? (string)$data['name'] : null);
}
