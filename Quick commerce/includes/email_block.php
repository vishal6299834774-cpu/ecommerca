<?php
require_once 'email_templates.php';

class EmailBlock {
    
    /**
     * Send order confirmation email
     */
    public static function sendOrderConfirmation($orderId) {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            // Get order details with items
            $query = "SELECT o.*, u.name, u.email, ds.name as store_name, ds.address as store_address
                      FROM orders o
                      JOIN users u ON o.user_id = u.id
                      JOIN dark_stores ds ON o.dark_store_id = ds.id
                      WHERE o.id = :order_id";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->execute();
            
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($order) {
                // Get order items
                $itemsQuery = "SELECT oi.*, p.name, p.unit_size
                             FROM order_items oi
                             JOIN products p ON oi.product_id = p.id
                             WHERE oi.order_id = :order_id";
                
                $stmt = $conn->prepare($itemsQuery);
                $stmt->bindParam(':order_id', $orderId);
                $stmt->execute();
                
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $orderData = [
                    'order_number' => $order['order_number'],
                    'created_at' => $order['created_at'],
                    'payment_method' => $order['payment_method'],
                    'estimated_delivery_time' => $order['estimated_delivery_time'],
                    'delivery_address' => $order['delivery_address'],
                    'store_name' => $order['store_name'],
                    'store_address' => $order['store_address'],
                    'total_amount' => $order['total_amount'],
                    'delivery_fee' => $order['delivery_fee'],
                    'tax_amount' => $order['tax_amount'],
                    'discount_amount' => $order['discount_amount'],
                    'final_amount' => $order['final_amount'],
                    'items' => $items
                ];
                
                return EmailTemplates::orderConfirmation($orderData, $order['email']);
            }
            
            return false;
        } catch(PDOException $e) {
            error_log("Error sending order confirmation: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send order delivered email
     */
    public static function sendOrderDelivered($orderId) {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            // Get order details
            $query = "SELECT o.*, u.name, u.email, dp.name as delivery_partner_name
                      FROM orders o
                      JOIN users u ON o.user_id = u.id
                      LEFT JOIN delivery_partners dp ON o.delivery_partner_id = dp.id
                      WHERE o.id = :order_id AND o.order_status = 'delivered'";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->execute();
            
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($order) {
                return EmailTemplates::orderDelivered($order, $order['email']);
            }
            
            return false;
        } catch(PDOException $e) {
            error_log("Error sending order delivered email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send password reset email
     */
    public static function sendPasswordReset($email, $userType = 'user') {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            $table = $userType === 'delivery_partner' ? 'delivery_partners' : 'users';
            
            // Get user details and generate reset token
            $query = "SELECT id, name FROM {$table} WHERE email = :email";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                $resetToken = generateRandomString(32);
                $expiryTime = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Update reset token
                $updateQuery = "UPDATE {$table} SET reset_token = :reset_token, reset_token_expiry = :expiry WHERE id = :id";
                $stmt = $conn->prepare($updateQuery);
                $stmt->bindParam(':reset_token', $resetToken);
                $stmt->bindParam(':expiry', $expiryTime);
                $stmt->bindParam(':id', $user['id']);
                $stmt->execute();
                
                return EmailTemplates::passwordReset($user, $resetToken);
            }
            
            return false;
        } catch(PDOException $e) {
            error_log("Error sending password reset email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send welcome email to new user
     */
    public static function sendWelcomeEmail($userId) {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            $query = "SELECT name, email FROM users WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $userId);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                return EmailTemplates::welcomeEmail($user);
            }
            
            return false;
        } catch(PDOException $e) {
            error_log("Error sending welcome email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send welcome email to new delivery partner
     */
    public static function sendDeliveryPartnerWelcome($partnerId) {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            $query = "SELECT name, email, phone, vehicle_type FROM delivery_partners WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $partnerId);
            $stmt->execute();
            
            $partner = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($partner) {
                return EmailTemplates::deliveryPartnerWelcome($partner);
            }
            
            return false;
        } catch(PDOException $e) {
            error_log("Error sending delivery partner welcome email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send order status update email
     */
    public static function sendOrderStatusUpdate($orderId, $status) {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            $query = "SELECT o.*, u.name, u.email
                      FROM orders o
                      JOIN users u ON o.user_id = u.id
                      WHERE o.id = :order_id";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->execute();
            
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($order) {
                return EmailTemplates::orderStatusUpdate($order, $order['email'], $status);
            }
            
            return false;
        } catch(PDOException $e) {
            error_log("Error sending order status update email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send promotional emails
     */
    public static function sendPromotionalEmail($userIds, $campaignData) {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            $placeholders = str_repeat('?,', count($userIds));
            $query = "SELECT name, email FROM users WHERE id IN ($placeholders)";
            
            $stmt = $conn->prepare($query);
            foreach ($userIds as $i => $userId) {
                $stmt->bindValue($i + 1, $userId);
            }
            $stmt->execute();
            
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $successCount = 0;
            
            foreach ($users as $user) {
                $subject = $campaignData['subject'];
                $message = $campaignData['message'];
                
                // Personalize the message
                $message = str_replace('{name}', $user['name'], $message);
                $message = str_replace('{email}', $user['email'], $message);
                
                if (self::sendEmail($user['email'], $subject, $message)) {
                    $successCount++;
                }
            }
            
            return $successCount;
        } catch(PDOException $e) {
            error_log("Error sending promotional emails: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Send abandoned cart reminder email
     */
    public static function sendAbandonedCartReminder($userId, $cartItems) {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            // Get user details
            $query = "SELECT name, email FROM users WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $userId);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && !empty($cartItems)) {
                $subject = "Your Quick Commerce Cart is Waiting! 🛒";
                
                $message = "
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset='UTF-8'>
                    <title>Cart Reminder</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
                        .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                        .header { background: linear-gradient(135deg, #FF6B35, #FF8C5A); color: white; padding: 30px 20px; text-align: center; }
                        .header h1 { margin: 0; font-size: 28px; }
                        .header p { margin: 10px 0 0; opacity: 0.9; }
                        .content { padding: 30px 20px; }
                        .cart-icon { font-size: 60px; color: #FF6B35; margin-bottom: 20px; text-align: center; }
                        .cart-items { margin: 20px 0; }
                        .cart-item { display: flex; align-items: center; padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 10px; }
                        .cart-item:last-child { margin-bottom: 0; }
                        .item-image { width: 50px; height: 50px; border-radius: 8px; margin-right: 15px; background: #e9ecef; }
                        .item-details { flex: 1; }
                        .item-name { font-weight: 600; color: #333; margin-bottom: 5px; }
                        .item-price { color: #FF6B35; font-weight: 600; }
                        .cart-summary { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
                        .cart-summary h3 { margin: 0 0 10px 0; color: #333; }
                        .total-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
                        .total-row:last-child { border-top: 2px solid #FF6B35; padding-top: 10px; margin-top: 10px; }
                        .total-row strong { color: #FF6B35; font-size: 18px; }
                        .cta-section { text-align: center; margin: 30px 0; }
                        .cta-btn { display: inline-block; background: #FF6B35; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 18px; }
                        .footer { background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef; }
                        .footer p { margin: 0; color: #6c757d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>🛒 Your Cart is Waiting!</h1>
                            <p>Complete your order to get your items delivered in minutes</p>
                        </div>
                        
                        <div class='content'>
                            <div class='cart-icon'>🛒</div>
                            
                            <h2 style='text-align: center; color: #333;'>Hi {$user['name']},</h2>
                            <p style='text-align: center; color: #6c757d; margin-bottom: 30px;'>You have items in your cart waiting for you. Complete your order now to get them delivered in 10-30 minutes!</p>
                            
                            <div class='cart-items'>
                ";
                
                $totalAmount = 0;
                foreach ($cartItems as $item) {
                    $itemTotal = $item['price'] * $item['quantity'];
                    $totalAmount += $itemTotal;
                    
                    $message .= "
                                <div class='cart-item'>
                                    <div class='item-image'></div>
                                    <div class='item-details'>
                                        <div class='item-name'>{$item['name']}</div>
                                        <div class='item-price'>" . formatPrice($item['price']) . " x {$item['quantity']}</div>
                                    </div>
                                </div>
                    ";
                }
                
                $message .= "
                            </div>
                            
                            <div class='cart-summary'>
                                <h3>Order Summary</h3>
                                <div class='total-row'>
                                    <span>Subtotal:</span>
                                    <strong>" . formatPrice($totalAmount) . "</strong>
                                </div>
                                <div class='total-row'>
                                    <span>Delivery Fee:</span>
                                    <strong>" . formatPrice(DEFAULT_DELIVERY_FEE) . "</strong>
                                </div>
                                <div class='total-row'>
                                    <span>Total:</span>
                                    <strong>" . formatPrice($totalAmount + DEFAULT_DELIVERY_FEE) . "</strong>
                                </div>
                            </div>
                            
                            <div class='cta-section'>
                                <a href='" . SITE_URL . "cart.php' class='cta-btn'>Complete Order</a>
                            </div>
                            
                            <div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                                <h4 style='color: #856404; margin: 0 0 10px 0;'>⏰ Don't Miss Out!</h4>
                                <p style='color: #856404; margin: 0;'>Items in cart may go out of stock. Complete your order now!</p>
                            </div>
                        </div>
                        
                        <div class='footer'>
                            <p>Quick delivery guaranteed! 🚀</p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                return self::sendEmail($user['email'], $subject, $message);
            }
            
            return false;
        } catch(PDOException $e) {
            error_log("Error sending abandoned cart email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send low stock alert email to admin
     */
    public static function sendLowStockAlert($productId, $stockQuantity, $storeId) {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            // Get product and store details
            $query = "SELECT p.name, p.unit_size, ds.name as store_name, ds.address as store_address
                      FROM products p
                      JOIN store_inventory si ON p.id = si.product_id
                      JOIN dark_stores ds ON si.dark_store_id = ds.id
                      WHERE p.id = :product_id AND si.dark_store_id = :store_id";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':product_id', $productId);
            $stmt->bindParam(':store_id', $storeId);
            $stmt->execute();
            
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($data) {
                $subject = "🚨 Low Stock Alert - {$data['name']}";
                
                $message = "
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset='UTF-8'>
                    <title>Low Stock Alert</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
                        .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                        .header { background: linear-gradient(135deg, #e74c3c, #c0392b); color: white; padding: 30px 20px; text-align: center; }
                        .header h1 { margin: 0; font-size: 28px; }
                        .header p { margin: 10px 0 0; opacity: 0.9; }
                        .content { padding: 30px 20px; }
                        .alert-icon { font-size: 60px; color: #e74c3c; margin-bottom: 20px; text-align: center; }
                        .alert-info { background: #f8d7da; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #e74c3c; }
                        .alert-info h3 { margin: 0 0 10px 0; color: #721c24; }
                        .alert-info p { margin: 0; color: #721c24; }
                        .alert-info strong { color: #e74c3c; }
                        .action-btn { display: inline-block; background: #e74c3c; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: 600; margin: 10px; }
                        .action-btn.primary { background: #27ae60; }
                        .footer { background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef; }
                        .footer p { margin: 0; color: #6c757d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>🚨 Low Stock Alert</h1>
                            <p>Product inventory needs attention</p>
                        </div>
                        
                        <div class='content'>
                            <div class='alert-icon'>⚠️</div>
                            
                            <div class='alert-info'>
                                <h3>Low Stock Alert</h3>
                                <p><strong>Product:</strong> {$data['name']} ({$data['unit_size']})</p>
                                <p><strong>Current Stock:</strong> <strong style='color: #e74c3c;'>{$stockQuantity}</strong></p>
                                <p><strong>Store:</strong> {$data['store_name']}</p>
                                <p><strong>Address:</strong> {$data['store_address']}</p>
                            </div>
                            
                            <div style='text-align: center; margin: 30px 0;'>
                                <h4 style='color: #333; margin-bottom: 20px;'>Recommended Actions:</h4>
                                <a href='" . SITE_URL . "admin/inventory.php?product={$productId}&store={$storeId}' class='action-btn primary'>Restock Product</a>
                                <a href='" . SITE_URL . "admin/inventory.php' class='action-btn'>View All Inventory</a>
                            </div>
                        </div>
                        
                        <div class='footer'>
                            <p>⚠️ Please restock soon to avoid order cancellations</p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                // Send to admin email
                return self::sendEmail('admin@quickcommerce.com', $subject, $message);
            }
            
            return false;
        } catch(PDOException $e) {
            error_log("Error sending low stock alert: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send review request email
     */
    public static function sendReviewRequest($orderId, $userEmail) {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            $query = "SELECT o.order_number, u.name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = :order_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->execute();
            
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($order) {
                $subject = "How was your Quick Commerce experience? ⭐";
                
                $message = "
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset='UTF-8'>
                    <title>Review Request</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
                        .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                        .header { background: linear-gradient(135deg, #f39c12, #f1c40f); color: white; padding: 30px 20px; text-align: center; }
                        .header h1 { margin: 0; font-size: 28px; }
                        .header p { margin: 10px 0 0; opacity: 0.9; }
                        .content { padding: 30px 20px; text-align: center; }
                        .rating-icon { font-size: 60px; color: #f39c12; margin-bottom: 20px; }
                        .rating-section { margin: 30px 0; }
                        .stars { font-size: 30px; color: #ddd; margin: 20px 0; }
                        .star { cursor: pointer; transition: color 0.3s; }
                        .star:hover { color: #f39c12; }
                        .review-btn { display: inline-block; background: #f39c12; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 18px; margin: 10px; }
                        .footer { background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef; }
                        .footer p { margin: 0; color: #6c757d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>⭐ Rate Your Experience</h1>
                            <p>How was your Quick Commerce order?</p>
                        </div>
                        
                        <div class='content'>
                            <div class='rating-icon'>🌟</div>
                            
                            <h2 style='color: #333; margin-bottom: 10px;'>Hi {$order['name']}</h2>
                            <p style='color: #6c757d; margin-bottom: 30px;'>Your order #{$order['order_number']} has been delivered! We'd love to hear about your experience.</p>
                            
                            <div class='rating-section'>
                                <h3 style='color: #333;'>Rate your experience:</h3>
                                <div class='stars'>
                                    <span class='star'>☆</span>
                                    <span class='star'>☆</span>
                                    <span class='star'>☆</span>
                                    <span class='star'>☆</span>
                                    <span class='star'>☆</span>
                                </div>
                            </div>
                            
                            <div style='margin: 30px 0;'>
                                <a href='" . SITE_URL . "rate-order.php?order={$orderId}&rating=5' class='review-btn'>Rate Order</a>
                                <a href='" . SITE_URL . "rate-order.php?order={$orderId}' class='review-btn'>Write Review</a>
                            </div>
                            
                            <div style='background: #e8f5e8; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                                <h4 style='color: #27ae60; margin: 0 0 10px 0;'>🎁 Your feedback helps us improve!</h4>
                                <p style='color: #27ae60; margin: 0;'>Your reviews help us serve you better and improve our service.</p>
                            </div>
                        </div>
                        
                        <div class='footer'>
                            <p>Thank you for choosing Quick Commerce! 🛒</p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                return self::sendEmail($userEmail, $subject, $message);
            }
            
            return false;
        } catch(PDOException $e) {
            error_log("Error sending review request email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send promotional SMS
     */
    public static function sendPromotionalSMS($phoneNumber, $message) {
        return EmailTemplates::sendSMS($phoneNumber, $message);
    }
    
    /**
     * Send order status SMS
     */
    public static function sendOrderStatusSMS($phoneNumber, $orderNumber, $status) {
        $statusMessages = [
            'confirmed' => "Your order #{$orderNumber} has been confirmed",
            'preparing' => "Your order #{$orderNumber} is being prepared",
            'ready' => "Your order #{$orderNumber} is ready for pickup",
            'picked_up' => "Your order #{$orderNumber} has been picked up",
            'on_the_way' => "Your order #{$orderNumber} is on the way",
            'delivered' => "Your order #{$orderNumber} has been delivered!"
        ];
        
        $message = $statusMessages[$status] ?? "Your order #{$orderNumber} status updated";
        $message .= " - Quick Commerce";
        
        return self::sendSMS($phoneNumber, $message);
    }
    
    /**
     * Send OTP for login/verification
     */
    public static function sendOTP($phoneNumber, $otp, $purpose = 'login') {
        $message = "Your Quick Commerce {$purpose} OTP is: {$otp}. Valid for 10 minutes. - QC";
        return self::sendSMS($phoneNumber, $message);
    }
}
?>
