<?php
require_once 'includes/functions.php';
startSecureSession();

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('index_quick_commerce.php');
}

$pageTitle = 'Forgot Password - Quick Commerce';
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanInput($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (!validateEmail($email)) {
        $error = 'Please enter a valid email address';
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            // Check if email exists in users table
            $query = "SELECT id, name FROM users WHERE email = :email";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() === 0) {
                // Check if email exists in delivery partners table
                $query = "SELECT id, name FROM delivery_partners WHERE email = :email";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':email', $email);
                $stmt->execute();
                
                if ($stmt->rowCount() === 0) {
                    $error = 'No account found with this email address';
                } else {
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    $resetToken = generateRandomString(32);
                    $expiryTime = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    
                    // Store reset token for delivery partner
                    $query = "UPDATE delivery_partners SET reset_token = :reset_token, reset_token_expiry = :expiry WHERE id = :id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':reset_token', $resetToken);
                    $stmt->bindParam(':expiry', $expiryTime);
                    $stmt->bindParam(':id', $user['id']);
                    $stmt->execute();
                    
                    // Send reset email
                    $resetLink = SITE_URL . "reset-password.php?token=$resetToken";
                    $subject = "Password Reset - Quick Commerce";
                    $message = "
                        <h2>Password Reset Request</h2>
                        <p>Hi {$user['name']},</p>
                        <p>We received a request to reset your password for your Quick Commerce delivery partner account.</p>
                        <p>Click the link below to reset your password:</p>
                        <p><a href='{$resetLink}' style='background: #FF6B35; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px;'>Reset Password</a></p>
                        <p>This link will expire in 1 hour.</p>
                        <p>If you didn't request this, please ignore this email.</p>
                        <p>Thanks,<br>Quick Commerce Team</p>
                    ";
                    
                    if (sendEmail($email, $subject, $message)) {
                        $success = 'Password reset link has been sent to your email address';
                    } else {
                        $error = 'Failed to send reset email. Please try again.';
                    }
                }
            } else {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                $resetToken = generateRandomString(32);
                $expiryTime = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store reset token for user
                $query = "UPDATE users SET reset_token = :reset_token, reset_token_expiry = :expiry WHERE id = :id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':reset_token', $resetToken);
                $stmt->bindParam(':expiry', $expiryTime);
                $stmt->bindParam(':id', $user['id']);
                $stmt->execute();
                
                // Send reset email
                $resetLink = SITE_URL . "reset-password.php?token=$resetToken";
                $subject = "Password Reset - Quick Commerce";
                $message = "
                    <h2>Password Reset Request</h2>
                    <p>Hi {$user['name']},</p>
                    <p>We received a request to reset your password for your Quick Commerce account.</p>
                    <p>Click the link below to reset your password:</p>
                    <p><a href='{$resetLink}' style='background: #FF6B35; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px;'>Reset Password</a></p>
                    <p>This link will expire in 1 hour.</p>
                    <p>If you didn't request this, please ignore this email.</p>
                    <p>Thanks,<br>Quick Commerce Team</p>
                ";
                
                if (sendEmail($email, $subject, $message)) {
                    $success = 'Password reset link has been sent to your email address';
                } else {
                    $error = 'Failed to send reset email. Please try again.';
                }
            }
        } catch(PDOException $e) {
            $error = 'Database error. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Reset your Quick Commerce password">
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
                    <h2>Forgot Password</h2>
                    <p>Enter your email address to receive password reset instructions</p>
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

                <form method="POST" class="auth-form" id="forgotPasswordForm">
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="email" name="email" class="form-control" 
                                   placeholder="Enter your email address" required 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                        <small class="form-help">We'll send you a link to reset your password</small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" id="submitBtn">
                        <span class="btn-text">Send Reset Link</span>
                        <div class="spinner" style="display: none;"></div>
                    </button>
                </form>

                <div class="auth-footer">
                    <p>Remember your password?</p>
                    <a href="login.php" class="btn-link">Back to Login</a>
                </div>

                <div class="auth-divider">
                    <span>OR</span>
                </div>

                <div class="auth-options">
                    <a href="register.php" class="btn btn-outline btn-full">
                        <i class="fas fa-user-plus"></i>
                        Create New Account
                    </a>
                </div>

                <div class="support-info">
                    <p>Having trouble? Contact our support team:</p>
                    <div class="support-links">
                        <a href="tel:1800-123-4567" class="support-link">
                            <i class="fas fa-phone"></i>
                            1800-123-4567
                        </a>
                        <a href="mailto:support@quickcommerce.com" class="support-link">
                            <i class="fas fa-envelope"></i>
                            support@quickcommerce.com
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script src="assets/js/app.js"></script>
    <script>
        document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('submitBtn');
            const btnText = btn.querySelector('.btn-text');
            const spinner = btn.querySelector('.spinner');
            
            btnText.style.display = 'none';
            spinner.style.display = 'block';
            btn.disabled = true;
        });

        // Auto-redirect after success
        <?php if ($success): ?>
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 5000);
        <?php endif; ?>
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
            max-width: 450px;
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

        .form-control::placeholder {
            color: var(--qc-info);
        }

        .form-help {
            display: block;
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: var(--qc-info);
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

        .support-info {
            background: var(--qc-light);
            padding: 1.5rem 2rem;
            text-align: center;
        }

        .support-info p {
            margin-bottom: 1rem;
            color: var(--qc-dark);
            font-size: 0.875rem;
        }

        .support-links {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .support-link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--qc-primary);
            text-decoration: none;
            font-size: 0.875rem;
            transition: color 0.3s ease;
        }

        .support-link:hover {
            color: var(--qc-primary-dark);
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

        @media (max-width: 480px) {
            .auth-container {
                padding: 10px;
            }
            
            .auth-header {
                padding: 2rem 1.5rem 1rem;
            }
            
            .auth-form {
                padding: 1.5rem;
            }
            
            .auth-footer,
            .auth-options,
            .support-info {
                padding-left: 1.5rem;
                padding-right: 1.5rem;
            }
            
            .support-links {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</body>
</html>
