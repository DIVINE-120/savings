<?php
session_start();
include '../config/db.php'; // Adjust path to your db config

// Make sure $conn is available
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Prepare update query
$sql = "UPDATE loan_applications
        SET due_date = CURDATE() + INTERVAL 2 DAY,
            status = 'approved',
            is_paid = 0
        WHERE status = 'pending'";

if ($conn->query($sql) === TRUE) {
    echo "Pending loans updated successfully.";
} else {
    echo "Error updating loans: " . $conn->error;
}

$conn->close();
?>
