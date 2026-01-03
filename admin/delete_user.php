<?php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require admin login (will redirect if not logged in)
requireAdmin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // Redirect to manage users page if no ID provided
    header("Location: manage_users.php");
    exit();
}

$userId = intval($_GET['id']);

// Confirm user exists before deletion
$stmt = $conn->prepare("SELECT user_id, username FROM users WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

// Check if user exists
if ($result->num_rows == 0) {
    // User not found, redirect to manage users page with error message
    $_SESSION['error_message'] = "User not found.";
    header("Location: manage_users.php");
    exit();
}

$user = $result->fetch_assoc();

// Start transaction
$conn->begin_transaction();

try {
    // Delete user's borrows
    $stmt = $conn->prepare("DELETE FROM borrows WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    // You may need to delete additional user-related data here
    // For example:
    // - Delete user reviews if you have them
    // - Delete user reservations if you have them
    // etc.
    
    // Finally, delete the user
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    // Commit the transaction
    $conn->commit();
    
    // Set success message
    $_SESSION['success_message'] = "User '" . htmlspecialchars($user['username']) . "' has been successfully deleted.";
} catch (Exception $e) {
    // Rollback the transaction on error
    $conn->rollback();
    
    // Set error message
    $_SESSION['error_message'] = "Error deleting user: " . $e->getMessage();
}

// Redirect to manage users page
header("Location: manage_users.php");
exit();
?>
