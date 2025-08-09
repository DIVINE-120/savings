<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    header("Location: ../login.php");
    exit();
}

include '../config/db.php';

$user_id = $_SESSION['user_id'];

// Get and sanitize form data
$loan_amount = isset($_POST['loan_amount']) ? floatval($_POST['loan_amount']) : null;
$loan_purpose = isset($_POST['loan_purpose']) ? trim($_POST['loan_purpose']) : null;
$repayment_period = isset($_POST['repayment_period']) ? intval($_POST['repayment_period']) : null;

// Validate inputs
if (empty($loan_amount) || empty($loan_purpose) || empty($repayment_period)) {
    $_SESSION['loan_error'] = '🚫 Please fill in all fields correctly.';
    header("Location: ../member_dashboard.php?section=loans");
    exit();
}

// Check user contributions
$stmt = $conn->prepare("SELECT SUM(amount) AS total_contribution FROM contributions WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$total_contribution = $data['total_contribution'] ?? 0;

if ($total_contribution < 1000) {
    $_SESSION['loan_error'] = '🚫 You need at least 1,000 RWF in contributions to apply for a loan.';
    header("Location: ../member_dashboard.php?section=loans");
    exit();
}

if ($loan_amount > $total_contribution) {
    $_SESSION['loan_error'] = '🚫 You cannot request a loan amount that exceeds your total contribution.';
    header("Location: ../member_dashboard.php?section=loans");
    exit();
}

// Calculate interest (10% or 1,000 RWF minimum)
$calculated_interest = $loan_amount * 0.10;
$interest_first_month = ($calculated_interest < 1000) ? 1000 : $calculated_interest;

// Insert loan application with interest
$insert = $conn->prepare("INSERT INTO loan_applications (user_id, amount, interest_first_month, purpose, repayment_period, status, request_date) 
                          VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
$insert->bind_param("iddsi", $user_id, $loan_amount, $interest_first_month, $loan_purpose, $repayment_period);

if ($insert->execute()) {
    $_SESSION['loan_success'] = '✅ Your loan application has been submitted successfully and is now under review.';
} else {
    $_SESSION['loan_error'] = '🚫 Failed to submit your loan application. Please try again.';
}

header("Location: ../member_dashboard.php?section=loans");
exit();
?>
