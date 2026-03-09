
<?php
/* ============================================================
   GreenCart - PDO Database Connection
============================================================ */

$host = config('DB_HOST');
$db   = config('DB_NAME');
$user = config('DB_USER');
$pass = config('DB_PASS');
$port = config('DB_PORT');

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {

    if (config('APP_ENV') === 'local') {
        die("Database connection failed: " . $e->getMessage());
    } else {
        // In production, do NOT show DB errors publicly
        error_log("DB Error: " . $e->getMessage());
        die("Database error. Please try again later.");
    }
}
