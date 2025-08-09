<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    header("Location: ../login.php");
    exit();
}

include '../config/db.php';

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=contributions_" . date("Ymd") . ".xls");

$user_id = $_SESSION['user_id'];

// Fetch contributions
$stmt = $conn->prepare("SELECT amount, date_contributed FROM contributions WHERE user_id = ? ORDER BY date_contributed DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<table border='1'>";
echo "<tr><th>#</th><th>Amount (RWF)</th><th>Date</th></tr>";
$counter = 1;
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $counter++ . "</td>";
    echo "<td>" . number_format($row['amount'], 2) . "</td>";
    echo "<td>" . htmlspecialchars($row['date_contributed']) . "</td>";
    echo "</tr>";
}
echo "</table>";
?>
