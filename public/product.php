
<?php
require_once __DIR__ . '/../includes/init.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = intval($_GET['id']);
$userId = $_SESSION['user']['id'] ?? 0;

// Query to get product. Allow viewing if active OR if the logged-in user is the seller of this product
$stmt = $pdo->prepare("SELECT p.*, s.business_name, u.name AS seller_name, s.user_id as seller_user_id
                       FROM products p
                       LEFT JOIN sellers s ON p.seller_id = s.id
                       LEFT JOIN users u ON s.user_id = u.id
                       WHERE p.id = ? AND (p.status='active' OR s.user_id = ?)");
$stmt->execute([$id, $userId]);
$product = $stmt->fetch();

if (!$product) {
    $pageTitle = "Product Not Found";
    include __DIR__ . '/../includes/header.php';
    echo "<div class='container mt-40'><h2>Product Not Found</h2><p>The product you are looking for does not exist or has been removed.</p></div>";
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = $product['name'] . " - GreenCart";
include __DIR__ . '/../includes/header.php';
?>

<div class="container product-page">
    <?php if ($product['status'] !== 'active'): ?>
        <div style="grid-column: 1/-1; background: #fff8e1; border: 1px solid #ffecb3; color: #ff8f00; padding: 15px; border-radius: 12px; margin-bottom: 30px; display: flex; align-items: center; gap: 10px; font-weight: 600;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            Preview Mode: This product is currently <?= strtoupper($product['status']) ?> and hidden from the public.
        </div>
    <?php endif; ?>

    <div class="product-left">
        <?php 
        $imgSrc = !empty($product['image']) ? base_url('uploads/' . $product['image']) : 'https://placehold.co/600x600?text=No+Image';
        ?>
        <img src="<?= $imgSrc ?>" class="product-image" alt="<?= htmlspecialchars($product['name']) ?>">
    </div>

    <div class="product-right">
        <h2><?= htmlspecialchars($product['name']) ?></h2>

        <span class="product-price">
            ₹<?= number_format($product['price'], 2) ?>
        </span>

        <span class="stock-pill">
            <?= $product['stock'] > 0 ? "In stock ({$product['stock']})" : "Out of stock" ?>
        </span>

        <div class="product-desc">
            <?= nl2br(htmlspecialchars($product['description'])) ?>
        </div>

        <div class="product-actions">
            <?php if ($product['stock'] > 0): ?>
                <form action="cart.php" method="POST">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    
                    <label>Qty:</label>
                    <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>">
                    
                    <button type="submit" class="btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                        Add to Cart
                    </button>
                </form>
            <?php else: ?>
                <div class="out-of-stock">
                    Currently Unavailable
                </div>
            <?php endif; ?>
        </div>

        <div class="seller-info">
            <p><strong>Seller:</strong> <?= htmlspecialchars($product['business_name'] ?? 'GreenCart Seller') ?></p>
            <p><small>100% Eco-Friendly Verified Product</small></p>
        </div>
    </div>

</div>

<!-- Related Products -->
<div class="container mt-40">
    <h3 class="section-title">Related Products</h3>
    <div class="product-grid">
        <?php
        $rel = $pdo->prepare("SELECT * FROM products 
                              WHERE category_id = ? AND id != ? AND status='active'
                              LIMIT 4");
        $rel->execute([$product['category_id'], $product['id']]);
        $relatedProducts = $rel->fetchAll();

        if ($relatedProducts) {
            foreach ($relatedProducts as $p) {
                include __DIR__ . '/../templates/components/product-card.php';
            }
        } else {
            echo "<p style='color:var(--text-muted);'>No similar products found at the moment.</p>";
        }
        ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
