<?php
// Start session
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: user/dashboard.php");
    exit();
} elseif (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit();
}

// Include database connection
require_once "includes/db.php";
require_once "includes/auth.php";

$error = "";
$username = "";

// Process login form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    $userType = sanitizeInput($_POST['user_type']);
    
    // Validate input
    if (empty($username) || empty($password)) {
        $error = "Username and password are required.";
    } else {
        if ($userType == "user") {
            // User login
            $sql = "SELECT user_id, username, password, status FROM users WHERE username = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $row = $result->fetch_assoc();
                
                if ($row['status'] == 'suspended') {
                    $error = "Your account has been suspended. Please contact the library administrator.";
                } elseif ($row['status'] == 'inactive') {
                    $error = "Your account is inactive. Please contact the library administrator.";
                } elseif (password_verify($password, $row['password'])) {
                    // Password is correct, set session
                    $_SESSION['user_id'] = $row['user_id'];
                    $_SESSION['username'] = $row['username'];
                    
                    // Update last login time
                    $updateSql = "UPDATE users SET last_login = NOW() WHERE user_id = ?";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->bind_param("i", $row['user_id']);
                    $updateStmt->execute();
                    
                    // Redirect to user dashboard
                    header("Location: user/dashboard.php");
                    exit();
                } else {
                    $error = "Invalid password.";
                }
            } else {
                $error = "Username not found.";
            }
        } else {
            // Admin login
            $sql = "SELECT admin_id, username, password, role FROM admins WHERE username = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $row = $result->fetch_assoc();
                
                if (password_verify($password, $row['password'])) {
                    // Password is correct, set session
                    $_SESSION['admin_id'] = $row['admin_id'];
                    $_SESSION['admin_username'] = $row['username'];
                    $_SESSION['admin_role'] = $row['role'];
                    
                    // Update last login time
                    $updateSql = "UPDATE admins SET last_login = NOW() WHERE admin_id = ?";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->bind_param("i", $row['admin_id']);
                    $updateStmt->execute();                    // Redirect to admin dashboard
                    header("Location: admin/dashboard.php");
                    exit();
                } else {
                    $error = "Invalid password.";
                }
            } else {
                $error = "Admin username not found.";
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
    <title>Login - Digital Library</title>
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
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <a href="login.php" class="btn btn-light me-2">Login</a>
                    <a href="register.php" class="btn btn-primary">Register</a>
                </div>
            </div>
        </div>
    </nav>    <!-- Login Form -->
    <div class="container py-5">
        <h1 class="text-center mb-5">User Login</h1>
        
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                          <div class="nav nav-tabs mb-4" id="loginTabs" role="tablist">
                            <div class="nav-item flex-fill" role="presentation">
                                <button class="nav-link active w-100" id="user-login-tab" data-bs-toggle="tab" 
                                    data-bs-target="#user-login-tab-pane" type="button" role="tab" 
                                    aria-controls="user-login-tab-pane" aria-selected="true">User Login</button>
                            </div>
                            <div class="nav-item flex-fill" role="presentation">
                                <button class="nav-link w-100" id="admin-login-tab" data-bs-toggle="tab" 
                                    data-bs-target="#admin-login-tab-pane" type="button" role="tab" 
                                    aria-controls="admin-login-tab-pane" aria-selected="false">Admin Login</button>
                            </div>
                        </div>
                        
                        <div class="tab-content" id="loginTabsContent">
                            <div class="tab-pane fade show active" id="user-login-tab-pane" role="tabpanel" aria-labelledby="user-login-tab" tabindex="0">                                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                                    <input type="hidden" name="user_type" value="user">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username</label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                            value="<?php echo $username; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                    
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="rememberMe" name="remember_me">
                                        <label class="form-check-label" for="rememberMe">Remember me</label>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">Login</button>
                                    </div>
                                    
                                    <div class="text-center mt-3">
                                        <p class="mb-1">Don't have an account? <a href="register.php" class="text-primary">Register here</a></p>
                                        <p><a href="#" class="text-primary">Forgot your password?</a></p>
                                    </div>
                                </form>
                            </div>
                            
                            <div class="tab-pane fade" id="admin-login-tab-pane" role="tabpanel" aria-labelledby="admin-login-tab" tabindex="0">                                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                                    <input type="hidden" name="user_type" value="admin">
                                    <div class="mb-3">
                                        <label for="admin_username" class="form-label">Username</label>
                                        <input type="text" class="form-control" id="admin_username" name="username" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="admin_password" class="form-label">Password</label>
                                        <input type="password" class="form-control" id="admin_password" name="password" required>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">Login</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>    <!-- Footer -->
    <footer class="text-center py-4 mt-auto">
        <div class="container">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> Digital Library System. All rights reserved.</p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/scripts.js"></script>
</body>
</html>
