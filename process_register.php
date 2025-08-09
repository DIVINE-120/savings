<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'includes/db_connect.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// Send verification email function
function sendVerificationEmail($toEmail, $toName, $subject, $body) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'bydivine45@gmail.com';     // Your Gmail
        $mail->Password   = 'lmpvnlxycbvmxwqn';         // Your App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('bydivine45@gmail.com', 'Contribution and Loan Management System');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize inputs
    $fullname = trim($_POST['fullname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'member';

    // Validate inputs
    if (!$fullname || !$phone || !$email || !$password) {
        die("Please fill all required fields.");
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Invalid email address.");
    }
    if (!preg_match('/^\d{10}$/', $phone)) {
        die("Phone must be exactly 10 digits.");
    }
    $passwordPattern = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/";
    if (!preg_match($passwordPattern, $password)) {
        die("Password must be at least 8 characters long and include uppercase, lowercase, number, and symbol.");
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        die("Email already registered.");
    }
    $stmt->close();

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Generate verification token
    $token = bin2hex(random_bytes(32));

    // Insert user with token and unverified status
    $stmt = $conn->prepare("INSERT INTO users (fullname, phone, email, password, role, verification_token, is_verified) VALUES (?, ?, ?, ?, ?, ?, 0)");
    $stmt->bind_param("ssssss", $fullname, $phone, $email, $hashed_password, $role, $token);

    if ($stmt->execute()) {
        // Log token for debugging (optional)
        error_log("Verification token for $email is: $token");

        // Build verification link
        $base_url = "http://" . $_SERVER['HTTP_HOST'] . "/Online_contribution_savings";
        $verificationLink = $base_url . "/verify.php?email=" . urlencode($email) . "&token=" . $token;

        $subject = "Please verify your email address";
        $body = "
            <h3>Hello $fullname,</h3>
            <p>Thank you for registering. Please verify your email by clicking the link below:</p>
            <p><a href='$verificationLink'>Verify Email</a></p>
            <br><p>Regards,<br>Contribution and Loan Management System</p>
        ";

        $emailSent = sendVerificationEmail($email, $fullname, $subject, $body);

        // Redirect with status
        header("Location: register.php?success=1&email=" . ($emailSent ? "sent" : "fail"));
        exit();
    } else {
        die("Registration failed: " . $conn->error);
    }
} else {
    die("Invalid request method.");
}
