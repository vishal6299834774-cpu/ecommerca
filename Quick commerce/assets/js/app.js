// YBT Digital - Main JavaScript Application

// Global Variables
let currentUser = null;
let cart = [];
let isDarkMode = false;

// Initialize App
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

function initializeApp() {
    checkAuthStatus();
    loadCart();
    initializeEventListeners();
    initializeDarkMode();
    initializeMobileMenu();
    initializeBottomNav();
}

// Authentication Functions
async function checkAuthStatus() {
    try {
        const response = await fetch('api/auth.php?action=check_auth');
        const data = await response.json();
        
        if (data.authenticated) {
            currentUser = data.user;
            updateAuthUI(true);
        } else {
            updateAuthUI(false);
        }
    } catch (error) {
        console.error('Auth check failed:', error);
        updateAuthUI(false);
    }
}

async function login(email, password) {
    try {
        const response = await fetch('api/auth.php?action=login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ email, password })
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentUser = data.user;
            updateAuthUI(true);
            showToast('Login successful!', 'success');
            setTimeout(() => {
                window.location.href = 'index.php';
            }, 1000);
        } else {
            showToast(data.error || 'Login failed', 'error');
        }
    } catch (error) {
        console.error('Login error:', error);
        showToast('Network error. Please try again.', 'error');
    }
}

async function register(name, email, password) {
    try {
        const response = await fetch('api/auth.php?action=register', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ name, email, password })
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentUser = data.user;
            updateAuthUI(true);
            showToast('Registration successful!', 'success');
            setTimeout(() => {
                window.location.href = 'index.php';
            }, 1000);
        } else {
            showToast(data.error || 'Registration failed', 'error');
        }
    } catch (error) {
        console.error('Registration error:', error);
        showToast('Network error. Please try again.', 'error');
    }
}

async function logout() {
    try {
        const response = await fetch('api/auth.php?action=logout');
        const data = await response.json();
        
        if (data.success) {
            currentUser = null;
            updateAuthUI(false);
            showToast('Logged out successfully', 'success');
            setTimeout(() => {
                window.location.href = 'index.php';
            }, 1000);
        }
    } catch (error) {
        console.error('Logout error:', error);
        showToast('Logout failed', 'error');
    }
}

function updateAuthUI(isLoggedIn) {
    const authButtons = document.querySelectorAll('.auth-button');
    const userMenu = document.querySelectorAll('.user-menu');
    const userNameElements = document.querySelectorAll('.user-name');
    
    authButtons.forEach(button => {
        button.style.display = isLoggedIn ? 'none' : 'block';
    });
    
    userMenu.forEach(menu => {
        menu.style.display = isLoggedIn ? 'block' : 'none';
    });
    
    userNameElements.forEach(element => {
        element.textContent = isLoggedIn ? currentUser.name : '';
    });
}

// Cart Functions
async function loadCart() {
    if (!currentUser) return;
    
    try {
        const response = await fetch('api/cart.php?action=get');
        const data = await response.json();
        
        if (data.success) {
            cart = data.cart_items;
            updateCartUI(data.summary);
        }
    } catch (error) {
        console.error('Cart load error:', error);
    }
}

async function addToCart(productId, quantity = 1) {
    if (!currentUser) {
        showToast('Please login to add items to cart', 'warning');
        return;
    }
    
    try {
        const response = await fetch('api/cart.php?action=add', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ product_id: productId, quantity })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            loadCart(); // Reload cart
        } else {
            showToast(data.error || 'Failed to add to cart', 'error');
        }
    } catch (error) {
        console.error('Add to cart error:', error);
        showToast('Network error. Please try again.', 'error');
    }
}

async function updateCartItem(productId, quantity) {
    try {
        const response = await fetch('api/cart.php?action=update', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ product_id: productId, quantity })
        });
        
        const data = await response.json();
        
        if (data.success) {
            loadCart(); // Reload cart
        } else {
            showToast(data.error || 'Failed to update cart', 'error');
        }
    } catch (error) {
        console.error('Update cart error:', error);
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
        console.error('Remove from cart error:', error);
        showToast('Network error. Please try again.', 'error');
    }
}

function updateCartUI(summary) {
    const cartCountElements = document.querySelectorAll('.cart-count');
    const cartTotalElements = document.querySelectorAll('.cart-total');
    
    cartCountElements.forEach(element => {
        element.textContent = summary.total_items;
    });
    
    cartTotalElements.forEach(element => {
        element.textContent = summary.total_amount_formatted;
    });
}

// Product Functions
async function loadProducts(filters = {}) {
    try {
        const params = new URLSearchParams(filters);
        const response = await fetch(`api/products.php?action=list&${params}`);
        const data = await response.json();
        
        if (data.success) {
            renderProducts(data.products);
            updatePagination(data.pagination);
        } else {
            showToast('Failed to load products', 'error');
        }
    } catch (error) {
        console.error('Products load error:', error);
        showToast('Network error. Please try again.', 'error');
    }
}

async function searchProducts(query) {
    try {
        const response = await fetch(`api/products.php?action=search&q=${encodeURIComponent(query)}`);
        const data = await response.json();
        
        if (data.success) {
            renderProducts(data.products);
            updatePagination(data.pagination);
        } else {
            showToast('Search failed', 'error');
        }
    } catch (error) {
        console.error('Search error:', error);
        showToast('Network error. Please try again.', 'error');
    }
}

function renderProducts(products) {
    const productGrid = document.querySelector('.product-grid');
    if (!productGrid) return;
    
    if (products.length === 0) {
        productGrid.innerHTML = '<div class="text-center py-8"><p>No products found.</p></div>';
        return;
    }
    
    productGrid.innerHTML = products.map(product => `
        <div class="product-card fade-in">
            ${product.image_url ? `<img src="${product.image_url}" alt="${product.name}" class="product-image">` : '<div class="product-image bg-gray-200"></div>'}
            <div class="product-content">
                <h3 class="product-title">${product.name}</h3>
                <p class="product-category">${product.category_name || 'Uncategorized'}</p>
                <div class="product-price">${product.price_formatted}</div>
            </div>
            <div class="product-actions">
                <button class="btn btn-primary btn-sm w-100" onclick="addToCart(${product.id})">
                    <i class="fas fa-shopping-cart"></i> Add to Cart
                </button>
            </div>
        </div>
    `).join('');
}

function updatePagination(pagination) {
    const paginationContainer = document.querySelector('.pagination');
    if (!paginationContainer) return;
    
    if (pagination.total_pages <= 1) {
        paginationContainer.innerHTML = '';
        return;
    }
    
    let html = '<div class="d-flex justify-center gap-2">';
    
    if (pagination.has_prev) {
        html += `<button class="btn btn-outline btn-sm" onclick="loadProducts({page: ${pagination.current_page - 1}})">Previous</button>`;
    }
    
    for (let i = 1; i <= pagination.total_pages; i++) {
        const activeClass = i === pagination.current_page ? 'btn-primary' : 'btn-outline';
        html += `<button class="btn ${activeClass} btn-sm" onclick="loadProducts({page: ${i})}">${i}</button>`;
    }
    
    if (pagination.has_next) {
        html += `<button class="btn btn-outline btn-sm" onclick="loadProducts({page: ${pagination.current_page + 1}})">Next</button>`;
    }
    
    html += '</div>';
    paginationContainer.innerHTML = html;
}

// UI Functions
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="d-flex align-center gap-2">
            <i class="fas fa-${getToastIcon(type)}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}

function getToastIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

// Dark Mode Functions
function initializeDarkMode() {
    const savedMode = localStorage.getItem('darkMode');
    isDarkMode = savedMode === 'true' || (!savedMode && window.matchMedia('(prefers-color-scheme: dark)').matches);
    
    updateDarkMode();
    
    const toggle = document.querySelector('.dark-mode-toggle');
    if (toggle) {
        toggle.addEventListener('click', toggleDarkMode);
    }
}

function toggleDarkMode() {
    isDarkMode = !isDarkMode;
    localStorage.setItem('darkMode', isDarkMode);
    updateDarkMode();
}

function updateDarkMode() {
    if (isDarkMode) {
        document.body.classList.add('dark-mode');
    } else {
        document.body.classList.remove('dark-mode');
    }
}

// Mobile Menu Functions
function initializeMobileMenu() {
    const toggle = document.querySelector('.mobile-menu-toggle');
    const mobileNav = document.querySelector('.mobile-nav');
    const closeBtn = document.querySelector('.mobile-nav-close');
    
    if (toggle && mobileNav) {
        toggle.addEventListener('click', () => {
            mobileNav.classList.add('active');
        });
    }
    
    if (closeBtn && mobileNav) {
        closeBtn.addEventListener('click', () => {
            mobileNav.classList.remove('active');
        });
    }
    
    if (mobileNav) {
        mobileNav.addEventListener('click', (e) => {
            if (e.target === mobileNav) {
                mobileNav.classList.remove('active');
            }
        });
    }
}

// Bottom Navigation Functions
function initializeBottomNav() {
    const bottomNavLinks = document.querySelectorAll('.bottom-nav-link');
    
    bottomNavLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            bottomNavLinks.forEach(l => l.classList.remove('active'));
            link.classList.add('active');
        });
    });
    
    // Set active nav based on current page
    const currentPage = window.location.pathname.split('/').pop().replace('.php', '') || 'home';
    const activeLink = document.querySelector(`.bottom-nav-link[data-page="${currentPage}"]`);
    if (activeLink) {
        activeLink.classList.add('active');
    }
}

// Event Listeners
function initializeEventListeners() {
    // Search form
    const searchForm = document.querySelector('.search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const query = e.target.querySelector('input[type="search"]').value;
            if (query.trim()) {
                searchProducts(query);
            }
        });
    }
    
    // Filter forms
    const filterForms = document.querySelectorAll('.filter-form');
    filterForms.forEach(form => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const formData = new FormData(form);
            const filters = Object.fromEntries(formData);
            loadProducts(filters);
        });
    });
    
    // Category filters
    const categoryLinks = document.querySelectorAll('.category-link');
    categoryLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const categoryId = link.dataset.categoryId;
            loadProducts({ category: categoryId });
        });
    });
    
    // Sort dropdown
    const sortSelect = document.querySelector('.sort-select');
    if (sortSelect) {
        sortSelect.addEventListener('change', (e) => {
            loadProducts({ sort: e.target.value });
        });
    });
}

// Utility Functions
function formatPrice(price) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR'
    }).format(price);
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePassword(password) {
    return password.length >= 6;
}

function generateSlug(text) {
    return text
        .toLowerCase()
        .replace(/[^\w\s-]/g, '')
        .replace(/[\s_-]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

// Loading States
function showLoading(element) {
    if (element) {
        element.disabled = true;
        element.innerHTML = '<div class="spinner"></div>';
    }
}

function hideLoading(element, originalText) {
    if (element) {
        element.disabled = false;
        element.innerHTML = originalText;
    }
}

// Global Error Handler
window.addEventListener('error', (e) => {
    console.error('Global error:', e.error);
    showToast('An unexpected error occurred', 'error');
});

// Service Worker Registration (for PWA)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js')
            .then((registration) => {
                console.log('SW registered: ', registration);
            })
            .catch((registrationError) => {
                console.log('SW registration failed: ', registrationError);
            });
    });
}
