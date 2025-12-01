<?php
ob_start();
$page_title = "Checkout Berhasil - Firezwir Percetakan";
$page_css = "checkout-success-winter.css";
require_once 'includes/config.php';
require_once 'includes/header.php';

// Check if user came from successful checkout
if (!isset($_SESSION['order_success']) || !$_SESSION['order_success']) {
    header('Location: /firezwirpercetakan/');
    exit();
}

$order_id = $_SESSION['order_id'];
$order_code = $_SESSION['order_code'];

// Clear the session
unset($_SESSION['order_success'], $_SESSION['order_id'], $_SESSION['order_code']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="/firezwirpercetakan/css/bootstrap.min.css">
    <link rel="stylesheet" href="/firezwirpercetakan/css/all.min.css">
    <style>
        :root {
            --winter-primary: #4a90e2;
            --winter-success: #28a745;
            --winter-ice: #e1f5fe;
            --winter-snow: #f8fafc;
        }
        
        /* Winter Success Header */
        .success-header.winter-success {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        
        .winter-success-icon {
            font-size: 6rem;
            color: #28a745;
            margin-bottom: 2rem;
            animation: bounceIn 1s ease-out;
        }
        
        .winter-success-icon i {
            background: white;
            border-radius: 50%;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(40, 167, 69, 0.3);
        }
        
        /* Order Info Cards */
        .winter-order-info .info-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            height: 100%;
            border: 2px solid var(--winter-ice);
        }
        
        .winter-order-info .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(74, 144, 226, 0.15);
            border-color: var(--winter-primary);
        }
        
        .winter-order-info .info-card i {
            font-size: 2.5rem;
            color: var(--winter-primary);
            margin-bottom: 1rem;
        }
        
        .winter-order-info .info-card h6 {
            color: var(--winter-primary);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .winter-order-info .info-card p {
            font-size: 1.25rem;
            font-weight: 700;
            color: #333;
        }
        
        /* Success Card */
        .winter-success-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--winter-ice);
            margin-bottom: 2rem;
            animation: fadeInUp 0.8s ease-out;
        }
        
        .winter-success-card .winter-card-header {
            background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
            padding: 2rem;
            border-bottom: 2px solid var(--winter-primary);
        }
        
        .winter-success-card .winter-card-header h4 {
            color: var(--winter-primary);
            font-weight: 700;
            margin: 0;
        }
        
        .winter-success-card .winter-card-body {
            padding: 2.5rem;
        }
        
        /* Winter Steps */
        .winter-steps {
            position: relative;
            padding-left: 30px;
        }
        
        .winter-steps::before {
            content: '';
            position: absolute;
            left: 35px;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(to bottom, var(--winter-primary), transparent);
        }
        
        .winter-steps .step {
            position: relative;
            margin-bottom: 2.5rem;
        }
        
        .winter-steps .step:last-child {
            margin-bottom: 0;
        }
        
        .winter-steps .step-icon {
            position: absolute;
            left: -45px;
            top: 0;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--winter-primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            z-index: 2;
            border: 4px solid white;
            box-shadow: 0 4px 15px rgba(74, 144, 226, 0.3);
        }
        
        .winter-steps .step-content {
            padding: 20px 25px;
            background: var(--winter-snow);
            border-radius: 15px;
            border-left: 4px solid var(--winter-primary);
            transition: all 0.3s ease;
        }
        
        .winter-steps .step:hover .step-content {
            transform: translateX(10px);
            box-shadow: 0 8px 20px rgba(74, 144, 226, 0.1);
        }
        
        .winter-steps .step-content h6 {
            color: var(--winter-primary);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .winter-steps .step-content p {
            color: #666;
            margin: 0;
            line-height: 1.6;
        }
        
        /* Actions */
        .winter-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 3rem;
        }
        
        .winter-btn {
            border-radius: 12px;
            padding: 15px 30px;
            font-weight: 600;
            font-size: 1.1rem;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-width: 200px;
        }
        
        .winter-btn-primary {
            background: linear-gradient(135deg, var(--winter-primary), #764ba2);
            color: white;
            box-shadow: 0 8px 20px rgba(74, 144, 226, 0.3);
        }
        
        .winter-btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(74, 144, 226, 0.4);
            color: white;
        }
        
        .winter-btn-outline {
            background: transparent;
            border: 2px solid var(--winter-primary);
            color: var(--winter-primary);
        }
        
        .winter-btn-outline:hover {
            background: var(--winter-primary);
            color: white;
            transform: translateY(-3px);
        }
        
        /* Animations */
        @keyframes bounceIn {
            0% {
                opacity: 0;
                transform: scale(0.3) translateY(-50px);
            }
            50% {
                opacity: 1;
                transform: scale(1.05);
            }
            70% {
                transform: scale(0.9);
            }
            100% {
                transform: scale(1);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes snowFall {
            0% {
                transform: translateY(-10px) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(100vh) rotate(360deg);
                opacity: 0;
            }
        }
        
        /* Snow Effect */
        .snow-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }
        
        .snowflake {
            position: absolute;
            color: white;
            font-size: 1.5rem;
            opacity: 0.7;
            animation: snowFall linear infinite;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .winter-success-icon {
                font-size: 4rem;
            }
            
            .winter-success-icon i {
                padding: 20px;
            }
            
            .winter-order-info .row {
                gap: 1rem;
            }
            
            .winter-steps {
                padding-left: 20px;
            }
            
            .winter-steps::before {
                left: 25px;
            }
            
            .winter-steps .step-icon {
                left: -35px;
                width: 30px;
                height: 30px;
                font-size: 1rem;
            }
            
            .winter-steps .step-content {
                padding: 15px 20px;
            }
            
            .winter-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .winter-btn {
                width: 100%;
                max-width: 300px;
            }
        }
    </style>
</head>
<body>
<!-- Snow Effect -->
<div class="snow-container">
    <div class="snowflake" style="left: 10%; animation-delay: 0s; animation-duration: 10s;">❄</div>
    <div class="snowflake" style="left: 30%; animation-delay: 2s; animation-duration: 12s;">❅</div>
    <div class="snowflake" style="left: 50%; animation-delay: 4s; animation-duration: 8s;">❆</div>
    <div class="snowflake" style="left: 70%; animation-delay: 1s; animation-duration: 14s;">❄</div>
    <div class="snowflake" style="left: 90%; animation-delay: 3s; animation-duration: 11s;">❅</div>
</div>

<!-- Success Header -->
<section class="success-header winter-success py-5">
    <div class="container position-relative" style="z-index: 2;">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <div class="winter-success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h1 class="display-4 fw-bold mb-3 text-white">Pesanan Berhasil!</h1>
                <p class="lead mb-5 text-white-75">Terima kasih telah berbelanja di Firezwir Percetakan. Pesanan Anda sedang diproses.</p>
                
                <div class="winter-order-info mb-5">
                    <div class="row justify-content-center g-4">
                        <div class="col-md-4">
                            <div class="info-card">
                                <i class="fas fa-receipt"></i>
                                <h6>Order ID</h6>
                                <p class="mb-0"><?php echo $order_code; ?></p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="info-card">
                                <i class="fas fa-clock"></i>
                                <h6>Status</h6>
                                <p class="mb-0">Menunggu Konfirmasi</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="info-card">
                                <i class="fas fa-calendar-check"></i>
                                <h6>Tanggal</h6>
                                <p class="mb-0"><?php echo date('d/m/Y'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container winter-success-container py-5 position-relative" style="z-index: 2;">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="winter-success-card mb-5">
                <div class="winter-card-header">
                    <h4><i class="fas fa-info-circle me-2"></i>Langkah Selanjutnya</h4>
                </div>
                <div class="winter-card-body">
                    <div class="winter-steps">
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="step-content">
                                <h6>Pesanan Diterima</h6>
                                <p class="mb-0">Pesanan Anda dengan ID <strong><?php echo $order_code; ?></strong> telah berhasil direkam di sistem kami.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="step-content">
                                <h6>Verifikasi Pembayaran</h6>
                                <p class="mb-0">Tim kami akan memverifikasi pembayaran Anda dalam 1x24 jam. Anda akan menerima notifikasi via email.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div class="step-content">
                                <h6>Proses Produksi</h6>
                                <p class="mb-0">Setelah pembayaran dikonfirmasi, pesanan akan segera diproses oleh tim produksi kami.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-icon">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                            <div class="step-content">
                                <h6>Pengiriman</h6>
                                <p class="mb-0">Pesanan akan dikirim ke alamat Anda setelah selesai diproduksi. Anda bisa melacak status pengiriman.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="winter-success-card h-100">
                        <div class="winter-card-header">
                            <h4><i class="fas fa-headset me-2"></i>Butuh Bantuan?</h4>
                        </div>
                        <div class="winter-card-body">
                            <p class="mb-3">Tim support kami siap membantu Anda 24/7:</p>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-phone text-primary me-2"></i> <strong>Telepon:</strong> 021-12345678</li>
                                <li class="mb-2"><i class="fas fa-envelope text-primary me-2"></i> <strong>Email:</strong> support@firezwir.com</li>
                                <li class="mb-2"><i class="fab fa-whatsapp text-success me-2"></i> <strong>WhatsApp:</strong> 0812-3456-7890</li>
                                <li><i class="fas fa-clock text-primary me-2"></i> <strong>Jam Operasional:</strong> Senin - Minggu, 08:00 - 22:00 WIB</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="winter-success-card h-100">
                        <div class="winter-card-header">
                            <h4><i class="fas fa-lightbulb me-2"></i>Tips & Info</h4>
                        </div>
                        <div class="winter-card-body">
                            <div class="alert alert-info mb-3">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Info Penting:</strong> Simpan Order ID untuk keperluan konsultasi.
                            </div>
                            <div class="alert alert-warning mb-3">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Perhatian:</strong> Pastikan nomor telepon dan email aktif untuk notifikasi.
                            </div>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Siap Membantu:</strong> Jangan ragu menghubungi kami jika ada pertanyaan.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-5">
                <div class="winter-actions">
                    <a href="/firezwirpercetakan/orders.php" class="winter-btn winter-btn-primary">
                        <i class="fas fa-history me-2"></i>Lihat Status Pesanan
                    </a>
                    <a href="/firezwirpercetakan/products.php" class="winter-btn winter-btn-outline">
                        <i class="fas fa-shopping-bag me-2"></i>Lanjut Belanja
                    </a>
                </div>
                
                <div class="mt-4">
                    <a href="/firezwirpercetakan/" class="text-muted text-decoration-none">
                        <i class="fas fa-home me-2"></i>Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/firezwirpercetakan/js/bootstrap.bundle.min.js"></script>
<script>
// Create more snowflakes
document.addEventListener('DOMContentLoaded', function() {
    const snowContainer = document.querySelector('.snow-container');
    
    // Create additional snowflakes
    for (let i = 0; i < 10; i++) {
        const snowflake = document.createElement('div');
        snowflake.className = 'snowflake';
        snowflake.innerHTML = ['❄', '❅', '❆'][Math.floor(Math.random() * 3)];
        
        // Random properties
        const left = Math.random() * 100;
        const delay = Math.random() * 5;
        const duration = 8 + Math.random() * 8;
        const size = 1 + Math.random() * 1.5;
        
        snowflake.style.left = left + '%';
        snowflake.style.animationDelay = delay + 's';
        snowflake.style.animationDuration = duration + 's';
        snowflake.style.fontSize = size + 'rem';
        snowflake.style.opacity = 0.5 + Math.random() * 0.3;
        
        snowContainer.appendChild(snowflake);
    }
    
    // Animate cards on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeInUp 0.8s ease-out';
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observe cards
    document.querySelectorAll('.winter-success-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        observer.observe(card);
    });
    
    // Add hover effect to info cards
    document.querySelectorAll('.info-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // Confetti effect on success icon
    const successIcon = document.querySelector('.winter-success-icon i');
    if (successIcon) {
        successIcon.addEventListener('animationend', function() {
            this.style.animation = 'pulse 2s infinite';
        });
    }
});

// Add keyboard navigation
document.addEventListener('keydown', function(e) {
    // Escape key goes home
    if (e.key === 'Escape') {
        window.location.href = '/firezwirpercetakan/';
    }
    
    // Enter key focuses on main action
    if (e.key === 'Enter' && e.ctrlKey) {
        document.querySelector('.winter-btn-primary').click();
    }
});
</script>

<style>
/* Additional animations */
@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

/* Floating animation for info cards */
.info-card {
    animation: float 3s ease-in-out infinite;
}

.info-card:nth-child(2) {
    animation-delay: 0.5s;
}

.info-card:nth-child(3) {
    animation-delay: 1s;
}

/* Smooth scrolling */
html {
    scroll-behavior: smooth;
}

/* Print styles */
@media print {
    .winter-success-icon,
    .snow-container,
    .winter-actions,
    .alert {
        display: none !important;
    }
    
    .winter-success-card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }
    
    .success-header.winter-success {
        background: white !important;
        color: black !important;
    }
    
    .success-header h1,
    .success-header p {
        color: black !important;
    }
}
</style>
</body>
</html>
<?php 
require_once 'includes/footer.php'; 
ob_end_flush();
?>