<?php
// Database connection parameters
$servername = "localhost";  // Usually localhost
$username = "root";         // Your MySQL username (default for XAMPP is root)
$password = "";             // Your MySQL password (default is empty for XAMPP)
$dbname = "onlinesavingsdb"; // Your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: set charset to avoid encoding issues
$conn->set_charset("utf8mb4");
?>
