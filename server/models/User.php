<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/../core/Security.php'; // Add this line

class User {
    private $db;
    private $conn;
    
    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }
    
    public function findByEmail($email) {
        // Search using email hash for encrypted emails
        $emailHash = hash('sha256', $email);
        
        $query = "SELECT id, username, email, email_encrypted, email_last_four, password, 
                         is_verified, verification_token, mfa_enabled, password_changed_at, 
                         created_at, updated_at, is_admin, is_tech 
                  FROM users WHERE email = ? OR email_hash = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $email, $emailHash);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        // If user found with encrypted email, decrypt it
        if ($user && !empty($user['email_encrypted'])) {
            try {
                $user['email'] = Security::decryptData($user['email_encrypted']);
            } catch (Exception $e) {
                error_log("Email decryption error for user {$user['id']}: " . $e->getMessage());
                // Keep the encrypted version if decryption fails
            }
        }
        
        return $user;
    }
    
    public function emailExists($email) {
        $user = $this->findByEmail($email);
        return $user !== null;
    }
    
    public function create($username, $email, $password, $verificationToken) {
        try {
            // Encrypt the email before storing
            $encryptedEmail = Security::encryptData($email);
            $emailLastFour = substr($email, -4);
            $emailHash = hash('sha256', $email);
            $hashedToken = hash('sha256', $verificationToken);
            
            $query = "INSERT INTO users (username, email, email_encrypted, email_last_four, email_hash, 
                                        password, verification_token, is_verified, created_at) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sssssss", $username, $email, $encryptedEmail, $emailLastFour, 
                             $emailHash, $password, $hashedToken);
            
            error_log("User creation - Email encrypted for: $email");
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("User creation error: " . $e->getMessage());
            return false;
        }
    }
    
    public function verifyEmail($token) {
        $query = "UPDATE users SET is_verified = 1, verification_token = NULL 
                 WHERE verification_token = ? AND is_verified = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $token);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }
    
    public function updatePassword($email, $hashedPassword) {
        $query = "UPDATE users SET password = ?, verification_token = NULL 
                 WHERE email = ? OR email_hash = ?";
        
        $emailHash = hash('sha256', $email);
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sss", $hashedPassword, $email, $emailHash);
        return $stmt->execute();
    }
    
    public function updateMFAStatus($email, $mfaEnabled) {
        try {
            $emailHash = hash('sha256', $email);
            $query = "UPDATE users SET mfa_enabled = ? WHERE email = ? OR email_hash = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("iss", $mfaEnabled, $email, $emailHash);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Update MFA status error: " . $e->getMessage());
            return false;
        }
    }
    
    public function usernameExists($username) {
        $query = "SELECT id FROM users WHERE username = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->num_rows > 0;
    }
    
    public function setPasswordResetToken($email, $token) {
        try {
            $emailHash = hash('sha256', $email);
            $query = "UPDATE users SET verification_token = ? WHERE email = ? OR email_hash = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sss", $token, $email, $emailHash);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Set password reset token error: " . $e->getMessage());
            return false;
        }
    }

    public function setResetToken($email, $token) {
        $tokenHash = hash('sha256', $token);
        $emailHash = hash('sha256', $email);
        $query = "UPDATE users SET verification_token = ? WHERE email = ? OR email_hash = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sss", $tokenHash, $email, $emailHash);
        return $stmt->execute();
    }
    
    public function validateResetToken($email, $tokenHash) {
        $emailHash = hash('sha256', $email);
        $query = "SELECT id FROM users WHERE (email = ? OR email_hash = ?) AND verification_token = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sss", $email, $emailHash, $tokenHash);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->num_rows > 0;
    }
    
    // New method to get user data for display (without decrypting email)
    public function getUserForDisplay($userId) {
        $query = "SELECT id, username, email_last_four, is_verified, mfa_enabled, 
                         created_at, updated_at, is_admin, is_tech 
                  FROM users WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        $user = $stmt->get_result()->fetch_assoc();
        
        // Create masked email for display
        if ($user) {
            $user['email_display'] = "***" . $user['email_last_four'];
        }
        
        return $user;
    }
    
    // New method to get decrypted email (only when needed for sending emails)
    public function getDecryptedEmail($userId) {
        $query = "SELECT email_encrypted FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result && !empty($result['email_encrypted'])) {
            try {
                return Security::decryptData($result['email_encrypted']);
            } catch (Exception $e) {
                error_log("Email decryption error for user $userId: " . $e->getMessage());
                return null;
            }
        }
        
        return null;
    }
}
?>