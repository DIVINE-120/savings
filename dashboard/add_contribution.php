<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'accountant') {
    header("Location: ../login.php");
    exit();
}

include '../config/db.php';
require '../vendor/autoload.php'; // PHPMailer autoloader

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id']);
    $amount = floatval($_POST['amount']);
    $date_contributed = $_POST['date_contributed'];
    $added_by = $_SESSION['user_id'];

    // Insert the contribution into the database
    $stmt = $conn->prepare("INSERT INTO contributions (user_id, amount, date_contributed, status, added_by) VALUES (?, ?, ?, 'pending', ?)");
    $stmt->bind_param("idsi", $user_id, $amount, $date_contributed, $added_by);

    if ($stmt->execute()) {
        // Get member email and full name
        $user_stmt = $conn->prepare("SELECT fullname, email FROM users WHERE id = ?");
        $user_stmt->bind_param("i", $user_id);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();

        if ($user_result->num_rows > 0) {
            $user = $user_result->fetch_assoc();
            $member_email = $user['email'];
            $member_name = $user['fullname'];

            // Send email to member
            $mail = new PHPMailer(true);

            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'bydivine45@gmail.com'; // Your Gmail address
                $mail->Password   = 'lmpvnlxycbvmxwqn';     // Your Gmail App Password
                $mail->SMTPSecure = 'tls';
                $mail->Port       = 587;

                // Debug output
                $mail->SMTPDebug = 2;
                $mail->Debugoutput = function($str, $level) {
                    echo "Debug level $level; message: $str<br>";
                };

                // Recipients
                $mail->setFrom('bydivine45@gmail.com', 'Contribution and Loan management System');
                $mail->addAddress($member_email, $member_name);

                // Content
                $mail->isHTML(true);
                $mail->Subject = 'New Contribution Submitted';
                $mail->Body    = "
                    <h4>Hello {$member_name},</h4>
                    <p>Your contribution of <strong>{$amount} RWF</strong> on <strong>{$date_contributed}</strong> has been added by the accountant.</p>
                    <p>Status: <strong>Pending Approval</strong></p>
                    <p>You will receive another email once it is approved or rejected.</p>
                    <br>
                    <p>Regards,<br>Contribution and Loan System</p>
                ";

                $mail->send();
                echo "Message sent!";
            } catch (Exception $e) {
                echo "Mailer Error: " . $mail->ErrorInfo;
                exit;
            }
        }

        header("Location: accountant_dashboard.php?msg=Contribution added and pending approval");
        exit();
    } else {
        echo "Error: " . $conn->error;
        exit;
    }
} else {
    header("Location: accountant_dashboard.php");
    exit();
}
?>
