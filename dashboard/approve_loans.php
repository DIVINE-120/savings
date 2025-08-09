<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'accountant'])) {
    header("Location: ../login.php");
    exit;
}

include '../config/db.php';
include '../includes/header.php';

// PHPMailer imports
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

// Function to send approval email
function sendApprovalEmail($email, $name, $amount) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'bydivine45@gmail.com';   // Your Gmail
        $mail->Password   = 'lmpvnlxycbvmxwqn';       
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('bydivine45@gmail.com', 'Contribution & Loan System');
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Your Loan Has Been Approved';
        $mail->Body    = "Hello $name,<br><br>Your loan of <strong>RWF $amount</strong> has been approved.<br><br>Thank you.";

        $mail->send();
    } catch (Exception $e) {
        error_log("Email failed to send: " . $mail->ErrorInfo);
    }
}

// Handle reject loan form submission from modal
if (isset($_POST['reject_submit'], $_POST['loan_id'], $_POST['rejection_reason'])) {
    $loan_id = (int) $_POST['loan_id'];
    $reason = trim($_POST['rejection_reason']);
    $admin_id = $_SESSION['user_id'];

    if ($reason === '') {
        $_SESSION['error'] = "Rejection reason is required.";
        header("Location: approve_loans.php");
        exit;
    }

    // Get loan and user info
    $stmt = $conn->prepare("SELECT la.amount, u.fullname, u.email FROM loan_applications la JOIN users u ON la.user_id = u.id WHERE la.id = ?");
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $loan = $result->fetch_assoc();
    $stmt->close();

    if (!$loan) {
        $_SESSION['error'] = "Loan not found.";
        header("Location: approve_loans.php");
        exit;
    }

    // Update loan status and rejection reason
    $stmt = $conn->prepare("UPDATE loan_applications SET status = 'rejected', rejection_reason = ?, reviewed_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $reason, $loan_id);
    if ($stmt->execute()) {
        // Send rejection email with reason
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'bydivine45@gmail.com';
            $mail->Password   = 'lmpvnlxycbvmxwqn';
            $mail->SMTPSecure = 'tls';
            $mail->Port       = 587;

            $mail->setFrom('bydivine45@gmail.com', 'Contribution & Loan System');
            $mail->addAddress($loan['email'], $loan['fullname']);

            $mail->isHTML(true);
            $mail->Subject = 'Your Loan Has Been Rejected';
            $mail->Body    = "
                Hello {$loan['fullname']},<br><br>
                Your loan application for <strong>RWF " . number_format($loan['amount'], 2) . "</strong> has been <strong>rejected</strong>.<br>
                Reason: <em>" . htmlspecialchars($reason) . "</em><br><br>
                Please contact the admin for more details.<br><br>
                Thank you.
            ";

            $mail->send();
            $_SESSION['success'] = "Loan rejected and email sent.";
        } catch (Exception $e) {
            $_SESSION['error'] = "Loan rejected but email sending failed: {$mail->ErrorInfo}";
        }
    } else {
        $_SESSION['error'] = "Failed to update loan status.";
    }
    header("Location: approve_loans.php");
    exit;
}

// Handle approve/reject action (approve only now)
if (isset($_GET['id'], $_GET['action'])) {
    $loan_id = (int) $_GET['id'];
    $action = $_GET['action'];

    if ($action === 'approve') {
        $status = 'approved';

        // Get loan and user info
        $stmt = $conn->prepare("SELECT la.amount, u.fullname, u.email FROM loan_applications la JOIN users u ON la.user_id = u.id WHERE la.id = ?");
        $stmt->bind_param("i", $loan_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $loan = $result->fetch_assoc();
        $stmt->close();

        if ($loan) {
            // Update loan status
            $stmt = $conn->prepare("UPDATE loan_applications SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $loan_id);
            if ($stmt->execute()) {
                sendApprovalEmail($loan['email'], $loan['fullname'], number_format($loan['amount'], 2));
                $_SESSION['success'] = "Loan successfully approved.";
            } else {
                $_SESSION['error'] = "Failed to update loan status.";
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "Loan not found.";
        }
        header("Location: approve_loans.php");
        exit;
    }
}

// Fetch loans with optional status filter
$statusFilter = $_GET['status'] ?? '';
$allowedStatuses = ['pending', 'approved', 'rejected'];

$query = "SELECT la.id, la.amount, la.purpose, la.status, la.date_requested, u.fullname, u.email
          FROM loan_applications la
          JOIN users u ON la.user_id = u.id";

if (in_array($statusFilter, $allowedStatuses)) {
    $query .= " WHERE la.status = '" . $conn->real_escape_string($statusFilter) . "'";
}

$query .= " ORDER BY la.date_requested DESC";

$loans = $conn->query($query);
?>

<div class="container mt-5">
    <h3 class="mb-4">Approve or Reject Loans</h3>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filter dropdown -->
    <form method="get" class="mb-3">
        <label for="filter" class="form-label">Filter by Status:</label>
        <select name="status" id="filter" class="form-select" onchange="this.form.submit()">
            <option value="">All</option>
            <option value="pending" <?= ($statusFilter === 'pending') ? 'selected' : '' ?>>Pending</option>
            <option value="approved" <?= ($statusFilter === 'approved') ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= ($statusFilter === 'rejected') ? 'selected' : '' ?>>Rejected</option>
        </select>
    </form>

    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle">
            <thead class="table-dark text-center">
                <tr>
                    <th>#</th>
                    <th>Member</th>
                    <th>Email</th>
                    <th>Amount (RWF)</th>
                    <th>Purpose</th>
                    <th>Status</th>
                    <th>Requested At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($loans && $loans->num_rows > 0): 
                    $count = 1;
                    while ($row = $loans->fetch_assoc()): ?>
                    <tr>
                        <td><?= $count++ ?></td>
                        <td><?= htmlspecialchars($row['fullname']) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= number_format($row['amount'], 2) ?></td>
                        <td><?= htmlspecialchars($row['purpose']) ?></td>
                        <td>
                            <span class="badge bg-<?= 
                                $row['status'] === 'approved' ? 'success' : 
                                ($row['status'] === 'rejected' ? 'danger' : 'warning') ?>">
                                <?= ucfirst($row['status']) ?>
                            </span>
                        </td>
                        <td><?= date('Y-m-d', strtotime($row['date_requested'])) ?></td>
                        <td class="text-center">
                            <?php if ($row['status'] === 'pending'): ?>
                                <a href="approve_loans.php?id=<?= $row['id'] ?>&action=approve" class="btn btn-success btn-sm">Approve</a>
                                <button 
                                  class="btn btn-danger btn-sm btnReject" 
                                  data-loanid="<?= $row['id'] ?>" 
                                  data-bs-toggle="modal" 
                                  data-bs-target="#rejectLoanModal">
                                  Reject
                                </button>
                            <?php else: ?>
                                <span class="text-muted small">No actions</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; 
                else: ?>
                    <tr>
                        <td colspan="8" class="text-center">No loan requests found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Reject Loan Modal -->
<div class="modal fade" id="rejectLoanModal" tabindex="-1" aria-labelledby="rejectLoanModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="rejectLoanForm" method="post" action="approve_loans.php">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="rejectLoanModalLabel">Reject Loan Application</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="loan_id" id="modalLoanId" value="">
          <div class="mb-3">
            <label for="rejection_reason" class="form-label">Rejection Reason</label>
            <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="4" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="reject_submit" class="btn btn-danger">Reject Loan</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const rejectButtons = document.querySelectorAll('.btnReject');
  const modalLoanIdInput = document.getElementById('modalLoanId');

  rejectButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      const loanId = btn.getAttribute('data-loanid');
      modalLoanIdInput.value = loanId;
      // Clear previous reason input
      document.getElementById('rejection_reason').value = '';
    });
  });
});
</script>

<?php include '../includes/footer.php'; ?>
