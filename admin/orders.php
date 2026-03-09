
<?php
require_once __DIR__ . '/../includes/init.php';
require_admin(); // Only admin can access

$pageTitle = "Manage Orders - GreenCart";

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

// Handle status change
if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    $validStatus = [
        "pending",
        "processing",
        "shipped",
        "delivered",
        "cancelled"
    ];

    if (in_array($action, $validStatus)) {
        $stmt = $pdo->prepare("UPDATE orders SET order_status=? WHERE id=?");
        $stmt->execute([$action, $id]);
    }

    if ($action === 'verify_payment') {
        $stmt = $pdo->prepare("UPDATE orders SET payment_status='paid' WHERE id=?");
        $stmt->execute([$id]);
        set_flash('success', "Order #$id marked as Paid.");
    }

    redirect('admin/orders.php');
}

// Fetch all orders
$orders = $pdo->query("
    SELECT o.*, u.name AS customer_name
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.id DESC
")->fetchAll();
?>

<h1 class="dashboard-header">Orders Management</h1>

<?php if ($flash = get_flash('success')): ?>
    <p class="success-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>

<div class="table-box">
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Placed On</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($orders): ?>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= $o['id'] ?></td>
                    <td><?= htmlspecialchars($o['customer_name']) ?></td>
                    <td>₹<?= number_format($o['total_amount'], 2) ?></td>

                    <td>
                        <div style="font-weight: 700; font-size: 0.9rem; margin-bottom: 5px; display: flex; align-items: center; gap: 5px;">
                            <?php if (($o['payment_method'] ?? 'upi') === 'cod'): ?>
                                <span>💵 COD</span>
                            <?php else: ?>
                                <span>📲 UPI</span>
                            <?php endif; ?>
                        </div>
                        <span class="badge <?= strtolower($o['payment_status']) ?>">
                            <?= ucfirst($o['payment_status']) ?>
                        </span>
                        <?php if (!empty($o['transaction_id'])): ?>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 5px;">
                                TXN: <code><?= htmlspecialchars($o['transaction_id']) ?></code>
                            </div>
                        <?php endif; ?>
                    </td>

                    <td>
                        <span class="badge <?= strtolower($o['order_status']) ?>">
                            <?= ucfirst($o['order_status']) ?>
                        </span>
                    </td>

                    <td><?= $o['created_at'] ?></td>

                    <td>
                        <?php if ($o['payment_status'] === 'pending' && !empty($o['transaction_id'])): ?>
                            <a href="?action=verify_payment&id=<?= $o['id'] ?>" 
                               class="action-btn-success" style="margin-bottom:4px; display:block; text-align:center;">
                                Verify Payment
                            </a>
                        <?php endif; ?>

                        <?php foreach (["pending","processing","shipped","delivered","cancelled"] as $st): ?>
                            <?php if ($st !== $o['order_status']): ?>
                                <a href="?action=<?= $st ?>&id=<?= $o['id'] ?>"
                                   class="action-btn" style="margin-bottom:4px; display:block; text-align:center;">
                                    <?= ucfirst($st) ?>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

        <?php else: ?>
            <tr><td colspan="7">No orders found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
end_dashboard();
