<?php
require_once 'includes/functions.php';
startSecureSession();

// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$pageTitle = 'Shopping Cart - YBT Digital';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Review your shopping cart and proceed to checkout">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-container">
                <a href="index.php" class="navbar-brand">
                    <i class="fas fa-shopping-bag"></i> YBT Digital
                </a>
                
                <ul class="navbar-nav">
                    <li><a href="index.php" class="nav-link">Home</a></li>
                    <li><a href="products.php" class="nav-link">Products</a></li>
                    <li><a href="categories.php" class="nav-link">Categories</a></li>
                    <li><a href="about.php" class="nav-link">About</a></li>
                    <li><a href="contact.php" class="nav-link">Contact</a></li>
                </ul>
                
                <div class="navbar-actions d-flex align-center gap-3">
                    <button class="dark-mode-toggle" aria-label="Toggle dark mode">
                        <i class="fas fa-moon"></i>
                    </button>
                    
                    <div class="auth-buttons">
                        <div class="user-menu">
                            <a href="profile.php" class="nav-link">
                                <i class="fas fa-user"></i> 
                                <span class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                            </a>
                            <a href="orders.php" class="nav-link">
                                <i class="fas fa-box"></i> Orders
                            </a>
                            <a href="cart.php" class="nav-link active">
                                <i class="fas fa-shopping-cart"></i> 
                                <span class="cart-count">0</span>
                            </a>
                            <button onclick="logout()" class="btn btn-outline btn-sm">Logout</button>
                        </div>
                    </div>
                    
                    <button class="mobile-menu-toggle">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Navigation -->
    <div class="mobile-nav">
        <div class="mobile-nav-content">
            <button class="mobile-nav-close">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="d-flex flex-column gap-4 mt-4">
                <a href="index.php" class="nav-link">Home</a>
                <a href="products.php" class="nav-link">Products</a>
                <a href="categories.php" class="nav-link">Categories</a>
                <a href="about.php" class="nav-link">About</a>
                <a href="contact.php" class="nav-link">Contact</a>
                
                <a href="profile.php" class="nav-link">
                    <i class="fas fa-user"></i> Profile
                </a>
                <a href="orders.php" class="nav-link">
                    <i class="fas fa-box"></i> Orders
                </a>
                <a href="cart.php" class="nav-link">
                    <i class="fas fa-shopping-cart"></i> Cart
                </a>
                <button onclick="logout()" class="btn btn-outline">Logout</button>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main class="page-content">
        <!-- Page Header -->
        <section class="page-header">
            <div class="container">
                <h1>Shopping Cart</h1>
                <p>Review your items and proceed to checkout</p>
            </div>
        </section>

        <!-- Cart Content -->
        <section class="section">
            <div class="container">
                <div class="cart-layout">
                    <!-- Cart Items -->
                    <div class="cart-items">
                        <div class="cart-header">
                            <h2>Your Cart</h2>
                            <button class="btn btn-outline btn-sm" onclick="clearCart()">Clear Cart</button>
                        </div>
                        
                        <div class="cart-list" id="cartItems">
                            <div class="text-center py-8">
                                <div class="spinner"></div>
                                <p class="mt-4">Loading your cart...</p>
                            </div>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="cart-summary">
                        <div class="summary-card">
                            <h3>Order Summary</h3>
                            
                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span id="subtotal">₹0.00</span>
                            </div>
                            
                            <div class="summary-row">
                                <span>Tax (18%)</span>
                                <span id="tax">₹0.00</span>
                            </div>
                            
                            <div class="summary-divider"></div>
                            
                            <div class="summary-row total">
                                <span>Total</span>
                                <span id="total">₹0.00</span>
                            </div>
                            
                            <!-- Coupon Code -->
                            <div class="coupon-section">
                                <h4>Have a coupon?</h4>
                                <form class="coupon-form" id="couponForm">
                                    <div class="input-group">
                                        <input type="text" id="couponCode" placeholder="Enter coupon code" required>
                                        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                                    </div>
                                </form>
                                <div id="couponMessage"></div>
                            </div>
                            
                            <!-- Checkout Button -->
                            <button class="btn btn-primary btn-full btn-lg" id="checkoutBtn" onclick="proceedToCheckout()">
                                <i class="fas fa-lock"></i>
                                Proceed to Checkout
                            </button>
                            
                            <!-- Security Info -->
                            <div class="security-info">
                                <i class="fas fa-shield-alt"></i>
                                <span>Secure checkout powered by SSL encryption</span>
                            </div>
                        </div>

                        <!-- Trust Badges -->
                        <div class="trust-badges">
                            <div class="badge">
                                <i class="fas fa-check-circle text-success"></i>
                                <span>100% Secure Payment</span>
                            </div>
                            <div class="badge">
                                <i class="fas fa-redo text-primary"></i>
                                <span>7-Day Refund Policy</span>
                            </div>
                            <div class="badge">
                                <i class="fas fa-download text-info"></i>
                                <span>Instant Download</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Recommended Products -->
        <section class="section bg-gray-50">
            <div class="container">
                <h2 class="section-title">You May Also Like</h2>
                <div class="product-grid" id="recommendedProducts">
                    <div class="text-center py-8">
                        <div class="spinner"></div>
                        <p class="mt-4">Loading recommendations...</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Bottom Navigation (Mobile) -->
    <nav class="bottom-nav">
        <ul class="bottom-nav-list">
            <li class="bottom-nav-item">
                <a href="index.php" class="bottom-nav-link" data-page="home">
                    <i class="fas fa-home bottom-nav-icon"></i>
                    <span>Home</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="products.php" class="bottom-nav-link" data-page="products">
                    <i class="fas fa-shopping-bag bottom-nav-icon"></i>
                    <span>Products</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="cart.php" class="bottom-nav-link active" data-page="cart">
                    <i class="fas fa-shopping-cart bottom-nav-icon"></i>
                    <span>Cart</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="profile.php" class="bottom-nav-link" data-page="profile">
                    <i class="fas fa-user bottom-nav-icon"></i>
                    <span>Profile</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Scripts -->
    <script src="assets/js/app.js"></script>
    <script>
        let cartData = null;
        let appliedCoupon = null;

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadCart();
            loadRecommendedProducts();
            initializeEventListeners();
        });

        function initializeEventListeners() {
            // Coupon form
            document.getElementById('couponForm').addEventListener('submit', function(e) {
                e.preventDefault();
                applyCoupon();
            });
        }

        async function loadCart() {
            try {
                const response = await fetch('api/cart.php?action=get');
                const data = await response.json();
                
                if (data.success) {
                    cartData = data;
                    renderCartItems(data.cart_items);
                    updateOrderSummary(data.summary);
                } else {
                    showEmptyCart();
                }
            } catch (error) {
                console.error('Error loading cart:', error);
                showError('Failed to load cart. Please try again.');
            }
        }

        function renderCartItems(items) {
            const container = document.getElementById('cartItems');
            
            if (items.length === 0) {
                showEmptyCart();
                return;
            }
            
            container.innerHTML = items.map(item => `
                <div class="cart-item" data-product-id="${item.product_id}">
                    <div class="item-image">
                        ${item.image_url ? `<img src="${item.image_url}" alt="${item.name}">` : '<div class="placeholder-image"></div>'}
                    </div>
                    
                    <div class="item-details">
                        <h3 class="item-name">${item.name}</h3>
                        <p class="item-category">${item.category_name}</p>
                        <div class="item-price">${item.price_formatted}</div>
                    </div>
                    
                    <div class="item-quantity">
                        <div class="quantity-controls">
                            <button class="quantity-btn" onclick="updateQuantity(${item.product_id}, ${item.quantity - 1})" 
                                    ${item.quantity <= 1 ? 'disabled' : ''}>
                                <i class="fas fa-minus"></i>
                            </button>
                            <span class="quantity-value">${item.quantity}</span>
                            <button class="quantity-btn" onclick="updateQuantity(${item.product_id}, ${item.quantity + 1})">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="item-total">
                        <div class="total-price">${item.item_total_formatted}</div>
                        <button class="remove-btn" onclick="removeFromCart(${item.product_id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `).join('');
        }

        function showEmptyCart() {
            const container = document.getElementById('cartItems');
            container.innerHTML = `
                <div class="empty-cart">
                    <div class="empty-cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h3>Your cart is empty</h3>
                    <p>Add some products to get started!</p>
                    <a href="products.php" class="btn btn-primary">Continue Shopping</a>
                </div>
            `;
            
            // Disable checkout button
            document.getElementById('checkoutBtn').disabled = true;
            
            // Reset summary
            updateOrderSummary({
                subtotal: 0,
                tax_amount: 0,
                total_amount: 0,
                subtotal_formatted: '₹0.00',
                tax_amount_formatted: '₹0.00',
                total_amount_formatted: '₹0.00'
            });
        }

        function updateOrderSummary(summary) {
            document.getElementById('subtotal').textContent = summary.subtotal_formatted;
            document.getElementById('tax').textContent = summary.tax_amount_formatted;
            document.getElementById('total').textContent = summary.total_amount_formatted;
            
            // Update cart count in navigation
            document.querySelectorAll('.cart-count').forEach(element => {
                element.textContent = summary.total_items;
            });
        }

        async function updateQuantity(productId, newQuantity) {
            if (newQuantity < 1) return;
            
            try {
                showLoading(document.querySelector(`[data-product-id="${productId}"] .quantity-controls`));
                
                const response = await fetch('api/cart.php?action=update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ product_id: productId, quantity: newQuantity })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    loadCart(); // Reload cart
                } else {
                    showToast(data.error || 'Failed to update quantity', 'error');
                }
            } catch (error) {
                console.error('Error updating quantity:', error);
                showToast('Network error. Please try again.', 'error');
            }
        }

        async function removeFromCart(productId) {
            if (!confirm('Are you sure you want to remove this item?')) return;
            
            try {
                const response = await fetch(`api/cart.php?action=remove&product_id=${productId}`, {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message, 'success');
                    loadCart(); // Reload cart
                } else {
                    showToast(data.error || 'Failed to remove item', 'error');
                }
            } catch (error) {
                console.error('Error removing item:', error);
                showToast('Network error. Please try again.', 'error');
            }
        }

        async function clearCart() {
            if (!cartData || cartData.cart_items.length === 0) return;
            
            if (!confirm('Are you sure you want to clear your entire cart?')) return;
            
            try {
                const response = await fetch('api/cart.php?action=clear', {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message, 'success');
                    loadCart(); // Reload cart
                } else {
                    showToast(data.error || 'Failed to clear cart', 'error');
                }
            } catch (error) {
                console.error('Error clearing cart:', error);
                showToast('Network error. Please try again.', 'error');
            }
        }

        async function applyCoupon() {
            const couponCode = document.getElementById('couponCode').value.trim();
            const messageDiv = document.getElementById('couponMessage');
            
            if (!couponCode) {
                showCouponMessage('Please enter a coupon code', 'error');
                return;
            }
            
            try {
                const response = await fetch('api/coupons.php?action=apply', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ code: couponCode })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    appliedCoupon = data.coupon;
                    showCouponMessage('Coupon applied successfully!', 'success');
                    loadCart(); // Reload to update totals
                } else {
                    showCouponMessage(data.error || 'Invalid coupon code', 'error');
                }
            } catch (error) {
                console.error('Error applying coupon:', error);
                showCouponMessage('Network error. Please try again.', 'error');
            }
        }

        function showCouponMessage(message, type) {
            const messageDiv = document.getElementById('couponMessage');
            messageDiv.className = `coupon-message ${type}`;
            messageDiv.textContent = message;
            
            setTimeout(() => {
                messageDiv.textContent = '';
                messageDiv.className = '';
            }, 5000);
        }

        function proceedToCheckout() {
            if (!cartData || cartData.cart_items.length === 0) {
                showToast('Your cart is empty', 'warning');
                return;
            }
            
            // Store cart data in session storage for checkout page
            sessionStorage.setItem('checkoutData', JSON.stringify({
                items: cartData.cart_items,
                summary: cartData.summary,
                coupon: appliedCoupon
            }));
            
            // Redirect to checkout
            window.location.href = 'checkout.php';
        }

        async function loadRecommendedProducts() {
            try {
                const response = await fetch('api/products.php?action=featured&limit=4');
                const data = await response.json();
                
                if (data.success) {
                    renderRecommendedProducts(data.products);
                }
            } catch (error) {
                console.error('Error loading recommended products:', error);
            }
        }

        function renderRecommendedProducts(products) {
            const container = document.getElementById('recommendedProducts');
            
            if (products.length === 0) {
                container.innerHTML = '<div class="text-center py-8"><p>No recommendations available</p></div>';
                return;
            }
            
            container.innerHTML = products.map(product => `
                <div class="product-card">
                    ${product.image_url ? `<img src="${product.image_url}" alt="${product.name}" class="product-image">` : '<div class="product-image bg-gray-200"></div>'}
                    <div class="product-content">
                        <h3 class="product-title">${product.name}</h3>
                        <p class="product-category">${product.category_name || 'Uncategorized'}</p>
                        <div class="product-price">${product.price_formatted}</div>
                    </div>
                    <div class="product-actions">
                        <a href="product.php?id=${product.id}" class="btn btn-outline btn-sm">View Details</a>
                        <button class="btn btn-primary btn-sm" onclick="addToCart(${product.id})">
                            <i class="fas fa-shopping-cart"></i> Add to Cart
                        </button>
                    </div>
                </div>
            `).join('');
        }

        function showError(message) {
            const container = document.getElementById('cartItems');
            container.innerHTML = `
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <p>${message}</p>
                    <button class="btn btn-primary btn-sm" onclick="loadCart()">Try Again</button>
                </div>
            `;
        }

        function showLoading(element) {
            if (element) {
                element.style.opacity = '0.5';
                element.style.pointerEvents = 'none';
            }
        }
    </script>

    <style>
        .page-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
            padding: 3rem 0;
            text-align: center;
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: white;
        }

        .page-header p {
            font-size: 1.125rem;
            opacity: 0.9;
            margin-bottom: 0;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2rem;
            margin-top: 2rem;
        }

        .cart-items {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow);
            overflow: hidden;
        }

        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .cart-header h2 {
            font-size: 1.5rem;
            margin-bottom: 0;
        }

        .cart-list {
            padding: 1.5rem;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto auto;
            gap: 1.5rem;
            align-items: center;
            padding: 1.5rem 0;
            border-bottom: 1px solid var(--gray-100);
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 100px;
            height: 100px;
            border-radius: var(--border-radius);
            overflow: hidden;
            background: var(--gray-200);
        }

        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .placeholder-image {
            width: 100%;
            height: 100%;
            background: var(--gray-200);
        }

        .item-details h3 {
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--gray-900);
        }

        .item-category {
            color: var(--gray-600);
            font-size: 0.875rem;
            margin-bottom: 0.75rem;
        }

        .item-price {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            border: 1px solid var(--gray-300);
            border-radius: var(--border-radius);
            overflow: hidden;
        }

        .quantity-btn {
            padding: 0.5rem;
            border: none;
            background: white;
            color: var(--gray-600);
            cursor: pointer;
            transition: var(--transition);
        }

        .quantity-btn:hover:not(:disabled) {
            background: var(--gray-100);
        }

        .quantity-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .quantity-value {
            padding: 0.5rem 1rem;
            font-weight: 500;
            min-width: 40px;
            text-align: center;
            border-left: 1px solid var(--gray-300);
            border-right: 1px solid var(--gray-300);
        }

        .item-total {
            text-align: right;
        }

        .total-price {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .remove-btn {
            padding: 0.5rem;
            border: none;
            background: none;
            color: var(--danger-color);
            cursor: pointer;
            border-radius: var(--border-radius);
            transition: var(--transition);
        }

        .remove-btn:hover {
            background: #fef2f2;
        }

        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
        }

        .empty-cart-icon {
            font-size: 4rem;
            color: var(--gray-300);
            margin-bottom: 1.5rem;
        }

        .empty-cart h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--gray-900);
        }

        .empty-cart p {
            color: var(--gray-600);
            margin-bottom: 2rem;
        }

        .cart-summary {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .summary-card {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow);
            padding: 2rem;
        }

        .summary-card h3 {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
            color: var(--gray-900);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
        }

        .summary-row.total {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--gray-900);
            padding-top: 1rem;
        }

        .summary-divider {
            height: 1px;
            background: var(--gray-200);
            margin: 1rem 0;
        }

        .coupon-section {
            margin: 2rem 0;
            padding-top: 2rem;
            border-top: 1px solid var(--gray-200);
        }

        .coupon-section h4 {
            font-size: 1rem;
            margin-bottom: 1rem;
            color: var(--gray-700);
        }

        .coupon-form {
            display: flex;
            gap: 0.5rem;
        }

        .coupon-form input {
            flex: 1;
            padding: 0.75rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--border-radius);
            font-size: 0.875rem;
        }

        .coupon-message {
            margin-top: 0.5rem;
            font-size: 0.875rem;
            padding: 0.5rem;
            border-radius: var(--border-radius);
        }

        .coupon-message.success {
            background: #f0fdf4;
            color: #16a34a;
        }

        .coupon-message.error {
            background: #fef2f2;
            color: #dc2626;
        }

        .security-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1.5rem;
            padding: 1rem;
            background: #f0fdf4;
            border-radius: var(--border-radius);
            font-size: 0.875rem;
            color: #16a34a;
        }

        .trust-badges {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow);
            padding: 1.5rem;
        }

        .badge {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--gray-100);
            font-size: 0.875rem;
        }

        .badge:last-child {
            border-bottom: none;
        }

        .error-message {
            text-align: center;
            padding: 2rem;
            color: var(--danger-color);
        }

        .error-message i {
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 1024px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }

            .cart-summary {
                position: sticky;
                bottom: 80px;
                background: white;
                padding: 1rem;
                border-radius: var(--border-radius-lg);
                box-shadow: 0 -4px 6px rgba(0,0,0,0.1);
            }
        }

        @media (max-width: 768px) {
            .page-header {
                padding: 2rem 0;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .cart-item {
                grid-template-columns: 80px 1fr;
                gap: 1rem;
            }

            .item-image {
                width: 80px;
                height: 80px;
            }

            .item-quantity,
            .item-total {
                grid-column: 2;
                margin-top: 0.5rem;
            }

            .item-total {
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .summary-card {
                padding: 1.5rem;
            }

            .coupon-form {
                flex-direction: column;
            }

            .cart-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
        }

        @media (max-width: 480px) {
            .cart-list {
                padding: 1rem;
            }

            .cart-item {
                padding: 1rem 0;
            }

            .summary-card {
                padding: 1rem;
            }
        }
    </style>
</body>
</html>
