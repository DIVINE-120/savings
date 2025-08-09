<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'bydivine45@gmail.com';
    $mail->Password = 'lmpvnlxycbvmxwqn'; // app password
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('bydivine45@gmail.com', 'Test Mail');
    $mail->addAddress('YOUR_EMAIL@example.com');

    $mail->isHTML(true);
    $mail->Subject = 'Test Email';
    $mail->Body = 'If you see this, email works!';

    $mail->send();
    echo "Message sent!";
} catch (Exception $e) {
    echo "Mailer Error: " . $mail->ErrorInfo;
}
