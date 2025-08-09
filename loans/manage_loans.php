<?php
// File: admin/manage_loans.php
session_start();
include_once '../includes/db_connect.php';

// Only allow admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin/admin_login.php");
    exit;
}

$result = $conn->query("SELECT * FROM loans ORDER BY applied_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Loans</title>
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; }
        th { background-color: #f2f2f2; }
        form { display: inline; }
    </style>
</head>
<body>
    <h2>Loan Applications</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>User ID</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Reason</th>
            <th>Action</th>
        </tr>
        <?php while ($loan = $result->fetch_assoc()) { ?>
            <tr>
                <td><?= $loan['id'] ?></td>
                <td><?= $loan['user_id'] ?></td>
                <td><?= $loan['amount'] ?></td>
                <td><?= ucfirst($loan['status']) ?></td>
                <td><?= $loan['rejection_reason'] ?? '-' ?></td>
                <td>
                    <form method="POST" action="approve_loan.php">
                        <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                        <select name="action" required>
                            <option value="">Select</option>
                            <option value="approve">Approve</option>
                            <option value="reject">Reject</option>
                        </select><br>
                        <input type="text" name="reason" placeholder="Reason if rejecting">
                        <button type="submit">Submit</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
</body>
</html>
