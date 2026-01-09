<?php
require_once '../includes/functions.php';
startSecureSession();

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect('../login.php');
}

$pageTitle = 'Admin Dashboard - YBT Digital';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="assets/admin.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="admin-body">
    <!-- Admin Sidebar -->
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <div class="admin-logo">
                <i class="fas fa-cog"></i>
                <span>Admin Panel</span>
            </div>
            <button class="sidebar-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <nav class="sidebar-nav">
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="index.php" class="nav-link active">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="products.php" class="nav-link">
                        <i class="fas fa-box"></i>
                        <span>Products</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="orders.php" class="nav-link">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="users.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="categories.php" class="nav-link">
                        <i class="fas fa-tags"></i>
                        <span>Categories</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="coupons.php" class="nav-link">
                        <i class="fas fa-ticket-alt"></i>
                        <span>Coupons</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="support.php" class="nav-link">
                        <i class="fas fa-headset"></i>
                        <span>Support</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="analytics.php" class="nav-link">
                        <i class="fas fa-chart-line"></i>
                        <span>Analytics</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="settings.php" class="nav-link">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <div class="sidebar-footer">
            <div class="admin-user">
                <div class="user-avatar">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></div>
                    <div class="user-role">Administrator</div>
                </div>
            </div>
            <a href="../logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
        <!-- Top Bar -->
        <header class="admin-header">
            <div class="header-left">
                <button class="mobile-sidebar-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">Dashboard</h1>
            </div>
            
            <div class="header-right">
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="search" placeholder="Search...">
                </div>
                
                <div class="header-actions">
                    <button class="btn-icon" onclick="toggleDarkMode()">
                        <i class="fas fa-moon"></i>
                    </button>
                    
                    <div class="notifications">
                        <button class="btn-icon">
                            <i class="fas fa-bell"></i>
                            <span class="badge">3</span>
                        </button>
                    </div>
                    
                    <div class="admin-dropdown">
                        <button class="dropdown-toggle">
                            <i class="fas fa-user-shield"></i>
                            <span><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <!-- Stats Cards -->
            <section class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon bg-blue">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" id="totalUsers">0</h3>
                            <p class="stat-label">Total Users</p>
                            <div class="stat-change positive">
                                <i class="fas fa-arrow-up"></i>
                                <span>+12%</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon bg-green">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" id="totalOrders">0</h3>
                            <p class="stat-label">Total Orders</p>
                            <div class="stat-change positive">
                                <i class="fas fa-arrow-up"></i>
                                <span>+8%</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon bg-purple">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" id="totalRevenue">₹0</h3>
                            <p class="stat-label">Total Revenue</p>
                            <div class="stat-change positive">
                                <i class="fas fa-arrow-up"></i>
                                <span>+23%</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon bg-orange">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" id="totalProducts">0</h3>
                            <p class="stat-label">Total Products</p>
                            <div class="stat-change neutral">
                                <i class="fas fa-minus"></i>
                                <span>0%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Charts Section -->
            <section class="charts-section">
                <div class="charts-grid">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Revenue Overview</h3>
                            <select class="chart-filter" id="revenueFilter">
                                <option value="7">Last 7 days</option>
                                <option value="30">Last 30 days</option>
                                <option value="90">Last 90 days</option>
                            </select>
                        </div>
                        <div class="chart-container">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Order Status</h3>
                        </div>
                        <div class="chart-container">
                            <canvas id="orderStatusChart"></canvas>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Recent Orders & Top Products -->
            <section class="data-section">
                <div class="data-grid">
                    <div class="data-card">
                        <div class="data-header">
                            <h3>Recent Orders</h3>
                            <a href="orders.php" class="btn-link">View All</a>
                        </div>
                        <div class="data-content">
                            <div class="orders-list" id="recentOrders">
                                <div class="text-center py-4">
                                    <div class="spinner"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="data-card">
                        <div class="data-header">
                            <h3>Top Products</h3>
                            <a href="products.php" class="btn-link">View All</a>
                        </div>
                        <div class="data-content">
                            <div class="top-products-list" id="topProducts">
                                <div class="text-center py-4">
                                    <div class="spinner"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Low Stock Alerts -->
            <section class="alerts-section">
                <div class="alert-card">
                    <div class="alert-header">
                        <h3>
                            <i class="fas fa-exclamation-triangle text-warning"></i>
                            Low Stock Alerts
                        </h3>
                        <span class="alert-count" id="lowStockCount">0</span>
                    </div>
                    <div class="alert-content">
                        <div class="low-stock-list" id="lowStockList">
                            <div class="text-center py-4">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Scripts -->
    <script src="../assets/js/app.js"></script>
    <script src="assets/admin.js"></script>
    <script>
        // Dashboard specific JavaScript
        let revenueChart = null;
        let orderStatusChart = null;

        document.addEventListener('DOMContentLoaded', function() {
            loadDashboardStats();
            loadRecentOrders();
            loadTopProducts();
            loadLowStockAlerts();
            initializeCharts();
        });

        async function loadDashboardStats() {
            try {
                const response = await fetch('api/dashboard.php?action=stats');
                const data = await response.json();
                
                if (data.success) {
                    animateNumber('totalUsers', data.stats.total_users);
                    animateNumber('totalOrders', data.stats.total_orders);
                    animateNumber('totalRevenue', data.stats.total_revenue, '₹');
                    animateNumber('totalProducts', data.stats.total_products);
                }
            } catch (error) {
                console.error('Error loading dashboard stats:', error);
            }
        }

        async function loadRecentOrders() {
            try {
                const response = await fetch('api/dashboard.php?action=recent_orders');
                const data = await response.json();
                
                if (data.success) {
                    renderRecentOrders(data.orders);
                }
            } catch (error) {
                console.error('Error loading recent orders:', error);
            }
        }

        function renderRecentOrders(orders) {
            const container = document.getElementById('recentOrders');
            
            if (orders.length === 0) {
                container.innerHTML = '<div class="text-center py-4"><p class="text-muted">No recent orders</p></div>';
                return;
            }
            
            container.innerHTML = orders.map(order => `
                <div class="order-item">
                    <div class="order-info">
                        <div class="order-number">#${order.order_number}</div>
                        <div class="order-customer">${order.customer_name}</div>
                    </div>
                    <div class="order-details">
                        <div class="order-amount">${order.amount_formatted}</div>
                        <div class="order-status status-${order.status}">${order.status}</div>
                    </div>
                </div>
            `).join('');
        }

        async function loadTopProducts() {
            try {
                const response = await fetch('api/dashboard.php?action=top_products');
                const data = await response.json();
                
                if (data.success) {
                    renderTopProducts(data.products);
                }
            } catch (error) {
                console.error('Error loading top products:', error);
            }
        }

        function renderTopProducts(products) {
            const container = document.getElementById('topProducts');
            
            if (products.length === 0) {
                container.innerHTML = '<div class="text-center py-4"><p class="text-muted">No products available</p></div>';
                return;
            }
            
            container.innerHTML = products.map((product, index) => `
                <div class="product-item">
                    <div class="product-rank">${index + 1}</div>
                    <div class="product-info">
                        <div class="product-name">${product.name}</div>
                        <div class="product-sales">${product.sales_count} sales</div>
                    </div>
                    <div class="product-revenue">${product.revenue_formatted}</div>
                </div>
            `).join('');
        }

        async function loadLowStockAlerts() {
            try {
                const response = await fetch('api/dashboard.php?action=low_stock');
                const data = await response.json();
                
                if (data.success) {
                    renderLowStockAlerts(data.products);
                    document.getElementById('lowStockCount').textContent = data.products.length;
                }
            } catch (error) {
                console.error('Error loading low stock alerts:', error);
            }
        }

        function renderLowStockAlerts(products) {
            const container = document.getElementById('lowStockList');
            
            if (products.length === 0) {
                container.innerHTML = '<div class="text-center py-4"><p class="text-muted">All products are well stocked</p></div>';
                return;
            }
            
            container.innerHTML = products.map(product => `
                <div class="low-stock-item">
                    <div class="stock-info">
                        <div class="product-name">${product.name}</div>
                        <div class="stock-quantity">Stock: ${product.stock}</div>
                    </div>
                    <div class="stock-actions">
                        <a href="products.php?edit=${product.id}" class="btn btn-sm btn-primary">Restock</a>
                    </div>
                </div>
            `).join('');
        }

        function initializeCharts() {
            // Revenue Chart
            const revenueCtx = document.getElementById('revenueChart').getContext('2d');
            revenueChart = new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Revenue',
                        data: [],
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₹' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });

            // Order Status Chart
            const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');
            orderStatusChart = new Chart(orderStatusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'Paid', 'Failed', 'Refunded'],
                    datasets: [{
                        data: [0, 0, 0, 0],
                        backgroundColor: ['#f59e0b', '#10b981', '#ef4444', '#6b7280']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Load chart data
            loadChartData();
        }

        async function loadChartData() {
            try {
                const response = await fetch('api/dashboard.php?action=charts');
                const data = await response.json();
                
                if (data.success) {
                    // Update revenue chart
                    revenueChart.data.labels = data.revenue.labels;
                    revenueChart.data.datasets[0].data = data.revenue.data;
                    revenueChart.update();

                    // Update order status chart
                    orderStatusChart.data.datasets[0].data = data.order_status;
                    orderStatusChart.update();
                }
            } catch (error) {
                console.error('Error loading chart data:', error);
            }
        }

        function animateNumber(elementId, targetValue, prefix = '') {
            const element = document.getElementById(elementId);
            const duration = 1000;
            const start = 0;
            const increment = targetValue / (duration / 16);
            let current = start;

            const timer = setInterval(() => {
                current += increment;
                if (current >= targetValue) {
                    current = targetValue;
                    clearInterval(timer);
                }
                
                if (prefix === '₹') {
                    element.textContent = prefix + Math.floor(current).toLocaleString('en-IN');
                } else {
                    element.textContent = Math.floor(current).toLocaleString();
                }
            }, 16);
        }

        // Revenue filter change
        document.getElementById('revenueFilter').addEventListener('change', function() {
            loadChartData();
        });
    </script>

    <style>
        .admin-body {
            background: var(--gray-100);
            font-family: 'Inter', sans-serif;
        }

        .admin-main {
            margin-left: 280px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        .admin-sidebar.collapsed + .admin-main {
            margin-left: 80px;
        }

        .admin-header {
            background: white;
            padding: 1rem 2rem;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--gray-900);
            margin: 0;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .search-bar {
            position: relative;
            width: 300px;
        }

        .search-bar i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
        }

        .search-bar input {
            width: 100%;
            padding: 0.5rem 1rem 0.5rem 2.5rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--border-radius);
            background: var(--gray-50);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-icon {
            position: relative;
            padding: 0.5rem;
            border: none;
            background: none;
            color: var(--gray-600);
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-icon:hover {
            background: var(--gray-100);
            color: var(--gray-900);
        }

        .badge {
            position: absolute;
            top: 0;
            right: 0;
            background: var(--danger-color);
            color: white;
            font-size: 0.75rem;
            padding: 0.125rem 0.375rem;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
        }

        .dashboard-content {
            padding: 2rem;
        }

        .stats-section {
            margin-bottom: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--border-radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.bg-blue { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        .stat-icon.bg-green { background: linear-gradient(135deg, #10b981, #059669); }
        .stat-icon.bg-purple { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
        .stat-icon.bg-orange { background: linear-gradient(135deg, #f59e0b, #d97706); }

        .stat-content {
            flex: 1;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: var(--gray-600);
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }

        .stat-change {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .stat-change.positive { color: var(--success-color); }
        .stat-change.negative { color: var(--danger-color); }
        .stat-change.neutral { color: var(--gray-500); }

        .charts-section {
            margin-bottom: 2rem;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
        }

        .chart-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--gray-900);
            margin: 0;
        }

        .chart-filter {
            padding: 0.375rem 0.75rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--border-radius);
            font-size: 0.875rem;
        }

        .chart-container {
            height: 300px;
        }

        .data-section {
            margin-bottom: 2rem;
        }

        .data-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .data-card {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow);
            overflow: hidden;
        }

        .data-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .data-header h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--gray-900);
            margin: 0;
        }

        .btn-link {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .btn-link:hover {
            text-decoration: underline;
        }

        .data-content {
            padding: 1.5rem;
        }

        .order-item,
        .product-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid var(--gray-100);
        }

        .order-item:last-child,
        .product-item:last-child {
            border-bottom: none;
        }

        .order-number {
            font-weight: 600;
            color: var(--gray-900);
        }

        .order-customer {
            font-size: 0.875rem;
            color: var(--gray-600);
        }

        .order-amount {
            font-weight: 600;
            color: var(--gray-900);
        }

        .order-status {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .order-status.status-pending { background: #fef3c7; color: #d97706; }
        .order-status.status-paid { background: #d1fae5; color: #059669; }
        .order-status.status-failed { background: #fee2e2; color: #dc2626; }
        .order-status.status-refunded { background: #f3f4f6; color: #6b7280; }

        .product-rank {
            width: 30px;
            height: 30px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .product-info {
            flex: 1;
            margin-left: 1rem;
        }

        .product-name {
            font-weight: 500;
            color: var(--gray-900);
        }

        .product-sales {
            font-size: 0.875rem;
            color: var(--gray-600);
        }

        .product-revenue {
            font-weight: 600;
            color: var(--gray-900);
        }

        .alerts-section .alert-card {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--box-shadow);
            overflow: hidden;
        }

        .alert-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .alert-header h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--gray-900);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-count {
            background: var(--warning-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .alert-content {
            padding: 1.5rem;
        }

        .low-stock-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid var(--gray-100);
        }

        .low-stock-item:last-child {
            border-bottom: none;
        }

        .stock-quantity {
            font-size: 0.875rem;
            color: var(--warning-color);
            font-weight: 500;
        }

        @media (max-width: 1200px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .data-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .admin-main {
                margin-left: 0;
            }
            
            .admin-sidebar {
                transform: translateX(-100%);
            }
            
            .admin-sidebar.mobile-open {
                transform: translateX(0);
            }
            
            .admin-header {
                padding: 1rem;
            }
            
            .dashboard-content {
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .search-bar {
                width: 200px;
            }
        }
    </style>
</body>
</html>
