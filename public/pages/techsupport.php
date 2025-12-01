<?php
// public/pages/techsupport.php

// =============================================
// SECURITY - AT THE VERY TOP
// =============================================

// Define the root path correctly
$rootPath = realpath(__DIR__ . '/../../server');

// Include required files with correct paths
require_once $rootPath . '/core/Config.php';
require_once $rootPath . '/models/Database.php';
require_once $rootPath . '/models/Session.php';
require_once $rootPath . '/core/Security.php';

// Now use Security class
Security::forceSSL();
Security::setSecurityHeaders();

// Check if user is logged in
if (!Session::isLoggedIn()) {
    header('Location: mainpage.php');
    exit;
}

// Check if user is tech support or admin
$database = new Database();
$conn = $database->getConnection();

$query = "SELECT is_admin, is_tech FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || (!$user['is_admin'] && !$user['is_tech'])) {
    header('Location: mainpage.php');
    exit;
}

// Set role variables
$is_admin = $user['is_admin'] ?? false;
$is_tech = $user['is_tech'] ?? false;
$can_view_tickets = $is_admin || $is_tech;

// Handle tech support ticket submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!Security::validateCSRFToken($csrf_token)) {
        $error = "Invalid CSRF token";
    } else {
        $action = $_POST['action'];
        
        if ($action === 'submit_ticket') {
            $name = $_POST['name'] ?? '';
            $email = $_POST['email'] ?? '';
            $subject = $_POST['subject'] ?? '';
            $priority = $_POST['priority'] ?? 'medium';
            $category = $_POST['category'] ?? 'general';
            $description = $_POST['description'] ?? '';
            $browser_info = $_POST['browser_info'] ?? '';
            $os_info = $_POST['os_info'] ?? '';
            
            // Validate required fields
            if (empty($name) || empty($email) || empty($subject) || empty($description)) {
                $error = "Please fill in all required fields";
            } elseif (strlen($description) < 20) {
                $error = "Please provide a more detailed description (at least 20 characters)";
            } else {
                try {
                    // Check if user exists in database
                    $user_check_query = "SELECT id, username, is_verified, is_tech, is_admin FROM users WHERE email = ?";
                    $user_stmt = $conn->prepare($user_check_query);
                    $user_stmt->bind_param("s", $email);
                    $user_stmt->execute();
                    $user_result = $user_stmt->get_result();
                    $user_exists = $user_result->num_rows > 0;
                    $user_data = $user_exists ? $user_result->fetch_assoc() : null;
                    
                    // Determine user type for priority
                    $user_type = 'end_user';
                    if ($user_exists) {
                        if ($user_data['is_admin']) {
                            $user_type = 'admin';
                        } elseif ($user_data['is_tech']) {
                            $user_type = 'tech_staff';
                        } else {
                            $user_type = 'verified_user';
                        }
                    }
                    
                    // Insert support ticket
                    $query = "INSERT INTO support_tickets 
                             (user_id, name, email, subject, priority, category, description, browser_info, os_info, user_exists, user_type, status, created_at) 
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', NOW())";
                    
                    $user_id = $user_exists ? $user_data['id'] : null;
                    $user_exists_flag = $user_exists ? 1 : 0;
                    
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("issssssssis", $user_id, $name, $email, $subject, $priority, $category, $description, $browser_info, $os_info, $user_exists_flag, $user_type);
                    
                    if ($stmt->execute()) {
                        $ticket_id = $conn->insert_id;
                        $success = "Support ticket submitted successfully! Your ticket ID is: #" . $ticket_id;
                        
                        // Log the ticket submission
                        error_log("Support ticket created - ID: $ticket_id, Email: $email, User type: $user_type");
                        
                        // Clear form if not logged in
                        if (!Session::isLoggedIn()) {
                            $_POST = array(); // Clear form data
                        }
                    } else {
                        $error = "Failed to submit support ticket. Please try again.";
                    }
                } catch (Exception $e) {
                    $error = "Database error: " . $e->getMessage();
                    error_log("Support ticket error: " . $e->getMessage());
                }
            }
        }
    }
}

// Get user info for display
$user_name = $_SESSION['username'] ?? '';
$user_email = $_SESSION['email'] ?? '';
$user_verified = false;

// Get verification status
$query = "SELECT is_verified FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$user_verified = $user_data['is_verified'] ?? false;

// Generate CSRF token for the page
$csrf_token = Security::generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $csrf_token; ?>">
    <title>Technical Support - UCART</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/techsupportStyle.css">
    <link rel="stylesheet" href="../assets/css/chatStyle.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <a href="mainpage.php" class="logo">UCART</a>
<nav class="nav-links">
    <a href="techsupport.php" class="nav-link active"><i></i> Technical Support</a>
    <a href="mainpage.php" class="nav-link"><i></i> View Site</a>
    <?php if (Session::isLoggedIn()): ?>
        <div class="nav-icons">
            <!-- User info that toggles user menu -->
            <button class="nav-link login-signup-btn" id="techUserBtn">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?>
            </button>
        </div>
    <?php endif; ?>
</nav>
        </div>
    </header>

    <div class="techsupport-container">
        <!-- Hero Section -->
        <div class="support-hero">
            <div class="hero-content">
                <h1><i class="fas fa-headset"></i> Technical Support</h1>
                
                <?php if (Session::isLoggedIn()): ?>
                    <div class="user-status-badge">
                        <i class="fas fa-user-check"></i>
                        Logged in as: <?php echo htmlspecialchars($user_name); ?>

                        <?php if ($is_admin): ?>
                            <span class="role-badge role-admin">Administrator</span>
                        <?php endif; ?>

                        <?php if ($is_tech): ?>
                            <span class="role-badge role-tech">Tech Support Staff</span>
                        <?php endif; ?>

                        <?php if (!$is_admin && !$is_tech): ?>
                            <span class="role-badge role-user">End User</span>
                        <?php endif; ?>

                        <?php if ($user_verified): ?>
                            <span class="status-verified">✓ Verified</span>
                        <?php else: ?>
                            <span class="status-unverified">⚠ Unverified</span>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="guest-notice">
                        <i class="fas fa-info-circle"></i>
                        You're browsing as a guest. <a href="javascript:void(0)" onclick="showLoginModal()" style="color: white; text-decoration: underline;">Login</a> for faster support.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Tech Staff Dashboard -->
        <?php if ($can_view_tickets): ?>
            <div class="staff-dashboard">
                <div class="dashboard-header">
                    <h2><i></i> Support Staff Dashboard</h2>
                    <div class="dashboard-actions">
                        <button class="btn btn-primary" onclick="viewAllTickets()">
                            <i class="fas fa-list"></i> View All Tickets
                        </button>
                        <?php if ($is_admin): ?>
                            <button class="btn btn-secondary" onclick="manageTechStaff()">
                                <i class="fas fa-users-cog"></i> Manage Staff
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="dashboard-stats">
                    <div class="dashboard-stat">
                        <div class="stat-icon">
                        </div>
                        <div class="stat-info">
                            <div class="stat-number" id="openTickets">0</div>
                            <div class="stat-label">Open Tickets</div>
                        </div>
                    </div>
                    <div class="dashboard-stat">
                        <div class="stat-icon">
                        </div>
                        <div class="stat-info">
                            <div class="stat-number" id="urgentTickets">0</div>
                            <div class="stat-label">Urgent</div>
                        </div>
                    </div>
                    <div class="dashboard-stat">
                        <div class="stat-icon">
                        </div>
                        <div class="stat-info">
                            <div class="stat-number" id="assignedTickets">0</div>
                            <div class="stat-label">Assigned to Me</div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- User-Specific Issues -->
        <?php if (Session::isLoggedIn() && !$user_verified && !$is_tech && !$is_admin): ?>
            <div class="verification-alert">
                <div class="alert-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="alert-content">
                    <h3>Verify Your Email for Better Support</h3>
                    <p>Verified users get priority support and faster response times.</p>
                    <button class="btn btn-primary" onclick="resendVerification()">
                        <i class="fas fa-paper-plane"></i> Resend Verification Email
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Quick Solutions -->
        <div class="quick-solutions">
            <h2 class="section-title">Common Technical Issues</h2>
            <div class="solutions-grid">
                <div class="solution-card" onclick="showSolution('login')">
                    <div class="solution-icon">
                        <i class="fas fa-sign-in-alt"></i>
                    </div>
                    <h3>Login Issues</h3>
                    <p>Can't sign in or forgotten password</p>
                </div>

                <div class="solution-card" onclick="showSolution('verification')">
                    <div class="solution-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3>Email Verification</h3>
                    <p>Not receiving verification emails</p>
                </div>

                <div class="solution-card" onclick="showSolution('performance')">
                    <div class="solution-icon">
                        <i class="fas fa-tachometer-alt"></i>
                    </div>
                    <h3>Slow Performance</h3>
                    <p>Website loading slowly or freezing</p>
                </div>

                <div class="solution-card" onclick="showSolution('payment')">
                    <div class="solution-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3>Payment Problems</h3>
                    <p>Payment failures or transaction issues</p>
                </div>

                <div class="solution-card" onclick="showSolution('browser')">
                    <div class="solution-icon">
                        <i class="fas fa-window-restore"></i>
                    </div>
                    <h3>Browser Issues</h3>
                    <p>Compatibility or display problems</p>
                </div>

                <div class="solution-card" onclick="showSolution('account')">
                    <div class="solution-icon">
                        <i class="fas fa-user-cog"></i>
                    </div>
                    <h3>Account Problems</h3>
                    <p>Profile, settings, or access issues</p>
                </div>
            </div>
        </div>

        <!-- Support Ticket Form (Hidden for tech staff when viewing dashboard) -->
        <?php if (!$can_view_tickets || (isset($_GET['action']) && $_GET['action'] === 'submit_ticket')): ?>
            <div class="ticket-section">
                <div class="ticket-card">
                    <div class="ticket-header">
                        <h2><i class="fas fa-ticket-alt"></i> Submit Support Ticket</h2>
                        <p>Fill out the form below and our technical team will assist you</p>
                    </div>

                    <form class="ticket-form" id="supportTicketForm" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" value="submit_ticket">
                        <input type="hidden" name="browser_info" id="browserInfo">
                        <input type="hidden" name="os_info" id="osInfo">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="ticketName">Your Name *</label>
                                <input type="text" id="ticketName" name="name" value="<?php echo htmlspecialchars($user_name); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="ticketEmail">Email Address *</label>
                                <input type="email" id="ticketEmail" name="email" value="<?php echo htmlspecialchars($user_email); ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="ticketSubject">Subject *</label>
                                <input type="text" id="ticketSubject" name="subject" placeholder="Brief description of your issue" required>
                            </div>
                            <div class="form-group">
                                <label for="ticketPriority">Priority *</label>
                                <select id="ticketPriority" name="priority" required>
                                    <option value="low">Low - General Question</option>
                                    <option value="medium" selected>Medium - Minor Issue</option>
                                    <option value="high">High - Major Functionality Issue</option>
                                    <option value="urgent">Urgent - System Down/Critical</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="ticketCategory">Issue Category *</label>
                            <select id="ticketCategory" name="category" required>
                                <option value="login">Login/Authentication</option>
                                <option value="verification">Email Verification</option>
                                <option value="performance">Performance/Speed</option>
                                <option value="payment">Payment Processing</option>
                                <option value="browser">Browser Compatibility</option>
                                <option value="account">Account Issues</option>
                                <option value="security">Security Concern</option>
                                <option value="data">Data/Profile Issue</option>
                                <option value="general" selected>General Technical Issue</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="ticketDescription">Problem Description *</label>
                            <textarea id="ticketDescription" name="description" placeholder="Please provide detailed information about the issue you're experiencing. Include steps to reproduce, error messages, and what you were trying to accomplish." rows="8" required></textarea>
                            <div class="char-count">
                                <span id="charCount">0</span> characters (minimum 20)
                            </div>
                        </div>

                        <!-- Auto-detected System Info -->
                        <div class="system-info">
                            <h4><i class="fas fa-desktop"></i> System Information (Auto-detected)</h4>
                            <div class="info-grid">
                                <div class="info-item">
                                    <label>Browser:</label>
                                    <span id="detectedBrowser">Detecting...</span>
                                </div>
                                <div class="info-item">
                                    <label>Operating System:</label>
                                    <span id="detectedOS">Detecting...</span>
                                </div>
                                <div class="info-item">
                                    <label>Screen Resolution:</label>
                                    <span id="detectedResolution">Detecting...</span>
                                </div>
                                <?php if (Session::isLoggedIn()): ?>
                                    <div class="info-item">
                                        <label>User Role:</label>
                                        <span class="role-badge 
                                            <?php echo $is_admin ? 'role-admin' : ($is_tech ? 'role-tech' : 'role-user'); ?>">
                                            <?php echo $is_admin ? 'Administrator' : ($is_tech ? 'Tech Support' : 'End User'); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="clearForm()">
                                <i class="fas fa-eraser"></i> Clear Form
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Submit Ticket
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- User Benefits -->
        <?php if (!Session::isLoggedIn()): ?>
            <div class="benefits-section">
                <div class="benefits-card">
                    <h3><i class="fas fa-crown"></i> Benefits of Creating an Account</h3>
                    <div class="benefits-grid">
                        <div class="benefit">
                            <i class="fas fa-bolt"></i>
                            <h4>Faster Support</h4>
                            <p>Verified users get priority in our support queue</p>
                        </div>
                        <div class="benefit">
                            <i class="fas fa-history"></i>
                            <h4>Ticket History</h4>
                            <p>Track all your previous support requests</p>
                        </div>
                        <div class="benefit">
                            <i class="fas fa-bell"></i>
                            <h4>Status Updates</h4>
                            <p>Get notified when your ticket is updated</p>
                        </div>
                    </div>
                    <div class="benefits-actions">
                        <button class="btn btn-primary" onclick="showLoginModal()">
                            <i class="fas fa-user-plus"></i> Create Account
                        </button>
                        <button class="btn btn-secondary" onclick="showLoginModal()">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

<!-- Chat Widget Container -->
<div id="chat-widget-container"></div>
<script src="../assets/js/unified-chat.js"></script>
<script>
// Load chat widget and initialize for tech support
fetch('../components/chat-widget.html')
    .then(response => {
        if (!response.ok) throw new Error('Failed to load chat widget');
        return response.text();
    })
    .then(html => {
        document.getElementById('chat-widget-container').innerHTML = html;
        // Initialize chat AFTER HTML is loaded
        window.unifiedChat = new UnifiedChat('tech');
        
        // Force load availability after a short delay to ensure DOM is ready
        setTimeout(() => {
            if (window.unifiedChat && window.unifiedChat.loadCurrentAvailability) {
                window.unifiedChat.loadCurrentAvailability();
            }
        }, 500);
    })
    .catch(error => {
        console.error('Error loading chat widget:', error);
    });
</script>

<!-- ============================================= -->
<!-- COOKIE CONSENT - AT THE BOTTOM OF BODY -->
<!-- ============================================= -->
<?php echo Security::generateCookieConsentHTML(); ?>
    

<script src="../assets/js/techsupportScript.js"></script>
<script src="../assets/js/script.js"></script>

</body>
</html>