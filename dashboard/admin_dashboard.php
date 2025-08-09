<?php
session_start();

// Only admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../config/db.php';

// --- Get count of pending loans ---
$pendingLoanCount = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM loan_applications WHERE status = 'pending'");
if ($result && $row = $result->fetch_assoc()) {
    $pendingLoanCount = $row['total'];
}

// --- Get count of pending contributions ---
$pendingContribCount = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM contributions WHERE status = 'pending'");
if ($result && $row = $result->fetch_assoc()) {
    $pendingContribCount = $row['total'];
}

// --- Get count of overdue loans ---
$overdueLoanCount = 0;
$result = $conn->query("
    SELECT COUNT(*) AS total FROM loan_applications
    WHERE status = 'approved' AND due_date < CURDATE() AND is_paid = 0
");
if ($result && $row = $result->fetch_assoc()) {
    $overdueLoanCount = $row['total'];
}

// --- Get total approved loan amounts ---
$totalLoans = 0;
$sqlLoans = "SELECT SUM(amount) AS total_loans FROM loan_applications WHERE status = 'approved'";
$result = $conn->query($sqlLoans);
if ($result && $row = $result->fetch_assoc()) {
    $totalLoans = floatval($row['total_loans']);
}

// --- Get total interest expected from approved loans ---
$totalInterest = 0;
$sqlInterest = "SELECT SUM(interest) AS total_interest FROM loan_applications WHERE status = 'approved'";
$result = $conn->query($sqlInterest);
if ($result && $row = $result->fetch_assoc()) {
    $totalInterest = floatval($row['total_interest']);
}

// --- Get members count ---
$membersCount = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'member'");
if ($result && $row = $result->fetch_assoc()) {
    $membersCount = $row['total'];
}

if (isset($_SESSION['message'])): ?>
  <div class="alert alert-success"><?= $_SESSION['message']; unset($_SESSION['message']); ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
  <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>

<?php include '../includes/header.php'; ?>

<div class="container py-5">
    <h2 class="mb-4">Welcome, Admin: <?= htmlspecialchars($_SESSION['user_name']); ?></h2>

    <div class="row g-4">
        <!-- Messages -->
        <!-- <div class="col-md-6 col-lg-3">
            <div class="card shadow border-0 h-100">
                <div class="card-body text-center">
                    <i class="bi bi-chat-left-text display-4 text-primary mb-3"></i>
                    <h5 class="card-title">User Messages</h5>
                    <p class="card-text">Read and respond to messages sent by members.</p>
                    <a href="view_messages.php" class="btn btn-outline-primary btn-sm">View Messages</a>
                </div>
            </div>
        </div> -->

             <!-- Members Count -->
<div class="col-md-6 col-lg-3">
  <a href="members_list.php" class="text-decoration-none">
    <div class="card shadow border-0 h-100 text-center">
      <div class="card-body">
        <i class="bi bi-people-fill display-4 text-success mb-3"></i>
        <h5 class="card-title">Members Count</h5>
        <p class="card-text fs-4 fw-bold"><?= $membersCount ?></p>
        <p class="card-text fs-6 text-muted">Click to view details</p>
      </div>
    </div>
  </a>
</div>

        <!-- Users -->
        <div class="col-md-6 col-lg-3">
            <div class="card shadow border-0 h-100">
                <div class="card-body text-center">
                    <i class="bi bi-people-fill display-4 text-success mb-3"></i>
                    <h5 class="card-title">Manage Users</h5>
                    <p class="card-text">Manage users, roles, and access rights.</p>
                    <a href="manage_users.php" class="btn btn-outline-success btn-sm">Manage Users</a>
                </div>
            </div>
        </div>

        <!-- Contributions Pending -->
        <div class="col-md-6 col-lg-3 position-relative">
            <div class="card shadow border-0 h-100">
                <div class="card-body text-center position-relative">
                    <i class="bi bi-clock-history display-4 text-warning mb-3"></i>
                    <?php if ($pendingContribCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.75rem;">
                            <?= $pendingContribCount ?>
                        </span>
                    <?php endif; ?>
                    <h5 class="card-title">Pending Contributions</h5>
                    <p class="card-text">Review and approve member contributions.</p>
                    <a href="approve_contributions.php" class="btn btn-outline-warning btn-sm">Approve Contributions</a>
                </div>
            </div>
        </div>

        <!-- Loans -->
        <div class="col-md-6 col-lg-3 position-relative">
            <div class="card shadow border-0 h-100">
                <div class="card-body text-center position-relative">
                    <i class="bi bi-journal-check display-4 text-info mb-3"></i>
                    <?php if ($pendingLoanCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.75rem;">
                            <?= $pendingLoanCount ?>
                        </span>
                    <?php endif; ?>
                    <h5 class="card-title">Approve Loans</h5>
                    <p class="card-text">Review and take action on loan requests.</p>
                    <a href="approve_loans.php" class="btn btn-outline-info btn-sm">View Loan Requests</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Section -->
    <div class="row g-4 my-4">
        <!-- Overdue Loans Card -->
        <div class="col-md-6 col-lg-3 position-relative">
            <a href="overdue_loans.php" class="text-decoration-none">
                <div class="card shadow border-0 h-100 text-center position-relative">
                    <div class="card-body">
                        <i class="bi bi-exclamation-triangle-fill display-4 text-danger mb-3"></i>
                        <h5 class="card-title">Overdue Loans</h5>
                        <?php if ($overdueLoanCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.75rem;">
                                <?= $overdueLoanCount ?>
                            </span>
                        <?php endif; ?>
                        <p class="card-text">Loans past due date.</p>
                    </div>
                </div>
            </a>
        </div>

        <!-- Total Loans -->
        <div class="col-md-6 col-lg-3">
            <a href="total_loans.php" class="text-decoration-none">
                <div class="card shadow border-0 h-100 text-center">
                    <div class="card-body">
                        <i class="bi bi-wallet2 display-4 text-success mb-3"></i>
                        <h5 class="card-title">Total Loans Approved</h5>
                        <p class="card-text fs-6 text-muted">Click to view details</p>
                    </div>
                </div>
            </a>
        </div>

        <!-- Total Interest -->
        <div class="col-md-6 col-lg-3">
            <a href="total_interest.php" class="text-decoration-none">
                <div class="card shadow border-0 h-100 text-center">
                    <div class="card-body">
                        <i class="bi bi-percent display-4 text-danger mb-3"></i>
                        <h5 class="card-title">Total Interest Expected</h5>
                        <p class="card-text fs-6 text-muted">Click to view details</p>
                    </div>
                </div>
            </a>
        </div>

        <!-- Total Contributions Card -->
<div class="col-md-6 col-lg-3">
  <a href="total_contributions.php" class="text-decoration-none">
    <div class="card shadow border-0 h-100 text-center">
      <div class="card-body">
        <i class="bi bi-cash-stack display-4 text-primary mb-3"></i>
        <h5 class="card-title">Total Contributions</h5>
        <p class="card-text fs-6 text-muted">Click to view details</p>
      </div>
    </div>
  </a>
</div>
<!-- Logout -->
    <div class="row g-4">
        <div class="col-md-6 col-lg-3">
            <div class="card shadow border-0 h-100">
                <div class="card-body text-center">
                    <i class="bi bi-box-arrow-right display-4 text-danger mb-3"></i>
                    <h5 class="card-title">Logout</h5>
                    <p class="card-text">Securely end your session.</p>
                    <a href="../logout.php" class="btn btn-danger btn-sm">Logout</a>
                </div>
            </div>
        </div>
    </div>
</div>

    
</div>

<?php include '../includes/footer.php'; ?>
