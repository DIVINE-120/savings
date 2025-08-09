<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'member') {
    header("Location: ../login.php");
    exit();
}

require '../includes/db_connect.php';
include '../includes/header.php';

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if (empty($subject) || empty($message)) {
        $error = "Subject and message cannot be empty.";
    } else {
        $stmt = $conn->prepare("INSERT INTO messages (user_id, subject, message, status, is_admin) VALUES (?, ?, ?, 'unread', 0)");
        $stmt->bind_param("iss", $userId, $subject, $message);
        if ($stmt->execute()) {
            $success = "Message sent successfully.";
        } else {
            $error = "Failed to send message: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<div class="container mt-5">
    <h2>Send Message to Admin</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php elseif ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form action="send_message.php" method="POST">
        <div class="mb-3">
            <label for="subject" class="form-label">Subject</label>
            <input type="text" name="subject" id="subject" class="form-control" required maxlength="255">
        </div>

        <div class="mb-3">
            <label for="message" class="form-label">Message</label>
            <textarea name="message" id="message" rows="6" class="form-control" required></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Send Message</button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
