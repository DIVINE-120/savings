<?php
require 'includes/db_connect.php';

$email = 'admin@example.com';
$plainPassword = 'admin123'; // your desired admin password
$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

$name = 'Admin';
$fullname = 'System Admin';
$phone = '0788000000';
$role = 'admin';

// Check if admin already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();

    $insert = $conn->prepare("INSERT INTO users (name, fullname, phone, email, password, role) VALUES (?, ?, ?, ?, ?, ?)");
    $insert->bind_param("ssssss", $name, $fullname, $phone, $email, $hashedPassword, $role);
    if ($insert->execute()) {
        echo "Admin user created successfully.";
    } else {
        echo "Error: " . $insert->error;
    }
    $insert->close();
} else {
    echo "Admin user already exists.";
}

$conn->close();
?>
