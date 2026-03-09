<?php
require_once __DIR__ . '/../includes/init.php';

// If already logged in as admin, go to dashboard
if (is_admin()) {
    header("Location: index.php");
    exit;
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($email && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
                'avatar'=> $user['avatar']
            ];
            header("Location: index.php");
            exit;
        } else {
            $message = "Invalid administrator credentials.";
        }
    } else {
        $message = "Please fill in all fields.";
    }
}

$pageTitle = "Admin Login - GreenCart";
include __DIR__ . '/../includes/header.php';
?>

<style>
    /* Specific Admin Login Overrides */
    .auth-card {
        border-top: 5px solid #1b5e20;
        background: #ffffff;
    }
    .auth-icon {
        background: #1b5e20;
        color: white;
    }
    .btn-admin {
        background: #1b5e20;
        color: white !important;
        width: 100%;
        padding: 14px;
        border: none;
        border-radius: 8px;
        font-weight: 700;
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    .btn-admin:hover {
        background: #000;
        transform: translateY(-2px);
    }
    .admin-seal {
        text-align: center;
        margin-top: 2rem;
        opacity: 0.5;
        font-size: 0.8rem;
        letter-spacing: 2px;
        text-transform: uppercase;
        font-weight: 800;
        color: #1b5e20;
    }
</style>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            </div>
            <h2>Secure Admin Access</h2>
            <p>Enter your administrator credentials</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <div class="form-group">
                <label>Admin ID / Email</label>
                <div class="input-with-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    <input type="email" name="email" value="admin@skill.com" required>
                </div>
            </div>

            <div class="form-group">
                <label>Access Code / Password</label>
                <div class="input-with-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn-admin">
                <span>Unlock Terminal</span>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
            </button>
        </form>

        <div class="admin-seal">
            System Authorization Required
            <div style="margin-top: 20px;">
                <a href="../public/login.php" style="text-transform: none; letter-spacing: normal; font-size: 0.85rem; color: #666; font-weight: 500;">
                    &larr; Return to Site Login
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
