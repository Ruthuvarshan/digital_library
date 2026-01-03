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

// Process category operations
if (isset($_POST['action'])) {
    // Add new category
    if ($_POST['action'] == 'add' && !empty($_POST['category_name'])) {
        $name = trim($_POST['category_name']);
        $description = trim($_POST['category_description']);
        
        $insertQuery = "INSERT INTO categories (name, description) VALUES (?, ?)";
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("ss", $name, $description);
        
        if ($stmt->execute()) {
            $successMsg = "Category added successfully.";
        } else {
            $errorMsg = "Error adding category: " . $conn->error;
        }
    }
    
    // Edit category
    elseif ($_POST['action'] == 'edit' && !empty($_POST['category_id']) && !empty($_POST['category_name'])) {
        $categoryId = $_POST['category_id'];
        $name = trim($_POST['category_name']);
        $description = trim($_POST['category_description']);
        
        $updateQuery = "UPDATE categories SET name = ?, description = ? WHERE category_id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("ssi", $name, $description, $categoryId);
        
        if ($stmt->execute()) {
            $successMsg = "Category updated successfully.";
        } else {
            $errorMsg = "Error updating category: " . $conn->error;
        }
    }
    
    // Delete category
    elseif ($_POST['action'] == 'delete' && !empty($_POST['category_id'])) {
        $categoryId = $_POST['category_id'];
        
        // Check if category has any books
        $checkQuery = "SELECT COUNT(*) as book_count FROM ebooks WHERE category_id = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param("i", $categoryId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $bookCount = $result->fetch_assoc()['book_count'];
        
        if ($bookCount > 0) {
            $errorMsg = "Cannot delete category. It has {$bookCount} book(s) assigned to it.";
        } else {
            $deleteQuery = "DELETE FROM categories WHERE category_id = ?";
            $deleteStmt = $conn->prepare($deleteQuery);
            $deleteStmt->bind_param("i", $categoryId);
            
            if ($deleteStmt->execute()) {
                $successMsg = "Category deleted successfully.";
            } else {
                $errorMsg = "Error deleting category: " . $conn->error;
            }
        }
    }
}

// Initialize search parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Prepare query for categories
$categoriesQuery = "SELECT c.*, (SELECT COUNT(*) FROM ebooks WHERE category_id = c.category_id) as book_count 
                    FROM categories c";

// Add search condition if search parameter is provided
if (!empty($search)) {
    $searchTerm = "%{$search}%";
    $categoriesQuery .= " WHERE c.name LIKE ? OR c.description LIKE ?";
}

$categoriesQuery .= " ORDER BY c.name ASC";

// Prepare and execute query
$stmt = $conn->prepare($categoriesQuery);

if (!empty($search)) {
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
}

$stmt->execute();
$categoriesResult = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Digital Library Admin</title>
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
        .action-icons {
            white-space: nowrap;
        }
        .action-icons a, .action-icons button {
            color: inherit;
            text-decoration: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.25rem;
        }
        .action-icons .edit-btn:hover {
            color: #0d6efd;
        }
        .action-icons .delete-btn:hover {
            color: #dc3545;
        }
        .table th {
            vertical-align: middle;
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
                        <a class="nav-link active" href="manage_categories.php">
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
                <div class="ms-auto dropdown">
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
    </nav>

    <!-- Main Content -->
    <div class="container py-4">
        <h1 class="mb-4">Manage Categories</h1>
        <p class="text-muted mb-4">Add, edit or delete categories in the digital library system.</p>
        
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

        <!-- Add New Category Button -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                <i class="fas fa-plus-circle"></i> Add New Category
            </button>
        </div>

        <!-- Search Categories -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Search Categories</h5>
                <form method="get" action="manage_categories.php">
                    <div class="input-group mb-3">
                        <input type="text" class="form-control" placeholder="Search by name or description" 
                               name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i> Search
                        </button>
                        <?php if (!empty($search)): ?>
                            <a href="manage_categories.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Categories Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Books</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($categoriesResult->num_rows > 0): ?>
                                <?php while ($category = $categoriesResult->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $category['category_id']; ?></td>
                                        <td><?php echo htmlspecialchars($category['name']); ?></td>
                                        <td><?php echo htmlspecialchars($category['description']); ?></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo $category['book_count']; ?> books
                                            </span>
                                        </td>
                                        <td class="action-icons">
                                            <button type="button" class="edit-btn" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editCategoryModal"
                                                    data-id="<?php echo $category['category_id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($category['name']); ?>"
                                                    data-description="<?php echo htmlspecialchars($category['description']); ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="delete-btn" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#deleteCategoryModal"
                                                    data-id="<?php echo $category['category_id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($category['name']); ?>"
                                                    data-bookcount="<?php echo $category['book_count']; ?>">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4">
                                        <div class="d-flex flex-column align-items-center">
                                            <i class="fas fa-tag fa-3x text-muted mb-3"></i>
                                            <p class="text-muted mb-0">No categories found.</p>
                                            <?php if (!empty($search)): ?>
                                                <p class="text-muted">Try using different search terms.</p>
                                            <?php else: ?>
                                                <p class="text-muted">Start by adding a new category.</p>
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

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="manage_categories.php">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label for="categoryName" class="form-label">Category Name</label>
                            <input type="text" class="form-control" id="categoryName" name="category_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="categoryDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="categoryDescription" name="category_description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="manage_categories.php">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="category_id" id="editCategoryId">
                        <div class="mb-3">
                            <label for="editCategoryName" class="form-label">Category Name</label>
                            <input type="text" class="form-control" id="editCategoryName" name="category_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="editCategoryDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="editCategoryDescription" name="category_description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Category Modal -->
    <div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the category <strong id="deleteCategoryName"></strong>?</p>
                    <p id="deleteWarningText" class="text-danger d-none">Warning: This category has books assigned to it. You cannot delete it until all books are assigned to a different category.</p>
                </div>
                <form method="post" action="manage_categories.php">
                    <div class="modal-footer">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="category_id" id="deleteCategoryId">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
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
    <script>
        // Edit Category Modal - Pass data to modal when opened
        document.addEventListener('DOMContentLoaded', function() {
            const editCategoryModal = document.getElementById('editCategoryModal');
            if (editCategoryModal) {
                editCategoryModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const categoryId = button.getAttribute('data-id');
                    const categoryName = button.getAttribute('data-name');
                    const categoryDescription = button.getAttribute('data-description');
                    
                    document.getElementById('editCategoryId').value = categoryId;
                    document.getElementById('editCategoryName').value = categoryName;
                    document.getElementById('editCategoryDescription').value = categoryDescription;
                });
            }
            
            // Delete Category Modal - Pass data and handle warnings
            const deleteCategoryModal = document.getElementById('deleteCategoryModal');
            if (deleteCategoryModal) {
                deleteCategoryModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const categoryId = button.getAttribute('data-id');
                    const categoryName = button.getAttribute('data-name');
                    const bookCount = parseInt(button.getAttribute('data-bookcount'));
                    
                    document.getElementById('deleteCategoryId').value = categoryId;
                    document.getElementById('deleteCategoryName').textContent = categoryName;
                    
                    const warningText = document.getElementById('deleteWarningText');
                    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
                    
                    if (bookCount > 0) {
                        warningText.classList.remove('d-none');
                        confirmDeleteBtn.disabled = true;
                    } else {
                        warningText.classList.add('d-none');
                        confirmDeleteBtn.disabled = false;
                    }
                });
            }
        });
    </script>
</body>
</html>
