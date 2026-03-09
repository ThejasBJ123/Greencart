
<?php
// -----------------------------
// Start session (only for web requests)
// -----------------------------
if (php_sapi_name() !== 'cli') {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

// -----------------------------
// Load ENV variables
// -----------------------------
$envFile = __DIR__ . '/../.env';

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;

        $parts = array_map('trim', explode('=', $line, 2));
        if (count($parts) !== 2 || empty($parts[0])) continue;

        list($key, $value) = $parts;
        $_ENV[$key] = $value;
        putenv("$key=$value");
    }
}

// -----------------------------
// Include essential files
// -----------------------------
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// -----------------------------
// BASE URL helper
// -----------------------------
if (!function_exists('base_url')) {
    function base_url($path = "") {
        $base = getenv('BASE_URL') ?: $_ENV['BASE_URL'] ?? '';
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}
