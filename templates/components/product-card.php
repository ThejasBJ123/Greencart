
<div class="product-card">
    <div class="product-badge">Eco Choice</div>
    <div class="product-image-wrapper">
        <?php 
            $img = $p['image'] ?: 'placeholder.jpg';
            // Fallback to high quality eco-placeholders if local image doesn't exist
            // Since we are in a demo environment, this ensures it looks "Proper"
            $imgSrc = base_url('public/uploads/' . $img);
            
            // Custom logic for demo products added earlier
            $placeholders = [
                'bamboo_cutlery.jpg' => 'https://images.unsplash.com/photo-1584346133934-a3afd2a33c4c?q=80&w=400&h=400&auto=format&fit=crop',
                'jute_bag.jpg' => 'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?q=80&w=400&h=400&auto=format&fit=crop',
                'solar_powerbank.jpg' => 'https://images.unsplash.com/photo-1620216533168-3f4129b00975?q=80&w=400&h=400&auto=format&fit=crop',
                'matcha_tea.jpg' => 'https://images.unsplash.com/photo-1582793988951-9aed55099993?q=80&w=400&h=400&auto=format&fit=crop',
                'glass_bottle.jpg' => 'https://images.unsplash.com/photo-1602143307185-84487493375e?q=80&w=400&h=400&auto=format&fit=crop',
                'aloe_soap.jpg' => 'https://images.unsplash.com/photo-1600857062241-98e5dba7f214?q=80&w=400&h=400&auto=format&fit=crop',
                'phone_case.jpg' => 'https://images.unsplash.com/photo-1601784551446-20c9e07cdbab?q=80&w=400&h=400&auto=format&fit=crop',
                'beeswax_wraps.jpg' => 'https://images.unsplash.com/photo-1614704172439-d3f3f5a044a2?q=80&w=400&h=400&auto=format&fit=crop'
            ];

            if (strpos($img, 'http') === 0) {
                $imgSrc = $img;
            } else {
                foreach ($placeholders as $key => $url) {
                    if ($img === $key || strpos($img, str_replace('.jpg', '', $key)) !== false) {
                        $imgSrc = $url;
                        break;
                    }
                }
            }
        ?>
        <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($p['name']) ?>" onerror="this.src='https://placehold.co/400x400?text=Eco+Product'">
        <?php 
            $productUrl = base_url('public/product.php?id=' . $p['id']);
            if (str_contains($_SERVER['SCRIPT_NAME'], '/seller/') || str_contains($_SERVER['SCRIPT_NAME'], '/admin/')) {
                $productUrl = base_url('seller/view_product.php?id=' . $p['id']);
            }
        ?>
        <div class="product-overlay">
            <a href="<?= $productUrl ?>" class="btn-view">View Details</a>
        </div>
    </div>
    <div class="product-info">
        <h3 class="product-title">
            <a href="<?= $productUrl ?>"><?= htmlspecialchars($p['name']) ?></a>
            <?php if (!empty($p['quantity'])): ?>
                <span style="display: block; font-size: 0.8rem; color: var(--text-muted); font-weight: 500; margin-top: 2px;">
                    (<?= htmlspecialchars($p['quantity']) ?>)
                </span>
            <?php endif; ?>
        </h3>
        <div class="product-price">₹<?= number_format($p['price'], 2) ?></div>
        <div class="product-footer">
            <span class="stock-status <?= $p['stock'] > 0 ? 'in-stock' : 'out-of-stock' ?>">
                <?= $p['stock'] > 0 ? $p['stock'] . ' in stock' : 'Out of stock' ?>
            </span>
            <a href="<?= base_url('public/cart.php?action=add&id=' . $p['id']) ?>" class="add-to-cart-btn" title="Add to Cart">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
            </a>
        </div>
    </div>
</div>
