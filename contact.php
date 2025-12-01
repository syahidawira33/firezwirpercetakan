<?php
// Start output buffering at the VERY BEGINNING
ob_start();

$page_title = "Kontak - Firezwir Percetakan";
$page_css = "contact-winter.css";
$page_js = "contact-winter.js";
require_once 'includes/config.php';
require_once 'includes/header.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userEmail = $isLoggedIn ? $_SESSION['user_email'] : '';

// Handle form submission only if logged in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isLoggedIn) {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $subject = sanitizeInput($_POST['subject']);
    $message = sanitizeInput($_POST['message']);
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (validateCSRFToken($csrf_token)) {
        if (!empty($name) && !empty($email) && !empty($subject) && !empty($message)) {
            try {
                // Cek apakah tabel memiliki kolom user_id
                $checkTable = $conn->query("DESCRIBE contact_messages");
                $hasUserId = false;
                while ($row = $checkTable->fetch_assoc()) {
                    if ($row['Field'] == 'user_id') {
                        $hasUserId = true;
                        break;
                    }
                }
                
                if ($hasUserId) {
                    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message, user_id) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssssi", $name, $email, $subject, $message, $_SESSION['user_id']);
                } else {
                    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssss", $name, $email, $subject, $message);
                }
                
                if ($stmt->execute()) {
                    $_SESSION['flash_message'] = "Pesan Anda berhasil dikirim. Kami akan membalasnya segera!";
                    $_SESSION['flash_type'] = "success";
                } else {
                    $_SESSION['flash_message'] = "Terjadi kesalahan. Silakan coba lagi.";
                    $_SESSION['flash_type'] = "danger";
                }
            } catch (Exception $e) {
                $_SESSION['flash_message'] = "Terjadi kesalahan sistem: " . $e->getMessage();
                $_SESSION['flash_type'] = "danger";
            }
        } else {
            $_SESSION['flash_message'] = "Harap isi semua field yang wajib diisi.";
            $_SESSION['flash_type'] = "danger";
        }
    } else {
        $_SESSION['flash_message'] = "Token keamanan tidak valid.";
        $_SESSION['flash_type'] = "danger";
    }
    
    // Clear output buffer before redirect
    ob_end_clean();
    header('Location: /firezwirpercetakan/contact.php');
    exit();
}
?>

<!-- Winter Contact Header -->
<section class="page-header">
    <div class="container">
        <h1>Hubungi Kami</h1>
        <p class="lead">Kami siap membantu kebutuhan percetakan Anda</p>
        <?php if ($isLoggedIn): ?>
            <div class="user-welcome">
                <i class="fas fa-user-check me-2"></i>
                Halo, <strong><?php echo htmlspecialchars($userName); ?></strong>! Anda sudah login dan dapat mengirim pesan.
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="container py-4">
    <!-- Flash Messages -->
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_type']; ?> alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['flash_message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
        <?php unset($_SESSION['flash_type']); ?>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-envelope me-2"></i>
                        <?php echo $isLoggedIn ? 'Kirim Pesan' : 'Login untuk Mengirim Pesan'; ?>
                    </h5>
                </div>
                <div class="card-body p-4">
                    <?php if ($isLoggedIn): ?>
                        <form method="POST" action="" id="contactForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Nama Lengkap *</label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo htmlspecialchars($userName); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($userEmail); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="subject" class="form-label">Subjek *</label>
                                <input type="text" class="form-control" id="subject" name="subject" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="message" class="form-label">Pesan *</label>
                                <textarea class="form-control" id="message" name="message" rows="6" 
                                          placeholder="Tulis pesan Anda di sini..." required></textarea>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="winter-btn winter-btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Kirim Pesan
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <div class="login-prompt-icon mb-4">
                                <i class="fas fa-lock fa-4x text-primary"></i>
                            </div>
                            <h4 class="text-primary mb-3">Login Diperlukan</h4>
                            <p class="text-muted mb-4">Anda perlu login terlebih dahulu untuk dapat mengirim pesan kepada kami.</p>
                            <div class="d-flex gap-3 justify-content-center flex-wrap">
                                <a href="auth/login.php?redirect=contact" class="winter-btn winter-btn-primary">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login Sekarang
                                </a>
                                <a href="auth/register.php" class="winter-btn winter-btn-outline">
                                    <i class="fas fa-user-plus me-2"></i>Daftar Akun
                                </a>
                            </div>
                            <div class="mt-4">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Dengan login, Anda dapat melacak pesan dan mendapatkan respon lebih cepat.
                                </small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Contact Information Cards -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Lokasi Kami</h5>
                </div>
                <div class="card-body">
                    <address class="mb-0">
                        <strong>Firezwir Percetakan</strong><br>
                        Jl. Percetakan No. 123<br>
                        Jakarta Selatan 12560<br>
                        Indonesia
                    </address>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Jam Operasional</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="d-flex justify-content-between">
                            <span>Senin - Jumat:</span>
                            <span>08:00 - 17:00</span>
                        </li>
                        <li class="d-flex justify-content-between">
                            <span>Sabtu:</span>
                            <span>09:00 - 15:00</span>
                        </li>
                        <li class="d-flex justify-content-between">
                            <span>Minggu:</span>
                            <span>Tutup</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-phone me-2"></i>Kontak</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-phone text-primary me-2"></i>
                            <a href="tel:+622112345678" class="text-decoration-none">(021) 1234-5678</a>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-envelope text-primary me-2"></i>
                            <a href="mailto:info@firezwir.com" class="text-decoration-none">info@firezwir.com</a>
                        </li>
                        <li class="mb-2">
                            <i class="fab fa-whatsapp text-success me-2"></i>
                            <a href="https://wa.me/6281234567890" class="text-decoration-none">0812-3456-7890</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Map Section -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="map-info text-center">
                        <i class="fas fa-map-marked-alt fa-3x text-primary mb-3"></i>
                        <h5>Peta Lokasi Firezwir Percetakan</h5>
                        <p class="text-muted mb-0">Jl. Percetakan No. 123, Jakarta Selatan 12560</p>
                        <a href="https://www.google.com/maps" target="_blank" class="btn btn-primary btn-map-action mt-3">
                            <i class="fas fa-external-link-alt me-2"></i>Buka di Google Maps
                        </a>
                    </div>
                    <div class="map-container">
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3965.207097788646!2d106.7345805!3d-6.3441676!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69ef77956ae9a9%3A0x68c63c11c8d2c0e9!2sUniversitas%20Pamulang!5e0!3m2!1sid!2sid!4v1690000000000!5m2!1sid!2sid" 
                            allowfullscreen="" 
                            loading="lazy" 
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once 'includes/footer.php'; 
// End output buffering and flush
ob_end_flush();
?>