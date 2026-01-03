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

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // Redirect to manage users page if no ID provided
    header("Location: manage_users.php");
    exit();
}

$userId = intval($_GET['id']);

// Get user information
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

// Check if user exists
if ($result->num_rows == 0) {
    // User not found, redirect to manage users page
    header("Location: manage_users.php");
    exit();
}

$user = $result->fetch_assoc();

// Get user borrow history
$stmt = $conn->prepare("
    SELECT b.*, books.title, books.author 
    FROM borrows b 
    JOIN books ON b.book_id = books.book_id 
    WHERE b.user_id = ? 
    ORDER BY b.borrow_date DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$borrowHistory = $stmt->get_result();

// Count user's active borrows
$stmt = $conn->prepare("
    SELECT COUNT(*) as active_borrows 
    FROM borrows 
    WHERE user_id = ? AND return_date IS NULL
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$activeBorrowsResult = $stmt->get_result();
$activeBorrows = $activeBorrowsResult->fetch_assoc()['active_borrows'];

// Calculate user's account age
$registrationDate = new DateTime($user['registration_date']);
$currentDate = new DateTime();
$accountAge = $registrationDate->diff($currentDate);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View User - Digital Library Admin</title>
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
        .user-detail-card {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .user-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background-color: #cfe2ff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 3rem;
            color: #0d6efd;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .status-active {
            background-color: #e6f7f0;
            color: #0c7046;
        }
        .status-inactive {
            background-color: #f8f9fa;
            color: #6c757d;
        }
        .status-suspended {
            background-color: #f8d7da;
            color: #721c24;
        }
        .user-stats {
            background-color: #fff;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .stat-card {
            text-align: center;
            padding: 15px;
        }
        .stat-card .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #0d6efd;
        }
        .stat-card .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-card .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .borrow-history-table th {
            background-color: #f8f9fa;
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
                        <a class="nav-link" href="manage_books.php">
                            <i class="fas fa-book me-1"></i> Manage Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="manage_users.php">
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
    </nav>

    <!-- Main Content -->
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1>User Details</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="manage_users.php">Manage Users</a></li>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($user['username']); ?></li>
                    </ol>
                </nav>
            </div>
            <div>
                <a href="edit_user.php?id=<?php echo $user['user_id']; ?>" class="btn btn-primary me-2">
                    <i class="fas fa-edit me-1"></i> Edit User
                </a>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                    <i class="fas fa-trash me-1"></i> Delete User
                </button>
            </div>
        </div>

        <div class="row">
            <!-- User Profile Details -->
            <div class="col-lg-4">
                <div class="user-detail-card">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <h3 class="text-center mb-2"><?php echo htmlspecialchars($user['full_name']); ?></h3>
                    <div class="d-flex justify-content-center mb-3">
                        <?php if ($user['status'] == 'active'): ?>
                            <span class="status-badge status-active">Active</span>
                        <?php elseif ($user['status'] == 'inactive'): ?>
                            <span class="status-badge status-inactive">Inactive</span>
                        <?php else: ?>
                            <span class="status-badge status-suspended">Suspended</span>
                        <?php endif; ?>
                    </div>
                    <div class="list-group">
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Username</h6>
                                <span class="text-primary"><?php echo htmlspecialchars($user['username']); ?></span>
                            </div>
                        </div>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Email</h6>
                                <span><?php echo htmlspecialchars($user['email']); ?></span>
                            </div>
                        </div>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Registration Date</h6>
                                <span><?php echo date('M d, Y', strtotime($user['registration_date'])); ?></span>
                            </div>
                        </div>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Last Login</h6>
                                <span><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></span>
                            </div>
                        </div>
                        <?php if (isset($user['phone'])): ?>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Phone</h6>
                                <span><?php echo htmlspecialchars($user['phone']); ?></span>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (isset($user['address'])): ?>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Address</h6>
                                <span><?php echo htmlspecialchars($user['address']); ?></span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- User Stats -->
                <div class="user-stats">
                    <h4 class="mb-3">User Statistics</h4>
                    <div class="row">
                        <div class="col-6 stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="stat-value"><?php echo $activeBorrows; ?></div>
                            <div class="stat-label">Active Borrows</div>
                        </div>
                        <div class="col-6 stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-history"></i>
                            </div>
                            <div class="stat-value"><?php echo $borrowHistory->num_rows; ?></div>
                            <div class="stat-label">Total Borrows</div>
                        </div>
                        <div class="col-6 stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="stat-value"><?php echo $accountAge->y > 0 ? $accountAge->y . 'y' : ($accountAge->m > 0 ? $accountAge->m . 'm' : $accountAge->d . 'd'); ?></div>
                            <div class="stat-label">Account Age</div>
                        </div>
                        <div class="col-6 stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-sign-in-alt"></i>
                            </div>
                            <div class="stat-value"><?php echo $user['last_login'] ? date_diff(new DateTime($user['last_login']), new DateTime())->days : '-'; ?></div>
                            <div class="stat-label">Days Since Login</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Borrow History -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-light">
                        <h4 class="mb-0">Borrow History</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($borrowHistory->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover borrow-history-table">
                                    <thead>
                                        <tr>
                                            <th>Book</th>
                                            <th>Borrowed</th>
                                            <th>Due</th>
                                            <th>Returned</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php while ($borrow = $borrowHistory->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-book text-primary me-2"></i>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($borrow['title']); ?></div>
                                                        <div class="small text-muted"><?php echo htmlspecialchars($borrow['author']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($borrow['borrow_date'])); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($borrow['due_date'])); ?></td>
                                            <td>
                                                <?php echo $borrow['return_date'] ? date('M d, Y', strtotime($borrow['return_date'])) : '-'; ?>
                                            </td>
                                            <td>
                                                <?php if ($borrow['return_date']): ?>
                                                    <?php if (strtotime($borrow['return_date']) <= strtotime($borrow['due_date'])): ?>
                                                        <span class="badge bg-success">Returned on time</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning">Returned late</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <?php if (strtotime('now') > strtotime($borrow['due_date'])): ?>
                                                        <span class="badge bg-danger">Overdue</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-primary">Borrowed</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No borrow history</h5>
                                <p>This user has not borrowed any books yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete User Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this user?</p>
                    <p><strong><?php echo htmlspecialchars($user['username']); ?></strong> (<?php echo htmlspecialchars($user['full_name']); ?>)</p>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i> 
                        This action cannot be undone. All user data including borrow history will be permanently deleted.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="delete_user.php?id=<?php echo $user['user_id']; ?>" class="btn btn-danger">Delete User</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="py-3 mt-5 bg-light border-top">
        <div class="container-fluid">
            <div class="text-center">
                <p class="mb-0 text-muted">&copy; 2025 Digital Library. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/scripts.js"></script>
</body>
</html>
