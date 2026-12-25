<?php
// pages/logout.php — end the session (only by POST with a CSRF token)
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}
check_csrf();

$_SESSION = [];                       // 1. empty the session data
session_destroy();                    // 2. delete the session on the server
setcookie(session_name(), '', time() - 3600, '/');   // 3. delete the cookie in the browser

session_start();
flash('success', 'You have logged out.');
redirect('/pages/login.php');
