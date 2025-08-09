<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
include '../config/db.php';
include '../includes/header.php';

$userIdToView = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;

// Handle admin reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply']) && $userIdToView) {
    $reply = trim($_POST['reply']);
    if (!empty($reply)) {
        // Insert reply into the latest unread user message
        $stmt = $conn->prepare("UPDATE messages SET reply = ?, reply_date = NOW(), status = 'read' 
                                WHERE user_id = ? AND reply IS NULL ORDER BY created_at DESC LIMIT 1");
        $stmt->bind_param("si", $reply, $userIdToView);
        $stmt->execute();
    }
}

// Fetch list of users who sent messages
$users = $conn->query("SELECT DISTINCT m.user_id, u.fullname 
                       FROM messages m 
                       JOIN users u ON m.user_id = u.id 
                       ORDER BY MAX(m.created_at) DESC");

// If a user is selected, fetch their chat
$messages = [];
if ($userIdToView) {
    $stmt = $conn->prepare("SELECT * FROM messages WHERE user_id = ? ORDER BY created_at ASC");
    $stmt->bind_param("i", $userIdToView);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
}
?>

<style>
.chat-bubble {
    max-width: 75%;
    padding: 10px 15px;
    margin: 8px 0;
    border-radius: 15px;
    display: inline-block;
}
.chat-left {
    background: #f1f1f1;
    align-self: flex-start;
    border-top-left-radius: 0;
}
.chat-right {
    background: #007bff;
    color: white;
    align-self: flex-end;
    border-top-right-radius: 0;
}
.chat-box {
    max-height: 400px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 5px;
}
</style>

<div class="container mt-5">
    <div class="row">
        <!-- Left panel: list of users -->
        <div class="col-md-4">
            <h5>Members</h5>
            <ul class="list-group">
                <?php while ($user = $users->fetch_assoc()): ?>
                    <li class="list-group-item <?= $user['user_id'] == $userIdToView ? 'active text-white' : '' ?>">
                        <a href="?user_id=<?= $user['user_id'] ?>" class="<?= $user['user_id'] == $userIdToView ? 'text-white' : '' ?>">
                            <?= htmlspecialchars($user['fullname']) ?>
                        </a>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>

        <!-- Right panel: chat -->
        <div class="col-md-8">
            <?php if ($userIdToView): ?>
                <h5>Chat with <?= htmlspecialchars($messages[0]['user_id'] ?? '') ?></h5>
                <div class="card shadow border-0">
                    <div class="card-body chat-box">
                        <?php foreach ($messages as $msg): ?>
                            <div class="d-flex flex-column align-items-end">
                                <div class="chat-bubble chat-right">
                                    <strong>User:</strong> <?= htmlspecialchars($msg['message']) ?>
                                </div>
                                <small class="text-muted"><?= date('d M Y, H:i', strtotime($msg['created_at'])) ?></small>
                            </div>

                            <?php if (!empty($msg['reply'])): ?>
                                <div class="d-flex flex-column align-items-start">
                                    <div class="chat-bubble chat-left">
                                        <strong>Admin:</strong> <?= htmlspecialchars($msg['reply']) ?>
                                    </div>
                                    <small class="text-muted"><?= date('d M Y, H:i', strtotime($msg['reply_date'])) ?></small>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <div class="card-footer">
                        <form method="POST" action="?user_id=<?= $userIdToView ?>">
                            <div class="input-group">
                                <textarea name="reply" class="form-control" rows="1" placeholder="Type your reply..." required></textarea>
                                <button class="btn btn-primary" type="submit">Send</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <p>Select a user from the left to view their messages.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
