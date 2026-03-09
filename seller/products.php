
<?php
require_once __DIR__ . '/../includes/init.php';
require_seller(); // Only sellers allowed

$pageTitle = "My Products - GreenCart";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$sellerUserId = $_SESSION['user']['id'];

// Get seller ID if user is a seller
$sellerId = 0;
if (is_seller()) {
    $stmt = $pdo->prepare("SELECT id FROM sellers WHERE user_id = ?");
    $stmt->execute([$_SESSION['user']['id']]);
    $sellerId = $stmt->fetchColumn();
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = intval($_GET['delete']);
    // If seller, check ownership. If admin, allow any.
    $check = $pdo->prepare("SELECT id FROM products WHERE id = ?" . (is_admin() ? "" : " AND seller_id = ?"));
    $params = is_admin() ? [$delId] : [$delId, $sellerId];
    $check->execute($params);
    
    if ($check->fetch()) {
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$delId]);
        header("Location: products.php?msg=deleted");
        exit;
    }
}

// Fetch products based on role
if (is_admin()) {
    // Admin sees everything
    $sql = "SELECT p.*, s.business_name FROM products p JOIN sellers s ON p.seller_id = s.id ORDER BY p.id DESC";
    $products = $pdo->query($sql)->fetchAll();
} else {
    // Seller sees only their own
    $stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? ORDER BY id DESC");
    $stmt->execute([$sellerId]);
    $products = $stmt->fetchAll();
}
?>

<h1 class="dashboard-header">My Products</h1>

<div style="margin-bottom: 25px; display: flex; justify-content: flex-end;">
    <a href="add_product.php" class="action-btn-success">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        Add New Product
    </a>
</div>

<div class="table-box">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Image</th>
                <th>Name</th>
                <?php if (is_admin()): ?><th>Seller</th><?php endif; ?>
                <th>Stock</th>
                <th>Unit</th>
                <th>Price</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($products): ?>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>

                    <td>
                        <?php 
                            $img = $p['image'] ?: 'placeholder.jpg';
                            
                            // Premium placeholders logic
                            $placeholders = [
                                'bamboo_cutlery.jpg' => 'https://images.unsplash.com/photo-1584346133934-a3afd2a33c4c?q=80&w=200&auto=format&fit=crop',
                                'jute_bag.jpg' => 'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?q=80&w=200&auto=format&fit=crop',
                                'solar_powerbank.jpg' => 'https://images.unsplash.com/photo-1620216533168-3f4129b00975?q=80&w=200&auto=format&fit=crop',
                                'matcha_tea.jpg' => 'https://images.unsplash.com/photo-1582793988951-9aed55099993?q=80&w=200&auto=format&fit=crop',
                                'glass_bottle.jpg' => 'https://images.unsplash.com/photo-1602143307185-84487493375e?q=80&w=200&auto=format&fit=crop',
                                'aloe_soap.jpg' => 'https://images.unsplash.com/photo-1600857062241-98e5dba7f214?q=80&w=200&auto=format&fit=crop'
                            ];

                            $imgSrc = base_url('public/uploads/' . $img);
                            
                            // Check for demo image keywords
                            foreach ($placeholders as $demo_file => $url) {
                                if ($img === $demo_file || strpos($img, str_replace('.jpg', '', $demo_file)) !== false) {
                                    $imgSrc = $url;
                                    break;
                                }
                            }

                            if (strpos($img, 'http') === 0) $imgSrc = $img;
                        ?>
                        <img src="<?= $imgSrc ?>" style="width:50px; height:50px; object-fit:cover; border-radius:10px; border: 1px solid #eee;">
                    </td>

                    <td style="font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($p['name']) ?></td>
                    
                    <?php if (is_admin()): ?>
                    <td>
                        <span style="font-size: 0.85rem; color: var(--text-muted);">
                            <?= htmlspecialchars($p['business_name'] ?? 'Store') ?>
                        </span>
                    </td>
                    <?php endif; ?>

                    <td><?= $p['stock'] ?></td>
                    
                    <td style="color: var(--text-muted); font-size: 0.85rem;"><?= htmlspecialchars($p['quantity'] ?? '-') ?></td>

                    <td style="font-weight: 700;">₹<?= number_format($p['price'], 2) ?></td>

                    <td>
                        <span class="badge <?= strtolower($p['status']) ?>">
                            <?= ucfirst($p['status']) ?>
                        </span>
                    </td>

                    <td>
                        <div style="display: flex; gap: 8px;">
                            <a href="add_product.php?edit=<?= $p['id'] ?>" class="action-btn-primary" title="Edit Product">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path></svg>
                                Edit
                            </a>

                            <a href="products.php?delete=<?= $p['id'] ?>"
                                class="action-btn-danger"
                                onclick="return confirm('Are you sure?');"
                                title="Delete Product">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"></path><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="<?= is_admin() ? 8 : 7 ?>">No products added yet.</td></tr>
        <?php endif; ?>
        </tbody>

    </table>
</div>

<?php end_dashboard(); ?>
