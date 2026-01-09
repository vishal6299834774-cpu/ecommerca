<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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
    case 'add':
        addToCart();
        break;
    case 'update':
        updateCartItem();
        break;
    case 'remove':
        removeFromCart();
        break;
    case 'get':
        getCart();
        break;
    case 'clear':
        clearCart();
        break;
    default:
        sendJsonResponse(['error' => 'Invalid action'], 400);
}

function addToCart() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['product_id'])) {
        sendJsonResponse(['error' => 'Product ID is required'], 400);
    }
    
    $productId = (int)$data['product_id'];
    $quantity = isset($data['quantity']) ? (int)$data['quantity'] : 1;
    $userId = getCurrentUserId();
    
    if ($quantity < 1) {
        sendJsonResponse(['error' => 'Quantity must be at least 1'], 400);
    }
    
    try {
        // Check if product exists and is active
        $productQuery = "SELECT id, name, price, is_active FROM products WHERE id = :id";
        $stmt = $conn->prepare($productQuery);
        $stmt->bindParam(':id', $productId);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            sendJsonResponse(['error' => 'Product not found'], 404);
        }
        
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product['is_active']) {
            sendJsonResponse(['error' => 'Product is not available'], 400);
        }
        
        // Check if item already in cart
        $cartQuery = "SELECT id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id";
        $stmt = $conn->prepare($cartQuery);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':product_id', $productId);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            // Update existing item
            $cartItem = $stmt->fetch(PDO::FETCH_ASSOC);
            $newQuantity = $cartItem['quantity'] + $quantity;
            
            $updateQuery = "UPDATE cart SET quantity = :quantity WHERE id = :id";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bindParam(':quantity', $newQuantity);
            $stmt->bindParam(':id', $cartItem['id']);
            $stmt->execute();
            
            $message = 'Cart item updated';
        } else {
            // Add new item
            $insertQuery = "INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)";
            $stmt = $conn->prepare($insertQuery);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':product_id', $productId);
            $stmt->bindParam(':quantity', $quantity);
            $stmt->execute();
            
            $message = 'Item added to cart';
        }
        
        sendJsonResponse([
            'success' => true,
            'message' => $message
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function updateCartItem() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['product_id']) || !isset($data['quantity'])) {
        sendJsonResponse(['error' => 'Product ID and quantity are required'], 400);
    }
    
    $productId = (int)$data['product_id'];
    $quantity = (int)$data['quantity'];
    $userId = getCurrentUserId();
    
    if ($quantity < 1) {
        sendJsonResponse(['error' => 'Quantity must be at least 1'], 400);
    }
    
    try {
        $query = "UPDATE cart SET quantity = :quantity WHERE user_id = :user_id AND product_id = :product_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':product_id', $productId);
        
        if ($stmt->execute()) {
            sendJsonResponse([
                'success' => true,
                'message' => 'Cart updated successfully'
            ]);
        } else {
            sendJsonResponse(['error' => 'Failed to update cart'], 500);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function removeFromCart() {
    $db = new Database();
    $conn = $db->getConnection();
    
    if (!isset($_GET['product_id'])) {
        sendJsonResponse(['error' => 'Product ID is required'], 400);
    }
    
    $productId = (int)$_GET['product_id'];
    $userId = getCurrentUserId();
    
    try {
        $query = "DELETE FROM cart WHERE user_id = :user_id AND product_id = :product_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':product_id', $productId);
        
        if ($stmt->execute()) {
            sendJsonResponse([
                'success' => true,
                'message' => 'Item removed from cart'
            ]);
        } else {
            sendJsonResponse(['error' => 'Failed to remove item'], 500);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getCart() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $userId = getCurrentUserId();
    
    try {
        $query = "SELECT c.*, p.name, p.price, p.screenshot1, p.is_active, p.slug, 
                         cat.name as category_name, cat.slug as category_slug
                  FROM cart c
                  JOIN products p ON c.product_id = p.id
                  LEFT JOIN categories cat ON p.category_id = cat.id
                  WHERE c.user_id = :user_id
                  ORDER BY c.created_at DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $totalItems = 0;
        $totalAmount = 0;
        $validItems = [];
        
        foreach ($cartItems as $item) {
            if (!$item['is_active']) {
                // Remove inactive products from cart
                $deleteQuery = "DELETE FROM cart WHERE id = :id";
                $stmt = $conn->prepare($deleteQuery);
                $stmt->bindParam(':id', $item['id']);
                $stmt->execute();
                continue;
            }
            
            $itemTotal = $item['price'] * $item['quantity'];
            $totalAmount += $itemTotal;
            $totalItems += $item['quantity'];
            
            $validItems[] = [
                'cart_id' => $item['id'],
                'product_id' => $item['product_id'],
                'name' => $item['name'],
                'slug' => $item['slug'],
                'price' => (float)$item['price'],
                'price_formatted' => formatPrice($item['price']),
                'quantity' => (int)$item['quantity'],
                'item_total' => $itemTotal,
                'item_total_formatted' => formatPrice($itemTotal),
                'image_url' => $item['screenshot1'] ? SITE_URL . $item['screenshot1'] : null,
                'category_name' => $item['category_name'],
                'category_slug' => $item['category_slug']
            ];
        }
        
        $taxAmount = $totalAmount * TAX_RATE;
        $finalAmount = $totalAmount + $taxAmount;
        
        sendJsonResponse([
            'success' => true,
            'cart_items' => $validItems,
            'summary' => [
                'total_items' => $totalItems,
                'subtotal' => $totalAmount,
                'subtotal_formatted' => formatPrice($totalAmount),
                'tax_rate' => TAX_RATE * 100,
                'tax_amount' => $taxAmount,
                'tax_amount_formatted' => formatPrice($taxAmount),
                'total_amount' => $finalAmount,
                'total_amount_formatted' => formatPrice($finalAmount)
            ]
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function clearCart() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $userId = getCurrentUserId();
    
    try {
        $query = "DELETE FROM cart WHERE user_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        
        if ($stmt->execute()) {
            sendJsonResponse([
                'success' => true,
                'message' => 'Cart cleared successfully'
            ]);
        } else {
            sendJsonResponse(['error' => 'Failed to clear cart'], 500);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}
?>
