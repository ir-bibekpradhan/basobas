<?php
// auth.php - login, logout, roles and brute-force protection.

// The logged-in user (a database row) or null. The database is checked on every request,
// so an account deactivated by the admin stops working immediately.
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['user_id'])) {
        $user = db_one('SELECT * FROM users WHERE id = ? AND is_active = 1', [$_SESSION['user_id']]);
        if ($user === null) {
            unset($_SESSION['user_id']);           // account removed or deactivated
        }
    }
    return $user;
}

// Page that needs a logged-in user.
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        // Remember where the visitor wanted to go (only links inside our own site).
        $target = $_SERVER['REQUEST_URI'] ?? '';
        if (is_local_path($target) && strpos($target, BASE_URL . '/') === 0) {
            $_SESSION['after_login'] = $target;
        }
        flash('info', 'Please log in to continue.');
        redirect('/login.php');
    }
    return $user;
}

// Page that needs one of the given roles, e.g. require_role('admin') or require_role('tenant', 'landlord')
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        abort(403, 'Your account type cannot open this page.');
    }
    return $user;
}

// Where each role goes after login.
function dashboard_path(string $role): string
{
    if ($role === 'admin') {
        return '/admin/dashboard.php';
    }
    return $role === 'landlord' ? '/landlord/dashboard.php' : '/tenant/dashboard.php';
}

function login_user(array $user): void
{
    session_regenerate_id(true);        // new session ID after login stops session fixation
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function logout_user(): void
{
    $_SESSION = [];                     // forget who the user was
    session_regenerate_id(true);        // new session ID; the old one is deleted on the server
}

// ---------- Brute-force protection ----------

function record_login_attempt(string $email, bool $success): void
{
    db_run('INSERT INTO login_attempts (email, ip, success, created_at) VALUES (?, ?, ?, ?)',
        [$email, client_ip(), $success ? 1 : 0, date('Y-m-d H:i:s')]);
}

// True if this email (or this IP address) failed too many times recently.
function is_locked_out(string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - LOCKOUT_MINUTES * 60);
    $byEmail = (int) db_value('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND success = 0 AND created_at > ?',
        [$email, $since]);
    // The IP limit is higher, because many students can share one college network.
    $byIp = (int) db_value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND created_at > ?',
        [client_ip(), $since]);
    return $byEmail >= MAX_LOGIN_ATTEMPTS || $byIp >= MAX_LOGIN_ATTEMPTS * 4;
}

// ---------- Input checks used by the register form ----------

function valid_password(string $password): bool
{
    return strlen($password) >= 8 && preg_match('/[A-Za-z]/', $password) && preg_match('/\d/', $password);
}

// Nepali mobile numbers: 97 or 98 followed by 8 digits.
function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^9[78]\d{8}$/', $phone);
}
