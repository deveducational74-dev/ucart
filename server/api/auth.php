<?php
// server/api/auth.php

// =============================================
// SECURITY - AT THE VERY TOP
// =============================================

// Enable full error reporting temporarily
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Log the request for debugging
error_log("=== AUTH API REQUEST START ===");

// Set JSON header first
header('Content-Type: application/json');

try {
    // =============================================
    // SECURITY MEASURES
    // =============================================
    
    // Force SSL (before any output)
    if (!class_exists('Security')) {
        require_once __DIR__ . '/../core/Security.php';
    }
    Security::forceSSL();
    Security::setSecurityHeaders();

    // Get and log raw input
    $rawInput = file_get_contents('php://input');
    error_log("Raw input received: " . $rawInput);
    
    $input = json_decode($rawInput, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON: ' . json_last_error_msg());
    }
    
    $action = $input['action'] ?? '';
    error_log("Action requested: " . $action);

    if (empty($action)) {
        throw new Exception('No action specified');
    }

    // =============================================
    // INCLUDE REQUIRED FILES
    // =============================================
    
    $requiredFiles = [
        __DIR__ . '/../core/Config.php',
        __DIR__ . '/../models/Database.php',  
        __DIR__ . '/../models/User.php', 
        __DIR__ . '/../models/Session.php',
        __DIR__ . '/../core/Security.php',
        __DIR__ . '/../core/EmailService.php',
        __DIR__ . '/../models/AuthService.php',
        __DIR__ . '/../controllers/AuthController.php'
    ];

    foreach ($requiredFiles as $file) {
        if (!file_exists($file)) {
            throw new Exception("Required file not found: " . $file);
        }
        require_once $file;
    }

    // =============================================
    // INITIALIZE SESSION AND CONTROLLER
    // =============================================
    
    Session::start();

    $controller = new AuthController();

    // =============================================
    // HANDLE ACTIONS
    // =============================================
    
switch ($action) {
    case 'login':
        $controller->login();
        break;
    case 'register':
        $controller->register();
        break;
    case 'logout':
        $controller->logout();
        break;
    case 'forgot_password':
        $controller->forgotPassword();
        break;
    case 'reset_password':
        $controller->resetPassword();
        break;
    case 'verify_email':
        $controller->verifyEmail();
        break;
    case 'send_verification':
        $controller->sendVerification();
        break;
    case 'verify_mfa':
        $controller->verifyMFA();
        break;
    case 'resend_mfa':
        $controller->resendMFA();
        break;
    case 'resend_mfa_login': 
        $controller->resendMFA();
        break;
    case 'toggle_mfa':
        $controller->toggleMFA();
        break;
    case 'check_status':
        $controller->checkStatus();
        break;
    case 'check_admin':
        $controller->checkAdmin();
        break;
    case 'check_role':  
        $controller->checkRole();
        break;
    case 'get_attempts':
        $controller->getRemainingAttempts();
        break;
    case 'get_legal_contents':
        $controller->getLegalContents();
        break;
    case 'submit_rating':
        $controller->submitRating(); 
        break;
    case 'get_ratings_data':
        $controller->getRatingsData();
        break;
    case 'verify_email_code': 
        $controller->verifyEmailCode();  
        break;  
    case 'check_mfa_status':
        $controller->checkMFAStatus();
        break;
    case 'get_csrf':
        echo json_encode([
            'success' => true, 
            'csrf_token' => Security::generateCSRFToken()
        ]);
        break;
    default:
        throw new Exception('Invalid action: ' . $action);
}
    
} catch (Exception $e) {
    error_log("Auth API Exception: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    // Return detailed error in development
    $errorResponse = [
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ];
    
    // Only include debug info in development
    if (ini_get('display_errors')) {
        $errorResponse['debug'] = [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ];
    }
    
    echo json_encode($errorResponse);
}

error_log("=== AUTH API REQUEST END ===");
?>