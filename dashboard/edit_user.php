<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../config/db.php';
include '../includes/header.php';

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($user_id <= 0) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Invalid User ID.</div></div>";
    include '../includes/footer.php';
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $name = $conn->real_escape_string(trim($_POST['name']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $phone = $conn->real_escape_string(trim($_POST['phone']));
    $role = $conn->real_escape_string(trim($_POST['role']));

    if ($user_id === $_SESSION['user_id'] && $role !== 'admin') {
        $error = "You cannot change your own role from admin.";
    } else {
        $conn->query("UPDATE users SET fullname='$name', email='$email', phone='$phone', role='$role' WHERE id=$user_id");
        if ($conn->affected_rows >= 0) {
            $success = "User updated successfully.";
        } else {
            $error = "Failed to update user.";
        }
    }
}

$stmt = $conn->prepare("SELECT fullname, email, phone, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>User not found.</div></div>";
    include '../includes/footer.php';
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();
?>

<div class="container py-4" style="max-width: 600px;">
    <h2 class="mb-4">Edit User</h2>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php elseif (!empty($success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <div class="mb-3">
            <label for="name" class="form-label fw-bold">Full Name</label>
            <input
                type="text"
                id="name"
                name="name"
                class="form-control"
                value="<?= htmlspecialchars($user['fullname']) ?>"
                required
            />
        </div>

        <div class="mb-3">
            <label for="email" class="form-label fw-bold">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-control"
                value="<?= htmlspecialchars($user['email']) ?>"
                required
            />
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label fw-bold">Phone</label>
            <input
                type="text"
                id="phone"
                name="phone"
                class="form-control"
                value="<?= htmlspecialchars($user['phone']) ?>"
            />
        </div>

        <div class="mb-3">
            <label for="role" class="form-label fw-bold">Role</label>
            <select id="role" name="role" class="form-select" required>
                <option value="member" <?= $user['role'] === 'member' ? 'selected' : '' ?>>Member</option>
                <option value="accountant" <?= $user['role'] === 'accountant' ? 'selected' : '' ?>>Accountant</option>
                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
        </div>

        <button type="submit" name="update_user" class="btn btn-success">Save Changes</button>
        <a href="manage_user.php" class="btn btn-secondary ms-2">Cancel</a>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
