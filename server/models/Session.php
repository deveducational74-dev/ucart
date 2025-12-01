<?php
// server/models/Session.php

require_once __DIR__ . '/../core/Config.php';

class Session {
    
public static function start() {
    if (session_status() == PHP_SESSION_NONE) {
        // Configure session BEFORE starting
        session_set_cookie_params([
            'lifetime' => Config::SESSION_TIMEOUT, // This should match
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax' 
        ]);

        // Start the session
        session_start();
        
        error_log("Session started: " . session_id());
        error_log("Session data: " . json_encode($_SESSION));
    }
}
    
public static function validate() {
    self::start();
    
    // Always set/update LAST_ACTIVITY on every validation
    $now = time();
    
    // Initialize LAST_ACTIVITY if not set
    if (!isset($_SESSION['LAST_ACTIVITY'])) {
        $_SESSION['LAST_ACTIVITY'] = $now;
        return true;
    }
    
    // Check timeout
    $timeout = Config::SESSION_TIMEOUT;
    $timeSinceActivity = $now - $_SESSION['LAST_ACTIVITY'];
    
    if ($timeSinceActivity > $timeout) {
        error_log("Session expired: {$timeSinceActivity}s > {$timeout}s");
        self::destroy();
        return false;
    }
    
    // Update activity timestamp
    $_SESSION['LAST_ACTIVITY'] = $now;
    return true;
}
    
    public static function setUser($user) {
        self::start();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['LAST_ACTIVITY'] = time();
        $_SESSION['USER_AGENT'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $_SESSION['IP_ADDRESS'] = $_SERVER['REMOTE_ADDR'] ?? '';
    }
    
    public static function destroy() {
        if (session_status() !== PHP_SESSION_NONE) {
            $_SESSION = array();
            
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
            
            session_destroy();
            error_log("Session destroyed");
        }
    }
    
    public static function isLoggedIn() {
        self::start();
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    public static function getUserId() {
        self::start();
        return $_SESSION['user_id'] ?? null;
    }
    
    public static function getUserEmail() {
        self::start();
        return $_SESSION['email'] ?? null;
    }
    
    public static function getUser() {
        self::start();
        if (self::isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'email' => $_SESSION['email']
            ];
        }
        return null;
    }
    
    public static function isAdmin() {
        return false;
    }
}
?>