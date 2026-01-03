<?php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require admin login (will redirect if not logged in)
requireAdmin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Function to check if a book can be deleted directly
function canDeleteBook($conn, $bookId) {
    // Check for borrow records
    $checkQuery = "SELECT COUNT(*) as record_count FROM borrow_records WHERE book_id = ?";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    return $result['record_count'] == 0;
}

// Function to fix borrow records before deletion
function fixBorrowRecords($conn, $bookId) {
    $updateQuery = "UPDATE borrow_records SET status = 'returned', return_date = NOW() WHERE book_id = ? AND status IN ('borrowed', 'overdue')";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("i", $bookId);
    return $stmt->execute();
}

// Check if book ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: manage_books.php");
    exit();
}

$bookId = intval($_GET['id']);

// Get book details first (for file paths)
$bookQuery = "SELECT * FROM ebooks WHERE book_id = ?";
$stmt = $conn->prepare($bookQuery);
$stmt->bind_param("i", $bookId);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();

// If book doesn't exist, redirect back
if (!$book) {
    header("Location: manage_books.php");
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    $canDelete = canDeleteBook($conn, $bookId);
    
    // If there are borrowing records, we need to handle them first
    if (!$canDelete) {
        $fixResult = fixBorrowRecords($conn, $bookId);
        if (!$fixResult) {
            throw new Exception("Failed to update borrow records. Error: " . $conn->error);
        }
    }
    
    // Now delete the book
    $deleteQuery = "DELETE FROM ebooks WHERE book_id = ?";
    $stmt = $conn->prepare($deleteQuery);
    $stmt->bind_param("i", $bookId);
    $result = $stmt->execute();
    
    if ($result) {
        // Delete associated files if they exist
        if (!empty($book['cover_image']) && file_exists("../" . $book['cover_image']) && strpos($book['cover_image'], 'default-book-cover.svg') === false) {
            unlink("../" . $book['cover_image']);
        }
        
        if (!empty($book['file_path']) && file_exists("../" . $book['file_path'])) {
            unlink("../" . $book['file_path']);
        }
        
        // Commit transaction
        $conn->commit();
        
        // Set success message in session
        $_SESSION['success_message'] = "Book \"" . htmlspecialchars($book['title']) . "\" has been deleted successfully.";
    } else {
        // Rollback if deletion failed
        $conn->rollback();
        $_SESSION['error_message'] = "Failed to delete the book. Database Error: " . $conn->error;
    }
} catch (Exception $e) {
    // Rollback on exception
    $conn->rollback();
    $_SESSION['error_message'] = "An error occurred: " . $e->getMessage() . " (Error Code: " . (isset($conn->errno) ? $conn->errno : 'N/A') . ")";
}

// Redirect back to manage books page
header("Location: manage_books.php");
exit();
?>
