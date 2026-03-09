
<?php
/* ============================================================
   GreenCart - Authentication Helpers
============================================================ */

/**
 * Check if a user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user']);
}

/**
 * Get logged-in user data
 */
function current_user() {
    return $_SESSION['user'] ?? null;
}

/**
 * Check user role
 */
function is_admin() {
    return is_logged_in() && $_SESSION['user']['role'] === 'admin';
}

function is_seller() {
    return is_logged_in() && $_SESSION['user']['role'] === 'seller';
}

function is_customer() {
    return is_logged_in() && $_SESSION['user']['role'] === 'customer';
}

/**
 * Protect page: admin only
 */
function require_admin() {
    if (!is_admin()) {
        header("Location: " . base_url("admin/login.php"));
        exit;
    }
}

/**
 * Protect page: seller only
 */
function require_seller() {
    if (!is_seller() && !is_admin()) {
        header("Location: " . base_url("public/login.php"));
        exit;
    }
}

/**
 * Protect page: customer/buying access
 * Allows both regular customers and sellers (farmers) to buy
 */
function require_customer() {
    if (!is_logged_in() || ($_SESSION['user']['role'] !== 'customer' && $_SESSION['user']['role'] !== 'seller' && $_SESSION['user']['role'] !== 'admin')) {
        header("Location: " . base_url("public/login.php"));
        exit;
    }
}
