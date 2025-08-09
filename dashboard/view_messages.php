<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../includes/db_connect.php';
include '../includes/header.php';

$query = "
    SELECT m.id, m.user_id, u.fullname, m.subject, m.message, m.date_sent, m.status
    FROM messages m
    JOIN users u ON m.user_id = u.id
    INNER JOIN (
        SELECT user_id, MAX(date_sent) AS max_date
        FROM messages
        GROUP BY user_id
    ) latest ON m.user_id = latest.user_id AND m.date_sent = latest.max_date
    ORDER BY m.date_sent DESC
";

$result = $conn->query($query);
?>

<div class="container mt-5">
    <h2>Messages from Members</h2>
    <table class="table table-bordered table-striped mt-4">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Sender</th>
                <th>Subject</th>
                <th>Message</th>
                <th>Date Sent</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php $count = 1; ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $count++ ?></td>
                    <td><?= htmlspecialchars($row['fullname'] ?? 'Unknown') ?></td>
                    <td><?= htmlspecialchars($row['subject']) ?></td>
                    <td><?= nl2br(htmlspecialchars($row['message'])) ?></td>
                    <td><?= htmlspecialchars($row['date_sent']) ?></td>
                    <td>
                        <span class="badge bg-<?= $row['status'] === 'unread' ? 'danger' : 'success' ?>">
                            <?= ucfirst($row['status']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="reply_message.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary">Reply</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center">No messages found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
