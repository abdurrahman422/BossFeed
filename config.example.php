<?php
/**
 * BD FEED - CONFIGURATION EXAMPLE
 * Copy this file to config.php and update with your actual credentials
 * NEVER commit config.php to version control!
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'bdfeed_db');
define('DB_USER', 'your_db_username');
define('DB_PASS', 'your_db_password');
define('DB_CHARSET', 'utf8mb4');

// Site Configuration
define('SITE_URL', 'https://yourdomain.com'); // Without trailing slash
define('SITE_NAME', 'BD Feed');
define('SITE_EMAIL', 'info@bdfeed.com');

// Security
define('SECRET_KEY', 'your-secret-key-change-this-in-production'); // Generate a random 32+ character string
define('ENCRYPTION_KEY', 'your-encryption-key-change-this'); // Generate a random 32+ character string
define('ADMIN_SESSION_TIMEOUT', 3600); // 1 hour in seconds

// File Uploads
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_UPLOAD_SIZE', 5242880); // 5MB in bytes
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

// Payment Gateways
// Stripe (Test Mode)
define('STRIPE_TEST_MODE', true);
define('STRIPE_TEST_PUBLISHABLE_KEY', 'pk_test_your_test_publishable_key');
define('STRIPE_TEST_SECRET_KEY', 'sk_test_your_test_secret_key');
define('STRIPE_LIVE_PUBLISHABLE_KEY', 'pk_live_your_live_publishable_key');
define('STRIPE_LIVE_SECRET_KEY', 'sk_live_your_live_secret_key');

// bKash (Sandbox)
define('BKASH_SANDBOX_MODE', true);
define('BKASH_APP_KEY', 'your_bkash_app_key');
define('BKASH_APP_SECRET', 'your_bkash_app_secret');
define('BKASH_USERNAME', 'your_bkash_username');
define('BKASH_PASSWORD', 'your_bkash_password');

// Email Configuration (SMTP)
define('SMTP_ENABLED', false);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls'); // 'tls' or 'ssl'
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_FROM_EMAIL', 'noreply@bdfeed.com');
define('SMTP_FROM_NAME', 'BD Feed');

// Timezone
date_default_timezone_set('Asia/Dhaka');

// Error Reporting (Set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 0 in production
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php-errors.log');

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1); // Enable in production with HTTPS
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

// Create necessary directories if they don't exist
$dirs = [__DIR__ . '/uploads', __DIR__ . '/uploads/products', __DIR__ . '/uploads/categories', __DIR__ . '/logs', __DIR__ . '/backups'];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

