
<?php
require_once __DIR__ . '/../includes/init.php';

// Allow only JSON requests
header("Content-Type: application/json");

// Read raw POST body
$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data['id'])) {
    echo json_encode(["success" => false, "msg" => "Invalid input"]);
    exit;
}

$productId = intval($data['id']);
$qty = isset($data['qty']) ? max(1, intval($data['qty'])) : 1;

// Fetch product
$stmt = $pdo->prepare("SELECT id, name, price, image, stock FROM products WHERE id = ? AND status='active'");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    echo json_encode(["success" => false, "msg" => "Product not found"]);
    exit;
}

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to cart logic
if (isset($_SESSION['cart'][$productId])) {
    $_SESSION['cart'][$productId]['qty'] += $qty;
} else {
    $_SESSION['cart'][$productId] = [
        "id"    => $product['id'],
        "name"  => $product['name'],
        "price" => $product['price'],
        "image" => $product['image'],
        "qty"   => $qty
    ];
}

echo json_encode([
    "success" => true,
    "msg" => "Added to cart",
    "count" => count($_SESSION['cart'])
]);
