<?php
$page_title = "Pesanan Saya - Firezwir Percetakan";
$page_css = "orders-winter.css";
$page_js = "orders-winter.js";
require_once 'includes/config.php';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Get user orders - SESUAI STRUCTURE DATABASE
$query = "SELECT o.*, 
                 COUNT(oi.id) as item_count,
                 SUM(oi.quantity * oi.price) as total_amount
          FROM orders o 
          LEFT JOIN order_items oi ON o.id = oi.order_id 
          WHERE o.user_id = ? 
          GROUP BY o.id 
          ORDER BY o.created_at DESC 
          LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $user_id, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM orders WHERE user_id = ?";
$count_stmt = $conn->prepare($count_query);
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_orders = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_orders / $limit);

// Calculate order stats by status
$stats_query = "SELECT status, COUNT(*) as count FROM orders WHERE user_id = ? GROUP BY status";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$order_stats = [
    'pending' => 0,
    'confirmed' => 0,
    'processing' => 0,
    'completed' => 0,
    'cancelled' => 0
];
while ($stat = $stats_result->fetch_assoc()) {
    $order_stats[$stat['status']] = $stat['count'];
}
?>

<!-- Winter Page Header -->
<section class="page-header winter-orders-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1><i class="fas fa-shopping-bag me-3"></i>Pesanan Saya</h1>
                <p class="lead">Kelola dan lacak pesanan percetakan Anda</p>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="winter-stats-card">
                    <div class="winter-stat-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <h4><?php echo $total_orders; ?></h4>
                            <span>Total Pesanan</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container winter-orders-container py-5">
    <!-- Orders Filter -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="winter-filter-card">
                <div class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <div class="winter-search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" class="winter-search-input" placeholder="Cari pesanan...">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select class="winter-form-select" id="statusFilter">
                            <option value="">Semua Status</option>
                            <option value="pending">Menunggu</option>
                            <option value="confirmed">Dikonfirmasi</option>
                            <option value="processing">Diproses</option>
                            <option value="completed">Selesai</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <div class="winter-date-filter">
                            <input type="date" class="winter-form-control" id="dateFilter" placeholder="Filter tanggal">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Orders List -->
    <div class="row">
        <div class="col-12">
            <?php if (empty($orders)): ?>
                <div class="winter-empty-state">
                    <div class="winter-empty-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <h3>Belum Ada Pesanan</h3>
                    <p>Anda belum memiliki pesanan. Mulai berbelanja untuk melihat pesanan di sini.</p>
                    <a href="/firezwirpercetakan/products.php" class="winter-btn winter-btn-primary">
                        <i class="fas fa-shopping-cart me-2"></i>Jelajahi Produk
                    </a>
                </div>
            <?php else: ?>
                <div class="winter-orders-list">
                    <?php foreach ($orders as $order): ?>
                    <div class="winter-order-card" data-status="<?php echo $order['status']; ?>">
                        <div class="winter-order-header">
                            <div class="winter-order-info">
                                <h5 class="winter-order-number">
                                    <i class="fas fa-receipt me-2"></i>
                                    <?php echo $order['order_number']; ?>
                                </h5>
                                <span class="winter-order-date">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('d M Y', strtotime($order['created_at'])); ?>
                                </span>
                            </div>
                            <div class="winter-order-status">
                                <span class="winter-status-badge winter-status-<?php echo $order['status']; ?>">
                                    <?php
                                    $status_labels = [
                                        'pending' => 'Menunggu',
                                        'confirmed' => 'Dikonfirmasi',
                                        'processing' => 'Diproses',
                                        'completed' => 'Selesai',
                                        'cancelled' => 'Dibatalkan'
                                    ];
                                    echo $status_labels[$order['status']] ?? $order['status'];
                                    ?>
                                </span>
                                <span class="winter-payment-badge winter-payment-<?php echo $order['payment_status']; ?>">
                                    <?php
                                    $payment_labels = [
                                        'pending' => 'Belum Bayar',
                                        'paid' => 'Lunas',
                                        'failed' => 'Gagal',
                                        'refunded' => 'Dikembalikan'
                                    ];
                                    echo $payment_labels[$order['payment_status']] ?? $order['payment_status'];
                                    ?>
                                </span>
                            </div>
                        </div>

                        <div class="winter-order-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="winter-order-detail">
                                        <div class="winter-detail-item">
                                            <i class="fas fa-cube"></i>
                                            <div>
                                                <span class="winter-detail-label">Jumlah Item</span>
                                                <span class="winter-detail-value"><?php echo $order['item_count']; ?> item</span>
                                            </div>
                                        </div>
                                        <div class="winter-detail-item">
                                            <i class="fas fa-money-bill-wave"></i>
                                            <div>
                                                <span class="winter-detail-label">Total</span>
                                                <span class="winter-detail-value"><?php echo formatCurrency($order['total_amount']); ?></span>
                                            </div>
                                        </div>
                                        <?php if ($order['payment_method']): ?>
                                        <div class="winter-detail-item">
                                            <i class="fas fa-credit-card"></i>
                                            <div>
                                                <span class="winter-detail-label">Pembayaran</span>
                                                <span class="winter-detail-value"><?php echo ucfirst($order['payment_method']); ?></span>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="winter-order-actions">
                                        <a href="/firezwirpercetakan/order-detail.php?id=<?php echo $order['id']; ?>" 
                                           class="winter-btn winter-btn-outline">
                                            <i class="fas fa-eye me-2"></i>Detail
                                        </a>
                                        <?php if ($order['status'] === 'pending' && $order['payment_status'] === 'pending'): ?>
                                            <button class="winter-btn winter-btn-danger" 
                                                    onclick="cancelOrder(<?php echo $order['id']; ?>)">
                                                <i class="fas fa-times me-2"></i>Batalkan
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($order['status'] === 'completed'): ?>
                                            <button class="winter-btn winter-btn-success" onclick="downloadFiles(<?php echo $order['id']; ?>)">
                                                <i class="fas fa-download me-2"></i>Download
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($order['payment_status'] === 'pending'): ?>
                                            <button class="winter-btn winter-btn-primary" onclick="payOrder(<?php echo $order['id']; ?>)">
                                                <i class="fas fa-credit-card me-2"></i>Bayar
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="winter-order-footer">
                            <div class="winter-order-progress">
                                <div class="winter-progress-track">
                                    <div class="winter-progress-step <?php echo in_array($order['status'], ['pending', 'confirmed', 'processing', 'completed']) ? 'active' : ''; ?>">
                                        <i class="fas fa-shopping-cart"></i>
                                        <span>Pesanan</span>
                                    </div>
                                    <div class="winter-progress-step <?php echo in_array($order['status'], ['confirmed', 'processing', 'completed']) ? 'active' : ''; ?>">
                                        <i class="fas fa-cog"></i>
                                        <span>Diproses</span>
                                    </div>
                                    <div class="winter-progress-step <?php echo in_array($order['status'], ['processing', 'completed']) ? 'active' : ''; ?>">
                                        <i class="fas fa-print"></i>
                                        <span>Cetak</span>
                                    </div>
                                    <div class="winter-progress-step <?php echo $order['status'] === 'completed' ? 'active' : ''; ?>">
                                        <i class="fas fa-check"></i>
                                        <span>Selesai</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="row mt-5">
                    <div class="col-12">
                        <nav class="winter-pagination">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Winter Quick Stats -->
<section class="winter-stats-section">
    <div class="container">
        <div class="row">
            <div class="col-md-3 col-6">
                <div class="winter-stat-card">
                    <div class="winter-stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="winter-stat-info">
                        <h3><?php echo $order_stats['pending']; ?></h3>
                        <span>Menunggu</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="winter-stat-card">
                    <div class="winter-stat-icon processing">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div class="winter-stat-info">
                        <h3><?php echo $order_stats['processing']; ?></h3>
                        <span>Diproses</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="winter-stat-card">
                    <div class="winter-stat-icon completed">
                        <i class="fas fa-check"></i>
                    </div>
                    <div class="winter-stat-info">
                        <h3><?php echo $order_stats['completed']; ?></h3>
                        <span>Selesai</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="winter-stat-card">
                    <div class="winter-stat-icon total">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="winter-stat-info">
                        <h3><?php echo $total_orders; ?></h3>
                        <span>Total</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

<script>
function cancelOrder(orderId) {
    if (confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')) {
        // Show loading
        const button = event.target;
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Membatalkan...';
        button.disabled = true;

        // Simulate API call
        setTimeout(() => {
            alert('Pesanan berhasil dibatalkan');
            location.reload();
        }, 1500);
    }
}

function payOrder(orderId) {
    // Redirect to payment page
    window.location.href = '/firezwirpercetakan/payment.php?order_id=' + orderId;
}

function downloadFiles(orderId) {
    // Show loading
    const button = event.target;
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menyiapkan...';
    button.disabled = true;

    // Simulate download preparation
    setTimeout(() => {
        alert('File siap diunduh!');
        button.innerHTML = originalText;
        button.disabled = false;
        // In real implementation, this would trigger file download
    }, 2000);
}
</script>