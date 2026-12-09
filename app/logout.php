<?php
// Ends the session completely so the account cannot be reused from this browser.
session_start();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $c = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
}
session_destroy();
header("Location: index.php");
exit();
