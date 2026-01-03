<?php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require admin login (will redirect if not logged in)
requireAdmin();

// Configure browser caching for authenticated session
configureSessionCaching();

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
    // First, check if there are any borrow records for this book
    $checkBorrowsQuery = "SELECT COUNT(*) as borrow_count FROM borrow_records WHERE book_id = ?";
    $checkStmt = $conn->prepare($checkBorrowsQuery);
    $checkStmt->bind_param("i", $bookId);
    $checkStmt->execute();
    $borrowCount = $checkStmt->get_result()->fetch_assoc()['borrow_count'];
    
    if ($borrowCount > 0) {
        // Get more details about the borrow records
        $borrowDetailsQuery = "SELECT * FROM borrow_records WHERE book_id = ?";
        $detailsStmt = $conn->prepare($borrowDetailsQuery);
        $detailsStmt->bind_param("i", $bookId);
        $detailsStmt->execute();
        $borrowDetails = $detailsStmt->get_result();
        
        // Update borrow_records to mark as returned (necessary to maintain referential integrity)
        $updateBorrowsQuery = "UPDATE borrow_records SET status = 'returned', return_date = NOW() WHERE book_id = ? AND status IN ('borrowed', 'overdue')";
        $borrowStmt = $conn->prepare($updateBorrowsQuery);
        $borrowStmt->bind_param("i", $bookId);
        $updateResult = $borrowStmt->execute();
        
        if (!$updateResult) {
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
    $_SESSION['error_message'] = "An error occurred: " . $e->getMessage() . " (Error Code: " . $conn->errno . ")";
}

// Redirect back to manage books page
header("Location: manage_books.php");
exit();
?>
