<?php
require_once 'auth.php';
require_login();
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';
        $u = rows($conn, "SELECT password FROM users WHERE id = ?", 'i', $uid)[0] ?? null;
        if (!$u || !password_verify($cur, $u['password'])) flash('Current password is incorrect.', 'err');
        elseif (strlen($new) < 8) flash('New password must be at least 8 characters.', 'err');
        elseif ($new !== $conf) flash('New password and confirmation do not match.', 'err');
        elseif ($new === $cur) flash('New password must be different from the current one.', 'err');
        else {
            q($conn, "UPDATE users SET password = ? WHERE id = ?", 'si', password_hash($new, PASSWORD_DEFAULT), $uid);
            session_regenerate_id(true);
            flash('Password changed.');
        }
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['contact_number'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) flash('Full name is required (100 characters max).', 'err');
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Please enter a valid email address.', 'err');
        elseif (!valid_phone($phone)) flash('Contact number may only contain digits, spaces, + - ( ) and be 7-20 characters.', 'err');
        elseif (exists_row($conn, "SELECT id FROM users WHERE email = ? AND id <> ?", 'si', $email, $uid)) flash('That email is already used by another account.', 'err');
        else {
            q($conn, "UPDATE users SET name=?, email=?, contact_number=? WHERE id=?", 'sssi', $name, $email, $phone ?: null, $uid);
            $_SESSION['name'] = $name; $_SESSION['email'] = $email;
            flash('Profile updated.');
        }
    }
    header("Location: profile.php");
    exit();
}

$me = rows($conn, "SELECT name, email, contact_number, role, created_at FROM users WHERE id = ?", 'i', $uid)[0] ?? null;
if (!$me) { header("Location: logout.php"); exit(); }
$page_title = 'My Profile';
include 'header.php';
?>
<h1>My Profile</h1>
<p class="muted">Role: <b><?= e($me['role']) ?></b> &middot; Member since <?= e(substr($me['created_at'], 0, 10)) ?></p>
<div class="grid">
<div class="card">
    <h2>Account details</h2>
    <form method="post" class="stack"><?= csrf_field() ?>
        <label>Full name *</label><input name="name" maxlength="100" required value="<?= e($me['name']) ?>">
        <label>Email address *</label><input type="email" name="email" maxlength="150" required value="<?= e($me['email']) ?>">
        <label>Contact number</label><input type="tel" name="contact_number" maxlength="20" value="<?= e($me['contact_number']) ?>">
        <p><button class="btn">Save profile</button></p>
    </form>
</div>
<div class="card">
    <h2>Change password</h2>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="password">
        <label>Current password *</label><input type="password" name="current_password" required autocomplete="current-password">
        <label>New password * (min. 8 characters)</label><input type="password" name="new_password" minlength="8" required autocomplete="new-password">
        <label>Confirm new password *</label><input type="password" name="confirm_password" minlength="8" required autocomplete="new-password">
        <p><button class="btn">Change password</button></p>
    </form>
</div>
</div>
<?php include 'footer.php'; ?>
