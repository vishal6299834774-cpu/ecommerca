-- Quick Commerce Database Schema (Blinkit/Zepto Style) - FIXED VERSION
-- Drop existing database and create new one
DROP DATABASE IF EXISTS quick_commerce;
CREATE DATABASE quick_commerce;
USE quick_commerce;

-- Cities Table
CREATE TABLE cities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    state VARCHAR(100),
    country VARCHAR(100) DEFAULT 'India',
    is_active BOOLEAN DEFAULT TRUE,
    delivery_radius_km INT DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Areas/Locations within Cities
CREATE TABLE areas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    city_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    pincode VARCHAR(10),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE CASCADE,
    UNIQUE KEY unique_area_slug (city_id, slug)
);

-- Dark Stores (Warehouses)
CREATE TABLE dark_stores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    area_id INT NOT NULL,
    address TEXT NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    phone VARCHAR(20),
    email VARCHAR(255),
    manager_name VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    opening_time TIME DEFAULT '06:00:00',
    closing_time TIME DEFAULT '23:59:59',
    avg_delivery_time_minutes INT DEFAULT 20,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE CASCADE
);

-- Users Table (Updated for Quick Commerce)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    avatar VARCHAR(255),
    default_area_id INT,
    default_address TEXT,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    is_active BOOLEAN DEFAULT TRUE,
    is_blocked BOOLEAN DEFAULT FALSE,
    email_verified BOOLEAN DEFAULT FALSE,
    phone_verified BOOLEAN DEFAULT FALSE,
    referral_code VARCHAR(10) UNIQUE,
    referred_by_code VARCHAR(10),
    wallet_balance DECIMAL(10,2) DEFAULT 0.00,
    reset_token VARCHAR(255),
    reset_token_expiry TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (default_area_id) REFERENCES areas(id) ON DELETE SET NULL
);

-- Delivery Partners
CREATE TABLE delivery_partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    avatar VARCHAR(255),
    current_area_id INT,
    home_area_id INT,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    vehicle_type ENUM('motorcycle', 'bicycle', 'car') DEFAULT 'motorcycle',
    vehicle_number VARCHAR(20),
    is_online BOOLEAN DEFAULT FALSE,
    is_available BOOLEAN DEFAULT TRUE,
    is_approved BOOLEAN DEFAULT FALSE,
    is_suspended BOOLEAN DEFAULT FALSE,
    total_deliveries INT DEFAULT 0,
    rating DECIMAL(3,2) DEFAULT 5.00,
    wallet_balance DECIMAL(10,2) DEFAULT 0.00,
    reset_token VARCHAR(255),
    reset_token_expiry TIMESTAMP NULL,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (current_area_id) REFERENCES areas(id) ON DELETE SET NULL,
    FOREIGN KEY (home_area_id) REFERENCES areas(id) ON DELETE SET NULL
);

-- Product Categories (Groceries, Essentials, etc.)
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    image VARCHAR(255),
    icon VARCHAR(255),
    parent_id INT,
    sort_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Products (Physical Products with Inventory)
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    short_description VARCHAR(500),
    category_id INT,
    brand VARCHAR(100),
    unit VARCHAR(50) DEFAULT 'piece', -- kg, litre, piece, packet, etc.
    unit_size VARCHAR(50), -- 1kg, 500ml, 2pcs, etc.
    mrp DECIMAL(10,2) NOT NULL,
    selling_price DECIMAL(10,2) NOT NULL,
    discount_percentage DECIMAL(5,2) DEFAULT 0.00,
    image VARCHAR(255),
    images JSON, -- Multiple images
    nutritional_info JSON,
    storage_instructions TEXT,
    shelf_life_days INT,
    is_perishable BOOLEAN DEFAULT FALSE,
    requires_refrigeration BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Dark Store Inventory
CREATE TABLE store_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dark_store_id INT NOT NULL,
    product_id INT NOT NULL,
    stock_quantity INT DEFAULT 0,
    min_stock_threshold INT DEFAULT 5,
    max_stock_threshold INT DEFAULT 100,
    last_restocked TIMESTAMP NULL,
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (dark_store_id) REFERENCES dark_stores(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_store_product (dark_store_id, product_id)
);

-- Shopping Cart (Updated for Quick Commerce)
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    dark_store_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (dark_store_id) REFERENCES dark_stores(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, dark_store_id, product_id)
);

-- Orders Table (Updated for Quick Commerce)
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    dark_store_id INT NOT NULL,
    delivery_address TEXT NOT NULL,
    delivery_latitude DECIMAL(10, 8),
    delivery_longitude DECIMAL(11, 8),
    area_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) DEFAULT 0.00,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    coupon_discount DECIMAL(10,2) DEFAULT 0.00,
    final_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cod', 'online', 'wallet') NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    order_status ENUM('pending', 'confirmed', 'preparing', 'ready', 'picked_up', 'on_the_way', 'delivered', 'cancelled') DEFAULT 'pending',
    delivery_partner_id INT,
    estimated_delivery_time TIMESTAMP,
    actual_delivery_time TIMESTAMP NULL,
    delivery_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (dark_store_id) REFERENCES dark_stores(id) ON DELETE CASCADE,
    FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE CASCADE,
    FOREIGN KEY (delivery_partner_id) REFERENCES delivery_partners(id) ON DELETE SET NULL
);

-- Order Items
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Order Tracking
CREATE TABLE order_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status ENUM('confirmed', 'preparing', 'ready', 'picked_up', 'on_the_way', 'delivered') NOT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Coupons (Updated for Quick Commerce)
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    discount_type ENUM('fixed', 'percentage', 'free_delivery') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    minimum_order_value DECIMAL(10,2) DEFAULT 0.00,
    maximum_discount DECIMAL(10,2),
    usage_limit INT,
    used_count INT DEFAULT 0,
    user_usage_limit INT DEFAULT 1, -- Per user limit
    is_active BOOLEAN DEFAULT TRUE,
    applicable_city_id INT,
    applicable_category_id INT,
    starts_at TIMESTAMP,
    expires_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (applicable_city_id) REFERENCES cities(id) ON DELETE SET NULL,
    FOREIGN KEY (applicable_category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Coupon Usage Tracking
CREATE TABLE coupon_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT NOT NULL,
    user_id INT NOT NULL,
    order_id INT NOT NULL,
    discount_amount DECIMAL(10,2) NOT NULL,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Flash Sales / Deals
CREATE TABLE flash_sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    product_id INT NOT NULL,
    dark_store_id INT,
    original_price DECIMAL(10,2) NOT NULL,
    sale_price DECIMAL(10,2) NOT NULL,
    max_quantity_per_user INT DEFAULT 5,
    total_quantity INT NOT NULL,
    sold_quantity INT DEFAULT 0,
    starts_at TIMESTAMP NOT NULL,
    ends_at TIMESTAMP NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (dark_store_id) REFERENCES dark_stores(id) ON DELETE SET NULL
);

-- Surge Pricing (Dynamic Pricing)
CREATE TABLE surge_pricing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    area_id INT NOT NULL,
    surge_multiplier DECIMAL(4,2) DEFAULT 1.00,
    reason VARCHAR(255),
    starts_at TIMESTAMP NOT NULL,
    ends_at TIMESTAMP NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE CASCADE
);

-- Delivery Earnings
CREATE TABLE delivery_earnings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_partner_id INT NOT NULL,
    order_id INT NOT NULL,
    base_fee DECIMAL(10,2) NOT NULL,
    distance_fee DECIMAL(10,2) DEFAULT 0.00,
    surge_fee DECIMAL(10,2) DEFAULT 0.00,
    tip_amount DECIMAL(10,2) DEFAULT 0.00,
    total_earning DECIMAL(10,2) NOT NULL,
    earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (delivery_partner_id) REFERENCES delivery_partners(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- User Addresses
CREATE TABLE user_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    area_id INT NOT NULL,
    address_line1 TEXT NOT NULL,
    address_line2 TEXT,
    landmark VARCHAR(255),
    address_type ENUM('home', 'work', 'other') DEFAULT 'home',
    is_default BOOLEAN DEFAULT FALSE,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE CASCADE
);

-- Wallet Transactions
CREATE TABLE wallet_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_type ENUM('credit', 'debit') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    balance_after DECIMAL(10,2) NOT NULL,
    description TEXT,
    reference_id INT, -- Order ID or other reference
    reference_type VARCHAR(50), -- 'order', 'refund', 'earnings', etc.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Delivery Partner Wallet Transactions
CREATE TABLE delivery_wallet_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_partner_id INT NOT NULL,
    transaction_type ENUM('credit', 'debit') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    balance_after DECIMAL(10,2) NOT NULL,
    description TEXT,
    reference_id INT, -- Order ID or other reference
    reference_type VARCHAR(50), -- 'delivery', 'withdrawal', etc.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (delivery_partner_id) REFERENCES delivery_partners(id) ON DELETE CASCADE
);

-- Support Tickets (Updated)
CREATE TABLE support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    order_id INT,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('open', 'closed', 'in_progress') DEFAULT 'open',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    category ENUM('order', 'payment', 'delivery', 'product', 'account', 'other') DEFAULT 'other',
    admin_reply TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

-- App Settings
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    key_name VARCHAR(100) UNIQUE NOT NULL,
    value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default data
INSERT INTO cities (name, slug, state) VALUES 
('Mumbai', 'mumbai', 'Maharashtra'),
('Delhi', 'delhi', 'Delhi'),
('Bangalore', 'bangalore', 'Karnataka'),
('Hyderabad', 'hyderabad', 'Telangana'),
('Chennai', 'chennai', 'Tamil Nadu'),
('Kolkata', 'kolkata', 'West Bengal'),
('Pune', 'pune', 'Maharashtra'),
('Ahmedabad', 'ahmedabad', 'Gujarat');

INSERT INTO areas (city_id, name, slug, pincode, latitude, longitude) VALUES 
(1, 'Andheri', 'andheri', '400058', 19.1196, 72.8465),
(1, 'Bandra', 'bandra', '400050', 19.0596, 72.8295),
(1, 'Powai', 'powai', '400076', 19.1198, 72.9052),
(2, 'Connaught Place', 'connaught-place', '110001', 28.6328, 77.2197),
(2, 'South Delhi', 'south-delhi', '110065', 28.5273, 77.2088),
(3, 'Indiranagar', 'indiranagar', '560038', 12.9784, 77.6408),
(3, 'Koramangala', 'koramangala', '560095', 12.9345, 77.6145);

INSERT INTO dark_stores (name, area_id, address, latitude, longitude, avg_delivery_time_minutes) VALUES 
('Quick Commerce - Andheri West', 1, 'Shop 12, Link Road, Andheri West', 19.1196, 72.8465, 20),
('Quick Commerce - Bandra East', 2, 'Ground Floor, Hill Road, Bandra', 19.0596, 72.8295, 15),
('Quick Commerce - Powai', 3, 'Hiranandani Gardens, Powai', 19.1198, 72.9052, 25),
('Quick Commerce - Connaught Place', 4, 'Palika Bazar, Connaught Place', 28.6328, 77.2197, 20),
('Quick Commerce - Indiranagar', 6, '100 Feet Road, Indiranagar', 12.9784, 77.6408, 18);

INSERT INTO categories (name, slug, icon, parent_id) VALUES 
('Fruits & Vegetables', 'fruits-vegetables', '🥬', NULL),
('Dairy & Bakery', 'dairy-bakery', '🥛', NULL),
('Staples', 'staples', '🌾', NULL),
('Snacks & Beverages', 'snacks-beverages', '🥤', NULL),
('Personal Care', 'personal-care', '🧴', NULL),
('Home Care', 'home-care', '🧹', NULL),
('Baby Care', 'baby-care', '🍼', NULL),
('Pet Care', 'pet-care', '🐕', NULL);

INSERT INTO categories (name, slug, icon, parent_id) VALUES 
('Fresh Vegetables', 'fresh-vegetables', '🥬', 1),
('Fresh Fruits', 'fresh-fruits', '🍎', 1),
('Milk & Dairy', 'milk-dairy', '🥛', 2),
('Bread & Bakery', 'bread-bakery', '🍞', 2),
('Atta & Rice', 'atta-rice', '🌾', 3),
('Dal & Pulses', 'dal-pulses', '🫘', 3),
('Chips & Namkeens', 'chips-namkeens', '🥨', 4),
('Soft Drinks', 'soft-drinks', '🥤', 4);

INSERT INTO products (name, slug, category_id, brand, unit, unit_size, mrp, selling_price, image, is_perishable) VALUES 
('Fresh Tomatoes', 'fresh-tomatoes', 9, 'Local Farm', 'kg', '1kg', 60.00, 48.00, 'tomatoes.jpg', TRUE),
('Fresh Onions', 'fresh-onions', 9, 'Local Farm', 'kg', '1kg', 40.00, 32.00, 'onions.jpg', TRUE),
('Amul Taaza Milk', 'amul-taaza-milk', 10, 'Amul', 'litre', '1 litre', 56.00, 54.00, 'milk.jpg', TRUE),
('Brown Bread', 'brown-bread', 11, 'Britannia', 'piece', '400g', 45.00, 42.00, 'bread.jpg', TRUE),
('Basmati Rice', 'basmati-rice', 12, 'India Gate', 'kg', '5kg', 450.00, 425.00, 'rice.jpg', FALSE),
('Toor Dal', 'toor-dal', 13, 'Tata', 'kg', '1kg', 120.00, 110.00, 'dal.jpg', FALSE),
('Lays Classic', 'lays-classic', 14, 'Lays', 'packet', '52g', 20.00, 18.00, 'lays.jpg', FALSE),
('Coca Cola', 'coca-cola', 15, 'Coca Cola', 'ml', '750ml', 45.00, 42.00, 'coke.jpg', FALSE);

-- Insert store inventory
INSERT INTO store_inventory (dark_store_id, product_id, stock_quantity, min_stock_threshold) VALUES 
(1, 1, 50, 10), (1, 2, 60, 15), (1, 3, 40, 8), (1, 4, 30, 5),
(2, 1, 45, 10), (2, 2, 55, 12), (2, 3, 35, 7), (2, 4, 25, 5),
(3, 1, 40, 8), (3, 2, 50, 10), (3, 3, 30, 6), (3, 4, 20, 4),
(4, 5, 25, 5), (4, 6, 30, 6), (4, 7, 40, 8), (4, 8, 35, 7),
(5, 5, 20, 4), (5, 6, 25, 5), (5, 7, 35, 7), (5, 8, 30, 6);

-- Insert default admin user
INSERT INTO users (name, email, phone, password_hash, default_area_id, referral_code) VALUES 
('Admin User', 'admin@quickcommerce.com', '9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'ADMIN123');

-- Insert sample delivery partner
INSERT INTO delivery_partners (name, phone, password_hash, current_area_id, home_area_id, vehicle_type, is_approved) VALUES 
('Raj Kumar', '9876543211', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1, 'motorcycle', TRUE);

-- Insert default settings
INSERT INTO settings (key_name, value, description) VALUES 
('site_name', 'Quick Commerce', 'Website name'),
('delivery_fee', '20.00', 'Default delivery fee'),
('free_delivery_above', '299.00', 'Free delivery above this amount'),
('max_delivery_time', '30', 'Maximum delivery time in minutes'),
('surge_enabled', '1', 'Enable surge pricing'),
('referral_bonus', '50.00', 'Referral bonus amount'),
('new_user_discount', '100.00', 'New user discount amount');

-- Insert sample coupons
INSERT INTO coupons (code, description, discount_type, discount_value, minimum_order_value, usage_limit) VALUES 
('WELCOME50', 'Welcome discount for new users', 'fixed', 50.00, 199.00, 1000),
('FREEDelivery', 'Free delivery on all orders', 'free_delivery', 0.00, 0.00, 500),
('SAVE20', '20% off on minimum order of 499', 'percentage', 20.00, 499.00, 200);

-- Insert sample flash sales
INSERT INTO flash_sales (title, description, product_id, dark_store_id, original_price, sale_price, total_quantity, starts_at, ends_at) VALUES 
('Tomato Flash Sale', 'Fresh tomatoes at 30% off!', 1, 1, 48.00, 33.60, 100, 
 DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_ADD(NOW(), INTERVAL 2 HOUR)),
('Milk Deal', 'Amul Taaza milk at special price', 3, 1, 54.00, 49.00, 50,
 DATE_SUB(NOW(), INTERVAL 30 MINUTE), DATE_ADD(NOW(), INTERVAL 3 HOUR));

-- Create indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_phone ON users(phone);
CREATE INDEX idx_users_referral_code ON users(referral_code);
CREATE INDEX idx_users_reset_token ON users(reset_token);
CREATE INDEX idx_delivery_partners_phone ON delivery_partners(phone);
CREATE INDEX idx_delivery_partners_email ON delivery_partners(email);
CREATE INDEX idx_delivery_partners_reset_token ON delivery_partners(reset_token);
CREATE INDEX idx_delivery_partners_available ON delivery_partners(is_available, is_online, current_area_id);
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_active ON products(is_active);
CREATE INDEX idx_products_featured ON products(is_featured);
CREATE INDEX idx_products_slug ON products(slug);
CREATE INDEX idx_categories_parent ON categories(parent_id);
CREATE INDEX idx_categories_active ON categories(is_active);
CREATE INDEX idx_store_inventory_store ON store_inventory(dark_store_id);
CREATE INDEX idx_store_inventory_product ON store_inventory(product_id);
CREATE INDEX idx_store_inventory_stock ON store_inventory(stock_quantity, min_stock_threshold);
CREATE INDEX idx_cart_user ON cart(user_id);
CREATE INDEX idx_cart_store ON cart(dark_store_id);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_number ON orders(order_number);
CREATE INDEX idx_orders_status ON orders(order_status);
CREATE INDEX idx_orders_delivery_partner ON orders(delivery_partner_id);
CREATE INDEX idx_orders_created ON orders(created_at);
CREATE INDEX idx_order_items_order ON order_items(order_id);
CREATE INDEX idx_order_items_product ON order_items(product_id);
CREATE INDEX idx_order_tracking_order ON order_tracking(order_id);
CREATE INDEX idx_order_tracking_status ON order_tracking(status);
CREATE INDEX idx_coupons_code ON coupons(code);
CREATE INDEX idx_coupons_active ON coupons(is_active);
CREATE INDEX idx_coupon_usage_user ON coupon_usage(user_id);
CREATE INDEX idx_coupon_usage_coupon ON coupon_usage(coupon_id);
CREATE INDEX idx_flash_sales_product ON flash_sales(product_id);
CREATE INDEX idx_flash_sales_active ON flash_sales(is_active);
CREATE INDEX idx_flash_sales_time ON flash_sales(starts_at, ends_at);
CREATE INDEX idx_surge_pricing_area ON surge_pricing(area_id);
CREATE INDEX idx_surge_pricing_active ON surge_pricing(is_active);
CREATE INDEX idx_surge_pricing_time ON surge_pricing(starts_at, ends_at);
CREATE INDEX idx_delivery_earnings_partner ON delivery_earnings(delivery_partner_id);
CREATE INDEX idx_delivery_earnings_order ON delivery_earnings(order_id);
CREATE INDEX idx_user_addresses_user ON user_addresses(user_id);
CREATE INDEX idx_user_addresses_default ON user_addresses(user_id, is_default);
CREATE INDEX idx_wallet_transactions_user ON wallet_transactions(user_id);
CREATE INDEX idx_wallet_transactions_reference ON wallet_transactions(reference_id, reference_type);
CREATE INDEX idx_delivery_wallet_transactions_partner ON delivery_wallet_transactions(delivery_partner_id);
CREATE INDEX idx_support_tickets_user ON support_tickets(user_id);
CREATE INDEX idx_support_tickets_order ON support_tickets(order_id);
CREATE INDEX idx_support_tickets_status ON support_tickets(status);

-- Create views for common queries
CREATE VIEW v_active_products AS
SELECT p.*, c.name as category_name, c.slug as category_slug
FROM products p
LEFT JOIN categories c ON p.category_id = c.id
WHERE p.is_active = 1;

CREATE VIEW v_store_products AS
SELECT si.*, p.name, p.selling_price, p.image, p.unit_size, p.is_perishable,
       ds.name as store_name, ds.avg_delivery_time_minutes,
       c.name as category_name
FROM store_inventory si
JOIN products p ON si.product_id = p.id
JOIN dark_stores ds ON si.dark_store_id = ds.id
LEFT JOIN categories c ON p.category_id = c.id
WHERE p.is_active = 1 AND si.is_available = 1;

CREATE VIEW v_active_orders AS
SELECT o.*, u.name as customer_name, u.phone as customer_phone,
       ds.name as store_name, a.name as area_name
FROM orders o
JOIN users u ON o.user_id = u.id
JOIN dark_stores ds ON o.dark_store_id = ds.id
JOIN areas a ON o.area_id = a.id
WHERE o.order_status != 'cancelled';

CREATE VIEW v_available_delivery_partners AS
SELECT dp.*, a.name as current_area_name
FROM delivery_partners dp
LEFT JOIN areas a ON dp.current_area_id = a.id
WHERE dp.is_available = 1 AND dp.is_online = 1 AND dp.is_approved = 1 AND dp.is_suspended = 0;

-- Create stored procedures for common operations
DELIMITER //

-- Procedure to get available products for a store
CREATE PROCEDURE sp_get_store_products(IN store_id INT)
BEGIN
    SELECT p.*, si.stock_quantity, si.min_stock_threshold,
           CASE 
               WHEN si.stock_quantity = 0 THEN 'out_of_stock'
               WHEN si.stock_quantity <= si.min_stock_threshold THEN 'low_stock'
               ELSE 'in_stock'
           END as stock_status
    FROM products p
    JOIN store_inventory si ON p.id = si.product_id
    WHERE si.dark_store_id = store_id 
    AND p.is_active = 1 
    AND si.is_available = 1
    ORDER BY p.is_featured DESC, p.name ASC;
END //

-- Procedure to get user's active cart
CREATE PROCEDURE sp_get_user_cart(IN user_id INT)
BEGIN
    SELECT c.*, p.name, p.selling_price, p.image, p.unit_size,
           si.stock_quantity,
           (c.quantity * p.selling_price) as total_price
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN store_inventory si ON c.dark_store_id = si.dark_store_id AND c.product_id = si.product_id
    WHERE c.user_id = user_id
    AND p.is_active = 1
    AND si.is_available = 1
    AND si.stock_quantity > 0
    ORDER BY c.created_at DESC;
END //

-- Procedure to calculate order total
CREATE PROCEDURE sp_calculate_order_total(IN user_id INT, IN store_id INT)
BEGIN
    SELECT SUM(c.quantity * p.selling_price) as subtotal,
           COUNT(DISTINCT c.product_id) as item_count
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN store_inventory si ON c.product_id = si.product_id AND si.dark_store_id = c.dark_store_id
    WHERE c.user_id = user_id
    AND c.dark_store_id = store_id
    AND p.is_active = 1
    AND si.is_available = 1
    AND si.stock_quantity >= c.quantity;
END //

DELIMITER ;

-- Create triggers for data integrity
DELIMITER //

-- Trigger to update coupon usage count
CREATE TRIGGER tr_coupon_usage_insert
AFTER INSERT ON coupon_usage
FOR EACH ROW
BEGIN
    UPDATE coupons 
    SET used_count = used_count + 1 
    WHERE id = NEW.coupon_id;
END //

-- Trigger to update flash sales sold quantity
CREATE TRIGGER tr_flash_sale_order
AFTER INSERT ON order_items
FOR EACH ROW
BEGIN
    UPDATE flash_sales 
    SET sold_quantity = sold_quantity + NEW.quantity 
    WHERE product_id = NEW.product_id 
    AND dark_store_id IN (
        SELECT dark_store_id FROM orders WHERE id = NEW.order_id
    )
    AND starts_at <= NOW() AND ends_at >= NOW() AND is_active = 1;
END //

-- Trigger to update delivery partner stats
CREATE TRIGGER tr_delivery_partner_stats
AFTER UPDATE ON orders
FOR EACH ROW
BEGIN
    IF NEW.order_status = 'delivered' AND OLD.order_status != 'delivered' THEN
        UPDATE delivery_partners 
        SET total_deliveries = total_deliveries + 1 
        WHERE id = NEW.delivery_partner_id;
    END IF;
END //

DELIMITER ;

-- Database optimization
SET GLOBAL innodb_buffer_pool_size = 1073741824; -- 1GB
SET GLOBAL innodb_log_file_size = 268435456; -- 256MB
SET GLOBAL innodb_flush_log_at_trx_commit = 2;
SET GLOBAL innodb_flush_method = O_DIRECT;
SET GLOBAL innodb_file_per_table = 1;
