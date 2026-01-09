<?php
require_once 'includes/functions.php';
startSecureSession();

// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$pageTitle = 'Checkout - YBT Digital';

// Get checkout data from session storage (passed via JavaScript)
$checkoutData = null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Complete your purchase securely">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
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
                            <a href="cart.php" class="nav-link">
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
                <h1>Checkout</h1>
                <p>Complete your purchase securely</p>
            </div>
        </section>

        <!-- Checkout Content -->
        <section class="section">
            <div class="container">
                <div class="checkout-layout">
                    <!-- Checkout Form -->
                    <div class="checkout-form">
                        <!-- Progress Steps -->
                        <div class="checkout-progress">
                            <div class="progress-step active">
                                <div class="step-number">1</div>
                                <div class="step-label">Review Order</div>
                            </div>
                            <div class="progress-line"></div>
                            <div class="progress-step" id="paymentStep">
                                <div class="step-number">2</div>
                                <div class="step-label">Payment</div>
                            </div>
                            <div class="progress-line"></div>
                            <div class="progress-step" id="confirmationStep">
                                <div class="step-number">3</div>
                                <div class="step-label">Confirmation</div>
                            </div>
                        </div>

                        <!-- Order Review -->
                        <div class="checkout-section" id="orderReview">
                            <h2>Order Review</h2>
                            
                            <div class="order-items" id="orderItems">
                                <div class="text-center py-4">
                                    <div class="spinner"></div>
                                    <p class="mt-2">Loading order details...</p>
                                </div>
                            </div>

                            <div class="order-summary">
                                <div class="summary-row">
                                    <span>Subtotal</span>
                                    <span id="subtotal">₹0.00</span>
                                </div>
                                <div class="summary-row">
                                    <span>Tax (18%)</span>
                                    <span id="tax">₹0.00</span>
                                </div>
                                <div class="summary-row" id="discountRow" style="display: none;">
                                    <span>Discount</span>
                                    <span id="discount" class="text-success">-₹0.00</span>
                                </div>
                                <div class="summary-divider"></div>
                                <div class="summary-row total">
                                    <span>Total</span>
                                    <span id="total">₹0.00</span>
                                </div>
                            </div>

                            <div class="checkout-actions">
                                <a href="cart.php" class="btn btn-outline">
                                    <i class="fas fa-arrow-left"></i> Back to Cart
                                </a>
                                <button class="btn btn-primary btn-lg" id="proceedToPayment">
                                    Proceed to Payment
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Payment Section -->
                        <div class="checkout-section" id="paymentSection" style="display: none;">
                            <h2>Payment Method</h2>
                            
                            <div class="payment-methods">
                                <div class="payment-option active" data-method="razorpay">
                                    <div class="payment-radio">
                                        <input type="radio" name="payment_method" value="razorpay" checked>
                                    </div>
                                    <div class="payment-info">
                                        <div class="payment-logo">
                                            <i class="fas fa-credit-card"></i>
                                        </div>
                                        <div class="payment-details">
                                            <h4>Credit/Debit Card</h4>
                                            <p>Pay securely with Razorpay</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="payment-option" data-method="upi">
                                    <div class="payment-radio">
                                        <input type="radio" name="payment_method" value="upi">
                                    </div>
                                    <div class="payment-info">
                                        <div class="payment-logo">
                                            <i class="fas fa-mobile-alt"></i>
                                        </div>
                                        <div class="payment-details">
                                            <h4>UPI</h4>
                                            <p>Pay using any UPI app</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="payment-option" data-method="netbanking">
                                    <div class="payment-radio">
                                        <input type="radio" name="payment_method" value="netbanking">
                                    </div>
                                    <div class="payment-info">
                                        <div class="payment-logo">
                                            <i class="fas fa-university"></i>
                                        </div>
                                        <div class="payment-details">
                                            <h4>Net Banking</h4>
                                            <p>Pay from your bank account</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="payment-security">
                                <div class="security-badges">
                                    <div class="badge">
                                        <i class="fas fa-lock"></i>
                                        <span>SSL Encrypted</span>
                                    </div>
                                    <div class="badge">
                                        <i class="fas fa-shield-alt"></i>
                                        <span>Secure Payment</span>
                                    </div>
                                    <div class="badge">
                                        <i class="fas fa-credit-card"></i>
                                        <span>PCI DSS Compliant</span>
                                    </div>
                                </div>
                            </div>

                            <div class="checkout-actions">
                                <button class="btn btn-outline" id="backToReview">
                                    <i class="fas fa-arrow-left"></i> Back
                                </button>
                                <button class="btn btn-primary btn-lg" id="placeOrder">
                                    Place Order
                                    <i class="fas fa-lock"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Confirmation Section -->
                        <div class="checkout-section" id="confirmationSection" style="display: none;">
                            <div class="confirmation-content">
                                <div class="success-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <h2>Order Placed Successfully!</h2>
                                <p>Thank you for your purchase. Your order has been confirmed.</p>
                                
                                <div class="order-details">
                                    <div class="detail-row">
                                        <span>Order Number:</span>
                                        <strong id="orderNumber"></strong>
                                    </div>
                                    <div class="detail-row">
                                        <span>Total Amount:</span>
                                        <strong id="orderTotal"></strong>
                                    </div>
                                    <div class="detail-row">
                                        <span>Payment Status:</span>
                                        <strong class="text-success">Paid</strong>
                                    </div>
                                </div>

                                <div class="confirmation-actions">
                                    <a href="orders.php" class="btn btn-primary">
                                        <i class="fas fa-box"></i> View Orders
                                    </a>
                                    <a href="index.php" class="btn btn-outline">
                                        <i class="fas fa-home"></i> Continue Shopping
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Summary Sidebar -->
                    <div class="checkout-sidebar">
                        <div class="sidebar-card">
                            <h3>Order Summary</h3>
                            
                            <div class="sidebar-items" id="sidebarItems">
                                <!-- Items will be populated by JavaScript -->
                            </div>

                            <div class="sidebar-summary">
                                <div class="summary-row">
                                    <span>Subtotal</span>
                                    <span id="sidebarSubtotal">₹0.00</span>
                                </div>
                                <div class="summary-row">
                                    <span>Tax (18%)</span>
                                    <span id="sidebarTax">₹0.00</span>
                                </div>
                                <div class="summary-row" id="sidebarDiscountRow" style="display: none;">
                                    <span>Discount</span>
                                    <span id="sidebarDiscount" class="text-success">-₹0.00</span>
                                </div>
                                <div class="summary-divider"></div>
                                <div class="summary-row total">
                                    <span>Total</span>
                                    <span id="sidebarTotal">₹0.00</span>
                                </div>
                            </div>
                        </div>

                        <!-- Trust Indicators -->
                        <div class="trust-card">
                            <h4>Why Buy From Us?</h4>
                            <div class="trust-points">
                                <div class="trust-point">
                                    <i class="fas fa-check-circle text-success"></i>
                                    <span>Instant Download</span>
                                </div>
                                <div class="trust-point">
                                    <i class="fas fa-check-circle text-success"></i>
                                    <span>Secure Payment</span>
                                </div>
                                <div class="trust-point">
                                    <i class="fas fa-check-circle text-success"></i>
                                    <span>7-Day Refund</span>
                                </div>
                                <div class="trust-point">
                                    <i class="fas fa-check-circle text-success"></i>
                                    <span>Lifetime Updates</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Scripts -->
    <script src="assets/js/app.js"></script>
    <script>
        let checkoutData = null;
        let currentStep = 1;
        let orderId = null;

        // Initialize checkout
        document.addEventListener('DOMContentLoaded', function() {
            loadCheckoutData();
            initializeEventListeners();
        });

        function loadCheckoutData() {
            const storedData = sessionStorage.getItem('checkoutData');
            
            if (!storedData) {
                showToast('No checkout data found. Please start over.', 'error');
                window.location.href = 'cart.php';
                return;
            }

            checkoutData = JSON.parse(storedData);
            renderOrderItems();
            updateOrderSummary();
        }

        function initializeEventListeners() {
            // Payment method selection
            document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    document.querySelectorAll('.payment-option').forEach(option => {
                        option.classList.remove('active');
                    });
                    this.closest('.payment-option').classList.add('active');
                });
            });

            // Navigation buttons
            document.getElementById('proceedToPayment').addEventListener('click', proceedToPayment);
            document.getElementById('backToReview').addEventListener('click', backToReview);
            document.getElementById('placeOrder').addEventListener('click', placeOrder);
        }

        function renderOrderItems() {
            if (!checkoutData || !checkoutData.items) return;

            const container = document.getElementById('orderItems');
            const sidebarContainer = document.getElementById('sidebarItems');
            
            const itemsHtml = checkoutData.items.map(item => `
                <div class="order-item">
                    <div class="item-image">
                        ${item.image_url ? `<img src="${item.image_url}" alt="${item.name}">` : '<div class="placeholder-image"></div>'}
                    </div>
                    <div class="item-details">
                        <h4 class="item-name">${item.name}</h4>
                        <p class="item-category">${item.category_name}</p>
                        <div class="item-quantity">Quantity: ${item.quantity}</div>
                    </div>
                    <div class="item-price">${item.item_total_formatted}</div>
                </div>
            `).join('');

            const sidebarItemsHtml = checkoutData.items.map(item => `
                <div class="sidebar-item">
                    <div class="item-info">
                        <div class="item-name">${item.name}</div>
                        <div class="item-quantity">Qty: ${item.quantity}</div>
                    </div>
                    <div class="item-price">${item.item_total_formatted}</div>
                </div>
            `).join('');

            container.innerHTML = itemsHtml;
            sidebarContainer.innerHTML = sidebarItemsHtml;
        }

        function updateOrderSummary() {
            if (!checkoutData || !checkoutData.summary) return;

            const summary = checkoutData.summary;
            
            // Update main summary
            document.getElementById('subtotal').textContent = summary.subtotal_formatted;
            document.getElementById('tax').textContent = summary.tax_amount_formatted;
            document.getElementById('total').textContent = summary.total_amount_formatted;
            
            // Update sidebar summary
            document.getElementById('sidebarSubtotal').textContent = summary.subtotal_formatted;
            document.getElementById('sidebarTax').textContent = summary.tax_amount_formatted;
            document.getElementById('sidebarTotal').textContent = summary.total_amount_formatted;
            
            // Show discount if applied
            if (checkoutData.coupon && checkoutData.coupon.discount_amount > 0) {
                const discount = checkoutData.coupon.discount_amount;
                document.getElementById('discount').textContent = `-₹${discount.toFixed(2)}`;
                document.getElementById('sidebarDiscount').textContent = `-₹${discount.toFixed(2)}`;
                document.getElementById('discountRow').style.display = 'flex';
                document.getElementById('sidebarDiscountRow').style.display = 'flex';
            }
        }

        function proceedToPayment() {
            if (!checkoutData) {
                showToast('No checkout data found', 'error');
                return;
            }

            currentStep = 2;
            updateProgressSteps();
            showSection('paymentSection');
        }

        function backToReview() {
            currentStep = 1;
            updateProgressSteps();
            showSection('orderReview');
        }

        function placeOrder() {
            if (!checkoutData) {
                showToast('No checkout data found', 'error');
                return;
            }

            const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
            
            // Create order first
            createOrder(paymentMethod);
        }

        async function createOrder(paymentMethod) {
            const btn = document.getElementById('placeOrder');
            const originalText = btn.innerHTML;
            
            showLoading(btn);
            btn.innerHTML = '<div class="spinner"></div> Creating Order...';

            try {
                const response = await fetch('api/payments.php?action=create_order', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        items: checkoutData.items,
                        summary: checkoutData.summary,
                        coupon_code: checkoutData.coupon ? checkoutData.coupon.code : null
                    })
                });

                const data = await response.json();

                if (data.success) {
                    orderId = data.order_id;
                    processPayment(data.order_id, paymentMethod);
                } else {
                    showToast(data.error || 'Failed to create order', 'error');
                    hideLoading(btn, originalText);
                }
            } catch (error) {
                console.error('Order creation error:', error);
                showToast('Network error. Please try again.', 'error');
                hideLoading(btn, originalText);
            }
        }

        async function processPayment(orderId, paymentMethod) {
            const btn = document.getElementById('placeOrder');
            btn.innerHTML = '<div class="spinner"></div> Processing Payment...';

            try {
                const response = await fetch('api/payments.php?action=process_payment', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        order_id: orderId,
                        payment_method: paymentMethod
                    })
                });

                const data = await response.json();

                if (data.success && data.payment_method === 'razorpay') {
                    // Open Razorpay checkout
                    openRazorpayCheckout(data);
                } else {
                    showToast(data.error || 'Payment processing failed', 'error');
                    hideLoading(btn, originalText);
                }
            } catch (error) {
                console.error('Payment processing error:', error);
                showToast('Network error. Please try again.', 'error');
                hideLoading(btn, originalText);
            }
        }

        function openRazorpayCheckout(paymentData) {
            const options = {
                key: paymentData.key_id,
                amount: paymentData.amount,
                currency: paymentData.currency,
                name: paymentData.name,
                description: paymentData.description,
                order_id: paymentData.razorpay_order_id,
                handler: function(response) {
                    verifyPayment(response);
                },
                prefill: paymentData.prefill,
                theme: {
                    color: '#6366f1'
                }
            };

            const rzp = new Razorpay(options);
            rzp.open();
        }

        async function verifyPayment(response) {
            try {
                const verifyResponse = await fetch('api/payments.php?action=verify_payment', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        payment_method: 'razorpay',
                        payment_response: response
                    })
                });

                const data = await verifyResponse.json();

                if (data.success) {
                    showConfirmation(data.order_number, data.order_id);
                } else {
                    showToast(data.error || 'Payment verification failed', 'error');
                    window.location.href = 'cart.php';
                }
            } catch (error) {
                console.error('Payment verification error:', error);
                showToast('Network error. Please try again.', 'error');
                window.location.href = 'cart.php';
            }
        }

        function showConfirmation(orderNumber, orderId) {
            currentStep = 3;
            updateProgressSteps();
            showSection('confirmationSection');
            
            document.getElementById('orderNumber').textContent = orderNumber;
            document.getElementById('orderTotal').textContent = checkoutData.summary.total_amount_formatted;
            
            // Clear checkout data
            sessionStorage.removeItem('checkoutData');
            
            // Show success message
            showToast('Order placed successfully!', 'success');
        }

        function updateProgressSteps() {
            document.querySelectorAll('.progress-step').forEach((step, index) => {
                step.classList.toggle('active', index + 1 <= currentStep);
            });
        }

        function showSection(sectionId) {
            document.querySelectorAll('.checkout-section').forEach(section => {
                section.style.display = 'none';
            });
            document.getElementById(sectionId).style.display = 'block';
        }

        function showLoading(element) {
            if (element) {
                element.disabled = true;
            }
        }

        function hideLoading(element, originalText) {
            if (element) {
                element.disabled = false;
                element.innerHTML = originalText;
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

        .checkout-layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2rem;
            margin-top: 2rem;
        }

        .checkout-form {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow);
            padding: 2rem;
        }

        .checkout-progress {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 3rem;
            padding: 0 2rem;
        }

        .progress-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
        }

        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gray-200);
            color: var(--gray-600);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-bottom: 0.5rem;
            transition: var(--transition);
        }

        .progress-step.active .step-number {
            background: var(--primary-color);
            color: white;
        }

        .step-label {
            font-size: 0.875rem;
            color: var(--gray-600);
            text-align: center;
        }

        .progress-step.active .step-label {
            color: var(--primary-color);
            font-weight: 500;
        }

        .progress-line {
            flex: 1;
            height: 2px;
            background: var(--gray-200);
            margin: 0 1rem;
            margin-bottom: 2rem;
        }

        .checkout-section {
            margin-bottom: 2rem;
        }

        .checkout-section h2 {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--gray-900);
        }

        .order-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid var(--gray-100);
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 60px;
            height: 60px;
            border-radius: var(--border-radius);
            overflow: hidden;
            background: var(--gray-200);
        }

        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 0.25rem;
        }

        .item-category {
            font-size: 0.875rem;
            color: var(--gray-600);
            margin-bottom: 0.25rem;
        }

        .item-quantity {
            font-size: 0.875rem;
            color: var(--gray-500);
        }

        .item-price {
            font-weight: 600;
            color: var(--primary-color);
        }

        .order-summary {
            background: var(--gray-50);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin: 2rem 0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
        }

        .summary-row.total {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--gray-900);
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
        }

        .summary-divider {
            height: 1px;
            background: var(--gray-200);
            margin: 1rem 0;
        }

        .checkout-actions {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            margin-top: 2rem;
        }

        .payment-methods {
            margin-bottom: 2rem;
        }

        .payment-option {
            display: flex;
            align-items: center;
            padding: 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .payment-option:hover {
            border-color: var(--gray-300);
        }

        .payment-option.active {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.05);
        }

        .payment-radio {
            margin-right: 1rem;
        }

        .payment-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
        }

        .payment-logo {
            width: 40px;
            height: 40px;
            background: var(--gray-100);
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray-600);
        }

        .payment-details h4 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--gray-900);
        }

        .payment-details p {
            font-size: 0.875rem;
            color: var(--gray-600);
            margin: 0;
        }

        .payment-security {
            margin-top: 2rem;
        }

        .security-badges {
            display: flex;
            justify-content: center;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .badge {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: var(--gray-600);
        }

        .confirmation-content {
            text-align: center;
            padding: 2rem;
        }

        .success-icon {
            font-size: 4rem;
            color: var(--success-color);
            margin-bottom: 1.5rem;
        }

        .confirmation-content h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--gray-900);
        }

        .order-details {
            background: var(--gray-50);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin: 2rem 0;
            text-align: left;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
        }

        .confirmation-actions {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .checkout-sidebar {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .sidebar-card,
        .trust-card {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow);
            padding: 1.5rem;
        }

        .sidebar-card h3,
        .trust-card h4 {
            font-size: 1.125rem;
            margin-bottom: 1.5rem;
            color: var(--gray-900);
        }

        .sidebar-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--gray-100);
        }

        .sidebar-item:last-child {
            border-bottom: none;
        }

        .sidebar-summary {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gray-200);
        }

        .trust-points {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .trust-point {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.875rem;
            color: var(--gray-700);
        }

        @media (max-width: 1024px) {
            .checkout-layout {
                grid-template-columns: 1fr;
            }

            .checkout-sidebar {
                position: sticky;
                bottom: 80px;
            }
        }

        @media (max-width: 768px) {
            .page-header {
                padding: 2rem 0;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .checkout-form {
                padding: 1.5rem;
            }

            .checkout-progress {
                padding: 0 1rem;
            }

            .step-label {
                font-size: 0.75rem;
            }

            .progress-line {
                margin: 0 0.5rem;
            }

            .order-item {
                flex-direction: column;
                text-align: center;
                gap: 0.5rem;
            }

            .checkout-actions {
                flex-direction: column;
            }

            .security-badges {
                gap: 1rem;
            }

            .confirmation-actions {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .checkout-form {
                padding: 1rem;
            }

            .payment-info {
                flex-direction: column;
                text-align: center;
                gap: 0.5rem;
            }

            .payment-option {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>
</body>
</html>
