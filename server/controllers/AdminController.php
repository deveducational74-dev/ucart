<?php
class AdminController {
    private $userModel;
    private $security;
    
    public function __construct() {
        $this->userModel = new User();
        $this->security = new Security();
        $this->checkAdmin();
    }
    
    public function dashboard() {
        $stats = $this->getDashboardStats();
        $this->render('admin/dashboard', ['stats' => $stats]);
    }
    
    public function getLockedAccounts() {
        $lockedAccounts = $this->getLockedAccountsData();
        $this->jsonResponse(true, '', ['accounts' => $lockedAccounts]);
    }
    
    public function unlockAccount() {
        $this->validateCSRF();
        
        $email = $this->security->sanitize($_POST['email'] ?? '');
        if (empty($email)) {
            $this->jsonResponse(false, 'Email is required');
        }
        
        $authService = new AuthService();
        if ($authService->unlockAccount($email, Session::getUserId())) {
            $this->jsonResponse(true, 'Account unlocked successfully');
        } else {
            $this->jsonResponse(false, 'Account is not locked or does not exist');
        }
    }
    
    private function checkAdmin() {
        if (!Session::isLoggedIn()) {
            header('Location: /login');
            exit;
        }
        
        // Check if user is admin
        $user = $this->userModel->findByEmail(Session::getUserEmail());
        if (!$user || !$user['is_admin']) {
            header('Location: /');
            exit;
        }
    }
    
    private function getDashboardStats() {
        // Implement your stats logic here
        return [
            'total_users' => 0,
            'new_today' => 0,
            'pending_verifications' => 0,
            'login_attempts' => 0
        ];
    }
    
    private function getLockedAccountsData() {
        // Implement locked accounts logic here
        return [];
    }
    
    private function validateCSRF() {
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->security->validateCSRFToken($csrfToken)) {
            $this->jsonResponse(false, 'Invalid CSRF token');
        }
    }
    
    private function render($view, $data = []) {
        extract($data);
        require_once __DIR__ . "/../views/$view.php";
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