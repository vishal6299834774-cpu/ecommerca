<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Check if user is logged in
if (!isLoggedIn()) {
    sendJsonResponse(['error' => 'Authentication required'], 401);
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create_order':
        createOrder();
        break;
    case 'process_payment':
        processPayment();
        break;
    case 'verify_payment':
        verifyPayment();
        break;
    case 'payment_success':
        paymentSuccess();
        break;
    case 'payment_failed':
        paymentFailed();
        break;
    default:
        sendJsonResponse(['error' => 'Invalid action'], 400);
}

function createOrder() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['items']) || !isset($data['summary'])) {
        sendJsonResponse(['error' => 'Order data is required'], 400);
    }
    
    $userId = getCurrentUserId();
    $items = $data['items'];
    $summary = $data['summary'];
    $couponCode = $data['coupon_code'] ?? null;
    
    try {
        // Start transaction
        $conn->beginTransaction();
        
        // Generate order number
        $orderNumber = 'ORD' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Calculate final amounts
        $subtotal = $summary['subtotal'];
        $taxAmount = $summary['tax_amount'];
        $discountAmount = 0;
        
        // Apply coupon if provided
        if ($couponCode) {
            $discountAmount = applyCoupon($couponCode, $subtotal);
        }
        
        $finalAmount = $subtotal + $taxAmount - $discountAmount;
        
        // Create order
        $query = "INSERT INTO orders (order_number, user_id, total_amount, tax_amount, discount_amount, final_amount, status) 
                  VALUES (:order_number, :user_id, :total_amount, :tax_amount, :discount_amount, :final_amount, 'pending')";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':order_number', $orderNumber);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':total_amount', $subtotal);
        $stmt->bindParam(':tax_amount', $taxAmount);
        $stmt->bindParam(':discount_amount', $discountAmount);
        $stmt->bindParam(':final_amount', $finalAmount);
        
        $stmt->execute();
        $orderId = $conn->lastInsertId();
        
        // Create order items
        foreach ($items as $item) {
            $query = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                      VALUES (:order_id, :product_id, :quantity, :price)";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->bindParam(':product_id', $item['product_id']);
            $stmt->bindParam(':quantity', $item['quantity']);
            $stmt->bindParam(':price', $item['price']);
            
            $stmt->execute();
        }
        
        // Update coupon usage if applied
        if ($couponCode && $discountAmount > 0) {
            $query = "UPDATE coupons SET used_count = used_count + 1 WHERE code = :code";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':code', $couponCode);
            $stmt->execute();
        }
        
        // Clear cart
        $query = "DELETE FROM cart WHERE user_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        $conn->commit();
        
        sendJsonResponse([
            'success' => true,
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'final_amount' => $finalAmount,
            'final_amount_formatted' => formatPrice($finalAmount)
        ]);
        
    } catch(PDOException $e) {
        $conn->rollback();
        sendJsonResponse(['error' => 'Failed to create order'], 500);
    }
}

function processPayment() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['order_id']) || !isset($data['payment_method'])) {
        sendJsonResponse(['error' => 'Order ID and payment method are required'], 400);
    }
    
    $orderId = $data['order_id'];
    $paymentMethod = $data['payment_method'];
    
    switch ($paymentMethod) {
        case 'razorpay':
            processRazorpayPayment($orderId, $data);
            break;
        case 'stripe':
            processStripePayment($orderId, $data);
            break;
        case 'paypal':
            processPayPalPayment($orderId, $data);
            break;
        default:
            sendJsonResponse(['error' => 'Invalid payment method'], 400);
    }
}

function processRazorpayPayment($orderId, $data) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Get order details
        $query = "SELECT * FROM orders WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $orderId);
        $stmt->execute();
        
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            sendJsonResponse(['error' => 'Order not found'], 404);
        }
        
        // Create Razorpay order
        $amount = $order['final_amount'] * 100; // Convert to paise
        
        $razorpayData = [
            'amount' => $amount,
            'currency' => CURRENCY,
            'receipt' => $order['order_number'],
            'notes' => [
                'order_id' => $orderId,
                'user_id' => $order['user_id']
            ]
        ];
        
        $apiKey = RAZORPAY_KEY_ID;
        $apiSecret = RAZORPAY_KEY_SECRET;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($razorpayData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $apiKey . ':' . $apiSecret);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $razorpayOrder = json_decode($response, true);
            
            // Update order with Razorpay order ID
            $query = "UPDATE orders SET payment_id = :payment_id WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':payment_id', $razorpayOrder['id']);
            $stmt->bindParam(':id', $orderId);
            $stmt->execute();
            
            sendJsonResponse([
                'success' => true,
                'payment_method' => 'razorpay',
                'razorpay_order_id' => $razorpayOrder['id'],
                'amount' => $amount,
                'currency' => CURRENCY,
                'key_id' => $apiKey,
                'name' => SITE_NAME,
                'description' => 'Payment for Order #' . $order['order_number'],
                'prefill' => [
                    'email' => $_SESSION['user_email'],
                    'name' => $_SESSION['user_name']
                ]
            ]);
        } else {
            sendJsonResponse(['error' => 'Failed to create payment order'], 500);
        }
        
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function processStripePayment($orderId, $data) {
    // Similar implementation for Stripe
    sendJsonResponse(['error' => 'Stripe integration coming soon'], 501);
}

function processPayPalPayment($orderId, $data) {
    // Similar implementation for PayPal
    sendJsonResponse(['error' => 'PayPal integration coming soon'], 501);
}

function verifyPayment() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['payment_method']) || !isset($data['payment_response'])) {
        sendJsonResponse(['error' => 'Payment method and response are required'], 400);
    }
    
    $paymentMethod = $data['payment_method'];
    $paymentResponse = $data['payment_response'];
    
    switch ($paymentMethod) {
        case 'razorpay':
            verifyRazorpayPayment($paymentResponse);
            break;
        case 'stripe':
            verifyStripePayment($paymentResponse);
            break;
        case 'paypal':
            verifyPayPalPayment($paymentResponse);
            break;
        default:
            sendJsonResponse(['error' => 'Invalid payment method'], 400);
    }
}

function verifyRazorpayPayment($response) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $razorpayOrderId = $response['razorpay_order_id'];
        $razorpayPaymentId = $response['razorpay_payment_id'];
        $razorpaySignature = $response['razorpay_signature'];
        
        // Get order details
        $query = "SELECT o.*, u.email as user_email FROM orders o 
                  JOIN users u ON o.user_id = u.id 
                  WHERE o.payment_id = :payment_id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':payment_id', $razorpayOrderId);
        $stmt->execute();
        
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            sendJsonResponse(['error' => 'Order not found'], 404);
        }
        
        // Verify signature
        $secret = RAZORPAY_KEY_SECRET;
        $generatedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $secret);
        
        if ($generatedSignature !== $razorpaySignature) {
            sendJsonResponse(['error' => 'Invalid payment signature'], 400);
        }
        
        // Verify payment with Razorpay
        $apiKey = RAZORPAY_KEY_ID;
        $apiSecret = RAZORPAY_KEY_SECRET;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.razorpay.com/v1/payments/$razorpayPaymentId");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $apiKey . ':' . $apiSecret);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $paymentData = json_decode($response, true);
            
            if ($paymentData['status'] === 'captured') {
                // Update order status
                $query = "UPDATE orders SET 
                          status = 'paid', 
                          transaction_id = :transaction_id,
                          payment_method = 'razorpay'
                          WHERE id = :id";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':transaction_id', $razorpayPaymentId);
                $stmt->bindParam(':id', $order['id']);
                $stmt->execute();
                
                // Create download links
                createDownloadLinks($order['id'], $order['user_id']);
                
                // Send confirmation email
                sendOrderConfirmationEmail($order['user_email'], $order);
                
                logActivity($order['user_id'], 'payment_completed', "Payment completed for order {$order['order_number']}");
                
                sendJsonResponse([
                    'success' => true,
                    'message' => 'Payment verified successfully',
                    'order_id' => $order['id'],
                    'order_number' => $order['order_number']
                ]);
            } else {
                sendJsonResponse(['error' => 'Payment not captured'], 400);
            }
        } else {
            sendJsonResponse(['error' => 'Payment verification failed'], 500);
        }
        
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function verifyStripePayment($response) {
    sendJsonResponse(['error' => 'Stripe verification coming soon'], 501);
}

function verifyPayPalPayment($response) {
    sendJsonResponse(['error' => 'PayPal verification coming soon'], 501);
}

function createDownloadLinks($orderId, $userId) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Get order items
        $query = "SELECT oi.product_id, p.name FROM order_items oi 
                  JOIN products p ON oi.product_id = p.id 
                  WHERE oi.order_id = :order_id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();
        
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($items as $item) {
            $downloadLink = generateRandomString(32);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days')); // 30 days expiry
            
            $query = "INSERT INTO downloads (order_id, product_id, user_id, download_link, expires_at) 
                      VALUES (:order_id, :product_id, :user_id, :download_link, :expires_at)";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->bindParam(':product_id', $item['product_id']);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':download_link', $downloadLink);
            $stmt->bindParam(':expires_at', $expiresAt);
            
            $stmt->execute();
        }
    } catch(PDOException $e) {
        error_log("Failed to create download links: " . $e->getMessage());
    }
}

function applyCoupon($couponCode, $subtotal) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT * FROM coupons 
                  WHERE code = :code AND is_active = 1 
                  AND (expires_at IS NULL OR expires_at > NOW())
                  AND (usage_limit IS NULL OR used_count < usage_limit)
                  AND minimum_amount <= :subtotal";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':code', $couponCode);
        $stmt->bindParam(':subtotal', $subtotal);
        $stmt->execute();
        
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$coupon) {
            return 0;
        }
        
        if ($coupon['discount_type'] === 'fixed') {
            return min($coupon['discount_value'], $subtotal);
        } else {
            return $subtotal * ($coupon['discount_value'] / 100);
        }
    } catch(PDOException $e) {
        return 0;
    }
}

function sendOrderConfirmationEmail($email, $order) {
    $subject = "Order Confirmation - " . SITE_NAME;
    $message = "
        <h2>Order Confirmation</h2>
        <p>Thank you for your purchase! Your order has been successfully processed.</p>
        
        <h3>Order Details</h3>
        <p><strong>Order Number:</strong> {$order['order_number']}</p>
        <p><strong>Total Amount:</strong> " . formatPrice($order['final_amount']) . "</p>
        <p><strong>Status:</strong> Paid</p>
        
        <p>You can download your purchased products from your account dashboard.</p>
        
        <p>Thank you for choosing " . SITE_NAME . "!</p>
    ";
    
    return sendEmail($email, $subject, $message);
}

function paymentSuccess() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['order_id'])) {
        sendJsonResponse(['error' => 'Order ID is required'], 400);
    }
    
    $orderId = $data['order_id'];
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT * FROM orders WHERE id = :id AND status = 'paid'";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $orderId);
        $stmt->execute();
        
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            sendJsonResponse(['error' => 'Order not found or not paid'], 404);
        }
        
        // Get download links
        $query = "SELECT dl.*, p.name as product_name FROM downloads dl 
                  JOIN products p ON dl.product_id = p.id 
                  WHERE dl.order_id = :order_id AND dl.expires_at > NOW()";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':order_id', $orderId);
        $stmt->execute();
        
        $downloads = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        sendJsonResponse([
            'success' => true,
            'order' => $order,
            'downloads' => $downloads
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function paymentFailed() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['order_id'])) {
        sendJsonResponse(['error' => 'Order ID is required'], 400);
    }
    
    $orderId = $data['order_id'];
    $reason = $data['reason'] ?? 'Payment failed';
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "UPDATE orders SET status = 'failed' WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $orderId);
        $stmt->execute();
        
        logActivity(getCurrentUserId(), 'payment_failed', "Payment failed for order ID: $orderId. Reason: $reason");
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Payment status updated'
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}
?>
