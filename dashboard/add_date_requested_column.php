<?php
include '../config/db.php';

// Check if column exists
$check = $conn->query("SHOW COLUMNS FROM loan_requests LIKE 'date_requested'");
if ($check && $check->num_rows == 0) {
    // Add the column
    $alter = "ALTER TABLE loan_requests ADD COLUMN date_requested DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP";
    if ($conn->query($alter)) {
        echo "✅ 'date_requested' column added successfully.";
    } else {
        echo "❌ Failed to add column: " . $conn->error;
    }
} else {
    echo "ℹ️ Column 'date_requested' already exists.";
}

$conn->close();
?>
