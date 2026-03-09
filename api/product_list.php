
<?php
require_once __DIR__ . '/../includes/init.php';

header("Content-Type: application/json");

$q = isset($_GET['q']) ? trim($_GET['q']) : "";
$cat = isset($_GET['category']) ? intval($_GET['category']) : 0;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;

// build dynamic WHERE
$where = "WHERE p.status='active' AND s.status='active'";
$params = [];

if ($q !== "") {
    $where .= " AND p.name LIKE ?";
    $params[] = "%$q%";
}

if ($cat > 0) {
    $where .= " AND p.category_id = ?";
    $params[] = $cat;
}

$sql = "SELECT p.id, p.name, p.price, p.image 
        FROM products p 
        JOIN sellers s ON p.seller_id = s.id
        $where 
        ORDER BY p.id DESC 
        LIMIT ?";

$params[] = $limit;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Format response
$data = [];

foreach ($products as $p) {
    $data[] = [
        "id"    => $p['id'],
        "name"  => $p['name'],
        "price" => $p['price'],
        "image" => base_url("uploads/" . $p['image']),
        "url"   => base_url("product.php?id=" . $p['id'])
    ];
}

echo json_encode([
    "success"  => true,
    "products" => $data
]);
