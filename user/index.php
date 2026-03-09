
<?php
require_once __DIR__ . '/../includes/init.php';
require_customer(); // Only customers can access

$pageTitle = "My Dashboard - GreenCart";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$userId = $_SESSION['user']['id'];

// Total orders
$totalOrders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$totalOrders->execute([$userId]);
$totalOrders = $totalOrders->fetchColumn();

// Recent 10 orders
$orders = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 10
");
$orders->execute([$userId]);
$orders = $orders->fetchAll();
?>

<h1 class="dashboard-header">
    My Dashboard
    <span style="font-size: 0.9rem; font-weight: 500; color: var(--text-muted);">Welcome back, <?= htmlspecialchars($_SESSION['user']['name']) ?></span>
</h1>

<div class="cards">

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: start;">
            <div>
                <h3>Total Orders</h3>
                <div class="value"><?= $totalOrders ?></div>
            </div>
            <div style="background: #e8f5e9; color: #2e7d32; padding: 10px; border-radius: 12px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
            </div>
        </div>
    </div>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: start;">
            <div>
                <h3>Pending Orders</h3>
                <div class="value">
                    <?= $pdo->query("SELECT COUNT(*) FROM orders WHERE user_id = $userId AND order_status='pending'")->fetchColumn(); ?>
                </div>
            </div>
            <div style="background: #fff8e1; color: #ffa000; padding: 10px; border-radius: 12px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </div>
        </div>
    </div>

</div>

<div class="table-box">
    <h3>Recent Orders</h3>
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Total Amount</th>
                <th>Status</th>
                <th>Payment</th>
                <th>Date</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($orders): ?>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= $o['id'] ?></td>

                    <td>₹<?= number_format($o['total_amount'], 2) ?></td>

                    <td>
                        <span class="badge <?= strtolower($o['order_status']) ?>">
                            <?= ucfirst($o['order_status']) ?>
                        </span>
                    </td>

                    <td>
                        <span class="badge <?= strtolower($o['payment_status']) ?>">
                            <?= ucfirst($o['payment_status']) ?>
                        </span>
                    </td>

                    <td><?= $o['created_at'] ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="5">No orders found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
end_dashboard();
