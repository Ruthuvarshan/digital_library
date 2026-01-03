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
$success = '';
$error = '';

// Get book details
$bookQuery = "SELECT * FROM ebooks WHERE book_id = ?";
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

// Initialize form values
$title = $book['title'];
$author = $book['author'];
$description = $book['description'];
$categoryId = $book['category_id'];
$publicationYear = $book['publication_year'];
$publisher = $book['publisher'];
$isbn = $book['isbn'];
$pageCount = $book['page_count'];
$status = $book['status'];
$totalCopies = $book['total_copies'];
$availableCopies = $book['available_copies'];
$existingCoverImage = $book['cover_image'];
$existingFilePath = $book['file_path'];

// Get all categories for dropdown
$categoriesQuery = "SELECT * FROM categories ORDER BY name ASC";
$categoriesResult = $conn->query($categoriesQuery);

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $description = trim($_POST['description']);
    $categoryId = $_POST['category_id'];
    $publicationYear = !empty($_POST['publication_year']) ? intval($_POST['publication_year']) : null;
    $publisher = trim($_POST['publisher']);
    $isbn = trim($_POST['isbn']);
    $pageCount = !empty($_POST['page_count']) ? intval($_POST['page_count']) : null;
    $status = $_POST['status'];
    $totalCopies = intval($_POST['total_copies']);
    $availableCopies = intval($_POST['available_copies']);
    
    // Ensure available copies are not more than total copies
    if ($availableCopies > $totalCopies) {
        $availableCopies = $totalCopies;
    }
    
    // Validate input
    if (empty($title) || empty($author)) {
        $error = "Book title and author are required.";
    } elseif (!empty($publicationYear) && ($publicationYear < 1000 || $publicationYear > date('Y'))) {
        $error = "Please enter a valid publication year.";
    } elseif (!empty($pageCount) && $pageCount <= 0) {
        $error = "Please enter a valid page count.";
    } elseif ($totalCopies < 0) {
        $error = "Total copies cannot be negative.";
    } elseif ($availableCopies < 0 || $availableCopies > $totalCopies) {
        $error = "Available copies must be between 0 and total copies.";
    } else {
        // Process cover image upload if new file is provided
        $coverImagePath = $existingCoverImage;
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $targetDir = "../uploads/covers/";
            
            // Create directory if it doesn't exist
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            // Generate unique filename
            $fileExtension = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('cover_') . '.' . $fileExtension;
            $targetFilePath = $targetDir . $fileName;
            
            // Allowed file types
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
            
            // Validate file type
            if (!in_array(strtolower($fileExtension), $allowedTypes)) {
                $error = "Only JPG, JPEG, PNG, and GIF files are allowed for cover images.";
            } elseif ($_FILES['cover_image']['size'] > 2097152) { // 2 MB
                $error = "Cover image size should not exceed 2MB.";
            } elseif (move_uploaded_file($_FILES['cover_image']['tmp_name'], $targetFilePath)) {
                $coverImagePath = 'uploads/covers/' . $fileName;
                
                // Delete old image if exists and not default image
                if (!empty($existingCoverImage) && file_exists("../" . $existingCoverImage) && strpos($existingCoverImage, 'default-book-cover.svg') === false) {
                    unlink("../" . $existingCoverImage);
                }
            } else {
                $error = "Failed to upload cover image. Please try again.";
            }
        }
        
        // Process ebook file upload if new file is provided
        $filePath = $existingFilePath;
        if (isset($_FILES['ebook_file']) && $_FILES['ebook_file']['error'] === UPLOAD_ERR_OK) {
            $targetDir = "../uploads/ebooks/";
            
            // Create directory if it doesn't exist
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            // Generate unique filename
            $fileExtension = pathinfo($_FILES['ebook_file']['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('ebook_') . '.' . $fileExtension;
            $targetFilePath = $targetDir . $fileName;
            
            // Allowed file types
            $allowedTypes = ['pdf', 'epub', 'mobi', 'txt'];
            
            // Validate file type
            if (!in_array(strtolower($fileExtension), $allowedTypes)) {
                $error = "Only PDF, EPUB, MOBI, and TXT files are allowed for ebooks.";
            } elseif ($_FILES['ebook_file']['size'] > 10485760) { // 10 MB
                $error = "Ebook file size should not exceed 10MB.";
            } elseif (move_uploaded_file($_FILES['ebook_file']['tmp_name'], $targetFilePath)) {
                $filePath = 'uploads/ebooks/' . $fileName;
                
                // Delete old file if exists
                if (!empty($existingFilePath) && file_exists("../" . $existingFilePath)) {
                    unlink("../" . $existingFilePath);
                }
            } else {
                $error = "Failed to upload ebook file. Please try again.";
            }
        }
        
        // If no errors, update book in database
        if (empty($error)) {
            $sql = "UPDATE ebooks SET 
                    title = ?, 
                    author = ?, 
                    description = ?, 
                    category_id = ?, 
                    file_path = ?, 
                    cover_image = ?, 
                    publication_year = ?, 
                    publisher = ?, 
                    isbn = ?, 
                    page_count = ?, 
                    status = ?, 
                    total_copies = ?, 
                    available_copies = ? 
                    WHERE book_id = ?";
                    
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssisssiiii", 
                $title, 
                $author, 
                $description, 
                $categoryId, 
                $filePath, 
                $coverImagePath, 
                $publicationYear, 
                $publisher, 
                $isbn, 
                $pageCount, 
                $status, 
                $totalCopies, 
                $availableCopies,
                $bookId
            );
            
            if ($stmt->execute()) {
                $success = "Book updated successfully!";
                
                // Refresh book data after update
                $stmt = $conn->prepare($bookQuery);
                $stmt->bind_param("i", $bookId);
                $stmt->execute();
                $result = $stmt->get_result();
                $book = $result->fetch_assoc();
                
                // Update form values
                $title = $book['title'];
                $author = $book['author'];
                $description = $book['description'];
                $categoryId = $book['category_id'];
                $publicationYear = $book['publication_year'];
                $publisher = $book['publisher'];
                $isbn = $book['isbn'];
                $pageCount = $book['page_count'];
                $status = $book['status'];
                $totalCopies = $book['total_copies'];
                $availableCopies = $book['available_copies'];
                $existingCoverImage = $book['cover_image'];
                $existingFilePath = $book['file_path'];
            } else {
                $error = "Error updating book: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Book - Digital Library Admin</title>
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
        
        .preview-image {
            max-width: 150px;
            max-height: 200px;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 5px;
            margin-top: 10px;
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
                <h1>Edit Book</h1>
                <p class="text-muted">Update book information in the digital library</p>
            </div>
            <a href="manage_books.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Books
            </a>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . '?id=' . $bookId); ?>" enctype="multipart/form-data">
                    <div class="row">
                        <!-- Book Details Column -->
                        <div class="col-md-8">
                            <h5 class="mb-3">Book Details</h5>
                            
                            <div class="mb-3">
                                <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo htmlspecialchars($title); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="author" class="form-label">Author <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="author" name="author" 
                                       value="<?php echo htmlspecialchars($author); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" 
                                          rows="4"><?php echo htmlspecialchars($description); ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="category_id" class="form-label">Category</label>
                                    <select class="form-select" id="category_id" name="category_id">
                                        <option value="">Select Category</option>
                                        <?php 
                                        // Reset categories result pointer
                                        if ($categoriesResult) {
                                            $categoriesResult->data_seek(0);
                                            while ($category = $categoriesResult->fetch_assoc()): ?>
                                                <option value="<?php echo $category['category_id']; ?>" 
                                                        <?php echo $categoryId == $category['category_id'] ? 'selected' : ''; ?>>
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
                                           value="<?php echo htmlspecialchars($publicationYear); ?>" min="1000" max="<?php echo date('Y'); ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="publisher" class="form-label">Publisher</label>
                                    <input type="text" class="form-control" id="publisher" name="publisher" 
                                           value="<?php echo htmlspecialchars($publisher); ?>">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="isbn" class="form-label">ISBN</label>
                                    <input type="text" class="form-control" id="isbn" name="isbn" 
                                           value="<?php echo htmlspecialchars($isbn); ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="page_count" class="form-label">Page Count</label>
                                    <input type="number" class="form-control" id="page_count" name="page_count" 
                                           value="<?php echo htmlspecialchars($pageCount); ?>" min="1">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="available" <?php echo $status === 'available' ? 'selected' : ''; ?>>Available</option>
                                        <option value="unavailable" <?php echo $status === 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-2 mb-3">
                                    <label for="total_copies" class="form-label">Total Copies</label>
                                    <input type="number" class="form-control" id="total_copies" name="total_copies" 
                                           value="<?php echo htmlspecialchars($totalCopies); ?>" min="0" required>
                                </div>
                                
                                <div class="col-md-2 mb-3">
                                    <label for="available_copies" class="form-label">Available</label>
                                    <input type="number" class="form-control" id="available_copies" name="available_copies" 
                                           value="<?php echo htmlspecialchars($availableCopies); ?>" min="0" 
                                           max="<?php echo htmlspecialchars($totalCopies); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Cover Image & Ebook File Column -->
                        <div class="col-md-4">
                            <h5 class="mb-3">Cover & File</h5>
                            
                            <div class="mb-3">
                                <label for="cover_image" class="form-label">Cover Image</label>
                                <input type="file" class="form-control" id="cover_image" name="cover_image" accept="image/*" onchange="previewImage(this);">
                                <div class="form-text">Upload new image to change (max 2MB)</div>
                                <div class="mt-2">
                                    <img id="imagePreview" src="<?php echo !empty($existingCoverImage) ? '../' . $existingCoverImage : '../assets/images/default-book-cover.svg'; ?>" 
                                         class="preview-image" alt="Cover preview">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="ebook_file" class="form-label">Ebook File</label>
                                <input type="file" class="form-control" id="ebook_file" name="ebook_file" accept=".pdf,.epub,.mobi,.txt">
                                <div class="form-text">Upload new file to change (max 10MB)</div>
                                <?php if (!empty($existingFilePath)): ?>
                                    <div class="mt-2">
                                        <p><small>Current file: <a href="<?php echo '../' . $existingFilePath; ?>" target="_blank"><?php echo basename($existingFilePath); ?></a></small></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Update Book
                        </button>
                        <a href="manage_books.php" class="btn btn-secondary">
                            <i class="fas fa-times me-1"></i> Cancel
                        </a>
                    </div>
                </form>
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
    
    <!-- Custom JS -->
    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
