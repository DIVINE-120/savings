<?php 
session_start();

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'accountant'])) {
    header("Location: ../login.php");
    exit();
}

include '../config/db.php';
include '../includes/header.php';
// include '../includes/sidebar.php'; // Commented out because file does not exist

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

// Email sender
function sendContributionEmail($email, $name, $amount, $status, $date) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'bydivine45@gmail.com'; // your email
        $mail->Password   = 'lmpvnlxycbvmxwqn';      // your app password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('bydivine45@gmail.com', 'Contribution & Loan System');
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Your Contribution Status';

        $statusText = ucfirst($status);
        $mail->Body = "Hello $name,<br><br>Your contribution of <strong>RWF $amount</strong> on <strong>$date</strong> has been <strong>$statusText</strong>.<br><br>Thank you.";
        $mail->send();
    } catch (Exception $e) {
        error_log("Email Error: " . $mail->ErrorInfo);
    }
}

// Insert notification for member (updated to your full table structure)
function insertNotification($conn, $userId, $title, $message, $link = '#') {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, link, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
    $stmt->bind_param("isss", $userId, $title, $message, $link);
    $stmt->execute();
    $stmt->close();
}

// Handle approval or rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $contribution_id = $_POST['contribution_id'];
    $action = $_POST['action'];
    $admin_id = $_SESSION['user_id'];

    $status = ($action === 'approve') ? 'approved' : 'rejected';

    // Check current status first and get user info
    $check = $conn->prepare("SELECT c.status, u.email, u.fullname, c.amount, c.date_contributed, c.user_id FROM contributions c JOIN users u ON c.user_id = u.id WHERE c.id = ?");
    $check->bind_param("i", $contribution_id);
    $check->execute();
    $result = $check->get_result();
    $contribution = $result->fetch_assoc();
    $check->close();

    if ($contribution && $contribution['status'] === 'pending') {
        $stmt = $conn->prepare("UPDATE contributions SET status = ?, approved_by = ? WHERE id = ?");
        $stmt->bind_param("sii", $status, $admin_id, $contribution_id);
        if ($stmt->execute()) {
            // Send email
            sendContributionEmail(
                $contribution['email'],
                $contribution['fullname'],
                number_format($contribution['amount'], 2),
                $status,
                $contribution['date_contributed']
            );

            // Prepare notification message
            // Get approver's fullname for notification
            $approverStmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
            $approverStmt->bind_param("i", $admin_id);
            $approverStmt->execute();
            $approverStmt->bind_result($approverName);
            $approverStmt->fetch();
            $approverStmt->close();

            $notifTitle = "Contribution " . ucfirst($status);
            $notifMessage = "Your contribution of RWF " . number_format($contribution['amount'], 2) . " on " . $contribution['date_contributed'] . " was <strong>" . ucfirst($status) . "</strong> by " . htmlspecialchars($approverName) . ".";
            $notifLink = "member_dashboard.php?section=contributions";

            insertNotification($conn, $contribution['user_id'], $notifTitle, $notifMessage, $notifLink);

            $_SESSION['success'] = "Contribution successfully $status.";
        } else {
            $_SESSION['error'] = "Failed to update contribution status.";
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Contribution is already processed or not found.";
    }

    header("Location: approve_contributions.php");
    exit();
}

// Notification count of new (pending) contributions
$notifResult = $conn->query("SELECT COUNT(*) AS pending_count FROM contributions WHERE status = 'pending'");
$notifCount = 0;
if ($notifResult) {
    $notifRow = $notifResult->fetch_assoc();
    $notifCount = $notifRow['pending_count'];
}

// Filtering/search form inputs
$search_member = $_GET['member'] ?? '';
$search_start_date = $_GET['start_date'] ?? '';
$search_end_date = $_GET['end_date'] ?? '';

// Prepare SQL with filters
$sql = "
    SELECT 
        c.id, 
        u.fullname AS user_name, 
        u.email,
        c.amount, 
        c.date_contributed, 
        c.status,
        ad.fullname AS added_by_name
    FROM contributions c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN users ad ON c.added_by = ad.id
    WHERE 1=1
";

$params = [];
$types = "";

// Filter by member name (partial match)
if (!empty($search_member)) {
    $sql .= " AND u.fullname LIKE ?";
    $params[] = "%$search_member%";
    $types .= "s";
}

// Filter by date range
if (!empty($search_start_date)) {
    $sql .= " AND c.date_contributed >= ?";
    $params[] = $search_start_date;
    $types .= "s";
}
if (!empty($search_end_date)) {
    $sql .= " AND c.date_contributed <= ?";
    $params[] = $search_end_date;
    $types .= "s";
}

$sql .= " ORDER BY c.date_contributed DESC";

$stmt = $conn->prepare($sql);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

?>

<div class="container mt-5">
    <h3>Report of Members waiting to be Approve or Reject Contributions</h3>

    <?php if ($notifCount > 0): ?>
        <div class="alert alert-info">
            You have <strong><?= $notifCount ?></strong> new pending contributions to review.
        </div>
    <?php endif; ?>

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

    <!-- Search/filter form -->
    <form method="get" class="row g-3 mb-4">
        <div class="col-md-4">
            <input type="text" name="member" class="form-control" placeholder="Search by Member Name" value="<?= htmlspecialchars($search_member) ?>">
        </div>
        <div class="col-md-3">
            <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($search_start_date) ?>">
        </div>
        <div class="col-md-3">
            <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($search_end_date) ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filter</button>
        </div>
    </form>

    <table class="table table-bordered mt-3">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Member Name</th>
                <th>Amount</th>
                <th>Date</th>
                <th>Status</th>
                <th>Added By</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $i = 1;
            while ($row = $result->fetch_assoc()) {
                echo "<tr>
                        <td>{$i}</td>
                        <td>" . htmlspecialchars($row['user_name']) . "</td>
                        <td>" . htmlspecialchars($row['amount']) . " RWF</td>
                        <td>" . htmlspecialchars($row['date_contributed']) . "</td>
                        <td><span class='badge bg-" . ($row['status'] === 'approved' ? 'success' : ($row['status'] === 'rejected' ? 'danger' : 'warning')) . "'>" . ucfirst($row['status']) . "</span></td>
                        <td>" . ($row['added_by_name'] ?? 'Unknown') . "</td>
                        <td>";
                if ($row['status'] === 'pending') {
                    echo "<form method='POST' class='d-inline'>
                            <input type='hidden' name='contribution_id' value='{$row['id']}'>
                            <button type='submit' name='action' value='approve' class='btn btn-success btn-sm'>Approve</button>
                            <button type='submit' name='action' value='reject' class='btn btn-danger btn-sm'>Reject</button>
                          </form>";
                } else {
                    echo "<span class='text-muted small'>No actions</span>";
                }
                echo "</td></tr>";
                $i++;
            }
            $stmt->close();
            ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
