<?php
session_start();

// Role check: only admin allowed
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../config/db.php';

// Initialize search variable and params
$search = '';
$params = [];
$types = '';
$sqlSearchPart = '';

// Handle search input (search by fullname, email, or date)
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search = trim($_GET['search']);
    $sqlSearchPart = "AND (u.fullname LIKE ? OR u.email LIKE ? OR c.date_contributed = ?)";
    $likeSearch = "%$search%";
    $params = [$likeSearch, $likeSearch, $search];
    $types = "sss";
}

// Base SQL for fetching contributions with optional search filter
$sql = "
    SELECT c.id, c.user_id, u.fullname, u.email, c.amount, c.date_contributed, c.status
    FROM contributions c
    JOIN users u ON c.user_id = u.id
    WHERE c.status = 'approved'
    $sqlSearchPart
    ORDER BY c.date_contributed DESC
";

// Prepare and execute contributions query
$stmt = $conn->prepare($sql);

if ($search !== '') {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// SQL to get total amount (sum of contributions) matching search filter
$sqlTotal = "
    SELECT SUM(c.amount) AS total_amount
    FROM contributions c
    JOIN users u ON c.user_id = u.id
    WHERE c.status = 'approved'
    $sqlSearchPart
";

$stmtTotal = $conn->prepare($sqlTotal);
if ($search !== '') {
    $stmtTotal->bind_param($types, ...$params);
}
$stmtTotal->execute();
$totalResult = $stmtTotal->get_result();
$totalData = $totalResult->fetch_assoc();
$totalAmount = $totalData['total_amount'] ?? 0;
?>

<?php include '../includes/header.php'; ?>

<div class="container py-5">
    <h2 class="mb-4">Total Approved Contributions Report</h2>

    <!-- Search Form -->
    <form class="mb-4" method="GET" action="total_contributions.php">
        <div class="input-group">
            <input type="text" class="form-control" name="search" placeholder="Search by name, email, or date (YYYY-MM-DD)" value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-primary" type="submit">Search</button>
            <a href="total_contributions.php" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <?php if ($result && $result->num_rows > 0): ?>
        <table class="table table-bordered table-striped shadow-sm">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Member Name</th>
                    <th>Email</th>
                    <th>Amount (RWF)</th>
                    <th>Date Contributed</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $count = 1;
                while ($row = $result->fetch_assoc()):
                ?>
                <tr>
                    <td><?= $count++; ?></td>
                    <td><?= htmlspecialchars($row['fullname']); ?></td>
                    <td><?= htmlspecialchars($row['email']); ?></td>
                    <td><?= number_format($row['amount'], 2); ?></td>
                    <td><?= htmlspecialchars(date('Y-m-d', strtotime($row['date_contributed']))); ?></td>
                    <td>
                        <span class="badge bg-success"><?= htmlspecialchars(ucfirst($row['status'])); ?></span>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Total Amount:</th>
                    <th><?= number_format($totalAmount, 2) ?> RWF</th>
                    <th colspan="2"></th>
                </tr>
            </tfoot>
        </table>
    <?php else: ?>
        <p class="text-muted">No approved contributions found.</p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
