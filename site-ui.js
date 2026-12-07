// =========================================
// CHICK GO - SHARED CART & LOCALHOST LOGIN
// =========================================

(function () {
    const CART_STORAGE_KEY = "chickgo_cart";
    const LOGIN_DISMISSED_KEY = "chickgo_login_prompt_dismissed";

    // =========================================
    // CART STORAGE HELPERS
    // =========================================

    function getCart() {
        try {
            const raw = localStorage.getItem(CART_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            if (!Array.isArray(parsed)) return [];
            return parsed.filter(item =>
                item &&
                typeof item.name === "string" &&
                typeof item.category === "string" &&
                Number.isFinite(Number(item.price)) &&
                Number(item.price) > 0 &&
                Number.isInteger(Number(item.quantity)) &&
                Number(item.quantity) > 0
            );
        } catch (err) {
            return [];
        }
    }

    function saveCart(cart) {
        try {
            localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart));
        } catch (err) {
            console.error("Unable to save cart:", err);
        }
        updateCartBadges(true);
    }

    function getCartItemCount() {
        return getCart().reduce((sum, item) => sum + Number(item.quantity || 0), 0);
    }

    function addToCart(product, qty) {
        const addQty = Math.max(1, Math.min(99, parseInt(qty, 10) || 1));
        if (!product || !product.name || !product.category) return;

        const cart = getCart();
        const existing = cart.find(
            item => item.name === product.name && item.category === product.category
        );

        if (existing) {
            existing.quantity = Math.min(99, existing.quantity + addQty);
            existing.price = Number(product.price);
            if (product.image) existing.image = product.image;
        } else {
            cart.push({
                name: product.name,
                category: product.category,
                price: Number(product.price),
                image: product.image || "",
                quantity: addQty
            });
        }

        saveCart(cart);
        showToast(product.name + " added to cart (" + getCartItemCount() + " in cart)");
    }

    function updateCartItemQuantity(name, category, delta) {
        const cart = getCart();
        const index = cart.findIndex(
            item => item.name === name && item.category === category
        );
        if (index === -1) return;

        const nextQty = cart[index].quantity + delta;
        if (nextQty <= 0) {
            cart.splice(index, 1);
        } else {
            cart[index].quantity = Math.min(99, nextQty);
        }

        saveCart(cart);
    }

    function removeCartItem(name, category) {
        const cart = getCart().filter(
            item => !(item.name === name && item.category === category)
        );
        saveCart(cart);
    }

    function clearCart() {
        saveCart([]);
    }

    function updateCartBadges(animate) {
        const count = getCartItemCount();
        document.querySelectorAll("[data-cart-count]").forEach(el => {
            el.textContent = String(count);
            if (animate) {
                el.classList.remove("bump");
                void el.offsetWidth;
                el.classList.add("bump");
            }
        });
    }

    // =========================================
    // TOAST HELPER
    // =========================================

    let toastTimer = null;

    function showToast(message) {
        let toast = document.getElementById("cgToast");
        if (!toast) {
            toast = document.createElement("div");
            toast.id = "cgToast";
            toast.className = "cg-toast";
            toast.setAttribute("role", "status");
            toast.setAttribute("aria-live", "polite");
            document.body.appendChild(toast);
        }

        toast.textContent = message;
        toast.classList.add("show");

        if (toastTimer) {
            clearTimeout(toastTimer);
        }

        toastTimer = setTimeout(() => {
            toast.classList.remove("show");
        }, 2400);
    }

    // =========================================
    // LOCALHOST LOGIN POP-UP
    // =========================================

    function isLocalhostAccess() {
        const host = (window.location.hostname || "").toLowerCase();
        return host === "localhost" || host === "127.0.0.1" || host === "::1" || host === "[::1]";
    }

    function isAuthPage() {
        const path = (window.location.pathname || "").toLowerCase();
        return (
            path.endsWith("/user-login.php") ||
            path.endsWith("/user-register.php") ||
            path.endsWith("/register.php") ||
            path.includes("/admin/")
        );
    }

    function showLoginPopup() {
        if (document.getElementById("cgLoginOverlay")) return;

        const overlay = document.createElement("div");
        overlay.id = "cgLoginOverlay";
        overlay.className = "cg-login-overlay";
        overlay.setAttribute("role", "dialog");
        overlay.setAttribute("aria-modal", "true");
        overlay.setAttribute("aria-labelledby", "cgLoginTitle");

        overlay.innerHTML =
            '<div class="cg-login-modal">' +
                '<button type="button" class="cg-login-close" id="cgLoginClose" aria-label="Close login prompt">&times;</button>' +
                '<div class="cg-login-logo">CHICK <span>GO</span></div>' +
                '<div class="cg-login-badge">Localhost Access Detected</div>' +
                '<h2 id="cgLoginTitle">Please Log In</h2>' +
                '<p>Welcome to Chick Go! Log in to your account to manage your orders and enjoy a faster checkout experience.</p>' +
                '<div class="cg-login-actions">' +
                    '<a href="user-login.php" class="cg-btn-primary">Log In to Account</a>' +
                    '<a href="user-register.php" class="cg-btn-secondary">Create New Account</a>' +
                '</div>' +
                '<div class="cg-login-footer">' +
                    '<a href="Admin/login.php">Admin Login</a>' +
                    '<button type="button" class="cg-guest-btn" id="cgContinueGuest">Continue as Guest</button>' +
                '</div>' +
            '</div>';

        document.body.appendChild(overlay);

        function dismissPopup() {
            try {
                sessionStorage.setItem(LOGIN_DISMISSED_KEY, "1");
            } catch (err) {
                // Ignore storage errors
            }
            overlay.remove();
        }

        document.getElementById("cgLoginClose").addEventListener("click", dismissPopup);
        document.getElementById("cgContinueGuest").addEventListener("click", dismissPopup);
        overlay.addEventListener("click", function (event) {
            if (event.target === overlay) {
                dismissPopup();
            }
        });
    }

    async function checkAndPromptLogin() {
        if (!isLocalhostAccess() || isAuthPage()) {
            return;
        }

        try {
            if (sessionStorage.getItem(LOGIN_DISMISSED_KEY) === "1") {
                return;
            }
        } catch (err) {
            // Ignore storage errors
        }

        try {
            const response = await fetch("check-auth.php", { cache: "no-store" });
            if (response.ok) {
                const data = await response.json();
                if (data && data.logged_in) {
                    return;
                }
            }
        } catch (err) {
            // If check-auth.php cannot be reached, still prompt login on localhost
        }

        showLoginPopup();
    }

    // Expose shared helpers for product/cart scripts
    window.ChickGoCart = {
        getCart: getCart,
        saveCart: saveCart,
        getCount: getCartItemCount,
        addItem: addToCart,
        updateQuantity: updateCartItemQuantity,
        removeItem: removeCartItem,
        clearCart: clearCart,
        updateBadges: updateCartBadges,
        showToast: showToast
    };

    document.addEventListener("DOMContentLoaded", function () {
        updateCartBadges(false);
        checkAndPromptLogin();
    });

    window.addEventListener("storage", function (event) {
        if (event.key === CART_STORAGE_KEY) {
            updateCartBadges(false);
            if (typeof window.renderCartModal === "function") {
                window.renderCartModal();
            }
        }
    });
})();
