
<?php
require_once __DIR__ . '/../includes/init.php';
require_customer();

$pageTitle = "My Orders - GreenCart";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$userId = $_SESSION['user']['id'];

// Handle delete/cancel order with stock restoration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $orderId = intval($_POST['order_id']);

    try {
        $pdo->beginTransaction();

        // Fetch order to verify ownership and status
        $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
        $ord->execute([$orderId, $userId]);
        $order = $ord->fetch();

        if (!$order) {
            throw new Exception('Order not found.');
        }

        if ($order['order_status'] !== 'pending') {
            throw new Exception('Can only cancel pending orders.');
        }

        // Ensure tables for deleted records exist (idempotent)
        $pdo->exec("CREATE TABLE IF NOT EXISTS deleted_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            original_order_id INT,
            user_id INT,
            total_amount DECIMAL(10,2),
            shipping_address TEXT,
            payment_status VARCHAR(50),
            order_status VARCHAR(50),
            deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS deleted_order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            deleted_order_id INT,
            product_id INT,
            product_name VARCHAR(255),
            quantity INT,
            price DECIMAL(10,2),
            image VARCHAR(255),
            FOREIGN KEY (deleted_order_id) REFERENCES deleted_orders(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Insert into deleted_orders
        $insDelOrder = $pdo->prepare("INSERT INTO deleted_orders (original_order_id, user_id, total_amount, shipping_address, payment_status, order_status) VALUES (?, ?, ?, ?, ?, ?)");
        $insDelOrder->execute([$orderId, $userId, $order['total_amount'], $order['shipping_address'], $order['payment_status'], $order['order_status']]);
        $deletedOrderId = $pdo->lastInsertId();

        // Fetch order items to restore stock and save deleted items
        $itmStmt = $pdo->prepare("SELECT oi.product_id, oi.quantity, oi.price, p.name AS product_name, p.image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $itmStmt->execute([$orderId]);
        $items = $itmStmt->fetchAll();

        // Prepare statements
        $stockUpdate = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        $insDelItem = $pdo->prepare("INSERT INTO deleted_order_items (deleted_order_id, product_id, product_name, quantity, price, image) VALUES (?, ?, ?, ?, ?, ?)");

        foreach ($items as $item) {
            // restore stock if product exists
            if ($item['product_id']) {
                $stockUpdate->execute([$item['quantity'], $item['product_id']]);
            }
            $insDelItem->execute([$deletedOrderId, $item['product_id'] ?? 0, $item['product_name'] ?? '', $item['quantity'], $item['price'], $item['image'] ?? '']);
        }

        // Delete order items
        $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$orderId]);

        // Delete order
        $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);

        $pdo->commit();
        set_flash('success', 'Order cancelled and stock restored. Recent deleted items are available below.');
        header('Location: orders.php');
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
        header('Location: orders.php');
        exit;
    }
}

// Fetch orders
$orders = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE user_id = ?
    ORDER BY id DESC
");
$orders->execute([$userId]);
$orders = $orders->fetchAll();
?>

<h1 class="dashboard-header">My Orders</h1>

<?php if ($flash = get_flash('success')): ?>
    <p class="success-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>
<?php if ($flash = get_flash('error')): ?>
    <p class="error-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>

<div class="table-box">
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Total</th>
                <th>Payment Status</th>
                <th>Order Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($orders): ?>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= $o['id'] ?></td>

                    <td>₹<?= number_format($o['total_amount'], 2) ?></td>

                    <td>
                        <span class="badge <?= strtolower($o['payment_status']) ?>">
                            <?= ucfirst($o['payment_status']) ?>
                        </span>
                    </td>

                    <td>
                        <span class="badge <?= strtolower($o['order_status']) ?>">
                            <?= ucfirst($o['order_status']) ?>
                        </span>
                    </td>

                    <td><?= $o['created_at'] ?></td>

                    <td>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <a href="order_view.php?id=<?= $o['id'] ?>" class="action-btn-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                View
                            </a>
                            <?php if ($o['order_status'] === 'pending'): ?>
                                <form method="POST" style="display:inline-block;" onsubmit="return confirm('Cancel this order and restore stock?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <button type="submit" class="action-btn-danger">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"></path><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path></svg>
                                        Cancel
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="6">You have no orders yet.</td></tr>
        <?php endif; ?>
        </tbody>

    </table>
</div>

<?php
// Recently deleted items (from cancelled orders)
$recentDeleted = [];
try {
    $dq = $pdo->prepare("SELECT doi.*, do.deleted_at FROM deleted_order_items doi JOIN deleted_orders do ON doi.deleted_order_id = do.id WHERE do.user_id = ? ORDER BY do.deleted_at DESC LIMIT 10");
    $dq->execute([$userId]);
    $recentDeleted = $dq->fetchAll();
} catch (Exception $e) {
    // ignore if tables don't exist
    $recentDeleted = [];
}

if ($recentDeleted): ?>

    <h2 class="dashboard-subheader">Recently Deleted Items</h2>

    <div class="table-box">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Deleted At</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($recentDeleted as $di): ?>
                <?php
                // Check if product still exists and has stock
                $canReorder = false;
                if ($di['product_id']) {
                    $ps = $pdo->prepare("SELECT id, stock FROM products WHERE id = ? AND status='active'");
                    $ps->execute([$di['product_id']]);
                    $pRow = $ps->fetch();
                    if ($pRow) {
                        $canReorder = $pRow['stock'] > 0;
                    }
                }
                ?>

                <tr>
                    <td style="display:flex; align-items:center; gap:15px; padding: 15px 20px;">
                        <?php 
                            $img = $di['image'] ?: 'placeholder.jpg';
                            $placeholders = [
                                'bamboo_cutlery.jpg' => 'https://images.unsplash.com/photo-1584346133934-a3afd2a33c4c?q=80&w=100&h=100&auto=format&fit=crop',
                                'jute_bag.jpg' => 'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?q=80&w=100&h=100&auto=format&fit=crop',
                                'solar_powerbank.jpg' => 'https://images.unsplash.com/photo-1620216533168-3f4129b00975?q=80&w=100&h=100&auto=format&fit=crop',
                                'matcha_tea.jpg' => 'https://images.unsplash.com/photo-1582793988951-9aed55099993?q=80&w=100&h=100&auto=format&fit=crop',
                                'glass_bottle.jpg' => 'https://images.unsplash.com/photo-1602143307185-84487493375e?q=80&w=100&h=100&auto=format&fit=crop',
                                'aloe_soap.jpg' => 'https://images.unsplash.com/photo-1600857062241-98e5dba7f214?q=80&w=100&h=100&auto=format&fit=crop',
                                'phone_case.jpg' => 'https://images.unsplash.com/photo-1601784551446-20c9e07cdbab?q=80&w=100&h=100&auto=format&fit=crop',
                                'beeswax_wraps.jpg' => 'https://images.unsplash.com/photo-1614704172439-d3f3f5a044a2?q=80&w=100&h=100&auto=format&fit=crop'
                            ];
                            $imgSrc = (isset($placeholders[$img])) ? $placeholders[$img] : base_url('images/' . $img);
                        ?>
                        <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($di['product_name']) ?>" style="width:50px; height:50px; object-fit:cover; border-radius:10px; border: 1px solid #eee;">
                        <div>
                            <div style="font-weight: 700; color: var(--text-main);"><?= htmlspecialchars($di['product_name']) ?></div>
                            <div style="font-size: 0.8rem; color: var(--text-muted);"><?= intval($di['quantity']) ?> items cancelled</div>
                        </div>
                    </td>

                    <td style="color: var(--text-muted); font-size: 0.9rem;"><?= date('M d, Y', strtotime($di['deleted_at'])) ?></td>
                    <td>
                        <?php if ($canReorder): ?>
                            <form method="POST" action="../public/cart.php?action=add&id=<?= intval($di['product_id']) ?>" style="display:inline-block;">
                                <input type="hidden" name="qty" value="<?= intval($di['quantity']) ?>">
                                <button type="submit" class="action-btn-success">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"></path></svg>
                                    Reorder
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="badge cancelled" style="opacity: 0.5;">Unavailable</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php
end_dashboard();
