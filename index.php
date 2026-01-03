<?php
// Start session
session_start();

// Include database connection
require_once "includes/db.php";

// Query to get latest books
$latestBooksQuery = "SELECT b.*, c.name as category_name FROM ebooks b 
                    LEFT JOIN categories c ON b.category_id = c.category_id 
                    WHERE b.status = 'available' AND b.available_copies > 0 
                    ORDER BY b.added_date DESC LIMIT 8";
$latestBooks = $conn->query($latestBooksQuery);

// Query to get book categories
$categoriesQuery = "SELECT * FROM categories ORDER BY name";
$categories = $conn->query($categoriesQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Library - Home</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/styles.css" rel="stylesheet">
</head>
<body>
    <!-- Dark Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">Digital Library</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <?php if (isset($_SESSION['user_id']) || isset($_SESSION['admin_id'])): ?>
                        <a href="logout.php" class="btn btn-outline-light">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-light me-2">Login</a>
                        <a href="register.php" class="btn btn-primary">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Blue Hero Section -->
    <div class="bg-primary text-white py-5" style="background-color: #0d6efd !important;">
        <div class="container text-center py-5">
            <h1 class="display-4 fw-bold">Welcome to Digital Library</h1>
            <p class="lead">Your gateway to thousands of e-books at your fingertips.</p>            <div class="mt-4">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="user/browse.php" class="btn btn-light btn-lg me-2">Get Started</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-light btn-lg me-2">Get Started</a>
                <?php endif; ?>
                <a href="#features" class="btn btn-outline-light btn-lg">Learn More</a>
            </div>
        </div>
    </div>    <!-- Search Section -->
    <div class="py-4 bg-white">
        <div class="container mt-3">
            <form action="<?php echo isset($_SESSION['user_id']) ? 'user/browse.php' : 'login.php'; ?>" method="get">
                <div class="row g-3 justify-content-center">
                    <div class="col-md-6">
                        <input type="text" class="form-control form-control-lg" name="search" placeholder="Search for books..." aria-label="Search for books">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select form-select-lg" name="category_id">
                            <option value="">All Categories</option>
                            <?php if ($categories->num_rows > 0): 
                                mysqli_data_seek($categories, 0); // Reset the pointer to beginning
                                while($category = $categories->fetch_assoc()): ?>
                                    <option value="<?php echo $category['category_id']; ?>"><?php echo $category['name']; ?></option>
                                <?php endwhile; 
                            endif; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-lg w-100">Search</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Featured Books Section -->
    <div class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Featured Books</h2>
            <?php if ($latestBooks->num_rows > 0): ?>
                <div class="row">
                    <?php while($book = $latestBooks->fetch_assoc()): ?>
                        <div class="col-md-3 mb-4">
                            <div class="card h-100 book-card shadow-sm">
                                <img src="<?php echo !empty($book['cover_image']) ? $book['cover_image'] : 'assets/images/default-book-cover.jpg'; ?>" 
                                     class="card-img-top book-cover" alt="<?php echo $book['title']; ?>">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo $book['title']; ?></h5>
                                    <p class="card-text text-muted">By <?php echo $book['author']; ?></p>
                                    <p class="badge bg-secondary"><?php echo $book['category_name']; ?></p>
                                </div>
                                <div class="card-footer bg-white border-top-0">
                                    <a href="book-details.php?id=<?php echo $book['book_id']; ?>" class="btn btn-sm btn-primary">View Details</a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <p>No featured books available at the moment.</p>
                    <a href="browse.php" class="btn btn-primary mt-3">Browse All Books</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Why Choose Our Digital Library Section -->
    <div class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Why Choose Our Digital Library?</h2>
            <div class="row g-4">
                <div class="col-md-4 text-center">
                    <div class="p-3">
                        <div class="feature-icon bg-primary bg-gradient text-white rounded-circle mb-3">
                            <i class="fas fa-search fa-2x p-3"></i>
                        </div>
                        <h4>Extensive Collection</h4>
                        <p>Access thousands of e-books across various genres and categories.</p>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="p-3">
                        <div class="feature-icon bg-primary bg-gradient text-white rounded-circle mb-3">
                            <i class="fas fa-laptop fa-2x p-3"></i>
                        </div>
                        <h4>Easy Access</h4>
                        <p>Read on any device, anytime, anywhere - no special software required.</p>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="p-3">
                        <div class="feature-icon bg-primary bg-gradient text-white rounded-circle mb-3">
                            <i class="fas fa-user-shield fa-2x p-3"></i>
                        </div>
                        <h4>Secure Platform</h4>
                        <p>Your reading habits and personal information are always protected.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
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
