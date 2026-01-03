<?php
// filepath: c:\xampp\htdocs\digital_library\user\returns.php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require user login (will redirect if not logged in)
requireLogin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Get user information
$userId = $_SESSION['user_id'];

// Get all borrowed books that haven't been returned yet
$borrowedBooksQuery = "SELECT br.*, e.title, e.author, e.cover_image, e.book_id 
                      FROM borrow_records br 
                      JOIN ebooks e ON br.book_id = e.book_id 
                      WHERE br.user_id = ? AND (br.status = 'borrowed' OR br.status = 'overdue')
                      ORDER BY br.due_date ASC";
$borrowedBooksStmt = $conn->prepare($borrowedBooksQuery);
$borrowedBooksStmt->bind_param("i", $userId);
$borrowedBooksStmt->execute();
$borrowedBooksResult = $borrowedBooksStmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Books - Digital Library</title>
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
                        <a class="nav-link" href="borrowed.php">
                            <i class="fas fa-book-reader me-1"></i> Borrowed Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="returns.php">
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
        <h2 class="mb-4">Return Books</h2>
        
        <!-- Return Books -->
        <div class="card shadow-sm">
            <div class="card-body">
                <?php if ($borrowedBooksResult->num_rows > 0): ?>
                    <div class="alert alert-info" role="alert">
                        <i class="fas fa-info-circle me-2"></i> Select the books you want to return and click the "Return Selected Books" button.
                    </div>
                    
                    <form method="post" action="process_return.php">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="selectAll">
                                                <label class="form-check-label" for="selectAll">
                                                    Select All
                                                </label>
                                            </div>
                                        </th>
                                        <th>Book</th>
                                        <th>Title</th>
                                        <th>Borrowed Date</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($book = $borrowedBooksResult->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div class="form-check">
                                                    <input class="form-check-input book-select" type="checkbox" name="return_ids[]" value="<?php echo $book['borrow_id']; ?>" id="book-<?php echo $book['borrow_id']; ?>">
                                                    <label class="form-check-label" for="book-<?php echo $book['borrow_id']; ?>"></label>
                                                </div>
                                            </td>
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
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-3">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-undo me-1"></i> Return Selected Books
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info" role="alert">
                        <i class="fas fa-info-circle me-2"></i> You don't have any books to return.
                        <a href="../browse.php" class="alert-link">Browse our collection</a> to borrow books.
                    </div>
                <?php endif; ?>
            </div>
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
    
    <script>
        // Handle "Select All" checkbox
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.book-select');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
        
        // Update "Select All" checkbox based on individual selections
        document.querySelectorAll('.book-select').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const allCheckboxes = document.querySelectorAll('.book-select');
                const checkedCheckboxes = document.querySelectorAll('.book-select:checked');
                document.getElementById('selectAll').checked = allCheckboxes.length === checkedCheckboxes.length;
            });
        });
    </script>
</body>
</html>
