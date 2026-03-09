
<?php
require_once __DIR__ . '/../includes/init.php';

// Require login
if (!is_logged_in()) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user']['id'];

// If cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $address = trim($_POST['address']);
    $paymentMethod = $_POST['payment_method'] ?? 'upi';

    if ($address === "") {
        $message = "Shipping address is required.";
    } else {

        // Start a transaction to reserve stock and create order
        try {
            $pdo->beginTransaction();

            $grandTotal = 0;

            // Validate stock for each cart item using row-level locks
            $sel = $pdo->prepare("SELECT id, price, stock FROM products WHERE id = ? AND status = 'active' FOR UPDATE");
            foreach ($_SESSION['cart'] as $item) {
                $sel->execute([$item['id']]);
                $row = $sel->fetch();
                if (!$row) {
                    throw new Exception('Product "' . $item['name'] . '" is no longer available.');
                }
                if ($row['stock'] < $item['qty']) {
                    throw new Exception('Not enough stock for "' . $item['name'] . '". Available: ' . $row['stock']);
                }
                $grandTotal += $item['qty'] * $row['price'];
            }

            // Insert order header
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, payment_method, shipping_address, payment_status, order_status) VALUES (?, ?, ?, ?, 'pending', 'pending')");
            $stmt->execute([$userId, $grandTotal, $paymentMethod, $address]);
            $orderId = $pdo->lastInsertId();

            // Insert items and decrement stock
            $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stockUpdate = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

            foreach ($_SESSION['cart'] as $item) {
                // get current product price from DB
                $pstmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
                $pstmt->execute([$item['id']]);
                $price = $pstmt->fetchColumn();

                $itemStmt->execute([$orderId, $item['id'], $item['qty'], $price]);
                $stockUpdate->execute([$item['qty'], $item['id']]);
            }

            $pdo->commit();

            // Clear cart and redirect
            $_SESSION['cart'] = [];
            $successMsg = ($paymentMethod === 'cod') ? 'Order placed successfully! You can pay on delivery.' : 'Order placed successfully! Please complete the UPI payment.';
            set_flash('success', $successMsg);
            header("Location: ../user/order_view.php?id=$orderId");
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = $e->getMessage();
        }
    }
}

$pageTitle = "Checkout - GreenCart";

if (is_logged_in()) {
    include __DIR__ . '/../templates/layouts/dashboard-layout.php';
    start_dashboard();
} else {
    include __DIR__ . '/../includes/header.php';
}
?>

<div class="container checkout-container">

    <h2>Checkout</h2>

    <?php if ($message): ?>
        <p class="error-msg"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST" class="checkout-form">
        <div class="checkout-grid" style="display: grid; grid-template-columns: 2fr 1.2fr; gap: 30px; margin-top: 20px;">
            <div class="checkout-main">
                <div class="card" style="padding: 25px; border-radius: 15px;">
                    <h3 style="margin-top: 0; display: flex; align-items: center; gap: 10px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="primary-color"><path d="M21 10V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v2"></path><path d="M3 10v6a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16v-6"></path><path d="m12 12 8.73-5.04"></path><path d="M12 22.08V12"></path><path d="M12 12 3.27 6.96"></path></svg>
                        Shipping Address
                    </h3>
                    <textarea name="address" rows="4" placeholder="Enter your full delivery address..." style="width: 100%; padding: 15px; border-radius: 10px; border: 2px solid #eee; font-size: 1rem;" required></textarea>
                </div>

                <div class="card" style="padding: 25px; border-radius: 15px; margin-top: 20px;">
                    <h3 style="margin-top: 0; display: flex; align-items: center; gap: 10px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="primary-color"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                        Select Payment Method
                    </h3>
                    
                    <div class="payment-options" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                        <label class="payment-option-card">
                            <input type="radio" name="payment_method" value="upi" checked style="display:none;">
                            <div class="option-content">
                                <div class="icon-box">📲</div>
                                <div class="text-box">
                                    <div class="title">UPI Payment</div>
                                    <div class="sub">Pay via GPay, PhonePe, etc.</div>
                                </div>
                                <div class="check-mark"></div>
                            </div>
                        </label>

                        <label class="payment-option-card">
                            <input type="radio" name="payment_method" value="cod" style="display:none;">
                            <div class="option-content">
                                <div class="icon-box">💵</div>
                                <div class="text-box">
                                    <div class="title">Cash on Delivery</div>
                                    <div class="sub">Pay when you receive items</div>
                                </div>
                                <div class="check-mark"></div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="checkout-sidebar">
                <div class="card" style="padding: 25px; border-radius: 15px; position: sticky; top: 20px;">
                    <h3 style="margin-top: 0;">Order Summary</h3>
                    
                    <div style="max-height: 300px; overflow-y: auto; margin-bottom: 20px;">
                        <?php 
                        $grandTotal = 0;
                        foreach ($_SESSION['cart'] as $item): 
                            $grandTotal += $item['qty'] * $item['price'];
                        ?>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #f5f5f5;">
                                <div>
                                    <div style="font-weight: 700; font-size: 0.95rem;"><?= htmlspecialchars($item['name']) ?></div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);">Qty: <?= $item['qty'] ?> × ₹<?= number_format($item['price'], 2) ?></div>
                                </div>
                                <div style="font-weight: 800; color: var(--primary-color);">₹<?= number_format($item['qty'] * $item['price'], 2) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="background: #f8fafc; padding: 20px; border-radius: 12px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span style="color: var(--text-muted);">Subtotal</span>
                            <span style="font-weight: 600;">₹<?= number_format($grandTotal, 2) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                            <span style="color: var(--text-muted);">Shipping</span>
                            <span style="font-weight: 600; color: #2e7d32;">FREE</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-top: 15px; border-top: 2px solid #eee;">
                            <strong style="font-size: 1.2rem;">Total</strong>
                            <strong style="font-size: 1.2rem; color: var(--primary-color);">₹<?= number_format($grandTotal, 2) ?></strong>
                        </div>
                    </div>

                    <button type="submit" class="btn-success" style="width: 100%; height: 55px; font-size: 1.1rem; border-radius: 12px; margin-top: 20px; font-weight: 800; box-shadow: 0 10px 20px rgba(46, 125, 50, 0.2);">
                        Complete Purchase
                    </button>
                    
                    <p style="text-align: center; color: var(--text-muted); font-size: 0.8rem; margin-top: 15px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 4px;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        Secure Checkout System
                    </p>
                </div>
            </div>
        </div>

        <style>
            .payment-option-card {
                cursor: pointer;
            }
            .payment-option-card input:checked + .option-content {
                border-color: var(--primary-color);
                background: #f1f8f1;
            }
            .payment-option-card input:checked + .option-content .check-mark {
                border-color: var(--primary-color);
                background: var(--primary-color);
            }
            .payment-option-card input:checked + .option-content .check-mark::after {
                content: '';
                position: absolute;
                width: 6px;
                height: 10px;
                border: solid white;
                border-width: 0 2px 2px 0;
                transform: rotate(45deg);
                top: 4px;
                left: 8px;
            }
            .option-content {
                border: 2px solid #eee;
                border-radius: 12px;
                padding: 20px;
                display: flex;
                align-items: center;
                gap: 15px;
                position: relative;
                transition: all 0.2s;
            }
            .option-content:hover {
                border-color: #ddd;
            }
            .icon-box {
                font-size: 1.5rem;
                background: white;
                width: 50px;
                height: 50px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 10px;
                box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            }
            .title {
                font-weight: 800;
                font-size: 1rem;
                color: var(--text-main);
            }
            .sub {
                font-size: 0.75rem;
                color: var(--text-muted);
            }
            .check-mark {
                width: 24px;
                height: 24px;
                border: 2px solid #eee;
                border-radius: 50%;
                margin-left: auto;
                position: relative;
            }
        </style>
    </form>

</div>

<?php
if (is_logged_in()) {
    end_dashboard();
} else {
    include __DIR__ . '/../includes/footer.php';
}
?>
