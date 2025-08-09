<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /Online_contribution_savings/login.php");
    exit();
}

// Connect to database
$conn = mysqli_connect("localhost", "root", "", "onlinesavingsdb");
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Get current user ID
$user_id = $_SESSION['user_id'];

// Fetch user info
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt_user = $conn->prepare($user_query);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user_result = $stmt_user->get_result();
$user = $user_result->fetch_assoc();

// Fetch contributions
$contributions_query = "SELECT * FROM contributions WHERE user_id = ? ORDER BY date_contributed DESC";
$stmt_contributions = $conn->prepare($contributions_query);
$stmt_contributions->bind_param("i", $user_id);
$stmt_contributions->execute();
$contributions = $stmt_contributions->get_result();

// Fetch loans from loan_applications
$loans_query = "SELECT * FROM loan_applications WHERE user_id = ? ORDER BY applied_at DESC";
$stmt_loans = $conn->prepare($loans_query);
$stmt_loans->bind_param("i", $user_id);
$stmt_loans->execute();
$loans = $stmt_loans->get_result();

// Include header
include_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
  <div class="profile-box bg-white p-4 rounded shadow-sm">
    <h3 class="text-primary">👤 User Profile</h3>
    <p><strong>Full Name:</strong> <?= htmlspecialchars($user['fullname'] ?? 'N/A') ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($user['email'] ?? 'N/A') ?></p>
    <p><strong>Phone:</strong> <?= htmlspecialchars($user['phone'] ?? 'N/A') ?></p>
    <p><strong>Joined:</strong> <?= isset($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : 'N/A' ?></p>

    <hr>

    <h5 class="mt-4">💰 Your Contributions</h5>
    <table class="table table-bordered">
      <thead class="table-primary">
        <tr>
          <th>Date</th>
          <th>Amount</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = mysqli_fetch_assoc($contributions)) : ?>
          <tr>
            <td><?= isset($row['date_contributed']) ? date('d M Y', strtotime($row['date_contributed'])) : 'N/A' ?></td>
            <td><?= number_format($row['amount'] ?? 0, 2) ?> RWF</td>
            <td><?= ucfirst(htmlspecialchars($row['status'] ?? 'N/A')) ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>

    <h5 class="mt-4">📄 Your Loan Applications</h5>
    <table class="table table-bordered">
      <thead class="table-primary">
        <tr>
          <th>Applied On</th>
          <th>Amount</th>
          <th>Net Amount</th>
          <th>Interest</th>
          <th>Repayment Due</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($loan = mysqli_fetch_assoc($loans)) : ?>
          <tr>
            <td><?= isset($loan['applied_at']) ? date('d M Y', strtotime($loan['applied_at'])) : 'N/A' ?></td>
            <td><?= number_format($loan['amount'] ?? 0, 2) ?> RWF</td>
            <td><?= number_format($loan['net_amount'] ?? 0, 2) ?> RWF</td>
            <td><?= number_format($loan['interest'] ?? 0, 2) ?> RWF</td>
            <td><?= isset($loan['due_date']) ? date('d M Y', strtotime($loan['due_date'])) : 'N/A' ?></td>
            <td><?= ucfirst(htmlspecialchars($loan['status'] ?? 'N/A')) ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
// Include footer
include_once __DIR__ . '/../includes/footer.php';
?>
