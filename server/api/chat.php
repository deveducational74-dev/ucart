<?php
require_once __DIR__ . '/../core/Config.php';
require_once __DIR__ . '/../models/Database.php';
require_once __DIR__ . '/../models/Session.php';
require_once __DIR__ . '/../core/Security.php';

header('Content-Type: application/json');
Session::start();

try {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $input['action'] ?? '';
    $csrf_token = $input['csrf_token'] ?? '';

    if (!Security::validateCSRFToken($csrf_token)) {
        throw new Exception('Invalid CSRF token');
    }

    $database = new Database();
    $conn = $database->getConnection();

    switch ($action) {
        case 'get_conversation':
            getConversation($conn);
            break;
        case 'get_messages':
            getMessages($conn, $input);
            break;
        case 'send_message':
            sendMessage($conn, $input);
            break;
        case 'get_new_messages':
            getNewMessages($conn, $input);
            break;
        case 'set_availability':
            setTechAvailability($conn, $input); 
            break;
        case 'get_tech_conversations':
            getTechConversations($conn);
            break;
        case 'send_tech_reply':
            sendTechReply($conn, $input);
            break;
        case 'close_conversation':
            closeConversation($conn, $input);
            break;
        case 'get_tech_availability':
            getTechAvailability($conn);
            break;
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// ADD THESE NEW FUNCTIONS
function closeConversation($conn, $input) {
    $conversation_id = $input['conversation_id'] ?? null;
    $tech_id = $_SESSION['user_id'] ?? null;

    if (!$conversation_id || !$tech_id) {
        throw new Exception('Invalid parameters');
    }

    // Verify tech permissions
    $user_query = "SELECT is_tech, is_admin FROM users WHERE id = ?";
    $user_stmt = $conn->prepare($user_query);
    $user_stmt->bind_param("i", $tech_id);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    $user_data = $user_result->fetch_assoc();

    if (!$user_data || (!$user_data['is_tech'] && !$user_data['is_admin'])) {
        throw new Exception('Insufficient permissions');
    }

    // Just unassign the tech, don't close conversation
    $query = "UPDATE chat_conversations SET assigned_tech_id = NULL WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $conversation_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        throw new Exception('Failed to close conversation');
    }
}

function getTechAvailability($conn) {
    $user_id = $_SESSION['user_id'] ?? null;
    
    // If user is tech/admin, check their specific availability
    if ($user_id) {
        $user_query = "SELECT is_tech, is_admin FROM users WHERE id = ?";
        $user_stmt = $conn->prepare($user_query);
        $user_stmt->bind_param("i", $user_id);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        $user_data = $user_result->fetch_assoc();
        
        // If current user is tech/admin, return their specific status
        if ($user_data && ($user_data['is_tech'] || $user_data['is_admin'])) {
            $query = "SELECT is_online FROM tech_availability WHERE user_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $data = $result->fetch_assoc();
                echo json_encode(['success' => true, 'online' => (bool)$data['is_online']]);
                return;
            } else {
                // No record found, default to offline
                echo json_encode(['success' => true, 'online' => false]);
                return;
            }
        }
    }
    
    // For regular users, check if ANY tech is online
    $query = "SELECT COUNT(*) as online_techs FROM tech_availability WHERE is_online = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    
    echo json_encode(['success' => true, 'online' => $data['online_techs'] > 0]);
}

function getTechConversations($conn) {
    // Check if user is tech or admin
    $user_id = $_SESSION['user_id'] ?? null;
    if (!$user_id) {
        throw new Exception('Authentication required');
    }

    $user_query = "SELECT is_tech, is_admin FROM users WHERE id = ?";
    $user_stmt = $conn->prepare($user_query);
    $user_stmt->bind_param("i", $user_id);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    $user_data = $user_result->fetch_assoc();

    if (!$user_data || (!$user_data['is_tech'] && !$user_data['is_admin'])) {
        throw new Exception('Insufficient permissions');
    }

    // Get conversations with user info and unread counts
    $query = "SELECT c.*, 
                     u.username as user_name,
                     (SELECT message FROM chat_messages 
                      WHERE conversation_id = c.id 
                      ORDER BY created_at DESC LIMIT 1) as last_message,
                     COUNT(m.id) as message_count,
                     SUM(CASE WHEN m.sender_type = 'user' AND m.is_read = FALSE THEN 1 ELSE 0 END) as unread_count
              FROM chat_conversations c 
              LEFT JOIN chat_messages m ON c.id = m.conversation_id 
              LEFT JOIN users u ON c.user_id = u.id
              WHERE c.status = 'active' 
              GROUP BY c.id 
              ORDER BY c.updated_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();

    $conversations = [];
    while ($row = $result->fetch_assoc()) {
        $conversations[] = $row;
    }

    // Get stats
    $stats_query = "SELECT 
        COUNT(*) as total_conversations,
        SUM(CASE WHEN assigned_tech_id = ? THEN 1 ELSE 0 END) as assigned_to_me
        FROM chat_conversations 
        WHERE status = 'active'";
    
    $stats_stmt = $conn->prepare($stats_query);
    $stats_stmt->bind_param("i", $user_id);
    $stats_stmt->execute();
    $stats_result = $stats_stmt->get_result();
    $stats = $stats_result->fetch_assoc();

    echo json_encode([
        'success' => true, 
        'conversations' => $conversations,
        'stats' => $stats
    ]);
}

function sendTechReply($conn, $input) {
    $conversation_id = $input['conversation_id'] ?? null;
    $message = $input['message'] ?? '';
    $tech_id = $_SESSION['user_id'] ?? null;

    if (!$conversation_id || empty($message) || !$tech_id) {
        throw new Exception('Invalid parameters for tech reply');
    }

    // Verify tech permissions
    $user_query = "SELECT is_tech, is_admin FROM users WHERE id = ?";
    $user_stmt = $conn->prepare($user_query);
    $user_stmt->bind_param("i", $tech_id);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    $user_data = $user_result->fetch_assoc();

    if (!$user_data || (!$user_data['is_tech'] && !$user_data['is_admin'])) {
        throw new Exception('Insufficient permissions to send tech replies');
    }

    $query = "INSERT INTO chat_messages (conversation_id, sender_type, sender_id, message, message_type) 
              VALUES (?, 'tech', ?, ?, 'tech')";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iis", $conversation_id, $tech_id, $message);
    
    if ($stmt->execute()) {
        // Update conversation timestamp and assign to this tech
        $updateQuery = "UPDATE chat_conversations SET updated_at = NOW(), assigned_tech_id = ? WHERE id = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("ii", $tech_id, $conversation_id);
        $updateStmt->execute();
        
        echo json_encode(['success' => true]);
    } else {
        throw new Exception('Failed to send tech reply');
    }
}

function setTechAvailability($conn, $input) {
    $online = $input['online'] ?? false;
    $tech_id = $_SESSION['user_id'] ?? null;

    if (!$tech_id) {
        throw new Exception('Authentication required');
    }

    // UPSERT operation for availability
    $query = "INSERT INTO tech_availability (user_id, is_online, last_seen) 
              VALUES (?, ?, NOW())
              ON DUPLICATE KEY UPDATE 
              is_online = VALUES(is_online), 
              last_seen = VALUES(last_seen)";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $tech_id, $online);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        throw new Exception('Failed to set availability');
    }
}

function getConversation($conn) {
    $user_id = $_SESSION['user_id'] ?? null;
    $user_email = $_SESSION['email'] ?? 'guest';
    $user_name = $_SESSION['username'] ?? 'Guest';

    // Find existing active conversation
    $query = "SELECT id FROM chat_conversations WHERE user_id = ? AND status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $conversation = $result->fetch_assoc();
        echo json_encode(['success' => true, 'conversation_id' => $conversation['id']]);
    } else {
        // Create new conversation
        $query = "INSERT INTO chat_conversations (user_id, user_email, user_name) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iss", $user_id, $user_email, $user_name);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'conversation_id' => $conn->insert_id]);
        } else {
            throw new Exception('Failed to create conversation');
        }
    }
}

function getMessages($conn, $input) {
    $conversation_id = $input['conversation_id'] ?? null;
    
    if (!$conversation_id) {
        throw new Exception('Conversation ID required');
    }

    $query = "SELECT * FROM chat_messages WHERE conversation_id = ? ORDER BY created_at ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $conversation_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }

    echo json_encode(['success' => true, 'messages' => $messages]);
}

function sendMessage($conn, $input) {
    $conversation_id = $input['conversation_id'] ?? null;
    $message = $input['message'] ?? '';
    $user_id = $_SESSION['user_id'] ?? null;

    if (!$conversation_id || empty($message)) {
        throw new Exception('Conversation ID and message required');
    }

    $sender_type = $user_id ? 'user' : 'guest';
    
    $query = "INSERT INTO chat_messages (conversation_id, sender_type, sender_id, message) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("isis", $conversation_id, $sender_type, $user_id, $message);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        throw new Exception('Failed to send message');
    }
}

function getNewMessages($conn, $input) {
    $conversation_id = $input['conversation_id'] ?? null;
    
    if (!$conversation_id) {
        throw new Exception('Conversation ID required');
    }

    // Count unread messages from tech support
    $query = "SELECT COUNT(*) as new_messages FROM chat_messages 
              WHERE conversation_id = ? AND sender_type = 'tech' AND is_read = FALSE";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $conversation_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['new_messages'];

    // Mark as read
    $query = "UPDATE chat_messages SET is_read = TRUE WHERE conversation_id = ? AND sender_type = 'tech'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $conversation_id);
    $stmt->execute();

    echo json_encode(['success' => true, 'new_messages' => $count]);
}
?>