<?php
// public/pages/reset_password.php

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

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = Security::generateCSRFToken();
}

$csrf_token = $_SESSION['csrf_token'];

// Get token and email from URL
$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';

error_log("=== RESET PASSWORD DEBUG ===");
error_log("Reset password attempt - Token: $token, Email: $email");
error_log("GET parameters: " . print_r($_GET, true));

// Verify token is valid
$tokenValid = false;
$error = null;
$success = false;
$message = '';

if (!empty($token) && !empty($email)) {
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        error_log("Database connection successful");
        
        // Get user with token hash
        $query = "SELECT id, username, verification_token FROM users WHERE email = ? AND is_verified = 1";
        error_log("Query: $query");
        error_log("Email parameter: $email");
        
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        error_log("Number of rows found: " . $result->num_rows);
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            $storedTokenHash = $user['verification_token'];
            
            error_log("User found - ID: " . $user['id'] . ", Username: " . $user['username']);
            error_log("Stored token hash: " . ($storedTokenHash ? 'EXISTS' : 'NULL/EMPTY'));
            error_log("Provided token: $token");
            
            // Check if token exists in database
            if (empty($storedTokenHash)) {
                $error = "No reset token found for this account. Please request a new password reset.";
                error_log("ERROR: Stored token hash is empty or null");
            } else {
                // Verify token - adjust this based on how you hash tokens
                error_log("Attempting token verification...");
                $tokenVerified = password_verify($token, $storedTokenHash);
                error_log("Token verification result: " . ($tokenVerified ? 'SUCCESS' : 'FAILED'));
                
                if ($tokenVerified) {
                    $tokenValid = true;
                    error_log("Token validated for user: " . $user['username']);
                    
                    // Handle form submission
                    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])) {
                        error_log("Form submission detected");
                        
                        // Verify CSRF token
                        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                            $error = "Security token invalid. Please try again.";
                            error_log("CSRF token validation failed");
                        } else {
                            $new_password = $_POST['new_password'] ?? '';
                            $confirm_password = $_POST['confirm_password'] ?? '';
                            
                            if (empty($new_password) || empty($confirm_password)) {
                                $error = 'Please fill in all fields.';
                            } elseif ($new_password !== $confirm_password) {
                                $error = 'Passwords do not match.';
                            } elseif (strlen($new_password) < 8) {
                                $error = 'Password must be at least 8 characters long.';
                            } else {
                                // Update password in database and clear the token
                                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                                
                                $updateQuery = "UPDATE users SET password = ?, verification_token = NULL WHERE email = ?";
                                error_log("Update query: $updateQuery");
                                
                                $updateStmt = $conn->prepare($updateQuery);
                                if (!$updateStmt) {
                                    throw new Exception("Prepare failed: " . $conn->error);
                                }
                                
                                $updateStmt->bind_param("ss", $hashed_password, $email);
                                
                                if ($updateStmt->execute()) {
                                    $success = true;
                                    $message = 'Your password has been reset successfully! You can now login with your new password.';
                                    $tokenValid = false; // Token is now used
                                    error_log("Password reset successful for: $email");
                                } else {
                                    $error = 'Failed to reset password. Please try again.';
                                    error_log("Password reset failed for: $email - " . $updateStmt->error);
                                }
                            }
                        }
                    }
                } else {
                    $error = "Invalid or expired reset link. Please request a new password reset.";
                    error_log("Token verification failed for email: $email");
                    error_log("Debug info - Provided token length: " . strlen($token));
                    error_log("Debug info - Stored hash length: " . strlen($storedTokenHash));
                    
                    // Additional debug: check if it's a timing issue
                    $alternativeCheck = hash_equals($storedTokenHash, $token);
                    error_log("Alternative check (hash_equals): " . ($alternativeCheck ? 'SUCCESS' : 'FAILED'));
                }
            }
        } else {
            $error = "Invalid or expired reset link. Please request a new password reset.";
            error_log("User not found or not verified for email: $email");
            error_log("Possible reasons: email doesn't exist, user not verified, or multiple rows found");
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $error = "System error. Please try again later.";
        error_log("Reset password database error: " . $e->getMessage());
        error_log("Error trace: " . $e->getTraceAsString());
    }
} else {
    $error = "Invalid reset link. Please request a new password reset.";
    error_log("Missing token or email in reset link");
    error_log("Token empty: " . (empty($token) ? 'YES' : 'NO'));
    error_log("Email empty: " . (empty($email) ? 'YES' : 'NO'));
}

error_log("Final status - TokenValid: " . ($tokenValid ? 'YES' : 'NO') . ", Error: " . ($error ?: 'NONE'));
error_log("=== END RESET PASSWORD DEBUG ===");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - U-CART</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/resetpasswordStyle.css">
</head>
<body>
    <div class="reset-password-container">
        <div class="reset-password-card">
            <div class="reset-password-header">
                <h1>UCART</h1>
                <p>Create New Password</p>
            </div>
            
            <!-- DEBUG VERSION - Show detailed error info -->
            <?php if (isset($_GET['debug'])): ?>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-family: monospace;">
                    <h3>Debug Information:</h3>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
                    <p><strong>Token:</strong> <?php echo htmlspecialchars($token); ?></p>
                    <p><strong>Token Valid:</strong> <?php echo $tokenValid ? 'YES' : 'NO'; ?></p>
                    <p><strong>Error:</strong> <?php echo htmlspecialchars($error ?? 'None'); ?></p>
                    <p><strong>Check your error_log for detailed debugging information</strong></p>
                </div>
            <?php endif; ?>
            
            <?php if ($error && !$success): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
                <div style="text-align: center; margin-top: 15px;">
                    <p style="font-size: 0.9rem; color: #666; margin-bottom: 10px;">
                        Still having issues? <a href="forgot_password.php" style="color: #667eea;">Request a new reset link</a>
                    </p>
                    <a href="mainpage.php" class="login-btn" style="display: inline-block; text-decoration: none; padding: 12px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px; font-weight: 600;">Back to Home</a>
                </div>
            <?php elseif ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="mainpage.php" class="login-btn" style="display: inline-block; text-decoration: none; padding: 12px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px; font-weight: 600;">Go to Login</a>
                </div>
            <?php elseif ($tokenValid): ?>
                <form id="resetPasswordForm" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required>
                        <div class="password-strength" id="passwordStrength"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                        <div id="passwordMatch" style="margin-top: 5px; font-size: 0.8rem; font-weight: 600;"></div>
                    </div>
                    
                    <div class="password-requirements">
                        <strong>Password Requirements:</strong>
                        <div class="requirement" id="reqLength">
                            <i class="fas fa-circle"></i>
                            At least 8 characters
                        </div>
                        <div class="requirement" id="reqUpper">
                            <i class="fas fa-circle"></i>
                            One uppercase letter
                        </div>
                        <div class="requirement" id="reqLower">
                            <i class="fas fa-circle"></i>
                            One lowercase letter
                        </div>
                        <div class="requirement" id="reqNumber">
                            <i class="fas fa-circle"></i>
                            One number
                        </div>
                        <div class="requirement" id="reqSpecial">
                            <i class="fas fa-circle"></i>
                            One special character
                        </div>
                    </div>
                    
                    <button type="submit" class="login-btn" id="resetButton">Reset Password</button>
                </form>
                
                <div class="back-link">
                    <a href="mainpage.php">Back to Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($tokenValid): ?>
    <script src="../assets/js/resetpasswordScript.js"></script>
    <?php endif; ?>
</body>
</html>