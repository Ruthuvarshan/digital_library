<?php
// Include database connection
require_once "includes/db.php";

// Check if admin exists
$check_sql = "SELECT * FROM admins WHERE username = 'admin'";
$result = $conn->query($check_sql);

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
        echo "Admin user created successfully!<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
    } else {
        echo "Error creating admin user: " . $conn->error;
    }
    
    $stmt->close();
} else {
    // Admin exists, update password
    $password = "admin123";
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $sql = "UPDATE admins SET password = ? WHERE username = 'admin'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $hashed_password);
    
    if ($stmt->execute()) {
        echo "Admin password updated successfully!<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
    } else {
        echo "Error updating password: " . $conn->error;
    }
    
    $stmt->close();
}

$conn->close();
?>
