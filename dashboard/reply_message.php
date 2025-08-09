<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../config/db.php';

$message_id = intval($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reply_message = trim($_POST['reply_message']);
    $admin_id = $_SESSION['user_id'];

    if ($reply_message !== '' && $message_id > 0) {
        $stmt = $conn->prepare("INSERT INTO message_replies (message_id, admin_id, reply_message, date_replied) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iis", $message_id, $admin_id, $reply_message);

        if ($stmt->execute()) {
            $conn->query("UPDATE messages SET status = 'read' WHERE id = $message_id");
            header("Location: reply_message.php?id=$message_id&msg=Reply sent successfully");
            exit();
        } else {
            $error = "Failed to send reply: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Reply message cannot be empty.";
    }
}

// Fetch original message with user info
$stmt = $conn->prepare("SELECT m.id, m.message, m.date_sent, u.fullname FROM messages m JOIN users u ON m.user_id = u.id WHERE m.id = ?");
$stmt->bind_param("i", $message_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Message not found.";
    exit();
}

$message = $result->fetch_assoc();

include '../includes/header.php';
?>

<style>
  body {
    background: #fafafa;
  }
  .chat-wrapper {
    max-width: 700px;
    margin: 30px auto;
    background: white;
    border-radius: 15px;
    box-shadow: 0 3px 15px rgb(0 0 0 / 0.1);
    padding: 15px;
    display: flex;
    flex-direction: column;
    height: 80vh;
  }
  .chat-header {
    border-bottom: 1px solid #ddd;
    padding-bottom: 12px;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .avatar-circle {
    width: 40px;
    height: 40px;
    background: #0d6efd;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.1rem;
    text-transform: uppercase;
  }
  .chat-user-info {
    flex-grow: 1;
  }
  .chat-user-name {
    font-weight: 700;
    font-size: 1.1rem;
  }
  .chat-date {
    font-size: 0.85rem;
    color: #888;
  }
  .chat-messages {
    flex-grow: 1;
    overflow-y: auto;
    padding-right: 10px;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }
  .message-bubble {
    max-width: 70%;
    padding: 12px 18px;
    border-radius: 20px;
    position: relative;
    font-size: 1rem;
    line-height: 1.3;
    word-wrap: break-word;
  }
  .message-user {
    background: #dcf8c6;
    align-self: flex-start;
    border-bottom-left-radius: 2px;
  }
  .message-admin {
    background: #cce5ff;
    align-self: flex-end;
    border-bottom-right-radius: 2px;
  }
  .msg-meta {
    font-size: 0.75rem;
    color: #666;
    margin-top: 4px;
    text-align: right;
  }
  .reply-form {
    margin-top: 15px;
    border-top: 1px solid #ddd;
    padding-top: 12px;
    display: flex;
    gap: 10px;
  }
  .reply-form textarea {
    flex-grow: 1;
    resize: none;
    border-radius: 20px;
    border: 1px solid #ccc;
    padding: 10px 15px;
    font-size: 1rem;
    height: 50px;
  }
  .reply-form button {
    background: #0d6efd;
    border: none;
    color: white;
    border-radius: 20px;
    padding: 0 20px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.3s;
  }
  .reply-form button:hover {
    background: #0b5ed7;
  }
  /* Scrollbar styling */
  .chat-messages::-webkit-scrollbar {
    width: 8px;
  }
  .chat-messages::-webkit-scrollbar-thumb {
    background: rgba(0,0,0,0.1);
    border-radius: 4px;
  }
</style>

<div class="chat-wrapper">

  <div class="chat-header">
    <div class="avatar-circle"><?= htmlspecialchars(substr($message['fullname'],0,1)) ?></div>
    <div class="chat-user-info">
      <div class="chat-user-name"><?= htmlspecialchars($message['fullname']) ?></div>
      <div class="chat-date"><?= date('d M Y, H:i', strtotime($message['date_sent'])) ?></div>
    </div>
  </div>

  <div class="chat-messages">
    <div class="message-bubble message-user">
      <?= nl2br(htmlspecialchars($message['message'])) ?>
      <div class="msg-meta">User</div>
    </div>

    <?php
    // Fetch replies
    $stmt = $conn->prepare("
      SELECT mr.reply_message, mr.date_replied, u.fullname 
      FROM message_replies mr
      JOIN users u ON mr.admin_id = u.id
      WHERE mr.message_id = ?
      ORDER BY mr.date_replied ASC
    ");
    $stmt->bind_param("i", $message_id);
    $stmt->execute();
    $replies = $stmt->get_result();

    while ($reply = $replies->fetch_assoc()):
    ?>
      <div class="message-bubble message-admin">
        <?= nl2br(htmlspecialchars($reply['reply_message'])) ?>
        <div class="msg-meta"><?= date('d M Y, H:i', strtotime($reply['date_replied'])) ?> - <?= htmlspecialchars($reply['fullname']) ?></div>
      </div>
    <?php endwhile; ?>
  </div>

  <form method="POST" action="" class="reply-form" autocomplete="off">
    <textarea name="reply_message" placeholder="Write your reply..." required></textarea>
    <button type="submit">Send</button>
  </form>

</div>

<?php include '../includes/footer.php'; ?>
