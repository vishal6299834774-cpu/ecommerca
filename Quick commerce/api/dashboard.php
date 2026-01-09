<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    sendJsonResponse(['error' => 'Admin authentication required'], 401);
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'stats':
        getDashboardStats();
        break;
    case 'recent_orders':
        getRecentOrders();
        break;
    case 'top_products':
        getTopProducts();
        break;
    case 'low_stock':
        getLowStockProducts();
        break;
    case 'charts':
        getChartData();
        break;
    default:
        sendJsonResponse(['error' => 'Invalid action'], 400);
}

function getDashboardStats() {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Total users
        $stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1 AND is_blocked = 0");
        $totalUsers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Total orders
        $stmt = $conn->query("SELECT COUNT(*) as total FROM orders");
        $totalOrders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Total revenue
        $stmt = $conn->query("SELECT SUM(final_amount) as total FROM orders WHERE status = 'paid'");
        $totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Total products
        $stmt = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
        $totalProducts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Recent growth (last 30 days vs previous 30 days)
        $stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $recentUsers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $conn->query("SELECT COUNT(*) as total FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $recentOrders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $conn->query("SELECT SUM(final_amount) as total FROM orders WHERE status = 'paid' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $recentRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        sendJsonResponse([
            'success' => true,
            'stats' => [
                'total_users' => (int)$totalUsers,
                'total_orders' => (int)$totalOrders,
                'total_revenue' => (float)$totalRevenue,
                'total_products' => (int)$totalProducts,
                'recent_users' => (int)$recentUsers,
                'recent_orders' => (int)$recentOrders,
                'recent_revenue' => (float)$recentRevenue
            ]
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getRecentOrders() {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT o.*, u.name as customer_name, u.email as customer_email
                  FROM orders o
                  LEFT JOIN users u ON o.user_id = u.id
                  ORDER BY o.created_at DESC
                  LIMIT 10";
        
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($orders as &$order) {
            $order['amount_formatted'] = formatPrice($order['final_amount']);
            $order['created_at_formatted'] = date('M j, Y H:i', strtotime($order['created_at']));
        }
        
        sendJsonResponse([
            'success' => true,
            'orders' => $orders
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getTopProducts() {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT p.*, SUM(oi.quantity) as sales_count, SUM(oi.quantity * oi.price) as revenue
                  FROM products p
                  JOIN order_items oi ON p.id = oi.product_id
                  JOIN orders o ON oi.order_id = o.id
                  WHERE o.status = 'paid'
                  GROUP BY p.id
                  ORDER BY sales_count DESC
                  LIMIT 5";
        
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($products as &$product) {
            $product['revenue_formatted'] = formatPrice($product['revenue']);
            $product['sales_count'] = (int)$product['sales_count'];
        }
        
        sendJsonResponse([
            'success' => true,
            'products' => $products
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getLowStockProducts() {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // For digital products, we'll check for products that haven't been updated recently
        // or have low download counts (indicating they might need attention)
        $query = "SELECT p.*, c.name as category_name
                  FROM products p
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE p.is_active = 1
                  ORDER BY p.download_count ASC, p.updated_at ASC
                  LIMIT 5";
        
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($products as &$product) {
            $product['stock'] = 'Digital'; // All products are digital
            $product['price_formatted'] = formatPrice($product['price']);
        }
        
        sendJsonResponse([
            'success' => true,
            'products' => $products
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getChartData() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $days = isset($_GET['days']) ? (int)$_GET['days'] : 30;
    
    try {
        // Revenue chart data
        $revenueQuery = "SELECT DATE(created_at) as date, SUM(final_amount) as revenue
                         FROM orders 
                         WHERE status = 'paid' AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                         GROUP BY DATE(created_at)
                         ORDER BY date ASC";
        
        $stmt = $conn->prepare($revenueQuery);
        $stmt->bindParam(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        
        $revenueData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $revenueLabels = [];
        $revenueValues = [];
        
        // Fill missing dates with zero revenue
        $startDate = new DateTime();
        $startDate->sub(new DateInterval("P{$days}D"));
        
        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->format('Y-m-d');
            $revenueLabels[] = $startDate->format('M j');
            
            $dayRevenue = 0;
            foreach ($revenueData as $data) {
                if ($data['date'] === $date) {
                    $dayRevenue = (float)$data['revenue'];
                    break;
                }
            }
            $revenueValues[] = $dayRevenue;
            
            $startDate->add(new DateInterval('P1D'));
        }
        
        // Order status data
        $statusQuery = "SELECT status, COUNT(*) as count
                        FROM orders
                        GROUP BY status";
        
        $stmt = $conn->prepare($statusQuery);
        $stmt->execute();
        
        $statusData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $orderStatus = [
            'pending' => 0,
            'paid' => 0,
            'failed' => 0,
            'refunded' => 0
        ];
        
        foreach ($statusData as $status) {
            if (isset($orderStatus[$status['status']])) {
                $orderStatus[$status['status']] = (int)$status['count'];
            }
        }
        
        sendJsonResponse([
            'success' => true,
            'revenue' => [
                'labels' => $revenueLabels,
                'data' => $revenueValues
            ],
            'order_status' => array_values($orderStatus)
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}
?>
