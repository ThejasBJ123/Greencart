<?php
require_once __DIR__ . '/../includes/init.php';

// Require any logged-in user
if (!is_logged_in()) {
    header("Location: " . base_url('public/login.php'));
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: browse.php");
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
    echo "Product not found.";
    exit;
}

$pageTitle = $product['name'] . " - GreenCart Portal";

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();
?>

<div class="container" style="padding: 20px; max-width: 1000px; margin: 0 auto;">
    
    <div style="margin-bottom: 25px;">
        <a href="browse.php" style="display: inline-flex; align-items: center; gap: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600; font-size: 0.9rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Back to Marketplace
        </a>
    </div>

    <?php if ($product['status'] !== 'active'): ?>
        <div style="background: #fff8e1; border: 1px solid #ffecb3; color: #ff8f00; padding: 15px; border-radius: 12px; margin-bottom: 30px; display: flex; align-items: center; gap: 10px; font-weight: 600;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            Portal Preview: This product is currently <?= strtoupper($product['status']) ?>.
        </div>
    <?php endif; ?>

    <div class="product-page-layout card" style="display: grid; grid-template-columns: minmax(300px, 1fr) 1.5fr; gap: 40px; padding: 40px; border-radius: 24px; box-shadow: var(--shadow-md); border: none;">
        
        <div class="product-left">
            <?php 
    $img = $product['image'] ?: 'placeholder.jpg';
    $imgSrc = base_url('public/uploads/' . $img);
            ?>
            <img src="<?= $imgSrc ?>" style="width: 100%; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.08);" alt="<?= htmlspecialchars($product['name']) ?>" onerror="this.src='https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=600&auto=format&fit=crop'">
        </div>

        <div class="product-right">
            <h1 style="font-size: 2.2rem; color: var(--primary-dark); margin-bottom: 10px;"><?= htmlspecialchars($product['name']) ?></h1>
            
            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px;">
                <span style="font-size: 1.8rem; font-weight: 800; color: var(--primary-color);">₹<?= number_format($product['price'], 2) ?></span>
                <?php if (!empty($product['quantity'])): ?>
                    <span style="font-size: 1.1rem; color: var(--text-muted); font-weight: 500; background: #f0f0f0; padding: 4px 12px; border-radius: 8px;">
                        <?= htmlspecialchars($product['quantity']) ?>
                    </span>
                <?php endif; ?>
                <span class="badge <?= $product['stock'] > 0 ? 'success' : 'out-of-stock' ?>" style="padding: 6px 15px; border-radius: 100px;">
                    <?= $product['stock'] > 0 ? "In Stock ({$product['stock']})" : "Out of Stock" ?>
                </span>
            </div>

            <div style="background: #f8faf9; padding: 25px; border-radius: 15px; margin-bottom: 30px;">
                <h3 style="font-size: 1rem; margin-bottom: 10px; color: var(--text-main);">Description</h3>
                <p style="color: var(--text-muted); line-height: 1.6; font-size: 0.95rem;">
                    <?= nl2br(htmlspecialchars($product['description'])) ?>
                </p>
            </div>

            <div style="border-top: 1px solid #f0f0f0; padding-top: 25px; display: flex; justify-content: space-between; align-items: center;">
                <div class="seller-info">
                    <p style="margin: 0; font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; font-weight: 700;">Seller Profile</p>
                    <p style="margin: 3px 0 0; font-weight: 800; color: var(--primary-dark); font-size: 1.1rem;"><?= htmlspecialchars($product['business_name'] ?? 'GreenCart Official') ?></p>
                </div>
                
                <?php if ($product['seller_user_id'] == $userId): ?>
                    <a href="<?= base_url('seller/add_product.php?edit=' . $product['id']) ?>" class="action-btn-primary" style="padding: 12px 30px; font-weight: 700; border-radius: 12px; text-decoration: none;">
                        Edit My Product
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('public/cart.php?action=add&id=' . $product['id']) ?>" class="btn-success" style="padding: 15px 35px; font-weight: 700; border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 10px; box-shadow: 0 4px 12px rgba(46, 125, 50, 0.2);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                        Add to Cart
                    </a>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<?php
end_dashboard();
?>
