<?php
require_once __DIR__ . '/../includes/init.php';
require_customer();

if (!isset($_GET['id'])) {
    redirect('user/reviews.php');
}

$reviewId = intval($_GET['id']);
$userId   = $_SESSION['user']['id'];

$pageTitle = "Edit Review - GreenCart";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

// Fetch review
$stmt = $pdo->prepare("
    SELECT r.*, p.name AS product_name, p.image
    FROM reviews r
    LEFT JOIN products p ON r.product_id = p.id
    WHERE r.id = ? AND r.user_id = ?
");
$stmt->execute([$reviewId, $userId]);
$review = $stmt->fetch();

if (!$review) {
    echo "<div class='card'><p>Review not found.</p></div>";
    end_dashboard();
    exit;
}

$message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF
    if (!isset($_POST['csrf_token']) || !csrf_verify($_POST['csrf_token'])) {
        $message = "Invalid request (CSRF).";
    } else {
        $rating  = intval($_POST['rating']);
        $comment = clean($_POST['comment']);

        if ($rating < 1 || $rating > 5 || empty($comment)) {
            $message = "Please fill all fields correctly.";
        } else {
            $upd = $pdo->prepare("
                UPDATE reviews 
                SET rating = ?, comment = ?
                WHERE id = ? AND user_id = ?
            ");
            $upd->execute([$rating, $comment, $reviewId, $userId]);

            set_flash('success', 'Review updated successfully.');
            redirect('user/reviews.php');
        }
    }
}
?>

<h1 class="dashboard-header">Edit Your Review</h1>

<?php if ($message): ?>
    <p class="error-msg"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<div class="card">
    <form method="POST" class="profile-form">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <p><strong>Product:</strong> <?= htmlspecialchars($review['product_name']) ?></p>
        <img src="<?= base_url('uploads/' . $review['image']) ?>" style="width:120px; border-radius:6px; margin-bottom:10px;">

        <label>Your Rating</label>
        <select name="rating" required>
            <?php for ($r = 1; $r <= 5; $r++): ?>
                <option value="<?= $r ?>" <?= $review['rating'] == $r ? 'selected' : '' ?>>
                    <?= $r ?>/5
                </option>
            <?php endfor; ?>
        </select>

        <label>Your Review</label>
        <textarea name="comment" rows="5" required><?= htmlspecialchars($review['comment']) ?></textarea>

        <button type="submit" class="btn-primary">Update Review</button>
        <a href="reviews.php" class="action-btn" style="margin-left:10px;">Cancel</a>
    </form>
</div>

<?php end_dashboard(); ?>
