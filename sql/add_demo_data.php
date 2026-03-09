<?php
require_once __DIR__ . '/../includes/init.php';

// First, check if categories exist, if not, create them
$categories = [
    ['name' => 'Eco Bags', 'slug' => 'eco-bags'],
    ['name' => 'Organic Food', 'slug' => 'organic-food'],
    ['name' => 'Recycled Products', 'slug' => 'recycled-products'],
    ['name' => 'Zero Waste', 'slug' => 'zero-waste'],
    ['name' => 'Natural Skincare', 'slug' => 'natural-skincare']
];

foreach ($categories as $cat) {
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
    $stmt->execute([$cat['slug']]);
    if (!$stmt->fetch()) {
        $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)")
            ->execute([$cat['name'], $cat['slug']]);
    }
}

// Get category IDs
$cat_ids = [];
$stmt = $pdo->query("SELECT id, slug FROM categories");
while ($row = $stmt->fetch()) {
    $cat_ids[$row['slug']] = $row['id'];
}

// Ensure a seller exists
$stmt = $pdo->prepare("SELECT id FROM sellers LIMIT 1");
$stmt->execute();
$seller = $stmt->fetch();

if (!$seller) {
    // Create a dummy user for the seller if none exists
    $email = 'demo_seller@greencart.com';
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $pass = password_hash('seller123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES ('Demo Seller', ?, ?, 'seller')")
            ->execute([$email, $pass]);
        $userId = $pdo->lastInsertId();
    } else {
        $userId = $user['id'];
    }
    
    $pdo->prepare("INSERT INTO sellers (user_id, business_name, status) VALUES (?, 'Planet Friendly Store', 'active')")
        ->execute([$userId]);
    $sellerId = $pdo->lastInsertId();
} else {
    $sellerId = $seller['id'];
}

// Demo Products
$products = [
    [
        'name' => 'Bamboo Cutlery Set',
        'slug' => 'bamboo-cutlery-set',
        'desc' => 'Portable reusable bamboo cutlery set with a travel pouch.',
        'price' => 299.00,
        'stock' => 50,
        'cat' => 'zero-waste',
        'img' => 'bamboo_cutlery.jpg'
    ],
    [
        'name' => 'Eco-Friendly Jute Bag',
        'slug' => 'eco-jute-bag',
        'desc' => 'Durable and stylish jute bag for your daily shopping needs.',
        'price' => 199.00,
        'stock' => 100,
        'cat' => 'eco-bags',
        'img' => 'jute_bag.jpg'
    ],
    [
        'name' => 'Solar Powered Power Bank',
        'slug' => 'solar-power-bank',
        'desc' => 'Charge your devices using clean solar energy. 10000mAh capacity.',
        'price' => 1499.00,
        'stock' => 20,
        'cat' => 'recycled-products',
        'img' => 'solar_powerbank.jpg'
    ],
    [
        'name' => 'Organic Matcha Green Tea',
        'slug' => 'organic-matcha-tea',
        'desc' => 'Premium grade organic matcha powder from sustainable farms.',
        'price' => 599.00,
        'stock' => 30,
        'cat' => 'organic-food',
        'img' => 'matcha_tea.jpg'
    ],
    [
        'name' => 'Recycled Glass Water Bottle',
        'slug' => 'recycled-glass-bottle',
        'desc' => 'Beautifully designed water bottle made from 100% recycled glass.',
        'price' => 349.00,
        'stock' => 45,
        'cat' => 'recycled-products',
        'img' => 'glass_bottle.jpg'
    ],
    [
        'name' => 'Natural Aloe Vera Soap',
        'slug' => 'aloe-vera-soap',
        'desc' => 'Handmade soap with 100% natural aloe vera and essential oils.',
        'price' => 149.00,
        'stock' => 80,
        'cat' => 'natural-skincare',
        'img' => 'aloe_soap.jpg'
    ],
    [
        'name' => 'Compostable Phone Case',
        'slug' => 'compostable-phone-case',
        'desc' => 'Protect your phone and the planet with this 100% compostable case.',
        'price' => 899.00,
        'stock' => 25,
        'cat' => 'zero-waste',
        'img' => 'phone_case.jpg'
    ],
    [
        'name' => 'Reusable Beeswax Wraps',
        'slug' => 'beeswax-wraps',
        'desc' => 'Replace plastic wrap with these reusable, natural beeswax food wraps.',
        'price' => 449.00,
        'stock' => 60,
        'cat' => 'zero-waste',
        'img' => 'beeswax_wraps.jpg'
    ]
];

echo "Adding demo products...\n";

foreach ($products as $p) {
    $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = ?");
    $stmt->execute([$p['slug']]);
    if (!$stmt->fetch()) {
        $catId = $cat_ids[$p['cat']] ?? null;
        $pdo->prepare("INSERT INTO products (seller_id, category_id, name, slug, description, price, stock, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')")
            ->execute([$sellerId, $catId, $p['name'], $p['slug'], $p['desc'], $p['price'], $p['stock'], $p['img']]);
        echo "Added: {$p['name']}\n";
    } else {
        echo "Skipped (exists): {$p['name']}\n";
    }
}

echo "Done!\n";
