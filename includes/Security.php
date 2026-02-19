<?php
/**
 * Security Utilities
 * CSRF protection, rate limiting, logging, sanitization
 */

require_once __DIR__ . '/Database.php';

class Security {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     */
    public function verifyCSRFToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Check login attempt rate limiting
     */
    public function checkLoginAttempts($email, $maxAttempts = 5, $timeWindow = 900) {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $since = date('Y-m-d H:i:s', time() - $timeWindow);
        
        $attempts = $this->db->fetch(
            "SELECT COUNT(*) as count FROM login_attempts 
             WHERE email = ? AND ip_address = ? AND success = 0 AND created_at > ?",
            [$email, $ipAddress, $since]
        );
        
        return ($attempts['count'] ?? 0) < $maxAttempts;
    }
    
    /**
     * Log login attempt
     */
    public function logLoginAttempt($email, $success) {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        $this->db->insert('login_attempts', [
            'email' => $email,
            'ip_address' => $ipAddress,
            'success' => $success ? 1 : 0
        ]);
        
        // Clean old attempts (older than 24 hours)
        $this->db->query("DELETE FROM login_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    }
    
    /**
     * Log admin action
     */
    public function logAdminAction($adminId, $action, $targetType = null, $targetId = null, $description = null, $ipAddress = null) {
        $ipAddress = $ipAddress ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        $this->db->insert('admin_logs', [
            'admin_id' => $adminId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'description' => $description,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent
        ]);
    }
    
    /**
     * Sanitize input
     */
    public function sanitize($input, $type = 'string') {
        if ($input === null) {
            return null;
        }
        
        switch ($type) {
            case 'email':
                return filter_var($input, FILTER_SANITIZE_EMAIL);
            case 'int':
                return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
            case 'float':
                return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            case 'url':
                return filter_var($input, FILTER_SANITIZE_URL);
            case 'html':
                // Allow safe HTML tags (for CMS content)
                return strip_tags($input, '<p><br><strong><em><ul><ol><li><h1><h2><h3><h4><h5><h6><a><img><div><span>');
            default:
                return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
        }
    }
    
    /**
     * Sanitize filename for upload
     */
    public function sanitizeFilename($filename) {
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        $filename = preg_replace('/_+/', '_', $filename);
        $filename = trim($filename, '_');
        
        // Add timestamp to prevent conflicts
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $timestamp = time();
        
        return $name . '_' . $timestamp . '.' . $ext;
    }
    
    /**
     * Validate image file
     */
    public function validateImageFile($file) {
        $allowedTypes = ALLOWED_IMAGE_TYPES;
        $maxSize = MAX_UPLOAD_SIZE;
        
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['valid' => false, 'message' => 'No file uploaded.'];
        }
        
        if ($file['size'] > $maxSize) {
            return ['valid' => false, 'message' => 'File size exceeds maximum limit of ' . ($maxSize / 1024 / 1024) . 'MB.'];
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            return ['valid' => false, 'message' => 'Invalid file type. Allowed types: JPEG, PNG, WebP, GIF.'];
        }
        
        // Additional check: verify it's actually an image
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            return ['valid' => false, 'message' => 'File is not a valid image.'];
        }
        
        return ['valid' => true, 'mime_type' => $mimeType, 'image_info' => $imageInfo];
    }
    
    /**
     * Encrypt sensitive data
     */
    public function encrypt($data) {
        if (empty($data)) {
            return '';
        }
        
        $key = ENCRYPTION_KEY;
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
        return base64_encode($encrypted . '::' . $iv);
    }
    
    /**
     * Decrypt sensitive data
     */
    public function decrypt($data) {
        if (empty($data)) {
            return '';
        }
        
        $key = ENCRYPTION_KEY;
        list($encrypted, $iv) = explode('::', base64_decode($data), 2);
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }
}

