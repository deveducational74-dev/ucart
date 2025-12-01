<?php
// public/pages/admin.php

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
require_once $rootPath . '/core/EmailService.php';

// Now use Security class
Security::forceSSL();
Security::setSecurityHeaders();

// Check if user is logged in and is admin
if (!Session::isLoggedIn()) {
    header('Location: mainpage.php');
    exit;
}

// Check if user is admin
$database = new Database();
$conn = $database->getConnection();

$query = "SELECT is_admin FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || !$user['is_admin']) {
    header('Location: mainpage.php');
    exit;
}

// =============================================
// PAYMENT LINK HANDLING (with logging)
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_payment_link') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!Security::validateCSRFToken($csrf_token)) {
        $error = "Invalid CSRF token";
    } else {
        $user_email = $_POST['user_email'] ?? '';
        $amount = $_POST['amount'] ?? '';
        $description = $_POST['description'] ?? '';
        
        if (!empty($user_email) && !empty($amount) && !empty($description)) {
            require_once $rootPath . '/services/PaymongoService.php';
            require_once $rootPath . '/models/Payment.php';
            
            $paymongoService = new PaymongoService();
            $payment = new Payment($conn);
            
            // Create payment link
            $result = $paymongoService->createPaymentLink($amount, $description, $user_email);
            
            if ($result['success']) {
                // Get user info
                $userQuery = "SELECT id, username FROM users WHERE email = ?";
                $userStmt = $conn->prepare($userQuery);
                $userStmt->bind_param("s", $user_email);
                $userStmt->execute();
                $userResult = $userStmt->get_result();
                $user = $userResult->fetch_assoc();
                
                // Save to database
                $payment->user_id = $user ? $user['id'] : null;
                $payment->email = $user_email;
                $payment->amount = $amount;
                $payment->description = $description;
                $payment->payment_link = $result['payment_link'];
                
                if ($payment->create()) {
                    // Log the admin action for payment
                    $action = "send_payment_link";
                    $logQuery = "INSERT INTO admin_logs (admin_id, action, target_email, ip_address) 
                                VALUES (?, ?, ?, ?)";
                    $logStmt = $conn->prepare($logQuery);
                    $logStmt->bind_param("isss", $_SESSION['user_id'], $action, $user_email, $_SERVER['REMOTE_ADDR']);
                    $logStmt->execute();
                    
                    // Send email
                    $emailService = new EmailService();
                    $userName = $user ? $user['username'] : 'Customer';
                    
                    // Log email attempt for debugging
                    error_log("🔄 Attempting to send payment email to: $user_email");
                    
                    if ($emailService->sendPaymentLink($user_email, $userName, $result['payment_link'], $amount, $description)) {
                        $success = "Payment link sent successfully to $user_email!";
                        error_log("✅ Payment email sent to: $user_email");
                    } else {
                        $error = "Payment link created but email failed to send";
                        error_log("❌ Email failed to send for: $user_email");
                    }
                } else {
                    $error = "Failed to save payment record";
                }
            } else {
                $error = is_array($result['error']) ? implode(', ', $result['error']) : ($result['error'] ?? 'Unknown error');
                error_log("❌ PayMongo error: " . $error);
            }
        } else {
            $error = "Please fill all fields";
        }
    }
}

// =============================================
// GET ADMIN LOGS FOR DISPLAY
// =============================================
$adminLogs = [];
try {
    $query = "SELECT al.*, u.username as admin_username 
              FROM admin_logs al 
              LEFT JOIN users u ON al.admin_id = u.id 
              ORDER BY al.created_at DESC 
              LIMIT 50";
    $result = $conn->query($query);
    while ($row = $result->fetch_assoc()) {
        $adminLogs[] = $row;
    }
} catch (Exception $e) {
    error_log("Admin logs fetch error: " . $e->getMessage());
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!Security::validateCSRFToken($csrf_token)) {
        $error = "Invalid CSRF token";
    } else {
        $action = $_POST['action'];
        
        if ($action === 'update_settings') {
            $setting_key = $_POST['setting_key'] ?? '';
            $setting_value = $_POST['setting_value'] ?? '';
            
            if (!empty($setting_key) && isset($setting_value)) {
                try {
                    $query = "INSERT INTO site_settings (setting_key, setting_value, updated_by) 
                             VALUES (?, ?, ?) 
                             ON DUPLICATE KEY UPDATE 
                             setting_value = ?, updated_by = ?, updated_at = NOW()";
                    
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("ssisi", $setting_key, $setting_value, $_SESSION['user_id'], $setting_value, $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        $success = "Settings updated successfully!";
                    } else {
                        $error = "Failed to update settings";
                    }
                } catch (Exception $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        }
    }
}

// Get dashboard statistics
$stats = [];
try {
    // Total users
    $query = "SELECT COUNT(*) as total_users FROM users";
    $result = $conn->query($query);
    $stats['total_users'] = $result->fetch_assoc()['total_users'];

    // New users today
    $query = "SELECT COUNT(*) as new_today FROM users WHERE DATE(created_at) = CURDATE()";
    $result = $conn->query($query);
    $stats['new_today'] = $result->fetch_assoc()['new_today'];

    // Pending verifications
    $query = "SELECT COUNT(*) as pending_verifications FROM users WHERE is_verified = 0";
    $result = $conn->query($query);
    $stats['pending_verifications'] = $result->fetch_assoc()['pending_verifications'];

    // Total login attempts today
    $query = "SELECT COUNT(*) as login_attempts FROM login_attempts WHERE DATE(attempt_time) = CURDATE()";
    $result = $conn->query($query);
    $stats['login_attempts'] = $result->fetch_assoc()['login_attempts'];

    // Failed login attempts today
    $query = "SELECT COUNT(*) as failed_attempts FROM login_attempts WHERE DATE(attempt_time) = CURDATE() AND success = 0";
    $result = $conn->query($query);
    $stats['failed_attempts'] = $result->fetch_assoc()['failed_attempts'];

} catch (Exception $e) {
    error_log("Admin dashboard stats error: " . $e->getMessage());
}

// Handle unlock account request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!Security::validateCSRFToken($csrf_token)) {
        $error = "Invalid CSRF token";
    } else {
        $action = $_POST['action'];
        
        if ($action === 'unlock_account') {
            $email = $_POST['email'] ?? '';
            
            if (!empty($email)) {
                try {
                    // Unlock the account by clearing ALL failed login attempts
                    $query = "DELETE FROM login_attempts WHERE email = ? AND success = 0";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("s", $email);
                    
                    $stmt->execute();
                    $rowsDeleted = $stmt->affected_rows;
                    
                    if ($rowsDeleted > 0) {
                        $success = "Account unlocked successfully for $email!";
                        
                        // Log the admin action
                        $query = "INSERT INTO admin_logs (admin_id, action, target_email, ip_address) 
                                 VALUES (?, 'unlock_account', ?, ?)";
                        $stmt = $conn->prepare($query);
                        $stmt->bind_param("iss", $_SESSION['user_id'], $email, $_SERVER['REMOTE_ADDR']);
                        $stmt->execute();
                        
                        error_log("Admin unlocked account: $email");
                    } else {
                        $error = "Account for $email is not locked or doesn't exist";
                    }
                } catch (Exception $e) {
                    $error = "Error unlocking account: " . $e->getMessage();
                    error_log("Unlock account error: " . $e->getMessage());
                }
            }
        }
    }
}

// Get currently locked accounts (users with recent failed attempts)
$lockedAccounts = [];
try {
    $query = "SELECT la.email, la.attempt_time, la.ip_address, 
                     u.username, u.is_verified,
                     COUNT(*) as failed_attempts
              FROM login_attempts la 
              LEFT JOIN users u ON la.email = u.email 
              WHERE la.success = 0 
              AND la.attempt_time > DATE_SUB(NOW(), INTERVAL 24 HOUR)
              GROUP BY la.email 
              HAVING failed_attempts >= 3
              ORDER BY la.attempt_time DESC";
    $result = $conn->query($query);
    $lockedAccounts = [];
    while ($row = $result->fetch_assoc()) {
        $lockedAccounts[] = $row;
    }
} catch (Exception $e) {
    error_log("Locked accounts fetch error: " . $e->getMessage());
}

// Get recent users
$recentUsers = [];
try {
    $query = "SELECT id, username, email, created_at, is_verified FROM users ORDER BY created_at DESC LIMIT 10";
    $result = $conn->query($query);
    $recentUsers = [];
    while ($row = $result->fetch_assoc()) {
        $recentUsers[] = $row;
    }
} catch (Exception $e) {
    error_log("Recent users fetch error: " . $e->getMessage());
}

// Get recent login attempts
$recentLogins = [];
try {
    $query = "SELECT email, ip_address, success, attempt_time FROM login_attempts ORDER BY attempt_time DESC LIMIT 10";
    $result = $conn->query($query);
    $recentLogins = [];
    while ($row = $result->fetch_assoc()) {
        $recentLogins[] = $row;
    }
} catch (Exception $e) {    
    error_log("Recent logins fetch error: " . $e->getMessage());
}

// Get current settings
$settings = [];
try {
    $query = "SELECT setting_key, setting_value FROM site_settings";
    $result = $conn->query($query);
    $results = [];
    while ($row = $result->fetch_assoc()) {
        $results[] = $row;
    }
    
    foreach ($results as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    error_log("Settings fetch error: " . $e->getMessage());
}

// Set defaults if not exists
$terms_content = $settings['terms_of_service'] ?? 'Terms of service content will appear here.';
$privacy_content = $settings['privacy_policy'] ?? 'Privacy policy content will appear here.';

// Generate CSRF token for the page
$csrf_token = Security::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $csrf_token; ?>">
    <title>Admin Dashboard - UCART</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/adminStyle.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <a href="#" class="logo">UCART Admin</a>
            <nav class="nav-links">
                <a href="admin.php" class="nav-link active"><i></i> Dashboard</a>
            <a href="javascript:void(0)" class="nav-link" onclick="showPaymentSection()"><i></i> Payment</a>
                <div class="nav-icons">
                    <button class="nav-link login-signup-btn" id="adminUserBtn">
                        <i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </button>
                </div>
            </nav>
        </div>
    </header>

    <div class="admin-container">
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

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['total_users'] ?? 0); ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['new_today'] ?? 0); ?></div>
                <div class="stat-label">New Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['pending_verifications'] ?? 0); ?></div>
                <div class="stat-label">Pending Verification</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['login_attempts'] ?? 0); ?></div>
                <div class="stat-label">Login Attempts Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-number"><?php echo number_format($stats['failed_attempts'] ?? 0); ?></div>
                <div class="stat-label">Failed Logins</div>
            </div>
        </div>
                <!-- Quick Actions -->
        <div class="admin-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-bolt"></i> Quick Actions
                </h2>
            </div>
            
            <div class="admin-actions">
  
                <div class="quick-action" onclick="viewAnalytics()">
                    <div class="action-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="action-title">View Analytics</div>
                    <div class="action-desc">See detailed reports and insights</div>
                </div>
                
                <div class="quick-action" onclick="editTerms()">
                    <div class="action-icon">
                        <i class="fas fa-file-contract"></i>
                    </div>
                    <div class="action-title">Edit Terms</div>
                    <div class="action-desc">Update Terms of Service</div>
                </div>
                
                <div class="quick-action" onclick="editPrivacy()">
                    <div class="action-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="action-title">Edit Privacy</div>
                    <div class="action-desc">Update Privacy Policy</div>
                </div>

                <div class="quick-action" onclick="showLockedAccounts()">
                    <div class="action-icon">
                        <i class="fas fa-unlock-alt"></i>
                    </div>
                    <div class="action-title">Locked Accounts</div> 
                    <div class="action-desc">View and manage locked accounts</div>
                </div>
                
                <div class="quick-action" onclick="backupData()">
                    <div class="action-icon">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="action-title">Backup Data</div>
                    <div class="action-desc">Create system backup</div>
                </div>
            </div>
        </div>

        <!-- Locked Accounts Section -->
        <div class="admin-section locked-accounts-section" style="display: none;">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-lock"></i> Locked Accounts
                </h2>
                <div>
                    <button class="btn btn-secondary" onclick="hideLockedAccounts()">
                        <i class="fas fa-times"></i> Close
                    </button>
                    <button class="btn btn-primary" onclick="refreshLockedAccounts()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
            </div>
            
            <?php if (empty($lockedAccounts)): ?>
                <div style="text-align: center; padding: 40px; color: #718096;">
                    <i class="fas fa-check-circle" style="font-size: 3em; color: #48bb78; margin-bottom: 15px;"></i>
                    <h3 style="color: #48bb78; margin-bottom: 10px;">No Locked Accounts</h3>
                    <p>All user accounts are currently active and accessible.</p>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Failed Attempts</th>
                            <th>Last Attempt</th>
                            <th>IP Address</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lockedAccounts as $account): ?>
                        <tr>
                            <td>
                                <?php if ($account['username']): ?>
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($account['username']); ?></div>
                                    <div style="font-size: 0.85em; color: #718096;">
                                        <?php echo $account['is_verified'] ? 'Verified' : 'Unverified'; ?>
                                    </div>
                                <?php else: ?>
                                    <div style="font-style: italic; color: #a0aec0;">No account</div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($account['email']); ?></td>
                            <td>
                                <span class="status-badge status-danger"><?php echo $account['failed_attempts']; ?> attempts</span>
                            </td>
                            <td class="timestamp">
                                <?php echo date('M j, Y g:i A', strtotime($account['attempt_time'])); ?>
                            </td>
                            <td>
                                <span class="ip-address"><?php echo htmlspecialchars($account['ip_address']); ?></span>
                            </td>
                            <td>
                                <span class="status-badge status-danger">Locked</span>
                            </td>
                            <td>
                                <button class="btn btn-primary btn-sm" 
                                        onclick="unlockAccount('<?php echo htmlspecialchars($account['email']); ?>')"
                                        style="background: #48bb78; border-color: #48bb78;">
                                    <i class="fas fa-unlock"></i> Unlock
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 8px; border-left: 4px solid #ffc107;">
                    <i class="fas fa-info-circle" style="color: #856404;"></i>
                    <strong>Note:</strong> Accounts are automatically unlocked after 1 hour of no failed attempts, 
                    or you can manually unlock them using the unlock button.
                </div>
            <?php endif; ?>
        </div>
    

        <!-- Two Column Layout -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
            <!-- Recent Users -->
            <div class="admin-section">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-users"></i> Recent Users
                    </h2>
                    <button class="btn btn-primary" onclick="viewAllUsers()">
                        <i class="fas fa-list"></i> View All
                    </button>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Joined</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentUsers as $user): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 600;"><?php echo htmlspecialchars($user['username']); ?></div>
                                <div style="font-size: 0.85em; color: #718096;"><?php echo htmlspecialchars($user['email']); ?></div>
                            </td>
                            <td class="timestamp">
                                <?php echo date('M j, Y g:i A', strtotime($user['created_at'])); ?>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $user['is_verified'] ? 'status-success' : 'status-warning'; ?>">
                                    <?php echo $user['is_verified'] ? 'Verified' : 'Pending'; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Recent Login Activity -->
            <div class="admin-section">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-sign-in-alt"></i> Recent Logins
                    </h2>
                    <button class="btn btn-primary" onclick="viewLoginActivity()">
                        <i class="fas fa-chart-bar"></i> Analytics
                    </button>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Email</th>
                            <th>IP Address</th>
                            <th>Status</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentLogins as $login): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($login['email']); ?></td>
                            <td>
                                <span class="ip-address"><?php echo htmlspecialchars($login['ip_address']); ?></span>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $login['success'] ? 'status-success' : 'status-danger'; ?>">
                                    <?php echo $login['success'] ? 'Success' : 'Failed'; ?>
                                </span>
                            </td>
                            <td class="timestamp">
                                <?php echo date('M j, g:i A', strtotime($login['attempt_time'])); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <!-- Admin Activity Logs Section -->
<div class="admin-section">
    <div class="section-header">
        <h2 class="section-title">
            <i class="fas fa-clipboard-list"></i> Admin Activity Logs
        </h2>
        <button class="btn btn-primary" onclick="refreshAdminLogs()">
            <i class="fas fa-sync-alt"></i> Refresh
        </button>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Admin</th>
                <th>Action</th>
                <th>Target Email</th>
                <th>IP Address</th>
                <th>Time</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($adminLogs as $log): ?>
            <tr>
                <td>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($log['admin_username'] ?? 'Admin ' . $log['admin_id']); ?></div>
                    <div style="font-size: 0.85em; color: #718096;">ID: <?php echo $log['admin_id']; ?></div>
                </td>
                <td>
                    <span class="status-badge 
                        <?php 
                        if ($log['action'] === 'send_payment_link') echo 'status-info';
                        elseif ($log['action'] === 'unlock_account') echo 'status-success';
                        else echo 'status-secondary';
                        ?>
                    ">
                        <?php 
                        $actionText = str_replace('_', ' ', $log['action']);
                        echo ucwords($actionText); 
                        ?>
                    </span>
                </td>
                <td><?php echo htmlspecialchars($log['target_email']); ?></td>
                <td>
                    <span class="ip-address"><?php echo htmlspecialchars($log['ip_address']); ?></span>
                </td>
                <td class="timestamp">
                    <?php echo date('M j, Y g:i A', strtotime($log['created_at'])); ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if (empty($adminLogs)): ?>
        <div style="text-align: center; padding: 40px; color: #718096;">
            <i class="fas fa-clipboard-list" style="font-size: 3em; color: #a0aec0; margin-bottom: 15px;"></i>
            <h3 style="color: #a0aec0; margin-bottom: 10px;">No Admin Activity Yet</h3>
            <p>Admin actions will appear here when performed.</p>
        </div>
    <?php endif; ?>
</div> 

        <!-- Send Payment Link Section -->
<div class="admin-section payment-section" style="display: none;">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-paper-plane"></i> Send Payment Link
                </h2>
            </div>
            
            <form method="POST" class="payment-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="action" value="send_payment_link">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
                    <div class="form-group">
                        <label for="user_email">User Email</label>
                        <input type="email" id="user_email" name="user_email" required 
                               placeholder="Enter user email">
                    </div>
                    
                    <div class="form-group">
                        <label for="amount">Amount (₱)</label>
                        <input type="number" id="amount" name="amount" step="0.01" min="1" required 
                               placeholder="0.00">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <input type="text" id="description" name="description" required 
                               placeholder="Payment description">
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Send Link
                        </button>
                    </div>
                </div>
            </form>
        </div>


    <!-- Settings Modals -->
    <div class="settings-modal" id="termsModal">
        <div class="settings-content">
            <div class="settings-header">
                <h3><i class="fas fa-file-contract"></i> Edit Terms of Service</h3>
                <button class="close-modal" onclick="closeModal('termsModal')">&times;</button>
            </div>
            <form method="POST" id="termsForm">
                <div class="settings-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="update_settings">
                    <input type="hidden" name="setting_key" value="terms_of_service">
                    
                    <div class="form-group">
                        <label for="terms_content">Terms of Service Content:</label>
                        <textarea id="terms_content" name="setting_value" placeholder="Enter your terms of service content..."><?php echo htmlspecialchars($terms_content); ?></textarea>
                    </div>
                </div>
                <div class="settings-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('termsModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="settings-modal" id="privacyModal">
        <div class="settings-content">
            <div class="settings-header">
                <h3><i class="fas fa-shield-alt"></i> Edit Privacy Policy</h3>
                <button class="close-modal" onclick="closeModal('privacyModal')">&times;</button>
            </div>
            <form method="POST" id="privacyForm">
                <div class="settings-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="update_settings">
                    <input type="hidden" name="setting_key" value="privacy_policy">
                    
                    <div class="form-group">
                        <label for="privacy_content">Privacy Policy Content:</label>
                        <textarea id="privacy_content" name="setting_value" placeholder="Enter your privacy policy content..."><?php echo htmlspecialchars($privacy_content); ?></textarea>
                    </div>
                </div>
                <div class="settings-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('privacyModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php echo Security::generateCookieConsentHTML(); ?>
    <script src="../assets/js/adminScript.js"></script>
    <script src="../assets/js/script.js"></script>
</body>
</html>