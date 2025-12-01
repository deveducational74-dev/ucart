<?php
require_once __DIR__ . '/../core/Config.php';
require_once __DIR__ . '/../models/Database.php';

$database = new Database();
$conn = $database->getConnection();

// Delete conversations older than 24 hours
$query = "DELETE FROM chat_conversations WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
$stmt = $conn->prepare($query);
$stmt->execute();

$deleted_conversations = $stmt->affected_rows;

$query = "DELETE FROM chat_messages WHERE conversation_id NOT IN (SELECT id FROM chat_conversations)";
$stmt = $conn->prepare($query);
$stmt->execute();

error_log("Chat cleanup: Deleted $deleted_conversations conversations older than 24 hours");

echo "Chat cleanup completed. Deleted $deleted_conversations conversations.\n";