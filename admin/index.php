
<?php
require_once __DIR__ . '/../includes/init.php';
require_admin(); // Only admin can access

$pageTitle = "Admin Dashboard - GreenCart";

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

// ===== GET STATS =====
$totalUsers     = $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$totalSellers   = $pdo->query("SELECT COUNT(*) FROM sellers")->fetchColumn();
$totalProducts  = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalOrders    = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
?>

<h1 class="dashboard-header">Admin Dashboard</h1>

<div class="cards">

    <div class="card">
        <h3>Total Customers</h3>
        <div class="value"><?= $totalUsers ?></div>
    </div>

    <div class="card">
        <h3>Total Sellers</h3>
        <div class="value"><?= $totalSellers ?></div>
    </div>

    <div class="card">
        <h3>Total Products</h3>
        <div class="value"><?= $totalProducts ?></div>
    </div>

    <div class="card">
        <h3>Total Orders</h3>
        <div class="value"><?= $totalOrders ?></div>
    </div>

</div>

<!-- Recent Orders -->
<div class="table-box">
    <h3>Latest Orders</h3>

    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>User</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>

        <tbody>
        <?php
        $orders = $pdo->query("
            SELECT o.*, u.name AS user_name
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            ORDER BY o.id DESC
            LIMIT 10
        ")->fetchAll();

        if ($orders):
            foreach ($orders as $o):
        ?>
            <tr>
                <td>#<?= $o['id'] ?></td>
                <td><?= htmlspecialchars($o['user_name']) ?></td>
                <td>₹<?= number_format($o['total_amount'], 2) ?></td>
                <td><span class="badge <?= strtolower($o['order_status']) ?>">
                    <?= ucfirst($o['order_status']) ?></span>
                </td>
                <td><?= $o['created_at'] ?></td>
            </tr>
        <?php endforeach;
        else: ?>
            <tr><td colspan="5">No orders found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
end_dashboard();
