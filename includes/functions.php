
<?php
/* ============================================================
   GreenCart - General Helper Functions
============================================================ */

/**
 * Clean user input (basic sanitization)
 */
function clean($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect helper
 */
function redirect($path) {
    header("Location: " . base_url($path));
    exit;
}

/* ============================================================
   CSRF PROTECTION
============================================================ */

/**
 * Generate CSRF token
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function csrf_verify($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/* ============================================================
   STRING HELPERS
============================================================ */

/**
 * Create a URL-friendly slug
 */
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = trim($text, '-');
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = strtolower($text);

    return $text ?: 'n-a';
}

/**
 * Format price (₹)
 */
function price_format($num) {
    return "₹" . number_format($num, 2);
}

/* ============================================================
   FLASH MESSAGES
============================================================ */

function set_flash($key, $msg) {
    $_SESSION['flash'][$key] = $msg;
}

function get_flash($key) {
    if (isset($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

/* ============================================================
   FILE / UPLOAD HELPERS
============================================================ */

/**
 * Upload product image safely
 */
function upload_image($file, $folder = "../public/uploads/") {
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
    if (!in_array($file['type'], $allowed)) {
        return false;
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newName = uniqid() . "." . $ext;

    $dest = $folder . $newName;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return $newName;
    }

    return false;
}
