<?php
// filepath: c:\xampp\htdocs\digital_library\user\borrowed.php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require user login (will redirect if not logged in)
requireLogin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Get user information
$userId = $_SESSION['user_id'];

// Get the selected filter (default is "all")
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Base query for all tabs
$baseQuery = "SELECT br.*, e.title, e.author, e.cover_image, e.book_id, e.file_path
              FROM borrow_records br 
              JOIN ebooks e ON br.book_id = e.book_id 
              WHERE br.user_id = ? ";

// Apply filter based on tab selection
switch ($filter) {
    case 'active':
        $query = $baseQuery . "AND br.status = 'borrowed' AND br.due_date >= CURDATE() ORDER BY br.due_date ASC";
        break;
    case 'returned':
        $query = $baseQuery . "AND br.status = 'returned' ORDER BY br.return_date DESC";
        break;
    case 'overdue':
        $query = $baseQuery . "AND (br.status = 'overdue' OR (br.status = 'borrowed' AND br.due_date < CURDATE())) ORDER BY br.due_date ASC";
        break;
    default: // 'all'
        $query = $baseQuery . "ORDER BY br.status ASC, br.borrow_date DESC";
        break;
}

$borrowedBooksStmt = $conn->prepare($query);
$borrowedBooksStmt->bind_param("i", $userId);
$borrowedBooksStmt->execute();
$borrowedBooksResult = $borrowedBooksStmt->get_result();

// Get total counts for each tab
function getBookCount($conn, $userId, $status) {
    $countQuery = "";
    switch ($status) {
        case 'active':
            $countQuery = "SELECT COUNT(*) as count FROM borrow_records WHERE user_id = ? AND status = 'borrowed' AND due_date >= CURDATE()";
            break;
        case 'returned':
            $countQuery = "SELECT COUNT(*) as count FROM borrow_records WHERE user_id = ? AND status = 'returned'";
            break;
        case 'overdue':
            $countQuery = "SELECT COUNT(*) as count FROM borrow_records WHERE user_id = ? AND (status = 'overdue' OR (status = 'borrowed' AND due_date < CURDATE()))";
            break;
        default: // 'all'
            $countQuery = "SELECT COUNT(*) as count FROM borrow_records WHERE user_id = ?";
            break;
    }
    $stmt = $conn->prepare($countQuery);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['count'];
}

$allCount = getBookCount($conn, $userId, 'all');
$activeCount = getBookCount($conn, $userId, 'active');
$returnedCount = getBookCount($conn, $userId, 'returned');
$overdueCount = getBookCount($conn, $userId, 'overdue');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowed Books - Digital Library</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/styles.css" rel="stylesheet">
</head>
<body>    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">Digital Library</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="browse.php">
                            <i class="fas fa-book me-1"></i> Browse Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="borrowed.php">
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
    
    <style>
        .nav-tabs .nav-link {
            color: #6c757d;
            border: none;
            border-bottom: 2px solid transparent;
            border-radius: 0;
            padding: 0.5rem 1rem;
            margin-right: 1rem;
            font-weight: 500;
        }
        
        .nav-tabs .nav-link.active {
            color: #0d6efd;
            border-bottom: 2px solid #0d6efd;
            background-color: transparent;
        }
        
        .nav-tabs .nav-link:hover:not(.active) {
            border-color: transparent;
            border-bottom: 2px solid #dee2e6;
        }
        
        .alert-info {
            background-color: #e6f7ff;
            border-color: #b3e5fc;
            color: #0c5460;
        }
        
        .card .card-title {
            color: #495057;
        }
    </style><!-- Main Content -->
    <div class="container py-4">
        <h1 class="mb-4">My Borrowed Books</h1>
        
        <!-- Tab Navigation -->
        <ul class="nav nav-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link <?php echo $filter === 'all' ? 'active' : ''; ?>" href="borrowed.php?filter=all">
                    All <span class="badge rounded-pill bg-secondary"><?php echo $allCount; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $filter === 'active' ? 'active' : ''; ?>" href="borrowed.php?filter=active">
                    Active <span class="badge rounded-pill bg-secondary"><?php echo $activeCount; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $filter === 'returned' ? 'active' : ''; ?>" href="borrowed.php?filter=returned">
                    Returned <span class="badge rounded-pill bg-secondary"><?php echo $returnedCount; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $filter === 'overdue' ? 'active' : ''; ?>" href="borrowed.php?filter=overdue">
                    Overdue <span class="badge rounded-pill bg-danger"><?php echo $overdueCount; ?></span>
                </a>
            </li>
        </ul>
        
        <!-- Borrowed Books Content -->
        <?php if ($borrowedBooksResult->num_rows > 0): ?>
            <!-- Books Table -->
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Title</th>
                            <th>Borrowed Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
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
                                <td><?php echo date('M d, Y', strtotime($book['due_date'])); ?></td>
                                <td>
                                    <?php 
                                        switch ($book['status']) {
                                            case 'borrowed':
                                                $dueDate = strtotime($book['due_date']);
                                                $today = time();
                                                $daysLeft = ceil(($dueDate - $today) / (60 * 60 * 24));
                                                
                                                if ($daysLeft <= 0) {
                                                    echo '<span class="badge bg-danger">Overdue</span>';
                                                } elseif ($daysLeft <= 3) {
                                                    echo '<span class="badge bg-warning text-dark">Due soon</span>';
                                                } else {
                                                    echo '<span class="badge bg-success">Active</span>';
                                                }
                                                break;
                                            case 'overdue':
                                                echo '<span class="badge bg-danger">Overdue</span>';
                                                break;
                                            case 'returned':
                                                echo '<span class="badge bg-secondary">Returned</span>';
                                                echo '<br><small class="text-muted">(' . date('M d, Y', strtotime($book['return_date'])) . ')</small>';
                                                break;
                                            default:
                                                echo '<span class="badge bg-secondary">Unknown</span>';
                                        }
                                    ?>
                                </td>                                <td>
                                    <a href="../book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                    <?php if (($book['status'] == 'borrowed' || $book['status'] == 'overdue') && !empty($book['file_path'])): ?>
                                        <a href="read.php?id=<?php echo $book['book_id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-book-open me-1"></i> Read
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($book['status'] == 'borrowed' || $book['status'] == 'overdue'): ?>
                                        <a href="return.php?id=<?php echo $book['borrow_id']; ?>" class="btn btn-sm btn-outline-success">Return</a>
                                    <?php endif; ?>
                                </td>
                            </tr>                        <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info" role="alert">
                        <i class="fas fa-info-circle me-2"></i> You haven't borrowed any books yet. <a href="../browse.php" class="alert-link">Browse our collection</a> to borrow books.
                    </div>
                <?php endif; ?>
            
            <!-- Borrowing Policy Section -->
            <div class="card mt-4">
                <div class="card-body">
                    <h5 class="card-title mb-3">
                        <i class="fas fa-info-circle me-2"></i> Borrowing Policy
                    </h5>
                    <ul class="mb-0">
                        <li>You can borrow up to 5 books at a time.</li>
                        <li>The standard borrowing period is 14 days.</li>
                        <li>Overdue books may incur fines of $0.50 per day.</li>
                        <li>You may renew a book once, provided it is not overdue or reserved by another user.</li>
                        <li>Please handle all library materials with care.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="py-3 mt-4 border-top">
        <div class="container text-center">
            <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> Digital Library</p>
            <p class="mb-0 small">
                <a href="../privacy.php" class="text-muted text-decoration-none">Privacy Policy</a> &middot; 
                <a href="../terms.php" class="text-muted text-decoration-none">Terms & Conditions</a>
            </p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/scripts.js"></script>
</body>
</html>
