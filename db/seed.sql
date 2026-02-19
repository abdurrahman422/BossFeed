-- ========================================
-- BD FEED DATABASE SEED DATA
-- Default admin account and initial categories
-- ========================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+06:00";

-- ========================================
-- DEFAULT ADMIN ACCOUNT
-- Email: admin@bdfeed.com
-- Password: Admin@123
-- IMPORTANT: Change this password immediately after first login!
-- ========================================
INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`, `email_verified`) VALUES
('Administrator', 'admin@bdfeed.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', 1)
ON DUPLICATE KEY UPDATE `email`=`email`;

-- Note: The password hash above is for 'Admin@123'
-- To generate a new hash, use PHP: password_hash('YourPassword', PASSWORD_BCRYPT)

-- ========================================
-- DEFAULT CATEGORIES
-- ========================================
INSERT INTO `categories` (`title`, `slug`, `description`, `sort_order`, `status`) VALUES
('Poultry Feed', 'poultry-feed', 'Premium poultry feed products for optimal growth and health', 1, 'active'),
('Cattle Feed', 'cattle-feed', 'Nutritious cattle feed for dairy and beef production', 2, 'active'),
('Fish Feed', 'fish-feed', 'Specialized feed for aquaculture and fish farming', 3, 'active'),
('Pet Feed', 'pet-feed', 'Complete nutrition for pets and companion animals', 4, 'active')
ON DUPLICATE KEY UPDATE `title`=`title`;

-- ========================================
-- DEFAULT SITE SETTINGS
-- ========================================
INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('site_title', 'BD Feed | Premium Animal Nutrition', 'text', 'Website title'),
('site_description', 'Premium animal feed products for poultry, cattle, and fish with industry-leading quality and R&D.', 'text', 'Website description'),
('currency_symbol', '৳', 'text', 'Currency symbol'),
('currency_code', 'BDT', 'text', 'Currency code'),
('tax_rate', '7.00', 'number', 'Default tax rate percentage'),
('shipping_cost', '50.00', 'number', 'Default shipping cost'),
('free_shipping_threshold', '2000.00', 'number', 'Order amount for free shipping'),
('low_stock_threshold', '10', 'number', 'Low stock alert threshold'),
('order_prefix', 'BD', 'text', 'Order number prefix'),
('payment_bkash_sandbox', '1', 'boolean', 'bKash sandbox mode'),
('payment_stripe_test_mode', '1', 'boolean', 'Stripe test mode'),
('stripe_publishable_key', '', 'encrypted', 'Stripe publishable key'),
('stripe_secret_key', '', 'encrypted', 'Stripe secret key'),
('bkash_app_key', '', 'encrypted', 'bKash app key'),
('bkash_app_secret', '', 'encrypted', 'bKash app secret'),
('smtp_enabled', '0', 'boolean', 'Enable SMTP email'),
('smtp_host', '', 'text', 'SMTP host'),
('smtp_port', '587', 'number', 'SMTP port'),
('smtp_username', '', 'encrypted', 'SMTP username'),
('smtp_password', '', 'encrypted', 'SMTP password'),
('smtp_from_email', 'noreply@bdfeed.com', 'text', 'From email address'),
('smtp_from_name', 'BD Feed', 'text', 'From name')
ON DUPLICATE KEY UPDATE `setting_key`=`setting_key`;

-- ========================================
-- DEFAULT CMS CONTENT (Optional)
-- ========================================
INSERT INTO `site_content` (`page`, `section`, `content`, `meta_title`, `meta_description`) VALUES
('home', 'hero_title', 'Premium Animal Nutrition', 'Homepage Hero Title', NULL),
('home', 'hero_subtitle', 'BD Feed — Premium animal nutrition backed by research and technology.', 'Homepage Hero Subtitle', NULL),
('about', 'heading', 'About BD Feed', 'About Us', NULL),
('about', 'content', 'To contribute to the emergence of sustainable feed systems by developing a pioneering and innovative industry. We are proud of our role in animal nutrition, and we work every day to enrich the lives of those who raise and care for animals.', 'About Content', NULL)
ON DUPLICATE KEY UPDATE `page`=`page`;

COMMIT;

