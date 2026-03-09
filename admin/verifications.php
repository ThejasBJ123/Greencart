<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

$pageTitle = "Pending Verifications - GreenCart";

// Handle Action
if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE orders SET payment_status='paid' WHERE id=?");
        $stmt->execute([$id]);
        
        // Also record commission if not already recorded
        // (Assuming you have a commission logic, if not we'll just verify)
        set_flash('success', "Payment for Order #$id approved.");
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE orders SET transaction_id=NULL WHERE id=?");
        $stmt->execute([$id]);
        set_flash('error', "Proof for Order #$id rejected. Reset to pending.");
    }
    redirect('admin/verifications.php');
}

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$verifications = $pdo->query("
    SELECT o.*, u.name AS customer_name, u.email AS customer_email
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.transaction_id IS NOT NULL AND o.payment_status = 'pending'
    ORDER BY o.id ASC
")->fetchAll();
?>

<h1 class="dashboard-header">
    Payment Verifications
    <span style="font-size: 0.9rem; font-weight: 500; color: var(--text-muted);">Approve or reject submitted payment proofs</span>
</h1>

<?php if ($flash = get_flash('success')): ?>
    <p class="success-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>
<?php if ($flash = get_flash('error')): ?>
    <p class="error-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>

<div class="table-box">
    <div style="padding: 20px; border-bottom: 2px solid #f8fafc; display: flex; justify-content: space-between; align-items: center; background: white; border-radius: 12px 12px 0 0;">
        <h3 style="margin:0; font-weight: 800;">Pending Proofs</h3>
        <span class="badge warning" style="background: #fff3e0; color: #ef6c00; font-weight: 800;"><?= count($verifications) ?> Awaiting Review</span>
    </div>

    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Total Amount</th>
                <th>Submitted Proof (TXN ID)</th>
                <th>Placed On</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($verifications): ?>
                <?php foreach ($verifications as $v): ?>
                    <tr>
                        <td style="font-weight: 700;">#<?= $v['id'] ?></td>
                        <td>
                            <div style="font-weight: 600;"><?= htmlspecialchars($v['customer_name']) ?></div>
                            <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($v['customer_email']) ?></div>
                        </td>
                        <td style="font-weight: 800; color: var(--primary-color);">₹<?= number_format($v['total_amount'], 2) ?></td>
                        <td>
                            <div style="background: #f5f5f5; padding: 10px; border-radius: 8px; border: 1px dashed #ccc; display: inline-block;">
                                <code style="font-size: 1rem; color: #333; font-weight: 700;"><?= htmlspecialchars($v['transaction_id']) ?></code>
                            </div>
                        </td>
                        <td><?= date('M d, Y', strtotime($v['created_at'])) ?></td>
                        <td style="text-align: right;">
                            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                                <a href="?action=approve&id=<?= $v['id'] ?>" class="action-btn-success" style="padding: 8px 16px; border-radius: 8px; font-weight: 700; text-decoration: none; display: flex; align-items: center; gap: 6px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    Approve
                                </a>
                                <a href="?action=reject&id=<?= $v['id'] ?>" class="action-btn-danger" onclick="return confirm('Reject this proof? The user will have to submit again.')" style="padding: 8px 16px; border-radius: 8px; font-weight: 700; text-decoration: none; display: flex; align-items: center; gap: 6px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                    Reject
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 80px; opacity: 0.6;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 20px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        <h3 style="margin:0; font-size: 1.5rem;">All payments verified!</h3>
                        <p>No pending proofs awaiting review.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
end_dashboard();
?>
