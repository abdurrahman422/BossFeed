<?php
/**
 * Admin Dashboard
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/functions.php';

$auth = new Auth();
$auth->requireAdmin();

$admin = $auth->getAdmin();
$stats = getDashboardStats();
$lowStockProducts = checkLowStock();

// Get recent orders
$db = Database::getInstance();
$recentOrders = $db->fetchAll(
    "SELECT o.*, COUNT(oi.id) as item_count 
     FROM orders o 
     LEFT JOIN order_items oi ON o.id = oi.order_id 
     GROUP BY o.id 
     ORDER BY o.created_at DESC 
     LIMIT 10"
);

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="dashboard-content">
    <div class="dashboard-header">
        <h1>Dashboard</h1>
        <p>Welcome back, <?php echo htmlspecialchars($admin['name']); ?>!</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon revenue">৳</div>
            <div class="stat-info">
                <h3>Total Revenue</h3>
                <p class="stat-value"><?php echo formatCurrency($stats['total_revenue']); ?></p>
                <span class="stat-label">Today: <?php echo formatCurrency($stats['today_revenue']); ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orders">📦</div>
            <div class="stat-info">
                <h3>Total Orders</h3>
                <p class="stat-value"><?php echo number_format($stats['total_orders']); ?></p>
                <span class="stat-label"><?php echo $stats['pending_orders']; ?> pending</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon products">📦</div>
            <div class="stat-info">
                <h3>Products</h3>
                <p class="stat-value"><?php echo number_format($stats['total_products']); ?></p>
                <span class="stat-label <?php echo $stats['low_stock_count'] > 0 ? 'text-warning' : ''; ?>">
                    <?php echo $stats['low_stock_count']; ?> low stock
                </span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon customers">👥</div>
            <div class="stat-info">
                <h3>Customers</h3>
                <p class="stat-value"><?php echo number_format($stats['total_customers']); ?></p>
                <span class="stat-label">Active users</span>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <h2>Quick Actions</h2>
        <div class="actions-grid">
            <a href="products.php?action=add" class="action-card">
                <span class="action-icon">➕</span>
                <span class="action-text">Add Product</span>
            </a>
            <a href="orders.php?status=pending" class="action-card">
                <span class="action-icon">📋</span>
                <span class="action-text">Pending Orders</span>
                <?php if ($stats['pending_orders'] > 0): ?>
                    <span class="action-badge"><?php echo $stats['pending_orders']; ?></span>
                <?php endif; ?>
            </a>
            <a href="products.php?filter=low_stock" class="action-card">
                <span class="action-icon">⚠️</span>
                <span class="action-text">Low Stock</span>
                <?php if ($stats['low_stock_count'] > 0): ?>
                    <span class="action-badge warning"><?php echo $stats['low_stock_count']; ?></span>
                <?php endif; ?>
            </a>
            <a href="payments.php?status=pending" class="action-card">
                <span class="action-icon">💳</span>
                <span class="action-text">Pending Payments</span>
                <?php if ($stats['pending_payments'] > 0): ?>
                    <span class="action-badge"><?php echo $stats['pending_payments']; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <!-- Recent Orders & Low Stock Alerts -->
    <div class="dashboard-grid">
        <div class="dashboard-panel">
            <div class="panel-header">
                <h2>Recent Orders</h2>
                <a href="orders.php" class="view-all">View All</a>
            </div>
            <div class="panel-content">
                <?php if (empty($recentOrders)): ?>
                    <p class="empty-state">No orders yet.</p>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td><?php echo formatCurrency($order['total']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo getOrderStatusColor($order['delivery_status']); ?>">
                                            <?php echo ucfirst($order['delivery_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="orders.php?view=<?php echo $order['id']; ?>" class="btn-sm btn-primary">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-panel">
            <div class="panel-header">
                <h2>Low Stock Alert</h2>
                <a href="products.php?filter=low_stock" class="view-all">View All</a>
            </div>
            <div class="panel-content">
                <?php if (empty($lowStockProducts)): ?>
                    <p class="empty-state">All products are well stocked.</p>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Stock</th>
                                <th>Threshold</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStockProducts as $product): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($product['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                    <td class="text-danger"><strong><?php echo $product['stock']; ?></strong></td>
                                    <td><?php echo $product['low_stock_threshold']; ?></td>
                                    <td>
                                        <a href="products.php?edit=<?php echo $product['id']; ?>" class="btn-sm btn-primary">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

