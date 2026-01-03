<?php
// filepath: c:\xampp\htdocs\digital_library\user\return.php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require user login (will redirect if not logged in)
requireLogin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Get user information
$userId = $_SESSION['user_id'];

// Check if borrow ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: borrowed.php");
    exit();
}

$borrowId = intval($_GET['id']);

// Verify the book belongs to the user
$checkSql = "SELECT br.*, e.title, e.author, e.cover_image 
             FROM borrow_records br 
             JOIN ebooks e ON br.book_id = e.book_id 
             WHERE br.borrow_id = ? AND br.user_id = ? 
             AND (br.status = 'borrowed' OR br.status = 'overdue')";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("ii", $borrowId, $userId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows !== 1) {
    // Book not found or not borrowed by this user
    $_SESSION['message'] = "Invalid book return request.";
    $_SESSION['message_type'] = "danger";
    header("Location: borrowed.php");
    exit();
}

$book = $checkResult->fetch_assoc();
$bookId = $book['book_id'];
$message = "";
$messageType = "";

// Process return if confirmed
if (isset($_POST['confirm_return']) && $_POST['confirm_return'] === 'yes') {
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
        
        $message = "Book returned successfully.";
        $messageType = "success";
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        
        $message = "Error returning book. Please try again.";
        $messageType = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Book - Digital Library</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/styles.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">Digital Library</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../browse.php">
                            <i class="fas fa-book me-1"></i> Browse Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="borrowed.php">
                            <i class="fas fa-book-reader me-1"></i> Borrowed Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="returns.php">
                            <i class="fas fa-undo me-1"></i> Return Books
                        </a>
                    </li>
                </ul>
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-card me-1"></i> Profile</a></li>
                        <li><a class="dropdown-item" href="password.php"><i class="fas fa-key me-1"></i> Change Password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container py-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="borrowed.php">Borrowed Books</a></li>
                <li class="breadcrumb-item active">Return Book</li>
            </ol>
        </nav>
        
        <h2 class="mb-4">Return Book</h2>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>" role="alert">
                <?php echo $message; ?>
                <?php if ($messageType === "success"): ?>
                    <br>
                    <a href="borrowed.php" class="alert-link">Go back to borrowed books</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($messageType !== "success"): ?>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="text-center pt-3">
                            <img src="<?php echo !empty($book['cover_image']) ? '../' . $book['cover_image'] : '../assets/images/default-book-cover.svg'; ?>" 
                                alt="Book Cover" class="img-fluid mb-3" style="max-height: 200px;">
                        </div>
                        <div class="card-body text-center">
                            <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($book['author']); ?></p>
                            
                            <hr>
                            
                            <div class="row mb-2">
                                <div class="col-6 text-end">Borrowed:</div>
                                <div class="col-6 text-start fw-bold"><?php echo date('M d, Y', strtotime($book['borrow_date'])); ?></div>
                            </div>
                            
                            <div class="row">
                                <div class="col-6 text-end">Due:</div>
                                <div class="col-6 text-start fw-bold">
                                    <?php 
                                        echo date('M d, Y', strtotime($book['due_date']));
                                        
                                        $dueDate = strtotime($book['due_date']);
                                        $today = time();
                                        $daysLeft = ceil(($dueDate - $today) / (60 * 60 * 24));
                                        
                                        if ($daysLeft <= 0) {
                                            echo ' <span class="badge bg-danger">Overdue</span>';
                                        } elseif ($daysLeft <= 3) {
                                            echo ' <span class="badge bg-warning text-dark">Due soon</span>';
                                        }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h4 class="card-title mb-4">Return Confirmation</h4>
                            
                            <p>Are you sure you want to return this book?</p>
                            
                            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?id=" . $borrowId); ?>">
                                <input type="hidden" name="confirm_return" value="yes">
                                <div class="d-flex gap-2 mt-4">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-check me-1"></i> Yes, Return Book
                                    </button>
                                    <a href="borrowed.php" class="btn btn-secondary">
                                        <i class="fas fa-times me-1"></i> Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="py-3 mt-4 border-top">
        <div class="container d-flex flex-wrap justify-content-between align-items-center">
            <p class="col-md-4 mb-0 text-muted">&copy; <?php echo date('Y'); ?> Digital Library</p>
            <ul class="nav col-md-4 justify-content-end">
                <li class="nav-item"><a href="../index.php" class="nav-link px-2 text-muted">Home</a></li>
                <li class="nav-item"><a href="../about.php" class="nav-link px-2 text-muted">About</a></li>
                <li class="nav-item"><a href="../contact.php" class="nav-link px-2 text-muted">Contact</a></li>
                <li class="nav-item"><a href="#" class="nav-link px-2 text-muted">Terms</a></li>
                <li class="nav-item"><a href="#" class="nav-link px-2 text-muted">Privacy</a></li>
            </ul>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/scripts.js"></script>
</body>
</html>
