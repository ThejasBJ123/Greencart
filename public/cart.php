
<?php
require_once __DIR__ . '/../includes/init.php';

// Initialize cart array if empty
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle actions
$action = $_REQUEST['action'] ?? '';

if ($action === 'add') {
    // FORCE LOGIN
    if (!is_logged_in()) {
        header("Location: login.php?msg=Please login to add items to your cart.");
        exit;
    }

    $id  = intval($_REQUEST['id'] ?? $_POST['product_id'] ?? 0);
    $qty = intval($_POST['quantity'] ?? $_POST['qty'] ?? $_GET['qty'] ?? 1);

    if ($id > 0) {
        // Fetch product
        $stmt = $pdo->prepare("SELECT id, name, price, stock, image FROM products WHERE id = ? AND status='active'");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if ($product) {
            $existingQty = isset($_SESSION['cart'][$id]) ? intval($_SESSION['cart'][$id]['qty']) : 0;
            $desiredQty = max(1, $qty) + $existingQty;

            if ($desiredQty > $product['stock']) {
                $status = "Only {$product['stock']} item(s) available for {$product['name']}.";
                header("Location: product.php?id={$id}&error=" . urlencode($status));
                exit;
            }

            // Add/update cart safely
            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]['qty'] = $existingQty + max(1, $qty);
            } else {
                $_SESSION['cart'][$id] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image'],
                    'qty' => max(1, $qty)
                ];
            }
            header("Location: cart.php?success=1");
            exit;
        }
    }
    header("Location: index.php");
    exit;
}

/* ==========================================
   UPDATE CART
=========================================== */
if ($action === 'update' && isset($_POST['qty'])) {
    foreach ($_POST['qty'] as $id => $quantity) {
        $id = intval($id);
        $quantity = intval($quantity);

        if ($quantity <= 0) {
            unset($_SESSION['cart'][$id]);
            continue;
        }

        // Check product stock
        $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ? AND status='active'");
        $stmt->execute([$id]);
        $prod = $stmt->fetch();

        if (!$prod) {
            // product no longer available
            unset($_SESSION['cart'][$id]);
            set_flash('error', 'One of the products is no longer available and was removed from your cart.');
            continue;
        }

        if ($quantity > $prod['stock']) {
            $_SESSION['cart'][$id]['qty'] = $prod['stock'];
            $name = $_SESSION['cart'][$id]['name'] ?? 'Product';
            set_flash('error', "Quantity for {$name} reduced to available stock ({$prod['stock']}).");
        } else {
            $_SESSION['cart'][$id]['qty'] = $quantity;
        }
    }
    header("Location: cart.php");
    exit;
}

/* ==========================================
   REMOVE ITEM
=========================================== */
if ($action === 'remove' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    unset($_SESSION['cart'][$id]);
    header("Location: cart.php");
    exit;
}

$pageTitle = "My Cart - GreenCart";

if (is_logged_in()) {
    include __DIR__ . '/../templates/layouts/dashboard-layout.php';
    start_dashboard();
} else {
    include __DIR__ . '/../includes/header.php';
}
?>

<div class="container cart-container">

    <h2>My Cart</h2>

    <?php if (empty($_SESSION['cart'])): ?>
        <p>Your cart is empty.</p>
    <?php else: ?>

        <form method="POST" action="cart.php?action=update">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Name</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    $grandTotal = 0;
                    foreach ($_SESSION['cart'] as $item):
                        $total = $item['qty'] * $item['price'];
                        $grandTotal += $total;
                        
                        // Demo image placeholders logic (synchronized with product-card.php)
                        $img = $item['image'] ?: 'placeholder.jpg';
                        $placeholders = [
                            'bamboo_cutlery.jpg' => 'https://images.unsplash.com/photo-1584346133934-a3afd2a33c4c?q=80&w=600&auto=format&fit=crop',
                            'jute_bag.jpg' => 'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?q=80&w=600&auto=format&fit=crop',
                            'solar_powerbank.jpg' => 'https://images.unsplash.com/photo-1620216533168-3f4129b00975?q=80&w=600&auto=format&fit=crop',
                            'matcha_tea.jpg' => 'https://images.unsplash.com/photo-1582793988951-9aed55099993?q=80&w=600&auto=format&fit=crop',
                            'glass_bottle.jpg' => 'https://images.unsplash.com/photo-1602143307185-84487493375e?q=80&w=600&auto=format&fit=crop',
                            'aloe_soap.jpg' => 'https://images.unsplash.com/photo-1600857062241-98e5dba7f214?q=80&w=600&auto=format&fit=crop',
                            'phone_case.jpg' => 'https://images.unsplash.com/photo-1601784551446-20c9e07cdbab?q=80&w=600&auto=format&fit=crop',
                            'beeswax_wraps.jpg' => 'https://images.unsplash.com/photo-1614704172439-d3f3f5a044a2?q=80&w=600&auto=format&fit=crop'
                        ];
                        
                        $imgSrc = base_url('public/uploads/' . $img);
                        
                        // Robust placeholder mapping
                        foreach ($placeholders as $key => $url) {
                            if ($img === $key || strpos($img, str_replace('.jpg', '', $key)) !== false) {
                                $imgSrc = $url;
                                break;
                            }
                        }

                        if (strpos($img, 'http') === 0) {
                            $imgSrc = $img;
                        }
                    ?>
                        <tr>
                            <td><img src="<?= $imgSrc ?>" class="cart-img" style="width:60px; height:60px; object-fit:cover; border-radius:8px;"></td>
                            <td style="font-weight: 600; color: var(--primary-dark);"><?= htmlspecialchars($item['name']) ?></td>

                            <td>
                                <input type="number" name="qty[<?= $item['id'] ?>]"
                                       value="<?= $item['qty'] ?>" min="1" class="qty-input" 
                                       style="width: 60px; padding: 5px; border-radius: 4px; border: 1px solid #ddd;">
                            </td>

                            <td style="color: var(--text-muted);">₹<?= number_format($item['price'], 2) ?></td>

                            <td style="font-weight: 700; color: var(--primary-color);">₹<?= number_format($total, 2) ?></td>

                            <td>
                                <a href="cart.php?action=remove&id=<?= $item['id'] ?>" class="btn-remove" 
                                   style="background: #fff5f5; color: #e53935; padding: 5px 12px; border-radius: 6px; border: 1px solid #ffebee;">
                                   <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="cart-summary-premium" style="margin-top: 40px; background: #f8faf9; padding: 30px; border-radius: 20px; border: 1px solid #e8f5e9;">
                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 40px; margin-bottom: 25px;">
                    <span style="font-size: 1.1rem; color: var(--text-muted); font-weight: 500;">Cart Grand Total:</span>
                    <span style="font-size: 2rem; font-weight: 800; color: var(--primary-color);">₹<?= number_format($grandTotal, 2) ?></span>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 15px;">
                    <button type="submit" class="btn-outline" style="padding: 12px 25px; border-radius: 12px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6"></path><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                        Update Quantities
                    </button>
                    <a href="checkout.php" class="btn-primary" style="padding: 12px 40px; border-radius: 12px; font-weight: 700; display: flex; align-items: center; gap: 10px; box-shadow: 0 4px 15px rgba(46, 125, 50, 0.2);">
                        Proceed to Checkout
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                    </a>
                </div>
            </div>

        </form>

    <?php endif; ?>

</div>

<?php
if (is_logged_in()) {
    end_dashboard();
} else {
    include __DIR__ . '/../includes/footer.php';
}
?>
