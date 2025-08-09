<?php
require 'includes/db_connect.php';

if (!isset($_GET['email']) || !isset($_GET['token'])) {
    echo "Missing verification parameters.";
    exit();
}

$email = $_GET['email'];
$token = $_GET['token'];

// Find user with matching email and token
$stmt = $conn->prepare("SELECT id, is_verified FROM users WHERE email = ? AND verification_token = ?");
$stmt->bind_param("ss", $email, $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if ($user['is_verified'] == 0) {
        // Update user to verified
        $update = $conn->prepare("UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?");
        $update->bind_param("i", $user['id']);
        $update->execute();

        echo "Your email has been verified! You can now <a href='login.php'>login</a>.";
    } else {
        echo "Your email is already verified. You can <a href='login.php'>login</a>.";
    }
} else {
    echo "Invalid or expired verification link.";
}
?>
