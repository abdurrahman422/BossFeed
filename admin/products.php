<?php
/**
 * Products Management
 * CRUD operations for products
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

$action = $_GET['action'] ?? 'list';
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$security->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? 'list';
        
        if ($action === 'add' || $action === 'edit') {
            $productData = [
                'category_id' => (int)$_POST['category_id'],
                'sku' => $security->sanitize($_POST['sku'] ?? ''),
                'title' => $security->sanitize($_POST['title'] ?? ''),
                'slug' => $security->sanitize(strtolower(str_replace(' ', '-', $_POST['slug'] ?? ''))),
                'description' => $security->sanitize($_POST['description'] ?? '', 'html'),
                'short_description' => $security->sanitize($_POST['short_description'] ?? ''),
                'price' => (float)$_POST['price'],
                'stock' => (int)$_POST['stock'],
                'low_stock_threshold' => (int)($_POST['low_stock_threshold'] ?? 10),
                'status' => $security->sanitize($_POST['status'] ?? 'active'),
                'featured' => isset($_POST['featured']) ? 1 : 0
            ];
            
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $validation = $security->validateImageFile($_FILES['image']);
                if ($validation['valid']) {
                    $filename = $security->sanitizeFilename($_FILES['image']['name']);
                    $uploadPath = UPLOAD_DIR . 'products/' . $filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
                        $productData['image'] = 'products/' . $filename;
                    } else {
                        $error = 'Failed to upload image.';
                    }
                } else {
                    $error = $validation['message'];
                }
            }
            
            if (empty($error)) {
                try {
                    if ($action === 'add') {
                        $productId = $db->insert('products', $productData);
                        $security->logAdminAction($admin['id'], 'product_create', 'product', $productId, "Created product: {$productData['title']}");
                        $message = 'Product created successfully!';
                    } else {
                        $productId = (int)$_POST['product_id'];
                        $db->update('products', $productData, 'id = ?', [$productId]);
                        $security->logAdminAction($admin['id'], 'product_update', 'product', $productId, "Updated product: {$productData['title']}");
                        $message = 'Product updated successfully!';
                    }
                    $action = 'list';
                } catch (Exception $e) {
                    $error = 'Failed to save product: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'delete') {
            $productId = (int)$_POST['product_id'];
            $product = $db->fetch("SELECT title FROM products WHERE id = ?", [$productId]);
            
            if ($product) {
                $db->delete('products', 'id = ?', [$productId]);
                $security->logAdminAction($admin['id'], 'product_delete', 'product', $productId, "Deleted product: {$product['title']}");
                $message = 'Product deleted successfully!';
            }
            $action = 'list';
        }
    }
}

// Get products list
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$filter = $_GET['filter'] ?? 'all';
$search = $security->sanitize($_GET['search'] ?? '');

$where = ["status != 'deleted'"];
$params = [];

if ($filter === 'low_stock') {
    $where[] = "stock <= low_stock_threshold";
}

if (!empty($search)) {
    $where[] = "(title LIKE ? OR sku LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = implode(' AND ', $where);

$totalProducts = (int)$db->fetch(
    "SELECT COUNT(*) as count FROM products WHERE {$whereClause}",
    $params
)['count'];

$pagination = paginate($totalProducts, $perPage, $page, 'products.php?filter=' . $filter);

$products = $db->fetchAll(
    "SELECT p.*, c.title as category_name 
     FROM products p 
     LEFT JOIN categories c ON p.category_id = c.id 
     WHERE {$whereClause}
     ORDER BY p.created_at DESC 
     LIMIT ? OFFSET ?",
    array_merge($params, [$perPage, $pagination['offset']])
);

// Get categories for dropdown
$categories = $db->fetchAll("SELECT id, title FROM categories WHERE status = 'active' ORDER BY title");

// Get product for editing
$editProduct = null;
if (($action === 'edit' || $action === 'add') && isset($_GET['edit'])) {
    $editProduct = $db->fetch(
        "SELECT * FROM products WHERE id = ?",
        [(int)$_GET['edit']]
    );
}

$pageTitle = 'Products';
$csrfToken = $security->generateCSRFToken();

include __DIR__ . '/includes/header.php';
?>

<div class="admin-page-content">
    <div class="page-header-bar">
        <div>
            <h1>Products</h1>
            <p>Manage your product catalog</p>
        </div>
        <a href="?action=add" class="btn btn-primary">
            <span>➕</span> Add New Product
        </a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($action === 'add' || $action === 'edit'): ?>
        <!-- Add/Edit Product Form -->
        <div class="admin-form-card">
            <h2><?php echo $action === 'add' ? 'Add New Product' : 'Edit Product'; ?></h2>
            
            <form method="POST" enctype="multipart/form-data" class="product-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="<?php echo $action; ?>">
                <?php if ($editProduct): ?>
                    <input type="hidden" name="product_id" value="<?php echo $editProduct['id']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="title">Product Title *</label>
                        <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($editProduct['title'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="sku">SKU *</label>
                        <input type="text" id="sku" name="sku" value="<?php echo htmlspecialchars($editProduct['sku'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="slug">Slug</label>
                        <input type="text" id="slug" name="slug" value="<?php echo htmlspecialchars($editProduct['slug'] ?? ''); ?>">
                        <small>Auto-generated from title if empty</small>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Category *</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo ($editProduct['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="price">Price (৳) *</label>
                        <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo $editProduct['price'] ?? '0.00'; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="stock">Stock Quantity *</label>
                        <input type="number" id="stock" name="stock" min="0" value="<?php echo $editProduct['stock'] ?? '0'; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="low_stock_threshold">Low Stock Threshold</label>
                        <input type="number" id="low_stock_threshold" name="low_stock_threshold" min="0" value="<?php echo $editProduct['low_stock_threshold'] ?? '10'; ?>">
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="active" <?php echo ($editProduct['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($editProduct['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="draft" <?php echo ($editProduct['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="short_description">Short Description</label>
                    <textarea id="short_description" name="short_description" rows="2"><?php echo htmlspecialchars($editProduct['short_description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="6"><?php echo htmlspecialchars($editProduct['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image">Product Image</label>
                    <?php if ($editProduct && $editProduct['image']): ?>
                        <div class="current-image">
                            <img src="../uploads/<?php echo htmlspecialchars($editProduct['image']); ?>" alt="Current image" style="max-width: 200px; border-radius: 8px; margin-bottom: 12px;">
                        </div>
                    <?php endif; ?>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                    <small>Max size: 5MB. Allowed: JPEG, PNG, WebP, GIF</small>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="featured" value="1" <?php echo ($editProduct['featured'] ?? 0) ? 'checked' : ''; ?>>
                        <span>Featured Product</span>
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo $action === 'add' ? 'Create Product' : 'Update Product'; ?></button>
                    <a href="products.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- Products List -->
        <div class="admin-filter-bar">
            <div class="filter-group">
                <a href="?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
                <a href="?filter=low_stock" class="filter-btn <?php echo $filter === 'low_stock' ? 'active' : ''; ?>">Low Stock</a>
            </div>
            <form method="GET" class="search-form">
                <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">🔍</button>
            </form>
        </div>

        <div class="data-card">
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <p>No products found.</p>
                    <a href="?action=add" class="btn btn-primary">Add Your First Product</a>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <?php if ($product['image']): ?>
                                        <img src="../uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px;">
                                    <?php else: ?>
                                        <div style="width: 50px; height: 50px; background: var(--bg-panel); border-radius: 6px; display: flex; align-items: center; justify-content: center;">📦</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['title']); ?></strong>
                                    <?php if ($product['featured']): ?>
                                        <span class="badge badge-warning" style="margin-left: 8px;">Featured</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                <td><strong><?php echo formatCurrency($product['price']); ?></strong></td>
                                <td>
                                    <span class="<?php echo $product['stock'] <= $product['low_stock_threshold'] ? 'text-danger' : ''; ?>">
                                        <?php echo $product['stock']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $product['status'] === 'active' ? 'success' : ($product['status'] === 'inactive' ? 'secondary' : 'warning'); ?>">
                                        <?php echo ucfirst($product['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $product['id']; ?>" class="btn-sm btn-primary">Edit</a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" class="btn-sm btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                    <div class="pagination">
                        <?php if ($pagination['current_page'] > 1): ?>
                            <a href="?page=<?php echo $pagination['current_page'] - 1; ?>&filter=<?php echo $filter; ?>&search=<?php echo urlencode($search); ?>" class="page-link">« Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <?php if ($i == 1 || $i == $pagination['total_pages'] || ($i >= $pagination['current_page'] - 2 && $i <= $pagination['current_page'] + 2)): ?>
                                <a href="?page=<?php echo $i; ?>&filter=<?php echo $filter; ?>&search=<?php echo urlencode($search); ?>" 
                                   class="page-link <?php echo $i == $pagination['current_page'] ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php elseif ($i == $pagination['current_page'] - 3 || $i == $pagination['current_page'] + 3): ?>
                                <span class="page-ellipsis">...</span>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                            <a href="?page=<?php echo $pagination['current_page'] + 1; ?>&filter=<?php echo $filter; ?>&search=<?php echo urlencode($search); ?>" class="page-link">Next »</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

