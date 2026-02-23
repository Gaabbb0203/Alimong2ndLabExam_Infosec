<?php
/**
 * SECURE Logout Page
 * 
 * Security Improvements:
 * 1. Proper session cleanup
 * 2. Session ID regeneration for next login
 * 3. Clear all session data
 * 4. Secure redirect
 */

session_start();

// Log the logout action (optional security audit)
if (isset($_SESSION['username'])) {
    error_log("User {$_SESSION['username']} logged out at " . date('Y-m-d H:i:s'));
}

// Destroy all session data
$_SESSION = array();

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: login_SECURE.php?logout=1");
exit();

?>
