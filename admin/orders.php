<?php
$page_title = "Kelola Pesanan - Admin Panel";
$page_css = "admin-orders-winter.css";
$page_js = "admin-orders-winter.js";
require_once '../includes/config.php';
require_once '../includes/header.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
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
        'pdf' => 'pdf',
        'doc' => 'word',
        'docx' => 'word',
        'xls' => 'excel',
        'xlsx' => 'excel',
        'jpg' => 'image',
        'jpeg' => 'image',
        'png' => 'image',
        'gif' => 'image',
        'ai' => 'image',
        'psd' => 'image'
    ];
    return $icons[strtolower($ext)] ?? 'file';
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_status':
                updateOrderStatus();
                break;
            case 'update_payment_status':
                updatePaymentStatus();
                break;
            case 'delete_order':
                deleteOrder();
                break;
        }
    }
}

// Function to update order status
function updateOrderStatus() {
    global $conn;
    
    $order_id = intval($_POST['order_id']);
    $status = $_POST['status'];
    
    $query = "UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $status, $order_id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Status pesanan berhasil diupdate!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: orders.php');
    exit();
}

// Function to update payment status
function updatePaymentStatus() {
    global $conn;
    
    $order_id = intval($_POST['order_id']);
    $payment_status = $_POST['payment_status'];
    
    $paid_at = $payment_status === 'paid' ? 'CURRENT_TIMESTAMP' : 'NULL';
    
    $query = "UPDATE orders SET payment_status = ?, paid_at = $paid_at, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $payment_status, $order_id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Status pembayaran berhasil diupdate!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: orders.php');
    exit();
}

// Function to delete order
function deleteOrder() {
    global $conn;
    
    $order_id = intval($_POST['order_id']);
    
    $query = "DELETE FROM orders WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $order_id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Pesanan berhasil dihapus!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: orders.php');
    exit();
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$payment_filter = $_GET['payment_status'] ?? '';
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query for orders
$query = "SELECT o.*, u.username, u.full_name, u.email as user_email,
          COUNT(oi.id) as item_count,
          SUM(oi.quantity) as total_quantity
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          LEFT JOIN order_items oi ON o.id = oi.order_id 
          WHERE 1=1";

$count_query = "SELECT COUNT(DISTINCT o.id) as total FROM orders o WHERE 1=1";
$params = [];
$types = '';

// Apply filters
if (!empty($status_filter)) {
    $query .= " AND o.status = ?";
    $count_query .= " AND o.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($payment_filter)) {
    $query .= " AND o.payment_status = ?";
    $count_query .= " AND o.payment_status = ?";
    $params[] = $payment_filter;
    $types .= 's';
}

if (!empty($search)) {
    $query .= " AND (o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ?)";
    $count_query .= " AND (o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

if (!empty($date_from)) {
    $query .= " AND DATE(o.created_at) >= ?";
    $count_query .= " AND DATE(o.created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $query .= " AND DATE(o.created_at) <= ?";
    $count_query .= " AND DATE(o.created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

$query .= " GROUP BY o.id ORDER BY o.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Get orders
$stmt = $conn->prepare($query);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

// Get total count for pagination
$count_stmt = $conn->prepare($count_query);
if (!empty($types)) {
    $count_params = array_slice($params, 0, count($params) - 2);
    $count_types = substr($types, 0, -2);
    if (!empty($count_types)) {
        $count_stmt->bind_param($count_types, ...$count_params);
    }
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_orders = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_orders / $limit);

// Get order statistics
$stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_orders,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as total_revenue
    FROM orders";
$stats_result = $conn->query($stats_query);
$order_stats = $stats_result->fetch_assoc();
?>

<!-- Winter Admin Header -->
<section class="page-header winter-admin-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1><i class="fas fa-shopping-bag me-3"></i>Kelola Pesanan</h1>
                <p class="lead">Manage semua pesanan dan status pengiriman</p>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="winter-admin-actions">
                    <button class="winter-btn winter-btn-outline me-2" data-bs-toggle="modal" data-bs-target="#exportModal">
                        <i class="fas fa-download me-2"></i>Export
                    </button>
                    <button class="winter-btn winter-btn-primary" data-bs-toggle="modal" data-bs-target="#filterModal">
                        <i class="fas fa-filter me-2"></i>Filter
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container winter-admin-orders py-4">
    <!-- Flash Messages -->
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['flash_type']; ?> alert-dismissible fade show winter-alert" role="alert">
            <i class="fas fa-<?php echo $_SESSION['flash_type'] === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
            <?php echo $_SESSION['flash_message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <!-- Order Statistics -->
    <div class="row mb-5">
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card primary">
                <div class="winter-stat-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $order_stats['total_orders']; ?></h3>
                    <span>Total Pesanan</span>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card warning">
                <div class="winter-stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $order_stats['pending_orders']; ?></h3>
                    <span>Menunggu</span>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card info">
                <div class="winter-stat-icon">
                    <i class="fas fa-cog"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $order_stats['processing_orders']; ?></h3>
                    <span>Diproses</span>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card success">
                <div class="winter-stat-icon">
                    <i class="fas fa-check"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $order_stats['completed_orders']; ?></h3>
                    <span>Selesai</span>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card secondary">
                <div class="winter-stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $order_stats['confirmed_orders']; ?></h3>
                    <span>Dikonfirmasi</span>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card revenue">
                <div class="winter-stat-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo formatCurrency($order_stats['total_revenue'] ?? 0); ?></h3>
                    <span>Total Revenue</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="row">
        <div class="col-12">
            <div class="winter-table-card">
                <div class="winter-card-header">
                    <h5><i class="fas fa-list me-2"></i>Daftar Pesanan</h5>
                    <div class="winter-table-actions">
                        <div class="input-group winter-search-group">
                            <input type="text" id="searchInput" class="form-control winter-search-input" 
                                   placeholder="Cari pesanan..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="winter-btn winter-btn-outline" type="button" onclick="performSearch()">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        <span class="badge bg-primary">Total: <?php echo $total_orders; ?> pesanan</span>
                    </div>
                </div>
                <div class="winter-card-body">
                    <!-- Active Filters -->
                    <?php if ($status_filter || $payment_filter || $search || $date_from || $date_to): ?>
                    <div class="winter-active-filters mb-3">
                        <small class="text-muted me-2">Filter aktif:</small>
                        <?php if ($status_filter): ?>
                            <span class="badge bg-info me-1">
                                Status: <?php echo ucfirst($status_filter); ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['status' => ''])); ?>" class="text-white ms-1">×</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($payment_filter): ?>
                            <span class="badge bg-info me-1">
                                Pembayaran: <?php echo ucfirst($payment_filter); ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['payment_status' => ''])); ?>" class="text-white ms-1">×</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($search): ?>
                            <span class="badge bg-info me-1">
                                Pencarian: <?php echo htmlspecialchars($search); ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="text-white ms-1">×</a>
                            </span>
                        <?php endif; ?>
                        <a href="orders.php" class="btn btn-sm btn-outline-secondary">Clear All</a>
                    </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table winter-table" id="ordersTable">
                            <thead>
                                <tr>
                                    <th width="120">Order ID</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>File Desain</th>
                                    <th>Bukti Bayar</th>
                                    <th>Status</th>
                                    <th>Pembayaran</th>
                                    <th>Tanggal</th>
                                    <th width="180">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($orders)): ?>
                                    <tr>
                                        <td colspan="10" class="text-center py-4">
                                            <i class="fas fa-shopping-bag fa-3x mb-3 text-muted"></i>
                                            <p class="text-muted mb-0">Belum ada pesanan</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($orders as $order): 
                                        // Get order items with design files
                                        $items_query = "SELECT * FROM order_items WHERE order_id = ?";
                                        $items_stmt = $conn->prepare($items_query);
                                        $items_stmt->bind_param("i", $order['id']);
                                        $items_stmt->execute();
                                        $order_items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="winter-order-id">
                                                <strong>#<?php echo $order['order_number']; ?></strong>
                                                <small class="text-muted d-block"><?php echo $order['order_code']; ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="winter-customer-info">
                                                <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($order['customer_email']); ?></small>
                                                <?php if ($order['customer_phone']): ?>
                                                    <small class="text-muted"><?php echo htmlspecialchars($order['customer_phone']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="winter-order-items">
                                                <span class="winter-item-count"><?php echo $order['item_count']; ?> items</span>
                                                <small class="text-muted d-block"><?php echo $order['total_quantity']; ?> pcs</small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="winter-order-amount"><?php echo formatCurrency($order['total_amount']); ?></span>
                                        </td>
                                        <td>
                                            <div class="winter-files-preview">
                                                <?php 
                                                $has_design_files = false;
                                                foreach ($order_items as $item):
                                                    if (!empty($item['customer_file'])):
                                                        $has_design_files = true;
                                                        $file_paths = getFilePaths($item['customer_file']);
                                                        
                                                        foreach ($file_paths as $file_path):
                                                            if (is_string($file_path) && !empty($file_path)):
                                                                $file_ext = pathinfo($file_path, PATHINFO_EXTENSION);
                                                                $is_image = in_array(strtolower($file_ext), ['jpg', 'jpeg', 'png', 'gif']);
                                                                ?>
                                                                <div class="winter-file-item">
                                                                    <?php if ($is_image): ?>
                                                                        <a href="/firezwirpercetakan/<?php echo $file_path; ?>" 
                                                                           data-lightbox="design-<?php echo $order['id']; ?>" 
                                                                           data-title="File Desain - <?php echo htmlspecialchars($item['product_name']); ?>">
                                                                            <img src="/firezwirpercetakan/<?php echo $file_path; ?>" 
                                                                                 alt="Design File" class="winter-file-thumb">
                                                                        </a>
                                                                    <?php else: ?>
                                                                        <a href="/firezwirpercetakan/<?php echo $file_path; ?>" 
                                                                           target="_blank" class="winter-file-icon">
                                                                            <i class="fas fa-file-<?php echo getFileIcon($file_ext); ?> fa-2x"></i>
                                                                        </a>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <?php
                                                            endif;
                                                        endforeach;
                                                    endif;
                                                endforeach;
                                                
                                                if (!$has_design_files): ?>
                                                    <span class="text-muted small">No files</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="winter-payment-proof">
                                                <?php 
                                                $payment_proof = $order['payment_proof'];
                                                $proof_path = getFilePath($payment_proof);
                                                
                                                if (!empty($proof_path) && is_string($proof_path)):
                                                    $proof_ext = pathinfo($proof_path, PATHINFO_EXTENSION);
                                                    $is_proof_image = in_array(strtolower($proof_ext), ['jpg', 'jpeg', 'png', 'gif']);
                                                    ?>
                                                    <?php if ($is_proof_image): ?>
                                                        <a href="/firezwirpercetakan/<?php echo $proof_path; ?>" 
                                                           data-lightbox="payment-<?php echo $order['id']; ?>" 
                                                           data-title="Bukti Pembayaran - <?php echo $order['order_number']; ?>">
                                                            <img src="/firezwirpercetakan/<?php echo $proof_path; ?>" 
                                                                 alt="Payment Proof" class="winter-payment-thumb">
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="/firezwirpercetakan/<?php echo $proof_path; ?>" 
                                                           target="_blank" class="winter-file-icon">
                                                            <i class="fas fa-file-pdf fa-2x text-danger"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted small">No proof</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <select name="status" class="winter-status-select winter-status-<?php echo $order['status']; ?>" 
                                                        onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                                                    <option value="confirmed" <?php echo $order['status'] === 'confirmed' ? 'selected' : ''; ?>>Dikonfirmasi</option>
                                                    <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Diproses</option>
                                                    <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Selesai</option>
                                                    <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="update_payment_status">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <select name="payment_status" class="winter-payment-select winter-payment-<?php echo $order['payment_status']; ?>" 
                                                        onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $order['payment_status'] === 'pending' ? 'selected' : ''; ?>>Belum Bayar</option>
                                                    <option value="paid" <?php echo $order['payment_status'] === 'paid' ? 'selected' : ''; ?>>Lunas</option>
                                                    <option value="failed" <?php echo $order['payment_status'] === 'failed' ? 'selected' : ''; ?>>Gagal</option>
                                                    <option value="refunded" <?php echo $order['payment_status'] === 'refunded' ? 'selected' : ''; ?>>Dikembalikan</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="winter-order-date">
                                                <small class="d-block"><?php echo date('d M Y', strtotime($order['created_at'])); ?></small>
                                                <small class="text-muted"><?php echo date('H:i', strtotime($order['created_at'])); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="winter-action-buttons">
                                                <a href="order-detail.php?id=<?php echo $order['id']; ?>" 
                                                   class="winter-btn winter-btn-outline btn-sm"
                                                   data-bs-toggle="tooltip" title="Detail Pesanan">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button type="button" class="winter-btn winter-btn-info btn-sm"
                                                        data-bs-toggle="tooltip" title="Lihat File"
                                                        onclick="showFilesModal(<?php echo $order['id']; ?>)">
                                                    <i class="fas fa-folder-open"></i>
                                                </button>
                                                <a href="#" class="winter-btn winter-btn-secondary btn-sm"
                                                   data-bs-toggle="tooltip" title="Print Invoice"
                                                   onclick="printInvoice(<?php echo $order['id']; ?>)">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pesanan ini?')">
                                                    <input type="hidden" name="action" value="delete_order">
                                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                    <button type="submit" class="winter-btn winter-btn-danger btn-sm"
                                                            data-bs-toggle="tooltip" title="Hapus Pesanan">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav class="winter-pagination mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Files Modal -->
<div class="modal fade winter-modal" id="filesModal" tabindex="-1" aria-labelledby="filesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="filesModalLabel">
                    <i class="fas fa-files me-2"></i>File Pesanan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="filesModalBody">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<!-- Filter Modal -->
<div class="modal fade winter-modal" id="filterModal" tabindex="-1" aria-labelledby="filterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="filterModalLabel">
                    <i class="fas fa-filter me-2"></i>Filter Pesanan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="GET" action="">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="winter-form-label">Status Pesanan</label>
                            <select name="status" class="winter-form-control">
                                <option value="">Semua Status</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                                <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Dikonfirmasi</option>
                                <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Diproses</option>
                                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Selesai</option>
                                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="winter-form-label">Status Pembayaran</label>
                            <select name="payment_status" class="winter-form-control">
                                <option value="">Semua Status</option>
                                <option value="pending" <?php echo $payment_filter === 'pending' ? 'selected' : ''; ?>>Belum Bayar</option>
                                <option value="paid" <?php echo $payment_filter === 'paid' ? 'selected' : ''; ?>>Lunas</option>
                                <option value="failed" <?php echo $payment_filter === 'failed' ? 'selected' : ''; ?>>Gagal</option>
                                <option value="refunded" <?php echo $payment_filter === 'refunded' ? 'selected' : ''; ?>>Dikembalikan</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="winter-form-label">Pencarian</label>
                            <input type="text" name="search" class="winter-form-control" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Cari berdasarkan order ID, nama, atau email...">
                        </div>
                        <div class="col-md-6">
                            <label class="winter-form-label">Dari Tanggal</label>
                            <input type="date" name="date_from" class="winter-form-control" 
                                   value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="winter-form-label">Sampai Tanggal</label>
                            <input type="date" name="date_to" class="winter-form-control" 
                                   value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="winter-btn winter-btn-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="winter-btn winter-btn-primary">
                        <i class="fas fa-filter me-2"></i>Terapkan Filter
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div class="modal fade winter-modal" id="exportModal" tabindex="-1" aria-labelledby="exportModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exportModalLabel">
                    <i class="fas fa-download me-2"></i>Export Data
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Pilih format export:</p>
                <div class="row g-3">
                    <div class="col-6">
                        <button class="winter-btn winter-btn-outline w-100" onclick="exportData('pdf')">
                            <i class="fas fa-file-pdf me-2"></i>PDF
                        </button>
                    </div>
                    <div class="col-6">
                        <button class="winter-btn winter-btn-outline w-100" onclick="exportData('excel')">
                            <i class="fas fa-file-excel me-2"></i>Excel
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
// Function to print invoice
function printInvoice(orderId) {
    window.open(`order-invoice.php?id=${orderId}`, '_blank');
}

// Function to export data
function exportData(format) {
    const params = new URLSearchParams(window.location.search);
    params.set('export', format);
    window.location.href = `export-orders.php?${params.toString()}`;
}

// Function to show files modal
function showFilesModal(orderId) {
    fetch(`get-order-files.php?id=${orderId}`)
        .then(response => response.text())
        .then(data => {
            document.getElementById('filesModalBody').innerHTML = data;
            const filesModal = new bootstrap.Modal(document.getElementById('filesModal'));
            filesModal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('filesModalBody').innerHTML = '<p>Error loading files.</p>';
        });
}

// Function to perform search
function performSearch() {
    const searchValue = document.getElementById('searchInput').value;
    const url = new URL(window.location.href);
    url.searchParams.set('search', searchValue);
    url.searchParams.delete('page'); // Reset to page 1 when searching
    window.location.href = url.toString();
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize lightbox
    if (typeof lightbox !== 'undefined') {
        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true,
            'imageFadeDuration': 300
        });
    }

    // Enter key for search
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            performSearch();
        }
    });
});

// Real-time updates
function checkNewOrders() {
    fetch('../api/check_new_orders.php')
        .then(response => response.json())
        .then(data => {
            if (data.new_orders > 0) {
                showNewOrderNotification(data.new_orders);
            }
        })
        .catch(error => console.error('Error checking new orders:', error));
}

function showNewOrderNotification(count) {
    const notification = document.createElement('div');
    notification.className = 'winter-notification winter-notification-info';
    notification.innerHTML = `
        <div class="winter-notification-content">
            <i class="fas fa-bell"></i>
            <span>${count} pesanan baru!</span>
            <button class="winter-notification-close" onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Check for new orders every 30 seconds
setInterval(checkNewOrders, 30000);
</script>