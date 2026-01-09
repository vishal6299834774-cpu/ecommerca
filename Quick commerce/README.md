# YBT Digital - Digital Product Selling Website

A production-ready digital product marketplace built with PHP, MySQL, and modern web technologies. Features include user authentication, product management, shopping cart, payment integration, and comprehensive admin dashboard.

## 🚀 Features

### User Frontend
- **Authentication**: Secure login/signup with email verification
- **Product Browsing**: Advanced search, filtering, and category navigation
- **Shopping Cart**: Add to cart, quantity management, and checkout
- **Order Management**: View order history and download purchased products
- **Responsive Design**: Mobile-first design with native app experience
- **Dark Mode**: Built-in dark/light mode toggle
- **PWA Support**: Progressive Web App capabilities

### Admin Dashboard
- **Dashboard Analytics**: Real-time statistics and charts
- **Product Management**: Add/edit/delete products with file uploads
- **Order Management**: View orders, change status, manage refunds
- **User Management**: View users, block/unblock, purchase history
- **Category Management**: Organize products by categories
- **Coupon System**: Create discount codes and promotions
- **Support System**: Manage customer tickets and FAQ
- **Settings**: Configure payment gateways, taxes, and site settings

### Technical Features
- **Secure Authentication**: JWT-based auth with role-based access
- **RESTful APIs**: Clean API structure for all operations
- **Database Design**: Optimized MySQL schema with relationships
- **File Management**: Secure file upload and download system
- **Payment Integration**: Support for Razorpay, Stripe, and PayPal
- **Email Notifications**: Automated email system
- **SEO Optimized**: Clean URLs and meta tags
- **Performance**: Caching and optimized queries

## 🛠 Tech Stack

- **Frontend**: HTML5, CSS3, JavaScript (ES6+), Tailwind CSS
- **Backend**: PHP 8+, MySQL, PDO
- **Authentication**: JWT, Session Management
- **Payment**: Razorpay, Stripe, PayPal APIs
- **File Storage**: Local file system with secure access
- **Email**: PHP Mail with SMTP support
- **Charts**: Chart.js for analytics
- **Icons**: Font Awesome
- **Fonts**: Google Fonts (Inter)

## 📁 Project Structure

```
Quick commerce/
├── admin/                  # Admin panel
│   ├── index.php          # Admin dashboard
│   ├── products.php       # Product management
│   ├── orders.php         # Order management
│   ├── users.php          # User management
│   ├── settings.php       # System settings
│   └── assets/            # Admin-specific assets
├── api/                   # Backend APIs
│   ├── auth.php           # Authentication endpoints
│   ├── products.php       # Product endpoints
│   ├── cart.php           # Shopping cart endpoints
│   ├── orders.php         # Order endpoints
│   └── dashboard.php      # Dashboard data
├── assets/                # Frontend assets
│   ├── css/               # Stylesheets
│   ├── js/                # JavaScript files
│   ├── images/            # Static images
│   └── uploads/           # User uploads
├── config/                # Configuration files
│   ├── database.php       # Database connection
│   └── settings.php       # Site settings
├── includes/              # Shared PHP files
│   └── functions.php      # Utility functions
├── auth/                  # Authentication pages
├── products/              # Product pages
├── cart/                  # Cart pages
├── orders/                # Order pages
├── user/                  # User profile pages
├── support/               # Support pages
├── database.sql           # Database schema
└── index.php              # Homepage
```

## 🚀 Installation

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (optional)

### Step 1: Setup Database
1. Create a new MySQL database:
```sql
CREATE DATABASE ybt_digital;
```

2. Import the database schema:
```bash
mysql -u username -p ybt_digital < database.sql
```

### Step 2: Configure Application
1. Copy and edit configuration files:
```bash
cp config/database.example.php config/database.php
cp config/settings.example.php config/settings.php
```

2. Update database credentials in `config/database.php`:
```php
private $host = "localhost";
private $db_name = "ybt_digital";
private $username = "your_db_username";
private $password = "your_db_password";
```

3. Update site settings in `config/settings.php`:
```php
define('SITE_URL', 'https://yourdomain.com/');
define('RAZORPAY_KEY_ID', 'your_razorpay_key');
define('STRIPE_PUBLISHABLE_KEY', 'your_stripe_key');
```

### Step 3: Set Permissions
```bash
chmod -R 755 /path/to/Quick commerce/
chmod -R 777 assets/uploads/
```

### Step 4: Web Server Configuration

#### Apache (.htaccess)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### Step 5: Access Application
- Frontend: `http://localhost/Quick commerce/`
- Admin Panel: `http://localhost/Quick commerce/admin/`

**Default Admin Login:**
- Email: `admin@ybt.digital`
- Password: `password`

## 🔧 Configuration

### Payment Gateways

#### Razorpay
1. Create account on [Razorpay Dashboard](https://dashboard.razorpay.com/)
2. Get API keys from Settings → API Keys
3. Update in `config/settings.php`:
```php
define('RAZORPAY_KEY_ID', 'rzp_test_...');
define('RAZORPAY_KEY_SECRET', '...');
```

#### Stripe
1. Create account on [Stripe Dashboard](https://dashboard.stripe.com/)
2. Get API keys from Developers → API keys
3. Update in `config/settings.php`:
```php
define('STRIPE_PUBLISHABLE_KEY', 'pk_test_...');
define('STRIPE_SECRET_KEY', 'sk_test_...');
```

#### PayPal
1. Create account on [PayPal Developer](https://developer.paypal.com/)
2. Create REST API app and get credentials
3. Update in `config/settings.php`:
```php
define('PAYPAL_CLIENT_ID', '...');
define('PAYPAL_CLIENT_SECRET', '...');
```

### Email Configuration
Update SMTP settings in `config/settings.php`:
```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
```

## 📱 Mobile App Experience

The application provides a native mobile app experience with:

- **Bottom Navigation**: 4-tab navigation (Home, Products, Cart, Profile)
- **Touch-Friendly UI**: Large buttons and touch targets
- **Native Components**: Material Design inspired components
- **Smooth Animations**: Native-style transitions
- **Offline Support**: PWA capabilities for offline usage

## 🎨 Customization

### Branding
Update site branding in Admin Panel → Settings:
- Site name and logo
- Color scheme
- Footer information

### Theme Customization
Modify CSS variables in `assets/css/style.css`:
```css
:root {
  --primary-color: #6366f1;
  --secondary-color: #f59e0b;
  --success-color: #10b981;
  /* ... more variables */
}
```

### Email Templates
Customize email templates in the `includes/email-templates.php` file.

## 🔒 Security Features

- **CSRF Protection**: Cross-site request forgery protection
- **SQL Injection Prevention**: Prepared statements with PDO
- **XSS Protection**: Input sanitization and output encoding
- **Secure File Upload**: File type validation and secure storage
- **Session Security**: Secure session configuration
- **Rate Limiting**: API rate limiting
- **Input Validation**: Server-side validation for all inputs

## 📊 Analytics & Reporting

The admin dashboard provides comprehensive analytics:

- **Sales Analytics**: Revenue trends and sales reports
- **Product Performance**: Top-selling products and categories
- **User Analytics**: User registration and activity
- **Order Analytics**: Order status and fulfillment metrics
- **Financial Reports**: Revenue, tax, and refund reports

## 🚀 Deployment

### Production Deployment

1. **Environment Setup**:
```bash
# Set production environment
export APP_ENV=production

# Enable error reporting
ini_set('display_errors', 0);
error_reporting(E_ALL);
```

2. **SSL Certificate**:
```bash
# Install SSL certificate
certbot --apache -d yourdomain.com
```

3. **Database Optimization**:
```sql
-- Add indexes for performance
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_status ON orders(status);
```

4. **Caching Setup**:
```php
// Enable output caching
ob_start('ob_gzhandler');
```

### Docker Deployment
```dockerfile
FROM php:8.0-apache

# Install extensions
RUN docker-php-ext-install pdo_mysql

# Copy application
COPY . /var/www/html/

# Set permissions
RUN chown -R www-data:www-data /var/www/html/
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

For support and questions:

- **Documentation**: Check this README and inline comments
- **Issues**: Create an issue on GitHub
- **Email**: support@ybt.digital

## 🔄 Updates

Version 1.0.0 Features:
- ✅ Complete user authentication system
- ✅ Product management with file uploads
- ✅ Shopping cart and checkout
- ✅ Payment gateway integration
- ✅ Admin dashboard with analytics
- ✅ Responsive mobile-first design
- ✅ Dark mode support
- ✅ PWA capabilities

## 🌟 Acknowledgments

- Built with modern web technologies
- Inspired by leading digital marketplaces
- Community-driven development
- Open source contributions
