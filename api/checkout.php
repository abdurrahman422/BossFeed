<?php
/**
 * Checkout API Endpoint
 * Handles order creation and payment processing
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Security.php';

$db = Database::getInstance();
$security = new Security();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    $input = $_POST;
}

try {
    // Validate required fields
    $required = ['customer_name', 'customer_email', 'customer_phone', 'customer_address', 'items'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            throw new Exception("Missing required field: {$field}");
        }
    }

    // Validate items
    if (!is_array($input['items']) || empty($input['items'])) {
        throw new Exception('Order must contain at least one item');
    }

    $db->beginTransaction();

    // Calculate totals
    $subtotal = 0;
    $orderItems = [];

    foreach ($input['items'] as $item) {
        $productId = (int)$item['product_id'];
        $quantity = (int)$item['quantity'];
        
        if ($quantity <= 0) {
            throw new Exception('Invalid quantity');
        }

        // Get product with current stock
        $product = $db->fetch(
            "SELECT id, title, sku, price, stock FROM products WHERE id = ? AND status = 'active'",
            [$productId]
        );

        if (!$product) {
            throw new Exception("Product not found: {$productId}");
        }

        // Check stock availability
        if ($product['stock'] < $quantity) {
            $db->rollback();
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => "Insufficient stock for {$product['title']}. Available: {$product['stock']}"
            ]);
            exit;
        }

        $itemTotal = $product['price'] * $quantity;
        $subtotal += $itemTotal;

        $orderItems[] = [
            'product_id' => $product['id'],
            'product_name' => $product['title'],
            'product_sku' => $product['sku'],
            'quantity' => $quantity,
            'price' => $product['price'],
            'subtotal' => $itemTotal
        ];
    }

    // Get settings
    $taxRate = (float)getSetting('tax_rate', 7.0) / 100;
    $shippingCost = (float)getSetting('shipping_cost', 50.0);
    $freeShippingThreshold = (float)getSetting('free_shipping_threshold', 2000.0);

    $tax = $subtotal * $taxRate;
    $shipping = $subtotal >= $freeShippingThreshold ? 0 : $shippingCost;
    $total = $subtotal + $tax + $shipping;

    // Get or create user
    $userId = null;
    $email = $security->sanitize($input['customer_email'], 'email');
    $user = $db->fetch("SELECT id FROM users WHERE email = ?", [$email]);
    
    if ($user) {
        $userId = $user['id'];
    } else {
        // Create guest user account
        $userId = $db->insert('users', [
            'name' => $security->sanitize($input['customer_name']),
            'email' => $email,
            'phone' => $security->sanitize($input['customer_phone'] ?? ''),
            'address' => $security->sanitize($input['customer_address']),
            'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT), // Random password
            'role' => 'customer'
        ]);
    }

    // Create order
    $orderNumber = generateOrderNumber();
    $orderId = $db->insert('orders', [
        'order_number' => $orderNumber,
        'user_id' => $userId,
        'customer_name' => $security->sanitize($input['customer_name']),
        'customer_email' => $email,
        'customer_phone' => $security->sanitize($input['customer_phone'] ?? ''),
        'customer_address' => $security->sanitize($input['customer_address']),
        'subtotal' => $subtotal,
        'tax' => $tax,
        'shipping' => $shipping,
        'total' => $total,
        'currency' => 'BDT',
        'payment_status' => 'pending',
        'delivery_status' => 'pending',
        'payment_method' => $security->sanitize($input['payment_method'] ?? 'cod'),
        'customer_notes' => $security->sanitize($input['notes'] ?? '')
    ]);

    // Create order items and update stock
    foreach ($orderItems as $item) {
        $db->insert('order_items', [
            'order_id' => $orderId,
            'product_id' => $item['product_id'],
            'product_name' => $item['product_name'],
            'product_sku' => $item['product_sku'],
            'quantity' => $item['quantity'],
            'price' => $item['price'],
            'subtotal' => $item['subtotal']
        ]);

        // Decrement stock (with safety check)
        $db->query(
            "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?",
            [$item['quantity'], $item['product_id'], $item['quantity']]
        );
    }

    // Create payment record
    $paymentId = $db->insert('payments', [
        'order_id' => $orderId,
        'user_id' => $userId,
        'amount' => $total,
        'currency' => 'BDT',
        'method' => $security->sanitize($input['payment_method'] ?? 'cod'),
        'status' => 'pending'
    ]);

    // Create notification for admin
    createAdminNotification('order', 'New Order', "New order #{$orderNumber} placed by {$input['customer_name']}", "orders.php?view={$orderId}");

    $db->commit();

    // Return order details
    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'order_number' => $orderNumber,
        'payment_id' => $paymentId,
        'total' => $total,
        'message' => 'Order created successfully'
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollback();
    }
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

