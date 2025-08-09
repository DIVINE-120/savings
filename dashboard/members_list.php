<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../config/db.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "SELECT id, fullname, phone, email, created_at FROM users WHERE role = 'member'";
if ($search !== '') {
    $sql .= " AND (fullname LIKE ? OR email LIKE ? OR phone LIKE ?)";
}

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $likeSearch = "%$search%";
    $stmt->bind_param("sss", $likeSearch, $likeSearch, $likeSearch);
}

$stmt->execute();
$result = $stmt->get_result();

function friendly_date($date) {
    $timestamp = strtotime($date);
    return date('M j, Y', $timestamp);
}
?>

<?php include '../includes/header.php'; ?>

<div class="container py-5">
    <h2 class="mb-4">Members List</h2>

    <form method="get" class="mb-4">
        <div class="input-group">
            <input type="search" name="search" class="form-control" placeholder="Search by name, email or phone" value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-primary" type="submit">Search</button>
            <a href="members_list.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Full Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Date Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows === 0): ?>
                    <tr>
                        <td colspan="5" class="text-center">No members found.</td>
                    </tr>
                <?php else: ?>
                    <?php $count = 1; ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $count++ ?></td>
                            <td>
                                <a href="member_profile.php?id=<?= $row['id'] ?>" class="text-decoration-none">
                                    <?= htmlspecialchars($row['fullname']) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($row['phone']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= friendly_date($row['created_at']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
