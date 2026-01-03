<?php
// Start session
session_start();

// Include database connection
require_once "includes/db.php";

// Get some statistics for the About page
$totalBooksQuery = "SELECT COUNT(*) as total FROM ebooks";
$totalUsersQuery = "SELECT COUNT(*) as total FROM users";
$totalCategoriesQuery = "SELECT COUNT(*) as total FROM categories";

$totalBooks = 0;
$totalUsers = 0;
$totalCategories = 0;

$result = $conn->query($totalBooksQuery);
if ($row = $result->fetch_assoc()) {
    $totalBooks = $row['total'];
}

$result = $conn->query($totalUsersQuery);
if ($row = $result->fetch_assoc()) {
    $totalUsers = $row['total'];
}

$result = $conn->query($totalCategoriesQuery);
if ($row = $result->fetch_assoc()) {
    $totalCategories = $row['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Digital Library</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/styles.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">Digital Library</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="about.php">About</a>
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

    <!-- About Header Section -->
    <header class="bg-primary text-white text-center py-5">
        <div class="container">
            <h1 class="display-4">About Digital Library</h1>
            <p class="lead">Your gateway to a world of digital knowledge</p>
        </div>
    </header>

    <!-- About Content -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <h2>Our Mission</h2>
                    <p class="lead">To provide universal access to knowledge through a comprehensive digital library system.</p>
                    
                    <p>At Digital Library, we believe that access to information should be available to everyone, regardless of location or circumstance. Our platform is designed to make digital reading materials easily accessible while ensuring a seamless user experience.</p>
                    
                    <p>Founded in 2025, our library has grown from a small collection of digital documents to a comprehensive repository of e-books spanning numerous categories and topics. We're constantly expanding our collection to include the latest publications as well as timeless classics.</p>
                    
                    <h3 class="mt-4">Our Commitment</h3>
                    <p>We are committed to:</p>
                    <ul>
                        <li>Expanding our digital collection regularly</li>
                        <li>Providing a user-friendly interface for easy browsing and borrowing</li>
                        <li>Ensuring accessibility features for all readers</li>
                        <li>Protecting user privacy and data security</li>
                        <li>Supporting education and lifelong learning</li>
                    </ul>
                    
                    <h3 class="mt-4">Our Team</h3>
                    <p>Our team consists of dedicated librarians, developers, and digital content specialists who work together to curate and maintain our growing collection. We're passionate about literature, knowledge sharing, and creating innovative solutions for digital reading.</p>
                </div>
                
                <div class="col-lg-4">
                    <div class="card shadow-sm mb-4">
                        <div class="card-body text-center">
                            <h3 class="card-title">Library Stats</h3>
                            <hr>
                            <div class="mb-3">
                                <div class="display-4 text-primary"><?php echo $totalBooks; ?></div>
                                <p class="text-muted">E-Books Available</p>
                            </div>
                            <div class="mb-3">
                                <div class="display-4 text-success"><?php echo $totalCategories; ?></div>
                                <p class="text-muted">Categories</p>
                            </div>
                            <div>
                                <div class="display-4 text-info"><?php echo $totalUsers; ?></div>
                                <p class="text-muted">Registered Users</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h3 class="card-title">Contact Us</h3>
                            <hr>
                            <p><i class="fas fa-map-marker-alt me-2 text-primary"></i> 123 Library Street, Bookville, BK 12345</p>
                            <p><i class="fas fa-phone me-2 text-primary"></i> (123) 456-7890</p>
                            <p><i class="fas fa-envelope me-2 text-primary"></i> info@digitallibrary.com</p>
                            <a href="contact.php" class="btn btn-primary w-100">Send Message</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- FAQ Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Frequently Asked Questions</h2>
            
            <div class="accordion" id="faqAccordion">
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingOne">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                            How do I borrow e-books?
                        </button>
                    </h2>
                    <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            To borrow e-books, you need to register an account and log in. Once logged in, you can browse our collection and click the "Borrow" button on any available book. The e-book will be added to your account for the borrowing period.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingTwo">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                            How long can I keep borrowed e-books?
                        </button>
                    </h2>
                    <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            The standard borrowing period is 14 days. You can see the due date for each borrowed book in your user dashboard. If you need more time, you can renew the borrowing period if no other user has requested the same e-book.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingThree">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                            How many e-books can I borrow at once?
                        </button>
                    </h2>
                    <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Standard accounts can borrow up to 5 e-books simultaneously. If you need to borrow more, you can request a limit increase by contacting our support team.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingFour">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                            What devices can I use to read e-books?
                        </button>
                    </h2>
                    <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Our e-books are available in standard formats (PDF, EPUB) that can be read on most devices, including computers, tablets, smartphones, and e-readers. You can read them directly in your browser or download them for offline reading.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingFive">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
                            Is there a cost to use the Digital Library?
                        </button>
                    </h2>
                    <div id="collapseFive" class="accordion-collapse collapse" aria-labelledby="headingFive" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            No, the Digital Library is completely free to use. We believe in providing open access to knowledge for everyone. The service is funded through grants and donations.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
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
