
<?php
require_once __DIR__ . '/../includes/init.php';

if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($email && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            // Prevent admin login from public login page for security separation
            if ($user['role'] === 'admin') {
                $message = "Please use the <a href='../admin/login.php'>Admin Portal</a> to login.";
            } else {
                $_SESSION['user'] = [
                    'id'    => $user['id'],
                    'name'  => $user['name'],
                    'email' => $user['email'],
                    'role'  => $user['role'],
                    'avatar'=> $user['avatar']
                ];

                // Redirect based on role
                if ($user['role'] === 'seller') {
                    header("Location: ../seller/index.php");
                } else {
                    header("Location: ../user/index.php");
                }
                exit;
            }
        } else {
            $message = "Invalid email or password.";
        }
    } else {
        $message = "Please fill in all fields.";
    }
}

$pageTitle = "Login - GreenCart";
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
            </div>
            <h2>Welcome Back</h2>
            <p>Login to your account to continue</p>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-info" style="background:#e3f2fd; color:#0d47a1; border:1px solid #bbdefb; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.9rem;">
                <?= htmlspecialchars($_GET['msg']) ?>
            </div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success">Registration successful! Please login.</div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <div class="form-group">
                <label>Email Address</label>
                <div class="input-with-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    <input type="email" name="email" placeholder="name@example.com" required>
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="input-with-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
            </div>

            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; cursor: pointer;">
                    <input type="checkbox" name="remember" style="width: auto;"> Remember me
                </label>
                <a href="#" style="font-size: 0.85rem; color: var(--primary-color);">Forgot password?</a>
            </div>

            <button type="submit" class="btn-primary btn-block">
                <span>Login</span>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="signup.php">Sign Up</a>
            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px dashed #eee;">
                <a href="../admin/login.php" style="font-size: 0.85rem; color: var(--text-muted); display: flex; align-items: center; justify-content: center; gap: 5px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    Admin Portal
                </a>
            </div>
        </div>

        <div class="dev-info">
            <strong>Demo Accounts:</strong><br>
            Seller: seller1@greencart.com / seller123<br>
            User: user1@gmail.com / user123
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
