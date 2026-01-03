<?php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require user login (will redirect if not logged in)
requireLogin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Initialize variables
$bookId = 0;
$book = null;
$error = null;
$success = null;
$userId = $_SESSION['user_id'];

// Function to check user's borrowing eligibility
function canUserBorrow($userId, $conn) {
    // Get user's current borrowed books count
    $query = "SELECT COUNT(*) as borrowed_count FROM borrow_records WHERE user_id = ? AND return_date IS NULL";
    $stmt = $conn->prepare($query);
    
    // Check if prepare was successful
    if ($stmt === false) {
        // Handle the error - log or return a default value
        error_log("Database prepare error: " . $conn->error);
        return false;
    }
    
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();    $borrowedCount = $row['borrowed_count'];
    
    // Since the users table doesn't have a borrow_limit column in the database schema,
    // we'll use a default borrow limit of 3 books per user
    $borrowLimit = 3; // Default borrow limit
    
    // Check if user can borrow more books
    return $borrowedCount < $borrowLimit;
}

// Check if book ID is provided in URL
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $bookId = (int)$_GET['id'];
    
    // Fetch book details
    $query = "SELECT b.*, c.name as category_name FROM ebooks b 
              LEFT JOIN categories c ON b.category_id = c.category_id 
              WHERE b.book_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $book = $result->fetch_assoc();
        
        // Check if book is available
        if ($book['available_copies'] <= 0) {
            $error = "Sorry, this book is currently unavailable for borrowing.";
        }
    } else {
        $error = "Book not found";
    }
} else {
    $error = "Invalid book ID";
}

// Process book borrowing if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['borrow_book']) && $book) {
    
    // Check if user can borrow more books
    $canBorrow = canUserBorrow($userId, $conn);
    
    if ($canBorrow === false) {
        $error = "There was an error checking your borrowing eligibility. Please try again or contact support.";
    } elseif ($canBorrow) {
        // Start a transaction
        $conn->begin_transaction();
        
        try {
            // Update available copies
            $query = "UPDATE ebooks SET available_copies = available_copies - 1 WHERE book_id = ? AND available_copies > 0";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $bookId);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {                // Get current date and due date (14 days from now)
                $borrowDate = date('Y-m-d');
                $dueDate = date('Y-m-d', strtotime('+14 days'));
                
                // Insert into borrow_records table
                $query = "INSERT INTO borrow_records (user_id, book_id, borrow_date, due_date) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("iiss", $userId, $bookId, $borrowDate, $dueDate);
                $stmt->execute();
                
                if ($stmt->affected_rows > 0) {
                    // Commit transaction
                    $conn->commit();
                    $success = "You have successfully borrowed this book. It is due back by " . date('F j, Y', strtotime($dueDate)) . ".";
                } else {
                    throw new Exception("Failed to record the borrowing transaction");
                }
            } else {
                throw new Exception("This book is no longer available");
            }
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $error = $e->getMessage();
        }
    } else {
        $error = "You have reached your borrowing limit. Please return some books before borrowing more.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow Book - Digital Library</title>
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
                        <a class="nav-link active" href="../browse.php">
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

    <div class="container py-4">
        <h1 class="mb-4">Borrow Book</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
            </div>
            <div class="text-center mt-4">
                <a href="../browse.php" class="btn btn-primary">Back to Browse</a>
            </div>
        <?php elseif ($success): ?>
            <div class="alert alert-success" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
            </div>
            <div class="row mt-4 justify-content-center">
                <div class="col-md-6 text-center">
                    <div class="card shadow-sm border-success">
                        <div class="card-body">
                            <h4 class="card-title">Borrowing Successful!</h4>
                            <p class="card-text">Your book will be available in your dashboard.</p>
                            <div class="mt-3">
                                <a href="dashboard.php" class="btn btn-primary me-2">
                                    <i class="fas fa-tachometer-alt me-1"></i> Go to Dashboard
                                </a>
                                <a href="../browse.php" class="btn btn-outline-primary">
                                    <i class="fas fa-book me-1"></i> Browse More Books
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($book): ?>
            <div class="row">
                <div class="col-md-4">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <img src="<?php echo !empty($book['cover_image']) ? '../' . $book['cover_image'] : '../assets/images/default-book-cover.svg'; ?>" 
                                class="img-fluid rounded book-cover mb-3" 
                                alt="<?php echo htmlspecialchars($book['title']); ?>">
                            <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                            <p class="card-text text-muted">By <?php echo htmlspecialchars($book['author']); ?></p>
                            <p class="mb-1">
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($book['category_name']); ?></span>
                                <span class="badge bg-success">Available: <?php echo $book['available_copies']; ?> copies</span>
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Confirm Borrowing</h5>
                        </div>
                        <div class="card-body">
                            <h4>Borrowing Terms</h4>
                            <ul class="mb-4">
                                <li>Books are borrowed for a period of 14 days.</li>
                                <li>The due date for this book will be <?php echo date('F j, Y', strtotime('+14 days')); ?>.</li>
                                <li>Late returns may incur penalties as per library policy.</li>
                                <li>You are responsible for the safe return of this book.</li>
                            </ul>
                            
                            <form method="post" action="">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="termsCheck" required>
                                    <label class="form-check-label" for="termsCheck">
                                        I have read and agree to the borrowing terms
                                    </label>
                                </div>
                                
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <button type="submit" name="borrow_book" class="btn btn-primary">
                                        <i class="fas fa-book-reader me-1"></i> Confirm Borrow
                                    </button>
                                    <a href="../book.php?id=<?php echo $bookId; ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-arrow-left me-1"></i> Go Back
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
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>Digital Library</h5>
                    <p>Your gateway to digital knowledge.</p>
                    <div class="social-icons mt-3">
                        <a href="#" class="text-white me-2"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-white me-2"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-2"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white me-2"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="../index.php" class="text-white">Home</a></li>
                        <li><a href="../browse.php" class="text-white">Browse Books</a></li>
                        <li><a href="../about.php" class="text-white">About Us</a></li>
                        <li><a href="../contact.php" class="text-white">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact</h5>
                    <address>
                        Digital Library<br>
                        123 Library Street<br>
                        Bookville, BK 12345<br>
                        <a href="mailto:info@digitallibrary.com" class="text-white">info@digitallibrary.com</a>
                    </address>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> Digital Library. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/scripts.js"></script>
</body>
</html>
