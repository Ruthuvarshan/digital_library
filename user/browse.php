<?php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require user login (will redirect if not logged in)
requireLogin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Initialize variables
$books = null;
$categories = null;
$currentCategory = null;
$search = "";
$categoryId = "";
$totalBooks = 0;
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

// Get user information
$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];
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
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">    <!-- Custom CSS -->
    <link href="../assets/css/styles.css" rel="stylesheet">
    <style>
        .navbar-nav .nav-link i {
            margin-right: 0.25rem;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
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
                        <a class="nav-link active" href="browse.php">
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
                </ul>                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($username); ?> 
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
    </nav>    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Browse Books</h1>
            <div>
                <form class="d-flex" action="browse.php" method="get">
                    <input type="hidden" name="category_id" value="<?php echo htmlspecialchars($categoryId); ?>">
                    <input class="form-control me-2" type="search" name="search" placeholder="Search books..." value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
        </div>        <div class="row">
            <!-- Left Sidebar - Filters -->
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white fw-bold">
                        <i class="fas fa-filter me-2"></i> Filters
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select class="form-select" id="categorySelect">
                                <option value="browse.php" <?php echo empty($categoryId) ? 'selected' : ''; ?>>All Categories</option>
                                <?php 
                                if ($categories) {
                                    mysqli_data_seek($categories, 0); // Reset pointer
                                    while ($category = $categories->fetch_assoc()): ?>
                                        <option value="browse.php?category_id=<?php echo $category['category_id']; ?>" 
                                                <?php echo $categoryId == $category['category_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endwhile;
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="d-grid">
                            <button type="button" class="btn btn-primary" id="applyFilters">Apply Filters</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Content - Books -->
            <div class="col-md-9">                <!-- Books Grid -->
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-4"><?php if ($books && $books->num_rows > 0): ?>
                <?php while ($book = $books->fetch_assoc()): ?>
                    <div class="col">
                        <div class="card h-100 shadow-sm">
                            <img src="<?php echo !empty($book['cover_image']) ? '../' . $book['cover_image'] : '../assets/images/default-book-cover.svg'; ?>" 
                                 class="card-img-top p-3" alt="<?php echo htmlspecialchars($book['title']); ?>">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                                <p class="card-text text-muted"><?php echo htmlspecialchars($book['author']); ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($book['category_name']); ?></span>
                                    <span class="badge <?php echo $book['available_copies'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo $book['available_copies'] > 0 ? 'Available' : 'Unavailable'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-top-0">
                                <a href="../book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-primary btn-sm w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>            <?php else: ?>
                <div class="alert alert-info col-12" role="alert">
                    <div class="text-center py-3">
                        <i class="fas fa-info-circle me-2"></i> No books available in the library at the moment.
                    </div>
                </div>
            <?php endif; ?></div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $currentPage <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="browse.php?page=<?php echo $currentPage - 1; ?>&category_id=<?php echo urlencode($categoryId); ?>&search=<?php echo urlencode($search); ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $currentPage == $i ? 'active' : ''; ?>">
                                    <a class="page-link" href="browse.php?page=<?php echo $i; ?>&category_id=<?php echo urlencode($categoryId); ?>&search=<?php echo urlencode($search); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="browse.php?page=<?php echo $currentPage + 1; ?>&category_id=<?php echo urlencode($categoryId); ?>&search=<?php echo urlencode($search); ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>    <!-- Footer -->
    <footer class="mt-5 py-3 bg-light">
        <div class="container text-center">
            <p class="text-muted mb-0">Copyright © Digital Library <?php echo date('Y'); ?></p>
            <p class="small mb-0">
                <a href="../privacy-policy.php" class="text-decoration-none">Privacy Policy</a> · 
                <a href="../terms-conditions.php" class="text-decoration-none">Terms & Conditions</a>
            </p>
        </div>
    </footer><!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Make the filter button work
        document.getElementById('applyFilters').addEventListener('click', function() {
            var categorySelect = document.getElementById('categorySelect');
            window.location.href = categorySelect.value;
        });
    </script>
</body>
</html>
