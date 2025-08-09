<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'accountant') {
  header("Location: ../login.php");
  exit();
}

include '../config/db.php';

$id = $_GET['id'];
$action = $_GET['action'];

if ($action === 'approve') {
  $status = 'approved';
} else {
  $status = 'rejected';
}

$stmt = $conn->prepare("UPDATE contributions SET status = ?, approved_by = ? WHERE id = ?");
$stmt->bind_param("sii", $status, $_SESSION['user_id'], $id);

if ($stmt->execute()) {
  header("Location: accountant_dashboard.php?msg=updated");
  exit();
} else {
  echo "Failed to update.";
}
