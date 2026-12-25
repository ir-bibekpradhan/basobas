<?php
// functions.php - small helpers used on every page (sessions, CSRF, escaping, messages).

// ---------- Session and security headers ----------

function start_secure_session(): void
{
    session_name('basobas_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,       // JavaScript cannot read the cookie
        'samesite' => 'Lax',      // the browser does not send it on cross-site POST requests
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();

    // Log the user out after a period of no activity.
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['flash'][] = ['info', 'You were logged out because you were away for a while.'];
    }
    $_SESSION['last_activity'] = time();
}

function send_security_headers(): void
{
    header('X-Frame-Options: DENY');                       // blocks clickjacking
    header('X-Content-Type-Options: nosniff');             // the browser must trust our content types
    header('Referrer-Policy: strict-origin-when-cross-origin');   // map tiles need to know our site
    // Only load scripts from our own site. Styles may be inline (small width values for the bar charts).
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org https://*.tile.openstreetmap.org; "
         . "media-src 'self'; connect-src 'self' https://nominatim.openstreetmap.org; "
         . "style-src 'self' 'unsafe-inline'; script-src 'self'; object-src 'none'; base-uri 'self'");
}

// ---------- Output and links ----------

// Escape text before printing it in HTML. This stops XSS. Use it for EVERY value from the user or database.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Build a link that works from any folder, e.g. url('/search.php')
function url(string $path = ''): string
{
    return BASE_URL . $path;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// True only for a plain path on our own site such as "/basobas/room.php?id=3".
// This stops "open redirect" tricks like "//evil.com" or "/\evil.com".
function is_local_path(string $path): bool
{
    return preg_match('#^/(?![/\\\\])[^\r\n\\\\]*$#', $path) === 1;
}

// Show an error page and stop. Example: abort(403, 'You cannot open this page.')
function abort(int $code, string $message): void
{
    http_response_code($code);
    $pageTitle = $code === 404 ? 'Page not found' : 'Access denied';
    $errorMessage = $message;
    require __DIR__ . '/error_page.php';
    exit;
}

// ---------- Flash messages (shown once after a redirect) ----------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];     // type: success, error, info
}

function show_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as [$type, $message]) {
        echo '<div class="alert alert-' . e($type) . '">' . e($message) . '</div>';
    }
    unset($_SESSION['flash']);
}

// ---------- CSRF protection ----------
// Every form has a secret token. A form sent from another website does not have it, so it is rejected.

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

// Call this at the top of any code that handles a POST form.
function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(403, 'The form could not be verified. Please go back, refresh the page and try again.');
    }
}

// For pages that only accept form submissions (actions like approve or cancel).
function require_post(): void
{
    if (!is_post()) {
        abort(405, 'This page only accepts form submissions.');
    }
    check_csrf();
}

// ---------- Reading form values ----------

function post_text(string $name, int $max = 255): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function post_int(string $name, int $default = 0): int
{
    $value = $_POST[$name] ?? null;
    return is_numeric($value) ? (int) $value : $default;
}

function get_int(string $name, int $default = 0): int
{
    $value = $_GET[$name] ?? null;
    return is_numeric($value) ? (int) $value : $default;
}

function post_checkbox(string $name): int
{
    return isset($_POST[$name]) ? 1 : 0;
}

// ---------- Formatting ----------

function rs($amount): string
{
    return 'Rs ' . number_format((float) $amount);
}

function fmt_datetime(?string $value): string
{
    return $value ? date('d M Y, h:i A', strtotime($value)) : '-';
}

function fmt_date(?string $value): string
{
    return $value ? date('d M Y', strtotime($value)) : '-';
}

function room_type_label(string $type): string
{
    $labels = ['single_room' => 'Single room', 'double_room' => 'Double room', 'flat' => 'Flat', 'hostel' => 'Hostel'];
    return $labels[$type] ?? $type;
}

function status_label(string $status): string
{
    return ucfirst(str_replace('_', ' ', $status));
}

function room_types(): array
{
    return ['single_room' => 'Single room', 'double_room' => 'Double room', 'flat' => 'Flat', 'hostel' => 'Hostel'];
}

// ---------- Logging and notifications ----------

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Save an important action so the admin can review it later.
// By default the logged-in user is recorded. Pass null when the system itself did the action.
function audit_log(string $action, string $details = '', ?int $userId = -1): void
{
    if ($userId === -1) {
        $userId = $_SESSION['user_id'] ?? null;
    }
    db_run('INSERT INTO audit_logs (user_id, action, details, ip, created_at) VALUES (?, ?, ?, ?, ?)',
        [$userId, $action, mb_substr($details, 0, 255), client_ip(), date('Y-m-d H:i:s')]);
}

// Send an in-app notification to a user.
// $link is the page that opens when the user clicks it (a path like '/tenant/dashboard.php?booking=5').
// $kind chooses the icon: booking, payment, room, account or message.
function notify(int $userId, string $message, ?string $link = null, string $kind = 'info'): void
{
    db_run('INSERT INTO notifications (user_id, message, kind, link, created_at) VALUES (?, ?, ?, ?, ?)',
        [$userId, mb_substr($message, 0, 255), $kind, $link, date('Y-m-d H:i:s')]);
}

// Extra SQL for every public room list: the landlord must still be verified and active.
// So when the admin removes a landlord's verification, that landlord's rooms are hidden until verified again.
// Use it after a WHERE ... r.status = 'approved' (the table alias must be r).
function public_room_sql(): string
{
    return ' AND EXISTS (SELECT 1 FROM users lu WHERE lu.id = r.landlord_id AND lu.is_verified = 1 AND lu.is_active = 1) ';
}

// Order bookings so that what needs attention comes first and cancelled or rejected ones come last.
// Pending and approved: soonest visit first. Completed: newest first. Rejected and cancelled: at the end.
function sort_bookings_smart(array $rows): array
{
    $group = ['pending' => 0, 'approved' => 0, 'completed' => 1, 'rejected' => 2, 'cancelled' => 2];
    usort($rows, function ($a, $b) use ($group) {
        $ga = $group[$a['status']] ?? 3;
        $gb = $group[$b['status']] ?? 3;
        if ($ga !== $gb) {
            return $ga <=> $gb;
        }
        return $ga === 0 ? strcmp($a['visit_start'], $b['visit_start']) : strcmp($b['visit_start'], $a['visit_start']);
    });
    return $rows;
}

// Build a link that keeps the current filters and changes some of them, e.g. keep_query(['f' => 'pending']).
function keep_query(array $change = []): string
{
    $query = array_merge($_GET, $change);
    foreach ($query as $key => $value) {
        if ($value === '' || $value === null) {
            unset($query[$key]);
        }
    }
    return '?' . http_build_query($query);
}

// The SELECT used whenever we list rooms: adds the cover photo, average rating and review count.
function room_select_sql(): string
{
    return "SELECT r.*, a.name AS area_name,
                   (SELECT filename FROM room_images WHERE room_id = r.id ORDER BY id LIMIT 1) AS cover,
                   (SELECT AVG(rating) FROM reviews WHERE room_id = r.id) AS avg_rating,
                   (SELECT COUNT(*) FROM reviews WHERE room_id = r.id) AS review_count
            FROM rooms r
            JOIN areas a ON a.id = r.area_id ";
}
