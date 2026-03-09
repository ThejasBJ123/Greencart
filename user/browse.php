<?php
require_once __DIR__ . '/../includes/init.php';

// Require login (any role can browse)
if (!is_logged_in()) {
    header("Location: " . base_url('public/login.php'));
    exit;
}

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

    <div class="product-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px;">
        <?php if ($products): ?>
            <?php foreach ($products as $p): ?>
                <div class="card premium-hover" style="padding:0; overflow:hidden; display:flex; flex-direction:column; border:none; transition: var(--transition);">
                    <div style="position:relative; padding-top: 75%; overflow:hidden; background:#f0f0f0;">
                        <?php 
                        $img = $p['image'] ?: 'placeholder.jpg';
                        $imgSrc = base_url('public/uploads/' . $img);
                        ?>
                        <img src="<?= $imgSrc ?>" 
                             style="position:absolute; top:0; left:0; width:100%; height:100%; object-fit:cover; transition: transform 0.5s ease;" 
                             onmouseover="this.style.transform='scale(1.1)'" 
                             onmouseout="this.style.transform='scale(1)'"
                             onerror="this.src='https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=400&auto=format&fit=crop'">
                        
                        <div style="position:absolute; top:12px; right:12px;">
                            <span class="badge" style="background: rgba(255,255,255,0.9); backdrop-filter: blur(4px); color: var(--primary-dark); font-weight: 700; font-size: 0.75rem; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                <?= htmlspecialchars($p['category_name'] ?: 'Eco') ?>
                            </span>
                        </div>
                    </div>

                    <div style="padding: 20px; flex-grow:1; display:flex; flex-direction:column; gap:12px;">
                        <div style="display:flex; justify-content: space-between; align-items: flex-start;">
                            <div>
                                <a href="product_view.php?id=<?= $p['id'] ?>" style="font-weight: 800; color: var(--text-main); font-size: 1.1rem; text-decoration: none; line-height: 1.3; display:block; margin-bottom:4px;">
                                    <?= htmlspecialchars($p['name']) ?>
                                </a>
                                <div style="font-size: 0.85rem; color: var(--text-muted); font-weight: 500;">
                                    by <span style="color: var(--primary-color);"><?= htmlspecialchars($p['business_name']) ?></span>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex; align-items:center; justify-content: space-between;">
                            <div style="font-weight: 900; color: var(--primary-color); font-size: 1.25rem;">
                                ₹<?= number_format($p['price'], 2) ?>
                            </div>
                            <span style="font-size: 0.75rem; font-weight: 700; color: <?= $p['stock'] > 0 ? '#2e7d32' : 'var(--danger)' ?>; background: <?= $p['stock'] > 0 ? '#e8f5e9' : '#ffebee' ?>; padding: 4px 10px; border-radius: 6px;">
                                <?= $p['stock'] > 0 ? $p['stock'] . ' left' : 'Sold Out' ?>
                            </span>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: auto; padding-top: 10px;">
                            <a href="product_view.php?id=<?= $p['id'] ?>" 
                               class="action-btn-primary" 
                               style="justify-content:center; padding: 12px; border-radius: 10px; font-weight: 700; text-decoration: none; display: flex; align-items: center; gap: 8px; font-size: 0.9rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                Details
                            </a>
                            <a href="<?= base_url('public/cart.php?action=add&id=' . $p['id']) ?>" 
                               class="action-btn-success" 
                               style="justify-content:center; padding: 12px; border-radius: 10px; font-weight: 700; text-decoration: none; display: flex; align-items: center; gap: 8px; font-size: 0.9rem; <?= $p['stock'] <= 0 ? 'opacity: 0.5; pointer-events: none;' : '' ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                                Cart
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 80px 20px; opacity: 0.6;">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 20px; color: var(--text-muted);"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <h3 style="margin:0; font-size: 1.5rem; color: var(--text-main);">No products found</h3>
                <p>Try adjusting your filters or search keywords.</p>
            </div>
        <?php endif; ?>
    </div>

    <div style="margin-top: 30px;">
        <?php include __DIR__ . '/../templates/components/pagination.php'; ?>
    </div>
</div>

<?php end_dashboard(); ?>
