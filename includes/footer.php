
<!-- =============================== -->
<!-- FOOTER -->
<!-- =============================== -->
</main>

<footer class="site-footer">
    <div class="container container-footer">
        <div class="footer-grid">
            <!-- Brand Column -->
            <div class="footer-col brand-col">
                <a href="<?= base_url('public/index.php') ?>" class="footer-logo">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary-light);"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path></svg>
                    GreenCart
                </a>
                <p class="footer-tagline">Sustainable choices for a better tomorrow. Join our mission to reduce carbon footprint one product at a time.</p>
                <div class="social-links">
                    <a href="#" class="social-btn"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"></path></svg></a>
                    <a href="#" class="social-btn"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg></a>
                    <a href="#" class="social-btn"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"></path><rect x="2" y="9" width="4" height="12"></rect><circle cx="4" cy="4" r="2"></circle></svg></a>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="footer-col">
                <h4 class="footer-title">Marketplace</h4>
                <ul class="footer-links">
                    <li><a href="<?= base_url('public/search.php') ?>">Browse All</a></li>
                    <li><a href="<?= base_url('public/search.php?sort=latest') ?>">New Arrivals</a></li>
                    <li><a href="<?= base_url('public/search.php?category=1') ?>">Eco Bags</a></li>
                    <li><a href="<?= base_url('public/search.php?category=4') ?>">Zero Waste</a></li>
                </ul>
            </div>

            <!-- Portal Links -->
            <div class="footer-col">
                <h4 class="footer-title">Partners</h4>
                <ul class="footer-links">
                    <li><a href="<?= base_url('public/login.php') ?>">Become a Seller</a></li>
                    <li><a href="<?= base_url('admin/login.php') ?>">Admin Portal</a></li>
                    <li><a href="#">Sustainability Report</a></li>
                </ul>
            </div>

            <!-- Help -->
            <div class="footer-col">
                <h4 class="footer-title">Connect</h4>
                <ul class="footer-links">
                    <li><a href="#">Support Center</a></li>
                    <li><a href="#">Terms of Service</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= date("Y") ?> GreenCart Marketplace. Crafted with 💚 for the Planet.</p>
            <div class="footer-payment">
                <span class="payment-badge">SSL SECURE</span>
                <span class="payment-badge">VERIFIED SELLER</span>
            </div>
        </div>
    </div>
</footer>

</body>
</html>
