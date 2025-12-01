<?php
require_once __DIR__ . '/../models/Database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AuthService.php';
require_once __DIR__ . '/../models/Session.php'; 
require_once __DIR__ . '/../core/Config.php';
require_once __DIR__ . '/../core/Security.php';
require_once __DIR__ . '/../core/EmailService.php';

class AuthController {
    private $userModel;
    private $security;
    private $emailService;
    private $authService;
    
    public function __construct() {
        try {
            error_log("Initializing AuthController...");
            
            $this->userModel = new User();
            error_log("User model loaded");
            
            $this->security = new Security();
            error_log("Security loaded");
            
            $this->emailService = new EmailService();
            error_log("EmailService loaded");
            
            $this->authService = new AuthService();
            error_log("AuthService loaded");
            
            error_log("AuthController initialized successfully");
        } catch (Exception $e) {
            error_log("AuthController constructor error: " . $e->getMessage());
            throw $e;
        }
    }

    public function submitRating() {
    $input = $this->getJsonInput();
    
    $rating = intval($input['rating'] ?? 0);
    $comment = $this->security->sanitize($input['comment'] ?? '');
    $email = $this->security->sanitize($input['email'] ?? '');
    $csrf_token = $input['csrf_token'] ?? '';
    
    // Validate CSRF token
    if (!$this->security->validateCSRFToken($csrf_token)) {
        $this->jsonResponse(false, 'Invalid security token.');
    }
    
    if ($rating < 1 || $rating > 5) {
        $this->jsonResponse(false, 'Invalid rating value.');
    }
    
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        // Check if email has already rated
        $checkQuery = "SELECT id FROM ratings WHERE email = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            $this->jsonResponse(false, 'You have already submitted a rating.');
        }
        
        // Insert rating
        $insertQuery = "INSERT INTO ratings (email, rating, comment, created_at) VALUES (?, ?, ?, NOW())";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("sis", $email, $rating, $comment);
        
        if ($insertStmt->execute()) {
            $this->jsonResponse(true, 'Thank you for your rating!');
        } else {
            $this->jsonResponse(false, 'Failed to save rating.');
        }
    } catch (Exception $e) {
        error_log("Rating submission error: " . $e->getMessage());
        $this->jsonResponse(false, 'System error. Please try again.');
    }
}

public function getRatingsData() {
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        // Get total number of ratings
        $totalQuery = "SELECT COUNT(*) as total_ratings FROM ratings";
        $totalResult = $conn->query($totalQuery);
        $totalData = $totalResult->fetch_assoc();
        $totalRatings = $totalData['total_ratings'];
        
        // Get rating distribution
        $distributionQuery = "
            SELECT 
                rating,
                COUNT(*) as count,
                ROUND((COUNT(*) * 100.0 / ?), 1) as percentage
            FROM ratings 
            GROUP BY rating 
            ORDER BY rating DESC
        ";
        $distStmt = $conn->prepare($distributionQuery);
        $distStmt->bind_param("i", $totalRatings);
        $distStmt->execute();
        $distResult = $distStmt->get_result();
        
        $distribution = [];
        while ($row = $distResult->fetch_assoc()) {
            $distribution[$row['rating']] = [
                'count' => $row['count'],
                'percentage' => $row['percentage']
            ];
        }
        
        // Calculate average rating
        $avgQuery = "SELECT AVG(rating) as average_rating FROM ratings";
        $avgResult = $conn->query($avgQuery);
        $avgData = $avgResult->fetch_assoc();
        $averageRating = round($avgData['average_rating'], 1);
        
        $this->jsonResponse(true, 'Ratings data retrieved', [
            'total_ratings' => $totalRatings,
            'average_rating' => $averageRating,
            'distribution' => $distribution
        ]);
        
    } catch (Exception $e) {
        error_log("Get ratings data error: " . $e->getMessage());
        $this->jsonResponse(false, 'Failed to load ratings data');
    }
}
    
    public function login() {
        $input = $this->getJsonInput();
        
        $email = $this->security->sanitize($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $csrf_token = $input['csrf_token'] ?? '';
        
        // Validate CSRF token
        if (!$this->security->validateCSRFToken($csrf_token)) {
            $this->jsonResponse(false, 'Invalid security token. Please refresh the page and try again.');
        }
        
        // Validate inputs
        if (empty($email) || empty($password)) {
            $this->jsonResponse(false, 'Email and password are required');
        }
        
        // Check login attempts
        $lockoutCheck = $this->authService->checkLoginAttempts($email);
        if (!$lockoutCheck['allowed']) {
            $this->jsonResponse(false, 
                "Account locked. Try again in.", 
                ['locked_out' => true, 'lockout_time' => $lockoutCheck['remaining_time']]
            );
        }
        
        // Find user
        $user = $this->userModel->findByEmail($email);
        if (!$user) {
            $this->authService->recordAttempt($email, false, 'Email not found');
            $this->jsonResponse(false, 'Invalid email or password');
        }
        
        // Check if account is verified
        if (!$user['is_verified']) {
            $this->authService->recordAttempt($email, false, 'Account not verified');
            $this->jsonResponse(false, 'Please verify your email before logging in.');
        }
        
 // Verify password
if (!$this->security->verifyPassword($password, $user['password'])) {
    $this->authService->recordAttempt($email, false, 'Invalid password');
    $this->jsonResponse(false, "Invalid email or password");
}
        
        // Handle MFA if enabled
        if ($user['mfa_enabled']) {
            $mfaCode = $this->security->generateMFACode();
            $this->authService->storeMFACode($email, $mfaCode);
            
            // Try to send email, but don't fail if email doesn't send
            $emailSent = $this->emailService->sendMFACode($email, $user['username'], $mfaCode);
            
            Session::start();
            $_SESSION['pending_user'] = $user['id'];
            $_SESSION['pending_email'] = $user['email'];
            $_SESSION['mfa_expires'] = time() + Config::MFA_CODE_EXPIRY;
            
            $this->authService->clearFailedAttempts($email);
            
            if ($emailSent) {
                $this->jsonResponse(true, 'Verification code sent to your email', [
                    'requires_mfa' => true,
                    'mfa_email' => $email
                ]);
            } else {
                // For development, return the code directly
                $this->jsonResponse(true, 'Development mode: Use this code - ' . $mfaCode, [
                    'requires_mfa' => true,
                    'debug_code' => $mfaCode,
                    'mfa_email' => $email
                ]);
            }
        }
        
// In your login method, after successful login without MFA:
Session::setUser($user);
$this->authService->clearFailedAttempts($email);
$this->authService->recordAttempt($email, true, 'Login successful');

$this->jsonResponse(true, 'Login successful!', [
    'csrf_token' => $this->security->generateCSRFToken() // Return new token
]);
    }
    
    public function resendMFA() {
    $input = $this->getJsonInput();
    
    $email = $this->security->sanitize($input['email'] ?? '');
    $csrf_token = $input['csrf_token'] ?? '';
    
    // Validate CSRF token
    if (!$this->security->validateCSRFToken($csrf_token)) {
        $this->jsonResponse(false, 'Invalid security token.');
    }
    
    if (empty($email)) {
        $this->jsonResponse(false, 'Email is required');
    }
    
    Session::start();
    
    // Check if we have a pending user for MFA
    if (!isset($_SESSION['pending_email']) || $_SESSION['pending_email'] !== $email) {
        $this->jsonResponse(false, 'No pending MFA verification found');
    }
    
    // Generate new MFA code
    $mfaCode = $this->security->generateMFACode();
    $this->authService->storeMFACode($email, $mfaCode);
    
    // Update expiration
    $_SESSION['mfa_expires'] = time() + Config::MFA_CODE_EXPIRY;
    
    // Send new code
    $user = $this->userModel->findByEmail($email);
    $emailSent = $this->emailService->sendMFACode($email, $user['username'], $mfaCode);
    
    if ($emailSent) {
        $this->jsonResponse(true, 'New verification code sent to your email!', [
            'mfa_email' => $email
        ]);
    } else {
        // For development, return the code directly
        $this->jsonResponse(true, 'Development mode: Use this code - ' . $mfaCode, [
            'debug_code' => $mfaCode,
            'mfa_email' => $email
        ]);
    }
}

    public function verifyMFA() {
        $input = $this->getJsonInput();
        
        $mfaCode = $input['mfa_code'] ?? '';
        $csrf_token = $input['csrf_token'] ?? '';
        
        // Validate CSRF token
        if (!$this->security->validateCSRFToken($csrf_token)) {
            $this->jsonResponse(false, 'Invalid security token.');
        }
        
        if (empty($mfaCode)) {
            $this->jsonResponse(false, 'Verification code is required');
        }
        
        Session::start();
        
        // Check if we have a pending user
        if (!isset($_SESSION['pending_user']) || !isset($_SESSION['pending_email'])) {
            $this->jsonResponse(false, 'No pending authentication found');
        }
        
        // Check if MFA code expired
        if (!isset($_SESSION['mfa_expires']) || time() > $_SESSION['mfa_expires']) {
            unset($_SESSION['pending_user'], $_SESSION['pending_email'], $_SESSION['mfa_expires']);
            $this->jsonResponse(false, 'Verification code has expired');
        }
        
        $email = $_SESSION['pending_email'];
        
        // Verify MFA code
        if ($this->authService->verifyMFACode($email, $mfaCode)) {
            // MFA successful - complete login
            $user = $this->userModel->findByEmail($email);
            if ($user) {
                Session::setUser($user);
                unset($_SESSION['pending_user'], $_SESSION['pending_email'], $_SESSION['mfa_expires']);
                
                $this->authService->recordAttempt($email, true, 'MFA login successful');
                $this->jsonResponse(true, 'Login successful!');
            } else {
                $this->jsonResponse(false, 'User not found');
            }
        } else {
            $this->jsonResponse(false, 'Invalid verification code');
        }
    }

public function toggleMFA() {
    $input = $this->getJsonInput();
    $csrf_token = $input['csrf_token'] ?? '';
    
    // Validate CSRF token
    if (!$this->security->validateCSRFToken($csrf_token)) {
        $this->jsonResponse(false, 'Invalid security token.');
    }
    
    Session::start();

        // Add session validation
    if (!Session::validate()) {
        $this->jsonResponse(false, 'Session expired. Please log in again.');
        return;
    }
    
    if (!Session::isLoggedIn()) {
        $this->jsonResponse(false, 'You must be logged in to change MFA settings');
    }
    
    $userEmail = Session::getUserEmail();
    $user = $this->userModel->findByEmail($userEmail);
    
    if (!$user) {
        $this->jsonResponse(false, 'User not found');
    }
    
    // Toggle MFA status
    $newStatus = $user['mfa_enabled'] ? 0 : 1;
    
    // Use User model to update MFA status
    if ($this->userModel->updateMFAStatus($userEmail, $newStatus)) {
        $this->jsonResponse(true, 'Two-Factor Authentication ' . ($newStatus ? 'enabled' : 'disabled') . ' successfully!', [
            'mfa_enabled' => (bool)$newStatus
        ]);
    } else {
        $this->jsonResponse(false, 'Failed to update MFA settings');
    }
}
    
    public function sendVerification() {
        $input = $this->getJsonInput();
        
        $username = $this->security->sanitize($input['username'] ?? '');
        $email = $this->security->sanitize($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $confirmPassword = $input['confirm_password'] ?? '';
        $csrf_token = $input['csrf_token'] ?? '';
        
        // Validate CSRF token
        if (!$this->security->validateCSRFToken($csrf_token)) {
            $this->jsonResponse(false, 'Invalid security token.');
        }
        
        // Validate inputs
        $validation = $this->validateRegistration($username, $email, $password, $confirmPassword);
        if ($validation !== true) {
            $this->jsonResponse(false, $validation);
        }
        
        // Check if email exists
        if ($this->userModel->emailExists($email)) {
            $this->jsonResponse(false, 'Email already registered');
        }
        
        // Store registration data in session for final registration
        Session::start();
        $_SESSION['pending_registration'] = [
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'timestamp' => time()
        ];
        
        // Send verification code
        $verificationCode = $this->security->generateMFACode();
        $stored = $this->authService->storeMFACode($email, $verificationCode);
        
        if ($stored) {
            $emailSent = $this->emailService->sendVerificationCode($email, $username, $verificationCode);
            if ($emailSent) {
                $this->jsonResponse(true, 'Verification code sent to your email!', [
                    'mfa_email' => $email
                ]);
            } else {
                // For development, return the code directly
                $this->jsonResponse(true, 'Development mode: Use this code - ' . $verificationCode, [
                    'debug_code' => $verificationCode,
                    'mfa_email' => $email
                ]);
            }
        } else {
            $this->jsonResponse(false, 'Failed to send verification code');
        }
    }
    
    public function verifyEmail() {
        $input = $this->getJsonInput();
        
        $email = $this->security->sanitize($input['email'] ?? '');
        $code = $this->security->sanitize($input['code'] ?? '');
        $csrf_token = $input['csrf_token'] ?? '';
        
        // Validate CSRF token
        if (!$this->security->validateCSRFToken($csrf_token)) {
            $this->jsonResponse(false, 'Invalid security token.');
        }
        
        if (empty($email) || empty($code)) {
            $this->jsonResponse(false, 'Email and verification code are required');
        }
        
        // Verify code
        if ($this->authService->verifyMFACode($email, $code)) {
            // Complete registration
            Session::start();
            if (isset($_SESSION['pending_registration'])) {
                $regData = $_SESSION['pending_registration'];
                
                $hashedPassword = $this->security->hashPassword($regData['password']);
                $verificationToken = $this->security->generateToken();
                
                if ($this->userModel->create($regData['username'], $regData['email'], $hashedPassword, $verificationToken)) {
                    unset($_SESSION['pending_registration']);
                    
                    // Send welcome email
                    $this->emailService->sendWelcomeEmail($regData['email'], $regData['username'], $verificationToken);
                    
                    $this->jsonResponse(true, 'Account created successfully! Please check your email to verify your account.');
                } else {
                    $this->jsonResponse(false, 'Registration failed');
                }
            } else {
                $this->jsonResponse(false, 'Registration session expired');
            }
        } else {
            $this->jsonResponse(false, 'Invalid or expired verification code');
        }
    }
    
    public function register() {
        $input = $this->getJsonInput();
        
        $username = $this->security->sanitize($input['username'] ?? '');
        $email = $this->security->sanitize($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $confirmPassword = $input['confirm_password'] ?? '';
        $captcha = $input['captcha'] ?? '';
        $csrf_token = $input['csrf_token'] ?? '';
        
        // Validate CSRF token
        if (!$this->security->validateCSRFToken($csrf_token)) {
            $this->jsonResponse(false, 'Invalid security token.');
        }
        
        // Validate CAPTCHA first
        if (!$this->validateCaptcha($captcha)) {
            $this->jsonResponse(false, 'Invalid security code. Please try again.');
        }
        
        // Check if email was verified
        Session::start();
        if (!isset($_SESSION['pending_registration'])) {
            $this->jsonResponse(false, 'Please verify your email first.');
        }
        
        // Validate inputs
        $validation = $this->validateRegistration($username, $email, $password, $confirmPassword);
        if ($validation !== true) {
            $this->jsonResponse(false, $validation);
        }
        
        // Check if email exists (in case of race condition)
        if ($this->userModel->emailExists($email)) {
            $this->jsonResponse(false, 'Email already registered');
        }
        
        // Check if username exists
        if ($this->userModel->usernameExists($username)) {
            $this->jsonResponse(false, 'Username already taken');
        }
        
        // Get registration data from session
        $regData = $_SESSION['pending_registration'];
        
        // Create user
        $hashedPassword = $this->security->hashPassword($regData['password']);
        $verificationToken = $this->security->generateToken();
        
        if ($this->userModel->create($regData['username'], $regData['email'], $hashedPassword, $verificationToken)) {
            // Clear session
            unset($_SESSION['pending_registration']);
            
            // Send welcome email with verification link
            $this->emailService->sendWelcomeEmail($email, $username, $verificationToken);
            
            $this->jsonResponse(true, 'Account created successfully! Please check your email to verify your account.');
        } else {
            $this->jsonResponse(false, 'Registration failed. Please try again.');
        }
    }
    
    public function logout() {
        Session::start();
        Session::destroy();
        $this->jsonResponse(true, 'Logged out successfully');
    }
    
public function checkStatus() {
    Session::start();
    
    // Check if session is valid
    $sessionValid = Session::validate();
    
    error_log("=== CHECK STATUS DEBUG ===");
    error_log("Session valid: " . ($sessionValid ? 'YES' : 'NO'));
    error_log("Session user email: " . Session::getUserEmail());
    
    if ($sessionValid && Session::isLoggedIn()) {
        $user = $this->getUserFromSession();
        if ($user) {
            $freshUser = $this->userModel->findByEmail(Session::getUserEmail());
            error_log("Fresh user data from DB: " . print_r($freshUser, true));
            
            $this->jsonResponse(true, 'User is logged in', [
                'user' => [
                    'id' => $freshUser['id'],
                    'username' => $freshUser['username'],
                    'email' => $freshUser['email'],
                    'is_verified' => $freshUser['is_verified'],
                    'is_admin' => $freshUser['is_admin'],
                    'is_tech' => $freshUser['is_tech'],
                    'mfa_enabled' => (bool)$freshUser['mfa_enabled']
                ],
                'csrf_token' => $this->security->generateCSRFToken() // Refresh token
            ]);
        } else {
            $this->jsonResponse(false, 'User session invalid', [
                'csrf_token' => $this->security->generateCSRFToken() // Refresh token even on failure
            ]);
        }
    } else {
        // Session expired or not logged in - generate new CSRF token
        $this->jsonResponse(false, 'User is not logged in', [
            'csrf_token' => $this->security->generateCSRFToken()
        ]);
    }
}

    public function checkRole() {
    Session::start();
        // Add session validation
    if (!Session::validate()) {
        $this->jsonResponse(true, 'Session expired', ['is_admin' => false, 'is_tech' => false]);
        return;
    }
    if (Session::isLoggedIn()) {
        $user = $this->getUserFromSession();
        if ($user) {
            // Get full user data with both admin and tech fields
            $fullUser = $this->userModel->findByEmail(Session::getUserEmail());
            if ($fullUser) {
                $is_admin = isset($fullUser['is_admin']) ? (bool)$fullUser['is_admin'] : false;
                $is_tech = isset($fullUser['is_tech']) ? (bool)$fullUser['is_tech'] : false;
                
                $this->jsonResponse(true, '', [
                    'is_admin' => $is_admin,
                    'is_tech' => $is_tech
                ]);
            } else {
                $this->jsonResponse(true, 'User not found', ['is_admin' => false, 'is_tech' => false]);
            }
        } else {
            $this->jsonResponse(true, 'User session invalid', ['is_admin' => false, 'is_tech' => false]);
        }
    } else {
        $this->jsonResponse(true, 'User is not logged in', ['is_admin' => false, 'is_tech' => false]);
    }
}

    
    public function getRemainingAttempts() {
        $input = $this->getJsonInput();
        
        $email = $this->security->sanitize($input['email'] ?? '');
        $csrf_token = $input['csrf_token'] ?? '';
        
        // Validate CSRF token
        if (!$this->security->validateCSRFToken($csrf_token)) {
            $this->jsonResponse(false, 'Invalid security token.');
        }
        
        if (empty($email)) {
            $this->jsonResponse(false, 'Email is required');
        }
        
        $remaining = $this->authService->getRemainingAttempts($email);
        $this->jsonResponse(true, 'Remaining attempts retrieved', [
            'remaining_attempts' => $remaining
        ]);
    }
    
    public function verifyEmailCode() {
        $input = $this->getJsonInput();
        
        $email = $this->security->sanitize($input['email'] ?? '');
        $code = $this->security->sanitize($input['code'] ?? '');
        $csrf_token = $input['csrf_token'] ?? '';
        
        // Validate CSRF token
        if (!$this->security->validateCSRFToken($csrf_token)) {
            $this->jsonResponse(false, 'Invalid security token.');
        }
        
        if (empty($email) || empty($code)) {
            $this->jsonResponse(false, 'Email and verification code are required');
        }
        
        // Verify code 
        if ($this->authService->verifyMFACode($email, $code)) {
            // Just mark the email as verified in session, don't create account yet
            Session::start();
            if (isset($_SESSION['pending_registration'])) {
                $_SESSION['pending_registration']['verified'] = true;
                $this->jsonResponse(true, 'Email verified successfully! You can now create your account.');
            } else {
                $this->jsonResponse(false, 'Registration session expired');
            }
        } else {
            $this->jsonResponse(false, 'Invalid or expired verification code');
        }
    }

    // New method to check MFA status
    public function checkMFAStatus() {
        $input = $this->getJsonInput();
        
        $email = $this->security->sanitize($input['email'] ?? '');
        $csrf_token = $input['csrf_token'] ?? '';
        
        // Validate CSRF token
        if (!$this->security->validateCSRFToken($csrf_token)) {
            $this->jsonResponse(false, 'Invalid security token.');
        }
        
        if (empty($email)) {
            $this->jsonResponse(false, 'Email is required');
        }
        
        try {
            $database = new Database();
            $conn = $database->getConnection();
            
            // Check if there's an active MFA code and its status
            $query = "SELECT code, created_at, expires_at, 
                             TIMESTAMPDIFF(SECOND, NOW(), expires_at) as seconds_remaining,
                             TIMESTAMPDIFF(SECOND, created_at, expires_at) as total_duration
                      FROM mfa_codes 
                      WHERE email = ? AND expires_at > NOW() 
                      ORDER BY created_at DESC LIMIT 1";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $mfaData = $result->fetch_assoc();
                
                $this->jsonResponse(true, 'MFA status retrieved', [
                    'has_active_code' => true,
                    'seconds_remaining' => max(0, $mfaData['seconds_remaining']),
                    'total_duration' => $mfaData['total_duration'],
                    'expires_at' => $mfaData['expires_at']
                ]);
            } else {
                $this->jsonResponse(true, 'No active MFA code', [
                    'has_active_code' => false,
                    'seconds_remaining' => 0
                ]);
            }
            
        } catch (Exception $e) {
            error_log("Check MFA status error: " . $e->getMessage());
            $this->jsonResponse(false, 'Failed to check MFA status');
        }
    }
    
public function forgotPassword() {
    $input = $this->getJsonInput();
    
    $email = $this->security->sanitize($input['email'] ?? '');
    $csrf_token = $input['csrf_token'] ?? '';
    
    if (!$this->security->validateCSRFToken($csrf_token)) {
        $this->jsonResponse(false, 'Invalid security token.');
    }
    
    if (empty($email)) {
        $this->jsonResponse(false, 'Email is required');
    }
    
    $user = $this->userModel->findByEmail($email);
    if (!$user) {
        // Don't reveal if email exists for security
        $this->jsonResponse(true, 'If the email exists, a reset link has been sent.');
        return;
    }
    
    // Generate reset token
    $resetToken = bin2hex(random_bytes(32));
    
    // Hash the token before storing (like passwords)
    $hashedToken = password_hash($resetToken, PASSWORD_DEFAULT);
    
    // Store the HASHED token in the database
    if ($this->userModel->setPasswordResetToken($email, $hashedToken)) {
        // Build the reset link
        $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/public/pages/reset_password.php?token=$resetToken&email=" . urlencode($email);
        
        error_log("Generated reset link: " . $resetLink);
        
        // Send reset email
        $emailSent = $this->emailService->sendPasswordReset($email, $user['username'], $resetLink);
        
        if ($emailSent) {
            error_log("Password reset email sent successfully to: $email");
            $this->jsonResponse(true, 'Password reset link has been sent to your email.', [
                'email_sent' => true,
                'reset_link' => $resetLink // For debugging
            ]);
        } else {
            error_log("Password reset email failed for: $email");
            // For development, return the reset link directly
            $this->jsonResponse(true, 
                'Email service temporarily unavailable. ' .
                '<br><br><strong>Please use this link to reset your password:</strong>' .
                '<br><a href="' . $resetLink . '" style="color: #667eea; word-break: break-all;">' . $resetLink . '</a>', 
                [
                    'reset_link' => $resetLink,
                    'email_sent' => false,
                    'show_link' => true
                ]
            );
        }
    } else {
        $this->jsonResponse(false, 'Failed to process password reset request.');
    }
}
    
    public function resetPassword() {
        $input = $this->getJsonInput();
        
        $token = $input['token'] ?? '';
        $email = $input['email'] ?? '';
        $newPassword = $input['new_password'] ?? '';
        $confirmPassword = $input['confirm_password'] ?? '';
        $csrf_token = $input['csrf_token'] ?? '';
        
        // Validate CSRF token
        if (!$this->security->validateCSRFToken($csrf_token)) {
            $this->jsonResponse(false, 'Invalid security token.');
        }
        
        if (empty($token) || empty($email) || empty($newPassword) || empty($confirmPassword)) {
            $this->jsonResponse(false, 'All fields are required');
        }
        
        if ($newPassword !== $confirmPassword) {
            $this->jsonResponse(false, 'Passwords do not match');
        }
        
        // Validate password strength
        $passwordValidation = $this->security->validatePassword($newPassword);
        if ($passwordValidation !== true) {
            $this->jsonResponse(false, $passwordValidation);
        }
        
        // Verify token and reset password
        $tokenHash = hash('sha256', $token);
        if ($this->userModel->validateResetToken($email, $tokenHash)) {
            $hashedPassword = $this->security->hashPassword($newPassword);
            
            if ($this->userModel->updatePassword($email, $hashedPassword)) {
                // Clear any failed login attempts for this email
                $this->authService->clearFailedAttempts($email);
                
                $this->jsonResponse(true, 'Password has been reset successfully. You can now log in with your new password.');
            } else {
                $this->jsonResponse(false, 'Failed to reset password');
            }
        } else {
            $this->jsonResponse(false, 'Invalid or expired reset token');
        }
    }
    
    public function getLegalContents() {
        try {
            $result = $this->authService->getLegalContents();
            $this->jsonResponse($result['success'], $result['message'] ?? '', [
                'terms' => $result['terms'],
                'privacy' => $result['privacy']
            ]);
        } catch (Exception $e) {
            error_log("Get legal content error: " . $e->getMessage());
            $this->jsonResponse(false, 'Failed to load legal content');
        }
    }
    
    private function getJsonInput() {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }
    
private function getUserFromSession() {
    if (Session::isLoggedIn()) {
        $user = $this->userModel->findByEmail(Session::getUserEmail());
        if ($user) {
            // Ensure all expected fields are present
            return [
                'id' => $user['id'] ?? null,
                'username' => $user['username'] ?? '',
                'email' => $user['email'] ?? '',
                'is_verified' => $user['is_verified'] ?? false,
                'is_admin' => $user['is_admin'] ?? false,
                'is_tech' => $user['is_tech'] ?? false  // Make sure this line is here
            ];
        }
    }
    return null;
}
    
    private function validateRegistration($username, $email, $password, $confirmPassword) {
        // Validate username
        if (empty($username)) {
            return 'Username is required';
        }
        
        if (strlen($username) < 3 || strlen($username) > 30) {
            return 'Username must be between 3 and 30 characters';
        }
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return 'Username can only contain letters, numbers, and underscores';
        }
        
        // Validate email
        if (empty($email)) {
            return 'Email is required';
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Please enter a valid email address';
        }
        
        // Validate password
        if (empty($password)) {
            return 'Password is required';
        }
        
        $passwordValidation = $this->security->validatePassword($password);
        if ($passwordValidation !== true) {
            return $passwordValidation;
        }
        
        // Validate password confirmation
        if ($password !== $confirmPassword) {
            return 'Passwords do not match';
        }
        
        return true;
    }
    
    private function validateCaptcha($captcha) {
        Session::start();
        $storedCaptcha = $_SESSION['captcha'] ?? '';
        
        // Clear the captcha after validation (one-time use)
        unset($_SESSION['captcha']);
        
        return !empty($captcha) && !empty($storedCaptcha) && 
               strtoupper($captcha) === strtoupper($storedCaptcha);
    }
    
    private function jsonResponse($success, $message, $data = []) {
        header('Content-Type: application/json');
        echo json_encode(array_merge([
            'success' => $success,
            'message' => $message
        ], $data));
        exit;
    }
    
}

?>