<?php
// filepath: c:\xampp\htdocs\digital_library\user\dashboard.php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require user login (will redirect if not logged in)
requireLogin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Get user information
$userId = $_SESSION['user_id'];
$userQuery = "SELECT username, full_name, email, registration_date FROM users WHERE user_id = ?";
$userStmt = $conn->prepare($userQuery);
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userResult = $userStmt->get_result();
$user = $userResult->fetch_assoc();

// Get currently borrowed books count
$borrowedQuery = "SELECT COUNT(*) as borrowed_count FROM borrow_records WHERE user_id = ? AND status = 'borrowed'";
$borrowedStmt = $conn->prepare($borrowedQuery);
$borrowedStmt->bind_param("i", $userId);
$borrowedStmt->execute();
$borrowedResult = $borrowedStmt->get_result();
$borrowedCount = $borrowedResult->fetch_assoc()['borrowed_count'];

// Get overdue books count
$overdueQuery = "SELECT COUNT(*) as overdue_count FROM borrow_records WHERE user_id = ? AND status = 'overdue'";
$overdueStmt = $conn->prepare($overdueQuery);
$overdueStmt->bind_param("i", $userId);
$overdueStmt->execute();
$overdueResult = $overdueStmt->get_result();
$overdueCount = $overdueResult->fetch_assoc()['overdue_count'];

// Get borrowed books with details
$borrowedBooksQuery = "SELECT br.*, e.title, e.author, e.cover_image, e.book_id, e.file_path
                      FROM borrow_records br 
                      JOIN ebooks e ON br.book_id = e.book_id 
                      WHERE br.user_id = ? AND br.status = 'borrowed'
                      ORDER BY br.due_date ASC";
$borrowedBooksStmt = $conn->prepare($borrowedBooksQuery);
$borrowedBooksStmt->bind_param("i", $userId);
$borrowedBooksStmt->execute();
$borrowedBooksResult = $borrowedBooksStmt->get_result();

// Get recently added books
$recentBooksQuery = "SELECT * FROM ebooks 
                    WHERE status = 'available' 
                    ORDER BY added_date DESC 
                    LIMIT 5";
$recentBooksStmt = $conn->prepare($recentBooksQuery);
$recentBooksStmt->execute();
$recentBooksResult = $recentBooksStmt->get_result();

// Define borrowing limit
$borrowingLimit = 5;
$remainingLimit = $borrowingLimit - $borrowedCount;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Digital Library</title>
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
                <ul class="navbar-nav me-auto">                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="browse.php">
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
        <!-- Welcome Card -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="card-title">Welcome, <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>!</h2>
                <p class="card-text">Here's an overview of your Digital Library account and activity.</p>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="row mb-4">
            <!-- Currently Borrowed Books -->
            <div class="col-md-4 mb-3">
                <div class="card shadow-sm h-100 bg-primary text-white">
                    <div class="card-body d-flex align-items-center">
                        <div class="feature-icon bg-white text-primary rounded-circle me-3">
                            <i class="fas fa-book-open fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="card-title mb-0">Currently Borrowed</h5>
                            <h2 class="mt-2 mb-0"><?php echo $borrowedCount; ?> Books</h2>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Overdue Books -->
            <div class="col-md-4 mb-3">
                <div class="card shadow-sm h-100 bg-success text-white">
                    <div class="card-body d-flex align-items-center">
                        <div class="feature-icon bg-white text-success rounded-circle me-3">
                            <i class="fas fa-exclamation-circle fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="card-title mb-0">Overdue Books</h5>
                            <h2 class="mt-2 mb-0"><?php echo $overdueCount; ?> Books</h2>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Borrowing Limit -->
            <div class="col-md-4 mb-3">
                <div class="card shadow-sm h-100 bg-info text-white">
                    <div class="card-body d-flex align-items-center">
                        <div class="feature-icon bg-white text-info rounded-circle me-3">
                            <i class="fas fa-clipboard-check fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="card-title mb-0">Borrowing Limit</h5>
                            <h2 class="mt-2 mb-0">Remaining: <?php echo $remainingLimit; ?></h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Currently Borrowed Books -->
        <h3 class="mb-3">Currently Borrowed Books</h3>
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <?php if ($borrowedBooksResult->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Title</th>
                                    <th>Borrowed Date</th>
                                    <th>Due Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($book = $borrowedBooksResult->fetch_assoc()): ?>
                                    <tr>
                                        <td style="width: 60px;">
                                            <img src="<?php echo !empty($book['cover_image']) ? '../' . $book['cover_image'] : '../assets/images/default-book-cover.svg'; ?>" 
                                                alt="Cover" class="img-fluid" style="max-height: 80px;">
                                        </td>
                                        <td>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($book['title']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($book['author']); ?></small>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($book['borrow_date'])); ?></td>
                                        <td>
                                            <?php 
                                                $dueDate = strtotime($book['due_date']);
                                                $today = time();
                                                $daysLeft = ceil(($dueDate - $today) / (60 * 60 * 24));
                                                
                                                echo date('M d, Y', $dueDate);
                                                
                                                if ($daysLeft <= 0) {
                                                    echo '<br><span class="badge bg-danger">Overdue</span>';
                                                } elseif ($daysLeft <= 3) {
                                                    echo '<br><span class="badge bg-warning text-dark">Due soon</span>';
                                                }
                                            ?>
                                        </td>                                        <td>                                            <a href="../book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                            <?php if (!empty($book['file_path'])): ?>
                                            <a href="read.php?id=<?php echo $book['book_id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-book-open me-1"></i> Read
                                            </a>
                                            <?php endif; ?>
                                            <a href="return.php?id=<?php echo $book['borrow_id']; ?>" class="btn btn-sm btn-outline-success">Return</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info" role="alert">
                        <i class="fas fa-info-circle me-2"></i> You don't have any borrowed books at the moment.
                        <a href="../browse.php" class="alert-link">Browse our collection</a> to borrow books.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recently Added Books -->
        <h3 class="mb-3">Recently Added Books</h3>
        <?php if ($recentBooksResult->num_rows > 0): ?>
            <div class="row row-cols-1 row-cols-md-5 g-4 mb-4">
                <?php while ($book = $recentBooksResult->fetch_assoc()): ?>
                    <div class="col">
                        <div class="card h-100 book-card">
                            <div class="position-relative">
                                <img src="<?php echo !empty($book['cover_image']) ? '../' . $book['cover_image'] : '../assets/images/default-book-cover.svg'; ?>" 
                                    class="card-img-top book-cover" alt="Book cover">
                            </div>
                            <div class="card-body">
                                <h6 class="card-title text-truncate"><?php echo htmlspecialchars($book['title']); ?></h6>
                                <p class="card-text small text-muted mb-0"><?php echo htmlspecialchars($book['author']); ?></p>
                            </div>
                            <div class="card-footer bg-transparent border-0">
                                <a href="../book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-sm btn-primary w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info" role="alert">
                <i class="fas fa-info-circle me-2"></i> No recently added books available at the moment.
            </div>
        <?php endif; ?>
        
        <div class="text-center mt-3">
            <a href="../browse.php" class="btn btn-primary">Browse All Books</a>
        </div>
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
