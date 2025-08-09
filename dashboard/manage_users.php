<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../config/db.php';
include '../includes/header.php';

// Handle delete user request
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    if ($delete_id === $_SESSION['user_id']) {
        $error = "You cannot delete your own account.";
    } else {
        $conn->query("DELETE FROM users WHERE id = $delete_id");
        $success = "User deleted successfully.";
    }
}

// Fetch users
$result = $conn->query("SELECT id, fullname, email, phone, role FROM users ORDER BY fullname ASC");
?>

<div class="container py-4">

    <h1 class="mb-4">Manage Users</h1>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php elseif (!empty($success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <table class="table table-striped table-bordered align-middle">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th style="width: 160px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $count = 1;
            while ($user = $result->fetch_assoc()):
            ?>
            <tr>
                <td><?= $count++ ?></td>
                <td><?= htmlspecialchars($user['fullname']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td><?= htmlspecialchars($user['phone']) ?></td>
                <td><?= htmlspecialchars($user['role']) ?></td>
                <td>
                    <a href="edit_user.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                    <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                        <a href="?delete_id=<?= $user['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this user?');">
                          Delete
                        </a>
                    <?php else: ?>
                        <button class="btn btn-sm btn-secondary" disabled>Delete</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

</div>

<?php include '../includes/footer.php'; ?>
