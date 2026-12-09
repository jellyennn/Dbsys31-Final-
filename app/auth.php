<?php
// Shared helpers: session, access control, CSRF, flash messages.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}
require_once __DIR__ . '/config.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function require_login() {
    global $conn;
    static $checked = false;
    if (empty($_SESSION['user_id'])) {
        header("Location: index.php");
        exit();
    }
    if ($checked) return;
    // Re-check the account on every page: deleted users are logged out and role changes apply immediately.
    $u = rows($conn, "SELECT name, email, role FROM users WHERE id = ?", 'i', (int)$_SESSION['user_id'])[0] ?? null;
    if (!$u) {
        $_SESSION = [];
        session_destroy();
        header("Location: index.php");
        exit();
    }
    $_SESSION['name'] = $u['name'];
    $_SESSION['email'] = $u['email'];
    $_SESSION['role'] = $u['role'];
    $checked = true;
}
function has_role(...$roles) { return in_array($_SESSION['role'] ?? '', $roles, true); }
function require_role(...$roles) {
    require_login();
    if (!has_role(...$roles)) {
        http_response_code(403);
        exit("Access denied: your role cannot use this page.");
    }
}
// admin + manager can add/edit records; farmer + other are read-only
function can_edit() { return has_role('admin', 'manager'); }

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit("Invalid or expired form. Go back and try again.");
    }
}

function flash($msg, $type = 'ok') { $_SESSION['flash'] = [$msg, $type]; }
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        [$m, $t] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo "<div class='flash $t'>" . e($m) . "</div>";
    }
}

// Convenience: run a prepared statement and return the mysqli_stmt (or false)
function q($conn, $sql, $types = '', ...$params) {
    $st = $conn->prepare($sql);
    if (!$st) { error_log($conn->error); return false; }
    if ($types !== '') $st->bind_param($types, ...$params);
    if (!$st->execute()) { error_log($st->error); return false; }
    return $st;
}
function rows($conn, $sql, $types = '', ...$params) {
    $st = q($conn, $sql, $types, ...$params);
    return $st ? $st->get_result()->fetch_all(MYSQLI_ASSOC) : [];
}

// ---------- Data validation helpers ----------
function valid_date($d) {
    $dt = DateTime::createFromFormat('Y-m-d', (string)$d);
    return $dt && $dt->format('Y-m-d') === $d;
}
function valid_phone($p) { return $p === '' || preg_match('/^[0-9+()\-\s]{7,20}$/', $p); }
// Optional decimal from a form field: '' -> null, otherwise a float (or false when not numeric)
function opt_num($v) {
    $v = trim((string)$v);
    if ($v === '') return null;
    return is_numeric($v) ? (float)$v : false;
}
// True when a row already exists (used for duplicate checks). $exceptId lets edits keep their own row.
function exists_row($conn, $sql, $types, ...$params) { return (bool)rows($conn, $sql, $types, ...$params); }
