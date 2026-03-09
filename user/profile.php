
<?php
require_once __DIR__ . '/../includes/init.php';
require_customer();

$pageTitle = "My Profile - GreenCart";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$userId = $_SESSION['user']['id'];

// Fetch user record
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    echo "<div class='card'><p>User not found.</p></div>";
    end_dashboard();
    exit;
}

$message = '';

// Handle POST update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!isset($_POST['csrf_token']) || !csrf_verify($_POST['csrf_token'])) {
        $message = "Invalid request (CSRF).";
    } else {
        $name = clean($_POST['name'] ?? $user['name']);
        $email = clean($_POST['email'] ?? $user['email']);
        $password = $_POST['password'] ?? '';

        // Avatar upload
        $avatarName = $user['avatar'] ?? '';
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploaded = upload_image($_FILES['avatar'], __DIR__ . '/../public/uploads/');
            if ($uploaded) {
                $avatarName = $uploaded;
            } else {
                $message = "Avatar upload failed. Allowed: JPG, PNG.";
            }
        }

        // Update password only if provided (and hash it)
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $upd = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ?, avatar = ? WHERE id = ?");
            $upd->execute([$name, $email, $hashed, $avatarName, $userId]);
        } else {
            $upd = $pdo->prepare("UPDATE users SET name = ?, email = ?, avatar = ? WHERE id = ?");
            $upd->execute([$name, $email, $avatarName, $userId]);
        }

        // Update session values
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['avatar'] = $avatarName;

        set_flash('success', 'Profile updated successfully.');
        redirect('user/profile.php');
    }
}

// Addresses (simple implementation stored in a separate table `user_addresses` if exists)
// Try to fetch addresses if table exists
$addresses = [];
try {
    $addrStmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY id DESC");
    $addrStmt->execute([$userId]);
    $addresses = $addrStmt->fetchAll();
} catch (Exception $e) {
    // ignore if table not present
    $addresses = [];
}
?>

<h1 class="dashboard-header">My Profile</h1>

<?php if ($flash = get_flash('success')): ?>
    <p class="success-msg"><?= htmlspecialchars($flash) ?></p>
<?php endif; ?>

<?php if ($message): ?>
    <p class="error-msg"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<div class="card">
    <form method="POST" enctype="multipart/form-data" class="profile-form">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <label>Full Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>

        <label>New Password (leave blank to keep existing)</label>
        <input type="password" name="password">

        <label>Avatar</label>
        <?php if (!empty($user['avatar'])): ?>
            <div style="margin-bottom:8px;">
                <img src="<?= base_url('uploads/' . $user['avatar']) ?>" style="width:120px; border-radius:6px;">
            </div>
        <?php endif; ?>
        <input type="file" name="avatar" accept="image/*">

        <button type="submit" class="btn-primary">Save Profile</button>
    </form>
</div>

<!-- Addresses block -->
<div class="card" style="margin-top:20px;">
    <h3>My Addresses</h3>

    <?php if ($addresses): ?>
        <table style="width:100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th>Label</th>
                    <th>Address</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($addresses as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['label'] ?? 'Home') ?></td>
                        <td><?= nl2br(htmlspecialchars($a['address'])) ?></td>
                        <td>
                            <a href="profile_address_edit.php?id=<?= $a['id'] ?>" class="action-btn">Edit</a>
                            <a href="profile_address_delete.php?id=<?= $a['id'] ?>" class="action-btn red"
                               onclick="return confirm('Delete address?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No saved addresses.</p>
    <?php endif; ?>

    <a href="profile_address_add.php" class="btn-primary" style="display:inline-block; margin-top:12px;">
        + Add New Address
    </a>
</div>

<?php
end_dashboard();
