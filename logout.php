<?php
// Include authentication functions
require_once "includes/auth.php";

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set cache control headers to prevent browser caching
setNoCacheHeaders();

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie if it's set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to home page
header("Location: index.php");
exit;
?>
