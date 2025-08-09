<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Validate CSRF token
if (!isset($_GET['token']) || $_GET['token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = "Invalid CSRF token.";
    header("Location: ../dashboard/approve_loans.php");
    exit;
}

include '../config/db.php';

// Validate required parameters
if (!isset($_GET['id']) || !isset($_GET['action'])) {
    $_SESSION['error'] = "Missing loan ID or action.";
    header("Location: ../dashboard/approve_loans.php");
    exit;
}

$id = intval($_GET['id']);
$action = $_GET['action'];

if (!in_array($action, ['approve', 'reject'])) {
    $_SESSION['error'] = "Invalid action.";
    header("Location: ../dashboard/approve_loans.php");
    exit;
}

$newStatus = $action === 'approve' ? 'approved' : 'rejected';

// Check current status of the loan request
$stmt = $conn->prepare("SELECT status FROM loan_requests WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "Loan request not found.";
    $stmt->close();
    header("Location: ../dashboard/approve_loans.php");
    exit;
}

$loan = $result->fetch_assoc();

if ($loan['status'] !== 'pending') {
    $_SESSION['error'] = "This loan request has already been processed.";
    $stmt->close();
    header("Location: ../dashboard/approve_loans.php");
    exit;
}
$stmt->close();

// Update loan status
$updateStmt = $conn->prepare("UPDATE loan_requests SET status = ? WHERE id = ?");
$updateStmt->bind_param("si", $newStatus, $id);

if ($updateStmt->execute()) {
    $_SESSION['success'] = "Loan request has been successfully {$newStatus}.";
} else {
    $_SESSION['error'] = "Failed to update loan status.";
}

$updateStmt->close();

header("Location: ../dashboard/approve_loans.php");
exit;
