<?php
// Include database connection
require_once "includes/db.php";

// New password
$password = "admin123";
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Update admin password
$sql = "UPDATE admins SET password = ? WHERE username = 'admin'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $hashed_password);

if ($stmt->execute()) {
    echo "Admin password updated successfully!<br>";
    echo "Username: admin<br>";
    echo "Password: admin123<br>";
    echo "New hash: $hashed_password";
} else {
    echo "Error updating password: " . $conn->error;
}

$stmt->close();
$conn->close();
?>
