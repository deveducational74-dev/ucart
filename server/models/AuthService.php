<?php
class AuthService {
    private $db;
    private $conn;
    
    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }
    
    public function checkLoginAttempts($email) {
        $database = new Database();
        $conn = $database->getConnection();
        
        // Check if account is manually locked in locked_accounts table
        $query = "SELECT locked_until FROM locked_accounts 
                  WHERE email = ? AND unlocked_at IS NULL AND locked_until > NOW() 
                  ORDER BY locked_until DESC LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $locked = $result->fetch_assoc();
            $lockedUntil = strtotime($locked['locked_until']);
            $remaining = $lockedUntil - time();
            
            return [
                'allowed' => false,
                'remaining_time' => $remaining,
                'remaining_minutes' => ceil($remaining / 60),
                'locked_until' => $locked['locked_until'],
                'lock_type' => 'manual'
            ];
        }
        
        // Check for automatic lockout based on failed login attempts
        $lockoutTime = Config::LOCKOUT_TIME;
        $maxAttempts = Config::MAX_LOGIN_ATTEMPTS;
        
        // Count failed attempts in the last lockout period
        $query = "SELECT COUNT(*) as attempt_count 
                  FROM login_attempts 
                  WHERE email = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL ? SECOND) AND success = 0";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $email, $lockoutTime);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $resultData = $result->fetch_assoc();
        $attemptCount = $resultData['attempt_count'];
        
        if ($attemptCount >= $maxAttempts) {
            // Auto-lock the account by creating a locked_accounts record
            $this->lockAccount($email, 'Too many failed login attempts');
            
            $lockedUntil = date('Y-m-d H:i:s', time() + $lockoutTime);
            
            return [
                'allowed' => false,
                'remaining_time' => $lockoutTime,
                'remaining_minutes' => ceil($lockoutTime / 60),
                'locked_until' => $lockedUntil,
                'lock_type' => 'auto',
                'attempt_count' => $attemptCount
            ];
        }
        
        // Account is not locked - return remaining attempts
        return [
            'allowed' => true,
            'remaining_attempts' => $maxAttempts - $attemptCount,
            'attempt_count' => $attemptCount,
            'lock_type' => 'none'
        ];
    }
    
    public function recordAttempt($email, $success, $reason = '') {
        try {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            $query = "INSERT INTO login_attempts (email, ip_address, user_agent, success, reason) 
                     VALUES (?, ?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($query);
            $successInt = $success ? 1 : 0;
            $stmt->bind_param("sssis", $email, $ipAddress, $userAgent, $successInt, $reason);
            
            $result = $stmt->execute();
            error_log("LOGIN ATTEMPT - Email: $email, Success: " . ($success ? 'YES' : 'NO') . ", Reason: $reason");
            
            return $result;
            
        } catch (Exception $e) {
            error_log("Record login attempt error: " . $e->getMessage());
            return false;
        }
    }
    
    public function clearFailedAttempts($email) {
        try {
            $query = "DELETE FROM login_attempts WHERE email = ? AND success = 0";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $email);
            
            $result = $stmt->execute();
            error_log("CLEARED FAILED ATTEMPTS - Email: $email");
            
            return $result;
        } catch (Exception $e) {
            error_log("Clear failed attempts error: " . $e->getMessage());
            return false;
        }
    }
    
    public function clearOldAttempts($email) {
        try {
            // Clear attempts older than 24 hours (not lockout time)
            $oldThreshold = date('Y-m-d H:i:s', time() - (24 * 60 * 60)); // 24 hours
            $query = "DELETE FROM login_attempts WHERE email = ? AND attempt_time < ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ss", $email, $oldThreshold);
            
            $deleted = $stmt->execute();
            $count = $stmt->affected_rows;
            
            if ($count > 0) {
                error_log("CLEARED $count old attempts for: $email (older than 24 hours)");
            }
            
            return $deleted;
        } catch (Exception $e) {
            error_log("Clear old attempts error: " . $e->getMessage());
            return false;
        }
    }
    
    public function storeMFACode($email, $code) {
        try {
            error_log("Storing MFA code for: $email, Code: $code");
            
            // First delete any existing codes for this email
            $deleteQuery = "DELETE FROM mfa_codes WHERE email = ?";
            $deleteStmt = $this->conn->prepare($deleteQuery);
            $deleteStmt->bind_param("s", $email);
            $deleteStmt->execute();
            
            // Insert new code with creation time and 1 minute expiration
            $query = "INSERT INTO mfa_codes (email, code, created_at, expires_at) 
                     VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 1 MINUTE))";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ss", $email, $code);
            
            $result = $stmt->execute();
            error_log("STORE RESULT - " . ($result ? 'SUCCESS' : 'FAILED'));
            
            return $result;
        } catch (Exception $e) {
            error_log("STORE MFA CODE ERROR: " . $e->getMessage());
            return false;
        }
    }
    
    public function verifyMFACode($email, $code) {
        try {
            error_log("VERIFY MFA CODE - Email: $email, Code: '$code'");
            
            // Simple, clean query using database time
            $query = "SELECT id FROM mfa_codes 
                     WHERE email = ? 
                     AND code = ? 
                     AND expires_at > NOW()";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ss", $email, $code);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $rowCount = $result->num_rows;
            error_log("VERIFICATION - Rows found: $rowCount");
            
            if ($rowCount > 0) {
                // Delete used code
                $deleteQuery = "DELETE FROM mfa_codes WHERE email = ? AND code = ?";
                $deleteStmt = $this->conn->prepare($deleteQuery);
                $deleteStmt->bind_param("ss", $email, $code);
                $deleteStmt->execute();
                
                error_log("VERIFICATION SUCCESS");
                return true;
            }
            
            error_log("VERIFICATION FAILED");
            return false;
            
        } catch (Exception $e) {
            error_log("VERIFY MFA CODE ERROR: " . $e->getMessage());
            return false;
        }
    }
    
    public function lockAccount($email, $reason = 'Too many failed attempts') {
        try {
            $database = new Database();
            $conn = $database->getConnection();
            
            // Get user ID if exists
            $query = "SELECT id FROM users WHERE email = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $userId = null;
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $userId = $user['id'];
            }
            
            $lockedUntil = date('Y-m-d H:i:s', time() + Config::LOCKOUT_TIME);
            
            // Check if account is already locked
            $checkQuery = "SELECT id FROM locked_accounts WHERE email = ? AND unlocked_at IS NULL AND locked_until > NOW()";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows == 0) {
                // Only create new lock if not already locked
                $query = "INSERT INTO locked_accounts (user_id, email, locked_until, unlock_reason) 
                         VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("isss", $userId, $email, $lockedUntil, $reason);
                $stmt->execute();
                
                error_log("🔒 ACCOUNT LOCKED - Email: $email, Reason: $reason, Until: $lockedUntil");
            } else {
                error_log("🔒 ACCOUNT ALREADY LOCKED - Email: $email");
            }
            
            return true;
            
        } catch (Exception $e) {
            error_log("ACCOUNT LOCK ERROR: " . $e->getMessage());
            return false;
        }
    }
    
    public function unlockAccount($email, $unlockedBy = null) {
        try {
            $database = new Database();
            $conn = $database->getConnection();
            
            // Start transaction
            $conn->begin_transaction();
            
            // 1. Clear all failed login attempts for this email
            $query = "DELETE FROM login_attempts WHERE email = ? AND success = 0";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            
            // 2. Mark as unlocked in locked_accounts table if it exists
            $query = "UPDATE locked_accounts 
                     SET unlocked_at = NOW(), unlocked_by = ?, unlock_reason = 'Manually unlocked by admin'
                     WHERE email = ? AND unlocked_at IS NULL AND locked_until > NOW()";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("is", $unlockedBy, $email);
            $stmt->execute();
            
            // 3. Log the unlock action
            $query = "INSERT INTO login_attempts (email, ip_address, user_agent, success, reason) 
                     VALUES (?, '127.0.0.1', 'Admin System', 1, 'Account manually unlocked by admin')";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            
            $conn->commit();
            
            error_log("ACCOUNT UNLOCKED - Email: $email, By: " . ($unlockedBy ?? 'System'));
            return true;
            
        } catch (Exception $e) {
            if ($conn->ping()) {
                $conn->rollback();
            }
            error_log("ACCOUNT UNLOCK ERROR: " . $e->getMessage());
            return false;
        }
    }
    
    public function getRemainingAttempts($email) {
        try {
            $lockoutCheck = $this->checkLoginAttempts($email);
            
            if ($lockoutCheck['allowed']) {
                return Config::MAX_LOGIN_ATTEMPTS - $lockoutCheck['attempt_count'];
            } else {
                return 0; // Locked out
            }
        } catch (Exception $e) {
            error_log("Get remaining attempts error: " . $e->getMessage());
            return Config::MAX_LOGIN_ATTEMPTS;
        }
    }
    
    public function cleanupAttempts() {
        try {
            $database = new Database();
            $conn = $database->getConnection();
            
            // Clear attempts older than 24 hours (much longer than lockout time)
            $cleanupTime = date('Y-m-d H:i:s', time() - (24 * 60 * 60)); // 24 hours
            
            $query = "DELETE FROM login_attempts WHERE attempt_time < ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $cleanupTime);
            $stmt->execute();
            
            $cleaned = $stmt->affected_rows;
            
            error_log("CLEANUP - Removed $cleaned old login attempts older than 24 hours");
            
            return [
                'success' => true,
                'cleaned' => $cleaned,
                'message' => "Cleaned $cleaned old login attempts"
            ];
            
        } catch (Exception $e) {
            error_log("Cleanup error: " . $e->getMessage());
            return [
                'success' => false,
                'cleaned' => 0,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getLockedAccounts() {
        try {
            $query = "SELECT la.*, u.username, u.is_verified,
                      CASE 
                        WHEN la.locked_until > NOW() THEN 'active'
                        ELSE 'expired'
                      END as lock_status
                      FROM locked_accounts la 
                      LEFT JOIN users u ON la.user_id = u.id 
                      WHERE la.unlocked_at IS NULL 
                      AND la.locked_at > DATE_SUB(NOW(), INTERVAL 2 HOUR)
                      ORDER BY la.locked_at DESC";
            $result = $this->conn->query($query);
            $lockedAccounts = [];
            while ($row = $result->fetch_assoc()) {
                $lockedAccounts[] = $row;
            }
            return $lockedAccounts;
        } catch (Exception $e) {
            error_log("Locked accounts fetch error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getLegalContents() {
        try {
            $query = "SELECT setting_key, setting_value FROM site_settings 
                     WHERE setting_key IN ('terms_of_service', 'privacy_policy')";
            $result = $this->conn->query($query);
            $results = [];
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
            
            $contents = [
                'terms' => 'Terms of service content will appear here.',
                'privacy' => 'Privacy policy content will appear here.'
            ];
            
            foreach ($results as $row) {
                if ($row['setting_key'] === 'terms_of_service') {
                    $contents['terms'] = $row['setting_value'];
                } elseif ($row['setting_key'] === 'privacy_policy') {
                    $contents['privacy'] = $row['setting_value'];
                }
            }
            
            return [
                'success' => true,
                'terms' => $contents['terms'],
                'privacy' => $contents['privacy']
            ];
            
        } catch (Exception $e) {
            error_log("Get legal content error: " . $e->getMessage());
            return [
                'success' => false,
                'terms' => 'Terms of service content will appear here.',
                'privacy' => 'Privacy policy content will appear here.',
                'message' => 'Failed to load legal content'
            ];
        }
    }
}
?>