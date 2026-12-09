<?php
require_once 'auth.php';

if (!empty($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$errors = [
    'login'    => $_SESSION['login_error'] ?? '',
    'register' => $_SESSION['register_error'] ?? ''
];
$activeForm = $_SESSION['active_form'] ?? 'login';
$notice = $_SESSION['flash'][0] ?? '';
unset($_SESSION['login_error'], $_SESSION['register_error'], $_SESSION['active_form'], $_SESSION['flash']);

function showError($error) {
    return !empty($error) ? "<p class='error-message'>" . e($error) . "</p>" : '';
}
function isActiveForm($formName, $activeForm) {
    return $formName === $activeForm ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crop Rotation Soil Planner</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="container">

        <!-- LOGIN -->
        <div class="form-box <?= isActiveForm('login', $activeForm); ?>" id="login-form">
            <form action="login_register.php" method="post">
                <?= csrf_field() ?>
                <h2>Login</h2>
                <?php if ($notice): ?><p class="error-message"><?= e($notice) ?></p><?php endif; ?>
                <?= showError($errors['login']); ?>
                <input type="email" name="email" placeholder="Email" autocomplete="username" required>
                <input type="password" name="password" placeholder="Password" autocomplete="current-password" required>
                <button type="submit" name="login">Login</button>
                <p>Don't have an account? <a href="#" onclick="showForm('register-form'); return false;">Register</a></p>
            </form>
        </div>

        <!-- REGISTER -->
        <div class="form-box <?= isActiveForm('register', $activeForm); ?>" id="register-form">
            <form action="login_register.php" method="post">
                <?= csrf_field() ?>
                <h2>Register</h2>
                <?= showError($errors['register']); ?>
                <input type="text" name="name" placeholder="Name" maxlength="100" required>
                <input type="email" name="email" placeholder="Email" maxlength="150" autocomplete="username" required>
                <input type="tel" name="contact_number" placeholder="Contact number (optional)" maxlength="20" pattern="[0-9+()\-\s]{7,20}">
                <input type="password" name="password" placeholder="Password (min. 8 characters)" minlength="8" maxlength="72" autocomplete="new-password" required>
                <select name="role" required>
                    <option value="">---Select Role---</option>
                    <option value="manager">MANAGER</option>
                    <option value="farmer">FARMER</option>
                    <option value="other">OTHER</option>
                </select>
                <button type="submit" name="register">Register</button>
                <p>Already have an account? <a href="#" onclick="showForm('login-form'); return false;">Login</a></p>
            </form>
        </div>

    </div>
    <script src="script.js"></script>
</body>
</html>
