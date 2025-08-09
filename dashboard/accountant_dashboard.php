<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'accountant') {
    header("Location: ../login.php");
    exit();
}

include '../config/db.php';

$accountantId = (int) $_SESSION['user_id'];

// Fetch accountant name if not in session
if (!isset($_SESSION['fullname'])) {
    $stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
    $stmt->bind_param("i", $accountantId);
    $stmt->execute();
    $stmt->bind_result($fullname);
    $stmt->fetch();
    $_SESSION['fullname'] = $fullname;
    $stmt->close();
}
$accountantName = $_SESSION['fullname'];

// Stats
$totalMembers = $conn->query("SELECT COUNT(*) FROM users WHERE role='member'")->fetch_row()[0];
$totalContributions = $conn->query("SELECT IFNULL(SUM(amount), 0) FROM contributions WHERE added_by = $accountantId AND status = 'approved'")->fetch_row()[0];
$totalPendingContributions = $conn->query("SELECT IFNULL(SUM(amount), 0) FROM contributions WHERE added_by = $accountantId AND status = 'pending'")->fetch_row()[0];

$membersResult = $conn->query("SELECT id, fullname, email, phone FROM users WHERE role='member' ORDER BY fullname LIMIT 50");

// Handle filters for contributions section
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';  // 'approved', 'pending', 'rejected' or ''
$searchEscaped = $conn->real_escape_string($search);

$allowedStatuses = ['approved', 'pending', 'rejected'];
$statusCondition = in_array($statusFilter, $allowedStatuses) ? "AND c.status = '" . $conn->real_escape_string($statusFilter) . "'" : "";

$contributionsResult = $conn->query("SELECT c.id, u.fullname, u.email, u.phone, c.amount, c.date_contributed, c.status 
                                    FROM contributions c 
                                    JOIN users u ON c.user_id = u.id 
                                    WHERE c.added_by = $accountantId
                                    $statusCondition
                                    " . ($searchEscaped !== '' ? "AND (u.fullname LIKE '%$searchEscaped%' OR u.email LIKE '%$searchEscaped%' OR u.phone LIKE '%$searchEscaped%')" : "") . "
                                    ORDER BY c.date_contributed DESC LIMIT 50");

// Monthly contribution data
$monthlyQuery = $conn->query("SELECT MONTHNAME(date_contributed) AS month, SUM(amount) AS total 
                              FROM contributions 
                              WHERE added_by = $accountantId AND status = 'approved' 
                              GROUP BY MONTH(date_contributed) 
                              ORDER BY MONTH(date_contributed)");
$months = [];
$monthlyTotals = [];
while ($row = $monthlyQuery->fetch_assoc()) {
  $months[] = $row['month'];
  $monthlyTotals[] = (float)$row['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Accountant Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body { display: flex; background: #f5f7fa; min-height: 100vh; }
    #sidebar { min-width: 250px; background: #0d6efd; color: white; height: 100vh; position: fixed; top: 56px; }
    #sidebar a { color: white; padding: 12px 20px; display: block; text-decoration: none; }
    #sidebar a.active, #sidebar a:hover { background-color: #495057; }
    #main-content { margin-left: 250px; padding: 20px; width: 100%; margin-top: 56px; }
    .kpi-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); text-align: center; cursor: pointer; transition: transform 0.2s ease; }
    .kpi-card:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
    .kpi-value { font-size: 2.5rem; font-weight: 700; color: #0d6efd; }
    .kpi-label { color: #6c757d; font-size: 1.1rem; margin-top: 5px; }
    .search-input { max-width: 300px; }
  </style>
</head>
<body>

<?php 
$section = $_GET['section'] ?? 'dashboard';
?>

<nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color: #0d6efd;">
  <div class="container-fluid">
    <a class="navbar-brand text-white" href="#">Contribution and loan management system</a>
    
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="../index.php">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : '' ?>" href="../login.php">Login</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-white <?= $section == 'dashboard' ? 'active' : '' ?>" href="?section=dashboard">Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : '' ?>" href="../contact.php">Chat</a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-danger <?= basename($_SERVER['PHP_SELF']) == 'logout.php' ? 'active' : '' ?>" href="../logout.php">Logout</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<div id="sidebar">
  <h3 class="p-3">Accountant Panel</h3>
  <a href="?section=dashboard" class="<?= $section == 'dashboard' ? 'active' : '' ?>">Dashboard</a>
  <a href="?section=members" class="<?= $section == 'members' ? 'active' : '' ?>">Members</a>
  <a href="?section=contributions" class="<?= $section == 'contributions' ? 'active' : '' ?>">Members Contributions</a>
  <a href="approve_contributions.php" class="<?= basename($_SERVER['PHP_SELF']) == 'approve_contributions.php' ? 'active' : '' ?>">Approve Contributions</a>
  <a href="approve_loans.php" class="<?= basename($_SERVER['PHP_SELF']) == 'approve_loans.php' ? 'active' : '' ?>">View Loans</a>

  <a href="settings.php" class="<?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : '' ?>">Settings</a>
  <a href="../logout.php">Logout</a>
</div>

<div id="main-content">
<?php

if ($section == 'dashboard'): ?>
<h4>Welcome, <?php echo htmlspecialchars($accountantName); ?> 👋</h4>
   
  <div class="row mb-4">
    <div class="col-md-4">
      <div class="kpi-card" onclick="window.location.href='?section=members'">
        <div class="kpi-value"><?= $totalMembers ?></div>
        <div class="kpi-label">Total Members</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card" onclick="window.location.href='?section=contributions'">
        <div class="kpi-value"><?= number_format($totalContributions, 2) ?> RWF</div>
        <div class="kpi-label">Approved Contributions</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card" onclick="window.location.href='?section=contributions'">
        <div class="kpi-value"><?= number_format($totalPendingContributions, 2) ?> RWF</div>
        <div class="kpi-label">Pending Contributions</div>
      </div>
    </div>
  </div>

  <div class="card p-4 bg-white shadow">
    <h5>Monthly Contributions Chart</h5>
    <canvas id="monthlyContributionsChart" height="100"></canvas>
  </div>

  <script>
    const ctx = document.getElementById('monthlyContributionsChart').getContext('2d');
    const monthlyChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($months) ?>,
        datasets: [{
          label: 'Approved Contributions (RWF)',
          data: <?= json_encode($monthlyTotals) ?>,
          backgroundColor: 'rgba(13, 110, 253, 0.7)',
          borderColor: 'rgba(13, 110, 253, 1)',
          borderWidth: 1
        }]
      },
      options: {
        scales: {
          y: { beginAtZero: true }
        }
      }
    });
  </script>

<?php elseif ($section == 'members'): ?>

  <h2>List of Members</h2>
  <input type="text" id="memberSearch" class="form-control mb-3 search-input" placeholder="Search by name/email/phone">
  <table class="table table-bordered table-hover">
    <thead class="table-light">
      <tr>
        <th>Full Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody id="memberTableBody">
      <?php while ($member = $membersResult->fetch_assoc()): ?>
      <tr>
        <td><?= htmlspecialchars($member['fullname']) ?></td>
        <td><?= htmlspecialchars($member['email']) ?></td>
        <td><?= htmlspecialchars($member['phone']) ?></td>
        <td>
          <button class="btn btn-sm btn-primary add-contribution-btn"
            data-userid="<?= $member['id'] ?>"
            data-username="<?= htmlspecialchars($member['fullname']) ?>">Add</button>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

<?php elseif ($section == 'contributions'): ?>

  <h3>Contributions Report</h3>

  <form method="get" class="mb-3 d-flex align-items-center gap-2" role="search" action="">
    <input type="hidden" name="section" value="contributions" />

    <input 
      type="search" 
      name="search" 
      class="form-control" 
      placeholder="Search by member name, email, or phone" 
      value="<?= htmlspecialchars($search) ?>"
      style="max-width: 300px;"
    >

    <select name="status" class="form-select" style="max-width: 180px;">
      <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>All Statuses</option>
      <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
      <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
      <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
    </select>

    <button class="btn btn-primary" type="submit">Filter</button>
  </form>

  <table class="table table-striped table-bordered">
    <thead class="table-light">
      <tr>
        <th>Member</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Amount</th>
        <th>Date</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($contrib = $contributionsResult->fetch_assoc()): ?>
      <tr>
        <td><?= htmlspecialchars($contrib['fullname']) ?></td>
        <td><?= htmlspecialchars($contrib['email']) ?></td>
        <td><?= htmlspecialchars($contrib['phone']) ?></td>
        <td><?= number_format($contrib['amount'], 2) ?> RWF</td>
        <td><?= date('Y-m-d', strtotime($contrib['date_contributed'])) ?></td>
        <td>
          <?php
            $status = $contrib['status'];
            if ($status === 'approved') {
              echo '<span class="badge bg-success">Approved</span>';
            } elseif ($status === 'pending') {
              echo '<span class="badge bg-warning text-dark">Pending</span>';
            } elseif ($status === 'rejected') {
              echo '<span class="badge bg-danger">Rejected</span>';
            } else {
              echo htmlspecialchars($status);
            }
          ?>
        </td>
      </tr>
      <?php endwhile; ?>
      <?php if ($contributionsResult->num_rows === 0): ?>
      <tr><td colspan="6" class="text-center text-muted">No contributions found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

<?php endif; ?>
</div>

<div class="modal fade" id="addContributionModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="add_contribution.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Contribution</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="user_id" id="contribUserId">
        <div class="mb-3">
          <label>Member</label>
          <input type="text" id="contribUserName" class="form-control" readonly>
        </div>
        <div class="mb-3">
          <label>Amount (RWF)</label>
          <input type="number" name="amount" class="form-control" required min="0" step="0.01">
        </div>
        <div class="mb-3">
          <label>Date</label>
          <input type="date" name="date_contributed" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-primary" type="submit">Submit</button>
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.add-contribution-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.getElementById('contribUserId').value = btn.dataset.userid;
    document.getElementById('contribUserName').value = btn.dataset.username;
    new bootstrap.Modal(document.getElementById('addContributionModal')).show();
  });
});

document.getElementById('memberSearch')?.addEventListener('input', function() {
  const filter = this.value.toLowerCase();
  document.querySelectorAll('#memberTableBody tr').forEach(row => {
    const match = [...row.cells].some(cell =>
      cell.textContent.toLowerCase().includes(filter)
    );
    row.style.display = match ? '' : 'none';
  });
});
</script>

</body>
</html>
