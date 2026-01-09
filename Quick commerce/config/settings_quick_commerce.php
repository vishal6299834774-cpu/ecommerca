<?php
define('SITE_NAME', 'Quick Commerce');
define('SITE_URL', 'http://localhost/Quick%20commerce/');
define('UPLOAD_PATH', 'assets/uploads/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB

// Google Maps API for Location Services
define('GOOGLE_MAPS_API_KEY', 'your-google-maps-api-key-here');
define('GOOGLE_GEOCODING_API_URL', 'https://maps.googleapis.com/maps/api/geocode/json');
define('GOOGLE_PLACES_API_URL', 'https://maps.googleapis.com/maps/api/place/autocomplete/json');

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

// Delivery Settings
define('DELIVERY_PARTNER_BASE_FEE', 15.00);
define('DELIVERY_PARTNER_PER_KM_FEE', 2.50);
define('DELIVERY_PARTNER_TIP_PERCENTAGE', 0.10);

// Surge Pricing
define('SURGE_ENABLED', true);
define('MAX_SURGE_MULTIPLIER', 3.0);
define('SURGE_RAIN_MULTIPLIER', 1.5);
define('SURGE_PEAK_HOURS_MULTIPLIER', 1.3);

// Referral System
define('REFERRAL_BONUS_AMOUNT', 50.00);
define('REFERRAL_BONUS_TYPE', 'wallet'); // wallet, discount
define('NEW_USER_DISCOUNT_AMOUNT', 100.00);

// Flash Sales Settings
define('FLASH_SALE_MAX_QUANTITY_PER_USER', 5);
define('FLASH_SALE_MIN_DURATION_MINUTES', 30);
define('FLASH_SALE_MAX_DURATION_HOURS', 6);

// Wallet Settings
define('WALLET_MIN_RECHARGE_AMOUNT', 100.00);
define('WALLET_MAX_RECHARGE_AMOUNT', 10000.00);
define('WALLET_CASHBACK_PERCENTAGE', 0.02); // 2% cashback on wallet recharge

// Security
define('JWT_SECRET', 'your-super-secret-jwt-key-for-quick-commerce');
define('SESSION_LIFETIME', 86400); // 24 hours
define('OTP_EXPIRY_MINUTES', 10);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);

// API Rate Limiting
define('API_RATE_LIMIT_REQUESTS', 100);
define('API_RATE_LIMIT_WINDOW', 3600); // 1 hour

// Real-time Settings
define('ORDER_TRACKING_UPDATE_INTERVAL', 30); // seconds
define('DELIVERY_PARTNER_LOCATION_UPDATE_INTERVAL', 60); // seconds
define('INVENTORY_UPDATE_INTERVAL', 300); // 5 minutes

// Cache Settings
define('CACHE_ENABLED', true);
define('CACHE_TTL_SECONDS', 3600); // 1 hour
define('PRODUCT_CACHE_TTL_SECONDS', 1800); // 30 minutes
define('INVENTORY_CACHE_TTL_SECONDS', 300); // 5 minutes

// Notification Settings
define('PUSH_NOTIFICATION_ENABLED', true);
define('SMS_NOTIFICATION_ENABLED', true);
define('EMAIL_NOTIFICATION_ENABLED', true);
define('WHATSAPP_NOTIFICATION_ENABLED', false);

// SMS Gateway
define('SMS_GATEWAY_API_KEY', 'your-sms-gateway-api-key');
define('SMS_GATEWAY_URL', 'https://api.sms-gateway.com/send');

// WhatsApp Business API
define('WHATSAPP_BUSINESS_PHONE_ID', 'your-whatsapp-business-phone-id');
define('WHATSAPP_ACCESS_TOKEN', 'your-whatsapp-access-token');

// Firebase for Push Notifications
define('FIREBASE_SERVER_KEY', 'your-firebase-server-key');
define('FIREBASE_API_URL', 'https://fcm.googleapis.com/fcm/send');

// Business Hours
define('BUSINESS_OPENING_TIME', '06:00');
define('BUSINESS_CLOSING_TIME', '23:59');
define('LAST_ORDER_TIME', '23:30'); // Last order acceptance time

// Customer Support
define('SUPPORT_PHONE', '1800-123-4567');
define('SUPPORT_EMAIL', 'support@quickcommerce.com');
define('SUPPORT_WHATSAPP', '919876543210');

// Analytics and Tracking
define('GOOGLE_ANALYTICS_ID', 'GA-XXXXXXXXX');
define('FACEBOOK_PIXEL_ID', 'XXXXXXXXXXXXXXXXXXXX');
define('GOOGLE_TAG_MANAGER_ID', 'GTM-XXXXXXX');

// Third-party Integrations
define('PAYMENT_GATEWAY_WEBHOOK_SECRET', 'your-webhook-secret');
define('DELIVERY_PARTNER_APP_WEBHOOK_SECRET', 'your-delivery-webhook-secret');

// Performance Settings
define('MAX_CONCURRENT_ORDERS_PER_STORE', 50);
define('MAX_CONCURRENT_ORDERS_PER_PARTNER', 3);
define('ORDER_AUTO_ASSIGNMENT_ENABLED', true);
define('AUTO_ASSIGNMENT_RADIUS_KM', 5);

// Quality Control
define('PRODUCT_EXPIRY_CHECK_ENABLED', true);
define('PRODUCT_EXPIRY_WARNING_DAYS', 3);
define('QUALITY_CHECK_REQUIRED_FOR_PERISHABLE', true);

// Emergency Settings
define('EMERGENCY_CONTACT_NUMBER', '911234567890');
define('EMERGENCY_EMAIL', 'emergency@quickcommerce.com');

// Development/Debug Settings
define('DEBUG_MODE', false);
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR
define('SLOW_QUERY_THRESHOLD_MS', 1000);

// Compliance Settings
define('GST_NUMBER', '27AAAPL1234C1ZV');
define('FSSAI_LICENSE_NUMBER', '12345678901234');
define('PAN_NUMBER', 'AAAPL1234C');

// Legal Settings
define('PRIVACY_POLICY_URL', SITE_URL . 'privacy-policy');
define('TERMS_OF_SERVICE_URL', SITE_URL . 'terms-of-service');
define('REFUND_POLICY_URL', SITE_URL . 'refund-policy');

// Social Media
define('FACEBOOK_URL', 'https://facebook.com/quickcommerce');
define('INSTAGRAM_URL', 'https://instagram.com/quickcommerce');
define('TWITTER_URL', 'https://twitter.com/quickcommerce');
define('LINKEDIN_URL', 'https://linkedin.com/company/quickcommerce');

// App Store Links
define('ANDROID_APP_URL', 'https://play.google.com/store/apps/details?id=com.quickcommerce');
define('IOS_APP_URL', 'https://apps.apple.com/app/quick-commerce/id1234567890');
?>
