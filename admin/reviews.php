
<?php
require_once __DIR__ . '/../includes/init.php';
require_admin(); // only admin

$pageTitle = "Manage Reviews - GreenCart";

include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

// Block / Approve review
if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'block') {
        $pdo->prepare("UPDATE reviews SET status='blocked' WHERE id=?")->execute([$id]);
    } elseif ($action === 'approve') {
        $pdo->prepare("UPDATE reviews SET status='active' WHERE id=?")->execute([$id]);
    }

    redirect('admin/reviews.php');
}

// Fetch all reviews
$reviews = $pdo->query("
    SELECT r.*, u.name AS user_name, p.name AS product_name
    FROM reviews r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN products p ON r.product_id = p.id
    ORDER BY r.id DESC
")->fetchAll();
?>

<h1 class="dashboard-header">Reviews Management</h1>

<div class="table-box">
    <table>
        <thead>
            <tr>
                <th>Review ID</th>
                <th>User</th>
                <th>Product</th>
                <th>Rating</th>
                <th>Comment</th>
                <th>Status</th>
                <th>Posted</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($reviews): ?>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td>#<?= $r['id'] ?></td>
                    <td><?= htmlspecialchars($r['user_name']) ?></td>
                    <td><?= htmlspecialchars($r['product_name']) ?></td>
                    <td><?= $r['rating'] ?>/5</td>
                    <td><?= htmlspecialchars($r['comment']) ?></td>

                    <td>
                        <span class="badge <?= strtolower($r['status']) ?>">
                            <?= ucfirst($r['status']) ?>
                        </span>
                    </td>

                    <td><?= $r['created_at'] ?></td>

                    <td>
                        <?php if ($r['status'] === 'active'): ?>
                            <a href="?action=block&id=<?= $r['id'] ?>" class="action-btn red">Block</a>
                        <?php else: ?>
                            <a href="?action=approve&id=<?= $r['id'] ?>" class="action-btn">Approve</a>
                        <?php endif; ?>
                    </td>

                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="8">No reviews found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
end_dashboard();
