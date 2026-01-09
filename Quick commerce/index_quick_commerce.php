<?php
require_once 'includes/functions.php';
startSecureSession();
$pageTitle = 'Quick Commerce - Groceries & Essentials Delivered in Minutes';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Get groceries, vegetables, fruits, dairy, and essentials delivered in 10-30 minutes. Quick delivery service in your area.">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/quick_commerce.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="quick-commerce-body">
    <!-- Location Header -->
    <header class="location-header">
        <div class="container">
            <div class="location-selector">
                <div class="location-info" id="selectedLocation">
                    <i class="fas fa-map-marker-alt"></i>
                    <div class="location-text">
                        <span class="location-label">Deliver to</span>
                        <span class="location-address">Select Location</span>
                    </div>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <button class="change-location-btn" onclick="openLocationModal()">
                    Change
                </button>
            </div>
            
            <div class="header-actions">
                <?php if (isLoggedIn()): ?>
                    <div class="user-info">
                        <span class="welcome-text">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                        <button class="btn btn-outline btn-sm" onclick="logout()">Logout</button>
                    </div>
                <?php else: ?>
                    <button class="btn btn-primary btn-sm" onclick="showLoginModal()">Login</button>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Navigation -->
    <nav class="main-nav">
        <div class="container">
            <div class="nav-brand">
                <i class="fas fa-bolt"></i>
                <span>Quick Commerce</span>
            </div>
            
            <div class="nav-search">
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="search" placeholder="Search for products..." id="mainSearch">
                    <button class="search-btn" onclick="performSearch()">Search</button>
                </div>
            </div>
            
            <div class="nav-actions">
                <button class="dark-mode-toggle" aria-label="Toggle dark mode">
                    <i class="fas fa-moon"></i>
                </button>
                <a href="cart.php" class="cart-link">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count">0</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-content">
                <div class="hero-text">
                    <h1 class="hero-title">
                        Groceries & Essentials
                        <span class="highlight">Delivered in Minutes</span>
                    </h1>
                    <p class="hero-subtitle">
                        Fresh vegetables, fruits, dairy, bakery items and more. 
                        Get everything you need delivered in 10-30 minutes.
                    </p>
                    <div class="hero-stats">
                        <div class="stat-item">
                            <span class="stat-number">10-30</span>
                            <span class="stat-label">Minutes Delivery</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">5000+</span>
                            <span class="stat-label">Products</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">24/7</span>
                            <span class="stat-label">Available</span>
                        </div>
                    </div>
                    <div class="hero-actions">
                        <button class="btn btn-primary btn-lg" onclick="scrollToCategories()">
                            <i class="fas fa-shopping-basket"></i>
                            Start Shopping
                        </button>
                        <button class="btn btn-outline btn-lg" onclick="showHowItWorks()">
                            <i class="fas fa-play-circle"></i>
                            How it Works
                        </button>
                    </div>
                </div>
                <div class="hero-image">
                    <div class="delivery-animation">
                        <div class="delivery-bike">
                            <i class="fas fa-motorcycle"></i>
                        </div>
                        <div class="delivery-path"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories-section" id="categoriesSection">
        <div class="container">
            <h2 class="section-title">Shop by Category</h2>
            <div class="categories-grid" id="categoriesGrid">
                <div class="text-center py-8">
                    <div class="spinner"></div>
                    <p class="mt-4">Loading categories...</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="featured-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Featured Products</h2>
                <a href="products.php" class="view-all-link">View All</a>
            </div>
            <div class="products-carousel" id="featuredProducts">
                <div class="text-center py-8">
                    <div class="spinner"></div>
                    <p class="mt-4">Loading products...</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Flash Sales -->
    <section class="flash-sales-section">
        <div class="container">
            <div class="section-header">
                <div class="flash-header">
                    <h2 class="section-title">
                        <i class="fas fa-bolt text-warning"></i>
                        Flash Deals
                    </h2>
                    <div class="flash-timer" id="flashTimer">
                        <span class="timer-label">Ends in:</span>
                        <div class="timer-display">
                            <span class="time-unit" id="flashHours">00</span>
                            <span class="time-separator">:</span>
                            <span class="time-unit" id="flashMinutes">00</span>
                            <span class="time-separator">:</span>
                            <span class="time-unit" id="flashSeconds">00</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flash-products" id="flashProducts">
                <div class="text-center py-8">
                    <div class="spinner"></div>
                    <p class="mt-4">Loading flash deals...</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="how-it-works">
        <div class="container">
            <h2 class="section-title">How Quick Commerce Works</h2>
            <div class="steps-grid">
                <div class="step-item">
                    <div class="step-icon">
                        <i class="fas fa-map-marked-alt"></i>
                    </div>
                    <h3>1. Select Location</h3>
                    <p>Choose your delivery address to see available stores and products</p>
                </div>
                <div class="step-item">
                    <div class="step-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h3>2. Add to Cart</h3>
                    <p>Browse products and add items to your cart</p>
                </div>
                <div class="step-item">
                    <div class="step-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3>3. Quick Checkout</h3>
                    <p>Pay securely and place your order</p>
                </div>
                <div class="step-item">
                    <div class="step-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <h3>4. Fast Delivery</h3>
                    <p>Get your order delivered in 10-30 minutes</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Benefits -->
    <section class="benefits-section">
        <div class="container">
            <div class="benefits-grid">
                <div class="benefit-item">
                    <div class="benefit-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>10-30 Minute Delivery</h3>
                    <p>Ultra-fast delivery to your doorstep</p>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <h3>Fresh & Quality</h3>
                    <p>Fresh produce and quality guaranteed</p>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Safe & Hygienic</h3>
                    <p>Contactless delivery and safety measures</p>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3>24/7 Support</h3>
                    <p>Round the clock customer support</p>
                </div>
            </div>
        </div>
    </section>

    <!-- App Download -->
    <section class="app-download">
        <div class="container">
            <div class="app-content">
                <div class="app-text">
                    <h2>Get the Quick Commerce App</h2>
                    <p>Order on the go with our mobile app. Exclusive app-only deals and faster checkout.</p>
                    <div class="app-buttons">
                        <a href="#" class="app-btn">
                            <i class="fab fa-google-play"></i>
                            <span>
                                <small>Get it on</small>
                                Google Play
                            </span>
                        </a>
                        <a href="#" class="app-btn">
                            <i class="fab fa-apple"></i>
                            <span>
                                <small>Download on the</small>
                                App Store
                            </span>
                        </a>
                    </div>
                </div>
                <div class="app-qr">
                    <div class="qr-code">
                        <i class="fas fa-qrcode"></i>
                    </div>
                    <p>Scan to download</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-brand">
                        <i class="fas fa-bolt"></i>
                        <span>Quick Commerce</span>
                    </div>
                    <p>Your trusted partner for quick grocery and essentials delivery.</p>
                    <div class="social-links">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="products.php">All Products</a></li>
                        <li><a href="categories.php">Categories</a></li>
                        <li><a href="offers.php">Offers & Deals</a></li>
                        <li><a href="about.php">About Us</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Customer Care</h4>
                    <ul>
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="faq.php">FAQ</a></li>
                        <li><a href="returns.php">Returns & Refunds</a></li>
                        <li><a href="terms.php">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Get in Touch</h4>
                    <div class="contact-info">
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <span>1800-123-4567</span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <span>support@quickcommerce.com</span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-clock"></i>
                            <span>24/7 Support</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Quick Commerce. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Location Modal -->
    <div class="modal" id="locationModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Select Your Location</h3>
                <button class="modal-close" onclick="closeLocationModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="location-options">
                    <button class="location-option" onclick="detectCurrentLocation()">
                        <i class="fas fa-location-arrow"></i>
                        <div>
                            <h4>Use Current Location</h4>
                            <p>Detect your current location automatically</p>
                        </div>
                    </button>
                    
                    <div class="location-search">
                        <input type="text" placeholder="Search for your area or pincode..." id="locationSearch">
                        <div class="search-results" id="locationSearchResults"></div>
                    </div>
                    
                    <div class="popular-areas">
                        <h4>Popular Areas</h4>
                        <div class="areas-grid" id="popularAreas">
                            <div class="text-center py-4">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Login Modal -->
    <div class="modal" id="loginModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Login / Sign Up</h3>
                <button class="modal-close" onclick="closeLoginModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="auth-tabs">
                    <button class="tab-btn active" onclick="switchAuthTab('login')">Login</button>
                    <button class="tab-btn" onclick="switchAuthTab('register')">Sign Up</button>
                </div>
                
                <form class="auth-form" id="loginForm">
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" placeholder="Enter your phone number" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" placeholder="Enter your password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">Login</button>
                    <div class="auth-footer">
                        <a href="#" class="forgot-link">Forgot Password?</a>
                    </div>
                </form>
                
                <form class="auth-form" id="registerForm" style="display: none;">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" placeholder="Enter your name" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" placeholder="Enter your phone number" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" placeholder="Enter your email" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" placeholder="Create a password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">Sign Up</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation (Mobile) -->
    <nav class="bottom-nav">
        <ul class="bottom-nav-list">
            <li class="bottom-nav-item">
                <a href="index.php" class="bottom-nav-link active" data-page="home">
                    <i class="fas fa-home bottom-nav-icon"></i>
                    <span>Home</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="products.php" class="bottom-nav-link" data-page="products">
                    <i class="fas fa-th-large bottom-nav-icon"></i>
                    <span>Products</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="cart.php" class="bottom-nav-link" data-page="cart">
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
    <script src="assets/js/quick_commerce.js"></script>
    <script>
        // Initialize Quick Commerce
        document.addEventListener('DOMContentLoaded', function() {
            initializeQuickCommerce();
        });

        function initializeQuickCommerce() {
            loadCategories();
            loadFeaturedProducts();
            loadFlashSales();
            loadPopularAreas();
            initializeLocationServices();
            startFlashSaleTimer();
        }

        function loadCategories() {
            fetch('api/products_quick_commerce.php?action=categories')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderCategories(data.categories);
                    }
                })
                .catch(error => console.error('Error loading categories:', error));
        }

        function renderCategories(categories) {
            const container = document.getElementById('categoriesGrid');
            
            if (categories.length === 0) {
                container.innerHTML = '<div class="text-center py-8"><p>No categories available</p></div>';
                return;
            }
            
            container.innerHTML = categories.map(category => `
                <div class="category-card" onclick="selectCategory(${category.id})">
                    <div class="category-icon">
                        ${category.icon || '🛒'}
                    </div>
                    <div class="category-image">
                        ${category.image_url ? `<img src="${category.image_url}" alt="${category.name}">` : ''}
                    </div>
                    <h3 class="category-name">${category.name}</h3>
                    <p class="category-count">${category.product_count || 0} products</p>
                </div>
            `).join('');
        }

        function loadFeaturedProducts() {
            fetch('api/products_quick_commerce.php?action=featured&limit=10')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderFeaturedProducts(data.products);
                    }
                })
                .catch(error => console.error('Error loading featured products:', error));
        }

        function renderFeaturedProducts(products) {
            const container = document.getElementById('featuredProducts');
            
            if (products.length === 0) {
                container.innerHTML = '<div class="text-center py-8"><p>No products available</p></div>';
                return;
            }
            
            container.innerHTML = `
                <div class="products-slider">
                    ${products.map(product => createProductCard(product)).join('')}
                </div>
            `;
        }

        function loadFlashSales() {
            fetch('api/products_quick_commerce.php?action=flash_sales')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderFlashSales(data.flash_sales);
                    }
                })
                .catch(error => console.error('Error loading flash sales:', error));
        }

        function renderFlashSales(flashSales) {
            const container = document.getElementById('flashProducts');
            
            if (flashSales.length === 0) {
                container.innerHTML = '<div class="text-center py-8"><p>No flash deals available</p></div>';
                return;
            }
            
            container.innerHTML = flashSales.map(sale => `
                <div class="flash-product-card">
                    <div class="flash-badge">
                        <i class="fas fa-bolt"></i>
                        <span>${sale.discount_percentage}% OFF</span>
                    </div>
                    <div class="product-image">
                        ${sale.image_url ? `<img src="${sale.image_url}" alt="${sale.name}">` : ''}
                    </div>
                    <div class="product-info">
                        <h4 class="product-name">${sale.name}</h4>
                        <div class="price-info">
                            <span class="sale-price">${sale.sale_price_formatted}</span>
                            <span class="original-price">${sale.original_price_formatted}</span>
                        </div>
                        <div class="stock-info">
                            <span>Only ${sale.stock_available} left</span>
                            <span>Ends in ${Math.floor(sale.ends_in_minutes)} min</span>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-sm" onclick="addToCart(${sale.product_id})">
                        <i class="fas fa-cart-plus"></i> Add
                    </button>
                </div>
            `).join('');
        }

        function createProductCard(product) {
            return `
                <div class="product-card">
                    ${product.flash_sale ? `
                        <div class="flash-badge">
                            <i class="fas fa-bolt"></i>
                            <span>${product.flash_sale.discount_percentage}% OFF</span>
                        </div>
                    ` : ''}
                    <div class="product-image">
                        ${product.image_url ? `<img src="${product.image_url}" alt="${product.name}">` : ''}
                        ${!product.is_in_stock ? '<div class="out-of-stock">Out of Stock</div>' : ''}
                    </div>
                    <div class="product-info">
                        <h4 class="product-name">${product.name}</h4>
                        <p class="product-category">${product.category_name}</p>
                        <div class="product-meta">
                            <span class="product-unit">${product.unit_display}</span>
                            <span class="delivery-time">${product.estimated_delivery_time}</span>
                        </div>
                        <div class="price-info">
                            ${product.discount_percentage > 0 ? `
                                <span class="original-price">${product.mrp_formatted}</span>
                            ` : ''}
                            <span class="current-price">${product.price_formatted}</span>
                            ${product.discount_percentage > 0 ? `
                                <span class="discount">${product.discount_percentage}% OFF</span>
                            ` : ''}
                        </div>
                    </div>
                    <button class="btn btn-primary btn-sm" onclick="addToCart(${product.id})" ${!product.is_in_stock ? 'disabled' : ''}>
                        <i class="fas fa-cart-plus"></i> Add
                    </button>
                </div>
            `;
        }

        function loadPopularAreas() {
            fetch('api/location.php?action=get_areas&city_id=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderPopularAreas(data.areas);
                    }
                })
                .catch(error => console.error('Error loading areas:', error));
        }

        function renderPopularAreas(areas) {
            const container = document.getElementById('popularAreas');
            
            container.innerHTML = areas.slice(0, 8).map(area => `
                <button class="area-card" onclick="selectArea(${area.id}, '${area.name}', ${area.latitude}, ${area.longitude})">
                    <h4>${area.name}</h4>
                    <p>${area.pincode}</p>
                </button>
            `).join('');
        }

        function startFlashSaleTimer() {
            setInterval(() => {
                const now = new Date();
                const endTime = new Date();
                endTime.setHours(23, 59, 59); // End of day
                
                const diff = endTime - now;
                
                if (diff > 0) {
                    const hours = Math.floor(diff / (1000 * 60 * 60));
                    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((diff % (1000 * 60)) / 1000);
                    
                    document.getElementById('flashHours').textContent = String(hours).padStart(2, '0');
                    document.getElementById('flashMinutes').textContent = String(minutes).padStart(2, '0');
                    document.getElementById('flashSeconds').textContent = String(seconds).padStart(2, '0');
                }
            }, 1000);
        }

        function scrollToCategories() {
            document.getElementById('categoriesSection').scrollIntoView({ behavior: 'smooth' });
        }

        function selectCategory(categoryId) {
            window.location.href = `products.php?category=${categoryId}`;
        }

        function selectArea(areaId, areaName, lat, lng) {
            localStorage.setItem('selectedArea', JSON.stringify({
                id: areaId,
                name: areaName,
                latitude: lat,
                longitude: lng
            }));
            
            updateLocationDisplay(areaName);
            closeLocationModal();
            loadProductsForArea(areaId);
        }

        function updateLocationDisplay(areaName) {
            const locationElement = document.getElementById('selectedLocation');
            locationElement.querySelector('.location-address').textContent = areaName;
        }

        function openLocationModal() {
            document.getElementById('locationModal').classList.add('active');
        }

        function closeLocationModal() {
            document.getElementById('locationModal').classList.remove('active');
        }

        function showLoginModal() {
            document.getElementById('loginModal').classList.add('active');
        }

        function closeLoginModal() {
            document.getElementById('loginModal').classList.remove('active');
        }

        function switchAuthTab(tab) {
            document.querySelectorAll('.auth-form').forEach(form => form.style.display = 'none');
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            
            document.getElementById(tab + 'Form').style.display = 'block';
            event.target.classList.add('active');
        }

        function performSearch() {
            const query = document.getElementById('mainSearch').value;
            if (query.trim()) {
                window.location.href = `products.php?search=${encodeURIComponent(query)}`;
            }
        }

        function showHowItWorks() {
            document.querySelector('.how-it-works').scrollIntoView({ behavior: 'smooth' });
        }

        // Search functionality
        document.getElementById('mainSearch').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performSearch();
            }
        });

        // Location search
        document.getElementById('locationSearch').addEventListener('input', function(e) {
            const query = e.target.value;
            if (query.length > 2) {
                searchLocations(query);
            }
        });

        function searchLocations(query) {
            fetch(`api/location.php?action=search_places&query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderLocationSearchResults(data.places);
                    }
                });
        }

        function renderLocationSearchResults(places) {
            const container = document.getElementById('locationSearchResults');
            
            if (places.length === 0) {
                container.innerHTML = '<p>No locations found</p>';
                return;
            }
            
            container.innerHTML = places.map(place => `
                <div class="search-result-item" onclick="selectLocationFromSearch('${place.place_id}')">
                    ${place.structured_formatting?.main_text || place.description}
                </div>
            `).join('');
        }

        function detectCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    position => {
                        const { latitude, longitude } = position.coords;
                        fetch(`api/location.php?action=detect_location&lat=${latitude}&lng=${longitude}`)
                            .then(response => response.json())
                            .then(data => {
                                if (data.success && data.location.area) {
                                    const area = data.location.area;
                                    selectArea(area.id, area.name, area.latitude, area.longitude);
                                } else {
                                    showToast('Service not available in your area', 'warning');
                                }
                            });
                    },
                    error => {
                        showToast('Unable to detect location', 'error');
                    }
                );
            } else {
                showToast('Geolocation not supported', 'error');
            }
        }

        function loadProductsForArea(areaId) {
            // Reload products for the selected area
            loadFeaturedProducts();
            loadFlashSales();
        }
    </script>
</body>
</html>
