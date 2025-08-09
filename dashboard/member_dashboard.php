<?php
session_start();
include '../config/db.php';


// Redirect if not a member
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];


// --- CSV EXPORT LOGIC ---
if (isset($_GET['section'], $_GET['download']) && $_GET['section'] === 'contributions' && $_GET['download'] == 1) {
    $stmt = $conn->prepare("SELECT amount, date_contributed FROM contributions WHERE user_id = ? ORDER BY date_contributed DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="contributions_' . date('Y-m-d') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Amount (RWF)', 'Date Contributed']);
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [$row['amount'], $row['date_contributed']]);
    }
    fclose($output);
    exit();
}

// --- PROCESS LOAN FORM SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' 
    && isset($_POST['loan_amount'], $_POST['loan_purpose'], $_POST['repayment_period'], $_POST['id_number'])) {

    $loan_amount = floatval($_POST['loan_amount']);
    $loan_purpose = trim($_POST['loan_purpose']);
    $repayment_period = intval($_POST['repayment_period']);
    $id_number = trim($_POST['id_number']);

    // Basic validation
    if ($loan_amount < 1000 || empty($loan_purpose) || empty($id_number) || !in_array($repayment_period, [3, 6, 12, 24])) {
        $_SESSION['loan_error'] = '🚫 Please fill in all fields correctly.';
    } else {
        // 1. Get total approved contributions
        $stmt = $conn->prepare("SELECT SUM(amount) AS total_contribution FROM contributions WHERE user_id = ? AND status = 'approved'");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $total_contribution = floatval($data['total_contribution'] ?? 0);

        // 2. Get total approved loan amounts
        $loanStmt = $conn->prepare("SELECT SUM(amount) AS total_loan FROM loan_applications WHERE user_id = ? AND status = 'approved'");
        $loanStmt->bind_param("i", $user_id);
        $loanStmt->execute();
        $loanResult = $loanStmt->get_result();
        $loanData = $loanResult->fetch_assoc();
        $total_loan_approved = floatval($loanData['total_loan'] ?? 0);

        // 3. Calculate reserve and available amount
        $reserve = 0.10 * $total_contribution;
        $available_contribution = $total_contribution - $total_loan_approved - $reserve;

        if ($available_contribution < 1000) {
            $_SESSION['loan_error'] = '🚫 You need at least 1,000 RWF available (after reserve and loan deductions) to apply.';
        } elseif ($loan_amount > $available_contribution) {
            $_SESSION['loan_error'] = '🚫 You can only request a loan within your available contributions (' . number_format($available_contribution, 2) . ' RWF).';
        } else {
           // 4. Check for pending or unpaid loan applications
$pendingCheck = $conn->prepare("SELECT id FROM loan_applications WHERE user_id = ? AND (status = 'pending' OR (status = 'approved' AND is_paid = 0))");
$pendingCheck->bind_param("i", $user_id);
$pendingCheck->execute();
$pendingCheck->store_result();

if ($pendingCheck->num_rows > 0) {
    $_SESSION['loan_error'] = '🚫 You already have a pending or unpaid approved loan. Please repay before applying for a new loan.';
} else{
                // 5. Calculate interest and net amount
                $interest = max($loan_amount * 0.10, 1000); // 10% or minimum 1,000 RWF
                $net_amount = $loan_amount - $interest;

                // 6. Insert loan application including id_number
                $insert = $conn->prepare("INSERT INTO loan_applications 
                    (user_id, id_number, amount, interest_first_month, purpose, repayment_period, status, request_date, created_at, interest, net_amount, is_paid) 
                    VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW(), ?, ?, 0)");

                $insert->bind_param("isddssdd", 
                    $user_id,           // i: integer
                    $id_number,         // s: string
                    $loan_amount,       // d: double
                    $interest,          // d: double (interest_first_month)
                    $loan_purpose,      // s: string
                    $repayment_period,  // s: string (or integer if your DB expects int)
                    $interest,          // d: double (interest)
                    $net_amount         // d: double
                );

                if ($insert->execute()) {
                    $_SESSION['loan_success'] = '✅ Your loan request has been submitted. Interest: ' . number_format($interest, 2) . ' RWF';
                    $_SESSION['last_loan'] = [
                        'amount' => $loan_amount,
                        'purpose' => $loan_purpose,
                        'repayment_period' => $repayment_period,
                        'request_date' => date('Y-m-d'),
                        'net_amount' => $net_amount,
                        'id_number' => $id_number
                    ];
                } else {
                    $_SESSION['loan_error'] = '🚫 Failed to submit your loan application.';
                }
            }
        }
    }

    header("Location: member_dashboard.php?section=loans");
    exit();
}

// --- GET USER NAME ---
$userStmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userData = $userResult->fetch_assoc();
$fullname = $userData ? $userData['fullname'] : 'Member';

// --- Fetch Approved Contributions ---
$contributions = [];
$contributionQuery = $conn->prepare("SELECT * FROM contributions WHERE user_id = ? AND status = 'approved'");
$contributionQuery->bind_param("i", $user_id);
$contributionQuery->execute();
$contribResult = $contributionQuery->get_result();
while ($row = $contribResult->fetch_assoc()) {
    $contributions[] = $row;
}

// --- Total Contributions ---
$totalContributions = array_sum(array_column($contributions, 'amount'));

// --- Prepare Chart Data ---
$chartLabels = [];
$chartData = [];

usort($contributions, function ($a, $b) {
    return strtotime($a['date_contributed']) <=> strtotime($b['date_contributed']);
});
foreach ($contributions as $contrib) {
    $chartLabels[] = date('Y-m-d', strtotime($contrib['date_contributed']));
    $chartData[] = (float)$contrib['amount'];
}

// --- Fetch Approved Loans ---
$loans = [];
$loanQuery = $conn->prepare("SELECT * FROM loan_applications WHERE user_id = ? ORDER BY request_date DESC");
$loanQuery->bind_param("i", $user_id);
$loanQuery->execute();
$loanResult = $loanQuery->get_result();
while ($row = $loanResult->fetch_assoc()) {
    $loans[] = $row;
}



// --- Total Approved Loan Amount ---
$totalLoanApproved = array_sum(array_column($loans, 'amount'));

// --- Calculate Available Contributions (with 10% reserve) ---
$reserve = 0.10 * $totalContributions;
$availableContributions = $totalContributions - $totalLoanApproved - $reserve;
$availableContributions = max(0, $availableContributions);


// --- Notifications ---
$userId = $_SESSION['user_id'];
$result = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$result->bind_param("i", $userId);
$result->execute();
$result->bind_result($unreadCount);
$result->fetch();
$result->close();

// --- Notifications message---
$notificationsStmt = $conn->prepare("SELECT id, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$notificationsStmt->bind_param("i", $userId);
$notificationsStmt->execute();
$notificationsResult = $notificationsStmt->get_result();
// --- Mark Notifications message---
$markRead = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
$markRead->bind_param("i", $userId);
$markRead->execute();
$markRead->close();
// --- unread Notifications message---

$userId = $_SESSION['user_id'];
$notifStmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notifStmt->bind_param("i", $userId);
$notifStmt->execute();
$notifStmt->bind_result($unreadCount);
$notifStmt->fetch();
$notifStmt->close();


// --- SET SECTION TO SHOW ---
$section = $_GET['section'] ?? 'dashboard';

// Include header
include '../includes/header.php';
?>


<!DOCTYPE html>
<html lang="en">
<head>

  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Member Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<!-- Bootstrap 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    #main-content {
  background-color: #f0f2f5;
  min-height: 100vh;
}


.dashboard-header {
  background: linear-gradient(135deg, #3b8d99, #6b6b83, #aa4b6b);
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}
.notif-approved {
        background-color: #d1e7dd; /* Light green */
        color: #0f5132; /* Dark green */
    }
    .notif-rejected {
        background-color: #f8d7da; /* Light red */
        color: #842029; /* Dark red */
    }
    .notif-pending {
        background-color: #fff3cd; /* Light yellow */
        color: #664d03; /* Dark yellow */
    }
    .notification-item {
        border-left: 4px solid transparent;
        transition: border-color 0.3s ease;
        cursor: default;
    }
    .notification-item.unread {
        border-left-color: #0d6efd; /* Bootstrap primary blue */
        font-weight: 600;
    }
    .notification-icon {
        font-size: 1.3rem;
        vertical-align: middle;
        margin-right: 0.5rem;
    }
    .notification-time {
        font-size: 0.85rem;
        color: #6c757d;
    }

.info-card {
  display: flex;
  align-items: center;
  padding: 20px;
  background: #fff;
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
  transition: all 0.3s ease;
}

.info-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
}

.card-icon {
  width: 55px;
  height: 55px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 1.5rem;
  margin-right: 15px;
}

      .btn-green-bg {
    background-color: #02360eff !important;
    color: white !important;
    border-color:  #011606ff !important;
  }
  .btn-green-bg:hover {
    background-color:  #011606ff !important;
    border-color:  #011606ff !important;
    color: white !important;
  }
    /* ... your existing CSS styles unchanged ... */
    #sidebar {
      width: 220px;
      background: #0d6efd;
      color: white;
      height: 100vh;
      position: fixed;
      padding-top: 1.5rem;
    }
    #sidebar .nav-link {
      color: white;
      font-weight: 600;
      padding: 12px 20px;
      transition: background 0.3s ease;
    }
    #sidebar .nav-link:hover,
    #sidebar .nav-link.active {
      background: #0846c1;
      color: white;
    }
    #main-content {
      margin-left: 220px;
      padding: 2rem 2.5rem;
    }
    .dashboard-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
    }
    .summary-card {
      background: white;
      padding: 1.5rem;
      border-radius: 10px;
      box-shadow: 0 3px 10px rgb(0 0 0 / 0.1);
      text-align: center;
      margin-bottom: 1.5rem;
      transition: background-color 0.3s ease, box-shadow 0.3s ease;
    }
    .summary-card h3 {
      font-weight: 700;
      font-size: 2.5rem;
      margin-bottom: 0.2rem;
    }
    .summary-card p {
      font-weight: 600;
      color: #555;
    }
    .summary-card-link {
      text-decoration: none;
      color: inherit;
      cursor: pointer;
      display: block;
      border-radius: 10px;
    }
    .summary-card-link:hover, 
    .summary-card-link:focus {
      background-color: #e0e7ff;
      box-shadow: 0 8px 15px rgb(0 0 0 / 0.15);
      text-decoration: none;
      color: inherit;
    }
    .active-loans-card {
      background: linear-gradient(135deg, #191b87ff, #14532d);
      color: white;
    }
    .active-loans-card:hover, 
    .active-loans-card:focus {
      box-shadow: 0 8px 20px rgb(0 0 0 / 0.25);
    }
    table thead {
      background-color: #0d6efd;
      color: white;
    }
    table tbody tr:hover {
      background-color: #e9f3ff;
    }
    @media (max-width: 768px) {
      #sidebar {
        width: 100%;
        height: auto;
        position: relative;
        padding: 0.5rem 0;
      }
      #main-content {
        margin-left: 0;
        padding: 1rem;
      }
      .dashboard-header {
        flex-direction: column;
        gap: 1rem;
      }
    }
  </style>

  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>
<body>

<?php
$unreadCount = 0;
if (!empty($notifications)) {
  foreach ($notifications as $note) {
    if (!$note['is_read']) {
      $unreadCount++;
    }
  }
}
?>


<!-- Sidebar -->
<nav id="sidebar" class="d-flex flex-column">
  <h4 class="text-center mb-4 fw-bold">My Dashboard</h4>
  <a href="?section=dashboard" class="nav-link <?= $section === 'dashboard' ? 'active' : '' ?>">
    <i class="bi bi-speedometer2 me-2"></i> Dashboard
  </a>
  <a href="?section=contributions" class="nav-link <?= $section === 'contributions' ? 'active' : '' ?>">
    <i class="bi bi-cash-stack me-2"></i> Contributions
  </a>
  <a href="?section=loans" class="nav-link <?= $section === 'loans' ? 'active' : '' ?>">
    <i class="bi bi-wallet2 me-2"></i> Apply Loans
  </a>
  <a href="?section=view_loan_requests" class="nav-link <?= $section === 'view_loan_requests' ? 'active' : '' ?>">
    <i class="bi bi-file-earmark-text me-2"></i> View Loan Requests
  </a>
    <a href="?section=notifications" class="nav-link position-relative <?= $section === 'notifications' ? 'active' : '' ?>">
  <i class="bi bi-bell<?= $unreadCount > 0 ? '-fill text-danger' : '' ?> me-2"></i> Notifications
  <?php if ($unreadCount > 0): ?>
    
  <?php endif; ?>
</a>

  
  <a href="../logout.php" class="nav-link"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</nav>

<div class="container py-5" id="main-content">
  <!-- Header -->
  <div class="dashboard-header text-white rounded-4 p-4 mb-4">
    <h2 class="mb-0">Welcome, <?= htmlspecialchars($fullname) ?></h2>
    <small class="text-light">Manage your account below</small>
  </div>

 <!-- Dashboard Cards -->
<?php if ($section === 'dashboard'): ?>
  <div class="row mb-5">

    <!-- Total Contributions Card -->
    <div class="col-md-3">
      <a href="?section=contributions" class="summary-card-link">
        <div class="summary-card">
          <h3>
            <?php 
              $totalContrib = array_sum(array_column($contributions, 'amount'));
              echo number_format($totalContrib, 2) . " RWF";
            ?>
          </h3>
          <p>Total Contributions</p>
        </div>
      </a>
    </div>

    <!-- Total Approved Loans Card -->
    <div class="col-md-3">
      <a href="?section=loans" class="summary-card-link">
        <div class="summary-card bg-warning text-white">
          <h3>
            <?php 
              $totalApprovedLoans = 0;
              foreach ($loans as $loan) {
                if ($loan['status'] === 'approved') {
                  $totalApprovedLoans += $loan['amount'];
                }
              }
              echo number_format($totalApprovedLoans, 2) . " RWF";
            ?>
          </h3>
          <p>Active Approved Loans</p>
        </div>
      </a>
    </div>

    <!-- Available Contribution Balance Card -->
    <div class="col-md-3">
      <div class="summary-card bg-light border border-success">
        <h3>
          <?php
            $availableBalance = $totalContrib - $totalApprovedLoans;
            echo number_format($availableBalance, 2) . " RWF";
          ?>
        </h3>
        <p class="<?= $availableBalance <= 0 ? 'text-danger' : 'text-muted' ?>">
          <?= $availableBalance <= 0 ? 'No balance available for new loans' : 'Available Contribution Balance' ?>
        </p>
      </div>
    </div>

    <!-- New: Available Loan Limit Card -->
    <div class="col-md-3">
      <div class="summary-card bg-info text-white">
        <h3>
          <?php
            $minReserve = $totalContrib * 0.10;
            $availableLoanLimit = $totalContrib - $totalApprovedLoans - $minReserve;
            $availableLoanLimit = max(0, $availableLoanLimit); // prevent negative
            echo number_format($availableLoanLimit, 2) . " RWF";
          ?>
        </h3>
        <p>Available Loan Limit</p>
      </div>
    </div>

  </div>

  <!-- Contribution Chart -->
  <div class="mb-5" style="height: 300px;">
    <h4>Your Contribution History</h4>
    <canvas id="contributionChart"></canvas>
  </div>
<?php endif; ?>


  <!-- Contributions Section -->
  <?php if ($section === 'contributions'): ?>
  <section id="contributions" class="mb-5">
    <h4 class="mb-3">Contribution History</h4>

    <?php if (count($contributions) > 0): ?>
    <div class="table-responsive shadow rounded">
      <table class="table table-striped table-hover align-middle">
        <thead class="table-primary">
          <tr>
            <th scope="col" style="width: 50px;">#</th>
            <th scope="col">Amount (RWF)</th>
            <th scope="col">Date</th>
            <th scope="col" style="width: 120px;">status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($contributions as $index => $contrib): ?>
          <tr>
            <th scope="row"><?= $index + 1 ?></th>
            <td><?= number_format($contrib['amount'], 2) ?></td>
            <td><?= date('Y-m-d', strtotime($contrib['date_contributed'])) ?></td>
            <td>
              <button class="btn btn-sm btn-primary" onclick="return confirm">
                confirmed
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  
 <a href="member_dashboard.php?section=contributions&download=1" class="btn btn-green-bg mb-3">
  <i class="bi bi-download"></i> Download Contributions (CSV)
</a>

    <?php else: ?>
      <p class="text-muted">No contributions found.</p>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  
 <!-- Loans Section -->
<?php if ($section === 'loans'): ?>
<section id="apply-loan" class="mb-5">
  <h4 class="mb-3">Apply for a Loan</h4>

  <!-- Success Message -->
  <?php if (isset($_SESSION['loan_success'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['loan_success']) ?></div>

    <?php if (isset($_SESSION['last_loan'])): 
      $lastLoan = $_SESSION['last_loan'];
    ?>
    <div class="card mb-4 shadow-sm border-success rounded-3 p-3">
      <h5>Submitted Loan Details</h5>
      <ul class="list-unstyled mb-0">
        <li><strong>Amount:</strong> <?= number_format($lastLoan['amount'], 2) ?> RWF</li>
        <li><strong>Purpose:</strong> <?= htmlspecialchars($lastLoan['purpose']) ?></li>
        <li><strong>Repayment Period:</strong> <?= htmlspecialchars($lastLoan['repayment_period']) ?> months</li>
        <li><strong>Request Date:</strong> <?= htmlspecialchars($lastLoan['request_date']) ?></li>
      </ul>
    </div>
    <?php 
      unset($_SESSION['last_loan']); // clear after showing
    endif; ?>
    <?php unset($_SESSION['loan_success']); ?>
  <?php endif; ?>

  <!-- Error Message -->
  <?php if (isset($_SESSION['loan_error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['loan_error']) ?></div>
    <?php unset($_SESSION['loan_error']); ?>
  <?php endif; ?>

  <!-- Contribution Summary -->
<?php
// Contributions
$contributions = [];
if ($contributionQuery = $conn->prepare("SELECT amount FROM contributions WHERE user_id = ? AND status = 'approved'")) {
    $contributionQuery->bind_param("i", $user_id);
    $contributionQuery->execute();
    $contributionQuery->bind_result($amount);
    while ($contributionQuery->fetch()) {
        $contributions[] = ['amount' => $amount];
    }
    $contributionQuery->close();
} else {
    die("Error in contribution query: " . $conn->error);
}
$totalContributed = array_sum(array_column($contributions, 'amount'));

// Loans
$loans = [];
if ($loanQuery = $conn->prepare("SELECT amount FROM loan_applications WHERE user_id = ? AND status = 'approved'")) {
    $loanQuery->bind_param("i", $user_id);
    $loanQuery->execute();
    $loanQuery->bind_result($loan_amount);
    while ($loanQuery->fetch()) {
        $loans[] = ['amount' => $loan_amount];
    }
    $loanQuery->close();
} else {
    die("Error in loan query: " . $conn->error);
}
$totalLoanApproved = array_sum(array_column($loans, 'amount'));

// Reserve and Available Contribution
$reserve = 0.1 * $totalContributed;
$availableContributions = max(0, $totalContributed - $totalLoanApproved - $reserve);
?>


  <?php if ($totalContributed == 0): ?>
    <div class="alert alert-warning">
      <strong>Note:</strong> You currently have <strong>no contributions</strong>. You may still apply for a loan. Minimum loan amount is <strong>1,000 RWF</strong>.
    </div>
  <?php else: ?>
    <div class="alert alert-info">
      Your approved contributions: <strong><?= number_format($totalContributed, 2) ?> RWF</strong><br>
      10% reserve: <strong><?= number_format($reserve, 2) ?> RWF</strong><br>
      Outstanding loan(s): <strong><?= number_format($totalLoanApproved, 2) ?> RWF</strong><br>
      <hr class="my-2">
      <strong>Available for Loan:</strong> <?= number_format($availableContributions, 2) ?> RWF
    </div>
  <?php endif; ?>

 <!-- Loan Application Form -->
<form action="member_dashboard.php?section=loans" method="POST" id="loanForm">
  
  <!-- ID Number -->
  <div class="mb-3">
    <label for="idNumber" class="form-label fw-bold">ID Number</label>
    <input type="text" class="form-control" id="idNumber" name="id_number" required pattern="\d{16}" maxlength="16" placeholder="Enter 16-digit national ID">
    <div class="form-text">Enter your 16-digit national ID number</div>
  </div>

  <!-- Loan Amount -->
  <div class="mb-3">
    <label for="loanAmount" class="form-label fw-bold">Loan Amount (RWF)</label>
    <input type="number" class="form-control" id="loanAmount" name="loan_amount" required min="1000" step="1000" placeholder="Minimum 1,000 RWF">
    <div class="form-text">Minimum loan amount is 1,000 RWF</div>
  </div>

  <!-- Purpose -->
  <div class="mb-3">
    <label for="loanPurpose" class="form-label fw-bold">Purpose of Loan</label>
    <textarea class="form-control" id="loanPurpose" name="loan_purpose" rows="3" required></textarea>
  </div>

  <!-- Repayment Period -->
  <div class="mb-3">
    <label for="repaymentPeriod" class="form-label fw-bold">Repayment Period (Months)</label>
    <select class="form-select" id="repaymentPeriod" name="repayment_period" required>
      <option value="">Select period</option>
      <option value="3">3 Months</option>
      <option value="6">6 Months</option>
      <option value="12">12 Months</option>
      <option value="24">24 Months</option>
    </select>
  </div>

  <!-- Real-Time Breakdown -->
 <div class="alert alert-secondary" id="loanSummary" style="display:none;">
  <strong>Loan Summary:</strong><br>
  Max Loan You Can Apply: <span id="maxLoan"></span><br>
  Interest (10%): <span id="interest"></span><br>
  Net Amount to Receive: <span id="netAmount"></span><br>
  Total Repayment: <span id="totalRepayment"></span><br>
  Monthly Repayment: <span id="monthlyRepayment"></span>
</div>


  <button type="submit" class="btn btn-primary" id="submitLoanBtn">
    <i class="bi bi-send"></i> Submit Application
  </button>
</form>

<script>
  // Real-time loan summary calculation
  const loanAmountInput = document.getElementById('loanAmount');
  const repaymentPeriodSelect = document.getElementById('repaymentPeriod');
  const loanSummaryDiv = document.getElementById('loanSummary');
  const interestSpan = document.getElementById('interest');
  const netAmountSpan = document.getElementById('netAmount');
  const totalRepaymentSpan = document.getElementById('totalRepayment');
  const monthlyRepaymentSpan = document.getElementById('monthlyRepayment');

  function formatCurrency(value) {
    return value.toLocaleString('en-US', { minimumFractionDigits: 2 });
  }

  function updateLoanSummary() {
    const loanAmount = parseFloat(loanAmountInput.value);
    const repaymentPeriod = parseInt(repaymentPeriodSelect.value);

    if (isNaN(loanAmount) || loanAmount < 1000 || isNaN(repaymentPeriod)) {
      loanSummaryDiv.style.display = 'none';
      return;
    }

    // Interest is max(10% of loan amount, 1000 RWF)
    const interest = Math.max(loanAmount * 0.10, 1000);
    const netAmount = loanAmount - interest;
    // Total repayment includes interest
    const totalRepayment = loanAmount + interest;
    const monthlyRepayment = totalRepayment / repaymentPeriod;

    interestSpan.textContent = formatCurrency(interest);
    netAmountSpan.textContent = formatCurrency(netAmount);
    totalRepaymentSpan.textContent = formatCurrency(totalRepayment);
    monthlyRepaymentSpan.textContent = formatCurrency(monthlyRepayment);

    loanSummaryDiv.style.display = 'block';
  }

  loanAmountInput.addEventListener('input', updateLoanSummary);
  repaymentPeriodSelect.addEventListener('change', updateLoanSummary);
</script>


    </div>
  </div>
</section>

<!-- JS for Downloading Loan Form as PDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
document.getElementById('downloadLoanForm').addEventListener('click', function() {
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF();

  const loanAmount = lastLoanData?.amount 
    ? Number(lastLoanData.amount).toLocaleString(undefined, {minimumFractionDigits: 2}) 
    : (document.getElementById('loanAmount').value || 'Not filled');

  const loanPurpose = lastLoanData?.purpose 
    || document.getElementById('loanPurpose').value 
    || 'Not filled';

  const repaymentPeriod = lastLoanData?.repayment_period 
    ? lastLoanData.repayment_period + ' months' 
    : (document.getElementById('repaymentPeriod').value 
        ? document.getElementById('repaymentPeriod').value + ' months' 
        : 'Not selected');

  const requestDate = lastLoanData?.request_date || new Date().toLocaleDateString();

  doc.setFontSize(16);
  doc.text("Loan Application Form", 20, 20);
  doc.setFontSize(12);
  doc.text(`Amount: ${loanAmount} RWF`, 20, 40);
  doc.text(`Purpose: ${loanPurpose}`, 20, 50);
  doc.text(`Repayment Period: ${repaymentPeriod}`, 20, 60);
  doc.text(`Request Date: ${requestDate}`, 20, 70);

  doc.save("loan_application.pdf");
});
</script>
<?php endif; ?>


 <!-- View loan requests -->
<?php if ($section === 'view_loan_requests'): ?>
<section id="view-loan-requests" class="mb-5">
  <h4>My Loan Requests</h4>

  <?php if (!empty($loans)): ?>
  <table class="table table-bordered table-striped shadow-sm">
    <thead>
      <tr>
        <th>#</th>
        <th>ID Number</th>
        <th>Amount (RWF)</th>
        <th>Interest (RWF)</th>
        <th>Net Amount (RWF)</th>
        <th>Purpose</th>
        <th>Repayment Period (Months)</th>
        <th>Status</th>
        <th>Requested On</th>
      </tr>
    </thead>
    <tbody>
      <?php 
      $count = 1;
      foreach ($loans as $loan): 
      ?>
      <tr>
        <td><?= $count++; ?></td>
        <td><?= htmlspecialchars($loan['id_number'] ?? 'N/A'); ?></td>
        <td><?= number_format($loan['amount'], 2); ?></td>
        <td><?= number_format($loan['interest'], 2); ?></td>
        <td><?= number_format($loan['net_amount'], 2); ?></td>
        <td><?= htmlspecialchars($loan['purpose']); ?></td>
        <td><?= htmlspecialchars($loan['repayment_period']); ?></td>
        <td>
          <span class="badge 
            <?= $loan['status'] === 'pending' ? 'bg-warning text-dark' : 
                 ($loan['status'] === 'approved' ? 'bg-success' : 'bg-danger') ?>">
            <?= ucfirst($loan['status']); ?>
          </span>
        </td>
        <td><?= htmlspecialchars($loan['request_date'] ?? $loan['applied_at']); ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
    <p class="text-muted">No loan requests found.</p>
  <?php endif; ?>
 </section>
 <?php endif; ?>
</main>

<script>
  const ctx = document.getElementById('contributionChart').getContext('2d');
  const contributionChart = new Chart(ctx, {
      type: 'line',
      data: {
          labels: <?= json_encode($chartLabels) ?>,
          datasets: [{
              label: 'Contribution Amount (RWF)',
              data: <?= json_encode($chartData) ?>,
              backgroundColor: 'rgba(13, 110, 253, 0.2)',
              borderColor: 'rgba(13, 110, 253, 1)',
              borderWidth: 2,
              fill: true,
              tension: 0.3,
              pointRadius: 4,
              pointHoverRadius: 6
          }]
      },
      options: {
          scales: {
              x: {
                  title: {
                      display: true,
                      text: 'Date'
                  },
                  ticks: {
                    maxRotation: 45,
                    minRotation: 45
                  }
              },
              y: {
                  title: {
                      display: true,
                      text: 'Amount (RWF)'
                  },
                  beginAtZero: true
              }
          },
          plugins: {
            legend: {
              display: true,
              position: 'top'
            }
          },
          responsive: true,
          maintainAspectRatio: false
      }
  });
</script>

<h3>Notifications</h3>
<?php if ($notificationsResult->num_rows > 0): ?>
    <ul class="list-group">
    <?php while ($notif = $notificationsResult->fetch_assoc()):
        // Detect status from message text
        $msgLower = strtolower($notif['message']);
        if (strpos($msgLower, 'approved') !== false) {
            $statusClass = 'notif-approved';
            $icon = '<i class="bi bi-check-circle-fill text-success notification-icon"></i>';
        } elseif (strpos($msgLower, 'rejected') !== false) {
            $statusClass = 'notif-rejected';
            $icon = '<i class="bi bi-x-circle-fill text-danger notification-icon"></i>';
        } else {
            $statusClass = 'notif-pending';
            $icon = '<i class="bi bi-clock-fill text-warning notification-icon"></i>';
        }
        $unreadClass = $notif['is_read'] == 0 ? 'unread' : '';
    ?>
        <li class="list-group-item notification-item <?= $statusClass . ' ' . $unreadClass ?>">
            <?= $icon ?>
            <span><?= $notif['message'] ?></span>
            <small class="d-block notification-time"><?= date('Y-m-d H:i', strtotime($notif['created_at'])) ?></small>
        </li>
    <?php endwhile; ?>
    </ul>
<?php else: ?>
    <p>No notifications yet.</p>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php include '../includes/footer.php'; ?>
