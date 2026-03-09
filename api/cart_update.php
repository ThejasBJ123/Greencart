
<?php
require_once __DIR__ . '/../includes/init.php';

header("Content-Type: application/json");

// Read JSON body
$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data['items'])) {
    echo json_encode(["success" => false, "msg" => "Invalid input"]);
    exit;
}

$items = $data['items']; // array: [productId => quantity]

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

foreach ($items as $id => $qty) {
    $id  = intval($id);
    $qty = intval($qty);

    if ($qty <= 0) {
        unset($_SESSION['cart'][$id]);
        continue;
    }

    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['qty'] = $qty;
    }
}

// Return updated totals
$grandTotal = 0;

foreach ($_SESSION['cart'] as $item) {
    $grandTotal += $item['qty'] * $item['price'];
}

echo json_encode([
    "success" => true,
    "msg"     => "Cart updated",
    "total"   => $grandTotal,
    "count"   => count($_SESSION['cart'])
]);
