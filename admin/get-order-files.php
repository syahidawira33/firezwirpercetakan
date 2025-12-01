<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isLoggedIn() || !isAdmin()) {
    die('Access denied');
}

// Helper function to get file path from mixed data
function getFilePath($file_data) {
    if (is_array($file_data)) {
        return $file_data['file_path'] ?? $file_data;
    }
    
    if (is_string($file_data) && !empty($file_data) && $file_data[0] == '[') {
        $decoded = json_decode($file_data, true);
        if (is_array($decoded) && !empty($decoded)) {
            return getFilePath($decoded[0]);
        }
    }
    
    return $file_data;
}

// Helper function to get multiple file paths
function getFilePaths($file_data) {
    $paths = [];
    
    if (is_array($file_data)) {
        foreach ($file_data as $file) {
            if (is_array($file)) {
                $paths[] = $file['file_path'] ?? $file;
            } else {
                $paths[] = $file;
            }
        }
    } elseif (is_string($file_data) && !empty($file_data) && $file_data[0] == '[') {
        $decoded = json_decode($file_data, true);
        if (is_array($decoded)) {
            return getFilePaths($decoded);
        }
    } elseif (is_string($file_data) && !empty($file_data)) {
        $paths[] = $file_data;
    }
    
    return $paths;
}

// Helper function to get file icons
function getFileIcon($ext) {
    $icons = [
        'pdf' => 'pdf text-danger',
        'doc' => 'word text-primary',
        'docx' => 'word text-primary',
        'xls' => 'excel text-success',
        'xlsx' => 'excel text-success',
        'jpg' => 'image text-info',
        'jpeg' => 'image text-info',
        'png' => 'image text-info',
        'gif' => 'image text-info',
        'ai' => 'image text-warning',
        'psd' => 'image text-warning'
    ];
    return $icons[strtolower($ext)] ?? 'file text-secondary';
}

$order_id = intval($_GET['id']);

// Get order details
$order_query = "SELECT * FROM orders WHERE id = ?";
$order_stmt = $conn->prepare($order_query);
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order = $order_stmt->get_result()->fetch_assoc();

// Get order items with design files
$items_query = "SELECT * FROM order_items WHERE order_id = ?";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$order_items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="winter-files-modal">
    <h6 class="mb-3">Order: #<?php echo $order['order_number']; ?></h6>
    
    <!-- Payment Proof -->
    <div class="winter-file-section mb-4">
        <h6 class="winter-section-title">
            <i class="fas fa-receipt me-2"></i>Bukti Pembayaran
        </h6>
        <?php 
        $payment_proof = $order['payment_proof'];
        $proof_path = getFilePath($payment_proof);
        
        if (!empty($proof_path) && is_string($proof_path)):
            $proof_ext = pathinfo($proof_path, PATHINFO_EXTENSION);
            $is_proof_image = in_array(strtolower($proof_ext), ['jpg', 'jpeg', 'png', 'gif']);
            ?>
            <div class="winter-file-preview-large">
                <?php if ($is_proof_image): ?>
                    <img src="/firezwirpercetakan/<?php echo $proof_path; ?>" 
                         alt="Payment Proof" class="img-fluid rounded">
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-file-pdf fa-4x text-danger mb-3"></i>
                        <p class="mb-2">File PDF</p>
                        <a href="/firezwirpercetakan/<?php echo $proof_path; ?>" 
                           target="_blank" class="winter-btn winter-btn-outline btn-sm">
                            <i class="fas fa-download me-1"></i>Download
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            <div class="mt-2">
                <a href="/firezwirpercetakan/<?php echo $proof_path; ?>" 
                   target="_blank" class="winter-btn winter-btn-primary btn-sm">
                    <i class="fas fa-external-link-alt me-1"></i>Buka File
                </a>
            </div>
        <?php else: ?>
            <p class="text-muted">Belum upload bukti pembayaran</p>
        <?php endif; ?>
    </div>

    <!-- Design Files -->
    <div class="winter-file-section">
        <h6 class="winter-section-title">
            <i class="fas fa-file-upload me-2"></i>File Desain
        </h6>
        <?php
        $has_design_files = false;
        foreach ($order_items as $item): 
            if (!empty($item['customer_file'])):
                $has_design_files = true;
                $file_paths = getFilePaths($item['customer_file']);
                
                if (!empty($file_paths)):
        ?>
                    <div class="winter-product-files mb-3">
                        <h6 class="winter-product-title"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                        <div class="row g-2">
                            <?php foreach ($file_paths as $file_path): 
                                if (is_string($file_path) && !empty($file_path)):
                                    $file_ext = pathinfo($file_path, PATHINFO_EXTENSION);
                                    $is_image = in_array(strtolower($file_ext), ['jpg', 'jpeg', 'png', 'gif']);
                            ?>
                                <div class="col-md-3 col-6">
                                    <div class="winter-file-card">
                                        <?php if ($is_image): ?>
                                            <a href="/firezwirpercetakan/<?php echo $file_path; ?>" 
                                               data-lightbox="design-modal-<?php echo $order_id; ?>" 
                                               data-title="<?php echo htmlspecialchars($item['product_name']); ?>">
                                                <img src="/firezwirpercetakan/<?php echo $file_path; ?>" 
                                                     alt="Design File" class="winter-file-card-img">
                                            </a>
                                        <?php else: ?>
                                            <div class="winter-file-card-icon">
                                                <i class="fas fa-file-<?php echo getFileIcon($file_ext); ?> fa-3x mb-2"></i>
                                                <small class="text-muted">.<?php echo $file_ext; ?></small>
                                            </div>
                                        <?php endif; ?>
                                        <div class="winter-file-card-actions">
                                            <a href="/firezwirpercetakan/<?php echo $file_path; ?>" 
                                               target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    </div>
        <?php
                endif;
            endif;
        endforeach;
        
        if (!$has_design_files): 
        ?>
            <p class="text-muted">Belum ada file desain yang diupload</p>
        <?php endif; ?>
    </div>
</div>