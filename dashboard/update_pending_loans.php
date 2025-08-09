<?php
session_start();
include '../config/db.php';

// Security check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$sql = "UPDATE loan_applications
        SET due_date = DATE_ADD(CURDATE(), INTERVAL 2 DAY),
            status = 'approved',
            is_paid = 0
        WHERE status = 'pending'";

if ($conn->query($sql)) {
    $_SESSION['message'] = "Pending loans updated successfully.";
} else {
    $_SESSION['error'] = "Error updating loans: " . $conn->error;
}

header("Location: admin_dashboard.php");
exit();
?>
