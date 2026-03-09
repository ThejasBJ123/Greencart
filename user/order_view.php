<?php
require_once __DIR__ . '/../includes/init.php';
require_customer();

if (!isset($_GET['id'])) {
    redirect('user/orders.php');
}

$orderId = intval($_GET['id']);
$userId  = $_SESSION['user']['id'];

$pageTitle = "Order Details - #$orderId";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

// Fetch order info
$orderStmt = $pdo->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
$orderStmt->execute([$orderId, $userId]);
$order = $orderStmt->fetch();

if (!$order) {
    echo "<div class='card'><p>Order not found.</p></div>";
    end_dashboard();
    exit;
}

// Map status to step index for timeline
$statusSteps = [
    'pending' => 1,
    'processing' => 2,
    'shipped' => 3,
    'delivered' => 4,
    'completed' => 5
];
$currentStep = $statusSteps[strtolower($order['order_status'])] ?? 0;
if (strtolower($order['order_status']) === 'cancelled') $currentStep = -1;

// Handle order status update (only for pending orders)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $newStatus = trim($_POST['new_status'] ?? '');
    $allowedStatuses = ['processing', 'shipped', 'delivered', 'cancelled'];

    if (!in_array($newStatus, $allowedStatuses)) {
        set_flash('error', 'Invalid status.');
        header("Location: order_view.php?id=$orderId");
        exit;
    }

    if ($order['order_status'] !== 'pending' && $newStatus === 'cancelled') {
        set_flash('error', 'Can only cancel pending orders.');
        header("Location: order_view.php?id=$orderId");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // If cancelling, restore stock
        if ($newStatus === 'cancelled') {
            $itmStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $itmStmt->execute([$orderId]);
            $items = $itmStmt->fetchAll();

            $stockUpdate = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            foreach ($items as $item) {
                $stockUpdate->execute([$item['quantity'], $item['product_id']]);
            }
        }

        // Update order status
        $updateStmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
        $updateStmt->execute([$newStatus, $orderId]);

        $pdo->commit();
        set_flash('success', "Order status updated to " . ucfirst($newStatus) . ".");
        header("Location: order_view.php?id=$orderId");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
        header("Location: order_view.php?id=$orderId");
        exit;
    }
}

// Handle updating shipping address and item quantities (only for pending orders)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order') {
    if ($order['order_status'] !== 'pending') {
        set_flash('error', 'Can only update pending orders.');
        header("Location: order_view.php?id=$orderId");
        exit;
    }

    $newAddress = trim($_POST['shipping_address'] ?? '');
    $newQtys = $_POST['qty'] ?? [];

    try {
        $pdo->beginTransaction();

        // Lock order items
        $lockStmt = $pdo->prepare("SELECT id, product_id, quantity, price FROM order_items WHERE order_id = ? FOR UPDATE");
        $lockStmt->execute([$orderId]);
        $currentItems = $lockStmt->fetchAll();

        // Prepare product lock/update and item update statements
        $prodStmt = $pdo->prepare("SELECT id, stock FROM products WHERE id = ? FOR UPDATE");
        $prodUpdate = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
        $itemUpdate = $pdo->prepare("UPDATE order_items SET quantity = ? WHERE id = ?");

        $newTotal = 0;

        foreach ($currentItems as $ci) {
            $oid = $ci['id'];
            $pid = $ci['product_id'];
            $curQty = intval($ci['quantity']);
            $price = floatval($ci['price']);
            $requested = isset($newQtys[$oid]) ? intval($newQtys[$oid]) : $curQty;
            if ($requested <= 0) {
                throw new Exception('Quantity must be at least 1 for each item.');
            }

            if ($requested === $curQty) {
                $newTotal += $price * $curQty;
                continue;
            }

            // If product_id exists, lock product row and adjust stock
            if ($pid) {
                $prodStmt->execute([$pid]);
                $prow = $prodStmt->fetch();
                if (!$prow) {
                    throw new Exception('One of the products is no longer available.');
                }

                $stock = intval($prow['stock']);
                $diff = $requested - $curQty;

                if ($diff > 0) {
                    // need to consume additional stock
                    if ($stock < $diff) {
                        throw new Exception('Insufficient stock to increase quantity for product id ' . $pid . '. Available: ' . $stock);
                    }
                    $newStock = $stock - $diff;
                } else {
                    // return stock back
                    $newStock = $stock + abs($diff);
                }

                // Persist product stock change
                $prodUpdate->execute([$newStock, $pid]);
            }

            // Persist item quantity
            $itemUpdate->execute([$requested, $oid]);

            $newTotal += $price * $requested;
        }

        // Update order address and total
        $updOrder = $pdo->prepare("UPDATE orders SET shipping_address = ?, total_amount = ? WHERE id = ?");
        $updOrder->execute([$newAddress, $newTotal, $orderId]);

        $pdo->commit();
        set_flash('success', 'Order updated successfully.');
        header("Location: order_view.php?id=$orderId");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
        header("Location: order_view.php?id=$orderId");
        exit;
    }
}

// Handle payment verification submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_verification') {
    $txnId = trim($_POST['transaction_id'] ?? '');

    if ($txnId === "") {
        set_flash('error', 'Please enter a valid Transaction ID.');
    } else {
        $upd = $pdo->prepare("UPDATE orders SET transaction_id = ? WHERE id = ? AND user_id = ?");
        $upd->execute([$txnId, $orderId, $userId]);
        set_flash('success', 'Payment details submitted successfully. Admin will verify it soon.');
    }
    header("Location: order_view.php?id=$orderId");
    exit;
}

// Fetch order items
$items = $pdo->prepare("
    SELECT oi.*, p.name AS product_name, p.image, p.seller_id,
           s.business_name
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    LEFT JOIN sellers s ON p.seller_id = s.id
    WHERE oi.order_id=?
");
$items->execute([$orderId]);
$items = $items->fetchAll();
?>

<h1 class="dashboard-header">Order Details #<?= $orderId ?></h1>

<?php if ($flash = get_flash('success')): ?>
    <p class="success-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>
<?php if ($flash = get_flash('error')): ?>
    <p class="error-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>

<div class="card premium-status-card" style="padding:0; overflow:hidden;">
    <div style="background: var(--primary-color); padding: 30px; color: white;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 style="margin:0; font-size: 1.8rem;">Order #<?= $orderId ?></h1>
                <p style="margin: 5px 0 0; opacity: 0.9; font-weight: 500;">Placed on <?= date('M d, Y • h:i A', strtotime($order['created_at'])) ?></p>
            </div>
            <div style="text-align: right;">
                <span class="badge" style="background: rgba(255,255,255,0.2); color: white; padding: 10px 20px; border-radius: 30px; font-size: 1rem; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.3);">
                    <?= ucfirst($order['order_status']) ?>
                </span>
            </div>
        </div>

        <!-- Timeline UI -->
        <div class="status-timeline" style="margin-top: 40px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 30px;">
            <div class="timeline-step <?= $currentStep >= 1 ? 'active' : '' ?>" style="--step-color: white;">
                <div class="step-circle" style="box-shadow: none; background: rgba(255,255,255,0.2); border-color: rgba(255,255,255,0.4);">1</div>
                <div class="step-label" style="color: rgba(255,255,255,0.8);">Ordered</div>
            </div>
            <div class="timeline-step <?= $currentStep >= 2 ? 'active' : '' ?>" style="--step-color: white;">
                <div class="step-circle" style="box-shadow: none; background: rgba(255,255,255,0.2); border-color: rgba(255,255,255,0.4);">2</div>
                <div class="step-label" style="color: rgba(255,255,255,0.8);">Processing</div>
            </div>
            <div class="timeline-step <?= $currentStep >= 3 ? 'active' : '' ?>" style="--step-color: white;">
                <div class="step-circle" style="box-shadow: none; background: rgba(255,255,255,0.2); border-color: rgba(255,255,255,0.4);">3</div>
                <div class="step-label" style="color: rgba(255,255,255,0.8);">Shipped</div>
            </div>
            <div class="timeline-step <?= $currentStep >= 4 ? 'active' : '' ?>" style="--step-color: white;">
                <div class="step-circle" style="box-shadow: none; background: rgba(255,255,255,0.2); border-color: rgba(255,255,255,0.4);">4</div>
                <div class="step-label" style="color: rgba(255,255,255,0.8);">Delivered</div>
            </div>
            <div class="timeline-step <?= $currentStep >= 5 ? 'active' : '' ?>" style="--step-color: white;">
                <div class="step-circle" style="box-shadow: none; background: rgba(255,255,255,0.2); border-color: rgba(255,255,255,0.4);">5</div>
                <div class="step-label" style="color: rgba(255,255,255,0.8);">Completed</div>
            </div>
        </div>
    </div>

    <div style="padding: 30px;">
        <div class="order-meta-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 30px;">
            <div class="meta-item">
                <label style="display:block; font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 8px;">Billing Total</label>
                <div style="font-size: 1.5rem; font-weight: 900; color: var(--primary-color);">₹<?= number_format($order['total_amount'], 2) ?></div>
            </div>
            <div class="meta-item">
                <label style="display:block; font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 8px;">Payment Method</label>
                <div style="display: flex; align-items: center; gap: 8px; font-weight: 700; font-size: 1.1rem; color: var(--text-main);">
                    <?php if (($order['payment_method'] ?? 'upi') === 'cod'): ?>
                        <span style="font-size: 1.4rem;">💵</span> Cash on Delivery
                    <?php else: ?>
                        <span style="font-size: 1.4rem;">📲</span> UPI Payment
                    <?php endif; ?>
                </div>
            </div>
            <div class="meta-item">
                <label style="display:block; font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 8px;">Payment Status</label>
                <span class="badge <?= strtolower($order['payment_status']) ?>" style="font-size: 0.95rem; padding: 8px 18px; border-radius: 8px;">
                    <?= ucfirst($order['payment_status']) ?>
                </span>
            </div>
        </div>

        <?php if ($order['payment_status'] === 'pending' && $order['order_status'] !== 'cancelled'): ?>
            <div class="payment-instructions" style="margin-top: 40px; padding: 25px; border-radius: 15px; border: 1px dashed #ccc;">
                <?php if (($order['payment_method'] ?? 'upi') === 'cod'): ?>
                    <div style="display: flex; gap: 20px; align-items: center;">
                        <div style="font-size: 3rem;">🚚</div>
                        <div>
                            <h3 style="margin:0; color: var(--primary-dark);">Cash on Delivery Selected</h3>
                            <p style="margin:5px 0 0; color: var(--text-muted);">Please keep <strong>₹<?= number_format($order['total_amount'], 2) ?></strong> ready when our delivery partner arrives at your doorstep.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="display: flex; gap: 20px; align-items: start;">
                        <div style="background: #e3f2fd; color: #1565c0; padding: 15px; border-radius: 12px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                        </div>
                        <div style="flex:1;">
                            <h3 style="margin:0; color: #1565c0;">Action Required: UPI Payment</h3>
                            <p style="margin:8px 0; color: #546e7a; font-size: 0.95rem;">Please transfer the total amount to the UPI ID below and submit your Transaction ID for verification.</p>
                            
                            <div style="display: flex; align-items: center; gap: 15px; margin: 20px 0;">
                                <div style="background: #f8fafc; padding: 12px 20px; border-radius: 10px; border: 2px solid #e3f2fd; font-family: monospace; font-weight: 800; font-size: 1.1rem; color: #1565c0;">
                                    greencart@upibank
                                </div>
                                <span style="font-size: 0.8rem; font-weight: 700; color: #90a4ae; text-transform: uppercase;">Copy UPI ID</span>
                            </div>

                            <form method="POST" style="display: flex; gap: 10px; align-items: center;">
                                <input type="hidden" name="action" value="submit_verification">
                                <input type="text" name="transaction_id" placeholder="Enter 12-digit Transaction ID" style="flex:1; max-width: 350px; height: 50px; border-radius: 10px; border: 2px solid #eee; padding: 0 15px; font-weight: 600;" value="<?= htmlspecialchars($order['transaction_id'] ?? '') ?>" required>
                                <button type="submit" class="btn-primary" style="height: 50px; border-radius: 10px; padding: 0 25px; font-weight: 800; background: #1565c0; border-color: #1565c0;">
                                    Verify Payment
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Actions -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
    <?php if ($order['order_status'] === 'pending'): ?>
        <div class="card" style="margin:0; border-left: 5px solid var(--danger); display: flex; justify-content: space-between; align-items: center; padding: 20px;">
            <div>
                <h4 style="margin:0;">Cancel Order</h4>
                <p style="margin:4px 0 0; font-size: 0.85rem; color: var(--text-muted);">Decided otherwise? Cancel before processing.</p>
            </div>
            <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this order?')">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="new_status" value="cancelled">
                <button type="submit" class="btn-remove" style="padding: 10px 20px; border-radius: 8px;">Cancel Order</button>
            </form>
        </div>
    <?php endif; ?>

    <div class="card" style="margin:0; border-left: 5px solid #2196f3; display: flex; justify-content: space-between; align-items: center; padding: 20px;">
        <div>
            <h4 style="margin:0;">Need Help?</h4>
            <p style="margin:4px 0 0; font-size: 0.85rem; color: var(--text-muted);">Found an issue? Contact our support team.</p>
        </div>
        <a href="#" class="btn-secondary" style="padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 700;">Get Support</a>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <h3>Shipping Address</h3>
    <?php if ($order['order_status'] === 'pending'): ?>
        <form method="POST" style="margin-bottom:0;">
            <textarea name="shipping_address" rows="3" style="width:100%; margin-bottom: 10px;"><?= htmlspecialchars($order['shipping_address']) ?></textarea>
            <input type="hidden" name="action" value="update_order">
            <button type="submit" class="btn-secondary" style="font-size: 0.85rem; padding: 8px 16px;">Update Shipping Instructions</button>
        </form>
    <?php else: ?>
        <p><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
    <?php endif; ?>
</div>

<div class="card" style="margin-top:20px;">
    <h3>Items in This Order</h3>
    <?php if ($order['order_status'] === 'pending'): ?>
        <form method="POST">
            <input type="hidden" name="action" value="update_order">
            <input type="hidden" name="shipping_address" value="<?= htmlspecialchars($order['shipping_address']) ?>">
    <?php endif; ?>


    <table style="width:100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th>Product</th>
                <th>Seller</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Subtotal</th>
            </tr>
        </thead>

        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td style="display:flex; align-items:center; gap:15px; padding: 15px 10px;">
                    <?php 
                    $img = $it['image'] ?: 'placeholder.jpg';
                    $imgSrc = base_url('public/uploads/' . $img);
                    ?>
                    <img src="<?= $imgSrc ?>" style="width:70px; height:70px; object-fit:cover; border-radius:10px; border: 1px solid #eee;" onerror="this.src='https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=150&auto=format&fit=crop'">
                    <div style="font-weight: 700; color: var(--text-main);"><?= htmlspecialchars($it['product_name']) ?></div>
                </td>
                <td style="color: var(--text-muted); font-size: 0.9rem;"><?= htmlspecialchars($it['business_name']) ?></td>
                <td>
                    <?php if ($order['order_status'] === 'pending'): ?>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <input type="number" name="qty[<?= $it['id'] ?>]" value="<?= intval($it['quantity']) ?>" min="1" style="width:70px; font-weight: 700; text-align: center;">
                            <button type="submit" class="btn-primary" style="padding: 10px; border-radius: 8px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
                            </button>
                        </div>
                    <?php else: ?>
                        <span style="font-weight: 700;"><?= $it['quantity'] ?></span>
                    <?php endif; ?>
                </td>
                <td style="color: var(--text-muted);">₹<?= number_format($it['price'], 2) ?></td>
                <td style="font-weight: 800; color: var(--primary-color);">₹<?= number_format($it['price'] * $it['quantity'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>

    </table>

    <?php if ($order['order_status'] === 'pending'): ?>
        </form>
    <?php endif; ?>

</div>

<?php
end_dashboard();
