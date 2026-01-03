<?php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require admin login (will redirect if not logged in)
requireAdmin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Get admin information
$adminId = $_SESSION['admin_id'];
$adminUsername = $_SESSION['admin_username'];

// Get count of total users
$totalUsersQuery = "SELECT COUNT(*) as total FROM users";
$totalUsersResult = $conn->query($totalUsersQuery);
$totalUsers = $totalUsersResult->fetch_assoc()['total'];

// Get count of total books
$totalBooksQuery = "SELECT COUNT(*) as total FROM ebooks";
$totalBooksResult = $conn->query($totalBooksQuery);
$totalBooks = $totalBooksResult->fetch_assoc()['total'];

// Get count of borrowed books
$borrowedBooksQuery = "SELECT COUNT(*) as total FROM borrow_records WHERE status = 'borrowed'";
$borrowedBooksResult = $conn->query($borrowedBooksQuery);
$borrowedBooks = $borrowedBooksResult->fetch_assoc()['total'];

// Get count of overdue books
$overdueBooksQuery = "SELECT COUNT(*) as total FROM borrow_records WHERE status = 'overdue' OR (status = 'borrowed' AND due_date < CURDATE())";
$overdueBooksResult = $conn->query($overdueBooksQuery);
$overdueBooks = $overdueBooksResult->fetch_assoc()['total'];

// Get recently added books
$recentBooksQuery = "SELECT b.*, c.name as category_name FROM ebooks b 
                     LEFT JOIN categories c ON b.category_id = c.category_id 
                     ORDER BY b.added_date DESC LIMIT 5";
$recentBooks = $conn->query($recentBooksQuery);

// Get recent borrowing activity
$recentBorrowsQuery = "SELECT br.*, e.title as book_title, e.cover_image, 
                       u.username, u.full_name 
                       FROM borrow_records br 
                       JOIN ebooks e ON br.book_id = e.book_id 
                       JOIN users u ON br.user_id = u.user_id 
                       ORDER BY br.borrow_date DESC LIMIT 5";
$recentBorrows = $conn->query($recentBorrowsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Digital Library</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/styles.css" rel="stylesheet">
    <style>
        .navbar-brand {
            font-size: 1.5rem;
            font-weight: bold;
        }
        .admin-nav {
            margin-bottom: 2rem;
        }
        .stats-card {
            border-radius: 10px;
            padding: 20px;
            color: white;
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .stats-users {
            background-color: #1976D2;
        }
        .stats-books {
            background-color: #2E7D32;
        }
        .stats-borrowed {
            background-color: #00BCD4;
        }
        .stats-overdue {
            background-color: #757575;
        }
        .stats-card h2 {
            font-size: 2.5rem;
            font-weight: bold;
            margin: 10px 0;
        }
        .quick-actions {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .action-btn {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #dee2e6;
            transition: all 0.3s;
            text-decoration: none;
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .action-btn:hover {
            background-color: #f1f1f1;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .action-btn i {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #0d6efd;
        }
        .action-btn.add-book i {
            color: #0d6efd;
        }
        .action-btn.add-user i {
            color: #198754;
        }
        .action-btn.add-category i {
            color: #00bcd4;
        }
        .action-btn.generate-report i {
            color: #6c757d;
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .stats-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary admin-nav">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">Digital Library Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_books.php">
                            <i class="fas fa-book me-1"></i> Manage Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_users.php">
                            <i class="fas fa-users me-1"></i> Manage Users
                        </a>
                    </li>                    <li class="nav-item">
                        <a class="nav-link" href="manage_categories.php">
                            <i class="fas fa-tag me-1"></i> Manage Categories
                        </a>
                    </li>                    <li class="nav-item">
                        <a class="nav-link" href="manage_borrows.php">
                            <i class="fas fa-exchange-alt me-1"></i> Manage Borrows
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">
                            <i class="fas fa-chart-bar me-1"></i> Reports
                        </a>
                    </li>
                </ul>
                <div class="ms-auto dropdown">
                    <button class="btn btn-light dropdown-toggle" type="button" id="adminDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-shield me-1"></i> <?php echo htmlspecialchars($adminUsername); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="adminDropdown">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-card me-1"></i> Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container py-4">
        <h1 class="mb-3">Admin Dashboard</h1>
        <p class="text-muted mb-4">Welcome back, System Administrator! Here's what's happening with your digital library today.</p>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3">
                <div class="card stats-card stats-users">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="mb-0">Total Users</h6>
                            <h2><?php echo $totalUsers; ?></h2>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <a href="manage_users.php" class="text-white">View Details <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card stats-books">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="mb-0">Total Books</h6>
                            <h2><?php echo $totalBooks; ?></h2>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-book"></i>
                        </div>
                    </div>
                    <a href="manage_books.php" class="text-white">View Details <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card stats-borrowed">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="mb-0">Borrowed</h6>
                            <h2><?php echo $borrowedBooks; ?></h2>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                    </div>
                    <a href="manage_borrows.php" class="text-white">View Details <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card stats-overdue">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="mb-0">Overdue</h6>
                            <h2><?php echo $overdueBooks; ?></h2>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                    </div>
                    <a href="manage_borrows.php?status=overdue" class="text-white">View Details <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <a href="add_book.php" class="action-btn add-book">
                            <i class="fas fa-plus-circle"></i>
                            <span>Add New Book</span>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="add_user.php" class="action-btn add-user">
                            <i class="fas fa-user-plus"></i>
                            <span>Add New User</span>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="add_category.php" class="action-btn add-category">
                            <i class="fas fa-tag"></i>
                            <span>Add Category</span>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="generate_report.php" class="action-btn generate-report">
                            <i class="fas fa-file-alt"></i>
                            <span>Generate Report</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Recently Added Books -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recently Added Books</h5>
                        <a href="manage_books.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if ($recentBooks->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while ($book = $recentBooks->fetch_assoc()): ?>
                                    <div class="list-group-item list-group-item-action d-flex gap-3 py-3">
                                        <img src="<?php echo !empty($book['cover_image']) ? '../' . $book['cover_image'] : '../assets/images/default-book-cover.svg'; ?>" 
                                             alt="Book cover" width="50" height="75" class="rounded">
                                        <div class="d-flex gap-2 w-100 justify-content-between">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($book['title']); ?></h6>
                                                <p class="mb-0 opacity-75"><?php echo htmlspecialchars($book['author']); ?></p>
                                                <small class="text-muted">
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($book['category_name'] ?? 'Uncategorized'); ?></span>
                                                </small>
                                            </div>
                                            <div>
                                                <small class="text-muted"><?php echo date('M d, Y', strtotime($book['added_date'])); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-book"></i>
                                <p class="mb-0">No books have been added recently.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Borrowing Activity -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recent Borrowing Activity</h5>
                        <a href="manage_borrows.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if ($recentBorrows->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while ($borrow = $recentBorrows->fetch_assoc()): ?>
                                    <div class="list-group-item list-group-item-action d-flex gap-3 py-3">
                                        <img src="<?php echo !empty($borrow['cover_image']) ? '../' . $borrow['cover_image'] : '../assets/images/default-book-cover.svg'; ?>" 
                                             alt="Book cover" width="50" height="75" class="rounded">
                                        <div class="d-flex gap-2 w-100 justify-content-between">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($borrow['book_title']); ?></h6>
                                                <p class="mb-0 opacity-75">Borrowed by <?php echo htmlspecialchars($borrow['username']); ?></p>
                                                <small class="text-muted">
                                                    <?php 
                                                    $statusClass = '';
                                                    switch ($borrow['status']) {
                                                        case 'borrowed':
                                                            $statusClass = 'bg-success';
                                                            break;
                                                        case 'returned':
                                                            $statusClass = 'bg-secondary';
                                                            break;
                                                        case 'overdue':
                                                            $statusClass = 'bg-danger';
                                                            break;
                                                    }
                                                    echo '<span class="badge ' . $statusClass . '">' . ucfirst($borrow['status']) . '</span>';
                                                    ?>
                                                </small>
                                            </div>
                                            <div class="text-end">
                                                <small class="d-block text-muted">Borrowed: <?php echo date('M d, Y', strtotime($borrow['borrow_date'])); ?></small>
                                                <small class="d-block text-muted">Due: <?php echo date('M d, Y', strtotime($borrow['due_date'])); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-book-reader"></i>
                                <p class="mb-0">No recent borrowing activity.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="py-3 mt-4 border-top">
        <div class="container text-center">
            <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> Digital Library Admin Panel</p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
