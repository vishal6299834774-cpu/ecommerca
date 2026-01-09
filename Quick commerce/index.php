<?php
require_once 'includes/functions.php';
startSecureSession();
$pageTitle = 'Home - YBT Digital';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="YBT Digital - Your trusted marketplace for premium digital products">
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
                        <?php if (isLoggedIn()): ?>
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
                        <?php else: ?>
                            <a href="login.php" class="btn btn-outline btn-sm">Login</a>
                            <a href="register.php" class="btn btn-primary btn-sm">Sign Up</a>
                        <?php endif; ?>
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
                
                <?php if (isLoggedIn()): ?>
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
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main>
        <!-- Hero Section -->
        <section class="hero">
            <div class="container">
                <div class="hero-content">
                    <h1 class="fade-in">Welcome to YBT Digital</h1>
                    <p class="fade-in">Discover premium digital products - software, templates, e-books, courses and more</p>
                    <div class="hero-actions fade-in">
                        <a href="products.php" class="btn btn-secondary btn-lg">
                            <i class="fas fa-rocket"></i> Explore Products
                        </a>
                        <a href="#featured" class="btn btn-outline btn-lg">
                            <i class="fas fa-star"></i> Featured Items
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Featured Products -->
        <section id="featured" class="section">
            <div class="container">
                <h2 class="section-title">Featured Products</h2>
                <div class="product-grid" id="featured-products">
                    <div class="text-center py-8">
                        <div class="spinner"></div>
                        <p class="mt-4">Loading featured products...</p>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <a href="products.php" class="btn btn-primary">View All Products</a>
                </div>
            </div>
        </section>

        <!-- Categories -->
        <section class="section bg-gray-50">
            <div class="container">
                <h2 class="section-title">Browse Categories</h2>
                <div class="category-grid" id="categories">
                    <div class="text-center py-8">
                        <div class="spinner"></div>
                        <p class="mt-4">Loading categories...</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonials -->
        <section class="section">
            <div class="container">
                <h2 class="section-title">What Our Customers Say</h2>
                <div class="testimonials-grid">
                    <div class="card">
                        <div class="card-body">
                            <div class="stars mb-3">
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                            </div>
                            <p>"Amazing digital products! The quality is outstanding and the customer support is excellent."</p>
                            <div class="testimonial-author mt-3">
                                <strong>Sarah Johnson</strong>
                                <span class="text-muted">Web Developer</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-body">
                            <div class="stars mb-3">
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                            </div>
                            <p>"Great marketplace for digital products. Found exactly what I needed at reasonable prices."</p>
                            <div class="testimonial-author mt-3">
                                <strong>Mike Chen</strong>
                                <span class="text-muted">Designer</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-body">
                            <div class="stars mb-3">
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                                <i class="fas fa-star text-warning"></i>
                            </div>
                            <p>"Instant downloads and secure payments. YBT Digital has become my go-to platform for digital resources."</p>
                            <div class="testimonial-author mt-3">
                                <strong>Emily Davis</strong>
                                <span class="text-muted">Content Creator</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ Section -->
        <section class="section bg-gray-50">
            <div class="container">
                <h2 class="section-title">Frequently Asked Questions</h2>
                <div class="faq-container">
                    <div class="faq-item">
                        <h4>What payment methods do you accept?</h4>
                        <p>We accept Razorpay, Stripe, and PayPal for secure payments.</p>
                    </div>
                    <div class="faq-item">
                        <h4>How do I download my purchased products?</h4>
                        <p>After successful payment, you can download your products from the Orders section in your profile.</p>
                    </div>
                    <div class="faq-item">
                        <h4>What is your refund policy?</h4>
                        <p>We offer a 7-day refund policy for digital products if they are not as described.</p>
                    </div>
                    <div class="faq-item">
                        <h4>Can I get updates for purchased products?</h4>
                        <p>Yes, you receive free updates for all purchased products for lifetime.</p>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <a href="faq.php" class="btn btn-outline">View All FAQs</a>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer bg-dark text-white">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>YBT Digital</h3>
                    <p>Your trusted marketplace for premium digital products</p>
                    <div class="social-links">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="products.php">Products</a></li>
                        <li><a href="categories.php">Categories</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="faq.php">FAQ</a></li>
                        <li><a href="support.php">Support Center</a></li>
                        <li><a href="terms.php">Terms of Service</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Newsletter</h4>
                    <p>Subscribe to get updates on new products and special offers</p>
                    <form class="newsletter-form">
                        <input type="email" placeholder="Your email" required>
                        <button type="submit" class="btn btn-primary">Subscribe</button>
                    </form>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> YBT Digital. All rights reserved.</p>
            </div>
        </div>
    </footer>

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
                    <i class="fas fa-shopping-bag bottom-nav-icon"></i>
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
    <script>
        // Load featured products
        async function loadFeaturedProducts() {
            try {
                const response = await fetch('api/products.php?action=featured&limit=8');
                const data = await response.json();
                
                if (data.success) {
                    renderFeaturedProducts(data.products);
                }
            } catch (error) {
                console.error('Error loading featured products:', error);
            }
        }

        function renderFeaturedProducts(products) {
            const container = document.getElementById('featured-products');
            if (!container) return;
            
            if (products.length === 0) {
                container.innerHTML = '<div class="text-center py-8"><p>No featured products available.</p></div>';
                return;
            }
            
            container.innerHTML = products.map(product => `
                <div class="product-card fade-in">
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

        // Load categories
        async function loadCategories() {
            try {
                const response = await fetch('api/products.php?action=categories');
                const data = await response.json();
                
                if (data.success) {
                    renderCategories(data.categories);
                }
            } catch (error) {
                console.error('Error loading categories:', error);
            }
        }

        function renderCategories(categories) {
            const container = document.getElementById('categories');
            if (!container) return;
            
            container.innerHTML = `
                <div class="category-grid">
                    ${categories.map(category => `
                        <div class="category-card">
                            ${category.image_url ? `<img src="${category.image_url}" alt="${category.name}" class="category-image">` : '<div class="category-image bg-gray-200"></div>'}
                            <h3 class="category-title">${category.name}</h3>
                            <p class="category-description">${category.description || ''}</p>
                            <a href="products.php?category=${category.id}" class="btn btn-outline btn-sm">Browse</a>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadFeaturedProducts();
            loadCategories();
        });
    </script>

    <style>
        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .category-card {
            background: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            text-align: center;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
        }

        .category-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--box-shadow-lg);
        }

        .category-image {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            object-fit: cover;
        }

        .category-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--gray-900);
        }

        .category-description {
            color: var(--gray-600);
            margin-bottom: 1.5rem;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .testimonial-author strong {
            display: block;
            color: var(--gray-900);
        }

        .testimonial-author span {
            font-size: 0.875rem;
        }

        .faq-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .faq-item h4 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .footer {
            margin-top: 4rem;
            padding: 3rem 0 1rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3,
        .footer-section h4 {
            color: white;
            margin-bottom: 1rem;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.5rem;
        }

        .footer-section a {
            color: var(--gray-400);
            transition: var(--transition);
        }

        .footer-section a:hover {
            color: white;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .social-links a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            color: white;
            transition: var(--transition);
        }

        .social-links a:hover {
            background: var(--primary-color);
        }

        .newsletter-form {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .newsletter-form input {
            flex: 1;
            padding: 0.5rem;
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.1);
            border-radius: var(--border-radius);
            color: white;
        }

        .newsletter-form input::placeholder {
            color: rgba(255,255,255,0.6);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: var(--gray-400);
        }

        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            
            .hero p {
                font-size: 1rem;
            }
            
            .hero-actions {
                flex-direction: column;
                gap: 1rem;
            }
            
            .category-grid,
            .testimonials-grid,
            .faq-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>
