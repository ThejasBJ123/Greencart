<?php
require_once __DIR__ . '/../includes/init.php';

$pageTitle = "Logged Out - GreenCart";

// Destroy session if it exists
if (is_logged_in()) {
    session_unset();
    session_destroy();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper" style="background: #f4f7f6; min-height: calc(100vh - 80px); display: flex; align-items: center; justify-content: center; padding: 2rem 1rem;">
    <div class="auth-card" style="background: #fff; padding: 3rem; border-radius: 20px; box-shadow: 0 15px 50px rgba(0,0,0,0.1); width: 100%; max-width: 450px; text-align: center;">
        <div class="auth-icon" style="width: 70px; height: 70px; background: #e8f5e9; color: #2e7d32; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v10"></path><path d="M18.4 6.6a9 9 0 1 1-12.77.04"></path></svg>
        </div>
        
        <div class="auth-header" style="margin-bottom: 2rem;">
            <h2 style="font-size: 1.8rem; color: #1b5e20; margin-bottom: 0.5rem;">Logged Out</h2>
            <p style="color: #666;">You have been successfully signed out.</p>
        </div>

        <div style="display: flex; flex-direction: column; gap: 12px;">
            <a href="login.php" class="btn-primary" style="padding: 14px; border-radius: 10px; font-weight: 700; text-decoration: none; display: block;">Sign In Again</a>
            <a href="index.php" style="color: #666; text-decoration: none; font-weight: 600; font-size: 0.95rem; margin-top: 5px;">Back to Store</a>
        </div>

        <div class="dev-info" style="margin-top: 3rem; padding: 1.5rem; background: #f9fbf9; border-radius: 12px; text-align: left; border-left: 5px solid #4caf50;">
            <p style="font-weight: 800; color: #1b5e20; margin-bottom: 5px; font-size: 0.9rem;">Green Sustainability Tip:</p>
            <p style="font-size: 0.85rem; color: #444; line-height: 1.5;">Reduce energy waste by closing inactive browser tabs. Every little bit helps the planet!</p>
        </div>
    </div>
</div>

<?php 
include __DIR__ . '/../includes/footer.php'; 
?>
