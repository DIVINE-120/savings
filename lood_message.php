<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['user_id'])) exit;

$userId = $_SESSION['user_id'];
$isAdmin = ($_GET['admin'] == 'true');

if ($isAdmin) {
    // Admin sees all messages
    $query = "SELECT m.message, IFNULL(u.name,u.email) AS username 
              FROM messages m
              JOIN users u ON m.user_id=u.id
              ORDER BY m.id ASC";
} else {
    // User sees only their messages
    $query = "SELECT m.message, IFNULL(u.name,u.email) AS username 
              FROM messages m
              JOIN users u ON m.user_id=u.id
              WHERE m.user_id=$userId OR u.role='admin'
              ORDER BY m.id ASC";
}
$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    echo "<div class='mb-2'><strong>".htmlspecialchars($row['username']).":</strong> "
        .htmlspecialchars($row['message'])."</div>";
}
?>
