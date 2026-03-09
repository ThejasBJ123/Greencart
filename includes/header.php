
<?php
if (!isset($pageTitle)) {
    $pageTitle = "GreenCart";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <!-- Responsive -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Main Styles -->
    <link rel="stylesheet" href="<?= base_url('public/css/main.css') ?>">

    <!-- Admin/Dashboard Styles (loaded for portal pages or dashboard layout) -->
    <?php if (isset($isDashboardContent) || 
              str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ||
              str_contains($_SERVER['SCRIPT_NAME'], '/seller/') ||
              str_contains($_SERVER['SCRIPT_NAME'], '/user/')): ?>
        <link rel="stylesheet" href="<?= base_url('public/css/admin.css') ?>">
    <?php endif; ?>

    <!-- Auth Styles -->
    <?php if (str_contains($_SERVER['SCRIPT_NAME'], 'login.php') || 
              str_contains($_SERVER['SCRIPT_NAME'], 'signup.php') ||
              str_contains($_SERVER['SCRIPT_NAME'], 'logout.php')): ?>
        <link rel="stylesheet" href="<?= base_url('public/css/auth.css') ?>">
    <?php endif; ?>

    <!-- Main JS -->
    <script src="<?= base_url('public/js/main.js') ?>" defer></script>
</head>

<body>

<!-- =============================== -->
<!-- NAVIGATION BAR -->
<!-- =============================== -->
<?php if (!isset($isDashboardContent)): ?>
<header>
    <div class="container navbar">
        <a class="nav-brand" href="<?= base_url('public/index.php') ?>">
            GreenCart
        </a>

        <nav class="nav-links">

            <?php if (!is_logged_in()): ?>
                <a href="<?= base_url('public/index.php') ?>">Home</a>
                <a href="<?= base_url('public/search.php') ?>">Products</a>
                <a href="<?= base_url('public/login.php') ?>">Login</a>
                <a href="<?= base_url('public/signup.php') ?>" class="btn-primary-sm">Sign Up</a>
            <?php else: ?>
                <a href="<?= base_url(is_admin() ? 'admin/index.php' : (is_seller() ? 'seller/index.php' : 'user/index.php')) ?>" class="btn-primary-sm">
                    My Account
                </a>
            <?php endif; ?>
                
            
        </nav>
    </div>
</header>
<?php endif; ?>

<!-- Page content starts here -->
<main>
