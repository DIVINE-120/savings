<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require '../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

include '../config/db.php';

if (isset($_GET['id'])) {
    $loan_id = $_GET['id'];
    $admin_id = $_SESSION['user_id'];

    // Get member email and name
    $stmt = $conn->prepare("SELECT users.email, users.fullname 
                            FROM loan_applications 
                            JOIN users ON loan_applications.user_id = users.id 
                            WHERE loan_applications.id = ?");
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $stmt->bind_result($member_email, $member_name);
    if (!$stmt->fetch()) {
        $_SESSION['error'] = "Loan not found.";
        $stmt->close();
        header("Location: loan_requests.php");
        exit();
    }
    $stmt->close();

    // Reject the loan with prepared statement
    $rejection_reason = "Rejected by admin ID: $admin_id";
    $update = $conn->prepare("UPDATE loan_applications 
                              SET status = 'rejected', 
                                  rejection_reason = ?, 
                                  reviewed_at = NOW() 
                              WHERE id = ?");
    $update->bind_param("si", $rejection_reason, $loan_id);

    if ($update->execute()) {
        $_SESSION['success'] = "Loan rejected.";

        // Send email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'bydivine45@gmail.com';
            $mail->Password = 'lmpvnlxycbvmxwqn'; // app password
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('bydivine45@gmail.com', 'Contribution System');
            $mail->addAddress($member_email, $member_name);

            $mail->isHTML(true);
            $mail->Subject = 'Loan Application Rejected';
            $mail->Body = "Dear $member_name,<br><br>Your loan application has been <strong>rejected</strong> by the admin.<br><br>Thank you.";

            $mail->send();
        } catch (Exception $e) {
            $_SESSION['error'] = "Loan rejected, but email not sent. Mailer Error: {$mail->ErrorInfo}";
        }
    } else {
        $_SESSION['error'] = "Failed to reject loan.";
    }
    $update->close();
}

header("Location: loan_requests.php");
exit();
