<?php
// Include database connection
require_once "includes/db.php";

// Check admin record
$result = $conn->query('SELECT * FROM admins WHERE username="admin"');
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "Admin record found:\n";
    print_r($row);
    
    $password = "admin123";
    echo "\nTesting password 'admin123' with password_verify:\n";
    if (password_verify($password, $row['password'])) {
        echo "Password is correct!\n";
    } else {
        echo "Password is incorrect!\n";
        echo "Stored hash: " . $row['password'] . "\n";
        
        // Generate a new hash for admin123 to see what it should be
        echo "New hash for 'admin123': " . password_hash("admin123", PASSWORD_DEFAULT) . "\n";
    }
} else {
    echo "No admin user found in the database.";
}
?>
