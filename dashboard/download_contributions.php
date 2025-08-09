<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
  header("Location: ../login.php");
  exit();
}

include '../config/db.php';

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=My_Contributions.xls");

echo "Contribution History for: $userName\n\n";
echo "No\tDate\tAmount\tStatus\n";

$stmt = $conn->prepare("SELECT amount, date_contributed, status FROM contributions WHERE user_id = ? ORDER BY date_contributed DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$i = 1;
while ($row = $result->fetch_assoc()) {
  echo $i++ . "\t" . $row['date_contributed'] . "\t" . $row['amount'] . "\t" . ucfirst($row['status']) . "\n";
}
?>
