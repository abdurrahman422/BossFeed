<?php
/**
 * Utility Functions
 * Helper functions used throughout the application
 */

require_once __DIR__ . '/Database.php';

/**
 * Get site setting
 */
function getSetting($key, $default = null) {
    static $settings = [];
    
    if (empty($settings)) {
        $db = Database::getInstance();
        $allSettings = $db->fetchAll("SELECT setting_key, setting_value, setting_type FROM site_settings");
        foreach ($allSettings as $setting) {
            $value = $setting['setting_value'];
            
            // Decrypt if needed
            if ($setting['setting_type'] === 'encrypted' && !empty($value)) {
                require_once __DIR__ . '/Security.php';
                $security = new Security();
                $value = $security->decrypt($value);
            }
            
            $settings[$setting['setting_key']] = $value;
        }
    }
    
    return $settings[$key] ?? $default;
}

/**
 * Format currency
 */
function formatCurrency($amount, $symbol = null) {
    $symbol = $symbol ?? getSetting('currency_symbol', '৳');
    return $symbol . number_format($amount, 2);
}

/**
 * Generate order number
 */
function generateOrderNumber() {
    $prefix = getSetting('order_prefix', 'BD');
    $timestamp = date('Ymd');
    $random = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
    return $prefix . $timestamp . $random;
}

/**
 * Get order status badge color
 */
function getOrderStatusColor($status) {
    $colors = [
        'pending' => 'warning',
        'processing' => 'info',
        'shipped' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger',
        'on-hold' => 'secondary'
    ];
    return $colors[$status] ?? 'secondary';
}

/**
 * Get payment status badge color
 */
function getPaymentStatusColor($status) {
    $colors = [
        'pending' => 'warning',
        'processing' => 'info',
        'completed' => 'success',
        'failed' => 'danger',
        'refunded' => 'secondary',
        'cancelled' => 'dark'
    ];
    return $colors[$status] ?? 'secondary';
}

/**
 * Pagination helper
 */
function paginate($totalItems, $itemsPerPage, $currentPage, $baseUrl) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $itemsPerPage;
    
    return [
        'total_items' => $totalItems,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'items_per_page' => $itemsPerPage,
        'offset' => $offset,
        'base_url' => $baseUrl
    ];
}

/**
 * Send email notification (if SMTP configured)
 */
function sendEmail($to, $subject, $message, $html = true) {
    if (!getSetting('smtp_enabled', '0')) {
        error_log("Email sending disabled. To: $to, Subject: $subject");
        return false;
    }
    
    // TODO: Implement PHPMailer or similar email library
    // For now, just log
    error_log("Email would be sent to: $to, Subject: $subject");
    return true;
}

/**
 * Create notification
 */
function createNotification($userId, $type, $title, $message, $link = null) {
    $db = Database::getInstance();
    return $db->insert('notifications', [
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'link' => $link
    ]);
}

/**
 * Create admin notification
 */
function createAdminNotification($type, $title, $message, $link = null) {
    return createNotification(null, $type, $title, $message, $link);
}

/**
 * Check for low stock products
 */
function checkLowStock() {
    $db = Database::getInstance();
    $threshold = (int)getSetting('low_stock_threshold', 10);
    
    return $db->fetchAll(
        "SELECT id, sku, title, stock, low_stock_threshold 
         FROM products 
         WHERE stock <= low_stock_threshold AND status = 'active'
         ORDER BY stock ASC"
    );
}

/**
 * Get dashboard statistics
 */
function getDashboardStats() {
    $db = Database::getInstance();
    
    return [
        'total_orders' => (int)$db->fetch("SELECT COUNT(*) as count FROM orders")['count'],
        'pending_orders' => (int)$db->fetch("SELECT COUNT(*) as count FROM orders WHERE delivery_status = 'pending'")['count'],
        'processing_orders' => (int)$db->fetch("SELECT COUNT(*) as count FROM orders WHERE delivery_status = 'processing'")['count'],
        'total_revenue' => (float)$db->fetch("SELECT COALESCE(SUM(total), 0) as total FROM orders WHERE payment_status = 'paid'")['total'],
        'today_revenue' => (float)$db->fetch("SELECT COALESCE(SUM(total), 0) as total FROM orders WHERE payment_status = 'paid' AND DATE(created_at) = CURDATE()")['total'],
        'total_products' => (int)$db->fetch("SELECT COUNT(*) as count FROM products WHERE status = 'active'")['count'],
        'low_stock_count' => (int)$db->fetch("SELECT COUNT(*) as count FROM products WHERE stock <= low_stock_threshold AND status = 'active'")['count'],
        'total_customers' => (int)$db->fetch("SELECT COUNT(*) as count FROM users WHERE role = 'customer'")['count'],
        'pending_payments' => (int)$db->fetch("SELECT COUNT(*) as count FROM payments WHERE status = 'pending'")['count']
    ];
}

