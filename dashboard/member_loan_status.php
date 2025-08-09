<?php
session_start();
include '../config.php'; // your DB connection

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT amount, purpose, status, reviewed_at, admin_reason FROM loans WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Loan Status</title>
</head>
<body>
<h2>My Loan Applications</h2>

<?php if ($result->num_rows > 0): ?>
    <table border="1" cellpadding="10">
        <tr>
            <th>Amount</th>
            <th>Purpose</th>
            <th>Status</th>
            <th>Reviewed At</th>
            <th>Admin Message</th>
        </tr>
        <?php while ($loan = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($loan['amount']); ?></td>
                <td><?php echo htmlspecialchars($loan['purpose']); ?></td>
                <td><?php echo htmlspecialchars($loan['status']); ?></td>
                <td><?php echo $loan['reviewed_at'] ?? 'Pending'; ?></td>
                <td><?php echo $loan['admin_reason'] ?? 'No response yet'; ?></td>
            </tr>
        <?php endwhile; ?>
    </table>
<?php else: ?>
    <p>You have not applied for any loans.</p>
<?php endif; ?>

</body>
</html>
