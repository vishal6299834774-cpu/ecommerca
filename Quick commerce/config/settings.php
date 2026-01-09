<?php
define('SITE_NAME', 'Quick Commerce');
define('SITE_URL', 'http://localhost/Quick%20commerce/');
define('UPLOAD_PATH', 'assets/uploads/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB

// Payment Gateway Settings
define('RAZORPAY_KEY_ID', 'rzp_test_XXXXXXXXXXXXXXXX');
define('RAZORPAY_KEY_SECRET', 'XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');

define('STRIPE_PUBLISHABLE_KEY', 'pk_test_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');
define('STRIPE_SECRET_KEY', 'sk_test_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');

define('PAYPAL_CLIENT_ID', 'XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');
define('PAYPAL_CLIENT_SECRET', 'XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');

// Email Settings
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');

// Quick Commerce Settings
define('CURRENCY', 'INR');
define('TAX_RATE', 0.05); // 5% GST for groceries
define('DEFAULT_DELIVERY_FEE', 20.00);
define('FREE_DELIVERY_MIN_AMOUNT', 299.00);
define('MAX_DELIVERY_TIME_MINUTES', 30);
define('MIN_ORDER_AMOUNT', 50.00);

// Referral System
define('REFERRAL_BONUS_AMOUNT', 50.00);
define('REFERRAL_BONUS_TYPE', 'wallet'); // wallet, discount
define('NEW_USER_DISCOUNT_AMOUNT', 100.00);

// Security
define('JWT_SECRET', 'your-super-secret-jwt-key-for-quick-commerce');
define('SESSION_LIFETIME', 86400); // 24 hours
define('OTP_EXPIRY_MINUTES', 10);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
?>
