
<?php
require_once __DIR__ . '/../includes/init.php';
require_admin(); // only admin

$pageTitle = "Payments & Commissions - GreenCart";

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

// Calculate total commissions earned
$totalCommission = $pdo->query("
    SELECT SUM(commission_amount) 
    FROM admin_commissions
")->fetchColumn();

// Fetch commission logs
$commissions = $pdo->query("
    SELECT a.*, o.user_id, o.total_amount, o.created_at AS order_date,
           u.name AS customer_name
    FROM admin_commissions a
    LEFT JOIN orders o ON a.order_id = o.id
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY a.id DESC
")->fetchAll();
?>

<h1 class="dashboard-header">Payments & Commissions</h1>

<div class="cards">
    <div class="card">
        <h3>Total Commission Earned</h3>
        <div class="value">₹<?= number_format($totalCommission ?: 0, 2) ?></div>
    </div>
</div>

<div class="table-box" style="margin-top: 30px;">
    <h3>Commission History</h3>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Order Total</th>
                <th>Commission</th>
                <th>Date</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($commissions): ?>
            <?php foreach ($commissions as $c): ?>
                <tr>
                    <td><?= $c['id'] ?></td>
                    <td>#<?= $c['order_id'] ?></td>
                    <td><?= htmlspecialchars($c['customer_name']) ?></td>
                    <td>₹<?= number_format($c['total_amount'], 2) ?></td>
                    <td>₹<?= number_format($c['commission_amount'], 2) ?></td>
                    <td><?= $c['created_at'] ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="6">No commission records found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
end_dashboard();
