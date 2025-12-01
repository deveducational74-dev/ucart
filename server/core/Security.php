<?php
class Security {
    
    // Prevent SQL Injection
    public static function sanitize($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
    
    // Prevent Cross-Site Scripting (XSS)
    public static function xssClean($data) {
        if (is_array($data)) {
            return array_map([self::class, 'xssClean'], $data);
        }
        
        $data = trim($data);
        $data = stripslashes($data);
        
        // Remove any attribute starting with "on" or xmlns
        $data = preg_replace('#(<[^>]+?[\x00-\x20"\'])(?:on|xmlns)[^>]*+>#iu', '$1>', $data);
        
        // Remove javascript: and vbscript: protocols
        $data = preg_replace('#([a-z]*)[\x00-\x20]*=[\x00-\x20]*([`\'"]*)[\x00-\x20]*j[\x00-\x20]*a[\x00-\x20]*v[\x00-\x20]*a[\x00-\x20]*s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:#iu', '$1=$2nojavascript...', $data);
        $data = preg_replace('#([a-z]*)[\x00-\x20]*=([\'"]*)[\x00-\x20]*v[\x00-\x20]*b[\x00-\x20]*s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:#iu', '$1=$2novbscript...', $data);
        $data = preg_replace('#([a-z]*)[\x00-\x20]*=([\'"]*)[\x00-\x20]*-moz-binding[\x00-\x20]*:#u', '$1=$2nomozbinding...', $data);
        
        // Only works in IE: <span style="width: expression(alert('Ping!'));"></span>
        $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?expression[\x00-\x20]*\([^>]*+>#i', '$1>', $data);
        $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?behaviour[\x00-\x20]*\([^>]*+>#i', '$1>', $data);
        $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:*[^>]*+>#iu', '$1>', $data);
        
        // Remove namespaced elements
        $data = preg_replace('#</*\w+:\w[^>]*+>#i', '', $data);
        
        return htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    // Sanitize HTML content (for rich text areas)
    public static function sanitizeHTML($html) {
        $config = HTMLPurifier_Config::createDefault();
        $purifier = new HTMLPurifier($config);
        return $purifier->purify($html);
    }
    
    public static function generateCSRFToken() {
        // Ensure session is started first
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Only generate if one doesn't exist
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            error_log("Generated new CSRF token: " . substr($_SESSION['csrf_token'], 0, 20) . "...");
        } else {
            error_log("Using existing CSRF token: " . substr($_SESSION['csrf_token'], 0, 20) . "...");
        }
        
        error_log("Returning CSRF token. Session ID: " . session_id());
        error_log("Session now contains: " . json_encode($_SESSION));
        
        return $_SESSION['csrf_token'];
    }
    
    public static function validateCSRFToken($token) {
        // Ensure session is started
        if (session_status() === PHP_SESSION_NONE) {
            error_log("STARTED");
            session_start();
        }
        
        $storedToken = $_SESSION['csrf_token'] ?? null;
        
        error_log("=== CSRF VALIDATION ===");
        error_log("Session ID: " . session_id());
        error_log("Token received: " . ($token ? substr($token, 0, 20) . "..." : "EMPTY/NULL"));
        error_log("Token in session: " . ($storedToken ? substr($storedToken, 0, 20) . "..." : "EMPTY/NULL"));
        error_log("Full session: " . json_encode($_SESSION));
        
        if (empty($token)) {
            error_log("FAILED: Received token is empty");
            return false;
        }
        
        if (empty($storedToken)) {
            error_log("FAILED: No token in session");
            return false;
        }
        
        $isValid = hash_equals($storedToken, $token);
        error_log("RESULT: " . ($isValid ? "PASSED ✓" : "FAILED ✗"));
        error_log("=== END VALIDATION ===\n");
        
        return $isValid;
    }
    
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public static function validatePassword($password) {
        if (strlen($password) < Config::MIN_PASSWORD_LENGTH) {
            return "Password must be at least " . Config::MIN_PASSWORD_LENGTH . " characters";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return "Password must contain at least one uppercase letter";
        }
        if (!preg_match('/[a-z]/', $password)) {
            return "Password must contain at least one lowercase letter";
        }
        if (!preg_match('/[0-9]/', $password)) {
            return "Password must contain at least one number";
        }
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            return "Password must contain at least one special character";
        }
        return true;
    }
    
    public static function generateMFACode() {
        $code = '';
        for ($i = 0; $i < Config::MFA_CODE_LENGTH; $i++) {
            $code .= random_int(0, 9);
        }
        return $code;
    }
    
    public static function generateToken() {
        return bin2hex(random_bytes(32));
    }
    
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    // =============================================
    // ENCRYPTION METHODS FOR SENSITIVE DATA
    // =============================================
    
    // Encrypt sensitive data (credit cards, personal info)
    public static function encryptData($data) {
        if (empty($data)) return $data;
        
        $key = self::getEncryptionKey();
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
        
        if ($encrypted === false) {
            throw new Exception('Encryption failed');
        }
        
        return base64_encode($encrypted . '::' . $iv);
    }
    
    // Decrypt sensitive data
    public static function decryptData($encryptedData) {
        if (empty($encryptedData)) return $encryptedData;
        
        $key = self::getEncryptionKey();
        list($encrypted_data, $iv) = explode('::', base64_decode($encryptedData), 2);
        $decrypted = openssl_decrypt($encrypted_data, 'aes-256-cbc', $key, 0, $iv);
        
        if ($decrypted === false) {
            throw new Exception('Decryption failed');
        }
        
        return $decrypted;
    }
    
    // Get encryption key from secure source
    private static function getEncryptionKey() {
        // Use environment variable or fallback to config
        $key = getenv('ENCRYPTION_KEY') ?: Config::ENCRYPTION_KEY;
        
        if (empty($key)) {
            throw new Exception('Encryption key not configured');
        }
        
        // Ensure key is exactly 32 bytes for AES-256
        return hash('sha256', $key, true);
    }
    
    // Encrypt credit card number (stores only last 4 digits in plain text)
    public static function encryptCreditCard($cardNumber, $cardHolder = '') {
        // Store only last 4 digits for display purposes
        $lastFour = substr($cardNumber, -4);
        $encryptedCard = self::encryptData($cardNumber);
        
        return [
            'encrypted_data' => $encryptedCard,
            'last_four' => $lastFour,
            'card_holder' => self::encryptData($cardHolder),
            'hash' => hash('sha256', $cardNumber) // For duplicate detection
        ];
    }
    
    // Validate credit card format (Luhn algorithm)
    public static function validateCreditCard($cardNumber) {
        // Remove non-numeric characters
        $cardNumber = preg_replace('/\D/', '', $cardNumber);
        
        // Check if card number is valid using Luhn algorithm
        $sum = 0;
        $reverse = strrev($cardNumber);
        
        for ($i = 0; $i < strlen($reverse); $i++) {
            $digit = intval($reverse[$i]);
            if ($i % 2 == 1) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
        }
        
        return $sum % 10 == 0;
    }
    
    // Mask sensitive data for display
    public static function maskData($data, $visibleChars = 4) {
        if (strlen($data) <= $visibleChars * 2) {
            return str_repeat('*', strlen($data));
        }
        
        $firstVisible = substr($data, 0, $visibleChars);
        $lastVisible = substr($data, -$visibleChars);
        $maskLength = strlen($data) - ($visibleChars * 2);
        
        return $firstVisible . str_repeat('*', $maskLength) . $lastVisible;
    }
    
    // =============================================
    // SSL/TLS ENFORCEMENT
    // =============================================
    
    // Force HTTPS redirect
    public static function forceSSL() {
        if (!self::isHTTPS() && !self::isLocalhost()) {
            $url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
            header('HTTP/1.1 301 Moved Permanently');
            header('Location: ' . $url);
            exit();
        }
    }
    
    // Check if connection is using HTTPS
    public static function isHTTPS() {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
               (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ||
               (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https');
    }
    
    // Check if running on localhost (for development)
    public static function isLocalhost() {
        $whitelist = ['127.0.0.1', '::1', 'localhost'];
        return in_array($_SERVER['REMOTE_ADDR'], $whitelist);
    }
    
    // Set security headers
    public static function setSecurityHeaders() {
        // HSTS - Force HTTPS for 1 year including subdomains
        if (self::isHTTPS()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
        }
        
        // X-Frame-Options - Prevent clickjacking
        header('X-Frame-Options: DENY');
        
        // X-Content-Type-Options - Prevent MIME type sniffing
        header('X-Content-Type-Options: nosniff');
        
        // X-XSS-Protection - Enable XSS protection
        header('X-XSS-Protection: 1; mode=block');
        
        // Referrer-Policy - Control referrer information
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        // Content-Security-Policy - Prevent XSS and other attacks
        self::setCSPHeader();
        
        // Permissions-Policy - Control browser features
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    }
    
    // Set Content Security Policy header
    private static function setCSPHeader() {
        $csp = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net",
            "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com",
            "font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com",
            "img-src 'self' data: https:",
            "connect-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'"
        ];
        
        header("Content-Security-Policy: " . implode('; ', $csp));
    }
    
    // =============================================
    // PRIVACY & COOKIE CONSENT
    // =============================================
    
    // Check if user has given cookie consent
    public static function hasCookieConsent() {
        Session::start();
        return isset($_SESSION['cookie_consent']) && $_SESSION['cookie_consent'] === true;
    }
    
    // Set cookie consent
    public static function setCookieConsent($consent = true) {
        Session::start();
        $_SESSION['cookie_consent'] = $consent;
        
        // Set a long-term cookie to remember consent
        if ($consent) {
            setcookie('cookie_consent', 'accepted', time() + (365 * 24 * 60 * 60), '/', '', self::isHTTPS(), true);
        }
    }
    
    // Handle privacy-sensitive data
    public static function handlePrivacyData($data, $type) {
        switch ($type) {
            case 'email':
                return self::encryptData($data);
                
            case 'phone':
                return self::encryptData($data);
                
            case 'address':
                return self::encryptData($data);
                
            case 'credit_card':
                return self::encryptCreditCard($data);
                
            case 'ip_address':
                // Anonymize IP address (remove last octet)
                return self::anonymizeIP($data);
                
            default:
                return self::encryptData($data);
        }
    }
    
    // Anonymize IP address for privacy
    public static function anonymizeIP($ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return preg_replace('/\.\d+$/', '.0', $ip);
        } elseif (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return preg_replace('/:[^:]+$/', ':0000', $ip);
        }
        return '0.0.0.0';
    }
    
    // Generate privacy-compliant tracking ID
    public static function generatePrivacyID($userData) {
        // Create a hash that can't be reversed to original data
        $salt = self::getEncryptionKey();
        $dataToHash = $userData['email'] . $userData['created_at'] . $salt;
        return hash('sha256', $dataToHash);
    }
    
    // Check if GDPR compliance is needed (EU users)
    public static function isGDPRRequired() {
        $euCountries = [
            'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU',
            'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK'
        ];
        
        $country = self::getUserCountry();
        return in_array($country, $euCountries);
    }
    
    // Get user country from IP (simplified)
    private static function getUserCountry() {
        // In a real implementation, you'd use a GeoIP service
        // This is a simplified version
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        
        // For demo purposes, return a default
        // In production, implement proper GeoIP lookup
        return 'US'; // Default to US
    }
    
    // Generate cookie consent HTML
    public static function generateCookieConsentHTML() {
        if (self::hasCookieConsent()) {
            return '';
        }
        
        return '
        <div id="cookie-consent-banner" style="
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #2c3e50;
            color: white;
            padding: 20px;
            z-index: 10000;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.3);
        ">
            <div style="max-width: 1200px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between;">
                <div style="flex: 1;">
                    <h4 style="margin: 0 0 8px 0; color: white;">Cookie Consent</h4>
                    <p style="margin: 0; font-size: 14px; opacity: 0.9;">
                        We use cookies to enhance your experience, analyze site traffic, and for marketing purposes. 
                        By clicking "Accept", you consent to our use of cookies. 
                        <a href="/privacy" style="color: #3498db; text-decoration: underline;">Learn more</a>
                    </p>
                </div>
                <div style="margin-left: 20px;">
                    <button onclick="acceptCookies()" style="
                        background: #27ae60;
                        color: white;
                        border: none;
                        padding: 10px 20px;
                        border-radius: 5px;
                        cursor: pointer;
                        font-weight: bold;
                    ">Accept</button>
                    <button onclick="declineCookies()" style="
                        background: transparent;
                        color: white;
                        border: 1px solid white;
                        padding: 10px 20px;
                        border-radius: 5px;
                        cursor: pointer;
                        margin-left: 10px;
                    ">Decline</button>
                </div>
            </div>
        </div>
        <script>
        function acceptCookies() {
            fetch("/server/api/privacy.php", {
                method: "POST",
                headers: {"Content-Type": "application/json"},
                body: JSON.stringify({action: "accept_cookies"})
            }).then(() => {
                document.getElementById("cookie-consent-banner").style.display = "none";
            });
        }
        
        function declineCookies() {
            fetch("/server/api/privacy.php", {
                method: "POST",
                headers: {"Content-Type": "application/json"},
                body: JSON.stringify({action: "decline_cookies"})
            }).then(() => {
                document.getElementById("cookie-consent-banner").style.display = "none";
            });
        }
        </script>';
    }
    
    // Data retention and cleanup
    public static function shouldRetainData($dataType, $createdAt) {
        $retentionPeriods = [
            'login_attempts' => '6 months',
            'user_activity' => '1 year',
            'personal_data' => '7 years',
            'analytics' => '2 years',
            'backups' => '1 year'
        ];
        
        $period = $retentionPeriods[$dataType] ?? '1 year';
        $retentionSeconds = strtotime($period) - time();
        $dataAge = time() - strtotime($createdAt);
        
        return $dataAge < $retentionSeconds;
    }
}
?>