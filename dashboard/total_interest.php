<?php
session_start();

// Role check: only admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../config/db.php';

// Search processing
$search = '';
$params = [];
$types = '';
$sqlSearchPart = '';

if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search = trim($_GET['search']);
    $sqlSearchPart = "AND (u.fullname LIKE ? OR u.email LIKE ? OR DATE(l.date_requested) = ?)";
    $likeSearch = "%$search%";

    $params = [$likeSearch, $likeSearch, $search];
    $types = "sss";
}

// Query to get loans with interest info and user data
$sql = "
    SELECT l.id, l.user_id, u.fullname, u.email, l.interest, l.date_requested, l.status
    FROM loan_applications l
    JOIN users u ON l.user_id = u.id
    WHERE l.status = 'approved'
    $sqlSearchPart
    ORDER BY l.date_requested DESC
";

$stmt = $conn->prepare($sql);
if ($search !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Total expected interest calculation
$sqlTotal = "
    SELECT SUM(l.interest) AS total_interest
    FROM loan_applications l
    JOIN users u ON l.user_id = u.id
    WHERE l.status = 'approved'
    $sqlSearchPart
";

$stmtTotal = $conn->prepare($sqlTotal);
if ($search !== '') {
    $stmtTotal->bind_param($types, ...$params);
}
$stmtTotal->execute();
$totalResult = $stmtTotal->get_result();
$totalData = $totalResult->fetch_assoc();
$totalInterest = $totalData['total_interest'] ?? 0;

?>

<?php include '../includes/header.php'; ?>

<div class="container py-5">
    <h2 class="mb-4">Total Interest Expected Report</h2>

    <!-- Search Form -->
    <form class="mb-4" method="GET" action="total_interest.php">
        <div class="input-group">
            <input type="text" class="form-control" name="search" placeholder="Search by name, email, or date (YYYY-MM-DD)" value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-primary" type="submit">Search</button>
            <a href="total_interest.php" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <?php if ($result && $result->num_rows > 0): ?>
    <table class="table table-bordered table-striped shadow-sm">
        <thead>
            <tr>
                <th>#</th>
                <th>Member Name</th>
                <th>Email</th>
                <th>Interest Amount (RWF)</th>
                <th>Date Requested</th>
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
                <td><?= number_format($row['interest'], 2); ?></td>
                <td><?= htmlspecialchars(date('Y-m-d', strtotime($row['date_requested']))); ?></td>
                <td>
                    <span class="badge bg-success"><?= htmlspecialchars(ucfirst($row['status'])); ?></span>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="text-end">Total Interest Expected:</th>
                <th><?= number_format($totalInterest, 2) ?> RWF</th>
                <th colspan="2"></th>
            </tr>
        </tfoot>
    </table>

    <?php else: ?>
        <p class="text-muted">No approved loans found.</p>
    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
