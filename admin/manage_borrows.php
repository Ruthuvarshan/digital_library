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

// Process return book action
if (isset($_POST['action']) && $_POST['action'] == 'return' && isset($_POST['borrow_id'])) {
    $borrowId = $_POST['borrow_id'];
    
    // Update borrow record
    $returnQuery = "UPDATE borrow_records SET status = 'returned', return_date = NOW() WHERE borrow_id = ?";
    $returnStmt = $conn->prepare($returnQuery);
    $returnStmt->bind_param("i", $borrowId);
    
    // Also update book status
    if ($returnStmt->execute()) {
        // Get the book ID from the borrow record
        $bookQuery = "SELECT book_id FROM borrow_records WHERE borrow_id = ?";
        $bookStmt = $conn->prepare($bookQuery);
        $bookStmt->bind_param("i", $borrowId);
        $bookStmt->execute();
        $result = $bookStmt->get_result();
        
        if ($book = $result->fetch_assoc()) {
            // Update book status to available
            $updateBookQuery = "UPDATE ebooks SET status = 'available' WHERE book_id = ?";
            $updateBookStmt = $conn->prepare($updateBookQuery);
            $updateBookStmt->bind_param("i", $book['book_id']);
            $updateBookStmt->execute();
            
            $successMsg = "Book returned successfully.";
        }
    } else {
        $errorMsg = "Error processing return: " . $conn->error;
    }
}

// Get filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$fromDate = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$toDate = isset($_GET['to_date']) ? $_GET['to_date'] : '';
$showOverdue = isset($_GET['show_overdue']);

// Count currently borrowed books
$borrowedCountQuery = "SELECT COUNT(*) as total FROM borrow_records WHERE status = 'borrowed'";
$borrowedResult = $conn->query($borrowedCountQuery);
$borrowedCount = $borrowedResult->fetch_assoc()['total'];

// Count overdue books
$overdueCountQuery = "SELECT COUNT(*) as total FROM borrow_records WHERE (status = 'borrowed' AND due_date < CURDATE())";
$overdueResult = $conn->query($overdueCountQuery);
$overdueCount = $overdueResult->fetch_assoc()['total'];

// Count returns today
$todayReturnsQuery = "SELECT COUNT(*) as total FROM borrow_records WHERE status = 'returned' AND DATE(return_date) = CURDATE()";
$todayReturnsResult = $conn->query($todayReturnsQuery);
$todayReturns = $todayReturnsResult->fetch_assoc()['total'];

// Build the query based on filters
$borrowsQuery = "SELECT br.*, e.title as book_title, e.author, e.cover_image, 
                 u.username, u.full_name 
                 FROM borrow_records br 
                 JOIN ebooks e ON br.book_id = e.book_id 
                 JOIN users u ON br.user_id = u.user_id 
                 WHERE 1=1";

// Add status filter
if (!empty($status)) {
    if ($status == 'overdue') {
        $borrowsQuery .= " AND ((br.status = 'borrowed' AND br.due_date < CURDATE()) OR br.status = 'overdue')";
    } else {
        $borrowsQuery .= " AND br.status = ?";
    }
}

// Add search filter
if (!empty($search)) {
    $borrowsQuery .= " AND (e.title LIKE ? OR u.username LIKE ? OR u.full_name LIKE ?)";
}

// Add date filters
if (!empty($fromDate)) {
    $borrowsQuery .= " AND br.borrow_date >= ?";
}

if (!empty($toDate)) {
    $borrowsQuery .= " AND br.borrow_date <= ?";
}

// Add overdue filter
if ($showOverdue) {
    $borrowsQuery .= " AND ((br.status = 'borrowed' AND br.due_date < CURDATE()) OR br.status = 'overdue')";
}

// Order by most recent first
$borrowsQuery .= " ORDER BY br.borrow_date DESC";

// Prepare and execute query
$stmt = $conn->prepare($borrowsQuery);

// Bind parameters based on filters
if (!empty($status) && $status != 'overdue') {
    if (!empty($search) && !empty($fromDate) && !empty($toDate)) {
        $searchTerm = "%{$search}%";
        $stmt->bind_param("sssss", $status, $searchTerm, $searchTerm, $searchTerm, $fromDate, $toDate);
    } elseif (!empty($search) && !empty($fromDate)) {
        $searchTerm = "%{$search}%";
        $stmt->bind_param("ssss", $status, $searchTerm, $searchTerm, $searchTerm, $fromDate);
    } elseif (!empty($search) && !empty($toDate)) {
        $searchTerm = "%{$search}%";
        $stmt->bind_param("ssss", $status, $searchTerm, $searchTerm, $searchTerm, $toDate);
    } elseif (!empty($fromDate) && !empty($toDate)) {
        $stmt->bind_param("sss", $status, $fromDate, $toDate);
    } elseif (!empty($search)) {
        $searchTerm = "%{$search}%";
        $stmt->bind_param("ssss", $status, $searchTerm, $searchTerm, $searchTerm);
    } elseif (!empty($fromDate)) {
        $stmt->bind_param("ss", $status, $fromDate);
    } elseif (!empty($toDate)) {
        $stmt->bind_param("ss", $status, $toDate);
    } else {
        $stmt->bind_param("s", $status);
    }
} else {
    if (!empty($search) && !empty($fromDate) && !empty($toDate)) {
        $searchTerm = "%{$search}%";
        $stmt->bind_param("ssss", $searchTerm, $searchTerm, $searchTerm, $fromDate, $toDate);
    } elseif (!empty($search) && !empty($fromDate)) {
        $searchTerm = "%{$search}%";
        $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm, $fromDate);
    } elseif (!empty($search) && !empty($toDate)) {
        $searchTerm = "%{$search}%";
        $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm, $toDate);
    } elseif (!empty($fromDate) && !empty($toDate)) {
        $stmt->bind_param("ss", $fromDate, $toDate);
    } elseif (!empty($search)) {
        $searchTerm = "%{$search}%";
        $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
    } elseif (!empty($fromDate)) {
        $stmt->bind_param("s", $fromDate);
    } elseif (!empty($toDate)) {
        $stmt->bind_param("s", $toDate);
    }
}

$stmt->execute();
$borrowsResult = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Borrows - Digital Library Admin</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/styles.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0d6efd;
            --light-bg: #f8f9fa;
            --border-radius: 0.375rem;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #212529;
        }
        
        .navbar {
            background-color: var(--primary-color) !important;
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
            border-radius: var(--border-radius);
        }
        
        .main-content {
            padding: 2rem 0;
        }
        
        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        
        /* Stats cards */
        .stats-card {
            height: 100%;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            color: white;
            display: flex;
            align-items: center;
        }
        
        .stats-borrowed {
            background-color: #00BCD4;
        }
        
        .stats-overdue {
            background-color: #757575;
        }
        
        .stats-returned {
            background-color: #2E7D32;
        }
        
        .stats-icon {
            font-size: 2rem;
            opacity: 0.8;
            margin-right: 1rem;
            background-color: rgba(255,255,255,0.2);
            height: 3.5rem;
            width: 3.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            line-height: 1;
        }
        
        .stats-label {
            margin: 0;
            opacity: 0.9;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }
        
        /* Form controls */
        .form-label {
            font-weight: 500;
            color: #495057;
        }
        
        .form-control, .form-select {
            border-radius: var(--border-radius);
            border: 1px solid #ced4da;
            padding: 0.5rem 0.75rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        
        /* Toggle Switch Styles */
        .toggle-container {
            display: flex;
            align-items: center;
            margin-top: 2rem;
        }
        
        .toggle-label {
            margin-left: 10px;
            margin-bottom: 0;
            color: #6c757d;
            font-weight: 500;
            cursor: pointer;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: #dc3545;
        }
        
        input:focus + .slider {
            box-shadow: 0 0 1px #dc3545;
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        
        /* Button styles */
        .btn {
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
        }
        
        .btn-outline-primary, .btn-outline-secondary {
            border-width: 2px;
        }
        
        /* Table styles */
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            font-weight: 600;
            color: #495057;
            border-top: none;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        .badge {
            padding: 0.5em 0.75em;
            font-weight: 500;
        }
        
        .badge.overdue {
            background-color: #dc3545;
        }
        
        .badge.borrowed {
            background-color: #0dcaf0;
        }
        
        .badge.returned {
            background-color: #198754;
        }
        
        .book-cover {
            width: 60px;
            height: 85px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .action-icons a, .action-icons button {
            color: #6c757d;
            text-decoration: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.25rem;
            margin: 0 0.25rem;
            font-size: 1rem;
        }
        
        .action-icons .return-btn:hover {
            color: #198754;
        }
        
        .action-icons .view-btn:hover {
            color: #0d6efd;
        }
        
        /* Header page title */
        .page-header {
            margin-bottom: 1.5rem;
        }
        
        .page-header h1 {
            font-weight: 700;
            margin-bottom: 0.25rem;
            font-size: 1.75rem;
        }
        
        .page-header p {
            color: #6c757d;
            margin-bottom: 0;
        }
        
        /* Filter buttons */
        .filter-buttons {
            display: flex;
            gap: 0.5rem;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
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
                        <a class="nav-link" href="manage_books.php">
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
                        <a class="nav-link active" href="manage_borrows.php">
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
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container main-content">
        <div class="d-flex justify-content-between align-items-center page-header">
            <div>
                <h1>Manage Borrows</h1>
                <p>Track and manage book borrowing and returns.</p>
            </div>
            <div>
                <a href="manage_books.php" class="btn btn-outline-primary me-2">
                    <i class="fas fa-book me-1"></i> Manage Books
                </a>
                <a href="manage_users.php" class="btn btn-outline-secondary">
                    <i class="fas fa-users me-1"></i> Manage Users
                </a>
            </div>
        </div>
        
        <!-- Display error or success message if any -->
        <?php if (isset($errorMsg)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $errorMsg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($successMsg)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $successMsg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card stats-borrowed">
                    <div class="stats-icon">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <div>
                        <h2 class="stats-number"><?php echo $borrowedCount; ?></h2>
                        <p class="stats-label">Currently Borrowed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card stats-overdue">
                    <div class="stats-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <div>
                        <h2 class="stats-number"><?php echo $overdueCount; ?></h2>
                        <p class="stats-label">Overdue</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card stats-returned">
                    <div class="stats-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div>
                        <h2 class="stats-number"><?php echo $todayReturns; ?></h2>
                        <p class="stats-label">Returned Today</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card">
            <div class="card-body">
                <form method="get" action="manage_borrows.php">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="searchInput" class="form-label">Search</label>
                            <input type="text" class="form-control" id="searchInput" name="search" 
                                   placeholder="Search by book title, username or full name" 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="statusSelect" class="form-label">Status</label>
                            <select class="form-select" id="statusSelect" name="status">
                                <option value="" <?php echo empty($status) ? 'selected' : ''; ?>>All</option>
                                <option value="borrowed" <?php echo $status === 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                                <option value="returned" <?php echo $status === 'returned' ? 'selected' : ''; ?>>Returned</option>
                                <option value="overdue" <?php echo $status === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="fromDate" class="form-label">From Date</label>
                            <input type="date" class="form-control" id="fromDate" name="from_date" value="<?php echo $fromDate; ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="toDate" class="form-label">To Date</label>
                            <input type="date" class="form-control" id="toDate" name="to_date" value="<?php echo $toDate; ?>">
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="toggle-container">
                                <label class="switch">
                                    <input type="checkbox" name="show_overdue" id="overdueToggle" <?php echo $showOverdue ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                                <label for="overdueToggle" class="toggle-label">
                                    <i class="fas fa-exclamation-circle me-1"></i> Show only overdue
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="filter-buttons d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Apply Filters
                                </button>
                                <a href="manage_borrows.php" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i> Reset
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Borrowing Records Table -->
        <div class="card mt-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>User</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Return Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($borrowsResult && $borrowsResult->num_rows > 0): ?>
                                <?php while ($borrow = $borrowsResult->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo !empty($borrow['cover_image']) ? '../' . $borrow['cover_image'] : '../assets/images/default-book-cover.svg'; ?>" alt="Book cover" class="me-3 book-cover">
                                                <div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($borrow['book_title']); ?></div>
                                                    <div class="text-muted small"><?php echo htmlspecialchars($borrow['author']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($borrow['username']); ?></div>
                                            <div class="text-muted small"><?php echo htmlspecialchars($borrow['full_name']); ?></div>
                                        </td>
                                        <td><?php echo date('Y-m-d', strtotime($borrow['borrow_date'])); ?></td>
                                        <td>
                                            <?php 
                                                echo date('Y-m-d', strtotime($borrow['due_date'])); 
                                                // Check if overdue
                                                if ($borrow['status'] === 'borrowed' && strtotime($borrow['due_date']) < time()) {
                                                    $daysOverdue = floor((time() - strtotime($borrow['due_date'])) / (60 * 60 * 24));
                                                    echo '<div class="text-danger small">' . $daysOverdue . ' day(s) overdue</div>';
                                                }
                                            ?>
                                        </td>
                                        <td>
                                            <?php echo $borrow['return_date'] ? date('Y-m-d', strtotime($borrow['return_date'])) : '-'; ?>
                                        </td>
                                        <td>
                                            <?php
                                                $badgeClass = '';
                                                $statusText = $borrow['status'];
                                                
                                                if ($statusText === 'borrowed' && strtotime($borrow['due_date']) < time()) {
                                                    $badgeClass = 'overdue';
                                                    $statusText = 'Overdue';
                                                } elseif ($statusText === 'borrowed') {
                                                    $badgeClass = 'borrowed';
                                                    $statusText = 'Borrowed';
                                                } elseif ($statusText === 'returned') {
                                                    $badgeClass = 'returned';
                                                    $statusText = 'Returned';
                                                }
                                                
                                                echo '<span class="badge ' . $badgeClass . '">' . $statusText . '</span>';
                                            ?>
                                        </td>
                                        <td class="action-icons">
                                            <a href="view_borrow.php?id=<?php echo $borrow['borrow_id']; ?>" class="view-btn" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($borrow['status'] === 'borrowed'): ?>
                                                <button type="button" class="return-btn" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#returnBookModal"
                                                        data-id="<?php echo $borrow['borrow_id']; ?>"
                                                        data-title="<?php echo htmlspecialchars($borrow['book_title']); ?>"
                                                        data-user="<?php echo htmlspecialchars($borrow['username']); ?>"
                                                        title="Process Return">
                                                    <i class="fas fa-undo-alt"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <div class="d-flex flex-column align-items-center">
                                            <i class="fas fa-book-reader fa-3x text-muted mb-3"></i>
                                            <p class="text-muted mb-0">No borrow records found.</p>
                                            <?php if (!empty($search) || !empty($status) || !empty($fromDate) || !empty($toDate) || $showOverdue): ?>
                                                <p class="text-muted">Try adjusting your search filters.</p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Return Book Modal -->
    <div class="modal fade" id="returnBookModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Process Book Return</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="manage_borrows.php">
                    <div class="modal-body">
                        <p>Are you sure you want to process the return of <strong id="returnBookTitle"></strong> borrowed by <strong id="returnUserName"></strong>?</p>
                        <input type="hidden" name="action" value="return">
                        <input type="hidden" name="borrow_id" id="returnBorrowId">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Process Return</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Return Book Modal - Pass data to modal when opened
        document.addEventListener('DOMContentLoaded', function() {
            const returnBookModal = document.getElementById('returnBookModal');
            if (returnBookModal) {
                returnBookModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const borrowId = button.getAttribute('data-id');
                    const bookTitle = button.getAttribute('data-title');
                    const userName = button.getAttribute('data-user');
                    
                    document.getElementById('returnBorrowId').value = borrowId;
                    document.getElementById('returnBookTitle').textContent = bookTitle;
                    document.getElementById('returnUserName').textContent = userName;
                });
            }
            
            // Handle overdue toggle
            const overdueToggle = document.getElementById('overdueToggle');
            if (overdueToggle) {
                overdueToggle.addEventListener('change', function() {
                    this.closest('form').submit();
                });
            }
        });
    </script>
</body>
</html>
