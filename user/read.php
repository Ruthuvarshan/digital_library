<?php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require user login (will redirect if not logged in)
requireLogin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Get user information
$userId = $_SESSION['user_id'];

// Initialize variables
$bookId = 0;
$book = null;
$error = null;

// Check if book ID is provided in URL
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $bookId = (int)$_GET['id'];
    
    // Verify that the user has borrowed this book and it's not returned yet
    $checkQuery = "SELECT br.*, e.title, e.author, e.cover_image, e.file_path, e.description, 
                          e.publisher, e.publication_year, e.isbn, e.page_count
                   FROM borrow_records br 
                   JOIN ebooks e ON br.book_id = e.book_id 
                   WHERE br.user_id = ? AND br.book_id = ? 
                   AND (br.status = 'borrowed' OR br.status = 'overdue')";
    
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ii", $userId, $bookId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $book = $checkResult->fetch_assoc();
        
        // Check if the book has a file path
        if (empty($book['file_path'])) {
            $error = "Sorry, this book doesn't have a readable file attached.";
        }
    } else {
        // User hasn't borrowed this book or it has already been returned
        $error = "You don't have access to read this book. You might need to borrow it first.";
    }
} else {
    $error = "Invalid book ID";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $book ? htmlspecialchars($book['title']) : 'Read Book'; ?> - Digital Library</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/styles.css" rel="stylesheet">
    <style>
        .book-reader-container {
            height: calc(100vh - 180px);
            min-height: 500px;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            overflow: hidden;
        }
        
        .embedded-pdf {
            width: 100%;
            height: 100%;
            border: none;
        }
        
        .book-info {
            background-color: #f8f9fa;
            border-radius: 0.375rem;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .book-cover {
            max-width: 150px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            border-radius: 0.375rem;
        }
    </style>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><?php echo $book ? 'Reading: ' . htmlspecialchars($book['title']) : 'Read Book'; ?></h1>
            <a href="borrowed.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to My Books
            </a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
            </div>
            <div class="text-center mt-4">
                <a href="borrowed.php" class="btn btn-primary">Back to My Books</a>
            </div>
        <?php elseif ($book): ?>
            <!-- Book Info Section -->
            <div class="book-info mb-3">
                <div class="row">
                    <div class="col-md-9">
                        <h5><?php echo htmlspecialchars($book['title']); ?></h5>
                        <p class="text-muted mb-1">By <?php echo htmlspecialchars($book['author']); ?></p>
                        <p>Due by: <strong><?php echo date('F j, Y', strtotime($book['due_date'])); ?></strong></p>
                    </div>
                    <div class="col-md-3 text-md-end">
                        <a href="return.php?id=<?php echo $book['borrow_id']; ?>" class="btn btn-sm btn-outline-success">
                            <i class="fas fa-undo me-1"></i> Return This Book
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- PDF Reader -->
            <div class="book-reader-container">
                <?php
                // Extract file extension to determine how to display
                $filePath = $book['file_path'];
                $fileExt = pathinfo($filePath, PATHINFO_EXTENSION);
                
                // Display content based on file type
                if (in_array(strtolower($fileExt), ['pdf'])) {
                    // For PDF files, use an iframe
                    echo '<iframe src="../' . htmlspecialchars($filePath) . '" class="embedded-pdf"></iframe>';
                } elseif (in_array(strtolower($fileExt), ['epub', 'mobi'])) {
                    // For ebook formats that might need special handling
                    echo '<div class="alert alert-info p-5 text-center">
                            <i class="fas fa-book-open fa-3x mb-3"></i>
                            <h4>This ebook format requires a dedicated reader</h4>
                            <p>Please download the file to read it using an appropriate e-reader application.</p>
                            <a href="../' . htmlspecialchars($filePath) . '" class="btn btn-primary mt-2" download>
                                <i class="fas fa-download me-1"></i> Download Ebook
                            </a>
                          </div>';
                } elseif (in_array(strtolower($fileExt), ['txt'])) {
                    // For text files, fetch and display content
                    $textContent = @file_get_contents('../' . $filePath);
                    if ($textContent !== false) {
                        echo '<div class="p-4 bg-white" style="height: 100%; overflow: auto;">
                                <pre style="white-space: pre-wrap; font-family: sans-serif;">' . htmlspecialchars($textContent) . '</pre>
                              </div>';
                    } else {
                        echo '<div class="alert alert-warning p-5 text-center">
                                <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                                <h4>Unable to load file content</h4>
                                <p>There was a problem loading the text content. Please try downloading it instead.</p>
                                <a href="../' . htmlspecialchars($filePath) . '" class="btn btn-primary mt-2" download>
                                    <i class="fas fa-download me-1"></i> Download Text File
                                </a>
                              </div>';
                    }
                } else {
                    // For other/unknown formats
                    echo '<div class="alert alert-info p-5 text-center">
                            <i class="fas fa-file fa-3x mb-3"></i>
                            <h4>Unknown file format</h4>
                            <p>This file format may not be viewable in the browser. Please download it to view.</p>
                            <a href="../' . htmlspecialchars($filePath) . '" class="btn btn-primary mt-2" download>
                                <i class="fas fa-download me-1"></i> Download File
                            </a>
                          </div>';
                }
                ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="py-3 mt-4 border-top">
        <div class="container text-center">
            <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> Digital Library</p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
