
<?php
require_once __DIR__ . '/../includes/init.php';
require_seller();

$pageTitle = "Seller Orders - GreenCart";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

// Get seller id
$sellerUserId = $_SESSION['user']['id'];
$stmt = $pdo->prepare("SELECT id FROM sellers WHERE user_id = ?");
$stmt->execute([$sellerUserId]);
$sellerId = $stmt->fetchColumn();

if (!$sellerId) {
    echo "<div class='card'><p>Your seller account is not configured. Contact admin.</p></div>";
    end_dashboard();
    exit;
}

// Handle status update for a specific order item (seller can update only their items)
if (isset($_GET['action'], $_GET['item_id'])) {
    $action = $_GET['action'];
    $itemId = intval($_GET['item_id']);

    // Allowed transitions for seller: processing -> shipped -> delivered
    $allowed = ['processing', 'shipped', 'delivered'];

    if (in_array($action, $allowed)) {
        // Verify that this order_item belongs to a product of this seller
        $chk = $pdo->prepare("
            SELECT oi.id
            FROM order_items oi
            LEFT JOIN products p ON oi.product_id = p.id
            WHERE oi.id = ? AND p.seller_id = ?
        ");
        $chk->execute([$itemId, $sellerId]);

        if ($chk->rowCount() > 0) {
            // Update order status for the whole order (safer) or you can add item-level status column
            // For simplicity, update parent order's order_status when seller marks shipped/delivered
            // First fetch related order_id
            $oid = $pdo->prepare("SELECT order_id FROM order_items WHERE id = ?");
            $oid->execute([$itemId]);
            $orderId = $oid->fetchColumn();

            if ($orderId) {
                $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?")
                    ->execute([$action, $orderId]);

                set_flash('success', 'Order status updated to ' . ucfirst($action) . '.');
            }
        } else {
            set_flash('error', 'You do not have permission to update this item.');
        }
    } else {
        set_flash('error', 'Invalid action.');
    }

    redirect('seller/orders.php');
}

// Fetch order items that belong to this seller (paginated simple)
$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$totalStmt = $pdo->prepare("
    SELECT COUNT(*) FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE p.seller_id = ?
");
$totalStmt->execute([$sellerId]);
$totalItems = $totalStmt->fetchColumn();
$totalPages = ceil($totalItems / $limit);

$itemsStmt = $pdo->prepare("
    SELECT oi.*, o.order_status, o.payment_status, o.transaction_id, o.payment_method, o.created_at AS order_date,
           p.name AS product_name, p.image AS product_image,
           u.name AS customer_name, u.email AS customer_email, o.id AS order_id
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    LEFT JOIN orders o ON oi.order_id = o.id
    LEFT JOIN users u ON o.user_id = u.id
    WHERE p.seller_id = ?
    ORDER BY oi.id DESC
    LIMIT ? OFFSET ?
");
$itemsStmt->bindValue(1, $sellerId, PDO::PARAM_INT);
$itemsStmt->bindValue(2, $limit, PDO::PARAM_INT);
$itemsStmt->bindValue(3, $offset, PDO::PARAM_INT);
$itemsStmt->execute();
$orderItems = $itemsStmt->fetchAll();
?>

<h1 class="dashboard-header">Orders for Your Products</h1>

<?php if ($flash = get_flash('success')): ?>
    <p class="success-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>
<?php if ($flash = get_flash('error')): ?>
    <p class="error-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>

<div class="table-box" style="padding:0; background:transparent; box-shadow:none;">
    <table style="border-collapse: separate; border-spacing: 0 12px; background: transparent;">
        <thead>
            <tr style="background: transparent;">
                <th style="background: transparent; padding: 10px 15px;">Order Details</th>
                <th style="background: transparent;">Product</th>
                <th style="background: transparent;">Customer</th>
                <th style="background: transparent;">Transaction</th>
                <th style="background: transparent;">Fulfillment</th>
                <th style="background: transparent; text-align: right;">Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($orderItems): ?>
            <?php foreach ($orderItems as $it): ?>
                <tr style="background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                    <td style="padding: 20px 15px; border-radius: 12px 0 0 12px;">
                        <div style="font-weight: 800; font-size: 1.1rem; color: var(--primary-dark);">#<?= $it['order_id'] ?></div>
                        <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 5px;">
                            <?= date('M d, Y', strtotime($it['order_date'])) ?><br>
                            <?= date('h:i A', strtotime($it['order_date'])) ?>
                        </div>
                    </td>

                    <td style="padding: 20px 10px;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <?php 
                                $img = $it['product_image'] ?: 'placeholder.jpg';
                                $imgSrc = base_url('public/uploads/' . $img);
                            ?>
                            <img src="<?= $imgSrc ?>" style="width:50px; height:50px; object-fit:cover; border-radius:10px; border: 1px solid #eee;" onerror="this.src='https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=150&auto=format&fit=crop'">
                            <div>
                                <div style="font-weight: 700; color: var(--text-main); font-size: 0.95rem; line-height: 1.2;">
                                    <?= htmlspecialchars($it['product_name']) ?>
                                </div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);">Qty: <?= $it['quantity'] ?> × ₹<?= number_format($it['price'], 2) ?></div>
                            </div>
                        </div>
                    </td>

                    <td style="padding: 20px 10px;">
                        <div style="font-weight: 700; color: var(--text-main);"><?= htmlspecialchars($it['customer_name']) ?></div>
                        <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($it['customer_email']) ?></div>
                    </td>

                    <td style="padding: 20px 10px;">
                        <div style="margin-bottom: 8px;">
                            <?php if (($it['payment_method'] ?? 'upi') === 'cod'): ?>
                                <span style="font-size: 0.75rem; font-weight: 800; color: #795548; background: #efebe9; padding: 4px 10px; border-radius: 20px; display: inline-flex; align-items: center; gap: 4px;">
                                    💵 Cash on Delivery
                                </span>
                            <?php else: ?>
                                <span style="font-size: 0.75rem; font-weight: 800; color: #1565c0; background: #e3f2fd; padding: 4px 10px; border-radius: 20px; display: inline-flex; align-items: center; gap: 4px;">
                                    📲 UPI Payment
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($it['payment_status'] === 'paid'): ?>
                            <div style="display: flex; align-items: center; gap: 6px; color: #2e7d32; font-weight: 800; font-size: 0.85rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                Verified Paid
                            </div>
                        <?php elseif ($it['transaction_id']): ?>
                            <div style="color: #ed6c02; font-weight: 800; font-size: 0.85rem;">Verifying Receipt...</div>
                            <div style="font-size: 0.65rem; color: var(--text-muted); font-family: monospace; cursor: help; border-bottom: 1px dotted #ccc;" title="Transaction ID: <?= htmlspecialchars($it['transaction_id']) ?>">TXN: <?= substr($it['transaction_id'], 0, 10) ?>...</div>
                        <?php else: ?>
                            <div style="color: #d32f2f; font-weight: 800; font-size: 0.85rem; display: flex; align-items: center; gap: 6px;">
                                <div style="width: 8px; height: 8px; border-radius: 50%; background: #d32f2f;"></div>
                                Payment Pending
                            </div>
                        <?php endif; ?>
                    </td>

                    <td style="padding: 20px 10px;">
                        <?php 
                        $os = strtolower($it['order_status']);
                        $osColors = [
                            'pending' => ['#607d8b', '#eceff1'],
                            'processing' => ['#f57c00', '#fff3e0'],
                            'shipped' => ['#673ab7', '#f3e5f5'],
                            'delivered' => ['#2e7d32', '#e8f5e9'],
                            'cancelled' => ['#d32f2f', '#ffebee']
                        ];
                        $colors = $osColors[$os] ?? ['#333', '#eee'];
                        ?>
                        <span style="padding: 6px 15px; border-radius: 30px; font-weight: 800; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; background: <?= $colors[1] ?>; color: <?= $colors[0] ?>;">
                            <?= ucfirst($it['order_status']) ?>
                        </span>
                    </td>

                    <td style="padding: 20px 15px; border-radius: 0 12px 12px 0; text-align: right;">
                        <div style="display: flex; flex-direction: column; gap: 8px; align-items: flex-end;">
                            <?php
                            $current = $it['order_status'];
                            $isPaid = ($it['payment_status'] === 'paid');
                            $isCod = (($it['payment_method'] ?? 'upi') === 'cod');
                            $showWarning = (!$isPaid && !$isCod);
                            
                            $baseBtnStyle = "padding: 8px 16px; border-radius: 8px; font-weight: 700; font-size: 0.8rem; text-decoration: none; display: flex; align-items: center; gap: 6px; transition: all 0.2s; min-width: 140px; justify-content: center;";
                            $warningAttr = $showWarning ? "onclick=\"return confirm('PAYMENT NOT VERIFIED: This UPI order is still unpaid. Are you sure you want to proceed?')\"" : "";
                            ?>

                            <?php if ($current === 'pending'): ?>
                                <a href="?action=processing&item_id=<?= $it['id'] ?>" <?= $warningAttr ?> 
                                   style="<?= $baseBtnStyle ?> background: <?= $showWarning ? '#ff5252' : '#2196f3' ?>; color: white; border: none;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                    Accept Order
                                </a>
                            <?php endif; ?>

                            <?php if (in_array($current, ['pending', 'processing'])): ?>
                                <a href="?action=shipped&item_id=<?= $it['id'] ?>" <?= $warningAttr ?> 
                                   style="<?= $baseBtnStyle ?> background: <?= $showWarning ? '#ff5252' : '#673ab7' ?>; color: white; border: none;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                                    Ship Order
                                </a>
                            <?php endif; ?>

                            <?php if ($current !== 'delivered'): ?>
                                <a href="?action=delivered&item_id=<?= $it['id'] ?>" <?= $warningAttr ?> 
                                   style="<?= $baseBtnStyle ?> background: <?= $showWarning ? '#ff5252' : '#e8f5e9' ?>; color: <?= $showWarning ? 'white' : '#1b5e20' ?>; border: 1px solid <?= $showWarning ? 'transparent' : '#c8e6c9' ?>;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    Mark Delivered
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

        <?php else: ?>
            <tr style="background: white; border-radius: 12px;">
                <td colspan="6" style="padding: 100px; text-align: center; opacity: 0.5; border-radius: 12px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 20px;"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                    <h3 style="margin:0;">No orders found yet</h3>
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
    <div style="margin-top:20px; text-align:center;">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a class="page-btn <?= $i == $page ? 'active' : '' ?>"
               href="?page=<?= $i ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php
end_dashboard();
