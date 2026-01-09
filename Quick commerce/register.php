<?php
require_once 'includes/functions.php';
startSecureSession();

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('index_quick_commerce.php');
}

$pageTitle = 'Register - Quick Commerce';
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = cleanInput($_POST['name'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $phone = cleanInput($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $referralCode = cleanInput($_POST['referral_code'] ?? '');
    $agreeTerms = isset($_POST['agree_terms']) ? true : false;
    
    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = 'All required fields must be filled';
    } elseif (!validateEmail($email)) {
        $error = 'Please enter a valid email address';
    } elseif (!validatePhone($phone)) {
        $error = 'Please enter a valid phone number';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } elseif (!$agreeTerms) {
        $error = 'You must agree to the terms and conditions';
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            // Check if email already exists
            $query = "SELECT id FROM users WHERE email = :email";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = 'Email address already registered';
            } else {
                // Check if phone already exists
                $query = "SELECT id FROM users WHERE phone = :phone";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':phone', $phone);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $error = 'Phone number already registered';
                } else {
                    // Validate referral code if provided
                    $referredByUserId = null;
                    if (!empty($referralCode)) {
                        $query = "SELECT id FROM users WHERE referral_code = :referral_code";
                        $stmt = $conn->prepare($query);
                        $stmt->bindParam(':referral_code', $referralCode);
                        $stmt->execute();
                        
                        if ($stmt->rowCount() > 0) {
                            $referredByUserId = $stmt->fetch(PDO::FETCH_ASSOC)['id'];
                        }
                    }
                    
                    // Generate unique referral code for new user
                    $userReferralCode = generateReferralCode();
                    
                    // Insert new user
                    $passwordHash = hashPassword($password);
                    $query = "INSERT INTO users (name, email, phone, password_hash, referral_code, referred_by_code) 
                              VALUES (:name, :email, :phone, :password_hash, :referral_code, :referred_by_code)";
                    
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':password_hash', $passwordHash);
                    $stmt->bindParam(':referral_code', $userReferralCode);
                    $stmt->bindParam(':referred_by_code', $referralCode);
                    
                    if ($stmt->execute()) {
                        $userId = $conn->lastInsertId();
                        
                        // Send welcome email
                        EmailBlock::sendWelcomeEmail($userId);
                        
                        // Add referral bonus if applicable
                        if ($referredByUserId) {
                            addReferralBonus($referredByUserId, $userId);
                        }
                        
                        // Auto-login the user
                        $_SESSION['user_id'] = $userId;
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_email'] = $email;
                        $_SESSION['user_phone'] = $phone;
                        
                        $success = 'Registration successful! Welcome to Quick Commerce!';
                        
                        // Redirect to home page after 2 seconds
                        echo "<script>
                            setTimeout(() => {
                                window.location.href = 'index_quick_commerce.php';
                            }, 2000);
                        </script>";
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }
                }
            }
        } catch(PDOException $e) {
            $error = 'Database error. Please try again.';
        }
    }
}

function generateReferralCode() {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $referralCode = '';
    
    for ($i = 0; $i < 8; $i++) {
        $referralCode .= $characters[rand(0, strlen($characters) - 1)];
    }
    
    return $referralCode;
}

function addReferralBonus($referrerId, $newUserId) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Add bonus to referrer's wallet
        $bonusAmount = REFERRAL_BONUS_AMOUNT;
        
        // Get current balance
        $query = "SELECT wallet_balance FROM users WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $referrerId);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $newBalance = $user['wallet_balance'] + $bonusAmount;
        
        // Update wallet balance
        $query = "UPDATE users SET wallet_balance = :new_balance WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':new_balance', $newBalance);
        $stmt->bindParam(':id', $referrerId);
        $stmt->execute();
        
        // Add wallet transaction record
        $query = "INSERT INTO wallet_transactions 
                  (user_id, transaction_type, amount, balance_after, description, reference_id, reference_type) 
                  VALUES (:user_id, 'credit', :amount, :balance_after, 'Referral bonus', :reference_id, 'referral')";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $referrerId);
        $stmt->bindParam(':amount', $bonusAmount);
        $stmt->bindParam(':balance_after', $newBalance);
        $stmt->bindParam(':reference_id', $newUserId);
        $stmt->execute();
        
        // Add new user discount
        $newUserBonus = NEW_USER_DISCOUNT_AMOUNT;
        $query = "SELECT wallet_balance FROM users WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $newUserId);
        $stmt->execute();
        
        $newUser = $stmt->fetch(PDO::FETCH_ASSOC);
        $newUserBalance = $newUser['wallet_balance'] + $newUserBonus;
        
        $query = "UPDATE users SET wallet_balance = :new_balance WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':new_balance', $newUserBalance);
        $stmt->bindParam(':id', $newUserId);
        $stmt->execute();
        
        // Add transaction record for new user
        $query = "INSERT INTO wallet_transactions 
                  (user_id, transaction_type, amount, balance_after, description, reference_id, reference_type) 
                  VALUES (:user_id, 'credit', :amount, :balance_after, 'Welcome bonus', :reference_id, 'welcome')";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $newUserId);
        $stmt->bindParam(':amount', $newUserBonus);
        $stmt->bindParam(':balance_after', $newUserBalance);
        $stmt->bindParam(':reference_id', $referrerId);
        $stmt->execute();
        
    } catch(PDOException $e) {
        error_log("Failed to add referral bonus: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Create your Quick Commerce account for fast grocery delivery">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/quick_commerce.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="quick-commerce-body">
    <!-- Location Header -->
    <header class="location-header">
        <div class="container">
            <div class="location-selector">
                <div class="location-info">
                    <i class="fas fa-map-marker-alt"></i>
                    <div class="location-text">
                        <span class="location-label">Deliver to</span>
                        <span class="location-address">Select Location</span>
                    </div>
                </div>
            </div>
            
            <div class="header-actions">
                <a href="index_quick_commerce.php" class="btn btn-outline btn-sm">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="auth-page">
        <div class="auth-container">
            <div class="auth-card">
                <div class="auth-header">
                    <div class="auth-logo">
                        <i class="fas fa-bolt"></i>
                        <h1>Quick Commerce</h1>
                    </div>
                    <h2>Create Account</h2>
                    <p>Join us for 10-30 minute grocery delivery!</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" class="auth-form" id="registerForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name *</label>
                            <div class="input-group">
                                <i class="fas fa-user"></i>
                                <input type="text" id="name" name="name" class="form-control" 
                                       placeholder="Enter your full name" required 
                                       value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone" class="form-label">Phone Number *</label>
                            <div class="input-group">
                                <i class="fas fa-phone"></i>
                                <input type="tel" id="phone" name="phone" class="form-control" 
                                       placeholder="Enter your phone number" required 
                                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Email Address *</label>
                        <div class="input-group">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="email" name="email" class="form-control" 
                                   placeholder="Enter your email address" required 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="password" class="form-label">Password *</label>
                            <div class="input-group">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password" name="password" class="form-control" 
                                       placeholder="Create a password" required minlength="6">
                                <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <small class="form-help">Minimum 6 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm Password *</label>
                            <div class="input-group">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                       placeholder="Confirm your password" required minlength="6">
                                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="referral_code" class="form-label">Referral Code (Optional)</label>
                        <div class="input-group">
                            <i class="fas fa-gift"></i>
                            <input type="text" id="referral_code" name="referral_code" class="form-control" 
                                   placeholder="Enter referral code if you have one" 
                                   value="<?php echo htmlspecialchars($_POST['referral_code'] ?? ''); ?>">
                        </div>
                        <small class="form-help">Get ₹50 bonus for referring and ₹100 bonus for new users!</small>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="agree_terms" name="agree_terms" required>
                            <span class="checkmark"></span>
                            I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and 
                            <a href="privacy.php" target="_blank">Privacy Policy</a>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" id="submitBtn">
                        <span class="btn-text">Create Account</span>
                        <div class="spinner" style="display: none;"></div>
                    </button>
                </form>

                <div class="auth-footer">
                    <p>Already have an account?</p>
                    <a href="login.php" class="btn-link">Login Here</a>
                </div>

                <div class="auth-divider">
                    <span>OR</span>
                </div>

                <div class="auth-options">
                    <button type="button" class="btn btn-outline btn-full" onclick="showDeliveryPartnerRegister()">
                        <i class="fas fa-motorcycle"></i>
                        Register as Delivery Partner
                    </button>
                </div>

                <div class="benefits-section">
                    <h3>Why Join Quick Commerce?</h3>
                    <div class="benefits-grid">
                        <div class="benefit-item">
                            <i class="fas fa-bolt"></i>
                            <span>10-30 Minute Delivery</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-gift"></i>
                            <span>Welcome Bonus ₹100</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-percentage"></i>
                            <span>Exclusive Deals</span>
                        </div>
                        <div class="benefit-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>Secure Payments</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Delivery Partner Registration Modal -->
    <div class="modal" id="deliveryPartnerModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Register as Delivery Partner</h3>
                <button class="modal-close" onclick="closeDeliveryPartnerModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="partner-benefits">
                    <h4>Join our delivery network and earn money!</h4>
                    <ul>
                        <li>Flexible working hours</li>
                        <li>Competitive earnings per delivery</li>
                        <li>Weekly payments</li>
                        <li>Insurance coverage</li>
                        <li>Training and support</li>
                    </ul>
                </div>
                <div class="partner-actions">
                    <a href="delivery-partner-register.php" class="btn btn-primary btn-full">
                        <i class="fas fa-motorcycle"></i>
                        Register as Delivery Partner
                    </a>
                    <button type="button" class="btn btn-outline btn-full" onclick="closeDeliveryPartnerModal()">
                        Maybe Later
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="assets/js/app.js"></script>
    <script>
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('submitBtn');
            const btnText = btn.querySelector('.btn-text');
            const spinner = btn.querySelector('.spinner');
            
            // Validate passwords match
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                showError('Passwords do not match');
                return;
            }
            
            btnText.style.display = 'none';
            spinner.style.display = 'block';
            btn.disabled = true;
        });

        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggle = field.nextElementSibling;
            const icon = toggle.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        function showDeliveryPartnerModal() {
            document.getElementById('deliveryPartnerModal').classList.add('active');
        }

        function closeDeliveryPartnerModal() {
            document.getElementById('deliveryPartnerModal').classList.remove('active');
        }

        // Phone number validation
        document.getElementById('phone').addEventListener('input', function(e) {
            // Allow only numbers and basic formatting
            this.value = this.value.replace(/[^0-9+\-\s]/g, '');
        });

        // Email validation
        document.getElementById('email').addEventListener('blur', function() {
            const email = this.value;
            if (email && !validateEmail(email)) {
                this.classList.add('error');
                showError('Please enter a valid email address');
            } else {
                this.classList.remove('error');
            }
        });

        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }

        function showError(message) {
            // Remove existing error messages
            const existingError = document.querySelector('.alert-error');
            if (existingError) {
                existingError.remove();
            }
            
            // Create new error message
            const errorDiv = document.createElement('div');
            errorDiv.className = 'alert alert-error';
            errorDiv.innerHTML = `
                <i class="fas fa-exclamation-circle"></i>
                <span>${message}</span>
            `;
            
            // Insert after header
            const header = document.querySelector('.auth-header');
            header.parentNode.insertBefore(errorDiv, header.nextSibling);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                errorDiv.remove();
            }, 5000);
        }
    </script>

    <style>
        .auth-page {
            background: linear-gradient(135deg, var(--qc-primary), var(--qc-primary-light));
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .auth-container {
            width: 100%;
            max-width: 500px;
        }

        .auth-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .auth-header {
            text-align: center;
            padding: 2.5rem 2rem 1.5rem;
            background: linear-gradient(135deg, var(--qc-primary), var(--qc-primary-light));
            color: white;
        }

        .auth-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            font-size: 1.75rem;
            font-weight: 700;
        }

        .auth-logo i {
            font-size: 2.25rem;
        }

        .auth-header h2 {
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
            color: white;
        }

        .auth-header p {
            opacity: 0.9;
            margin-bottom: 0;
            font-size: 0.95rem;
        }

        .auth-form {
            padding: 2rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--qc-dark);
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-group i {
            position: absolute;
            left: 15px;
            color: var(--qc-info);
            z-index: 1;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid var(--qc-light);
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--qc-primary);
            box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
        }

        .form-control.error {
            border-color: var(--qc-danger);
        }

        .form-control::placeholder {
            color: var(--qc-info);
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            background: none;
            border: none;
            color: var(--qc-info);
            cursor: pointer;
            padding: 5px;
            border-radius: 4px;
            transition: color 0.3s ease;
        }

        .password-toggle:hover {
            color: var(--qc-primary);
        }

        .form-help {
            display: block;
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: var(--qc-info);
        }

        .checkbox-label {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            cursor: pointer;
            font-size: 0.875rem;
            color: var(--qc-dark);
            line-height: 1.5;
        }

        .checkbox-label input[type="checkbox"] {
            margin: 0;
            margin-top: 2px;
        }

        .checkbox-label a {
            color: var(--qc-primary);
            text-decoration: none;
        }

        .checkbox-label a:hover {
            text-decoration: underline;
        }

        .btn-full {
            width: 100%;
            justify-content: center;
        }

        .auth-footer {
            text-align: center;
            padding: 1.5rem 2rem;
            background: var(--qc-light);
        }

        .auth-footer p {
            margin-bottom: 0.5rem;
            color: var(--qc-info);
            font-size: 0.875rem;
        }

        .auth-divider {
            text-align: center;
            position: relative;
            margin: 2rem 0;
        }

        .auth-divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--qc-light);
        }

        .auth-divider span {
            background: white;
            padding: 0 1rem;
            color: var(--qc-info);
            font-size: 0.875rem;
            position: relative;
        }

        .auth-options {
            padding: 0 2rem 2rem;
        }

        .benefits-section {
            background: var(--qc-light);
            padding: 1.5rem 2rem;
            text-align: center;
        }

        .benefits-section h3 {
            margin-bottom: 1rem;
            color: var(--qc-dark);
        }

        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .benefit-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: var(--qc-dark);
        }

        .benefit-item i {
            color: var(--qc-primary);
        }

        .alert {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            margin: 0 2rem 1.5rem;
            border-radius: 8px;
            font-size: 0.875rem;
        }

        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .spinner {
            width: 20px;
            height: 20px;
            border: 2px solid var(--qc-light);
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid var(--qc-light);
        }

        .modal-header h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--qc-dark);
            margin: 0;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--qc-info);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: var(--qc-light);
            color: var(--qc-dark);
        }

        .modal-body {
            padding: 1.5rem;
        }

        .partner-benefits {
            margin-bottom: 2rem;
        }

        .partner-benefits h4 {
            color: var(--qc-dark);
            margin-bottom: 1rem;
        }

        .partner-benefits ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .partner-benefits li {
            padding: 0.5rem 0;
            color: var(--qc-dark);
            position: relative;
            padding-left: 1.5rem;
        }

        .partner-benefits li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: var(--qc-success);
            font-weight: bold;
        }

        .partner-actions {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        @media (max-width: 768px) {
            .auth-container {
                padding: 10px;
            }
            
            .auth-header {
                padding: 2rem 1.5rem 1rem;
            }
            
            .auth-form {
                padding: 1.5rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .benefits-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                width: 95%;
                margin: 1rem;
            }
        }

        @media (max-width: 480px) {
            .auth-header {
                padding: 1.5rem 1rem 1rem;
            }
            
            .auth-form {
                padding: 1rem;
            }
            
            .auth-footer,
            .auth-options,
            .benefits-section {
                padding-left: 1rem;
                padding-right: 1rem;
            }
        }
    </style>
</body>
</html>
