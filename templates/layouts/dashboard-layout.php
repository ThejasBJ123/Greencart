
<?php
/**
 * Dashboard Layout Template (Admin, Seller, User)
 *
 * Usage:
 * $pageTitle = "Dashboard";
 * include __DIR__ . '/dashboard-layout.php';
 * start_dashboard();
 *      ... your dashboard content ...
 * end_dashboard();
 */

if (!function_exists('start_dashboard')) {
    function start_dashboard() {
        ob_start();
    }
}

if (!function_exists('end_dashboard')) {
    function end_dashboard() {
        $content = ob_get_clean();
        $isDashboardContent = true; // Tell header.php to hide main nav

        // Load header
        include __DIR__ . '/../../includes/header.php';
        ?>

        <div class="dashboard-wrapper">

            <!-- SIDEBAR -->
            <div class="sidebar">
                <div class="sidebar-brand">
                    <a href="<?= base_url('public/index.php') ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary-light);"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path></svg>
                        GreenCart
                    </a>
                </div>

                <div class="sidebar-menu">
                    <?php if (is_admin()): ?>
                        <a href="<?= base_url('admin/index.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'admin/index.php') ? 'class="active"' : '' ?>>
                             <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                             <span>Dashboard</span>
                        </a>
                        <a href="<?= base_url('admin/sellers.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'sellers.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                            <span>Sellers</span>
                        </a>
                        <a href="<?= base_url('admin/users.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'users.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span>Users</span>
                        </a>
                        <a href="<?= base_url('admin/orders.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'orders.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                            <span>Orders</span>
                        </a>
                        <a href="<?= base_url('admin/payments.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'payments.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                            <span>Commission logs</span>
                        </a>
                        <a href="<?= base_url('admin/verifications.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'verifications.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                            <span>Verify Payments</span>
                        </a>

                        <div class="menu-label">Seller Tools (Admin)</div>
                        <a href="<?= base_url('seller/products.php') ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            <span>Global Products</span>
                        </a>
                        <a href="<?= base_url('seller/orders.php') ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                            <span>Sales Orders</span>
                        </a>
                        <a href="<?= base_url('user/browse.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'browse.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            <span>Browse Shop</span>
                        </a>
                        <a href="<?= base_url('user/orders.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'user/orders.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                            <span>My Purchases</span>
                        </a>

                    <?php elseif (is_seller()): ?>
                        <div class="menu-label">Overview</div>
                        <a href="<?= base_url('seller/index.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'seller/index.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                            <span>Dashboard</span>
                        </a>

                        <div class="menu-label">Selling (Farmer)</div>
                        <a href="<?= base_url('seller/products.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'products.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            <span>My Products (Sell)</span>
                        </a>
                        <a href="<?= base_url('seller/orders.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'seller/orders.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                            <span>Sales Orders</span>
                        </a>

                        <div class="menu-label">Finance</div>
                        <a href="<?= base_url('seller/payments.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'payments.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                            <span>Payment Verification</span>
                        </a>

                        <div class="menu-label">Buying</div>
                        <a href="<?= base_url('user/browse.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'user/browse.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            <span>Browse Shop</span>
                        </a>
                        <a href="<?= base_url('public/cart.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'cart.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                            <span>My Cart</span>
                        </a>
                        <a href="<?= base_url('user/orders.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'user/orders.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                            <span>My Purchases</span>
                        </a>

                        <div class="menu-label">Settings</div>
                        <a href="<?= base_url('seller/profile.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'profile.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                            <span>Profile Settings</span>
                        </a>

                    <?php else: ?>
                        <a href="<?= base_url('user/index.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'user/index.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                            <span>Dashboard</span>
                        </a>
                        <a href="<?= base_url('user/browse.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'user/browse.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            <span>Browse Shop</span>
                        </a>
                        <a href="<?= base_url('public/cart.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'cart.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                            <span>My Cart</span>
                        </a>
                        <a href="<?= base_url('user/orders.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'orders.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            <span>My Orders</span>
                        </a>
                        <a href="<?= base_url('user/profile.php') ?>" <?= str_contains($_SERVER['SCRIPT_NAME'], 'profile.php') ? 'class="active"' : '' ?>>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span>My Profile</span>
                        </a>
                    <?php endif; ?>
                </div>

                <a href="<?= base_url('public/logout.php') ?>" class="logout-link" style="margin-top: auto; display: flex; align-items: center; gap: 10px; padding: 20px; color: #ff8a80; text-decoration: none; border-top: 1px solid rgba(255,255,255,0.05); font-weight: 600;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    <span>Sign Out</span>
                </a>
            </div>

            <!-- MAIN AREA -->
            <div class="main-area">
                <!-- TOP BAR -->
                <div class="top-bar">
                    <div class="top-bar-left">
                        <span class="breadcrumb">Portal / <?= htmlspecialchars(str_replace(' - GreenCart', '', $GLOBALS['pageTitle'] ?? 'Dashboard')) ?></span>
                    </div>
                    <div class="top-bar-right">
                        <div class="user-pill">
                            <div class="avatar"><?= strtoupper(substr($_SESSION['user']['name'] ?? 'U', 0, 1)) ?></div>
                            <span><?= htmlspecialchars($_SESSION['user']['name'] ?? 'User') ?></span>
                            <a href="<?= base_url('public/logout.php') ?>" title="Logout" style="margin-left: 12px; color: var(--text-muted); display: flex; align-items: center; transition: color 0.2s;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- DASHBOARD CONTENT -->
                <div class="dashboard-content">
                    <?= $content ?>
                </div>
            </div>

        </div>

        <?php
        // Load footer
        include __DIR__ . '/../../includes/footer.php';
    }
}
