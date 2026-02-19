<?php
/**
 * Get Products API
 * Returns product list for frontend
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance();

$category = $_GET['category'] ?? null;
$limit = min(100, max(1, (int)($_GET['limit'] ?? 50)));
$offset = max(0, (int)($_GET['offset'] ?? 0));

$where = ["status = 'active'"];
$params = [];

if ($category) {
    $where[] = "category_id = ?";
    $params[] = (int)$category;
}

$whereClause = implode(' AND ', $where);

$products = $db->fetchAll(
    "SELECT p.id, p.sku, p.title, p.slug, p.short_description, p.price, p.stock, p.image, 
            c.title as category_name, c.slug as category_slug
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE {$whereClause}
     ORDER BY p.featured DESC, p.created_at DESC
     LIMIT ? OFFSET ?",
    array_merge($params, [$limit, $offset])
);

// Format image URLs
foreach ($products as &$product) {
    if ($product['image']) {
        $product['image_url'] = '/uploads/' . $product['image'];
    } else {
        $product['image_url'] = null;
    }
    unset($product['image']);
}

echo json_encode([
    'success' => true,
    'products' => $products,
    'count' => count($products)
]);

