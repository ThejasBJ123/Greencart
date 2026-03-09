
<?php
require_once __DIR__ . '/../includes/init.php';
require_admin(); // only admin

$pageTitle = "Manage Sellers - GreenCart";

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

// Handle status update (approve/block)
if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'approve') {
        $pdo->prepare("UPDATE sellers SET status='active' WHERE id=?")->execute([$id]);
    } elseif ($action === 'block') {
        $pdo->prepare("UPDATE sellers SET status='blocked' WHERE id=?")->execute([$id]);
    }

    redirect('admin/sellers.php');
}

// Fetch all sellers
$sellers = $pdo->query("
    SELECT s.*, u.name AS user_name, u.email 
    FROM sellers s
    LEFT JOIN users u ON s.user_id = u.id
    ORDER BY s.id DESC
")->fetchAll();
?>

<h1 class="dashboard-header">Sellers Management</h1>

<div class="table-box">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Seller Name</th>
                <th>Email</th>
                <th>Business Name</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($sellers): ?>
            <?php foreach ($sellers as $s): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= htmlspecialchars($s['user_name']) ?></td>
                    <td><?= htmlspecialchars($s['email']) ?></td>
                    <td><?= htmlspecialchars($s['business_name']) ?></td>

                    <td>
                        <span class="badge <?= strtolower($s['status']) ?>">
                            <?= ucfirst($s['status']) ?>
                        </span>
                    </td>

                    <td>
                        <?php if ($s['status'] !== 'active'): ?>
                            <a href="?action=approve&id=<?= $s['id'] ?>" class="action-btn">Approve</a>
                        <?php endif; ?>

                        <?php if ($s['status'] !== 'blocked'): ?>
                            <a href="?action=block&id=<?= $s['id'] ?>" class="action-btn red">Block</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

        <?php else: ?>
            <tr><td colspan="6">No sellers found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
end_dashboard();
