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

// Initialize pagination variables
$booksPerPage = 10;
$currentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($currentPage - 1) * $booksPerPage;

// Initialize search and filter variables
$search = isset($_GET['search']) ? $_GET['search'] : '';
$categoryId = isset($_GET['category_id']) ? $_GET['category_id'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$copiesFilter = isset($_GET['copies_filter']) ? $_GET['copies_filter'] : '';

// Prepare base query
$baseQuery = "SELECT b.*, c.name as category_name 
             FROM ebooks b 
             LEFT JOIN categories c ON b.category_id = c.category_id 
             WHERE 1=1 ";

$countQuery = "SELECT COUNT(*) as total FROM ebooks b 
              LEFT JOIN categories c ON b.category_id = c.category_id 
              WHERE 1=1 ";

$queryParams = [];
$types = "";

// Add search filter if provided
if (!empty($search)) {
    $baseQuery .= "AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?) ";
    $countQuery .= "AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?) ";
    $searchTerm = "%$search%";
    $queryParams[] = $searchTerm;
    $queryParams[] = $searchTerm;
    $queryParams[] = $searchTerm;
    $types .= "sss";
}

// Add category filter if provided
if (!empty($categoryId)) {
    $baseQuery .= "AND b.category_id = ? ";
    $countQuery .= "AND b.category_id = ? ";
    $queryParams[] = $categoryId;
    $types .= "i";
}

// Add status filter if provided
if (!empty($status)) {
    if ($status === 'available') {
        $baseQuery .= "AND b.status = 'available' ";
        $countQuery .= "AND b.status = 'available' ";
    } elseif ($status === 'unavailable') {
        $baseQuery .= "AND b.status = 'unavailable' ";
        $countQuery .= "AND b.status = 'unavailable' ";
    }
}

// Add copies availability filter if provided
if (!empty($copiesFilter)) {
    if ($copiesFilter === 'has_copies') {
        $baseQuery .= "AND b.available_copies > 0 ";
        $countQuery .= "AND b.available_copies > 0 ";
    } elseif ($copiesFilter === 'no_copies') {
        $baseQuery .= "AND b.available_copies = 0 ";
        $countQuery .= "AND b.available_copies = 0 ";
    }
}

// Get total books count
$stmt = $conn->prepare($countQuery);
if (!empty($queryParams)) {
    $stmt->bind_param($types, ...$queryParams);
}
$stmt->execute();
$result = $stmt->get_result();
$totalBooks = $result->fetch_assoc()['total'];
$totalPages = ceil($totalBooks / $booksPerPage);

// Prepare the final query with pagination
$baseQuery .= "ORDER BY b.title ASC LIMIT ?, ?";
$queryParams[] = $offset;
$queryParams[] = $booksPerPage;
$types .= "ii";

$stmt = $conn->prepare($baseQuery);
if (!empty($queryParams)) {
    $stmt->bind_param($types, ...$queryParams);
}
$stmt->execute();
$books = $stmt->get_result();

// Get all categories for filter
$categoriesQuery = "SELECT * FROM categories ORDER BY name ASC";
$categories = $conn->query($categoriesQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Books - Digital Library Admin</title>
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
        .filters-section {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .book-table th {
            background-color: #f8f9fa;
        }
        .action-buttons .btn {
            padding: 4px 10px;
            margin-right: 5px;
        }
        .search-container {
            margin-bottom: 20px;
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
        .book-cover-thumbnail {
            width: 50px;
            height: 70px;
            object-fit: cover;
            border-radius: 4px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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
                <ul class="navbar-nav me-auto">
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
    </nav>    <!-- Main Content -->
    <div class="container-fluid py-4">        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Manage Books</h1>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBookModal">
                <i class="fas fa-plus me-1"></i> Add New Book
            </button>
        </div>        <p class="text-muted">Add, edit or delete books in the digital library system.</p>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['error_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <!-- Search and Filters -->
        <form method="get" action="manage_books.php">
            <div class="row mb-4">
                <div class="col-md-5">
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="Search by title, author or ISBN" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </div>                <div class="col-md-2">
                    <select class="form-select" name="category_id">
                        <option value="">All Categories</option>
                        <?php 
                        // Reset the categories result pointer
                        if ($categories) {
                            $categories->data_seek(0);
                            while ($category = $categories->fetch_assoc()): ?>
                                <option value="<?php echo $category['category_id']; ?>" <?php echo $categoryId == $category['category_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endwhile;
                        }
                        ?>
                    </select>
                </div><div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="">All Statuses</option>
                        <option value="available" <?php echo $status === 'available' ? 'selected' : ''; ?>>Available</option>
                        <option value="unavailable" <?php echo $status === 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="copies_filter">
                        <option value="">All Copies</option>
                        <option value="has_copies" <?php echo $copiesFilter === 'has_copies' ? 'selected' : ''; ?>>Has Available Copies</option>
                        <option value="no_copies" <?php echo $copiesFilter === 'no_copies' ? 'selected' : ''; ?>>No Available Copies</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
        </form>

        <!-- Books Table -->
        <div class="table-responsive">
            <table class="table table-hover book-table">
                <thead>
                    <tr>
                        <th>Cover</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>ISBN</th>
                        <th>Copies</th>
                        <th>Status</th>
                        <th>Added Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>            <tbody>
                    <?php if ($totalBooks > 0): ?>
                        <?php while ($book = $books->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <img src="<?php echo !empty($book['cover_image']) ? '../' . $book['cover_image'] : '../assets/images/default-book-cover.svg'; ?>" 
                                        alt="Cover" class="book-cover-thumbnail">
                                </td>
                                <td><?php echo htmlspecialchars($book['title']); ?></td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><?php echo htmlspecialchars($book['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($book['isbn']); ?></td>
                                <td><?php echo htmlspecialchars($book['available_copies']); ?> / <?php echo htmlspecialchars($book['total_copies']); ?></td>                                <td>
                                    <?php if ($book['status'] == 'available'): ?>
                                        <span class="status-badge status-available">Available</span>
                                        <?php if ($book['available_copies'] == 0): ?>
                                            <small class="d-block text-muted">(No copies currently available)</small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="status-badge status-unavailable">Unavailable</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($book['added_date'])); ?></td>
                                <td class="action-buttons">
                                    <a href="edit_book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="view_book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-sm btn-outline-info" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $book['book_id']; ?>" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>

                                            <!-- Delete Confirmation Modal -->                                            <!-- Delete Confirmation Modal -->
                                            <div class="modal fade" id="deleteModal<?php echo $book['book_id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p>Are you sure you want to delete this book?</p>
                                                            <p><strong><?php echo htmlspecialchars($book['title']); ?></strong> by <?php echo htmlspecialchars($book['author']); ?></p>
                                                            <p class="text-danger"><small>This action cannot be undone.</small></p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <a href="delete_book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-danger">Delete</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="fas fa-search fa-3x mb-3"></i>
                                    <h4>No books found</h4>
                                    <p>Try adjusting your search or filter criteria</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalBooks > 0 && $totalPages > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">                    <li class="page-item <?php echo $currentPage <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo $currentPage <= 1 ? '#' : 'manage_books.php?page=' . ($currentPage - 1) . '&search=' . urlencode($search) . '&category_id=' . urlencode($categoryId) . '&status=' . urlencode($status) . '&copies_filter=' . urlencode($copiesFilter); ?>">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    </li>
                    
                    <?php 
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $startPage + 4);
                    if ($endPage - $startPage < 4) {
                        $startPage = max(1, $endPage - 4);
                    }
                    ?>
                    
                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <li class="page-item <?php echo $i === $currentPage ? 'active' : ''; ?>">
                            <a class="page-link" href="manage_books.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category_id=<?php echo urlencode($categoryId); ?>&status=<?php echo urlencode($status); ?>&copies_filter=<?php echo urlencode($copiesFilter); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo $currentPage >= $totalPages ? '#' : 'manage_books.php?page=' . ($currentPage + 1) . '&search=' . urlencode($search) . '&category_id=' . urlencode($categoryId) . '&status=' . urlencode($status) . '&copies_filter=' . urlencode($copiesFilter); ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>    </div>

    <!-- Footer -->
    <footer class="py-3 mt-5 bg-light border-top">
        <div class="container-fluid">
            <div class="text-center">
                <p class="mb-0 text-muted">&copy; 2025 Digital Library. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Add Book Modal -->
    <div class="modal fade" id="addBookModal" tabindex="-1" aria-labelledby="addBookModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addBookModalLabel">Add New Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="addBookAlert"></div>
                    <form id="addBookForm" enctype="multipart/form-data">
                        <div class="row">
                            <!-- Book Details Column -->
                            <div class="col-md-8">
                                <h6 class="mb-3">Book Details</h6>
                                
                                <div class="mb-3">
                                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="author" class="form-label">Author <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="author" name="author" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="category_id" class="form-label">Category</label>
                                        <select class="form-select" id="category_id" name="category_id">
                                            <option value="">Select Category</option>
                                            <?php 
                                            // Reset categories result pointer
                                            if ($categories) {
                                                $categories->data_seek(0);
                                                while ($category = $categories->fetch_assoc()): ?>
                                                    <option value="<?php echo $category['category_id']; ?>">
                                                        <?php echo htmlspecialchars($category['name']); ?>
                                                    </option>
                                                <?php endwhile;
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="publication_year" class="form-label">Publication Year</label>
                                        <input type="number" class="form-control" id="publication_year" name="publication_year" 
                                               min="1000" max="<?php echo date('Y'); ?>">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="publisher" class="form-label">Publisher</label>
                                        <input type="text" class="form-control" id="publisher" name="publisher">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="isbn" class="form-label">ISBN</label>
                                        <input type="text" class="form-control" id="isbn" name="isbn">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="page_count" class="form-label">Page Count</label>
                                        <input type="number" class="form-control" id="page_count" name="page_count" min="1">
                                    </div>
                                    
                                    <div class="col-md-4 mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="available" selected>Available</option>
                                            <option value="unavailable">Unavailable</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-4 mb-3">
                                        <label for="total_copies" class="form-label">Total Copies</label>
                                        <input type="number" class="form-control" id="total_copies" name="total_copies" value="1" min="1" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Cover Image & Ebook File Column -->
                            <div class="col-md-4">
                                <h6 class="mb-3">Cover & File</h6>
                                
                                <div class="mb-3">
                                    <label for="cover_image" class="form-label">Cover Image</label>
                                    <input type="file" class="form-control" id="cover_image" name="cover_image" accept="image/*" onchange="previewImage(this);">
                                    <div class="form-text">Recommended size: 500x750 pixels (max 2MB)</div>
                                    <div class="mt-2">
                                        <img id="imagePreview" src="../assets/images/default-book-cover.svg" class="img-thumbnail" style="max-width: 150px; max-height: 200px;" alt="Cover preview">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="ebook_file" class="form-label">Ebook File</label>
                                    <input type="file" class="form-control" id="ebook_file" name="ebook_file" accept=".pdf,.epub,.mobi,.txt">
                                    <div class="form-text">Supported formats: PDF, EPUB, MOBI, TXT (max 10MB)</div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="submitBookBtn">
                        <i class="fas fa-save me-1"></i> Add Book
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/scripts.js"></script>
    <!-- Admin Books JS -->
    <script src="../assets/js/admin-books.js"></script>
</body>
</html>
