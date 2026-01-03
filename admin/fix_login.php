<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Admin Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            line-height: 1.6;
        }
        .result {
            background-color: #f0f0f0;
            border: 1px solid #ddd;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .success {
            color: green;
            font-weight: bold;
        }
        .error {
            color: red;
            font-weight: bold;
        }
        .info {
            margin-top: 20px;
            padding: 15px;
            background-color: #e6f7ff;
            border: 1px solid #91d5ff;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <h1>Digital Library - Fix Admin Login</h1>
    
    <div class="result">
        <?php
        // Include database connection
        require_once "../includes/db.php";
        
        // Check if the admins table exists
        $tableCheckQuery = $conn->query("SHOW TABLES LIKE 'admins'");
        if ($tableCheckQuery->num_rows == 0) {
            echo "<div class='error'>Error: The 'admins' table does not exist in the database.</div>";
            exit;
        }
        
        // Check if admin user exists
        $checkAdminQuery = "SELECT * FROM admins WHERE username = 'admin'";
        $result = $conn->query($checkAdminQuery);
        
        if ($result->num_rows == 0) {
            // Admin doesn't exist, create it
            $username = "admin";
            $password = "admin123";
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $email = "admin@digitallibrary.com";
            $full_name = "System Administrator";
            $role = "super_admin";
            
            $sql = "INSERT INTO admins (username, password, email, full_name, role) 
                    VALUES (?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssss", $username, $hashed_password, $email, $full_name, $role);
            
            if ($stmt->execute()) {
                echo "<div class='success'>Admin user created successfully!</div>";
                echo "<p>Username: <strong>admin</strong><br>";
                echo "Password: <strong>admin123</strong></p>";
                echo "<p>You can now <a href='../login.php'>login as admin</a>.</p>";
            } else {
                echo "<div class='error'>Error creating admin user: " . $conn->error . "</div>";
            }
            
            $stmt->close();
        } else {
            // Admin exists, update password
            $admin = $result->fetch_assoc();
            echo "<h3>Current Admin Details:</h3>";
            echo "<p>Username: <strong>" . $admin['username'] . "</strong><br>";
            echo "Email: " . $admin['email'] . "<br>";
            echo "Role: " . $admin['role'] . "</p>";
            
            // Test current password
            $testPassword = "admin123";
            if (password_verify($testPassword, $admin['password'])) {
                echo "<div class='success'>The current password hash works correctly with 'admin123'.</div>";
                echo "<p>You should be able to <a href='../login.php'>login as admin</a> now.</p>";
            } else {
                // Update password
                $password = "admin123";
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $sql = "UPDATE admins SET password = ? WHERE username = 'admin'";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $hashed_password);
                
                if ($stmt->execute()) {
                    echo "<div class='success'>Admin password updated successfully!</div>";
                    echo "<p>Username: <strong>admin</strong><br>";
                    echo "Password: <strong>admin123</strong></p>";
                    echo "<p>You can now <a href='../login.php'>login as admin</a>.</p>";
                } else {
                    echo "<div class='error'>Error updating password: " . $conn->error . "</div>";
                }
                
                $stmt->close();
            }
        }
        
        $conn->close();
        ?>
    </div>
    
    <div class="info">
        <h3>Admin Login Information</h3>
        <p>After running this script, you can login with:</p>
        <ul>
            <li><strong>Username:</strong> admin</li>
            <li><strong>Password:</strong> admin123</li>
        </ul>
        <p>Make sure to select "Admin" as the user type on the login page.</p>    </div>
    
    <p><a href="../index.php">Return to Homepage</a></p>
</body>
</html>
