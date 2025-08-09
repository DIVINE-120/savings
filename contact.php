<?php
session_start();
include 'config/db.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    echo "<div class='alert alert-warning text-center m-4'>Please <a href='login.php'>login</a> to contact admin.</div>";
    include 'includes/footer.php';
    exit;
}

$userId = $_SESSION['user_id'];
$userFullname = $_SESSION['fullname'] ?? 'You';
$userRole = $_SESSION['role'] ?? '';

$chatWith = isset($_GET['chat_with']) ? (int)$_GET['chat_with'] : null;

// Fetch chatWith user info
$chatWithName = '';
if ($chatWith) {
    $stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
    $stmt->bind_param("i", $chatWith);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $chatWithName = $user['fullname'] ?? '';
    $stmt->close();
}
?>

<style>
.unread-badge {
  background: red;
  color: white;
  border-radius: 50%;
  padding: 2px 7px;
  font-size: 0.75rem;
  font-weight: bold;
  margin-left: 8px;
  vertical-align: middle;
}

.status-dot {
  display: inline-block;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  margin-left: 8px;
}
.status-dot.online { background: green; }
.status-dot.offline { background: gray; }
.status-text {
  font-size: 0.75rem;
  margin-left: 5px;
  color: gray;
}

body {
  background: #f9f9f9;
}
.chat-wrapper {
  display: flex;
  height: 80vh;
  box-shadow: 0 3px 15px rgb(0 0 0 / 0.1);
  border-radius: 12px;
  overflow: hidden;
}
.contacts-panel {
  width: 300px;
  background: white;
  border-right: 1px solid #ddd;
  display: flex;
  flex-direction: column;
}
.contacts-panel header {
  padding: 15px;
  font-weight: 700;
  font-size: 1.2rem;
  border-bottom: 1px solid #ddd;
}
.contacts-panel #contactSearch {
  margin: 10px 15px;
}
.contacts-list {
  flex-grow: 1;
  overflow-y: auto;
}
.contacts-list a {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 15px;
  border-bottom: 1px solid #eee;
  color: #333;
  text-decoration: none;
  font-weight: 500;
  transition: background-color 0.2s ease;
}
.contacts-list a:hover,
.contacts-list a.active {
  background: #0d6efd;
  color: white;
  font-weight: 700;
}
.chat-panel {
  flex-grow: 1;
  background: white;
  display: flex;
  flex-direction: column;
}
.chat-header {
  padding: 15px 20px;
  border-bottom: 1px solid #ddd;
  font-weight: 700;
  font-size: 1.3rem;
  background: #0d6efd;
  color: white;
}
.chat-messages {
  flex-grow: 1;
  overflow-y: auto;
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 15px;
}
.message.sent {
  align-self: flex-end;
  background: #0d6efd;
  color: white;
  padding: 10px 15px;
  border-radius: 18px 18px 0 18px;
  max-width: 70%;
  word-wrap: break-word;
}
.message.received {
  align-self: flex-start;
  background: #e4e6eb;
  color: black;
  padding: 10px 15px;
  border-radius: 18px 18px 18px 0;
  max-width: 70%;
  word-wrap: break-word;
}
.message .sender {
  font-weight: 600;
  margin-bottom: 5px;
  font-size: 0.9rem;
}
.message .timestamp {
  font-size: 0.75rem;
  color: gray;
  margin-top: 4px;
  text-align: right;
}
.chat-input {
  border-top: 1px solid #ddd;
  padding: 15px 20px;
  background: white;
}
.chat-input form {
  display: flex;
  gap: 10px;
}
.chat-input textarea {
  flex-grow: 1;
  resize: none;
  border-radius: 20px;
  border: 1px solid #ccc;
  padding: 10px 15px;
  font-size: 1rem;
  height: 50px;
}
.chat-input button {
  background: #0d6efd;
  border: none;
  color: white;
  border-radius: 20px;
  padding: 10px 25px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.3s;
}
.chat-input button:hover {
  background: #0b5ed7;
}
</style>

<div class="container py-4">
  <div class="chat-wrapper">
    <div class="contacts-panel">
      <header>Contacts</header>
      <input type="text" id="contactSearch" placeholder="Search contacts..." autocomplete="off" class="form-control" />
      <div class="contacts-list" id="contactList">
        <!-- Contacts will load here dynamically -->
      </div>
    </div>

    <div class="chat-panel">
      <div class="chat-header" id="chatHeader">
        <?php if ($chatWithName): ?>
          Chat with <?= htmlspecialchars($chatWithName) ?>
        <?php else: ?>
          Select a contact to start chatting
        <?php endif; ?>
      </div>

      <div class="chat-messages" id="messagesBox">
        <?php if (!$chatWith): ?>
          <p class="text-center text-muted mt-4">No chat selected. Please select a contact from the left to start chatting.</p>
        <?php endif; ?>
      </div>

      <?php if ($chatWith): ?>
      <div class="chat-input">
        <form id="chatForm" autocomplete="off">
          <input type="hidden" name="chat_with" value="<?= $chatWith ?>" />
          <textarea id="messageInput" name="message" placeholder="Type your message here..." required></textarea>
          <button type="submit">Send</button>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const userId = <?= $userId ?>;
    let chatWith = <?= $chatWith ?? 'null' ?>;

    const messagesBox = document.getElementById('messagesBox');
    const chatForm = document.getElementById('chatForm');
    const messageInput = document.getElementById('messageInput');
    const contactList = document.getElementById('contactList');
    const contactSearch = document.getElementById('contactSearch');

    const notificationSound = new Audio('https://actions.google.com/sounds/v1/alarms/beep_short.ogg');
    let lastMessageCount = 0;

    async function loadContacts() {
        const resp = await fetch('chat_api.php?action=get_contacts');
        if (!resp.ok) return;
        const data = await resp.json();
        if (!data.contacts) return;

        contactList.innerHTML = '';
        data.contacts.forEach(contact => {
            const isActive = chatWith === contact.id ? 'active' : '';
            const unreadBadge = contact.unread_count > 0 ? `<span class="unread-badge">${contact.unread_count}</span>` : '';
            const statusDot = `<span class="status-dot ${contact.online_status === 'Online' ? 'online' : 'offline'}"></span>`;
            const statusText = `<small class="status-text">${contact.online_status}</small>`;

            const contactLink = `
                <a href="?chat_with=${contact.id}" class="${isActive}">
                    <span>${contact.fullname} ${statusDot} ${statusText}</span>
                    ${unreadBadge}
                </a>
            `;
            contactList.insertAdjacentHTML('beforeend', contactLink);
        });
    }

    async function loadMessages() {
        if (!chatWith) return;
        const resp = await fetch('chat_api.php?action=get_messages&chat_with=' + chatWith);
        if (!resp.ok) return;
        const data = await resp.json();

        if (data.messages.length > lastMessageCount) {
            notificationSound.play().catch(() => {});
            if (Notification.permission === "granted") {
                const lastMsg = data.messages[data.messages.length - 1];
                new Notification(`New message from ${lastMsg.sender_name}`, {
                    body: lastMsg.message,
                    icon: 'https://cdn-icons-png.flaticon.com/512/134/134914.png'
                });
            }
        }
        lastMessageCount = data.messages.length;

        messagesBox.innerHTML = '';
        data.messages.forEach(msg => {
            const div = document.createElement('div');
            div.classList.add('message');
            div.classList.add(msg.user_id === userId ? 'sent' : 'received');
            div.innerHTML = `
                <div class="sender">${msg.sender_name}</div>
                <div class="text">${msg.message.replace(/\n/g, '<br>')}</div>
                <div class="timestamp">${msg.created_at}</div>
            `;
            messagesBox.appendChild(div);
        });
        messagesBox.scrollTop = messagesBox.scrollHeight;
    }

    if (chatForm) {
        chatForm.addEventListener('submit', async e => {
            e.preventDefault();
            const message = messageInput.value.trim();
            if (!message) return;
            const formData = new FormData(chatForm);
            const resp = await fetch('chat_api.php?action=send_message', {
                method: 'POST',
                body: formData
            });
            if (resp.ok) {
                messageInput.value = '';
                await loadMessages();
                await loadContacts();
            } else {
                alert('Error sending message.');
            }
        });
    }

    contactSearch.addEventListener('input', () => {
        const filter = contactSearch.value.toLowerCase();
        [...contactList.querySelectorAll('a')].forEach(link => {
            const name = link.textContent.toLowerCase();
            link.style.display = name.includes(filter) ? '' : 'none';
        });
    });

    if (Notification.permission !== "granted") {
        Notification.requestPermission();
    }

    loadContacts();
    loadMessages();
    setInterval(() => {
        loadContacts();
        loadMessages();
    }, 3000);
});
</script>

<?php include 'includes/footer.php'; ?>
