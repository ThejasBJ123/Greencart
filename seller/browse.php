<?php
require_once __DIR__ . '/../includes/init.php';
require_seller();

$pageTitle = "Browse Shop - GreenCart";

$keyword = isset($_GET['q']) ? trim($_GET['q']) : "";
$category = isset($_GET['category']) ? intval($_GET['category']) : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'latest';

// Pagination
$limit = 12;
$page  = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$where = "WHERE p.status='active' AND s.status='active'";
$params = [];

if ($keyword !== "") {
    $where .= " AND p.name LIKE ?";
    $params[] = "%$keyword%";
}
if ($category > 0) {
    $where .= " AND p.category_id = ?";
    $params[] = $category;
}

$orderMap = [
    'latest' => 'p.id DESC',
    'oldest' => 'p.id ASC',
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC'
];
$orderBy = $orderMap[$sort] ?? 'p.id DESC';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p JOIN sellers s ON p.seller_id = s.id $where");
$countStmt->execute($params);
$totalProducts = $countStmt->fetchColumn();
$totalPages = ceil($totalProducts / $limit);

$sql = "SELECT p.*, s.business_name, c.name as category_name 
        FROM products p 
        JOIN sellers s ON p.seller_id = s.id 
        LEFT JOIN categories c ON p.category_id = c.id
        $where ORDER BY $orderBy LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();
?>

<div class="container">
    <h2 class="dashboard-header">Browse Marketplace</h2>

    <form class="search-bar-premium" method="GET" id="searchForm" style="margin-bottom: 40px;">
        <div class="search-input-group">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-icon"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input type="text" name="q" placeholder="Search eco products..." value="<?= htmlspecialchars($keyword) ?>">
        </div>

        <div class="search-controls">
            <select name="category" class="search-category" onchange="this.form.submit()">
                <option value="0">All Categories</option>
                <?php
                $cats = $pdo->query("SELECT * FROM categories")->fetchAll();
                foreach ($cats as $c):
                ?>
                    <option value="<?= $c['id'] ?>" <?= $category == $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="sort" class="search-category" onchange="this.form.submit()" style="min-width: 150px;">
                <option value="latest" <?= $sort == 'latest' ? 'selected' : '' ?>>Newest</option>
                <option value="oldest" <?= $sort == 'oldest' ? 'selected' : '' ?>>Oldest</option>
                <option value="price_low" <?= $sort == 'price_low' ? 'selected' : '' ?>>Price: Low</option>
                <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Price: High</option>
            </select>
        </div>
    </form>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <p style="color: var(--text-muted);">
            Showing <?= count($products) ?> of <?= $totalProducts ?> eco choices
        </p>
        <?php if ($keyword || $category > 0 || $sort !== 'latest'): ?>
            <a href="browse.php" style="color: #e53935; font-weight: 600; text-decoration: none; font-size: 0.9rem;">Clear Filters</a>
        <?php endif; ?>
    </div>

    <div class="table-box">
        <table>
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Product Details</th>
                    <th>Category</th>
                    <th>Farmer</th>
                    <th>Stock</th>
                    <th>Price</th>
                    <th style="text-align: center;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($products): ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <?php 
                                $img = $p['image'] ?: 'placeholder.jpg';
                                $imgSrc = base_url('public/uploads/' . $img);
                                ?>
                                <img src="<?= $imgSrc ?>" style="width:60px; height:60px; object-fit:cover; border-radius:12px; border: 1px solid #eee;" onerror="this.src='https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=150&auto=format&fit=crop'">
                            </td>
                            <td>
                                <div style="font-weight: 700; color: var(--text-main); font-size: 1rem;"><?= htmlspecialchars($p['name']) ?></div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($p['quantity'] ?? '') ?></div>
                            </td>
                            <td>
                                <?= htmlspecialchars($p['category_name'] ?: 'General') ?>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <div style="width:24px; height:24px; background: #e8f5e9; color: var(--primary-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 800;">
                                        <?= strtoupper(substr($p['business_name'], 0, 1)) ?>
                                    </div>
                                    <span style="font-size: 0.9rem; font-weight: 500; color: var(--text-main);"><?= htmlspecialchars($p['business_name']) ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="stock-pill <?= $p['stock'] > 0 ? '' : 'out-of-stock' ?>" style="font-size: 0.8rem; padding: 4px 10px;">
                                    <?= $p['stock'] > 0 ? $p['stock'] . ' available' : 'Out of stock' ?>
                                </span>
                            </td>
                            <td>
                                <div style="font-weight: 800; color: var(--primary-color); font-size: 1.1rem;">₹<?= number_format($p['price'], 2) ?></div>
                            </td>
                            <td style="text-align: center;">
                                <a href="<?= base_url('public/cart.php?action=add&id=' . $p['id']) ?>" 
                                   class="action-btn-success" 
                                   style="padding: 10px 20px; border-radius: 10px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                                    Add to Cart
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 50px; opacity: 0.6;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 15px;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <p>No products found matching your search.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 30px;">
        <?php include __DIR__ . '/../templates/components/pagination.php'; ?>
    </div>
</div>

<?php end_dashboard(); ?>
