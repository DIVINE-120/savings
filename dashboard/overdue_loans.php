<?php
session_start();
include '../config/db.php';

$pageTitle = "Overdue Loans";
include '../includes/header.php';

// Get today's date
$today = date('Y-m-d');

// Fetch overdue loans
$sql = "SELECT la.*, u.fullname, u.email, u.phone
        FROM loan_applications la
        JOIN users u ON la.user_id = u.id
        WHERE la.status = 'approved' 
          AND la.is_paid = 0 
          AND la.request_date < ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container mt-5">
  <h4 class="mb-4">📌 Overdue Loans</h4>

  <?php if ($result->num_rows > 0): ?>
    <div class="table-responsive shadow-sm">
      <table class="table table-bordered table-striped">
        <thead>
          <tr>
            <th>Member Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Loan Amount</th>
            <th>Net Amount</th>
            <th>Interest (RWF)</th>
            <th>Repayment Date</th>
            <th>Applied On</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td><?= htmlspecialchars($row['fullname']) ?></td>
              <td><?= htmlspecialchars($row['email']) ?></td>
              <td><?= htmlspecialchars($row['phone']) ?></td>
              <td><?= number_format($row['amount']) ?> RWF</td>
              <td><?= number_format($row['net_amount']) ?> RWF</td>
              <td><?= number_format($row['interest']) ?> RWF</td>
              <td><?= htmlspecialchars($row['request_date']) ?></td>
              <td><?= htmlspecialchars($row['applied_at']) ?></td>
              <td><span class="badge bg-danger">Overdue</span></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="alert alert-info">📌 Overdue Loans<br>No overdue loans found.</div>
  <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
