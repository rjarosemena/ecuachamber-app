<?php
/** Request, formatting and HTML helpers shared by every page. */

function config(?string $section = null, ?string $key = null)
{
    $c = $GLOBALS['CONFIG'];
    if ($section === null) return $c;
    $s = $c[$section] ?? [];
    return $key === null ? $s : ($s[$key] ?? null);
}

function site(string $key) { return config('site', $key); }

/** HTML-escape. */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** URL inside the app (adds the install folder when the app is not at the domain root). */
function u(string $path = '/'): string { return BASE_PATH . $path; }

/** Absolute URL for emails and payment redirects. */
function abs_url(string $path = '/'): string { return rtrim((string)site('base_url'), '/') . $path; }

function redirect(string $path): never
{
    $to = preg_match('#^https?://#', $path) ? $path : u($path);
    header('Location: ' . $to, true, 303);
    exit;
}

/** Redirect back to the current page (with its query string). */
function back(?string $message = null): never
{
    if ($message) flash($message);
    header('Location: ' . $_SERVER['REQUEST_URI'], true, 303);
    exit;
}

function not_found(): never
{
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code(404);
    render_layout('public', 'Not found', '<section class="section container tiny text-center"><h1 class="title mb-3">Page not found</h1>'
        . '<p class="text-muted">The page you\'re looking for doesn\'t exist or was moved.</p><a href="' . u('/') . '" class="btn btn-primary">Go home</a></section>');
    exit;
}

function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

/** Trimmed POST value. */
function p(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Trimmed GET value. */
function g(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function p_int(string $key, int $default = 0): int { return is_numeric($_POST[$key] ?? null) ? (int)$_POST[$key] : $default; }
function p_bool(string $key): bool { return !empty($_POST[$key]); }
function p_array(string $key): array { return array_values(array_filter((array)($_POST[$key] ?? []), 'is_string')); }

function valid_email(string $s): bool { return (bool)filter_var($s, FILTER_VALIDATE_EMAIL); }

// ---------- Flash messages ----------
function flash(string $msg): void { $_SESSION['flash'] = $msg; }
function flash_error(string $msg): void { $_SESSION['flash_error'] = $msg; }

function render_flash(array $errors = []): void
{
    if (!empty($_SESSION['flash'])) { echo '<div class="notice notice-success">' . e($_SESSION['flash']) . '</div>'; unset($_SESSION['flash']); }
    if (!empty($_SESSION['flash_error'])) { echo '<div class="notice notice-error">' . e($_SESSION['flash_error']) . '</div>'; unset($_SESSION['flash_error']); }
    render_errors($errors);
}

function render_errors(array $errors): void
{
    if (!$errors) return;
    echo '<div class="validation-summary-errors"><ul>';
    foreach ($errors as $err) echo '<li>' . e($err) . '</li>';
    echo '</ul></div>';
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

// ---------- Dates (stored UTC, shown in the chamber's time zone) ----------
function tz(): DateTimeZone
{
    static $tz = null;
    return $tz ??= new DateTimeZone(site('timezone') ?: 'America/New_York');
}

function local_dt(?string $utc): ?DateTimeImmutable
{
    if (!$utc) return null;
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(tz());
}

/** Local wall-clock string (from a form) to a UTC DATETIME string. */
function to_utc(string $local): string
{
    return (new DateTimeImmutable($local, tz()))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function fmt_date(?string $utc): string { return ($d = local_dt($utc)) ? $d->format('M j, Y') : '—'; }
function fmt_when(?string $utc): string { return ($d = local_dt($utc)) ? $d->format('D, M j, Y, g:i A') : '—'; }
function fmt_month(string $utc): string { return local_dt($utc)->format('M'); }
function fmt_day(string $utc): string { return local_dt($utc)->format('j'); }
function input_datetime(?string $utc): string { return ($d = local_dt($utc)) ? $d->format('Y-m-d\TH:i') : ''; }
function input_date(?string $utc): string { return ($d = local_dt($utc)) ? $d->format('Y-m-d') : ''; }
function local_year(): int { return (int)(new DateTimeImmutable('now', tz()))->format('Y'); }

function days_until(?string $utc): ?int
{
    if (!$utc) return null;
    return (int)ceil((strtotime($utc . ' UTC') - time()) / 86400);
}

function utc_plus(string $modifier, ?string $from = null): string
{
    return (new DateTimeImmutable($from ?? 'now', new DateTimeZone('UTC')))->modify($modifier)->format('Y-m-d H:i:s');
}

// ---------- Text ----------
function money($amount): string
{
    $a = (float)$amount;
    return '$' . number_format($a, fmod($a, 1.0) == 0.0 ? 0 : 2);
}

function slugify(string $s): string
{
    $s = mb_strtolower($s, 'UTF-8');
    if (class_exists('Normalizer')) $s = preg_replace('/\p{Mn}/u', '', Normalizer::normalize($s, Normalizer::FORM_D));
    else $s = strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}

/** "a, B, a" -> ["a", "b"] */
function parse_tags(?string $csv): array
{
    $out = [];
    foreach (explode(',', (string)$csv) as $t) {
        $t = mb_strtolower(trim($t), 'UTF-8');
        if ($t !== '' && !in_array($t, $out, true)) $out[] = $t;
    }
    return $out;
}

function lines(?string $text): array
{
    return array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', (string)$text))), fn($l) => $l !== ''));
}

function first_name(string $full): string { return explode(' ', trim($full), 2)[0]; }
function last_name(string $full): string { $p = explode(' ', trim($full), 2); return $p[1] ?? ''; }

function json_list(?string $json): array
{
    $v = json_decode((string)$json, true);
    return is_array($v) ? $v : [];
}

function display_name(array $m): string { return trim($m['company_name'] ?? '') !== '' ? $m['company_name'] : ($m['contact_name'] ?? ''); }

// ---------- UI snippets ----------
function badge(string $status): string
{
    $s = strtolower($status);
    $cls = match ($s) {
        'active', 'paid', 'confirmed', 'sent', 'open' => 'badge-green',
        'pending', 'draft' => 'badge-amber',
        'expired', 'failed' => 'badge-red',
        'need', 'approved' => 'badge-blue',
        'offer' => 'badge-gold',
        default => '',
    };
    return '<span class="badge ' . $cls . '">' . e($s) . '</span>';
}

/**
 * Picture box. Shows assets/img/<$image>.jpg (or .png/.webp) when that file exists,
 * otherwise a decorative navy/gold placeholder.
 */
function tile(?string $label = null, string $color = '#0b2a5b', string $cls = 'h-44', ?string $image = null): string
{
    $src = $image ? brand_file([$image], ['jpg', 'jpeg', 'webp', 'png']) : null;
    if ($src) {
        return '<div class="tile tile-photo ' . e($cls) . '" style="background-image:url(\'' . e($src) . '\')" role="img" aria-label="' . e($label ?? '') . '">'
            . ($label === null ? '' : '<span>' . e($label) . '</span>') . '</div>';
    }
    return '<div class="tile ' . e($cls) . '" style="--c:' . e($color) . '"><svg viewBox="0 0 100 60" preserveAspectRatio="none" aria-hidden="true">'
        . '<path d="M0 45 L20 30 L35 40 L55 18 L75 35 L100 22 L100 60 L0 60Z" fill="#fff"/></svg>'
        . ($label === null ? '' : '<span>' . e($label) . '</span>') . '</div>';
}

/** Plain text with blank-line paragraphs to escaped HTML paragraphs. */
function paragraphs(string $text): string
{
    $out = '';
    foreach (preg_split("/\n{2,}/", str_replace("\r", '', $text)) as $para) {
        if (trim($para) === '') continue;
        $out .= '<p>' . nl2br(e(trim($para)), false) . '</p>';
    }
    return $out;
}

function sel(bool $on): string { return $on ? ' selected' : ''; }
function chk(bool $on): string { return $on ? ' checked' : ''; }

/** Sends a CSV download. */
function send_csv(string $filename, array $header, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows accents correctly
    fputcsv($out, $header);
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}

/** Gallery photo URL: full https:// links are used as-is, uploaded files live under uploads/. */
function photo_src(string $url): string { return preg_match('#^https?://#', $url) ? $url : u('/' . ltrim($url, '/')); }
