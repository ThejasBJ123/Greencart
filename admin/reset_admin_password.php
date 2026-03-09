<?php
// CLI-only script to reset the admin user's password.
// Usage (Windows cmd):
//   C:\xampp\php\php.exe C:\xampp\htdocs\greencart\admin\reset_admin_password.php

if (php_sapi_name() !== 'cli') {
    echo "This script must be run from the command line for safety.\n";
    exit(1);
}

require_once __DIR__ . '/../includes/init.php';

$email = 'admin@greencart.com';
$newPlain = 'admin123';

// Confirm environment
echo "Using DB: " . config('DB_NAME') . "@" . config('DB_HOST') . "\n";
echo "Resetting password for: $email\n";

try {
    $hash = password_hash($newPlain, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ? AND role = 'admin'");
    $stmt->execute([$hash, $email]);

    if ($stmt->rowCount() > 0) {
        echo "Password reset successful. Rows affected: " . $stmt->rowCount() . "\n";
    } else {
        echo "No matching admin user found or password already identical.\n";
    }
    exit(0);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(2);
}
