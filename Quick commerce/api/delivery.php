<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Check if delivery partner is logged in for some actions
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'partner_login':
        partnerLogin();
        break;
    case 'partner_register':
        partnerRegister();
        break;
    case 'update_location':
        updatePartnerLocation();
        break;
    case 'get_available_orders':
        getAvailableOrders();
        break;
    case 'accept_order':
        acceptOrder();
        break;
    case 'update_order_status':
        updateOrderStatus();
        break;
    case 'get_partner_orders':
        getPartnerOrders();
        break;
    case 'get_earnings':
        getPartnerEarnings();
        break;
    case 'get_wallet':
        getPartnerWallet();
        break;
    case 'toggle_availability':
        toggleAvailability();
        break;
    case 'get_profile':
        getPartnerProfile();
        break;
    case 'update_profile':
        updatePartnerProfile();
        break;
    default:
        sendJsonResponse(['error' => 'Invalid action'], 400);
}

function partnerLogin() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['phone']) || !isset($data['password'])) {
        sendJsonResponse(['error' => 'Phone and password are required'], 400);
    }
    
    $phone = cleanInput($data['phone']);
    $password = $data['password'];
    
    try {
        $query = "SELECT id, name, phone, password_hash, is_approved, is_suspended 
                  FROM delivery_partners 
                  WHERE phone = :phone";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':phone', $phone);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            sendJsonResponse(['error' => 'Invalid credentials'], 401);
        }
        
        $partner = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($partner['is_suspended']) {
            sendJsonResponse(['error' => 'Account is suspended'], 403);
        }
        
        if (!$partner['is_approved']) {
            sendJsonResponse(['error' => 'Account not approved yet'], 403);
        }
        
        if (!verifyPassword($password, $partner['password_hash'])) {
            sendJsonResponse(['error' => 'Invalid credentials'], 401);
        }
        
        // Start session
        startSecureSession();
        $_SESSION['delivery_partner_id'] = $partner['id'];
        $_SESSION['delivery_partner_name'] = $partner['name'];
        $_SESSION['delivery_partner_phone'] = $partner['phone'];
        
        // Update last login
        $updateQuery = "UPDATE delivery_partners SET last_login = NOW() WHERE id = :id";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bindParam(':id', $partner['id']);
        $stmt->execute();
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Login successful',
            'partner' => [
                'id' => $partner['id'],
                'name' => $partner['name'],
                'phone' => $partner['phone']
            ]
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function partnerRegister() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $requiredFields = ['name', 'phone', 'password', 'email', 'vehicle_type', 'home_area_id'];
    foreach ($requiredFields as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            sendJsonResponse(['error' => "Field '$field' is required"], 400);
        }
    }
    
    $name = cleanInput($data['name']);
    $phone = cleanInput($data['phone']);
    $email = cleanInput($data['email']);
    $password = $data['password'];
    $vehicleType = $data['vehicle_type'];
    $homeAreaId = (int)$data['home_area_id'];
    $vehicleNumber = cleanInput($data['vehicle_number'] ?? '');
    
    try {
        // Check if phone already exists
        $query = "SELECT id FROM delivery_partners WHERE phone = :phone";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':phone', $phone);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            sendJsonResponse(['error' => 'Phone number already registered'], 400);
        }
        
        // Insert new delivery partner
        $passwordHash = hashPassword($password);
        $query = "INSERT INTO delivery_partners (name, phone, email, password_hash, vehicle_type, vehicle_number, home_area_id) 
                  VALUES (:name, :phone, :email, :password_hash, :vehicle_type, :vehicle_number, :home_area_id)";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password_hash', $passwordHash);
        $stmt->bindParam(':vehicle_type', $vehicleType);
        $stmt->bindParam(':vehicle_number', $vehicleNumber);
        $stmt->bindParam(':home_area_id', $homeAreaId);
        
        if ($stmt->execute()) {
            sendJsonResponse([
                'success' => true,
                'message' => 'Registration successful. Your account is pending approval.'
            ]);
        } else {
            sendJsonResponse(['error' => 'Registration failed'], 500);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function updatePartnerLocation() {
    if (!isset($_SESSION['delivery_partner_id'])) {
        sendJsonResponse(['error' => 'Authentication required'], 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['latitude']) || !isset($data['longitude'])) {
        sendJsonResponse(['error' => 'Latitude and longitude are required'], 400);
    }
    
    $partnerId = $_SESSION['delivery_partner_id'];
    $latitude = (float)$data['latitude'];
    $longitude = (float)$data['longitude'];
    $areaId = isset($data['area_id']) ? (int)$data['area_id'] : null;
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "UPDATE delivery_partners 
                  SET latitude = :latitude, longitude = :longitude, current_area_id = :area_id, updated_at = NOW()
                  WHERE id = :id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':latitude', $latitude);
        $stmt->bindParam(':longitude', $longitude);
        $stmt->bindParam(':area_id', $areaId);
        $stmt->bindParam(':id', $partnerId);
        
        if ($stmt->execute()) {
            sendJsonResponse([
                'success' => true,
                'message' => 'Location updated successfully'
            ]);
        } else {
            sendJsonResponse(['error' => 'Failed to update location'], 500);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getAvailableOrders() {
    if (!isset($_SESSION['delivery_partner_id'])) {
        sendJsonResponse(['error' => 'Authentication required'], 401);
    }
    
    $partnerId = $_SESSION['delivery_partner_id'];
    $partnerLat = isset($_GET['partner_lat']) ? (float)$_GET['partner_lat'] : null;
    $partnerLng = isset($_GET['partner_lng']) ? (float)$_GET['partner_lng'] : null;
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Get partner's current area
        $partnerQuery = "SELECT current_area_id, is_available FROM delivery_partners WHERE id = :id";
        $stmt = $conn->prepare($partnerQuery);
        $stmt->bindParam(':id', $partnerId);
        $stmt->execute();
        
        $partner = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$partner || !$partner['is_available']) {
            sendJsonResponse([
                'success' => true,
                'orders' => [],
                'message' => 'You are not available for orders'
            ]);
        }
        
        // Get available orders in partner's area
        $query = "SELECT o.*, u.name as customer_name, u.phone as customer_phone,
                         o.delivery_address, o.delivery_latitude, o.delivery_longitude,
                         a.name as area_name, ds.name as store_name, ds.address as store_address,
                         (6371 * acos(cos(radians(:partner_lat)) * cos(radians(o.delivery_latitude)) * 
                          cos(radians(o.delivery_longitude) - radians(:partner_lng)) + 
                          sin(radians(:partner_lat)) * sin(radians(o.delivery_latitude))) as distance_km,
                         TIMESTAMPDIFF(MINUTE, NOW(), o.estimated_delivery_time) as minutes_until_delivery
                  FROM orders o
                  JOIN users u ON o.user_id = u.id
                  JOIN areas a ON o.area_id = a.id
                  JOIN dark_stores ds ON o.dark_store_id = ds.id
                  WHERE o.order_status = 'confirmed' AND o.delivery_partner_id IS NULL
                  AND o.area_id = :area_id
                  HAVING distance_km <= 10 AND minutes_until_delivery > 0
                  ORDER BY minutes_until_delivery ASC, distance_km ASC
                  LIMIT 10";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':partner_lat', $partnerLat);
        $stmt->bindParam(':partner_lng', $partnerLng);
        $stmt->bindParam(':area_id', $partner['current_area_id']);
        $stmt->execute();
        
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($orders as &$order) {
            $order['distance_km'] = round($order['distance_km'], 2);
            $order['final_amount_formatted'] = formatPrice($order['final_amount']);
            $order['delivery_fee_formatted'] = formatPrice($order['delivery_fee']);
            $order['estimated_delivery_time'] = date('h:i A', strtotime($order['estimated_delivery_time']));
            $order['order_items'] = getOrderItems($order['id']);
        }
        
        sendJsonResponse([
            'success' => true,
            'orders' => $orders
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function acceptOrder() {
    if (!isset($_SESSION['delivery_partner_id'])) {
        sendJsonResponse(['error' => 'Authentication required'], 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['order_id'])) {
        sendJsonResponse(['error' => 'Order ID is required'], 400);
    }
    
    $partnerId = $_SESSION['delivery_partner_id'];
    $orderId = (int)$data['order_id'];
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Start transaction
        $conn->beginTransaction();
        
        // Check if order is still available
        $checkQuery = "SELECT id, order_status, delivery_partner_id FROM orders 
                      WHERE id = :id AND order_status = 'confirmed' AND delivery_partner_id IS NULL";
        
        $stmt = $conn->prepare($checkQuery);
        $stmt->bindParam(':id', $orderId);
        $stmt->execute();
        
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            $conn->rollback();
            sendJsonResponse(['error' => 'Order no longer available'], 400);
        }
        
        // Assign order to partner
        $updateQuery = "UPDATE orders SET delivery_partner_id = :partner_id, order_status = 'preparing' WHERE id = :id";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bindParam(':partner_id', $partnerId);
        $stmt->bindParam(':id', $orderId);
        $stmt->execute();
        
        // Add order tracking
        $trackingQuery = "INSERT INTO order_tracking (order_id, status, notes) VALUES (:order_id, 'preparing', 'Order assigned to delivery partner')";
        $stmt = $conn->prepare($trackingQuery);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();
        
        // Update partner stats
        $statsQuery = "UPDATE delivery_partners SET total_deliveries = total_deliveries + 1 WHERE id = :id";
        $stmt = $conn->prepare($statsQuery);
        $stmt->bindParam(':id', $partnerId);
        $stmt->execute();
        
        $conn->commit();
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Order accepted successfully',
            'order_id' => $orderId
        ]);
    } catch(PDOException $e) {
        $conn->rollback();
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function updateOrderStatus() {
    if (!isset($_SESSION['delivery_partner_id'])) {
        sendJsonResponse(['error' => 'Authentication required'], 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['order_id']) || !isset($data['status'])) {
        sendJsonResponse(['error' => 'Order ID and status are required'], 400);
    }
    
    $partnerId = $_SESSION['delivery_partner_id'];
    $orderId = (int)$data['order_id'];
    $status = $data['status'];
    $latitude = isset($data['latitude']) ? (float)$data['latitude'] : null;
    $longitude = isset($data['longitude']) ? (float)$data['longitude'] : null;
    $notes = $data['notes'] ?? null;
    
    $validStatuses = ['preparing', 'ready', 'picked_up', 'on_the_way', 'delivered'];
    if (!in_array($status, $validStatuses)) {
        sendJsonResponse(['error' => 'Invalid status'], 400);
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Start transaction
        $conn->beginTransaction();
        
        // Verify order belongs to this partner
        $verifyQuery = "SELECT id, order_status FROM orders 
                        WHERE id = :id AND delivery_partner_id = :partner_id";
        
        $stmt = $conn->prepare($verifyQuery);
        $stmt->bindParam(':id', $orderId);
        $stmt->bindParam(':partner_id', $partnerId);
        $stmt->execute();
        
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            $conn->rollback();
            sendJsonResponse(['error' => 'Order not found or not assigned to you'], 404);
        }
        
        // Update order status
        $updateQuery = "UPDATE orders SET order_status = :status";
        if ($status === 'delivered') {
            $updateQuery .= ", actual_delivery_time = NOW()";
        }
        $updateQuery .= " WHERE id = :id";
        
        $stmt = $conn->prepare($updateQuery);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $orderId);
        $stmt->execute();
        
        // Add tracking entry
        $trackingQuery = "INSERT INTO order_tracking (order_id, status, latitude, longitude, notes) 
                          VALUES (:order_id, :status, :latitude, :longitude, :notes)";
        
        $stmt = $conn->prepare($trackingQuery);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':latitude', $latitude);
        $stmt->bindParam(':longitude', $longitude);
        $stmt->bindParam(':notes', $notes);
        $stmt->execute();
        
        // Calculate and add earnings if order is delivered
        if ($status === 'delivered') {
            addDeliveryEarnings($orderId, $partnerId);
        }
        
        $conn->commit();
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Order status updated successfully'
        ]);
    } catch(PDOException $e) {
        $conn->rollback();
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getPartnerOrders() {
    if (!isset($_SESSION['delivery_partner_id'])) {
        sendJsonResponse(['error' => 'Authentication required'], 401);
    }
    
    $partnerId = $_SESSION['delivery_partner_id'];
    $status = isset($_GET['status']) ? $_GET['status'] : null;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $whereClause = "WHERE o.delivery_partner_id = :partner_id";
        $params = [':partner_id' => $partnerId];
        
        if ($status) {
            $whereClause .= " AND o.order_status = :status";
            $params[':status'] = $status;
        }
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM orders o $whereClause";
        $stmt = $conn->prepare($countQuery);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Pagination
        $pagination = getPagination($total, $limit, $page);
        
        // Get orders
        $query = "SELECT o.*, u.name as customer_name, u.phone as customer_phone,
                         o.delivery_address, a.name as area_name, ds.name as store_name
                  FROM orders o
                  JOIN users u ON o.user_id = u.id
                  JOIN areas a ON o.area_id = a.id
                  JOIN dark_stores ds ON o.dark_store_id = ds.id
                  $whereClause
                  ORDER BY o.created_at DESC
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();
        
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($orders as &$order) {
            $order['final_amount_formatted'] = formatPrice($order['final_amount']);
            $order['created_at'] = date('M j, Y H:i', strtotime($order['created_at']));
            $order['order_items'] = getOrderItems($order['id']);
            $order['tracking'] = getOrderTracking($order['id']);
        }
        
        sendJsonResponse([
            'success' => true,
            'orders' => $orders,
            'pagination' => $pagination
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getPartnerEarnings() {
    if (!isset($_SESSION['delivery_partner_id'])) {
        sendJsonResponse(['error' => 'Authentication required'], 401);
    }
    
    $partnerId = $_SESSION['delivery_partner_id'];
    $period = isset($_GET['period']) ? $_GET['period'] : 'today';
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Build date filter
        $dateFilter = '';
        switch ($period) {
            case 'today':
                $dateFilter = 'AND DATE(earned_at) = CURDATE()';
                break;
            case 'week':
                $dateFilter = 'AND earned_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
                break;
            case 'month':
                $dateFilter = 'AND earned_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
                break;
        }
        
        $query = "SELECT SUM(total_earning) as total_earnings, 
                         SUM(base_fee) as base_fees,
                         SUM(distance_fee) as distance_fees,
                         SUM(surge_fee) as surge_fees,
                         SUM(tip_amount) as tips,
                         COUNT(*) as total_deliveries
                  FROM delivery_earnings 
                  WHERE delivery_partner_id = :partner_id $dateFilter";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':partner_id', $partnerId);
        $stmt->execute();
        
        $earnings = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get recent earnings
        $recentQuery = "SELECT de.total_earning, de.earned_at, o.order_number
                        FROM delivery_earnings de
                        JOIN orders o ON de.order_id = o.id
                        WHERE de.delivery_partner_id = :partner_id
                        ORDER BY de.earned_at DESC
                        LIMIT 10";
        
        $stmt = $conn->prepare($recentQuery);
        $stmt->bindParam(':partner_id', $partnerId);
        $stmt->execute();
        
        $recentEarnings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($recentEarnings as &$earning) {
            $earning['total_earning_formatted'] = formatPrice($earning['total_earning']);
            $earning['earned_at'] = date('M j, H:i', strtotime($earning['earned_at']));
        }
        
        sendJsonResponse([
            'success' => true,
            'summary' => [
                'total_earnings' => (float)$earnings['total_earnings'],
                'total_earnings_formatted' => formatPrice($earnings['total_earnings']),
                'base_fees' => (float)$earnings['base_fees'],
                'distance_fees' => (float)$earnings['distance_fees'],
                'surge_fees' => (float)$earnings['surge_fees'],
                'tips' => (float)$earnings['tips'],
                'total_deliveries' => (int)$earnings['total_deliveries']
            ],
            'recent_earnings' => $recentEarnings
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getPartnerWallet() {
    if (!isset($_SESSION['delivery_partner_id'])) {
        sendJsonResponse(['error' => 'Authentication required'], 401);
    }
    
    $partnerId = $_SESSION['delivery_partner_id'];
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Get current balance
        $balanceQuery = "SELECT wallet_balance FROM delivery_partners WHERE id = :id";
        $stmt = $conn->prepare($balanceQuery);
        $stmt->bindParam(':id', $partnerId);
        $stmt->execute();
        
        $partner = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get recent transactions
        $transactionsQuery = "SELECT transaction_type, amount, balance_after, description, created_at
                              FROM delivery_wallet_transactions 
                              WHERE delivery_partner_id = :partner_id
                              ORDER BY created_at DESC
                              LIMIT 20";
        
        $stmt = $conn->prepare($transactionsQuery);
        $stmt->bindParam(':partner_id', $partnerId);
        $stmt->execute();
        
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($transactions as &$transaction) {
            $transaction['amount_formatted'] = formatPrice($transaction['amount']);
            $transaction['balance_after_formatted'] = formatPrice($transaction['balance_after']);
            $transaction['created_at'] = date('M j, H:i', strtotime($transaction['created_at']));
        }
        
        sendJsonResponse([
            'success' => true,
            'wallet_balance' => (float)$partner['wallet_balance'],
            'wallet_balance_formatted' => formatPrice($partner['wallet_balance']),
            'transactions' => $transactions
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function toggleAvailability() {
    if (!isset($_SESSION['delivery_partner_id'])) {
        sendJsonResponse(['error' => 'Authentication required'], 401);
    }
    
    $partnerId = $_SESSION['delivery_partner_id'];
    $isAvailable = isset($_GET['available']) ? (bool)$_GET['available'] : null;
    
    if ($isAvailable === null) {
        sendJsonResponse(['error' => 'Availability status is required'], 400);
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "UPDATE delivery_partners SET is_available = :is_available, is_online = :is_available WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':is_available', $isAvailable);
        $stmt->bindParam(':id', $partnerId);
        
        if ($stmt->execute()) {
            sendJsonResponse([
                'success' => true,
                'message' => $isAvailable ? 'You are now available for orders' : 'You are now unavailable',
                'is_available' => $isAvailable
            ]);
        } else {
            sendJsonResponse(['error' => 'Failed to update availability'], 500);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getPartnerProfile() {
    if (!isset($_SESSION['delivery_partner_id'])) {
        sendJsonResponse(['error' => 'Authentication required'], 401);
    }
    
    $partnerId = $_SESSION['delivery_partner_id'];
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT dp.*, a.name as current_area_name, ha.name as home_area_name
                  FROM delivery_partners dp
                  LEFT JOIN areas a ON dp.current_area_id = a.id
                  LEFT JOIN areas ha ON dp.home_area_id = ha.id
                  WHERE dp.id = :id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $partnerId);
        $stmt->execute();
        
        $partner = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($partner) {
            unset($partner['password_hash']);
            $partner['wallet_balance_formatted'] = formatPrice($partner['wallet_balance']);
            $partner['avatar_url'] = $partner['avatar'] ? SITE_URL . $partner['avatar'] : null;
        }
        
        sendJsonResponse([
            'success' => true,
            'partner' => $partner
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function updatePartnerProfile() {
    if (!isset($_SESSION['delivery_partner_id'])) {
        sendJsonResponse(['error' => 'Authentication required'], 401);
    }
    
    $partnerId = $_SESSION['delivery_partner_id'];
    $data = json_decode(file_get_contents('php://input'), true);
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $updateFields = [];
        $params = [':id' => $partnerId];
        
        $allowedFields = ['name', 'email', 'vehicle_number', 'home_area_id'];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateFields[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }
        
        if (empty($updateFields)) {
            sendJsonResponse(['error' => 'No valid fields to update'], 400);
        }
        
        $query = "UPDATE delivery_partners SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        if ($stmt->execute()) {
            sendJsonResponse([
                'success' => true,
                'message' => 'Profile updated successfully'
            ]);
        } else {
            sendJsonResponse(['error' => 'Failed to update profile'], 500);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

// Helper functions
function getOrderItems($orderId) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT oi.*, p.name, p.unit_size 
                  FROM order_items oi
                  JOIN products p ON oi.product_id = p.id
                  WHERE oi.order_id = :order_id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();
        
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($items as &$item) {
            $item['unit_price_formatted'] = formatPrice($item['unit_price']);
            $item['total_price_formatted'] = formatPrice($item['total_price']);
            $item['unit_display'] = $item['unit_size'] ? $item['unit_size'] : 'piece';
        }
        
        return $items;
    } catch(PDOException $e) {
        return [];
    }
}

function getOrderTracking($orderId) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT status, timestamp, notes FROM order_tracking WHERE order_id = :order_id ORDER BY timestamp ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();
        
        $tracking = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($tracking as &$track) {
            $track['timestamp'] = date('M j, H:i', strtotime($track['timestamp']));
        }
        
        return $tracking;
    } catch(PDOException $e) {
        return [];
    }
}

function addDeliveryEarnings($orderId, $partnerId) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Get order details for earnings calculation
        $orderQuery = "SELECT o.delivery_fee, o.delivery_latitude, o.delivery_longitude,
                              ds.latitude as store_latitude, ds.longitude as store_longitude
                       FROM orders o
                       JOIN dark_stores ds ON o.dark_store_id = ds.id
                       WHERE o.id = :order_id";
        
        $stmt = $conn->prepare($orderQuery);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();
        
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            return;
        }
        
        // Calculate earnings
        $baseFee = DELIVERY_PARTNER_BASE_FEE;
        $distance = calculateDistance($order['store_latitude'], $order['store_longitude'], 
                                     $order['delivery_latitude'], $order['delivery_longitude']);
        $distanceFee = $distance > 3 ? ($distance - 3) * DELIVERY_PARTNER_PER_KM_FEE : 0;
        $totalEarning = $baseFee + $distanceFee;
        
        // Insert earnings record
        $earningsQuery = "INSERT INTO delivery_earnings 
                          (delivery_partner_id, order_id, base_fee, distance_fee, total_earning) 
                          VALUES (:partner_id, :order_id, :base_fee, :distance_fee, :total_earning)";
        
        $stmt = $conn->prepare($earningsQuery);
        $stmt->bindParam(':partner_id', $partnerId);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->bindParam(':base_fee', $baseFee);
        $stmt->bindParam(':distance_fee', $distanceFee);
        $stmt->bindParam(':total_earning', $totalEarning);
        $stmt->execute();
        
        // Update partner wallet
        $walletQuery = "UPDATE delivery_partners SET wallet_balance = wallet_balance + :amount WHERE id = :id";
        $stmt = $conn->prepare($walletQuery);
        $stmt->bindParam(':amount', $totalEarning);
        $stmt->bindParam(':id', $partnerId);
        $stmt->execute();
        
        // Add wallet transaction
        $balanceQuery = "SELECT wallet_balance FROM delivery_partners WHERE id = :id";
        $stmt = $conn->prepare($balanceQuery);
        $stmt->bindParam(':id', $partnerId);
        $stmt->execute();
        
        $newBalance = $stmt->fetch(PDO::FETCH_ASSOC)['wallet_balance'];
        
        $transactionQuery = "INSERT INTO delivery_wallet_transactions 
                            (delivery_partner_id, transaction_type, amount, balance_after, description, reference_id, reference_type) 
                            VALUES (:partner_id, 'credit', :amount, :balance_after, 'Delivery earning', :order_id, 'delivery')";
        
        $stmt = $conn->prepare($transactionQuery);
        $stmt->bindParam(':partner_id', $partnerId);
        $stmt->bindParam(':amount', $totalEarning);
        $stmt->bindParam(':balance_after', $newBalance);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();
        
    } catch(PDOException $e) {
        error_log("Failed to add delivery earnings: " . $e->getMessage());
    }
}

function calculateDistance($lat1, $lng1, $lat2, $lng2) {
    $earthRadius = 6371; // Earth's radius in kilometers
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLng/2) * sin($dLng/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}
?>
