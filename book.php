<?php
// Start session
session_start();

// Include database connection
require_once "includes/db.php";

// Initialize variables
$bookId = 0;
$book = null;
$error = null;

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
    } else {
        $error = "Book not found";
    }
} else {
    $error = "Invalid book ID";
}

// Check if user has already borrowed this book
$hasBorrowed = false;
$hasFilePath = false;

if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    
    // Check if the user has borrowed this book and it's not returned yet
    $borrowQuery = "SELECT br.*, e.file_path FROM borrow_records br 
                   JOIN ebooks e ON br.book_id = e.book_id
                   WHERE br.user_id = ? AND br.book_id = ? 
                   AND (br.status = 'borrowed' OR br.status = 'overdue')";
    $borrowStmt = $conn->prepare($borrowQuery);
    $borrowStmt->bind_param("ii", $userId, $bookId);
    $borrowStmt->execute();
    $borrowResult = $borrowStmt->get_result();
    
    if ($borrowResult->num_rows > 0) {
        $hasBorrowed = true;
        $borrowData = $borrowResult->fetch_assoc();
        $hasFilePath = !empty($borrowData['file_path']);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $book ? htmlspecialchars($book['title']) : 'Book Details'; ?> - Digital Library</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/styles.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">Digital Library</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="user/dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>                    <li class="nav-item">
                        <a class="nav-link" href="user/browse.php">
                            <i class="fas fa-book me-1"></i> Browse Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="user/borrowed.php">
                            <i class="fas fa-book-reader me-1"></i> Borrowed Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="user/returns.php">
                            <i class="fas fa-undo me-1"></i> Return Books
                        </a>
                    </li>
                </ul>
                <div class="dropdown">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <button class="btn btn-light dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="user/profile.php"><i class="fas fa-id-card me-1"></i> Profile</a></li>
                            <li><a class="dropdown-item" href="user/password.php"><i class="fas fa-key me-1"></i> Change Password</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
                        </ul>
                    <?php elseif (isset($_SESSION['admin_id'])): ?>
                        <button class="btn btn-light dropdown-toggle" type="button" id="adminDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-shield me-1"></i> <?php echo htmlspecialchars($_SESSION['admin_username']); ?>
                        </button>                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="adminDropdown">
                            <li><a class="dropdown-item" href="admin/dashboard.php"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
                        </ul>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-light me-2">Login</a>
                        <a href="register.php" class="btn btn-outline-light">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
            </div>
            <div class="text-center mt-4">
                <a href="browse.php" class="btn btn-primary">Back to Browse</a>
            </div>
        <?php elseif ($book): ?>
            <div class="card shadow">
                <div class="card-body p-0">
                    <div class="row g-0">
                        <!-- Book Cover Column (Left) -->
                        <div class="col-md-4 border-end">
                            <div class="p-4 d-flex justify-content-center align-items-center bg-light h-100">
                                <img src="<?php echo !empty($book['cover_image']) ? $book['cover_image'] : 'assets/images/default-book-cover.svg'; ?>" 
                                     class="img-fluid rounded book-detail-cover" 
                                     alt="<?php echo htmlspecialchars($book['title']); ?>">
                            </div>
                        </div>
                        
                        <!-- Book Details Column (Right) -->
                        <div class="col-md-8">
                            <div class="p-4">
                                <nav aria-label="breadcrumb">
                                    <ol class="breadcrumb">
                                        <li class="breadcrumb-item"><a href="browse.php">Browse</a></li>
                                        <li class="breadcrumb-item"><a href="browse.php?category_id=<?php echo $book['category_id']; ?>"><?php echo htmlspecialchars($book['category_name']); ?></a></li>
                                        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($book['title']); ?></li>
                                    </ol>
                                </nav>
                                
                                <h1 class="mb-2"><?php echo htmlspecialchars($book['title']); ?></h1>
                                <p class="text-muted mb-3">By <?php echo htmlspecialchars($book['author']); ?></p>
                                
                                <div class="mb-3">
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($book['category_name']); ?></span>
                                    <?php if ($book['available_copies'] > 0): ?>
                                        <span class="badge bg-success ms-1">Available (<?php echo $book['available_copies']; ?> copies)</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger ms-1">Unavailable</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-4">
                                    <h5>Book Details</h5>
                                    <div class="row">                        <div class="col-md-6">
                                            <p><strong>ISBN:</strong> <?php echo htmlspecialchars($book['isbn']); ?></p>
                                            <p><strong>Publisher:</strong> <?php echo htmlspecialchars($book['publisher']); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Publication Year:</strong> <?php echo htmlspecialchars($book['publication_year']); ?></p>
                                            <p><strong>Pages:</strong> <?php echo htmlspecialchars($book['page_count'] ?? 'N/A'); ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <h5>Description</h5>
                                    <p><?php echo nl2br(htmlspecialchars($book['description'])); ?></p>
                                </div>
                                
                                <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                                    <?php if (isset($_SESSION['user_id']) && $book['available_copies'] > 0): ?>
                                        <a href="user/borrow.php?id=<?php echo $book['book_id']; ?>" class="btn btn-primary">
                                            <i class="fas fa-book-reader me-1"></i> Borrow Now
                                        </a>                                    <?php elseif (isset($_SESSION['user_id']) && $hasBorrowed): ?>
                                        <?php if ($hasFilePath): ?>
                                            <a href="user/read.php?id=<?php echo $book['book_id']; ?>" class="btn btn-success">
                                                <i class="fas fa-book-open me-1"></i> Read Book
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary" disabled>
                                                <i class="fas fa-book-open me-1"></i> No Readable File
                                            </button>
                                        <?php endif; ?>
                                    <?php elseif (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])): ?>
                                        <a href="login.php" class="btn btn-primary">
                                            <i class="fas fa-sign-in-alt me-1"></i> Login to Borrow
                                        </a>
                                    <?php endif; ?>
                                    <a href="browse.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-arrow-left me-1"></i> Back to Browse
                                    </a>
                                </div>
                            </div>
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
                        <li><a href="index.php" class="text-white">Home</a></li>
                        <li><a href="browse.php" class="text-white">Browse Books</a></li>
                        <li><a href="about.php" class="text-white">About Us</a></li>
                        <li><a href="contact.php" class="text-white">Contact</a></li>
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
    <script src="assets/js/scripts.js"></script>
</body>
</html>
