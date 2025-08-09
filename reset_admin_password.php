<?php
require 'includes/db_connect.php';

$newPasswordPlain = 'admin123'; // Set your desired new admin password here
$newPasswordHashed = password_hash($newPasswordPlain, PASSWORD_DEFAULT);

$email = 'admin@example.com';  // The admin email

$stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$stmt->bind_param("ss", $newPasswordHashed, $email);

if ($stmt->execute()) {
    echo "Admin password updated successfully to '$newPasswordPlain'. Please delete this file after use.";
} else {
    echo "Error updating password: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>


