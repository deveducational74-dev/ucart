<?php
// public/pages/verify.php

// =============================================
// SECURITY - AT THE VERY TOP
// =============================================

// Define the root path correctly
$rootPath = realpath(__DIR__ . '/../../server');

// Include required files with correct paths
require_once $rootPath . '/core/Config.php';
require_once $rootPath . '/models/Database.php';
require_once $rootPath . '/core/Security.php';

// Now use Security class
Security::forceSSL();
Security::setSecurityHeaders();


// Get token from URL and HASH it
$raw_token = $_GET['token'] ?? '';
$token_hash = hash('sha256', $raw_token);

error_log("=== VERIFICATION DEBUG ===");
error_log("Raw token from URL: " . $raw_token);
error_log("Hashed token for comparison: " . $token_hash);

if (empty($raw_token)) {
    die('Invalid verification link. No token provided.');
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT id, username, email FROM users WHERE verification_token = ? AND is_verified = 0";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $token_hash); 
    $stmt->execute();
    $result = $stmt->get_result();
    
    error_log("Found matching users: " . $result->num_rows);
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        error_log("SUCCESS: Verifying user: " . $user['email']);

        $updateQuery = "UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("i", $user['id']);
        
        if ($updateStmt->execute()) {
            $success = true;
            $message = "Email verified successfully! Your account is now active. You can log in to U-CART.";
            error_log("VERIFICATION SUCCESS: User " . $user['email'] . " is now verified");
        } else {
            $error = "Failed to verify email. Please try again.";
            error_log("VERIFICATION FAILED: Database update failed");
        }
    } else {
        // Check if user is already verified (also use hashed token)
        $checkVerifiedQuery = "SELECT id, username, email FROM users WHERE verification_token = ? AND is_verified = 1";
        $checkVerifiedStmt = $conn->prepare($checkVerifiedQuery);
        $checkVerifiedStmt->bind_param("s", $token_hash); 
        $checkVerifiedStmt->execute();
        $checkResult = $checkVerifiedStmt->get_result();
        
        if ($checkResult->num_rows == 1) {
            $error = "This email has already been verified. You can log in directly.";
            error_log("VERIFICATION FAILED: User already verified");
        } else {
            $error = "Invalid verification link. Please request a new verification email.";
            error_log("VERIFICATION FAILED: No unverified user found with this token");
        }
    }
} catch (Exception $e) {
    $error = "System error: " . $e->getMessage();
    error_log("Email verification error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - U-CART</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/verifyStyle.css">
</head>
<body>
    <div class="verification-container">
        <div class="logo">
            <h1>🛒 UCART</h1>
            <p>Email Verification</p>
        </div>

        <?php if (isset($success) && $success): ?>
            <div class="status-icon success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="message">
                <h2>Verification Successful!</h2>
                <p><?php echo htmlspecialchars($message); ?></p>
                
                
                <p>You can now log in to your account and start shopping.</p>
            </div>
            <a href='http://localhost:8000/public/pages/mainpage.php' class="login-btn">Go to Login</a>

        <?php elseif (isset($error)): ?>
            <div class="status-icon error-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="message">
                <h2>Verification Failed</h2>
                <p><?php echo htmlspecialchars($error); ?></p>
                <p>Please try requesting a new verification link or contact support if the problem persists.</p>
            </div>
            <a href='http://localhost:8000/public/pages/mainpage.php'class="login-btn">Back to Home</a>

        <?php else: ?>
            <div class="status-icon">
                <i class="fas fa-spinner fa-spin" style="color: #667eea;"></    i>
            </div>
            <div class="message">
                <h2>Verifying Your Email...</h2>
                <p>Please wait while we verify your email address.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Auto-redirect on success after 5 seconds
        <?php if (isset($success) && $success): ?>
        setTimeout(() => {
            window.location.href = 'http://localhost:8000/public/pages/mainpage.php';
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>