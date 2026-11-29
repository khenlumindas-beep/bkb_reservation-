<?php
require_once __DIR__ . '/../includes/security.php';
app_session_start();
send_security_headers();

// Destroy all session data (Log-out is only meaningful for a logged-in user).
$_SESSION = [];

if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

session_destroy();

// Do not let the browser show a protected page with the back button.
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('Location: login.php?ended=1');
exit;
