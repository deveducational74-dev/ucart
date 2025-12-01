<?php
// server/api/privacy.php

session_start();
require_once __DIR__ . '/../core/Security.php';
require_once __DIR__ . '/../models/Database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'accept_cookies':
            Security::setCookieConsent(true);
            echo json_encode(['success' => true, 'message' => 'Cookie consent accepted']);
            break;
            
        case 'decline_cookies':
            Security::setCookieConsent(false);
            echo json_encode(['success' => true, 'message' => 'Cookie consent declined']);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
}
?>