<?php
session_start();
header('Content-Type: application/json');
include 'config/db.php';

// Update last_activity for logged-in users
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $stmt->close();
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId   = (int) $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? '';

$action = $_GET['action'] ?? '';

switch ($action) {
    /**
     * =====================
     *  GET CONTACTS
     * =====================
     */
    case 'get_contacts':
        // Define chat visibility rules based on role
        switch ($userRole) {
            case 'admin':
                $rolesToChat = "'accountant','member'";
                break;
            case 'accountant':
                $rolesToChat = "'admin','member'";
                break;
            case 'member':
                $rolesToChat = "'admin','accountant'";
                break;
            default:
                $rolesToChat = "''"; // no one
        }

        // Fetch contacts with unread counts + online/offline status
        $sql = "
            SELECT 
                u.id, 
                u.fullname, 
                u.role,
                IF(u.last_activity >= (NOW() - INTERVAL 2 MINUTE), 'Online', 'Offline') AS online_status,
                (
                    SELECT COUNT(*) 
                    FROM messages m 
                    WHERE m.user_id = u.id 
                    AND m.receiver_id = ? 
                    AND m.status = 'unread'
                ) AS unread_count
            FROM users u
            WHERE u.role IN ($rolesToChat) 
              AND u.id != ?
            ORDER BY unread_count DESC, u.fullname ASC
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $userId, $userId);
        $stmt->execute();
        $contacts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        echo json_encode(['contacts' => $contacts]);
        break;

    /**
     * =====================
     *  GET MESSAGES
     * =====================
     */
    case 'get_messages':
        $chatWith = (int) ($_GET['chat_with'] ?? 0);
        if (!$chatWith) {
            echo json_encode(['messages' => []]);
            exit;
        }

        // Mark messages from this contact as read
        $stmtMark = $conn->prepare("
            UPDATE messages 
            SET status = 'read' 
            WHERE user_id = ? 
              AND receiver_id = ? 
              AND status = 'unread'
        ");
        $stmtMark->bind_param("ii", $chatWith, $userId);
        $stmtMark->execute();
        $stmtMark->close();

        // Fetch conversation history
        $stmt = $conn->prepare("
            SELECT m.id, m.user_id, m.receiver_id, m.message, m.status, 
                   m.created_at, u.fullname AS sender_name
            FROM messages m
            JOIN users u ON m.user_id = u.id
            WHERE (m.user_id = ? AND m.receiver_id = ?) 
               OR (m.user_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ");
        $stmt->bind_param("iiii", $userId, $chatWith, $chatWith, $userId);
        $stmt->execute();
        $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        echo json_encode(['messages' => $messages]);
        break;

    /**
     * =====================
     *  SEND MESSAGE
     * =====================
     */
    case 'send_message':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $chatWith = (int) ($_POST['chat_with'] ?? 0);
        $message  = trim($_POST['message'] ?? '');

        if (!$chatWith || $message === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Missing parameters']);
            exit;
        }

        // Insert the message
        $stmt = $conn->prepare("
            INSERT INTO messages (user_id, receiver_id, message, status, created_at) 
            VALUES (?, ?, ?, 'unread', NOW())
        ");
        $stmt->bind_param("iis", $userId, $chatWith, $message);
        $stmt->execute();
        $stmt->close();

        echo json_encode(['success' => true]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
