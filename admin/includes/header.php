<?php
/**
 * Admin Header & Navigation
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Database.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!isset($pageTitle)) {
    $pageTitle = 'Admin Panel';
}

$auth = new Auth();
$admin = $auth->getAdmin();

// Get unread notifications count
$db = Database::getInstance();
$unreadCount = (int)$db->fetch("SELECT COUNT(*) as count FROM notifications WHERE user_id IS NULL AND `read` = 0")['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - BD Feed Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <h2 class="sidebar-logo">
                    BD<span>Feed</span>
                </h2>
                <p class="sidebar-subtitle">Admin Panel</p>
            </div>

            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span>
                    <span class="nav-text">Dashboard</span>
                </a>

                <a href="products.php" class="nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'products.php') !== false ? 'active' : ''; ?>">
                    <span class="nav-icon">📦</span>
                    <span class="nav-text">Products</span>
                </a>

                <a href="categories.php" class="nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'categories.php') !== false ? 'active' : ''; ?>">
                    <span class="nav-icon">🏷️</span>
                    <span class="nav-text">Categories</span>
                </a>

                <a href="orders.php" class="nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'orders.php') !== false ? 'active' : ''; ?>">
                    <span class="nav-icon">🛒</span>
                    <span class="nav-text">Orders</span>
                </a>

                <a href="customers.php" class="nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'customers.php') !== false ? 'active' : ''; ?>">
                    <span class="nav-icon">👥</span>
                    <span class="nav-text">Customers</span>
                </a>

                <a href="payments.php" class="nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'payments.php') !== false ? 'active' : ''; ?>">
                    <span class="nav-icon">💳</span>
                    <span class="nav-text">Payments</span>
                </a>

                <a href="cms.php" class="nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'cms.php') !== false ? 'active' : ''; ?>">
                    <span class="nav-icon">✏️</span>
                    <span class="nav-text">CMS</span>
                </a>

                <a href="settings.php" class="nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'settings.php') !== false ? 'active' : ''; ?>">
                    <span class="nav-icon">⚙️</span>
                    <span class="nav-text">Settings</span>
                </a>

                <a href="backups.php" class="nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'backups.php') !== false ? 'active' : ''; ?>">
                    <span class="nav-icon">💾</span>
                    <span class="nav-text">Backups</span>
                </a>

                <a href="logs.php" class="nav-item <?php echo strpos($_SERVER['PHP_SELF'], 'logs.php') !== false ? 'active' : ''; ?>">
                    <span class="nav-icon">📋</span>
                    <span class="nav-text">Activity Logs</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="../index.html" class="nav-item" target="_blank">
                    <span class="nav-icon">🌐</span>
                    <span class="nav-text">View Website</span>
                </a>
                <a href="logout.php" class="nav-item">
                    <span class="nav-icon">🚪</span>
                    <span class="nav-text">Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Top Bar -->
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button class="mobile-menu-toggle" id="sidebarToggle">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                    <h1 class="page-title"><?php echo htmlspecialchars($pageTitle); ?></h1>
                </div>

                <div class="topbar-right">
                    <a href="notifications.php" class="topbar-icon" title="Notifications">
                        🔔
                        <?php if ($unreadCount > 0): ?>
                            <span class="notification-badge"><?php echo $unreadCount; ?></span>
                        <?php endif; ?>
                    </a>

                    <div class="admin-profile">
                        <span class="admin-name"><?php echo htmlspecialchars($admin['name']); ?></span>
                        <div class="profile-dropdown">
                            <a href="profile.php">Profile</a>
                            <a href="change-password.php">Change Password</a>
                            <a href="logout.php">Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Content Area -->
            <div class="admin-content">

