<?php
require_once __DIR__ . '/../includes/init.php';
require_seller();

$pageTitle = "Seller Profile - GreenCart";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$sellerUserId = $_SESSION['user']['id'];

// Fetch seller record and user record
$stmt = $pdo->prepare("
    SELECT s.*, u.name AS user_name, u.email, u.avatar
    FROM sellers s
    LEFT JOIN users u ON s.user_id = u.id
    WHERE s.user_id = ?
");
$stmt->execute([$sellerUserId]);
$record = $stmt->fetch();

if (!$record) {
    echo "<div class='card'><p>Your seller account is not configured. Contact admin.</p></div>";
    end_dashboard();
    exit;
}

$message = "";

// Handle POST update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!isset($_POST['csrf_token']) || !csrf_verify($_POST['csrf_token'])) {
        $message = "Invalid request (CSRF).";
    } else {
        $business_name = clean($_POST['business_name'] ?? $record['business_name']);
        $bank_account  = clean($_POST['bank_account'] ?? $record['bank_account']);

        // Handle avatar upload (optional)
        $avatarName = $record['avatar'] ?? '';

        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploaded = upload_image($_FILES['avatar'], __DIR__ . '/../public/uploads/');
            if ($uploaded) {
                $avatarName = $uploaded;
            } else {
                // upload failed — keep old avatar and show message
                $message = "Avatar upload failed. Allowed: JPG, PNG. Changes saved except avatar.";
            }
        }

        // Update sellers table
        $upd = $pdo->prepare("UPDATE sellers SET business_name = ?, bank_account = ? WHERE user_id = ?");
        $upd->execute([$business_name, $bank_account, $sellerUserId]);

        // Update users table (avatar)
        $upd2 = $pdo->prepare("UPDATE users SET avatar = ?, name = ? WHERE id = ?");
        $upd2->execute([$avatarName, $_POST['contact_name'] ?? $record['user_name'], $sellerUserId]);

        set_flash('success', 'Profile updated successfully.');
        redirect('seller/profile.php');
    }
}

// Refresh record (in case)
$stmt->execute([$sellerUserId]);
$record = $stmt->fetch();
?>

<h1 class="dashboard-header">Seller Profile</h1>

<?php if ($flash = get_flash('success')): ?>
    <p class="success-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>

<?php if ($message): ?>
    <p class="error-msg"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<div class="profile-layout-grid" style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px; align-items: start;">
    
    <!-- Left Column: Avatar & Quick Info -->
    <div class="card" style="text-align: center; padding: 40px 20px;">
        <div class="profile-avatar-wrapper" style="position: relative; width: 150px; height: 150px; margin: 0 auto 20px;">
            <?php 
                $avatar = !empty($record['avatar']) ? base_url('public/uploads/' . $record['avatar']) : 'https://ui-avatars.com/api/?name='.urlencode($record['user_name']).'&size=150&background=random';
            ?>
            <img src="<?= $avatar ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%; border: 4px solid var(--primary-light); box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
        </div>
        <h3 style="margin-bottom: 5px;"><?= htmlspecialchars($record['user_name']) ?></h3>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 20px;"><?= htmlspecialchars($record['business_name']) ?></p>
        <span class="badge success" style="padding: 5px 15px; border-radius: 100px;">Verified Seller</span>
    </div>

    <!-- Right Column: Form -->
    <div class="card" style="padding: 40px;">
        <form method="POST" enctype="multipart/form-data" class="profile-form-premium">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

            <div class="form-row">
                <div class="form-group flex-1">
                    <label>Contact Name</label>
                    <input type="text" name="contact_name" value="<?= htmlspecialchars($record['user_name'] ?? '') ?>" placeholder="Your personal name" required>
                </div>
                <div class="form-group flex-1">
                    <label>Business Name</label>
                    <input type="text" name="business_name" value="<?= htmlspecialchars($record['business_name'] ?? '') ?>" placeholder="e.g. EcoCraft Store" required>
                </div>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" value="<?= htmlspecialchars($record['email'] ?? '') ?>" readonly style="background: #f5f5f5; cursor: not-allowed;">
                <small style="color: var(--text-muted);">Email cannot be changed from the portal.</small>
            </div>

            <div class="form-group">
                <label>Bank Account / UPI / Payment Details</label>
                <textarea name="bank_account" rows="2" placeholder="UPI ID or Bank Details for receiving payments"><?= htmlspecialchars($record['bank_account'] ?? '') ?></textarea>
            </div>


            <div style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 25px;">
                <button type="submit" class="btn-primary" style="width: auto; padding: 0 40px; height: 50px;">
                    Update Profile
                </button>
            </div>
        </form>
    </div>
</div>

<?php
end_dashboard();
