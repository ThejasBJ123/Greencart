
<?php
require_once __DIR__ . '/../includes/init.php';

$pageTitle = "Search Products - GreenCart";
include __DIR__ . '/../includes/header.php';

$keyword = isset($_GET['q']) ? trim($_GET['q']) : "";
$category = isset($_GET['category']) ? intval($_GET['category']) : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'latest';
$minPrice = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$maxPrice = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 0;

// Pagination setup
$limit = 12;
$page  = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Build dynamic WHERE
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

if ($minPrice > 0) {
    $where .= " AND p.price >= ?";
    $params[] = $minPrice;
}

if ($maxPrice > 0) {
    $where .= " AND p.price <= ?";
    $params[] = $maxPrice;
}

// Sorting logic
$orderMap = [
    'latest' => 'p.id DESC',
    'oldest' => 'p.id ASC',
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC'
];
$orderBy = $orderMap[$sort] ?? 'p.id DESC';

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p JOIN sellers s ON p.seller_id = s.id $where");
$countStmt->execute($params);
$totalProducts = $countStmt->fetchColumn();

$totalPages = ceil($totalProducts / $limit);

// Fetch results
$sql = "SELECT p.* FROM products p JOIN sellers s ON p.seller_id = s.id $where ORDER BY $orderBy LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="container">

    <h2 class="section-title">Search Products</h2>

    <!-- Search Form -->
    <form class="search-bar-premium" method="GET" id="searchForm">
        <div class="search-input-group">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-icon"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input type="text" name="q" placeholder="Search products..." value="<?= htmlspecialchars($keyword) ?>">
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
                <option value="latest" <?= $sort == 'latest' ? 'selected' : '' ?>>Newest First</option>
                <option value="oldest" <?= $sort == 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                <option value="price_low" <?= $sort == 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
            </select>

            <button type="submit" class="btn-search">
                <span>Search</span>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </button>
        </div>
    </form>

    <div style="display: flex; justify-content: space-between; align-items: center; margin: -20px auto 30px auto; max-width: 900px;">
        <p style="color: var(--text-muted); font-size: 0.95rem;">
            Showing <strong style="color: var(--text-main);"><?= count($products) ?></strong> of <strong style="color: var(--text-main);"><?= $totalProducts ?></strong> items
        </p>
        <?php if ($keyword || $category > 0 || $sort !== 'latest'): ?>
            <a href="search.php" style="color: #e53935; font-weight: 600; text-decoration: none; font-size: 0.9rem; display: flex; align-items: center; gap: 4px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                Clear all filters
            </a>
        <?php endif; ?>
    </div>


    <!-- Results -->
    <div class="product-grid">
        <?php
        if ($products) {
            foreach ($products as $p) {
                include __DIR__ . '/../templates/components/product-card.php';
            }
        } else {
            echo "<div style='text-align:center; grid-column: 1/-1; padding: 5rem 0; opacity: 0.5;'>
                    <svg xmlns='http://www.w3.org/2000/svg' width='64' height='64' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='1' stroke-linecap='round' stroke-linejoin='round' style='margin-bottom:1.5rem;'><circle cx='11' cy='11' r='8'></circle><line x1='21' y1='21' x2='16.65' y2='16.65'></line></svg>
                    <h3 style='font-size: 1.5rem; margin-bottom: 0.5rem;'>No results found</h3>
                    <p>Try matching your search with different keywords or categories.</p>
                  </div>";
        }
        ?>
    </div>

    <!-- Pagination -->
    <?php include __DIR__ . '/../templates/components/pagination.php'; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
