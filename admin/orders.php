<?php
/**
 * Orders Management
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/functions.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance();
$security = new Security();
$admin = $auth->getAdmin();

$message = '';
$error = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!$security->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $orderId = (int)$_POST['order_id'];
        $newStatus = $security->sanitize($_POST['status']);
        $adminNotes = $security->sanitize($_POST['admin_notes'] ?? '');
        
        $order = $db->fetch("SELECT order_number FROM orders WHERE id = ?", [$orderId]);
        
        if ($order) {
            $updateData = ['delivery_status' => $newStatus];
            if (!empty($adminNotes)) {
                $updateData['admin_notes'] = $adminNotes;
            }
            
            $db->update('orders', $updateData, 'id = ?', [$orderId]);
            $security->logAdminAction($admin['id'], 'order_update', 'order', $orderId, "Updated order #{$order['order_number']} to {$newStatus}");
            $message = 'Order status updated successfully!';
        }
    }
}

// Get order details
$viewOrder = null;
if (isset($_GET['view'])) {
    $orderId = (int)$_GET['view'];
    $viewOrder = $db->fetch(
        "SELECT * FROM orders WHERE id = ?",
        [$orderId]
    );
    
    if ($viewOrder) {
        $viewOrder['items'] = $db->fetchAll(
            "SELECT * FROM order_items WHERE order_id = ?",
            [$orderId]
        );
    }
}

// Get orders list
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$status = $_GET['status'] ?? 'all';
$search = $security->sanitize($_GET['search'] ?? '');

$where = ['1=1'];
$params = [];

if ($status !== 'all') {
    $where[] = "delivery_status = ?";
    $params[] = $status;
}

if (!empty($search)) {
    $where[] = "(order_number LIKE ? OR customer_name LIKE ? OR customer_email LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = implode(' AND ', $where);

$totalOrders = (int)$db->fetch(
    "SELECT COUNT(*) as count FROM orders WHERE {$whereClause}",
    $params
)['count'];

$pagination = paginate($totalOrders, $perPage, $page, 'orders.php?status=' . $status);

$orders = $db->fetchAll(
    "SELECT * FROM orders 
     WHERE {$whereClause}
     ORDER BY created_at DESC 
     LIMIT ? OFFSET ?",
    array_merge($params, [$perPage, $pagination['offset']])
);

$pageTitle = 'Orders';
$csrfToken = $security->generateCSRFToken();

include __DIR__ . '/includes/header.php';
?>

<div class="admin-page-content">
    <?php if ($viewOrder): ?>
        <!-- Order Detail View -->
        <div class="page-header-bar">
            <div>
                <a href="orders.php" class="btn btn-secondary">← Back to Orders</a>
            </div>
            <h1>Order #<?php echo htmlspecialchars($viewOrder['order_number']); ?></h1>
        </div>

        <div class="order-detail-grid">
            <div class="order-info-card">
                <h2>Order Information</h2>
                <table class="info-table">
                    <tr>
                        <td><strong>Order Number:</strong></td>
                        <td><?php echo htmlspecialchars($viewOrder['order_number']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Date:</strong></td>
                        <td><?php echo date('F d, Y h:i A', strtotime($viewOrder['created_at'])); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Payment Status:</strong></td>
                        <td>
                            <span class="badge badge-<?php echo getPaymentStatusColor($viewOrder['payment_status']); ?>">
                                <?php echo ucfirst($viewOrder['payment_status']); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Delivery Status:</strong></td>
                        <td>
                            <span class="badge badge-<?php echo getOrderStatusColor($viewOrder['delivery_status']); ?>">
                                <?php echo ucfirst($viewOrder['delivery_status']); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Payment Method:</strong></td>
                        <td><?php echo ucfirst($viewOrder['payment_method'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Subtotal:</strong></td>
                        <td><?php echo formatCurrency($viewOrder['subtotal']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Tax:</strong></td>
                        <td><?php echo formatCurrency($viewOrder['tax']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Shipping:</strong></td>
                        <td><?php echo formatCurrency($viewOrder['shipping']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total:</strong></td>
                        <td><strong><?php echo formatCurrency($viewOrder['total']); ?></strong></td>
                    </tr>
                </table>
            </div>

            <div class="order-info-card">
                <h2>Customer Information</h2>
                <table class="info-table">
                    <tr>
                        <td><strong>Name:</strong></td>
                        <td><?php echo htmlspecialchars($viewOrder['customer_name']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Email:</strong></td>
                        <td><?php echo htmlspecialchars($viewOrder['customer_email']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Phone:</strong></td>
                        <td><?php echo htmlspecialchars($viewOrder['customer_phone'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Address:</strong></td>
                        <td><?php echo nl2br(htmlspecialchars($viewOrder['customer_address'])); ?></td>
                    </tr>
                </table>

                <?php if ($viewOrder['customer_notes']): ?>
                    <h3 style="margin-top: 24px;">Customer Notes</h3>
                    <p><?php echo nl2br(htmlspecialchars($viewOrder['customer_notes'])); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="order-items-card">
            <h2>Order Items</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($viewOrder['items'] as $item): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($item['product_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($item['product_sku']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo formatCurrency($item['price']); ?></td>
                            <td><strong><?php echo formatCurrency($item['subtotal']); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="order-actions-card">
            <h2>Update Status</h2>
            <form method="POST" class="status-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="order_id" value="<?php echo $viewOrder['id']; ?>">
                
                <div class="form-group">
                    <label for="status">Delivery Status</label>
                    <select id="status" name="status" required>
                        <option value="pending" <?php echo $viewOrder['delivery_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="processing" <?php echo $viewOrder['delivery_status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="shipped" <?php echo $viewOrder['delivery_status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                        <option value="delivered" <?php echo $viewOrder['delivery_status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="cancelled" <?php echo $viewOrder['delivery_status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="on-hold" <?php echo $viewOrder['delivery_status'] === 'on-hold' ? 'selected' : ''; ?>>On Hold</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="admin_notes">Admin Notes</label>
                    <textarea id="admin_notes" name="admin_notes" rows="3"><?php echo htmlspecialchars($viewOrder['admin_notes'] ?? ''); ?></textarea>
                </div>

                <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
            </form>
        </div>

    <?php else: ?>
        <!-- Orders List -->
        <div class="page-header-bar">
            <div>
                <h1>Orders</h1>
                <p>Manage customer orders</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="admin-filter-bar">
            <div class="filter-group">
                <a href="?status=all" class="filter-btn <?php echo $status === 'all' ? 'active' : ''; ?>">All</a>
                <a href="?status=pending" class="filter-btn <?php echo $status === 'pending' ? 'active' : ''; ?>">Pending</a>
                <a href="?status=processing" class="filter-btn <?php echo $status === 'processing' ? 'active' : ''; ?>">Processing</a>
                <a href="?status=shipped" class="filter-btn <?php echo $status === 'shipped' ? 'active' : ''; ?>">Shipped</a>
                <a href="?status=delivered" class="filter-btn <?php echo $status === 'delivered' ? 'active' : ''; ?>">Delivered</a>
            </div>
            <form method="GET" class="search-form">
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($status); ?>">
                <input type="text" name="search" placeholder="Search orders..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">🔍</button>
            </form>
        </div>

        <div class="data-card">
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <p>No orders found.</p>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                <td>
                                    <?php echo htmlspecialchars($order['customer_name']); ?><br>
                                    <small style="color: var(--text-muted);"><?php echo htmlspecialchars($order['customer_email']); ?></small>
                                </td>
                                <td><strong><?php echo formatCurrency($order['total']); ?></strong></td>
                                <td>
                                    <span class="badge badge-<?php echo getPaymentStatusColor($order['payment_status']); ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo getOrderStatusColor($order['delivery_status']); ?>">
                                        <?php echo ucfirst($order['delivery_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <a href="?view=<?php echo $order['id']; ?>" class="btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

