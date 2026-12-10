<?php
/** Accounts, sessions and access rules. Roles: member (default), staff, admin. */

const MIN_PASSWORD = 8;
const MAX_FAILED_LOGINS = 8;

function start_session(): void
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $lifetime = 60 * 60 * 24 * 30;
    ini_set('session.gc_maxlifetime', (string)$lifetime);
    ini_set('session.use_strict_mode', '1');
    session_name('ecuachamber');
    session_set_cookie_params(['lifetime' => $lifetime, 'path' => BASE_PATH ?: '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/** The signed-in user with membership and tier columns (m_*, t_*), loaded once per request. */
function current_user(): ?array
{
    static $loaded = false, $user = null;
    if ($loaded) return $user;
    $loaded = true;
    $id = $_SESSION['uid'] ?? null;
    if (!$id) return null;
    $user = row('SELECT u.*, m.id AS member_id, m.status AS member_status, m.tier_id, m.company_name, m.expires_at, m.joined_at, m.auto_renew,
                        t.name AS tier_name, t.slug AS tier_slug, t.level AS tier_level, t.price AS tier_price
                 FROM users u LEFT JOIN members m ON m.user_id = u.id LEFT JOIN tiers t ON t.id = m.tier_id WHERE u.id = ?', [$id]);
    if (!$user || (int)($user['session_version'] ?? 0) !== (int)($_SESSION['sv'] ?? 0)) { $user = null; unset($_SESSION['uid']); }
    return $user;
}

function is_staff(): bool { $u = current_user(); return $u && in_array($u['role'], ['staff', 'admin'], true); }
function is_admin(): bool { $u = current_user(); return $u && $u['role'] === 'admin'; }
function is_active_member(): bool { $u = current_user(); return $u && ($u['member_status'] ?? null) === 'active'; }

/** Tier access level for benefits and vendor apps; staff see everything. */
function access_level(): int
{
    if (is_staff()) return 99;
    $u = current_user();
    return $u && $u['member_status'] === 'active' ? (int)$u['tier_level'] : 0;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$user['id'];
    $_SESSION['sv'] = (int)$user['session_version'];
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Returns the user on success, or an error message. */
function attempt_login(string $email, string $password)
{
    $u = row('SELECT * FROM users WHERE email = ?', [strtolower(trim($email))]);
    if ($u && $u['locked_until'] && strtotime($u['locked_until'] . ' UTC') > time()) return 'Too many attempts. Try again in a few minutes.';
    if (!$u || !password_verify($password, $u['password_hash'])) {
        if ($u) {
            $fails = (int)$u['failed_logins'] + 1;
            update('users', (int)$u['id'], $fails >= MAX_FAILED_LOGINS
                ? ['failed_logins' => 0, 'locked_until' => utc_plus('+5 minutes')]
                : ['failed_logins' => $fails]);
        }
        return 'Email or password is incorrect.';
    }
    $changes = ['failed_logins' => 0, 'locked_until' => null, 'last_login_at' => now_utc()];
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) $changes['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    update('users', (int)$u['id'], $changes);
    return $u;
}

function create_user(string $email, string $name, string $password, string $role = 'member', bool $mustChange = false): int
{
    return insert('users', [
        'email' => strtolower(trim($email)), 'full_name' => trim($name), 'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role, 'must_change_password' => $mustChange ? 1 : 0, 'created_at' => now_utc(),
    ]);
}

/** Sets a new password and signs out other sessions. */
function set_password(int $userId, string $password): void
{
    q('UPDATE users SET password_hash = ?, must_change_password = 0, session_version = session_version + 1 WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $userId]);
    if (($_SESSION['uid'] ?? null) == $userId) $_SESSION['sv'] = (int)val('SELECT session_version FROM users WHERE id = ?', [$userId]);
}

// ---------- Guards (call at the top of a page) ----------
function require_login(): array
{
    $u = current_user();
    if (!$u) redirect('/login?return=' . urlencode(substr($_SERVER['REQUEST_URI'], strlen(BASE_PATH))));
    // The demo admin (and anyone given a temporary password) must choose a new password first.
    if ($u['must_change_password'] && ROUTE !== 'portal/profile') {
        flash_error('Please choose a new password before continuing.');
        redirect('/portal/profile#password');
    }
    return $u;
}

function require_staff(): array
{
    $u = require_login();
    if (!is_staff()) redirect('/portal');
    return $u;
}

function require_admin(): array
{
    $u = require_staff();
    if (!is_admin()) { flash_error('Only admins can open that page.'); redirect('/admin'); }
    return $u;
}

/** Portal pages that need an ACTIVE membership (staff always pass). */
function require_active_member(): array
{
    $u = require_login();
    if (!is_staff() && !is_active_member()) redirect('/portal?inactive=1');
    return $u;
}

/** Only allow redirects to paths inside this site. */
function safe_return(?string $path, string $fallback = '/portal'): string
{
    $path = (string)$path;
    return (str_starts_with($path, '/') && !str_starts_with($path, '//') && !str_contains($path, '\\')) ? $path : $fallback;
}
