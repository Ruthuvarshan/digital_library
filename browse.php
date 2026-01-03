<?php
// Redirect users to the new location of browse.php in the user directory
session_start();

// Check if user is logged in, if not redirect to login page first
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Redirect to new location in user module
header("Location: user/browse.php");
exit();
?>
$booksPerPage = 12;
$currentPage = 1;
$totalPages = 1;

// Get current page from URL parameter
if (isset($_GET['page']) && is_numeric($_GET['page'])) {
    $currentPage = (int)$_GET['page'];
    if ($currentPage < 1) $currentPage = 1;
}

// Get search parameter
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

// Get category ID
if (isset($_GET['category_id']) && is_numeric($_GET['category_id'])) {
    $categoryId = (int)$_GET['category_id'];
}

// Get all categories for the filter
$categoriesQuery = "SELECT * FROM categories ORDER BY name";
$categories = $conn->query($categoriesQuery);

// Build the books query based on filters
$booksQuery = "SELECT b.*, c.name as category_name FROM ebooks b 
              LEFT JOIN categories c ON b.category_id = c.category_id 
              WHERE 1=1 ";

$countQuery = "SELECT COUNT(*) as total FROM ebooks b 
              LEFT JOIN categories c ON b.category_id = c.category_id 
              WHERE 1=1 ";

$queryParams = [];
$types = "";

// Apply category filter
if (!empty($categoryId)) {
    $booksQuery .= "AND b.category_id = ? ";
    $countQuery .= "AND b.category_id = ? ";
    $queryParams[] = $categoryId;
    $types .= "i";
    
    // Get category name
    $categoryNameQuery = "SELECT name FROM categories WHERE category_id = ?";
    $stmt = $conn->prepare($categoryNameQuery);
    $stmt->bind_param("i", $categoryId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $currentCategory = $row['name'];
    }
}

// Apply search filter
if (!empty($search)) {
    $searchTerm = "%$search%";
    $booksQuery .= "AND (b.title LIKE ? OR b.author LIKE ? OR b.description LIKE ?) ";
    $countQuery .= "AND (b.title LIKE ? OR b.author LIKE ? OR b.description LIKE ?) ";
    $queryParams[] = $searchTerm;
    $queryParams[] = $searchTerm;
    $queryParams[] = $searchTerm;
    $types .= "sss";
}

// Calculate pagination
$stmt = $conn->prepare($countQuery);
if (!empty($queryParams)) {
    $stmt->bind_param($types, ...$queryParams);
}
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$totalBooks = $row['total'];
$totalPages = ceil($totalBooks / $booksPerPage);

if ($currentPage > $totalPages && $totalPages > 0) {
    $currentPage = $totalPages;
}

$offset = ($currentPage - 1) * $booksPerPage;

// Complete the books query
$booksQuery .= "ORDER BY b.title ASC LIMIT ?, ?";
$queryParams[] = $offset;
$queryParams[] = $booksPerPage;
$types .= "ii";

$stmt = $conn->prepare($booksQuery);
if (!empty($queryParams)) {
    $stmt->bind_param($types, ...$queryParams);
}
$stmt->execute();
$books = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Books - Digital Library</title>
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
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="browse.php">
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
        <h1 class="mb-4">Browse Books</h1>
        
        <div class="row">
            <!-- Filters Sidebar -->
            <div class="col-md-3">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-filter me-2"></i> Filters
                        </h5>
                    </div>
                    <div class="card-body">
                        <form action="browse.php" method="get" id="filterForm">
                            <div class="mb-3">
                                <label for="category" class="form-label">Category</label>
                                <select class="form-select" id="category" name="category_id">
                                    <option value="">All Categories</option>
                                    <?php 
                                    if ($categories->num_rows > 0) {
                                        mysqli_data_seek($categories, 0);
                                        while ($category = $categories->fetch_assoc()) {
                                            $selected = ($categoryId == $category['category_id']) ? 'selected' : '';
                                            echo '<option value="' . $category['category_id'] . '" ' . $selected . '>' . 
                                                  htmlspecialchars($category['name']) . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Apply Filters</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
        <!-- Books Content -->
            <div class="col-md-9">
                <!-- Search Box -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form action="browse.php" method="get" id="searchForm">
                            <div class="input-group">
                                <input type="text" class="form-control" id="searchInput" name="search" 
                                       placeholder="Search books by title, author or description..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                            <?php if (!empty($categoryId)): ?>
                                <input type="hidden" name="category_id" value="<?php echo $categoryId; ?>">
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                
                <!-- Results Info -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <p class="m-0">
                        <?php if (!empty($search) || !empty($categoryId)): ?>
                            <span class="fw-bold">Showing results for: </span>
                            <?php if (!empty($search)): ?>
                                <span class="badge bg-primary rounded-pill me-2">"<?php echo htmlspecialchars($search); ?>"</span>
                            <?php endif; ?>
                            <?php if (!empty($currentCategory)): ?>
                                <span class="badge bg-secondary rounded-pill me-2">Category: <?php echo htmlspecialchars($currentCategory); ?></span>
                            <?php endif; ?>
                            <a href="browse.php" class="text-decoration-none small ms-2">
                                <i class="fas fa-times-circle"></i> Clear all filters
                            </a>
                        <?php else: ?>
                            <span>Showing all books</span>
                        <?php endif; ?>
                    </p>
                    <p class="text-muted small">
                        <?php echo number_format($totalBooks); ?> book<?php echo $totalBooks != 1 ? 's' : ''; ?> found
                    </p>
                </div>
                
                <?php if ($books && $books->num_rows > 0): ?>
                    <!-- Books Grid -->
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-4">
                        <?php while($book = $books->fetch_assoc()): ?>
                            <div class="col">
                                <div class="card h-100 book-card shadow-sm">
                                    <div class="position-relative">
                                        <img src="<?php echo !empty($book['cover_image']) ? $book['cover_image'] : 'assets/images/default-book-cover.svg'; ?>" 
                                             class="card-img-top book-cover" alt="<?php echo htmlspecialchars($book['title']); ?>">
                                        <?php if ($book['available_copies'] > 0): ?>
                                            <span class="position-absolute top-0 end-0 m-2 badge bg-success">Available</span>
                                        <?php else: ?>
                                            <span class="position-absolute top-0 end-0 m-2 badge bg-danger">Unavailable</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title text-truncate"><?php echo htmlspecialchars($book['title']); ?></h5>
                                        <p class="card-text text-muted mb-1">By <?php echo htmlspecialchars($book['author']); ?></p>
                                        <div class="mb-2">
                                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($book['category_name']); ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <a href="book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-sm btn-primary">View Details</a>
                                            <?php if (isset($_SESSION['user_id']) && $book['available_copies'] > 0): ?>
                                                <a href="user/borrow.php?id=<?php echo $book['book_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-book-reader me-1"></i> Borrow
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <!-- No Books Found -->
                    <div class="alert alert-info" role="alert">
                        <i class="fas fa-info-circle me-2"></i> No books matched your search criteria.
                        <a href="browse.php" class="alert-link">View all books</a>
                    </div>
                <?php endif; ?>            </div>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Book pagination" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo ($currentPage == 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $currentPage - 1; ?><?php echo (!empty($search)) ? '&search=' . urlencode($search) : ''; ?><?php echo (!empty($categoryId)) ? '&category_id=' . $categoryId : ''; ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <?php 
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($startPage + 4, $totalPages);
                    
                    if ($startPage > 1) {
                        echo '<li class="page-item"><a class="page-link" href="?page=1' . 
                             (!empty($search) ? '&search=' . urlencode($search) : '') . 
                             (!empty($categoryId) ? '&category_id=' . $categoryId : '') . 
                             '">1</a></li>';
                        
                        if ($startPage > 2) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                    }
                    
                    for ($i = $startPage; $i <= $endPage; $i++) {
                        $active = ($i == $currentPage) ? 'active' : '';
                        echo '<li class="page-item ' . $active . '"><a class="page-link" href="?page=' . $i . 
                             (!empty($search) ? '&search=' . urlencode($search) : '') . 
                             (!empty($categoryId) ? '&category_id=' . $categoryId : '') . 
                             '">' . $i . '</a></li>';
                    }
                    
                    if ($endPage < $totalPages) {
                        if ($endPage < $totalPages - 1) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                        
                        echo '<li class="page-item"><a class="page-link" href="?page=' . $totalPages . 
                             (!empty($search) ? '&search=' . urlencode($search) : '') . 
                             (!empty($categoryId) ? '&category_id=' . $categoryId : '') . 
                             '">' . $totalPages . '</a></li>';
                    }
                    ?>
                    
                    <li class="page-item <?php echo ($currentPage == $totalPages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $currentPage + 1; ?><?php echo (!empty($search)) ? '&search=' . urlencode($search) : ''; ?><?php echo (!empty($categoryId)) ? '&category_id=' . $categoryId : ''; ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
        </div>    </div>

    <!-- Footer -->
    <footer class="py-3 mt-auto bg-light border-top">
        <div class="container text-center">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> Digital Library</p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/scripts.js"></script>
</body>
</html>
