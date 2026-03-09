
/* ============================================================
   GreenCart - Main JavaScript File
   Handles basic interactions & optional AJAX cart updates
============================================================ */

/* ------------------------------
   CLOSE ALERTS / TOASTS
------------------------------ */
document.addEventListener("click", function (e) {
    if (e.target.classList.contains("close-alert")) {
        e.target.parentElement.remove();
    }
});

/* ------------------------------
   AJAX ADD TO CART (Optional)
------------------------------ */
// If you later want AJAX instead of form submit:
// Just call: addToCart(productId, qty)

function addToCart(id, qty = 1) {
    fetch(`../api/cart_add.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id, qty })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert("Product added to cart!");
            } else {
                alert("Error adding to cart.");
            }
        });
}

/* ------------------------------
   MOBILE SIDEBAR TOGGLE
------------------------------ */
let sidebarOpen = false;

function toggleSidebar() {
    const sidebar = document.querySelector(".sidebar");
    if (!sidebar) return;

    sidebarOpen = !sidebarOpen;
    sidebar.style.left = sidebarOpen ? "0" : "-260px";
}

/* ------------------------------
   SCROLL TO TOP BUTTON
------------------------------ */
const topBtn = document.getElementById("scrollToTop");

if (topBtn) {
    window.addEventListener("scroll", () => {
        topBtn.style.display = window.scrollY > 300 ? "block" : "none";
    });

    topBtn.addEventListener("click", () => {
        window.scrollTo({ top: 0, behavior: "smooth" });
    });
}
