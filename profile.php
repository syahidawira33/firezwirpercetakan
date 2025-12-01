<?php
$page_title = "Profil Saya - Firezwir Percetakan";
$page_css = "profile-winter.css";
$page_js = "profile-winter.js";
require_once 'includes/config.php';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get user data
$user_query = "SELECT * FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Get user stats
$stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
    SUM(total_amount) as total_spent
    FROM orders WHERE user_id = ?";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $full_name = sanitizeInput($_POST['full_name']);
        $phone = sanitizeInput($_POST['phone']);
        $address = sanitizeInput($_POST['address']);
        
        $update_query = "UPDATE users SET full_name = ?, phone = ?, address = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("sssi", $full_name, $phone, $address, $user_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['user_name'] = $full_name;
            $success = "Profil berhasil diperbarui!";
            // Refresh user data
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            $user = $user_result->fetch_assoc();
        } else {
            $error = "Gagal memperbarui profil. Silakan coba lagi.";
        }
    }
    
    elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "Harap isi semua field password.";
        } elseif (!verifyPassword($current_password, $user['password'])) {
            $error = "Password saat ini salah.";
        } elseif ($new_password !== $confirm_password) {
            $error = "Password baru tidak cocok.";
        } elseif (strlen($new_password) < 6) {
            $error = "Password baru minimal 6 karakter.";
        } else {
            $hashed_password = hashPassword($new_password);
            $update_query = "UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($update_stmt->execute()) {
                $success = "Password berhasil diubah!";
            } else {
                $error = "Gagal mengubah password. Silakan coba lagi.";
            }
        }
    }
}
?>

<!-- Winter Page Header -->
<section class="page-header winter-profile-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1><i class="fas fa-user-circle me-3"></i>Profil Saya</h1>
                <p class="lead">Kelola informasi profil dan akun Anda</p>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="winter-profile-avatar">
                    <div class="winter-avatar-circle">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="winter-online-status"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container winter-profile-container py-5">
    <!-- Flash Messages -->
    <?php if ($success): ?>
        <div class="winter-alert winter-alert-success">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="winter-alert winter-alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Sidebar Navigation -->
        <div class="col-lg-3 mb-4">
            <div class="winter-profile-sidebar">
                <div class="winter-sidebar-header">
                    <div class="winter-user-info">
                        <div class="winter-avatar-sm">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="winter-user-details">
                            <h6><?php echo htmlspecialchars($user['full_name']); ?></h6>
                            <span class="winter-user-role"><?php echo $user['role'] === 'admin' ? 'Administrator' : 'Customer'; ?></span>
                        </div>
                    </div>
                </div>
                
                <nav class="winter-sidebar-nav">
                    <a href="#profile" class="winter-nav-item active" data-tab="profile">
                        <i class="fas fa-user me-2"></i>Informasi Profil
                    </a>
                    <a href="#security" class="winter-nav-item" data-tab="security">
                        <i class="fas fa-lock me-2"></i>Keamanan
                    </a>
                    <a href="#stats" class="winter-nav-item" data-tab="stats">
                        <i class="fas fa-chart-bar me-2"></i>Statistik
                    </a>
                    <a href="/firezwirpercetakan/orders.php" class="winter-nav-item">
                        <i class="fas fa-shopping-bag me-2"></i>Pesanan Saya
                    </a>
                </nav>
                
                <div class="winter-sidebar-footer">
                    <div class="winter-member-since">
                        <i class="fas fa-calendar me-2"></i>
                        <span>Member sejak <?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <!-- Profile Information Tab -->
            <div class="winter-tab-content active" id="profile-tab">
                <div class="winter-profile-card">
                    <div class="winter-card-header">
                        <h4><i class="fas fa-user-edit me-2"></i>Informasi Profil</h4>
                        <p>Kelola informasi dasar akun Anda</p>
                    </div>
                    
                    <div class="winter-card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="winter-form-group">
                                        <label class="winter-form-label">
                                            <i class="fas fa-id-card"></i>Nama Lengkap
                                        </label>
                                        <input type="text" class="winter-form-control" name="full_name" 
                                               value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="winter-form-group">
                                        <label class="winter-form-label">
                                            <i class="fas fa-envelope"></i>Email
                                        </label>
                                        <input type="email" class="winter-form-control" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                        <small class="winter-form-text">Email tidak dapat diubah</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="winter-form-group">
                                        <label class="winter-form-label">
                                            <i class="fas fa-phone"></i>Nomor Telepon
                                        </label>
                                        <input type="tel" class="winter-form-control" name="phone" 
                                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="winter-form-group">
                                        <label class="winter-form-label">
                                            <i class="fas fa-user-tag"></i>Username
                                        </label>
                                        <input type="text" class="winter-form-control" 
                                               value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="winter-form-group">
                                <label class="winter-form-label">
                                    <i class="fas fa-map-marker-alt"></i>Alamat
                                </label>
                                <textarea class="winter-form-control" name="address" rows="3" 
                                          placeholder="Masukkan alamat lengkap Anda"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="winter-form-actions">
                                <button type="submit" class="winter-btn winter-btn-primary">
                                    <i class="fas fa-save me-2"></i>Simpan Perubahan
                                </button>
                                <button type="reset" class="winter-btn winter-btn-outline">
                                    <i class="fas fa-undo me-2"></i>Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Security Tab -->
            <div class="winter-tab-content" id="security-tab">
                <div class="winter-profile-card">
                    <div class="winter-card-header">
                        <h4><i class="fas fa-shield-alt me-2"></i>Keamanan Akun</h4>
                        <p>Ubah password dan kelola keamanan akun</p>
                    </div>
                    
                    <div class="winter-card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="winter-form-group">
                                <label class="winter-form-label">
                                    <i class="fas fa-lock"></i>Password Saat Ini
                                </label>
                                <div class="winter-password-input">
                                    <input type="password" class="winter-form-control" name="current_password" 
                                           placeholder="Masukkan password saat ini" required>
                                    <button type="button" class="winter-password-toggle">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="winter-form-group">
                                <label class="winter-form-label">
                                    <i class="fas fa-key"></i>Password Baru
                                </label>
                                <div class="winter-password-input">
                                    <input type="password" class="winter-form-control" name="new_password" 
                                           placeholder="Masukkan password baru" required>
                                    <button type="button" class="winter-password-toggle">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="winter-password-strength">
                                    <div class="winter-strength-bar">
                                        <div class="winter-strength-fill" data-strength="0"></div>
                                    </div>
                                    <span class="winter-strength-text">Kekuatan password</span>
                                </div>
                            </div>
                            
                            <div class="winter-form-group">
                                <label class="winter-form-label">
                                    <i class="fas fa-key"></i>Konfirmasi Password Baru
                                </label>
                                <div class="winter-password-input">
                                    <input type="password" class="winter-form-control" name="confirm_password" 
                                           placeholder="Konfirmasi password baru" required>
                                    <button type="button" class="winter-password-toggle">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="winter-security-tips">
                                <h6><i class="fas fa-lightbulb me-2"></i>Tips Password Aman:</h6>
                                <ul>
                                    <li>Gunakan minimal 6 karakter</li>
                                    <li>Kombinasikan huruf, angka, dan simbol</li>
                                    <li>Hindari menggunakan informasi pribadi</li>
                                    <li>Jangan gunakan password yang sama untuk akun lain</li>
                                </ul>
                            </div>
                            
                            <div class="winter-form-actions">
                                <button type="submit" class="winter-btn winter-btn-primary">
                                    <i class="fas fa-key me-2"></i>Ubah Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Statistics Tab -->
            <div class="winter-tab-content" id="stats-tab">
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="winter-stat-card">
                            <div class="winter-stat-icon primary">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <div class="winter-stat-info">
                                <h3><?php echo $stats['total_orders'] ?? 0; ?></h3>
                                <span>Total Pesanan</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="winter-stat-card">
                            <div class="winter-stat-icon success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="winter-stat-info">
                                <h3><?php echo $stats['completed_orders'] ?? 0; ?></h3>
                                <span>Pesanan Selesai</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="winter-stat-card">
                            <div class="winter-stat-icon warning">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div class="winter-stat-info">
                                <h3><?php echo $stats['processing_orders'] ?? 0; ?></h3>
                                <span>Sedang Diproses</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="winter-profile-card">
                    <div class="winter-card-header">
                        <h4><i class="fas fa-chart-line me-2"></i>Aktivitas Terbaru</h4>
                        <p>Riwayat dan statistik akun Anda</p>
                    </div>
                    
                    <div class="winter-card-body">
                        <div class="winter-activity-list">
                            <div class="winter-activity-item">
                                <div class="winter-activity-icon">
                                    <i class="fas fa-user-clock"></i>
                                </div>
                                <div class="winter-activity-content">
                                    <h6>Login Terakhir</h6>
                                    <p><?php echo $user['last_login'] ? date('d M Y H:i', strtotime($user['last_login'])) : 'Belum pernah login'; ?></p>
                                </div>
                            </div>
                            
                            <div class="winter-activity-item">
                                <div class="winter-activity-icon">
                                    <i class="fas fa-calendar-plus"></i>
                                </div>
                                <div class="winter-activity-content">
                                    <h6>Akun Dibuat</h6>
                                    <p><?php echo date('d M Y', strtotime($user['created_at'])); ?></p>
                                </div>
                            </div>
                            
                            <div class="winter-activity-item">
                                <div class="winter-activity-icon">
                                    <i class="fas fa-sync-alt"></i>
                                </div>
                                <div class="winter-activity-content">
                                    <h6>Terakhir Diupdate</h6>
                                    <p><?php echo date('d M Y H:i', strtotime($user['updated_at'])); ?></p>
                                </div>
                            </div>
                            
                            <?php if ($stats['total_spent']): ?>
                            <div class="winter-activity-item">
                                <div class="winter-activity-icon">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <div class="winter-activity-content">
                                    <h6>Total Pengeluaran</h6>
                                    <p><?php echo formatCurrency($stats['total_spent']); ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="winter-account-actions">
                            <h6>Actions</h6>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <a href="/firezwirpercetakan/orders.php" class="winter-btn winter-btn-outline w-100">
                                        <i class="fas fa-history me-2"></i>Lihat Riwayat Pesanan
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <button class="winter-btn winter-btn-outline w-100" onclick="exportData()">
                                        <i class="fas fa-download me-2"></i>Export Data
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
function exportData() {
    // Show loading
    const button = event.target;
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menyiapkan...';
    button.disabled = true;

    // Simulate export process
    setTimeout(() => {
        alert('Data berhasil diexport!');
        button.innerHTML = originalText;
        button.disabled = false;
        // In real implementation, this would trigger file download
    }, 2000);
}
</script>