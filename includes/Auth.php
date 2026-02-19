<?php
/**
 * Authentication & Authorization Class
 * Handles admin login, sessions, and access control
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Security.php';

class Auth {
    private $db;
    private $security;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->security = new Security();
        $this->startSession();
    }
    
    private function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Check if user is logged in as admin
     */
    public function isAdmin() {
        return isset($_SESSION['admin_id']) && 
               isset($_SESSION['admin_logged_in']) && 
               $_SESSION['admin_logged_in'] === true;
    }
    
    /**
     * Get current admin ID
     */
    public function getAdminId() {
        return $_SESSION['admin_id'] ?? null;
    }
    
    /**
     * Get current admin user data
     */
    public function getAdmin() {
        if (!$this->isAdmin()) {
            return null;
        }
        
        $adminId = $this->getAdminId();
        return $this->db->fetch(
            "SELECT id, name, email, role FROM users WHERE id = ? AND role = 'admin' AND status = 'active'",
            [$adminId]
        );
    }
    
    /**
     * Admin login
     */
    public function login($email, $password) {
        // Rate limiting check
        if (!$this->security->checkLoginAttempts($email)) {
            return ['success' => false, 'message' => 'Too many login attempts. Please try again later.'];
        }
        
        // Find admin user
        $user = $this->db->fetch(
            "SELECT id, name, email, password, role, status FROM users WHERE email = ? AND role = 'admin'",
            [$email]
        );
        
        if (!$user) {
            $this->security->logLoginAttempt($email, false);
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }
        
        // Check if account is active
        if ($user['status'] !== 'active') {
            $this->security->logLoginAttempt($email, false);
            return ['success' => false, 'message' => 'Your account has been blocked. Please contact administrator.'];
        }
        
        // Verify password
        if (!password_verify($password, $user['password'])) {
            $this->security->logLoginAttempt($email, false);
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }
        
        // Login successful
        $this->security->logLoginAttempt($email, true);
        
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        
        // Set session variables
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_name'] = $user['name'];
        $_SESSION['admin_email'] = $user['email'];
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_login_time'] = time();
        $_SESSION['admin_last_activity'] = time();
        
        // Log admin action
        $this->security->logAdminAction($user['id'], 'login', 'system', null, 'Admin logged in', $_SERVER['REMOTE_ADDR'] ?? null);
        
        return ['success' => true, 'message' => 'Login successful.', 'user' => $user];
    }
    
    /**
     * Admin logout
     */
    public function logout() {
        $adminId = $this->getAdminId();
        
        if ($adminId) {
            $this->security->logAdminAction($adminId, 'logout', 'system', null, 'Admin logged out', $_SERVER['REMOTE_ADDR'] ?? null);
        }
        
        // Destroy session
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
        
        return ['success' => true, 'message' => 'Logged out successfully.'];
    }
    
    /**
     * Check session timeout
     */
    public function checkSessionTimeout() {
        if (!$this->isAdmin()) {
            return false;
        }
        
        $timeout = ADMIN_SESSION_TIMEOUT;
        $lastActivity = $_SESSION['admin_last_activity'] ?? 0;
        
        if ((time() - $lastActivity) > $timeout) {
            $this->logout();
            return false;
        }
        
        // Update last activity
        $_SESSION['admin_last_activity'] = time();
        return true;
    }
    
    /**
     * Require admin authentication (redirect if not logged in)
     */
    public function requireAdmin() {
        if (!$this->checkSessionTimeout() || !$this->isAdmin()) {
            header('Location: /admin/login.php');
            exit;
        }
    }
    
    /**
     * Change password
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        $user = $this->db->fetch("SELECT password FROM users WHERE id = ?", [$userId]);
        
        if (!$user || !password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->db->update('users', ['password' => $hashedPassword], 'id = ?', [$userId]);
        
        $this->security->logAdminAction($userId, 'password_change', 'user', $userId, 'Password changed', $_SERVER['REMOTE_ADDR'] ?? null);
        
        return ['success' => true, 'message' => 'Password changed successfully.'];
    }
    
    /**
     * Generate password reset token
     */
    public function generateResetToken($email) {
        $user = $this->db->fetch("SELECT id FROM users WHERE email = ? AND role = 'admin'", [$email]);
        
        if (!$user) {
            // Don't reveal if email exists
            return ['success' => true, 'message' => 'If the email exists, a reset link has been sent.'];
        }
        
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Delete old tokens
        $this->db->query("DELETE FROM password_resets WHERE user_id = ? AND used = 0", [$user['id']]);
        
        // Insert new token
        $this->db->insert('password_resets', [
            'user_id' => $user['id'],
            'token' => $token,
            'expires_at' => $expiresAt
        ]);
        
        // TODO: Send email with reset link (requires SMTP configuration)
        // $resetLink = SITE_URL . '/admin/reset-password.php?token=' . $token;
        
        return ['success' => true, 'message' => 'If the email exists, a reset link has been sent.', 'token' => $token];
    }
    
    /**
     * Reset password with token
     */
    public function resetPassword($token, $newPassword) {
        $reset = $this->db->fetch(
            "SELECT pr.*, u.id as user_id FROM password_resets pr 
             JOIN users u ON pr.user_id = u.id 
             WHERE pr.token = ? AND pr.used = 0 AND pr.expires_at > NOW()",
            [$token]
        );
        
        if (!$reset) {
            return ['success' => false, 'message' => 'Invalid or expired reset token.'];
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->db->beginTransaction();
        
        try {
            $this->db->update('users', ['password' => $hashedPassword], 'id = ?', [$reset['user_id']]);
            $this->db->update('password_resets', ['used' => 1], 'id = ?', [$reset['id']]);
            $this->db->commit();
            
            return ['success' => true, 'message' => 'Password reset successfully.'];
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Failed to reset password. Please try again.'];
        }
    }
}

