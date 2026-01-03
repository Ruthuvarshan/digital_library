<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Function to set no-cache headers
 * This prevents browsers from caching sensitive pages after logout
 */
function setNoCacheHeaders() {
    // HTTP 1.1 headers
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    // HTTP 1.0 header
    header("Pragma: no-cache");
    // Explicitly set an expired date
    header("Expires: Sat, 01 Jan 2000 00:00:00 GMT");
}

/**
 * Function to check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Function to check if admin is logged in
 */
function isAdmin() {
    return isset($_SESSION['admin_id']);
}

/**
 * Function to redirect if user is not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
    // Normal caching for authenticated pages is fine
    // We're not setting no-cache headers here anymore
}

/**
 * Function to redirect if admin is not logged in
 */
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: ../login.php");
        exit();
    }
    // Normal caching for authenticated pages is fine
    // We're not setting no-cache headers here anymore
}

/**
 * Function to sanitize input data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Function to enable appropriate browser caching based on authentication
 * Use this in authenticated pages to handle back button behavior correctly
 */
function configureSessionCaching() {
    // Set browser cache control headers for logged-in state
    // This allows browser back button to work while logged in
    // but prevents accessing pages after logout
    header("Cache-Control: private, must-revalidate, max-age=0");
    header("Pragma: private");
}
?>
