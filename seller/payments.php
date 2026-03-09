<?php
require_once __DIR__ . '/../includes/init.php';
require_seller();

$pageTitle = "Payment & Earnings - GreenCart";

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$sellerUserId = $_SESSION['user']['id'];
$stmt = $pdo->prepare("SELECT id FROM sellers WHERE user_id = ?");
$stmt->execute([$sellerUserId]);
$sellerId = $stmt->fetchColumn();

// 1. Fetch Verified Earnings (Delivered/Completed AND Paid)
$verifiedStmt = $pdo->prepare("
    SELECT oi.*, o.created_at, p.name as product_name, o.id as order_id
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE p.seller_id = ? AND o.payment_status = 'paid' AND o.order_status IN ('delivered', 'completed')
    ORDER BY o.created_at DESC
");
$verifiedStmt->execute([$sellerId]);
$verifiedPayments = $verifiedStmt->fetchAll();

// 2. Fetch Awaiting Admin Verification (Transaction ID submitted but Payment Status Pending)
$awaitingStmt = $pdo->prepare("
    SELECT oi.*, o.transaction_id, o.created_at, p.name as product_name, o.id as order_id
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE p.seller_id = ? AND o.payment_status = 'pending' AND o.transaction_id IS NOT NULL
    ORDER BY o.created_at DESC
");
$awaitingStmt->execute([$sellerId]);
$awaitingPayments = $awaitingStmt->fetchAll();

// 3. Fetch Expected Earnings (Not yet paid OR not yet delivered)
$expectedStmt = $pdo->prepare("
    SELECT oi.*, o.payment_status, o.order_status, o.created_at, p.name as product_name, o.id as order_id
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE p.seller_id = ? AND (o.payment_status = 'pending' AND o.transaction_id IS NULL)
    ORDER BY o.created_at DESC
");
$expectedStmt->execute([$sellerId]);
$expectedPayments = $expectedStmt->fetchAll();

$totalVerified = array_sum(array_map(fn($p) => $p['price'] * $p['quantity'], $verifiedPayments));
$totalAwaiting = array_sum(array_map(fn($p) => $p['price'] * $p['quantity'], $awaitingPayments));
?>

<h1 class="dashboard-header">
    Finance & Earnings
    <span style="font-size: 0.9rem; font-weight: 500; color: var(--text-muted);">Manage your sales revenue and verification status</span>
</h1>

<div class="cards" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
    <div class="card" style="border-left: 5px solid var(--primary-color);">
        <h4 style="margin:0; color:var(--text-muted); font-size: 0.85rem; text-transform: uppercase;">Verified Balance</h4>
        <div class="value" style="color: var(--primary-color); font-size: 2rem; margin-top: 10px;">₹<?= number_format($totalVerified, 2) ?></div>
        <p style="margin: 5px 0 0; font-size: 0.8rem; color: #666;">Ready for payout</p>
    </div>
    <div class="card" style="border-left: 5px solid #2196f3;">
        <h4 style="margin:0; color:var(--text-muted); font-size: 0.85rem; text-transform: uppercase;">Under Verification</h4>
        <div class="value" style="color: #1976d2; font-size: 2rem; margin-top: 10px;">₹<?= number_format($totalAwaiting, 2) ?></div>
        <p style="margin: 5px 0 0; font-size: 0.8rem; color: #666;">Awaiting Admin approval</p>
    </div>
    <div class="card" style="border-left: 5px solid #ffa000;">
        <h4 style="margin:0; color:var(--text-muted); font-size: 0.85rem; text-transform: uppercase;">Pending Sales</h4>
        <div class="value" style="color: #f57c00; font-size: 2rem; margin-top: 10px;">
            <?= count($expectedPayments) ?> <span style="font-size: 1rem; font-weight: 500;">Orders</span>
        </div>
        <p style="margin: 5px 0 0; font-size: 0.8rem; color: #666;">Payment not yet initiated</p>
    </div>
</div>

<div class="table-box" style="margin-top: 40px;">
    <div style="padding: 20px; border-bottom: 2px solid #f8fafc; display: flex; justify-content: space-between; align-items: center; background: white; border-radius: 12px 12px 0 0;">
        <h3 style="margin:0; font-weight: 800;">Verification History</h3>
        <div style="display:flex; gap: 10px;">
            <span class="badge success" style="font-size: 0.75rem;">Verified: <?= count($verifiedPayments) ?></span>
            <span class="badge warning" style="font-size: 0.75rem; background: #e3f2fd; color: #1565c0;">Pending: <?= count($awaitingPayments) ?></span>
        </div>
    </div>

    <table style="background: white;">
        <thead>
            <tr>
                <th>Order</th>
                <th>Product</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Proof / Transaction</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <!-- Awaiting Verification -->
            <?php foreach ($awaitingPayments as $pay): ?>
                <tr style="background: #f0f9ff;">
                    <td style="font-weight: 700;">#<?= $pay['order_id'] ?></td>
                    <td><?= htmlspecialchars($pay['product_name']) ?></td>
                    <td style="font-weight: 800; color: var(--primary-dark);">₹<?= number_format($pay['price'] * $pay['quantity'], 2) ?></td>
                    <td>
                        <span class="badge" style="background: #e3f2fd; color: #1565c0; font-weight: 800; font-size: 0.7rem; border: 1px solid rgba(21, 101, 192, 0.2);">
                            Verifying
                        </span>
                    </td>
                    <td>
                        <code style="background: white; padding: 4px 8px; border-radius: 4px; border: 1px solid #1565c0; color: #1565c0; font-size: 0.8rem;">
                            <?= htmlspecialchars($pay['transaction_id']) ?>
                        </code>
                    </td>
                    <td style="font-size: 0.85rem; color: #666;"><?= date('M d, Y', strtotime($pay['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>

            <!-- Verified Payments -->
            <?php foreach ($verifiedPayments as $pay): ?>
                <tr>
                    <td style="font-weight: 600; color: var(--text-muted);">#<?= $pay['order_id'] ?></td>
                    <td><?= htmlspecialchars($pay['product_name']) ?></td>
                    <td style="font-weight: 700;">₹<?= number_format($pay['price'] * $pay['quantity'], 2) ?></td>
                    <td>
                        <span class="badge success" style="font-size: 0.7rem; font-weight: 800;">
                            Verified Paid
                        </span>
                    </td>
                    <td style="color: #2e7d32; font-size: 0.8rem; font-weight: 600;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Funds Released
                    </td>
                    <td style="font-size: 0.85rem; color: #666;"><?= date('M d, Y', strtotime($pay['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$verifiedPayments && !$awaitingPayments): ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding: 60px; color: var(--text-muted); opacity: 0.6;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 15px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                        <p style="margin:0; font-size: 1.1rem; font-weight: 600;">No payment activity to display.</p>
                        <p style="margin-top: 5px; font-size: 0.9rem;">Complete deliveries to see your verified earnings here.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
end_dashboard();
?>
