<?php
// filepath: c:\xampp\htdocs\digital_library\user\process_return.php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require user login (will redirect if not logged in)
requireLogin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Get user information
$userId = $_SESSION['user_id'];

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['return_ids'])) {
    $returnIds = $_POST['return_ids'];
    $returnCount = 0;
    $errorCount = 0;
    
    // Process each book return
    foreach ($returnIds as $borrowId) {
        // Verify the book belongs to the user
        $checkSql = "SELECT book_id FROM borrow_records 
                    WHERE borrow_id = ? AND user_id = ? 
                    AND (status = 'borrowed' OR status = 'overdue')";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("ii", $borrowId, $userId);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows == 1) {
            $bookRow = $checkResult->fetch_assoc();
            $bookId = $bookRow['book_id'];
            
            // Begin transaction
            $conn->begin_transaction();
            
            try {
                // Update borrow record
                $updateBorrowSql = "UPDATE borrow_records 
                                   SET status = 'returned', return_date = NOW() 
                                   WHERE borrow_id = ?";
                $updateBorrowStmt = $conn->prepare($updateBorrowSql);
                $updateBorrowStmt->bind_param("i", $borrowId);
                $updateBorrowStmt->execute();
                
                // Update book available copies
                $updateBookSql = "UPDATE ebooks 
                                 SET available_copies = available_copies + 1 
                                 WHERE book_id = ?";
                $updateBookStmt = $conn->prepare($updateBookSql);
                $updateBookStmt->bind_param("i", $bookId);
                $updateBookStmt->execute();
                
                // Commit transaction
                $conn->commit();
                $returnCount++;
            } catch (Exception $e) {
                // Rollback on error
                $conn->rollback();
                $errorCount++;
            }
        } else {
            $errorCount++;
        }
    }
    
    // Set messages
    $message = "";
    $messageType = "";
    
    if ($returnCount > 0) {
        $message .= "$returnCount book(s) returned successfully. ";
        $messageType = "success";
    }
    
    if ($errorCount > 0) {
        $message .= "$errorCount book(s) could not be returned. ";
        $messageType = ($returnCount > 0) ? "warning" : "danger";
    }
    
    // Redirect with message
    $_SESSION['return_message'] = $message;
    $_SESSION['return_message_type'] = $messageType;
    header("Location: returns.php");
    exit();
} else {
    // No books selected
    $_SESSION['return_message'] = "No books were selected for return.";
    $_SESSION['return_message_type'] = "warning";
    header("Location: returns.php");
    exit();
}
?>
