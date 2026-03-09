
<?php
require_once __DIR__ . '/../includes/init.php';
require_seller(); // Only sellers allowed

$pageTitle = "Add / Edit Product - GreenCart";
include __DIR__ . '/../templates/layouts/dashboard-layout.php';
start_dashboard();

$sellerId = 0;
if (is_seller()) {
    $stmt = $pdo->prepare("SELECT id FROM sellers WHERE user_id = ?");
    $stmt->execute([$_SESSION['user']['id']]);
    $sellerId = $stmt->fetchColumn();
}

$allSellers = [];
if (is_admin()) {
    $allSellers = $pdo->query("SELECT id, business_name FROM sellers ORDER BY business_name")->fetchAll();
}

if (!is_admin() && !$sellerId) {
    echo "<div class=\"error-msg\">Seller profile not found. Please create a seller profile first.</div>";
    end_dashboard();
    exit;
}

// Load categories for select
$cats = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();

// Edit mode
$editing = false;
$product = null;
if (!empty($_GET['edit'])) {
    $pid = (int) $_GET['edit'];
    if (is_admin()) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$pid]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
        $stmt->execute([$pid, $sellerId]);
    }
    $product = $stmt->fetch();
    if ($product) {
        $editing = true;
        // For admin editing, we need to know WHICH seller this belongs to
        if (is_admin()) $sellerId = $product['seller_id'];
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!isset($_POST['csrf']) || !csrf_verify($_POST['csrf'])) {
        $errors[] = 'Invalid CSRF token.';
    }

    $name = clean($_POST['name'] ?? '');
    $description = clean($_POST['description'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $price = (float) ($_POST['price'] ?? 0);
    $stock = (int) ($_POST['stock'] ?? 0);
    $quantity_unit = clean($_POST['quantity'] ?? '');
    $status = in_array($_POST['status'] ?? 'active', ['active','inactive','deleted']) ? $_POST['status'] : 'active';
    
    // Determine which seller this product belongs to
    $targetSellerId = is_admin() ? intval($_POST['seller_id'] ?? $product['seller_id'] ?? 0) : $sellerId;

    if (!$name) $errors[] = 'Product name is required.';
    if ($category_id <= 0) $errors[] = 'Please select a category.';

    // Handle image upload (optional)
    $imageName = $product['image'] ?? null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploaded = upload_image($_FILES['image'], __DIR__ . '/../public/uploads/');
        if ($uploaded === false) {
            $errors[] = 'Image upload failed or invalid image type (allowed: jpeg, jpg, png).';
        } else {
            $imageName = $uploaded;
        }
    }

    if (empty($errors)) {
        $slug = slugify($name);
        try {
            if ($editing && $product) {
                $stmt = $pdo->prepare("UPDATE products SET seller_id = ?, category_id = ?, name = ?, slug = ?, description = ?, price = ?, stock = ?, quantity = ?, image = ?, status = ? WHERE id = ?");
                $stmt->execute([$targetSellerId, $category_id, $name, $slug, $description, $price, $stock, $quantity_unit, $imageName, $status, $product['id']]);
                set_flash('success', 'Product updated successfully.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO products (seller_id, category_id, name, slug, description, price, stock, quantity, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$targetSellerId, $category_id, $name, $slug, $description, $price, $stock, $quantity_unit, $imageName, $status]);
                set_flash('success', 'Product added successfully.');
            }
            // Redirect back to products list
            header('Location: products.php');
            exit;
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<h1 class="dashboard-header"><?= $editing ? 'Edit Product' : 'Add New Product' ?></h1>

<?php if ($errors): ?>
    <div class="error-box">
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($msg = get_flash('success')): ?>
    <div class="success-box"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="form-box">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

    <?php if (is_admin()): ?>
    <div class="form-group">
        <label>Assigned Seller</label>
        <select name="seller_id" required>
            <option value="">-- Select Store/Seller --</option>
            <?php foreach ($allSellers as $s): ?>
                <option value="<?= $s['id'] ?>" <?= (isset($product['seller_id']) && $product['seller_id'] == $s['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['business_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>

    <div class="form-group">
        <label>Product Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($product['name'] ?? '') ?>" placeholder="e.g. Organic Bamboo Straws" required>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Category</label>
            <select name="category_id" required>
                <option value="">-- Select --</option>
                <?php foreach ($cats as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (isset($product['category_id']) && $product['category_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status">
                <option value="active" <?= ($product['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= ($product['status'] ?? 'inactive') == 'inactive' && isset($product['status']) ? 'selected' : '' ?>>Inactive</option>
                <option value="deleted" <?= ($product['status'] ?? 'deleted') == 'deleted' && isset($product['status']) ? 'selected' : '' ?>>Deleted</option>
            </select>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Price (₹)</label>
            <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($product['price'] ?? '') ?>" placeholder="0.00" required>
        </div>
        <div class="form-group">
            <label>Quantity / Unit</label>
            <input type="text" name="quantity" value="<?= htmlspecialchars($product['quantity'] ?? '') ?>" placeholder="e.g. 1 kg, 500 ml, 2 units">
        </div>
        <div class="form-group">
            <label>Current Stock</label>
            <input type="number" name="stock" value="<?= htmlspecialchars($product['stock'] ?? 0) ?>" required>
        </div>
    </div>

    <div class="form-group">
        <label>Description</label>
        <textarea name="description" placeholder="Describe the eco-friendly benefits..."><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
        <label>Product Image</label>
        <?php if (!empty($product['image'])): ?>
            <div style="margin-bottom: 12px;">
                <img src="<?= base_url('public/uploads/' . $product['image']) ?>" style="width:140px; border-radius:12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
            </div>
        <?php endif; ?>
        <input type="file" name="image" accept="image/*" style="cursor: pointer;">
        <small style="color: var(--text-muted); margin-top: 5px;">Upload a high-quality JPEG or PNG image.</small>
    </div>

    <div style="margin-top: 40px; display: flex; gap: 15px; align-items: center;">
        <button type="submit" class="btn-search" style="padding: 0 40px; height: 52px; font-size: 1rem;">
            <?= $editing ? 'Save Changes' : 'Publish Product' ?>
        </button>
        <a href="products.php" style="color: var(--text-muted); font-weight: 600; font-size: 0.95rem; text-decoration: none; border-bottom: 2px solid transparent; transition: all 0.3s ease;" onmouseover="this.style.color='var(--primary-dark)'; this.style.borderColor='var(--primary-light)'" onmouseout="this.style.color='var(--text-muted)'; this.style.borderColor='transparent'">
            Discard and Go Back
        </a>
    </div>
</form>

<?php end_dashboard(); ?>
