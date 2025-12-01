<?php
// Start output buffering at the VERY BEGINNING
ob_start();

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set default page title
if (!isset($page_title)) {
    $page_title = SITE_NAME;
}

// Safe cart count with error handling
$cart_count = 0;
if (function_exists('getCartCount')) {
    $cart_count = getCartCount();
} elseif (isset($_SESSION['user_id'])) {
    // Fallback: Count cart items manually
    global $conn;
    if (isset($conn)) {
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT SUM(quantity) as total_count FROM cart WHERE user_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $cart_count = $row['total_count'] ?? 0;
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Winter Header CSS (SCOPED) -->
    <link href="/firezwirpercetakan/assets/css/header-winter.css" rel="stylesheet">
    <!-- Main CSS -->
    <link href="/firezwirpercetakan/assets/css/style.css" rel="stylesheet">
    <!-- Page Specific CSS -->
    <link rel="stylesheet" href="/firezwirpercetakan/assets/css/footer-winter.css">
    <?php if (isset($page_css)): ?>
        <link href="/firezwirpercetakan/assets/css/<?php echo $page_css; ?>" rel="stylesheet">
    <?php endif; ?>
    
    <style>
        :root {
            --ice-blue: #a0d2eb;
            --snow-white: #f0f8ff;
            --frost-cyan: #87ceeb;
            --polar-blue: #4682b4;
            --silver: #c0c0c0;
            --deep-ice: #1e90ff;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #ffffff;
            color: #333333;
            padding-top: 80px;
        }
        
        /* Ensure content areas remain unaffected */
        main.container {
            background: transparent;
            color: inherit;
        }
        
        /* Reset any potential conflicts */
        .card, .btn, .form-control, .table, .alert {
            background: #ffffff !important;
            color: #333333 !important;
        }
        
        /* Winter ripple effect styles - scoped to navbar only */
        .navbar.winter-premium .winter-ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: winterRipple 0.6s linear;
            pointer-events: none;
        }
        
        @keyframes winterRipple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Responsive padding untuk mobile */
        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }
        }
    </style>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Navigation with winter-premium class to scope the effects -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top winter-premium">
        <!-- Snow Flakes in Header -->
        <div class="snow-flake" style="width: 6px; height: 6px; left: 5%; animation-delay: 0s;"></div>
        <div class="snow-flake" style="width: 8px; height: 8px; left: 15%; animation-delay: 2s;"></div>
        <div class="snow-flake" style="width: 5px; height: 5px; left: 25%; animation-delay: 4s;"></div>
        <div class="snow-flake" style="width: 7px; height: 7px; left: 35%; animation-delay: 6s;"></div>
        <div class="snow-flake" style="width: 6px; height: 6px; left: 45%; animation-delay: 8s;"></div>
        <div class="snow-flake" style="width: 9px; height: 9px; left: 55%; animation-delay: 10s;"></div>
        <div class="snow-flake" style="width: 5px; height: 5px; left: 65%; animation-delay: 12s;"></div>
        <div class="snow-flake" style="width: 7px; height: 7px; left: 75%; animation-delay: 14s;"></div>
        <div class="snow-flake" style="width: 8px; height: 8px; left: 85%; animation-delay: 16s;"></div>
        <div class="snow-flake" style="width: 6px; height: 6px; left: 95%; animation-delay: 18s;"></div>
        
        <div class="container">
            <a class="navbar-brand fw-bold" href="/firezwirpercetakan/index.php">
                <i class="fas fa-print me-2"></i>Firezwir Percetakan
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/firezwirpercetakan/index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/firezwirpercetakan/products.php">
                            <i class="fas fa-shopping-bag me-1"></i>Produk
                        </a>
                    </li>
                    
                    <?php if (!isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/firezwirpercetakan/about.php">
                                <i class="fas fa-info-circle me-1"></i>Tentang Kami
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="/firezwirpercetakan/contact.php">
                            <i class="fas fa-envelope me-1"></i>Kontak
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if (isLoggedIn() && !isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link position-relative" href="/firezwirpercetakan/cart.php">
                                <i class="fas fa-shopping-cart"></i>
                                <?php if ($cart_count > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?php echo $cart_count; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" 
                               data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="user-avatar me-2">
                                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                                </div>
                                <span><?php echo $_SESSION['user_name']; ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="/firezwirpercetakan/profile.php">
                                        <i class="fas fa-user me-2"></i>Profile
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="/firezwirpercetakan/orders.php">
                                        <i class="fas fa-receipt me-2"></i>Pesanan Saya
                                    </a>
                                </li>
                                <?php if (isAdmin()): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item" href="/firezwirpercetakan/pesancustomer.php">
                                            <i class="fas fa-envelope"></i>Pesan
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="/firezwirpercetakan/admin/dashboard.php">
                                            <i class="fas fa-cog me-2"></i>Admin Panel
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="/firezwirpercetakan/auth/logout.php">
                                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/firezwirpercetakan/auth/login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/firezwirpercetakan/auth/register.php">
                                <i class="fas fa-user-plus me-1"></i>Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container">
        <!-- Flash Messages -->
        <?php 
        if (isset($_SESSION['flash_message']) && is_string($_SESSION['flash_message'])): 
            $flash_type = isset($_SESSION['flash_type']) && is_string($_SESSION['flash_type']) ? $_SESSION['flash_type'] : 'info';
            
            $icon = 'info-circle';
            switch ($flash_type) {
                case 'success':
                    $icon = 'check-circle';
                    break;
                case 'danger':
                    $icon = 'exclamation-triangle';
                    break;
                case 'warning':
                    $icon = 'exclamation-circle';
                    break;
                default:
                    $icon = 'info-circle';
            }
        ?>
            <div class="alert alert-<?php echo $flash_type; ?> alert-dismissible fade show mt-3 animate__animated animate__fadeInDown" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-<?php echo $icon; ?> me-2"></i>
                    <span><?php echo htmlspecialchars($_SESSION['flash_message']); ?></span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php 
            unset($_SESSION['flash_message'], $_SESSION['flash_type']); 
            ?>
        <?php endif; ?>