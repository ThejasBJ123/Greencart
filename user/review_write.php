<?php
require_once __DIR__ . '/../includes/init.php';
require_customer();

$pageTitle = "Write Review - GreenCart";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$userId = $_SESSION['user']['id'];
$message = "";

// Fetch list of products customer has purchased
$products = $pdo->prepare("
    SELECT DISTINCT p.id, p.name, p.image
    FROM order_items oi
    LEFT JOIN orders o ON oi.order_id = o.id
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE o.user_id = ?
");
$products->execute([$userId]);
$products = $products->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF Check
    if (!isset($_POST['csrf_token']) || !csrf_verify($_POST['csrf_token'])) {
        $message = "Invalid request (CSRF).";
    } else {
        $product_id = intval($_POST['product_id']);
        $rating     = intval($_POST['rating']);
        $comment    = clean($_POST['comment'] ?? '');

        if ($product_id <= 0 || $rating < 1 || $rating > 5 || empty($comment)) {
            $message = "Please fill all fields properly.";
        } else {
            // Insert review
            $stmt = $pdo->prepare("
                INSERT INTO reviews (user_id, product_id, rating, comment, status)
                VALUES (?, ?, ?, ?, 'active')
            ");
            $stmt->execute([$userId, $product_id, $rating, $comment]);

            set_flash('success', 'Review submitted successfully.');
            redirect('user/reviews.php');
        }
    }
}
?>

<h1 class="dashboard-header">Write a Review</h1>

<?php if ($message): ?>
    <p class="error-msg"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<div class="card">
    <p style="color:#666; margin-bottom:20px; font-size:14px;">
        <strong>Share your experience:</strong> Help other customers by leaving an honest review about products you've purchased. Your feedback is valuable!
    </p>

    <form method="POST" class="profile-form" id="reviewForm">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <!-- Select Product -->
        <div style="margin-bottom:20px;">
            <label for="product_id" style="font-weight:bold;">1. Select Product</label>
            <p style="color:#888; font-size:13px; margin:5px 0 10px 0;">
                Choose the product from your purchase history that you want to review.
            </p>
            <select name="product_id" id="product_id" required onchange="updateProductPreview()">
                <option disabled selected value="">-- Select product you purchased --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>" data-image="<?= htmlspecialchars($p['image']) ?>" data-name="<?= htmlspecialchars($p['name']) ?>">
                        <?= htmlspecialchars($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <!-- Product Preview -->
            <div id="productPreview" style="display:none; margin-top:12px; padding:10px; background:#f9f9f9; border-radius:6px; border:1px solid #e0e0e0;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <img id="previewImage" src="" alt="" style="width:70px; height:70px; object-fit:cover; border-radius:6px;">
                    <div>
                        <strong id="previewName"></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rating -->
        <div style="margin-bottom:20px;">
            <label for="rating" style="font-weight:bold;">2. Your Rating</label>
            <p style="color:#888; font-size:13px; margin:5px 0 10px 0;">
                Rate your experience from 1 star (poor) to 5 stars (excellent).
            </p>
            <div style="display:flex; gap:10px; align-items:center;">
                <select name="rating" id="rating" required onchange="updateRatingDisplay()">
                    <option value="">-- Select Rating --</option>
                    <?php for ($r = 1; $r <= 5; $r++): ?>
                        <option value="<?= $r ?>"><?= $r ?>/5 Star<?= $r > 1 ? 's' : '' ?></option>
                    <?php endfor; ?>
                </select>
                <span id="ratingText" style="color:#666; font-size:14px;"></span>
            </div>
        </div>

        <!-- Comment / Review Text -->
        <div style="margin-bottom:20px;">
            <label for="comment" style="font-weight:bold;">3. Your Review</label>
            <p style="color:#888; font-size:13px; margin:5px 0 10px 0;">
                Share your thoughts, experience, and any recommendations. Minimum 10 characters.
            </p>
            <textarea name="comment" id="comment" rows="6" placeholder="Describe your experience with this product..." required style="font-family: Arial, sans-serif;"></textarea>
            <p style="color:#999; font-size:12px; margin:5px 0 0 0;">
                <span id="charCount">0</span> characters
            </p>
        </div>

        <!-- Buttons -->
        <div style="display:flex; gap:10px; margin-top:25px;">
            <button type="submit" class="btn-primary">Submit Review</button>
            <a href="reviews.php" class="action-btn" style="padding:10px 15px; text-decoration:none; display:inline-block;">Back</a>
        </div>
    </form>
</div>

<script>
function updateProductPreview() {
    const select = document.getElementById('product_id');
    const preview = document.getElementById('productPreview');
    const selectedOption = select.options[select.selectedIndex];

    if (selectedOption.value) {
        document.getElementById('previewImage').src = '../public/uploads/' + selectedOption.getAttribute('data-image');
        document.getElementById('previewName').textContent = selectedOption.getAttribute('data-name');
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
}

function updateRatingDisplay() {
    const rating = document.getElementById('rating').value;
    const ratingText = document.getElementById('ratingText');
    const descriptions = ['', 'Poor', 'Fair', 'Good', 'Very Good', 'Excellent'];
    ratingText.textContent = rating ? descriptions[rating] : '';
}

document.getElementById('comment').addEventListener('input', function() {
    document.getElementById('charCount').textContent = this.value.length;
});
</script>

<?php end_dashboard(); ?>
