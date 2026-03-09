
<?php
require_once __DIR__ . '/../includes/init.php';
require_seller(); // Only seller allowed

$pageTitle = "Seller Dashboard - GreenCart";

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$sellerUserId = $_SESSION['user']['id'];

// Get seller ID from sellers table
$stmt = $pdo->prepare("SELECT id FROM sellers WHERE user_id = ?");
$stmt->execute([$sellerUserId]);
$sellerId = $stmt->fetchColumn();

// Stats
$totalProducts = $pdo->prepare("SELECT COUNT(*) FROM products WHERE seller_id = ?");
$totalProducts->execute([$sellerId]);
$totalProducts = $totalProducts->fetchColumn();

$totalOrders = $pdo->prepare("
    SELECT COUNT(*) 
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE p.seller_id = ?
");
$totalOrders->execute([$sellerId]);
$totalOrders = $totalOrders->fetchColumn();

// Recent orders
$recentOrders = $pdo->prepare("
    SELECT oi.*, o.created_at, o.order_status, u.name AS customer
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    LEFT JOIN orders o ON oi.order_id = o.id
    LEFT JOIN users u ON o.user_id = u.id
    WHERE p.seller_id = ?
    ORDER BY oi.id DESC
    LIMIT 10
");
$recentOrders->execute([$sellerId]);
$recentOrders = $recentOrders->fetchAll();
?>

<h1 class="dashboard-header">
    Seller Overview
    <span style="font-size: 0.9rem; font-weight: 500; color: var(--text-muted);">Monitor your store performance</span>
</h1>

<div class="cards">

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: start;">
            <div>
                <h3>Total Products</h3>
                <div class="value"><?= $totalProducts ?></div>
            </div>
            <div style="background: #e3f2fd; color: #1976d2; padding: 10px; border-radius: 12px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
            </div>
        </div>
    </div>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: start;">
            <div>
                <h3>Store Orders</h3>
                <div class="value"><?= $totalOrders ?></div>
            </div>
            <div style="background: #e8f5e9; color: #2e7d32; padding: 10px; border-radius: 12px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
            </div>
        </div>
    </div>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: start;">
            <div>
                <h3>My Purchases</h3>
                <div class="value">
                    <?= $pdo->query("SELECT COUNT(*) FROM orders WHERE user_id = $sellerUserId")->fetchColumn(); ?>
                </div>
            </div>
            <div style="background: #fff3e0; color: #ef6c00; padding: 10px; border-radius: 12px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
            </div>
        </div>
    </div>

</div>

<div class="table-box">
    <h3>Recent Orders</h3>

    <table>
        <thead>
            <tr>
                <th>Order Item ID</th>
                <th>Customer</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($recentOrders): ?>
            <?php foreach ($recentOrders as $o): ?>
                <tr>
                    <td>#<?= $o['id'] ?></td>
                    <td><?= htmlspecialchars($o['customer']) ?></td>
                    <td><?= $o['quantity'] ?></td>
                    <td>₹<?= number_format($o['price'], 2) ?></td>
                    <td><span class="badge <?= strtolower($o['order_status']) ?>"><?= ucfirst($o['order_status']) ?></span></td>
                    <td><?= $o['created_at'] ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="6">No recent orders.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
end_dashboard();
