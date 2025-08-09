<?php
session_start();
require 'includes/db_connect.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

function sendVerificationEmail($toEmail, $toName, $token) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'bydivine45@gmail.com';
        $mail->Password   = 'lmpvnlxycbvmxwqn';
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('bydivine45@gmail.com', 'Contribution and Loan Management System');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = "Resend: Please verify your email address";

        $base_url = "http://" . $_SERVER['HTTP_HOST'] . "/Online_contribution_savings";
        $verificationLink = $base_url . "/verify.php?email=" . urlencode($toEmail) . "&token=" . $token;

        $mail->Body = "
            <h3>Hello $toName,</h3>
            <p>You requested a new verification email. Please verify your email by clicking the link below:</p>
            <p><a href='$verificationLink'>Verify Email</a></p>
            <br><p>Regards,<br>Contribution and Loan Management System</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error (Resend): " . $mail->ErrorInfo);
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!$email) {
        $error = "Please enter your email.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } else {
        $stmt = $conn->prepare("SELECT fullname, is_verified, verification_token FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if ($user['is_verified'] == 1) {
                $error = "Your email is already verified. You can <a href='login.php'>login</a>.";
            } else {
                // Resend verification email
                $token = $user['verification_token'];
                if (!$token) {
                    // If token is missing, generate new one and update DB
                    $token = bin2hex(random_bytes(32));
                    $update = $conn->prepare("UPDATE users SET verification_token = ? WHERE email = ?");
                    $update->bind_param("ss", $token, $email);
                    $update->execute();
                }

                $sent = sendVerificationEmail($email, $user['fullname'], $token);
                if ($sent) {
                    $success = "Verification email has been resent. Please check your inbox.";
                } else {
                    $error = "Failed to send verification email. Please try again later.";
                }
            }
        } else {
            $error = "No account found with that email.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Resend Verification Email</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-header text-center">
                    <h4>Resend Verification Email</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php elseif (!empty($success)): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php endif; ?>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="email" class="form-label">Enter your registered email</label>
                            <input
                                type="email"
                                class="form-control"
                                id="email"
                                name="email"
                                required
                                value="<?= isset($email) ? htmlspecialchars($email) : '' ?>"
                            >
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Resend Email</button>
                    </form>
                    <div class="mt-3 text-center">
                        <a href="login.php">Back to Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
