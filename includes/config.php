
<?php
/* ============================================================
   GreenCart Default Configuration
   (Used only when .env is not found)
============================================================ */

$config = [

    // -----------------------------
    // DATABASE CONFIG
    // -----------------------------
    "DB_HOST" => $_ENV['DB_HOST'] ?? "127.0.0.1",
    "DB_NAME" => $_ENV['DB_NAME'] ?? "greencart",
    "DB_USER" => $_ENV['DB_USER'] ?? "root",
    "DB_PASS" => $_ENV['DB_PASS'] ?? "",
    "DB_PORT" => $_ENV['DB_PORT'] ?? "3306",

    // -----------------------------
    // APPLICATION CONFIG
    // -----------------------------
    "BASE_URL" => $_ENV['BASE_URL'] ?? "http://localhost/greencart/public",
    "APP_KEY"  => $_ENV['APP_KEY'] ?? "local_default_key_123",

    // Mode: local or production
    "APP_ENV"  => $_ENV['APP_ENV'] ?? "local",
];

/**
 * Get config value easily
 */
function config($key) {
    global $config;
    return $config[$key] ?? null;
}
