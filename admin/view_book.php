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
$adminName = $_SESSION['admin_username'];

// Check if book ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: manage_books.php");
    exit();
}

$bookId = intval($_GET['id']);

// Get book details with category name
$bookQuery = "SELECT b.*, c.name as category_name 
              FROM ebooks b 
              LEFT JOIN categories c ON b.category_id = c.category_id 
              WHERE b.book_id = ?";
$stmt = $conn->prepare($bookQuery);
$stmt->bind_param("i", $bookId);
$stmt->execute();
$result = $stmt->get_result();

// Check if book exists
if ($result->num_rows === 0) {
    header("Location: manage_books.php");
    exit();
}

$book = $result->fetch_assoc();

// Get borrow history for this book
$borrowsQuery = "SELECT b.*, u.username, u.email 
                FROM borrow_records b 
                JOIN users u ON b.user_id = u.user_id 
                WHERE b.book_id = ? 
                ORDER BY b.borrow_date DESC 
                LIMIT 10";
$stmt = $conn->prepare($borrowsQuery);
if ($stmt === false) {
    // Handle prepare error
    $borrows = false;
} else {
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    $borrows = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Book - Digital Library Admin</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/styles.css" rel="stylesheet">
    <style>
        .navbar {
            background-color: #0d6efd !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .navbar-brand {
            font-size: 1.25rem;
            font-weight: 600;
            padding: 0.5rem 0;
        }
        
        .nav-link {
            font-weight: 500;
            padding: 0.5rem 1rem;
        }
        
        .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            border-radius: 0.375rem;
        }
        
        .page-header {
            margin-bottom: 1.5rem;
        }
        
        .book-cover {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .book-info-label {
            font-weight: 600;
            color: #495057;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-available {
            background-color: #e6f7f0;
            color: #0c7046;
        }
        
        .status-unavailable {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .borrow-history {
            margin-top: 2rem;
            background-color: #f9f9f9;
            border-radius: 0.5rem;
            padding: 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">Digital Library Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="manage_books.php">
                            <i class="fas fa-book me-1"></i> Manage Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_users.php">
                            <i class="fas fa-users me-1"></i> Manage Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_categories.php">
                            <i class="fas fa-tag me-1"></i> Manage Categories
                        </a>
                    </li>
                    <li class="nav-item">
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
                <div class="ms-auto">
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" type="button" id="adminDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-shield me-1"></i> <?php echo htmlspecialchars($adminName); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="adminDropdown">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-card me-1"></i> Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container py-4">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1>Book Details</h1>
                <p class="text-muted">Viewing detailed information for a book</p>
            </div>
            <div>
                <a href="edit_book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-primary me-2">
                    <i class="fas fa-edit me-1"></i> Edit Book
                </a>
                <a href="manage_books.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Books
                </a>
            </div>
        </div>
        
        <div class="row">
            <!-- Book Cover and Actions -->
            <div class="col-md-3 mb-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="<?php echo !empty($book['cover_image']) ? '../' . $book['cover_image'] : '../assets/images/default-book-cover.svg'; ?>" 
                             class="book-cover mb-3" alt="<?php echo htmlspecialchars($book['title']); ?>">
                        
                        <div class="d-grid gap-2 mt-3">
                            <?php if (!empty($book['file_path'])): ?>
                                <a href="<?php echo '../' . $book['file_path']; ?>" class="btn btn-outline-primary" target="_blank">
                                    <i class="fas fa-file-pdf me-1"></i> View File
                                </a>
                            <?php endif; ?>
                            
                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteBookModal">
                                <i class="fas fa-trash-alt me-1"></i> Delete Book
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Book Information -->
            <div class="col-md-9">
                <div class="card mb-4">
                    <div class="card-body">
                        <h2 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h2>
                        <h6 class="card-subtitle mb-3 text-muted">By <?php echo htmlspecialchars($book['author']); ?></h6>
                        
                        <hr>
                        
                        <div class="row mb-2">
                            <div class="col-md-3 book-info-label">Status</div>
                            <div class="col-md-9">
                                <?php if ($book['status'] == 'available' && $book['available_copies'] > 0): ?>
                                    <span class="status-badge status-available">Available</span>
                                <?php else: ?>
                                    <span class="status-badge status-unavailable">Unavailable</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="row mb-2">
                            <div class="col-md-3 book-info-label">Category</div>
                            <div class="col-md-9"><?php echo !empty($book['category_name']) ? htmlspecialchars($book['category_name']) : 'Uncategorized'; ?></div>
                        </div>
                        
                        <div class="row mb-2">
                            <div class="col-md-3 book-info-label">ISBN</div>
                            <div class="col-md-9"><?php echo !empty($book['isbn']) ? htmlspecialchars($book['isbn']) : 'Not available'; ?></div>
                        </div>
                        
                        <div class="row mb-2">
                            <div class="col-md-3 book-info-label">Publisher</div>
                            <div class="col-md-9"><?php echo !empty($book['publisher']) ? htmlspecialchars($book['publisher']) : 'Not available'; ?></div>
                        </div>
                        
                        <div class="row mb-2">
                            <div class="col-md-3 book-info-label">Publication Year</div>
                            <div class="col-md-9"><?php echo !empty($book['publication_year']) ? htmlspecialchars($book['publication_year']) : 'Not available'; ?></div>
                        </div>
                        
                        <div class="row mb-2">
                            <div class="col-md-3 book-info-label">Page Count</div>
                            <div class="col-md-9"><?php echo !empty($book['page_count']) ? htmlspecialchars($book['page_count']) . ' pages' : 'Not available'; ?></div>
                        </div>
                        
                        <div class="row mb-2">
                            <div class="col-md-3 book-info-label">Copies</div>
                            <div class="col-md-9"><?php echo htmlspecialchars($book['available_copies']); ?> available out of <?php echo htmlspecialchars($book['total_copies']); ?> total</div>
                        </div>
                        
                        <div class="row mb-2">
                            <div class="col-md-3 book-info-label">Added Date</div>
                            <div class="col-md-9"><?php echo date('F j, Y', strtotime($book['added_date'])); ?></div>
                        </div>
                        
                        <hr>
                        
                        <div class="row">
                            <div class="col">
                                <h5>Description</h5>
                                <p><?php echo !empty($book['description']) ? nl2br(htmlspecialchars($book['description'])) : 'No description available.'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Borrow History -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Recent Borrowing History</h5>
                          <?php if ($borrows && $borrows->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Borrow Date</th>
                                            <th>Due Date</th>
                                            <th>Return Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($borrow = $borrows->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <a href="manage_users.php?search=<?php echo urlencode($borrow['email']); ?>">
                                                        <?php echo htmlspecialchars($borrow['username']); ?>
                                                    </a>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($borrow['borrow_date'])); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($borrow['due_date'])); ?></td>
                                                <td>
                                                    <?php echo !empty($borrow['return_date']) ? date('M d, Y', strtotime($borrow['return_date'])) : '-'; ?>
                                                </td>
                                                <td>
                                                    <?php if (!empty($borrow['return_date'])): ?>
                                                        <span class="badge bg-success">Returned</span>
                                                    <?php elseif (strtotime($borrow['due_date']) < time()): ?>
                                                        <span class="badge bg-danger">Overdue</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-primary">Borrowed</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">This book has never been borrowed.</p>
                        <?php endif; ?>
                          <a href="manage_borrows.php?filter=book&id=<?php echo $book['book_id']; ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-history me-1"></i> View Full History
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Book Confirmation Modal -->
    <div class="modal fade" id="deleteBookModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this book?</p>
                    <p><strong><?php echo htmlspecialchars($book['title']); ?></strong> by <?php echo htmlspecialchars($book['author']); ?></p>
                    <p class="text-danger"><small>This action cannot be undone. All associated borrowing records will remain but will be marked as for a deleted book.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="delete_book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-danger">Delete</a>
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
