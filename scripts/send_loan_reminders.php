<?php
session_start();
include 'config/db.php';

// Define how many days before due date to send reminder
$daysBeforeDue = 3;
$today = date('Y-m-d');
$dueLimit = date('Y-m-d', strtotime("+$daysBeforeDue days"));

// Get all approved and unpaid loans due within next 3 days
$sql = "SELECT user_id, amount, due_date 
        FROM loan_applications 
        WHERE status = 'approved' 
          AND is_paid = 0 
          AND due_date BETWEEN ? AND ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $today, $dueLimit);
$stmt->execute();
$result = $stmt->get_result();

while ($loan = $result->fetch_assoc()) {
    $userId = $loan['user_id'];
    $dueDate = date('d M Y', strtotime($loan['due_date']));
    $amount = number_format($loan['amount'], 2);

    $title = "Loan repayment reminder";
    $message = "Dear member, your loan of {$amount} RWF is due on {$dueDate}. Please ensure timely repayment.";
    $link = "/dashboard/loans.php"; // or wherever your member can pay/see loan details

    // Check if notification already exists for this loan and user to avoid duplicates
    $checkSql = "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = ? AND message = ? AND is_read = 0";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("iss", $userId, $title, $message);
    $checkStmt->execute();
    $checkStmt->bind_result($count);
    $checkStmt->fetch();
    $checkStmt->close();

    if ($count == 0) {
        // Insert notification
        $insertSql = "INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("isss", $userId, $title, $message, $link);
        $insertStmt->execute();
        $insertStmt->close();
    }
}

echo "Loan repayment reminders sent.";
