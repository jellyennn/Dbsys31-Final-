<?php
// Handles the Login and Register forms that index.php posts here.
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}
csrf_check();

// Send the person back to the login/register page with a message under the right form
function back_to_form($form, $msg) {
    $_SESSION[$form . '_error'] = $msg;
    $_SESSION['active_form'] = $form;
    header("Location: index.php");
    exit();
}

// ---------------- REGISTER ----------------
if (isset($_POST['register'])) {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['contact_number'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $role  = $_POST['role'] ?? '';

    if ($name === '' || mb_strlen($name) > 100) {
        back_to_form('register', 'Full name is required (100 characters max).');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        back_to_form('register', 'Please enter a valid email address.');
    }
    if (!valid_phone($phone)) {
        back_to_form('register', 'Contact number may only contain digits, spaces, + - ( ) and be 7-20 characters.');
    }
    if (strlen($pass) < 8 || strlen($pass) > 72) {
        back_to_form('register', 'Password must be 8 to 72 characters.');
    }
    // Self-registration can never create an admin
    if (!in_array($role, ['manager', 'farmer', 'other'], true)) {
        back_to_form('register', 'Please select a role.');
    }
    if (exists_row($conn, "SELECT id FROM users WHERE email = ?", 's', $email)) {
        back_to_form('register', 'That email is already registered. Try logging in instead.');
    }

    // The very first account becomes the administrator
    $first = ((int)(rows($conn, "SELECT COUNT(*) c FROM users")[0]['c'] ?? 1)) === 0;
    if ($first) $role = 'admin';

    $st = q($conn, "INSERT INTO users (name, email, contact_number, password, role) VALUES (?,?,?,?,?)",
            'sssss', $name, $email, $phone !== '' ? $phone : null, password_hash($pass, PASSWORD_DEFAULT), $role);
    if (!$st || $st->affected_rows < 1) {
        back_to_form('register', 'Could not create the account. Please try again.');
    }

    flash($first
        ? 'Account created. You are the first user, so you are the administrator. Please log in.'
        : 'Account created. Please log in.');
    $_SESSION['active_form'] = 'login';
    header("Location: index.php");
    exit();
}

// ---------------- LOGIN ----------------
if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    // Basic brute-force brake: 5 failures within 5 minutes pauses logins for this browser session
    $now = time();
    $fails = array_values(array_filter($_SESSION['login_fail'] ?? [], fn($t) => $t > $now - 300));
    if (count($fails) >= 5) {
        $_SESSION['login_fail'] = $fails;
        back_to_form('login', 'Too many failed attempts. Please wait a few minutes and try again.');
    }

    $u = rows($conn, "SELECT id, name, email, password, role FROM users WHERE email = ?", 's', $email)[0] ?? null;
    if (!$u || !password_verify($pass, $u['password'])) {
        $fails[] = $now;
        $_SESSION['login_fail'] = $fails;
        back_to_form('login', 'Incorrect email or password.');
    }

    // Upgrade the stored hash if PHP's default algorithm has moved on
    if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
        q($conn, "UPDATE users SET password = ? WHERE id = ?", 'si', password_hash($pass, PASSWORD_DEFAULT), (int)$u['id']);
    }

    session_regenerate_id(true);
    unset($_SESSION['login_fail'], $_SESSION['active_form']);
    $_SESSION['user_id'] = (int)$u['id'];
    $_SESSION['name']    = $u['name'];
    $_SESSION['email']   = $u['email'];
    $_SESSION['role']    = $u['role'];
    header("Location: dashboard.php");
    exit();
}

header("Location: index.php");
exit();
