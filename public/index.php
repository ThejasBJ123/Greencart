
<?php
require_once __DIR__ . '/../includes/init.php';

$pageTitle = "GreenCart – Home";
include __DIR__ . '/../includes/header.php';
?>

<!-- =============================== -->
<!-- HERO SECTION -->
<!-- =============================== -->
<section class="hero">
    <div class="hero-content">
        <h1>Sustainable Choices Delivered</h1>
        <p>Shop eco-friendly products from verified sellers.</p>
        <a href="search.php" class="btn-primary">Shop Now</a>
    </div>
</section>

<!-- =============================== -->
<!-- FEATURED PRODUCTS SECTION -->
<!-- =============================== -->
<section class="container mt-40">
    <div style="text-align: center; margin-bottom: 3rem;">
        <h2 class="section-title" style="margin-bottom: 1rem;">Featured Products</h2>
        <p style="color: var(--text-muted); margin-bottom: 1.5rem;">Handpicked sustainable items for you</p>
        <a href="search.php" class="btn-secondary" style="font-size: 0.9rem;">View All Products</a>
    </div>

    <div class="product-grid">
        <?php
        $stmt = $pdo->prepare("
            SELECT p.*, s.business_name 
            FROM products p
            JOIN sellers s ON p.seller_id = s.id
            WHERE p.status = 'active' AND s.status = 'active'
            ORDER BY p.id DESC
            LIMIT 8
        ");
        $stmt->execute();
        $products = $stmt->fetchAll();

        if ($products):
            foreach ($products as $p):
                include __DIR__ . '/../templates/components/product-card.php';
            endforeach;
        else:
        ?>
            <p>No featured products found.</p>
        <?php endif; ?>
    </div>
</section>

<!-- =============================== -->
<!-- CATEGORY SECTION -->
<!-- =============================== -->
<section class="container mt-40">
    <h2 class="section-title">Shop by Categories</h2>

    <div class="category-list">
        <?php
        $cats = $pdo->query("SELECT * FROM categories")->fetchAll();
        foreach ($cats as $c): ?>
            <a class="category-box" href="search.php?category=<?= $c['id'] ?>">
                <?= htmlspecialchars($c['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- =============================== -->
<!-- ECO SERVICES SECTION -->
<!-- =============================== -->
<section class="container mt-40">
    <h2 class="section-title">Our Commitment</h2>
    
    <div class="services-grid">
        <div class="service-card">
            <div class="service-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
            </div>
            <h3>Eco-Friendly Packaging</h3>
            <p>We use 100% biodegradable and recycled materials for all our shipments.</p>
        </div>

        <div class="service-card">
            <div class="service-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
            </div>
            <h3>Verified Sellers</h3>
            <p>Every seller on our platform is strictly vetted for their environmental standards.</p>
        </div>

        <div class="service-card">
            <div class="service-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </div>
            <h3>Carbon Neutral Delivery</h3>
            <p>We offset the carbon footprint of every delivery through reforestation projects.</p>
        </div>

        <div class="service-card">
            <div class="service-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.42 4.58a5.4 5.4 0 0 0-7.65 0l-.77.78-.77-.78a5.4 5.4 0 0 0-7.65 0C1.46 6.7 1.33 10.28 4 13l8 8 8-8c2.67-2.72 2.54-6.3.42-8.42z"></path></svg>
            </div>
            <h3>Support Local</h3>
            <p>By shopping here, you're directly supporting local artisans and ethical producers.</p>
        </div>
    </div>
</section>

<!-- =============================== -->
<!-- ABOUT SECTION -->
<!-- =============================== -->
<section class="about-section container mt-40">
    <h2 class="section-title">Why GreenCart?</h2>
    <p>
        GreenCart is a marketplace dedicated to promoting sustainable living.
        Every product is sourced from verified eco-friendly sellers.
        Shop responsibly & reduce your carbon footprint.
    </p>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
