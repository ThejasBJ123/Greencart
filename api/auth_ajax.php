
<?php
require_once __DIR__ . '/../includes/init.php';
header("Content-Type: application/json");

// Determine action
$action = $_GET['action'] ?? '';

/* ===========================================================
   CHECK LOGIN STATUS
   =========================================================== */
if ($action === 'check') {
    if (is_logged_in()) {
        echo json_encode([
            "logged_in" => true,
            "user" => [
                "id"    => $_SESSION['user']['id'],
                "name"  => $_SESSION['user']['name'],
                "email" => $_SESSION['user']['email'],
                "role"  => $_SESSION['user']['role']
            ]
        ]);
    } else {
        echo json_encode(["logged_in" => false]);
    }
    exit;
}

/* ===========================================================
   AJAX LOGIN
   =========================================================== */
if ($action === 'login') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data || empty($data['email']) || empty($data['password'])) {
        echo json_encode(["success" => false, "msg" => "Missing credentials"]);
        exit;
    }

    $email = clean($data['email']);
    $password = $data['password'];

    // Find user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        echo json_encode(["success" => false, "msg" => "Invalid email or password"]);
        exit;
    }

    // Login successful — set session
    $_SESSION['user'] = [
        "id"    => $user['id'],
        "name"  => $user['name'],
        "email" => $user['email'],
        "role"  => $user['role']
    ];

    echo json_encode([
        "success" => true,
        "msg" => "Login successful",
        "role" => $user['role']
    ]);
    exit;
}

/* ===========================================================
   AJAX LOGOUT
   =========================================================== */
if ($action === 'logout') {
    session_unset();
    session_destroy();

    echo json_encode(["success" => true, "msg" => "Logged out"]);
    exit;
}

/* ===========================================================
   DEFAULT
   =========================================================== */
echo json_encode(["error" => "Invalid API action"]);
exit;
