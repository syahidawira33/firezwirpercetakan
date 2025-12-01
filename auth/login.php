<?php
$page_title = "Login - Firezwir Percetakan";
$page_css = "login-winter.css";
$page_js = "login-winter.js";

// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: /firezwirpercetakan/index.php');
    exit();
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Validate CSRF token
    if (!validateCSRFToken($csrf_token)) {
        $error = "Invalid security token. Please try again.";
        // Regenerate token for next attempt
        generateCSRFToken();
    } else {
        // Validate inputs
        if (empty($email) || empty($password)) {
            $error = "Please fill in all fields.";
        } else {
            // Check user credentials
            $stmt = $conn->prepare("SELECT id, username, email, password, full_name, role, is_active FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                if ($user['is_active'] == 0) {
                    $error = "Your account has been deactivated. Please contact administrator.";
                } elseif (verifyPassword($password, $user['password'])) {
                    // Login successful
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    // Update last login
                    $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $update_stmt->bind_param("i", $user['id']);
                    $update_stmt->execute();
                    
                    $_SESSION['flash_message'] = "Welcome back, " . $user['full_name'] . "!";
                    $_SESSION['flash_type'] = "success";
                    
                    // Regenerate session ID for security
                    session_regenerate_id(true);
                    
                    // Redirect to appropriate page
                    if ($user['role'] === 'admin') {
                        header('Location: /firezwirpercetakan/admin/dashboard.php');
                    } else {
                        header('Location: /firezwirpercetakan/index.php');
                    }
                    exit();
                } else {
                    $error = "Invalid email or password.";
                }
            } else {
                $error = "Invalid email or password.";
            }
        }
    }
}

// Generate new CSRF token for the form
$csrf_token = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <!-- Load CSS Winter Theme -->
    <link rel="stylesheet" href="/firezwirpercetakan/assets/css/<?php echo $page_css; ?>">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* Fallback styles jika CSS external tidak load */
        .login-page {
            background: linear-gradient(135deg, #e6f7ff 0%, #f0f8ff 100%) !important;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .winter-login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
        }
        
        .winter-login-header {
            background: linear-gradient(135deg, #4682b4, #5f9ea0);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .winter-login-body {
            padding: 2rem;
        }
        
        .winter-form-group {
            margin-bottom: 1.5rem;
        }
        
        .winter-form-label {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: block;
        }
        
        .winter-form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        
        .winter-form-control:focus {
            outline: none;
            border-color: #4682b4;
            background: white;
            box-shadow: 0 0 0 3px rgba(70, 130, 180, 0.1);
        }
        
        .winter-login-btn {
            background: linear-gradient(135deg, #4682b4, #5f9ea0);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .winter-login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(70, 130, 180, 0.3);
        }
        
        .winter-alert {
            background: #ffeaa7;
            color: #2d3436;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #fdcb6e;
        }
        
        .winter-link {
            color: #4682b4;
            text-decoration: none;
            font-weight: 600;
        }
        
        .winter-link:hover {
            color: #2c5aa0;
            text-decoration: underline;
        }
        
        /* Snow animation */
        @keyframes snowFall {
            0% {
                transform: translateY(-100px) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.7;
            }
            90% {
                opacity: 0.7;
            }
            100% {
                transform: translateY(100vh) rotate(360deg);
                opacity: 0;
            }
        }
        
        .snowflake {
            position: fixed;
            top: -10px;
            color: #4682b4;
            font-size: 1em;
            text-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
            user-select: none;
            z-index: 1000;
            pointer-events: none;
            animation-name: snowFall;
            animation-timing-function: linear;
            animation-iteration-count: infinite;
        }
    </style>
</head>
<body class="login-page">
    <!-- Snow Container -->
    <div id="snow-container"></div>
    
    <div class="container login-container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="winter-login-card">
                    <div class="winter-login-header">
                        <h4 class="mb-0"><i class="fas fa-sign-in-alt me-2"></i>Login</h4>
                        <p class="mb-0 mt-2 opacity-75">Welcome back to Firezwir Percetakan</p>
                    </div>
                    <div class="winter-login-body">
                        <?php if ($error): ?>
                            <div class="winter-alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['flash_message'])): ?>
                            <div class="winter-alert" style="background: #d4edda; border-left-color: #28a745;">
                                <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['flash_message']; ?>
                            </div>
                            <?php unset($_SESSION['flash_message']); ?>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="winter-form-group">
                                <label for="email" class="winter-form-label">
                                    <i class="fas fa-envelope me-2"></i>Email Address
                                </label>
                                <input type="email" class="winter-form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($email); ?>" 
                                       placeholder="Enter your email" required
                                       autocomplete="email">
                            </div>
                            
                            <div class="winter-form-group">
                                <label for="password" class="winter-form-label">
                                    <i class="fas fa-lock me-2"></i>Password
                                </label>
                                <input type="password" class="winter-form-control" id="password" name="password" 
                                       placeholder="Enter your password" required
                                       autocomplete="current-password">
                                <div class="mt-2">
                                    <small style="color: #666;">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Forgot password? Contact administrator.
                                    </small>
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="winter-login-btn">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4">
                            <p class="mb-0" style="color: #4682b4;">
                                Don't have an account? 
                                <a href="/firezwirpercetakan/auth/register.php" class="winter-link">Register here</a>
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <p style="color: #666; font-size: 0.9rem;">
                        <i class="fas fa-shield-alt me-1"></i>
                        Secure login with CSRF protection
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Winter Login JS -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Winter Login Page Loaded');
            
            // Create snow effect
            function createSnow() {
                const snowContainer = document.getElementById('snow-container');
                const snowflakes = ['❅', '❆', '•', '·'];
                
                for (let i = 0; i < 25; i++) {
                    const snowflake = document.createElement('div');
                    snowflake.className = 'snowflake';
                    snowflake.innerHTML = snowflakes[Math.floor(Math.random() * snowflakes.length)];
                    
                    // Random properties
                    const size = Math.random() * 1.5 + 0.5;
                    const left = Math.random() * 100;
                    const animationDuration = Math.random() * 20 + 10;
                    const animationDelay = Math.random() * 20;
                    const opacity = 0.3 + Math.random() * 0.4;
                    
                    snowflake.style.cssText = `
                        left: ${left}%;
                        font-size: ${size}em;
                        animation-duration: ${animationDuration}s;
                        animation-delay: ${animationDelay}s;
                        opacity: ${opacity};
                    `;
                    
                    snowContainer.appendChild(snowflake);
                }
            }
            
            createSnow();
            
            // Form validation enhancement
            const form = document.querySelector('form');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            
            form.addEventListener('submit', function(e) {
                let isValid = true;
                
                // Email validation
                if (!emailInput.value.trim()) {
                    showError(emailInput, 'Email is required');
                    isValid = false;
                } else if (!isValidEmail(emailInput.value)) {
                    showError(emailInput, 'Please enter a valid email address');
                    isValid = false;
                } else {
                    clearError(emailInput);
                }
                
                // Password validation
                if (!passwordInput.value) {
                    showError(passwordInput, 'Password is required');
                    isValid = false;
                } else {
                    clearError(passwordInput);
                }
                
                if (!isValid) {
                    e.preventDefault();
                }
            });
            
            function isValidEmail(email) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return emailRegex.test(email);
            }
            
            function showError(input, message) {
                clearError(input);
                input.style.borderColor = '#e74c3c';
                const errorDiv = document.createElement('div');
                errorDiv.className = 'text-danger mt-1 small';
                errorDiv.innerHTML = `<i class="fas fa-exclamation-circle me-1"></i>${message}`;
                input.parentNode.appendChild(errorDiv);
            }
            
            function clearError(input) {
                input.style.borderColor = '';
                const errorDiv = input.parentNode.querySelector('.text-danger');
                if (errorDiv) {
                    errorDiv.remove();
                }
            }
            
            // Real-time validation
            emailInput.addEventListener('blur', function() {
                if (this.value && !isValidEmail(this.value)) {
                    showError(this, 'Please enter a valid email address');
                } else {
                    clearError(this);
                }
            });
            
            passwordInput.addEventListener('blur', function() {
                if (!this.value) {
                    showError(this, 'Password is required');
                } else {
                    clearError(this);
                }
            });
        });
    </script>
</body>
</html>