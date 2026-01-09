<?php
require_once 'config/settings_quick_commerce.php';

class EmailTemplates {
    
    // Order Confirmation Email
    public static function orderConfirmation($orderData, $userEmail) {
        $subject = "Order Confirmation - Quick Commerce Order #{$orderData['order_number']}";
        
        $message = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Order Confirmation</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #FF6B35, #FF8C5A); color: white; padding: 30px 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; }
                .header p { margin: 10px 0 0; opacity: 0.9; }
                .content { padding: 30px 20px; }
                .order-info { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
                .order-info h3 { margin: 0 0 15px 0; color: #333; }
                .order-details { margin: 0; padding: 0; list-style: none; }
                .order-details li { display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #e9ecef; }
                .order-details li:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
                .order-details strong { color: #333; }
                .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                .items-table th { background: #f8f9fa; padding: 12px; text-align: left; border-bottom: 2px solid #FF6B35; }
                .items-table td { padding: 12px; border-bottom: 1px solid #e9ecef; }
                .items-table .item-name { font-weight: 600; }
                .items-table .item-price { text-align: right; font-weight: 600; }
                .total-section { text-align: right; margin-top: 20px; }
                .total-row { display: flex; justify-content: flex-end; align-items: center; margin-bottom: 10px; }
                .total-row strong { margin-left: 20px; font-size: 18px; }
                .total-row.grand-total strong { color: #FF6B35; font-size: 20px; }
                .delivery-info { background: #e8f5e8; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
                .delivery-info h3 { margin: 0 0 10px 0; color: #27ae60; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef; }
                .footer p { margin: 0; color: #6c757d; font-size: 14px; }
                .footer a { color: #FF6B35; text-decoration: none; }
                .footer a:hover { text-decoration: underline; }
                .btn { display: inline-block; background: #FF6B35; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: 600; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🚀 Order Confirmed!</h1>
                    <p>Your order has been placed successfully and will be delivered soon</p>
                </div>
                
                <div class='content'>
                    <div class='order-info'>
                        <h3>Order Details</h3>
                        <ul class='order-details'>
                            <li><strong>Order Number:</strong> #{$orderData['order_number']}</li>
                            <li><strong>Order Time:</strong> " . date('M j, Y H:i A', strtotime($orderData['created_at'])) . "</li>
                            <li><strong>Payment Method:</strong> " . ucfirst($orderData['payment_method']) . "</li>
                            <li><strong>Estimated Delivery:</strong> " . date('H:i A', strtotime($orderData['estimated_delivery_time'])) . "</li>
                        </ul>
                    </div>
                    
                    <h3>Order Items</h3>
                    <table class='items-table'>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Price</th>
                            </tr>
                        </thead>
                        <tbody>
        ";
        
        foreach ($orderData['items'] as $item) {
            $message .= "
                            <tr>
                                <td class='item-name'>{$item['name']}</td>
                                <td>{$item['quantity']}</td>
                                <td class='item-price'>" . formatPrice($item['total_price']) . "</td>
                            </tr>
            ";
        }
        
        $message .= "
                        </tbody>
                    </table>
                    
                    <div class='total-section'>
                        <div class='total-row'>
                            <span>Subtotal:</span>
                            <strong>" . formatPrice($orderData['total_amount']) . "</strong>
                        </div>
                        <div class='total-row'>
                            <span>Delivery Fee:</span>
                            <strong>" . formatPrice($orderData['delivery_fee']) . "</strong>
                        </div>
                        <div class='total-row'>
                            <span>Tax:</span>
                            <strong>" . formatPrice($orderData['tax_amount']) . "</strong>
                        </div>
                        " . ($orderData['discount_amount'] > 0 ? "
                        <div class='total-row'>
                            <span>Discount:</span>
                            <strong style='color: #27ae60;'>-" . formatPrice($orderData['discount_amount']) . "</strong>
                        </div>
                        " : "") . "
                        <div class='total-row grand-total'>
                            <span>Total Amount:</span>
                            <strong>" . formatPrice($orderData['final_amount']) . "</strong>
                        </div>
                    </div>
                    
                    <div class='delivery-info'>
                        <h3>📍 Delivery Information</h3>
                        <p><strong>Delivery Address:</strong><br>{$orderData['delivery_address']}</p>
                        <p><strong>Store:</strong> {$orderData['store_name']}</p>
                        <p><strong>Estimated Delivery Time:</strong> " . date('h:i A', strtotime($orderData['estimated_delivery_time'])) . "</p>
                    </div>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . SITE_URL . "orders.php' class='btn'>Track Your Order</a>
                    </div>
                </div>
                
                <div class='footer'>
                    <p>Thank you for choosing Quick Commerce! 🛒</p>
                    <p>Need help? <a href='mailto:support@quickcommerce.com'>Contact Support</a> | <a href='tel:1800-123-4567'>Call 1800-123-4567</a></p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return self::sendEmail($userEmail, $subject, $message);
    }
    
    // Order Delivered Email
    public static function orderDelivered($orderData, $userEmail) {
        $subject = "Order Delivered - Quick Commerce Order #{$orderData['order_number']}";
        
        $message = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Order Delivered</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #27ae60, #2ecc71); color: white; padding: 30px 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; }
                .header p { margin: 10px 0 0; opacity: 0.9; }
                .content { padding: 30px 20px; text-align: center; }
                .success-icon { font-size: 60px; color: #27ae60; margin-bottom: 20px; }
                .order-info { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .order-info h3 { margin: 0 0 15px 0; color: #333; }
                .order-details { margin: 0; padding: 0; list-style: none; }
                .order-details li { display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #e9ecef; }
                .order-details li:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
                .order-details strong { color: #333; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef; }
                .footer p { margin: 0; color: #6c757d; font-size: 14px; }
                .btn { display: inline-block; background: #27ae60; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: 600; margin: 10px; }
                .btn-primary { background: #FF6B35; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✅ Order Delivered!</h1>
                    <p>Your order has been successfully delivered</p>
                </div>
                
                <div class='content'>
                    <div class='success-icon'>🎉</div>
                    
                    <h2>Thank you for your order!</h2>
                    <p style='color: #6c757d; margin-bottom: 30px;'>We hope you enjoy your products. Your order #{$orderData['order_number']} has been delivered successfully.</p>
                    
                    <div class='order-info'>
                        <h3>Order Summary</h3>
                        <ul class='order-details'>
                            <li><strong>Order Number:</strong> #{$orderData['order_number']}</li>
                            <li><strong>Delivered At:</strong> " . date('M j, Y H:i A', strtotime($orderData['actual_delivery_time'])) . "</li>
                            <li><strong>Total Amount:</strong> " . formatPrice($orderData['final_amount']) . "</li>
                            <li><strong>Delivery Partner:</strong> {$orderData['delivery_partner_name']}</li>
                        </ul>
                    </div>
                    
                    <div style='margin: 30px 0;'>
                        <h3>What's Next?</h3>
                        <p style='color: #6c757d;'>Rate your experience and help us serve you better:</p>
                        <a href='" . SITE_URL . "rate-order.php?order={$orderData['id']}' class='btn'>Rate Your Order</a>
                        <a href='" . SITE_URL . "products.php' class='btn btn-primary'>Order Again</a>
                    </div>
                    
                    <div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <h4 style='color: #856404; margin: 0 0 10px 0;'>📱 Get the Quick Commerce App</h4>
                        <p style='color: #856404; margin: 0;'>Order faster, track deliveries in real-time, and get exclusive app-only deals!</p>
                        <a href='" . SITE_URL . "app-download' class='btn'>Download App</a>
                    </div>
                </div>
                
                <div class='footer'>
                    <p>We'd love to hear from you! <a href='mailto:support@quickcommerce.com'>Contact Support</a> | <a href='tel:1800-123-4567'>Call 1800-123-4567</a></p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return self::sendEmail($userEmail, $subject, $message);
    }
    
    // Password Reset Email
    public static function passwordReset($userData, $resetToken) {
        $subject = "Reset Your Quick Commerce Password";
        
        $resetLink = SITE_URL . "reset-password.php?token=" . $resetToken;
        
        $message = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Password Reset</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #FF6B35, #FF8C5A); color: white; padding: 30px 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; }
                .header p { margin: 10px 0 0; opacity: 0.9; }
                .content { padding: 30px 20px; text-align: center; }
                .reset-icon { font-size: 60px; color: #FF6B35; margin-bottom: 20px; }
                .reset-info { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .reset-btn { display: inline-block; background: #FF6B35; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 18px; margin: 20px 0; }
                .reset-btn:hover { background: #E55A2B; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef; }
                .footer p { margin: 0; color: #6c757d; font-size: 14px; }
                .security-note { background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0; font-size: 14px; color: #856404; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔐 Password Reset</h1>
                    <p>Reset your Quick Commerce account password</p>
                </div>
                
                <div class='content'>
                    <div class='reset-icon'>🔑</div>
                    
                    <h2>Hi {$userData['name']},</h2>
                    <p style='color: #6c757d; margin-bottom: 30px;'>We received a request to reset your password for your Quick Commerce account.</p>
                    
                    <div class='security-note'>
                        <strong>⚠️ Security Note:</strong> This link will expire in 1 hour for your security. If you didn't request this, please ignore this email.
                    </div>
                    
                    <div class='reset-info'>
                        <h3>Reset Instructions:</h3>
                        <ol style='text-align: left; color: #6c757d;'>
                            <li>Click the button below to reset your password</li>
                            <li>Create a new password (minimum 6 characters)</li>
                            <li>Confirm your new password</li>
                            <li>Login with your new password</li>
                        </ol>
                    </div>
                    
                    <a href='{$resetLink}' class='reset-btn'>Reset Password</a>
                    
                    <p style='color: #6c757d; font-size: 14px; margin-top: 20px;'>If the button doesn't work, copy and paste this link into your browser:</p>
                    <p style='word-break: break-all; background: #f8f9fa; padding: 10px; border-radius: 4px; font-size: 12px;'>{$resetLink}</p>
                </div>
                
                <div class='footer'>
                    <p>Need help? <a href='mailto:support@quickcommerce.com'>Contact Support</a> | <a href='tel:1800-123-4567'>Call 1800-123-4567</a></p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return self::sendEmail($userData['email'], $subject, $message);
    }
    
    // Welcome Email for New Users
    public static function welcomeEmail($userData) {
        $subject = "Welcome to Quick Commerce! 🚀";
        
        $message = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Welcome to Quick Commerce</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #FF6B35, #FF8C5A); color: white; padding: 30px 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; }
                .header p { margin: 10px 0 0; opacity: 0.9; }
                .content { padding: 30px 20px; }
                .welcome-icon { font-size: 60px; color: #FF6B35; margin-bottom: 20px; text-align: center; }
                .features { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 30px 0; }
                .feature { text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px; }
                .feature-icon { font-size: 30px; color: #FF6B35; margin-bottom: 10px; }
                .feature h3 { margin: 0 0 10px 0; color: #333; }
                .feature p { margin: 0; color: #6c757d; font-size: 14px; }
                .cta-section { text-align: center; margin: 30px 0; }
                .cta-btn { display: inline-block; background: #FF6B35; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 18px; margin: 10px; }
                .cta-btn-secondary { background: #27ae60; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef; }
                .footer p { margin: 0; color: #6c757d; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🎉 Welcome to Quick Commerce!</h1>
                    <p>Your gateway to groceries and essentials delivered in minutes</p>
                </div>
                
                <div class='content'>
                    <div class='welcome-icon'>🛒</div>
                    
                    <h2 style='text-align: center; color: #333;'>Hi {$userData['name']},</h2>
                    <p style='text-align: center; color: #6c757d; margin-bottom: 30px;'>We're excited to have you join our community! Get ready to experience grocery shopping like never before.</p>
                    
                    <div class='features'>
                        <div class='feature'>
                            <div class='feature-icon'>⚡</div>
                            <h3>10-30 Minute Delivery</h3>
                            <p>Get your groceries delivered ultra-fast to your doorstep</p>
                        </div>
                        <div class='feature'>
                            <div class='feature-icon'>🥬</div>
                            <h3>Fresh & Quality</h3>
                            <p>Fresh produce and quality guaranteed on every order</p>
                        </div>
                        <div class='feature'>
                            <div class='feature-icon'>📱</div>
                            <h3>Easy Ordering</h3>
                            <p>Simple app interface with real-time order tracking</p>
                        </div>
                        <div class='feature'>
                            <div class='feature-icon'>💰</div>
                            <h3>Best Prices</h3>
                            <p>Competitive prices with amazing deals and offers</p>
                        </div>
                    </div>
                    
                    <div class='cta-section'>
                        <h3 style='color: #333; margin-bottom: 20px;'>Ready to Start Shopping?</h3>
                        <a href='" . SITE_URL . "' class='cta-btn'>Start Shopping</a>
                        <a href='" . SITE_URL . "app-download' class='cta-btn cta-btn-secondary'>Download App</a>
                    </div>
                    
                    <div style='background: #e8f5e8; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <h4 style='color: #27ae60; margin: 0 0 10px 0;'>🎁 Welcome Gift!</h4>
                        <p style='color: #27ae60; margin: 0;'>Use code <strong>WELCOME50</strong> to get ₹50 off on your first order!</p>
                    </div>
                </div>
                
                <div class='footer'>
                    <p>Happy shopping! 🛒</p>
                    <p>Need help? <a href='mailto:support@quickcommerce.com'>Contact Support</a> | <a href='tel:1800-123-4567'>Call 1800-123-4567</a></p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return self::sendEmail($userData['email'], $subject, $message);
    }
    
    // Delivery Partner Welcome Email
    public static function deliveryPartnerWelcome($partnerData) {
        $subject = "Welcome to Quick Commerce Delivery Team! 🛵";
        
        $message = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Welcome Delivery Partner</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #3498db, #5dade2); color: white; padding: 30px 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; }
                .header p { margin: 10px 0 0; opacity: 0.9; }
                .content { padding: 30px 20px; }
                .welcome-icon { font-size: 60px; color: #3498db; margin-bottom: 20px; text-align: center; }
                .info-box { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .info-box h3 { margin: 0 0 10px 0; color: #333; }
                .next-steps { margin: 30px 0; }
                .next-steps h3 { color: #333; margin-bottom: 15px; }
                .steps-list { list-style: none; padding: 0; }
                .steps-list li { display: flex; align-items: center; margin-bottom: 15px; padding: 15px; background: #f8f9fa; border-radius: 8px; }
                .step-number { width: 30px; height: 30px; background: #3498db; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 15px; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef; }
                .footer p { margin: 0; color: #6c757d; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🛵 Welcome to the Team!</h1>
                    <p>You're now part of Quick Commerce's delivery network</p>
                </div>
                
                <div class='content'>
                    <div class='welcome-icon'>🚴</div>
                    
                    <h2 style='text-align: center; color: #333;'>Hi {$partnerData['name']},</h2>
                    <p style='text-align: center; color: #6c757d; margin-bottom: 30px;'>Congratulations on joining our delivery partner network! We're excited to have you on board.</p>
                    
                    <div class='info-box'>
                        <h3>Your Account Details</h3>
                        <p><strong>Partner ID:</strong> {$partnerData['id']}</p>
                        <p><strong>Phone:</strong> {$partnerData['phone']}</p>
                        <p><strong>Email:</strong> {$partnerData['email']}</p>
                        <p><strong>Vehicle Type:</strong> " . ucfirst($partnerData['vehicle_type']) . "</p>
                    </div>
                    
                    <div class='next-steps'>
                        <h3>Next Steps:</h3>
                        <ul class='steps-list'>
                            <li>
                                <div class='step-number'>1</div>
                                <div>
                                    <strong>Complete Your Profile</strong>
                                    <p>Add your vehicle details and complete your profile information</p>
                                </div>
                            </li>
                            <li>
                                <div class='step-number'>2</div>
                                <div>
                                    <strong>Download the App</strong>
                                    <p>Get the delivery partner app to manage orders on the go</p>
                                </div>
                            </li>
                            <li>
                                <div class='step-number'>3</div>
                                <div>
                                    <strong>Start Accepting Orders</strong>
                                    <p>Go online and start accepting orders in your area</p>
                                </div>
                            </li>
                            <li>
                                <div class='step-number'>4</div>
                                <div>
                                    <strong>Earn Money</strong>
                                    <p>Complete deliveries and earn money with each order</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                    
                    <div style='background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <h4 style='color: #3498db; margin: 0 0 10px 0;'>💡 Quick Tips:</h4>
                        <ul style='color: #3498db; margin: 0; padding-left: 20px;'>
                            <li>Stay online during peak hours (7-10 AM, 7-10 PM)</li>
                            <li>Keep your vehicle clean and well-maintained</li>
                            <li>Be polite and professional with customers</li>
                            <li>Update your location regularly for better order assignments</li>
                        </ul>
                    </div>
                </div>
                
                <div class='footer'>
                    <p>Happy delivering! 🛵</p>
                    <p>Need help? <a href='mailto:partners@quickcommerce.com'>Contact Partner Support</a></p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return self::sendEmail($partnerData['email'], $subject, $message);
    }
    
    // Order Status Update Email
    public static function orderStatusUpdate($orderData, $userEmail, $status) {
        $statusMessages = [
            'confirmed' => 'Your order has been confirmed and is being prepared',
            'preparing' => 'Your order is being prepared at the store',
            'ready' => 'Your order is ready and waiting for pickup',
            'picked_up' => 'Your order has been picked up and is on the way',
            'on_the_way' => 'Your order is on the way and will arrive soon'
        ];
        
        $statusColors = [
            'confirmed' => '#3498db',
            'preparing' => '#f39c12',
            'ready' => '#27ae60',
            'picked_up' => '#8e44ad',
            'on_the_way' => '#e74c3c'
        ];
        
        $message = $statusMessages[$status] ?? 'Your order status has been updated';
        $color = $statusColors[$status] ?? '#3498db';
        
        $subject = "Order Update - Quick Commerce Order #{$orderData['order_number']}";
        
        $emailMessage = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Order Status Update</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, {$color}, #{$color}dd); color: white; padding: 30px 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; }
                .header p { margin: 10px 0 0; opacity: 0.9; }
                .content { padding: 30px 20px; text-align: center; }
                .status-icon { font-size: 60px; color: {$color}; margin-bottom: 20px; }
                .status-message { font-size: 18px; color: #333; margin-bottom: 20px; }
                .order-info { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .order-info h3 { margin: 0 0 15px 0; color: #333; }
                .tracking-btn { display: inline-block; background: {$color}; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: 600; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef; }
                .footer p { margin: 0; color: #6c757d; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>📦 Order Status Update</h1>
                    <p>Your order status has been updated</p>
                </div>
                
                <div class='content'>
                    <div class='status-icon'>📋</div>
                    
                    <h2 style='color: #333; margin-bottom: 10px;'>Order #{$orderData['order_number']}</h2>
                    <div class='status-message'>{$message}</div>
                    
                    <div class='order-info'>
                        <h3>Order Details</h3>
                        <p><strong>Status:</strong> " . ucfirst(str_replace('_', ' ', $status)) . "</p>
                        <p><strong>Estimated Delivery:</strong> " . date('h:i A', strtotime($orderData['estimated_delivery_time'])) . "</p>
                        <p><strong>Total Amount:</strong> " . formatPrice($orderData['final_amount']) . "</p>
                    </div>
                    
                    <a href='" . SITE_URL . "orders.php' class='tracking-btn'>Track Order</a>
                </div>
                
                <div class='footer'>
                    <p>Track your order in real-time! 🚀</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return self::sendEmail($userEmail, $subject, $emailMessage);
    }
    
    // Send email function
    private static function sendEmail($to, $subject, $message) {
        $headers = "From: " . SMTP_USERNAME . "\r\n";
        $headers .= "Reply-To: " . SMTP_USERNAME . "\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        
        return mail($to, $subject, $message, $headers);
    }
    
    // Send SMS (placeholder for SMS integration)
    public static function sendSMS($phoneNumber, $message) {
        // This would integrate with SMS gateway
        // For now, just log the SMS
        error_log("SMS to {$phoneNumber}: {$message}");
        return true;
    }
    
    // Send Push Notification (placeholder for push notification integration)
    public static function sendPushNotification($userId, $title, $message, $data = []) {
        // This would integrate with Firebase Cloud Messaging
        // For now, just log the notification
        error_log("Push notification to user {$userId}: {$title} - {$message}");
        return true;
    }
}
?>
