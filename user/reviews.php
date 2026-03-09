
<?php
require_once __DIR__ . '/../includes/init.php';
require_customer();

$pageTitle = "My Reviews - GreenCart";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$userId = $_SESSION['user']['id'];

// ===============================
// DELETE (ARCHIVE) REVIEW
// ===============================
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    try {
        $pdo->beginTransaction();

        // Fetch review with product snapshot
        $rv = $pdo->prepare("SELECT r.*, p.name AS product_name, p.image FROM reviews r LEFT JOIN products p ON r.product_id = p.id WHERE r.id = ? AND r.user_id = ?");
        $rv->execute([$id, $userId]);
        $reviewRow = $rv->fetch();

        if ($reviewRow) {
            // Ensure deleted_reviews table exists
            $pdo->exec("CREATE TABLE IF NOT EXISTS deleted_reviews (
                id INT AUTO_INCREMENT PRIMARY KEY,
                original_review_id INT,
                user_id INT,
                product_id INT,
                product_name VARCHAR(255),
                image VARCHAR(255),
                rating INT,
                comment TEXT,
                status VARCHAR(50),
                created_at DATETIME,
                deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $ins = $pdo->prepare("INSERT INTO deleted_reviews (original_review_id, user_id, product_id, product_name, image, rating, comment, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->execute([
                $reviewRow['id'],
                $userId,
                $reviewRow['product_id'] ?? 0,
                $reviewRow['product_name'] ?? '',
                $reviewRow['image'] ?? '',
                $reviewRow['rating'] ?? 0,
                $reviewRow['comment'] ?? '',
                $reviewRow['status'] ?? '',
                $reviewRow['created_at'] ?? null
            ]);
        }

        // Delete original
        $del = $pdo->prepare("DELETE FROM reviews WHERE id = ? AND user_id = ?");
        $del->execute([$id, $userId]);

        $pdo->commit();
        set_flash('success', 'Review deleted and archived successfully.');
        redirect('user/reviews.php');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Unable to delete review: ' . $e->getMessage());
        redirect('user/reviews.php');
    }
}

// ===============================
// FETCH ALL USER REVIEWS
// ===============================
$reviews = $pdo->prepare("
    SELECT r.*, p.name AS product_name, p.image
    FROM reviews r
    LEFT JOIN products p ON r.product_id = p.id
    WHERE r.user_id = ?
    ORDER BY r.id DESC
");
$reviews->execute([$userId]);
$reviews = $reviews->fetchAll();

// Handle restore of archived review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'restore') {
    $deletedId = intval($_POST['deleted_id']);
    try {
        $pdo->beginTransaction();

        $dq = $pdo->prepare("SELECT * FROM deleted_reviews WHERE id = ? AND user_id = ?");
        $dq->execute([$deletedId, $userId]);
        $drow = $dq->fetch();

        if (!$drow) {
            throw new Exception('Deleted review not found.');
        }

        // Re-insert into reviews
        $ins = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, comment, status, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->execute([
            $userId,
            $drow['product_id'] ?? 0,
            $drow['rating'] ?? 0,
            $drow['comment'] ?? '',
            $drow['status'] ?? 'active',
            $drow['created_at'] ?? date('Y-m-d H:i:s')
        ]);

        // Remove from deleted_reviews
        $pdo->prepare("DELETE FROM deleted_reviews WHERE id = ?")->execute([$deletedId]);

        $pdo->commit();
        set_flash('success', 'Review restored successfully.');
        redirect('user/reviews.php');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Unable to restore review: ' . $e->getMessage());
        redirect('user/reviews.php');
    }
}
?>

<h1 class="dashboard-header">My Reviews</h1>

<?php if ($flash = get_flash('success')): ?>
    <p class="success-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>

<div class="table-box">
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Rating</th>
                <th>Comment</th>
                <th>Status</th>
                <th>Posted On</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($reviews): ?>
            <?php foreach ($reviews as $rev): ?>
            <tr>
                <td style="display:flex; align-items:center; gap:10px;">
                    <img src="<?= base_url('uploads/' . $rev['image']) ?>" style="width:60px; border-radius:6px;">
                    <?= htmlspecialchars($rev['product_name']) ?>
                </td>

                <td><?= $rev['rating'] ?>/5</td>
                <td><?= htmlspecialchars($rev['comment']) ?></td>

                <td>
                    <span class="badge <?= strtolower($rev['status']) ?>">
                        <?= ucfirst($rev['status']) ?>
                    </span>
                </td>

                <td><?= $rev['created_at'] ?></td>

                <td>
                    <a href="review_edit.php?id=<?= $rev['id'] ?>" class="action-btn">Edit</a>
                    <a href="reviews.php?delete=<?= $rev['id'] ?>"
                       class="action-btn red"
                       onclick="return confirm('Delete this review?');">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>

        <?php else: ?>
            <tr><td colspan="6">You have not written any reviews yet.</td></tr>
        <?php endif; ?>
        </tbody>

    </table>
</div>

<a href="review_write.php" class="btn-primary" style="margin-top:20px; display:inline-block;">
    + Write New Review
</a>


<?php
// ===============================
// FETCH DELETED REVIEWS (archived)
// ===============================
$deleted = [];
try {
    $dq = $pdo->prepare("SELECT * FROM deleted_reviews WHERE user_id = ? ORDER BY deleted_at DESC LIMIT 10");
    $dq->execute([$userId]);
    $deleted = $dq->fetchAll();
} catch (Exception $e) {
    $deleted = [];
}

if ($deleted): ?>

    <h2 class="dashboard-subheader" style="margin-top:30px;">Deleted Reviews</h2>

    <div class="table-box">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Deleted At</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($deleted as $d): ?>
                <tr>
                    <td style="display:flex; align-items:center; gap:10px;">
                        <?php if (!empty($d['image']) && file_exists(__DIR__ . '/../public/uploads/' . $d['image'])): ?>
                            <img src="<?= base_url('uploads/' . $d['image']) ?>" style="width:60px; border-radius:6px;">
                        <?php else: ?>
                            <div style="width:60px; height:60px; background:#f0f0f0; display:flex; align-items:center; justify-content:center; border-radius:6px;">No Image</div>
                        <?php endif; ?>
                        <?= htmlspecialchars($d['product_name']) ?>
                    </td>

                    <td><?= intval($d['rating']) ?>/5</td>
                    <td><?= htmlspecialchars($d['comment']) ?></td>
                    <td><?= htmlspecialchars($d['deleted_at']) ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="restore">
                            <input type="hidden" name="deleted_id" value="<?= intval($d['id']) ?>">
                            <button type="submit" class="action-btn">Restore</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php
end_dashboard();
