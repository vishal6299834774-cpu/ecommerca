<?php
require_once 'includes/functions.php';
startSecureSession();

$pageTitle = 'Products - YBT Digital';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Browse our collection of premium digital products">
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
                    <li><a href="products.php" class="nav-link active">Products</a></li>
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
    <main class="page-content">
        <!-- Page Header -->
        <section class="page-header">
            <div class="container">
                <h1>All Products</h1>
                <p>Discover our complete collection of premium digital products</p>
            </div>
        </section>

        <!-- Filters and Products -->
        <section class="section">
            <div class="container">
                <div class="products-layout">
                    <!-- Filters Sidebar -->
                    <aside class="filters-sidebar">
                        <div class="filters-header">
                            <h3>Filters</h3>
                            <button class="btn btn-outline btn-sm" onclick="clearFilters()">Clear All</button>
                        </div>

                        <!-- Search -->
                        <div class="filter-section">
                            <h4>Search</h4>
                            <form class="search-form" onsubmit="handleSearch(event)">
                                <div class="input-group">
                                    <i class="fas fa-search"></i>
                                    <input type="search" placeholder="Search products..." id="searchInput">
                                </div>
                            </form>
                        </div>

                        <!-- Categories -->
                        <div class="filter-section">
                            <h4>Categories</h4>
                            <div class="category-filters" id="categoryFilters">
                                <div class="spinner"></div>
                            </div>
                        </div>

                        <!-- Price Range -->
                        <div class="filter-section">
                            <h4>Price Range</h4>
                            <form class="price-filter-form" onsubmit="handlePriceFilter(event)">
                                <div class="price-inputs">
                                    <input type="number" placeholder="Min" id="minPrice" min="0" step="0.01">
                                    <span>-</span>
                                    <input type="number" placeholder="Max" id="maxPrice" min="0" step="0.01">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm btn-full">Apply</button>
                            </form>
                        </div>

                        <!-- Sort -->
                        <div class="filter-section">
                            <h4>Sort By</h4>
                            <select class="form-control sort-select" id="sortSelect">
                                <option value="newest">Newest First</option>
                                <option value="price_low">Price: Low to High</option>
                                <option value="price_high">Price: High to Low</option>
                                <option value="popular">Most Popular</option>
                                <option value="name">Name: A to Z</option>
                            </select>
                        </div>
                    </aside>

                    <!-- Products Grid -->
                    <div class="products-main">
                        <!-- Results Header -->
                        <div class="results-header">
                            <div class="results-info">
                                <span id="resultsCount">Loading...</span>
                            </div>
                            <div class="view-toggle">
                                <button class="view-btn active" data-view="grid" onclick="setViewMode('grid')">
                                    <i class="fas fa-th"></i>
                                </button>
                                <button class="view-btn" data-view="list" onclick="setViewMode('list')">
                                    <i class="fas fa-list"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Products Container -->
                        <div class="products-container">
                            <div class="product-grid" id="productsGrid">
                                <div class="text-center py-8">
                                    <div class="spinner"></div>
                                    <p class="mt-4">Loading products...</p>
                                </div>
                            </div>
                        </div>

                        <!-- Pagination -->
                        <div class="pagination" id="pagination">
                            <!-- Pagination will be populated by JavaScript -->
                        </div>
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
                <a href="products.php" class="bottom-nav-link active" data-page="products">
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
        let currentFilters = {
            page: 1,
            category: null,
            price_min: null,
            price_max: null,
            sort: 'newest',
            search: null
        };

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadCategories();
            loadProducts();
            initializeEventListeners();
        });

        function initializeEventListeners() {
            // Sort change
            document.getElementById('sortSelect').addEventListener('change', function() {
                currentFilters.sort = this.value;
                currentFilters.page = 1;
                loadProducts();
            });

            // Search input with debounce
            const searchInput = document.getElementById('searchInput');
            const debouncedSearch = debounce(function(value) {
                currentFilters.search = value;
                currentFilters.page = 1;
                loadProducts();
            }, 500);

            searchInput.addEventListener('input', function() {
                debouncedSearch(this.value);
            });
        }

        function handleSearch(event) {
            event.preventDefault();
            const searchValue = document.getElementById('searchInput').value;
            currentFilters.search = searchValue;
            currentFilters.page = 1;
            loadProducts();
        }

        function handlePriceFilter(event) {
            event.preventDefault();
            const minPrice = document.getElementById('minPrice').value;
            const maxPrice = document.getElementById('maxPrice').value;
            
            currentFilters.price_min = minPrice || null;
            currentFilters.price_max = maxPrice || null;
            currentFilters.page = 1;
            loadProducts();
        }

        async function loadCategories() {
            try {
                const response = await fetch('api/products.php?action=categories');
                const data = await response.json();
                
                if (data.success) {
                    renderCategoryFilters(data.categories);
                }
            } catch (error) {
                console.error('Error loading categories:', error);
            }
        }

        function renderCategoryFilters(categories) {
            const container = document.getElementById('categoryFilters');
            container.innerHTML = categories.map(category => `
                <label class="checkbox-label">
                    <input type="radio" name="category" value="${category.id}" 
                           onchange="handleCategoryChange(${category.id})">
                    <span class="checkmark"></span>
                    ${category.name}
                </label>
            `).join('');
        }

        function handleCategoryChange(categoryId) {
            currentFilters.category = categoryId;
            currentFilters.page = 1;
            loadProducts();
        }

        async function loadProducts() {
            try {
                // Show loading
                const grid = document.getElementById('productsGrid');
                grid.innerHTML = '<div class="text-center py-8"><div class="spinner"></div><p class="mt-4">Loading products...</p></div>';

                const params = new URLSearchParams();
                Object.keys(currentFilters).forEach(key => {
                    if (currentFilters[key] !== null && currentFilters[key] !== undefined) {
                        params.append(key, currentFilters[key]);
                    }
                });

                const response = await fetch(`api/products.php?action=list&${params}`);
                const data = await response.json();
                
                if (data.success) {
                    renderProducts(data.products);
                    updatePagination(data.pagination);
                    updateResultsCount(data.pagination);
                } else {
                    grid.innerHTML = '<div class="text-center py-8"><p>Failed to load products</p></div>';
                }
            } catch (error) {
                console.error('Error loading products:', error);
                const grid = document.getElementById('productsGrid');
                grid.innerHTML = '<div class="text-center py-8"><p>Network error. Please try again.</p></div>';
            }
        }

        function renderProducts(products) {
            const grid = document.getElementById('productsGrid');
            
            if (products.length === 0) {
                grid.innerHTML = '<div class="text-center py-8"><p>No products found matching your criteria.</p></div>';
                return;
            }
            
            grid.innerHTML = products.map(product => `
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

        function updatePagination(pagination) {
            const container = document.getElementById('pagination');
            
            if (pagination.total_pages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let html = '<div class="d-flex justify-center gap-2 flex-wrap">';
            
            if (pagination.has_prev) {
                html += `<button class="btn btn-outline btn-sm" onclick="changePage(${pagination.current_page - 1})">Previous</button>`;
            }
            
            for (let i = 1; i <= pagination.total_pages; i++) {
                if (i === 1 || i === pagination.total_pages || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                    const activeClass = i === pagination.current_page ? 'btn-primary' : 'btn-outline';
                    html += `<button class="btn ${activeClass} btn-sm" onclick="changePage(${i})">${i}</button>`;
                } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
                    html += '<span class="pagination-dots">...</span>';
                }
            }
            
            if (pagination.has_next) {
                html += `<button class="btn btn-outline btn-sm" onclick="changePage(${pagination.current_page + 1})">Next</button>`;
            }
            
            html += '</div>';
            container.innerHTML = html;
        }

        function updateResultsCount(pagination) {
            const countElement = document.getElementById('resultsCount');
            countElement.textContent = `Showing ${pagination.total_items} products`;
        }

        function changePage(page) {
            currentFilters.page = page;
            loadProducts();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function clearFilters() {
            currentFilters = {
                page: 1,
                category: null,
                price_min: null,
                price_max: null,
                sort: 'newest',
                search: null
            };
            
            // Reset form elements
            document.getElementById('searchInput').value = '';
            document.getElementById('minPrice').value = '';
            document.getElementById('maxPrice').value = '';
            document.getElementById('sortSelect').value = 'newest';
            
            // Clear category selection
            document.querySelectorAll('input[name="category"]').forEach(input => {
                input.checked = false;
            });
            
            loadProducts();
        }

        function setViewMode(mode) {
            const grid = document.getElementById('productsGrid');
            const viewButtons = document.querySelectorAll('.view-btn');
            
            viewButtons.forEach(btn => {
                btn.classList.toggle('active', btn.dataset.view === mode);
            });
            
            if (mode === 'list') {
                grid.classList.add('list-view');
            } else {
                grid.classList.remove('list-view');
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

        .products-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
            margin-top: 2rem;
        }

        .filters-sidebar {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow);
            padding: 1.5rem;
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .filters-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .filters-header h3 {
            font-size: 1.25rem;
            margin-bottom: 0;
        }

        .filter-section {
            margin-bottom: 2rem;
        }

        .filter-section h4 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--gray-700);
        }

        .input-group {
            position: relative;
        }

        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
        }

        .input-group input {
            padding-left: 45px;
        }

        .category-filters {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            cursor: pointer;
            font-size: 0.875rem;
            color: var(--gray-600);
        }

        .checkbox-label input[type="checkbox"],
        .checkbox-label input[type="radio"] {
            display: none;
        }

        .checkmark {
            width: 16px;
            height: 16px;
            border: 2px solid var(--gray-300);
            border-radius: 3px;
            margin-right: 8px;
            position: relative;
            transition: var(--transition);
        }

        .checkbox-label input[type="radio"] + .checkmark {
            border-radius: 50%;
        }

        .checkbox-label input:checked + .checkmark {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }

        .checkbox-label input:checked + .checkmark::after {
            content: '✓';
            position: absolute;
            top: -3px;
            left: 2px;
            color: white;
            font-size: 10px;
        }

        .price-inputs {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .price-inputs input {
            flex: 1;
        }

        .price-inputs span {
            color: var(--gray-500);
        }

        .products-main {
            min-height: 600px;
        }

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .results-info {
            color: var(--gray-600);
            font-size: 0.875rem;
        }

        .view-toggle {
            display: flex;
            gap: 0.5rem;
        }

        .view-btn {
            padding: 0.5rem;
            border: 1px solid var(--gray-300);
            background: white;
            color: var(--gray-600);
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
        }

        .view-btn:hover,
        .view-btn.active {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .products-container {
            margin-bottom: 2rem;
        }

        .product-grid.list-view {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .product-grid.list-view .product-card {
            display: flex;
            align-items: center;
            padding: 1rem;
        }

        .product-grid.list-view .product-image {
            width: 120px;
            height: 120px;
            border-radius: var(--border-radius);
            margin-right: 1.5rem;
        }

        .product-grid.list-view .product-content {
            flex: 1;
        }

        .product-grid.list-view .product-actions {
            margin-top: 0;
            margin-left: 1.5rem;
        }

        .pagination {
            margin-top: 2rem;
        }

        .pagination-dots {
            padding: 0 0.5rem;
            color: var(--gray-400);
        }

        @media (max-width: 1024px) {
            .products-layout {
                grid-template-columns: 1fr;
            }

            .filters-sidebar {
                position: static;
                margin-bottom: 2rem;
            }
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }

            .page-header p {
                font-size: 1rem;
            }

            .filters-sidebar {
                padding: 1rem;
            }

            .results-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }

            .product-grid.list-view .product-card {
                flex-direction: column;
                text-align: center;
            }

            .product-grid.list-view .product-image {
                width: 100%;
                height: 200px;
                margin-right: 0;
                margin-bottom: 1rem;
            }

            .product-grid.list-view .product-actions {
                margin-left: 0;
                margin-top: 1rem;
            }
        }

        @media (max-width: 480px) {
            .page-header {
                padding: 2rem 0;
            }

            .filters-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }

            .price-inputs {
                flex-direction: column;
            }

            .price-inputs span {
                display: none;
            }
        }
    </style>
</body>
</html>
