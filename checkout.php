<?php
ob_start();
$page_title = "Checkout - Firezwir Percetakan";
$page_css = "checkout-winter.css";
$page_js = "checkout-winter.js";
require_once 'includes/config.php';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

// Ensure upload directories exist
ensureUploadDirs();

// Get cart items
$cart_items = getCartItems();
$subtotal = calculateCartTotal();
$admin_fee = 5000;
$total_amount = $subtotal + $admin_fee;

// Get user info for pre-filling form
$user_id = $_SESSION['user_id'];
$user_info = getUserById($user_id);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if files are uploaded
    if (empty($_FILES['design_files']['name'][0]) || empty($_FILES['payment_proof']['name'])) {
        $error_message = "Harap upload file desain dan bukti pembayaran!";
    } else {
        $result = processCheckout();
        
        if ($result['success']) {
            $_SESSION['order_success'] = true;
            $_SESSION['order_id'] = $result['order_id'];
            $_SESSION['order_code'] = $result['order_code'];
            $_SESSION['order_number'] = $result['order_number'];
            header('Location: checkout-success.php');
            exit();
        } else {
            $error_message = $result['message'];
        }
    }
}

// Redirect if cart is empty
if (empty($cart_items)) {
    header('Location: cart.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="/firezwirpercetakan/css/bootstrap.min.css">
    <link rel="stylesheet" href="/firezwirpercetakan/css/all.min.css">
    <link rel="stylesheet" href="/firezwirpercetakan/css/<?php echo $page_css; ?>">
    <style>
        /* Winter Theme Custom Styles */
        :root {
            --winter-primary: #4a90e2;
            --winter-secondary: #6c757d;
            --winter-success: #28a745;
            --winter-danger: #dc3545;
            --winter-warning: #ffc107;
            --winter-info: #17a2b8;
            --winter-ice: #e1f5fe;
            --winter-snow: #f8fafc;
        }
        
        /* Winter Header */
        .checkout-header.winter-premium {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        
        .winter-snowfall {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }
        
        .snowflake {
            position: absolute;
            color: white;
            font-size: 1.5rem;
            opacity: 0.7;
            animation: snowfall 10s linear infinite;
        }
        
        @keyframes snowfall {
            0% { top: -10%; transform: translateX(0) rotate(0deg); }
            100% { top: 110%; transform: translateX(100px) rotate(360deg); }
        }
        
        /* Winter Cards */
        .winter-card-frost {
            background: white;
            border: 1px solid #e1f5fe;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(74, 144, 226, 0.08);
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease-out;
        }
        
        .winter-card-header-ice {
            background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
            border-bottom: 2px solid #4a90e2;
            padding: 1.5rem;
            border-radius: 15px 15px 0 0;
        }
        
        /* Winter Buttons */
        .winter-btn {
            border-radius: 10px;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }
        
        .winter-btn-primary {
            background: linear-gradient(135deg, #4a90e2, #764ba2);
            color: white;
        }
        
        .winter-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(74, 144, 226, 0.3);
            color: white;
        }
        
        /* Loading Overlay */
        #winterLoading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.95);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(5px);
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* File Upload Styles */
        .winter-upload-snow {
            border: 3px dashed #c1e1f5;
            border-radius: 15px;
            background: #f8fafc;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .winter-upload-snow:hover {
            border-color: #4a90e2;
            background: #e3f2fd;
        }
    </style>
</head>
<body>
<!-- Winter Checkout Header -->
<section class="checkout-header winter-premium py-5">
    <div class="container position-relative">
        <!-- Efek salju animasi -->
        <div class="winter-snowfall">
            <div class="snowflake">❄</div>
            <div class="snowflake">❅</div>
            <div class="snowflake">❆</div>
        </div>
        
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="display-5 fw-bold mb-3 text-white">
                    <i class="fas fa-snowflake me-2 fa-spin-slow"></i>Checkout Pesanan
                </h1>
                <p class="text-white-75 mb-0">
                    <i class="fas fa-map-marker-alt me-2"></i>
                    Selesaikan pesanan percetakan Anda dengan aman
                </p>
            </div>
            
        </div>
    </div>
</section>

<div class="container winter-checkout-container py-5">
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle me-3 fa-lg"></i>
                <div>
                    <h6 class="mb-1">Perhatian!</h6>
                    <p class="mb-0"><?php echo htmlspecialchars($error_message); ?></p>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Checkout Form -->
        <div class="col-lg-8">
            <div class="d-flex align-items-center mb-4">
                <div class="me-3">
                    <span class="badge bg-primary rounded-circle p-2">1</span>
                </div>
                <div>
                    <h4 class="mb-0">Proses Checkout</h4>
                    <p class="text-muted mb-0">Lengkapi informasi berikut untuk menyelesaikan pesanan</p>
                </div>
            </div>

            <form method="POST" action="" enctype="multipart/form-data" id="checkoutForm" class="needs-validation" novalidate>
                <!-- Informasi Customer -->
                <div class="winter-card-frost mb-4">
                    <div class="winter-card-header-ice">
                        <h4 class="mb-0">
                            <i class="fas fa-user-circle me-2"></i>Informasi Customer
                        </h4>
                        <span class="badge bg-warning">Wajib</span>
                    </div>
                    <div class="p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    <i class="fas fa-user me-1 text-primary"></i>Nama Lengkap *
                                </label>
                                <input type="text" name="customer_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user_info['full_name'] ?? ''); ?>" 
                                       required placeholder="Masukkan nama lengkap">
                                <div class="invalid-feedback">
                                    Harap isi nama lengkap Anda.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    <i class="fas fa-envelope me-1 text-primary"></i>Email *
                                </label>
                                <input type="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>" 
                                       readonly style="background-color: #f8f9fa;">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>Email tidak dapat diubah
                                </small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    <i class="fas fa-phone me-1 text-primary"></i>Nomor Telepon *
                                </label>
                                <input type="tel" name="customer_phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($user_info['phone'] ?? ''); ?>"
                                       placeholder="Contoh: 081234567890" required
                                       pattern="[0-9]{10,13}">
                                <div class="invalid-feedback">
                                    Harap isi nomor telepon yang valid (10-13 digit).
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    <i class="fas fa-map-marker-alt me-1 text-primary"></i>Alamat Lengkap *
                                </label>
                                <textarea name="customer_address" class="form-control" 
                                          rows="3" placeholder="Masukkan alamat lengkap untuk pengiriman..." 
                                          required><?php echo htmlspecialchars($user_info['address'] ?? ''); ?></textarea>
                                <div class="invalid-feedback">
                                    Harap isi alamat lengkap Anda.
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">
                                    <i class="fas fa-sticky-note me-1 text-primary"></i>Instruksi Khusus
                                </label>
                                <textarea name="special_instructions" class="form-control" 
                                          rows="2" placeholder="Catatan khusus untuk pesanan Anda (warna khusus, ukuran, dll)..."></textarea>
                                <small class="text-muted">
                                    <i class="fas fa-lightbulb me-1"></i>Tambahkan catatan jika ada permintaan khusus
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upload File Desain -->
                <div class="winter-card-frost mb-4">
                    <div class="winter-card-header-ice">
                        <h4 class="mb-0">
                            <i class="fas fa-file-upload me-2"></i>Upload File Desain
                        </h4>
                        <span class="badge bg-warning">Wajib</span>
                    </div>
                    <div class="p-4">
                        <div class="winter-upload-snow text-center py-5" id="designUploadArea">
                            <div class="winter-upload-content">
                                <i class="fas fa-cloud-upload-alt fa-4x text-primary mb-3"></i>
                                <h5 class="mb-2">Upload File Desain</h5>
                                <p class="text-muted mb-3">Format: JPG, PNG, PDF, AI, PSD, DOC, DOCX (Max. 10MB per file)</p>
                                <p class="text-danger small mb-3">
                                    <i class="fas fa-exclamation-circle me-1"></i>File desain wajib diupload!
                                </p>
                                <input type="file" name="design_files[]" id="designFiles" multiple 
                                       class="d-none" accept=".jpg,.jpeg,.png,.pdf,.ai,.psd,.doc,.docx" 
                                       required>
                                <p class="text-muted small">Klik area ini atau drag & drop file</p>
                            </div>
                        </div>
                        <div id="designFileList" class="mt-3"></div>
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>File akan disimpan di database dan bisa dilihat oleh admin
                        </small>
                    </div>
                </div>

                <!-- Metode Pembayaran -->
                <div class="winter-card-frost mb-4">
                    <div class="winter-card-header-ice">
                        <h4 class="mb-0">
                            <i class="fas fa-credit-card me-2"></i>Metode Pembayaran
                        </h4>
                        <span class="badge bg-warning">Wajib</span>
                    </div>
                    <div class="p-4">
                        <div class="mb-4">
                            <label class="form-label fw-semibold mb-3">
                                <i class="fas fa-university me-1 text-primary"></i>Pilih Metode Pembayaran *
                            </label>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="form-check border rounded p-3 h-100">
                                        <input class="form-check-input" type="radio" name="payment_method" 
                                               id="bca" value="BCA" required>
                                        <label class="form-check-label w-100" for="bca">
                                            <div class="text-center">
                                                <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                                    <i class="fas fa-university fa-lg"></i>
                                                </div>
                                                <h6 class="mb-1">Bank BCA</h6>
                                                <p class="mb-1 text-primary fw-bold">123-456-7890</p>
                                                <small class="text-muted">Firezwir Percetakan</small>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-check border rounded p-3 h-100">
                                        <input class="form-check-input" type="radio" name="payment_method" 
                                               id="bni" value="BNI">
                                        <label class="form-check-label w-100" for="bni">
                                            <div class="text-center">
                                                <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                                    <i class="fas fa-university fa-lg"></i>
                                                </div>
                                                <h6 class="mb-1">Bank BNI</h6>
                                                <p class="mb-1 text-primary fw-bold">987-654-3210</p>
                                                <small class="text-muted">Firezwir Percetakan</small>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-check border rounded p-3 h-100">
                                        <input class="form-check-input" type="radio" name="payment_method" 
                                               id="mandiri" value="Mandiri">
                                        <label class="form-check-label w-100" for="mandiri">
                                            <div class="text-center">
                                                <div class="bg-warning text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                                    <i class="fas fa-university fa-lg"></i>
                                                </div>
                                                <h6 class="mb-1">Bank Mandiri</h6>
                                                <p class="mb-1 text-primary fw-bold">555-123-4567</p>
                                                <small class="text-muted">Firezwir Percetakan</small>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Upload Bukti Pembayaran -->
                        <div class="mt-4">
                            <label class="form-label fw-semibold mb-3">
                                <i class="fas fa-receipt me-1 text-primary"></i>Upload Bukti Pembayaran *
                            </label>
                            <div class="winter-upload-snow text-center py-4" id="paymentUploadArea">
                                <div class="winter-upload-content">
                                    <i class="fas fa-camera fa-3x text-primary mb-3"></i>
                                    <h6 class="mb-2">Upload Bukti Transfer</h6>
                                    <p class="text-muted mb-3">Format: JPG, PNG, PDF (Max. 5MB)</p>
                                    <p class="text-danger small mb-3">
                                        <i class="fas fa-exclamation-circle me-1"></i>Bukti pembayaran wajib diupload!
                                    </p>
                                    <input type="file" name="payment_proof" id="paymentProof" 
                                           class="d-none" accept=".jpg,.jpeg,.png,.pdf" required>
                                    <p class="text-muted small">Klik area ini atau drag & drop file</p>
                                </div>
                            </div>
                            <div id="paymentFilePreview" class="mt-3"></div>
                        </div>

                        <!-- Informasi Penting -->
                        <div class="alert alert-info mt-4">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-info-circle me-3 mt-1"></i>
                                <div>
                                    <h6 class="mb-2">Informasi Penting</h6>
                                    <ul class="mb-0">
                                        <li>Pesanan akan diproses setelah pembayaran dikonfirmasi</li>
                                        <li>Tim kami akan menghubungi Anda dalam 1x24 jam</li>
                                        <li>Pastikan file desain sudah sesuai sebelum upload</li>
                                        <li>Bukti transfer harus jelas terbaca</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Order Summary -->
        <div class="col-lg-4">
            <div class="sticky-top" style="top: 20px;">
                <div class="winter-card-frost mb-4">
                    <div class="winter-card-header-ice">
                        <h4 class="mb-0">
                            <i class="fas fa-clipboard-list me-2"></i>Ringkasan Pesanan
                        </h4>
                    </div>
                    <div class="p-4">
                        <!-- Order Items -->
                        <div class="mb-4">
                            <h6 class="fw-semibold mb-3 border-bottom pb-2">
                                <i class="fas fa-box me-2"></i>Items dalam Keranjang
                            </h6>
                            <?php foreach ($cart_items as $item): ?>
                                <div class="d-flex gap-3 mb-3">
                                    <div class="flex-shrink-0">
                                        <?php if ($item['image_path']): ?>
                                            <img src="/firezwirpercetakan/<?php echo $item['image_path']; ?>" 
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                 class="rounded" style="width: 60px; height: 60px; object-fit: cover;"
                                                 onerror="this.src='https://via.placeholder.com/60x60/e1f5fe/4a90e2?text=No+Image'">
                                        <?php else: ?>
                                            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                                <i class="fas fa-image text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                        <small class="text-muted d-block mb-2"><?php echo htmlspecialchars($item['category_name']); ?></small>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small>Qty: <?php echo $item['quantity']; ?></small>
                                            <span class="fw-semibold text-primary"><?php echo formatCurrency($item['price'] * $item['quantity']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Order Totals -->
                        <div class="mb-4">
                            <h6 class="fw-semibold mb-3 border-bottom pb-2">
                                <i class="fas fa-calculator me-2"></i>Rincian Harga
                            </h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <span class="fw-semibold"><?php echo formatCurrency($subtotal); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Biaya Admin:</span>
                                <span class="fw-semibold"><?php echo formatCurrency($admin_fee); ?></span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold">Total Pembayaran:</span>
                                <span class="fw-bold text-primary fs-5"><?php echo formatCurrency($total_amount); ?></span>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="winter-checkout-actions">
                            <button type="submit" form="checkoutForm" class="winter-btn winter-btn-primary w-100 mb-3">
                                <i class="fas fa-paper-plane me-2"></i>Proses Pesanan
                            </button>
                            <a href="/firezwirpercetakan/cart.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-arrow-left me-2"></i>Kembali ke Keranjang
                            </a>
                        </div>

                        <!-- Security Notice -->
                        <div class="alert alert-light mt-4">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-shield-alt text-success me-3 mt-1"></i>
                                <div>
                                    <small class="text-muted">
                                        <strong>Keamanan Terjamin:</strong> Data Anda aman dan terlindungi dengan enkripsi SSL.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Help -->
                <div class="winter-card-frost">
                    <div class="p-4 text-center">
                        <i class="fas fa-headset fa-3x text-primary mb-3"></i>
                        <h6 class="mb-2">Butuh Bantuan?</h6>
                        <p class="text-muted small mb-3">Tim support kami siap membantu 24/7</p>
                        <a href="https://wa.me/6281234567890" class="btn btn-success btn-sm" target="_blank">
                            <i class="fab fa-whatsapp me-2"></i>Chat via WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="winterLoading" class="winter-loading-overlay">
    <div class="text-center">
        <div class="d-flex justify-content-center mb-4">
            <div class="snowflake-spin" style="font-size: 2rem; animation: spin 2s linear infinite;">❄</div>
        </div>
        <h5 class="mb-2">Memproses Pesanan Anda</h5>
        <p class="text-muted">Harap tunggu sebentar...</p>
    </div>
</div>

<script src="/firezwirpercetakan/js/bootstrap.bundle.min.js"></script>
<script>
// File Upload Handling
document.addEventListener('DOMContentLoaded', function() {
    const designUploadArea = document.getElementById('designUploadArea');
    const designFilesInput = document.getElementById('designFiles');
    const designFileList = document.getElementById('designFileList');
    
    const paymentUploadArea = document.getElementById('paymentUploadArea');
    const paymentProofInput = document.getElementById('paymentProof');
    const paymentFilePreview = document.getElementById('paymentFilePreview');
    
    // Design Files Handling
    if (designUploadArea && designFilesInput) {
        designUploadArea.addEventListener('click', () => designFilesInput.click());
        
        designFilesInput.addEventListener('change', function(e) {
            handleDesignFiles(this.files);
        });
        
        designUploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            designUploadArea.style.borderColor = '#4a90e2';
            designUploadArea.style.backgroundColor = '#e3f2fd';
        });
        
        designUploadArea.addEventListener('dragleave', (e) => {
            designUploadArea.style.borderColor = '#c1e1f5';
            designUploadArea.style.backgroundColor = '#f8fafc';
        });
        
        designUploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            designUploadArea.style.borderColor = '#c1e1f5';
            designUploadArea.style.backgroundColor = '#f8fafc';
            
            const files = e.dataTransfer.files;
            designFilesInput.files = files;
            handleDesignFiles(files);
        });
    }
    
    // Payment Proof Handling
    if (paymentUploadArea && paymentProofInput) {
        paymentUploadArea.addEventListener('click', () => paymentProofInput.click());
        
        paymentProofInput.addEventListener('change', function(e) {
            if (this.files.length > 0) {
                handlePaymentProof(this.files[0]);
            }
        });
        
        paymentUploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            paymentUploadArea.style.borderColor = '#4a90e2';
            paymentUploadArea.style.backgroundColor = '#e3f2fd';
        });
        
        paymentUploadArea.addEventListener('dragleave', (e) => {
            paymentUploadArea.style.borderColor = '#c1e1f5';
            paymentUploadArea.style.backgroundColor = '#f8fafc';
        });
        
        paymentUploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            paymentUploadArea.style.borderColor = '#c1e1f5';
            paymentUploadArea.style.backgroundColor = '#f8fafc';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                paymentProofInput.files = files;
                handlePaymentProof(files[0]);
            }
        });
    }
    
    function handleDesignFiles(files) {
        designFileList.innerHTML = '';
        
        if (!files || files.length === 0) return;
        
        const container = document.createElement('div');
        
        Array.from(files).forEach((file, index) => {
            if (validateFile(file, ['jpg', 'jpeg', 'png', 'pdf', 'ai', 'psd', 'doc', 'docx'], 10)) {
                const fileItem = createFileItem(file, index);
                container.appendChild(fileItem);
            } else {
                showError(`File ${file.name} tidak valid (maks 10MB)`);
            }
        });
        
        designFileList.appendChild(container);
    }
    
    function handlePaymentProof(file) {
        if (!validateFile(file, ['jpg', 'jpeg', 'png', 'pdf'], 5)) {
            showError('File bukti pembayaran tidak valid (maks 5MB, format: JPG, PNG, PDF)');
            paymentProofInput.value = '';
            return;
        }
        
        const reader = new FileReader();
        
        reader.onload = function(e) {
            paymentFilePreview.innerHTML = `
                <div class="alert alert-light d-flex align-items-center">
                    <i class="fas ${getFileIcon(file.name)} me-3 fs-4"></i>
                    <div class="flex-grow-1">
                        <h6 class="mb-1">${file.name}</h6>
                        <small class="text-muted">${formatFileSize(file.size)}</small>
                    </div>
                    <button type="button" class="btn-close" onclick="removePaymentProof()"></button>
                </div>
            `;
        };
        
        reader.readAsDataURL(file);
    }
    
    window.removePaymentProof = function() {
        paymentProofInput.value = '';
        paymentFilePreview.innerHTML = '';
    };
    
    function createFileItem(file, index) {
        const div = document.createElement('div');
        div.className = 'alert alert-light d-flex align-items-center mb-2';
        div.innerHTML = `
            <i class="fas ${getFileIcon(file.name)} me-3 fs-4"></i>
            <div class="flex-grow-1">
                <h6 class="mb-1">${file.name}</h6>
                <small class="text-muted">${formatFileSize(file.size)}</small>
            </div>
            <button type="button" class="btn-close" onclick="removeFile(${index})"></button>
        `;
        return div;
    }
    
    window.removeFile = function(index) {
        const dt = new DataTransfer();
        const files = designFilesInput.files;
        
        for (let i = 0; i < files.length; i++) {
            if (i !== index) {
                dt.items.add(files[i]);
            }
        }
        
        designFilesInput.files = dt.files;
        handleDesignFiles(dt.files);
    };
    
    function validateFile(file, allowedExtensions, maxSizeMB) {
        const extension = file.name.split('.').pop().toLowerCase();
        const sizeValid = file.size <= maxSizeMB * 1024 * 1024;
        const typeValid = allowedExtensions.includes(extension);
        
        return sizeValid && typeValid;
    }
    
    function getFileIcon(filename) {
        const ext = filename.split('.').pop().toLowerCase();
        const icons = {
            'pdf': 'fa-file-pdf text-danger',
            'jpg': 'fa-file-image text-warning',
            'jpeg': 'fa-file-image text-warning',
            'png': 'fa-file-image text-warning',
            'ai': 'fa-file-alt text-primary',
            'psd': 'fa-file-image text-info',
            'doc': 'fa-file-word text-primary',
            'docx': 'fa-file-word text-primary'
        };
        return icons[ext] || 'fa-file text-muted';
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Form Validation
    const form = document.getElementById('checkoutForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            let isValid = true;
            
            // Validate required fields
            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('is-invalid');
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            // Validate payment method
            const paymentMethod = form.querySelector('input[name="payment_method"]:checked');
            if (!paymentMethod) {
                isValid = false;
                showError('Pilih metode pembayaran');
            }
            
            // Validate files
            const designFiles = designFilesInput.files;
            const paymentProof = paymentProofInput.files;
            
            if (designFiles.length === 0) {
                isValid = false;
                showError('Upload file desain');
            }
            
            if (paymentProof.length === 0) {
                isValid = false;
                showError('Upload bukti pembayaran');
            }
            
            if (isValid) {
                showLoading();
                setTimeout(() => form.submit(), 1500);
            }
        });
    }
    
    function showError(message) {
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-danger alert-dismissible fade show mb-3';
        alertDiv.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle me-3"></i>
                <div>${message}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        const container = document.querySelector('.winter-checkout-container');
        container.insertBefore(alertDiv, container.firstChild);
        
        setTimeout(() => {
            if (alertDiv.parentElement) {
                alertDiv.remove();
            }
        }, 5000);
    }
    
    function showLoading() {
        const loading = document.getElementById('winterLoading');
        if (loading) {
            loading.style.display = 'flex';
        }
    }
    
    // Phone number formatting
    const phoneInput = document.querySelector('input[name="customer_phone"]');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length > 4 && value.length <= 8) {
                value = value.replace(/(\d{4})(\d{1,4})/, '$1-$2');
            } else if (value.length > 8) {
                value = value.replace(/(\d{4})(\d{4})(\d{1,5})/, '$1-$2-$3');
            }
            
            e.target.value = value;
        });
    }
});

// Prevent leaving page with unsaved data
window.addEventListener('beforeunload', function(e) {
    const form = document.getElementById('checkoutForm');
    if (!form) return;
    
    const formData = new FormData(form);
    let hasData = false;
    
    for (let value of formData.values()) {
        if (value && (typeof value === 'string' ? value.trim() : true)) {
            hasData = true;
            break;
        }
    }
    
    if (hasData) {
        e.preventDefault();
        e.returnValue = 'Anda memiliki data yang belum tersimpan. Yakin ingin meninggalkan halaman?';
    }
});
</script>

<style>
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.snowflake-spin {
    animation: spin 2s linear infinite;
}

.form-check-input:checked + .form-check-label .form-check {
    border-color: #4a90e2;
    background-color: rgba(74, 144, 226, 0.05);
}
</style>
</body>
</html>
<?php 
require_once 'includes/footer.php'; 
ob_end_flush();
?>