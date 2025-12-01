<?php
$page_title = "Admin Dashboard - Firezwir Percetakan";
$page_css = "admin-dashboard-winter.css";
$page_js = "admin-dashboard-winter.js";
require_once '../includes/config.php';
require_once '../includes/header.php';

// Check if user is admin - PERBAIKI INI
if (!isLoggedIn() || !isAdmin()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}


// Get dashboard statistics
$stats = [];
$queries = [
    'total_orders' => "SELECT COUNT(*) as count FROM orders",
    'pending_orders' => "SELECT COUNT(*) as count FROM orders WHERE status = 'pending'",
    'total_products' => "SELECT COUNT(*) as count FROM products WHERE is_active = 1",
    'total_customers' => "SELECT COUNT(*) as count FROM users WHERE role = 'customer' AND is_active = 1",
    'total_revenue' => "SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE payment_status = 'paid'",
    'unread_messages' => "SELECT COUNT(*) as count FROM contact_messages WHERE is_read = 0"
];

foreach ($queries as $key => $query) {
    $result = $conn->query($query);
    $stats[$key] = $result->fetch_assoc();
}

// Get recent orders
$recent_orders_query = "SELECT o.*, u.full_name, u.email 
                       FROM orders o 
                       LEFT JOIN users u ON o.user_id = u.id 
                       ORDER BY o.created_at DESC 
                       LIMIT 5";
$recent_orders_result = $conn->query($recent_orders_query);
$recent_orders = [];
while ($row = $recent_orders_result->fetch_assoc()) {
    $recent_orders[] = $row;
}

// Get popular products
$popular_products_query = "SELECT p.*, c.name as category_name,
                          (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id = p.id) as order_count
                          FROM products p 
                          LEFT JOIN categories c ON p.category_id = c.id 
                          WHERE p.is_active = 1
                          ORDER BY order_count DESC 
                          LIMIT 5";
$popular_products_result = $conn->query($popular_products_query);
$popular_products = [];
while ($row = $popular_products_result->fetch_assoc()) {
    $popular_products[] = $row;
}

// Get order status distribution
$status_distribution_query = "SELECT status, COUNT(*) as count 
                             FROM orders 
                             GROUP BY status";
$status_result = $conn->query($status_distribution_query);
$status_distribution = [];
while ($row = $status_result->fetch_assoc()) {
    $status_distribution[$row['status']] = $row['count'];
}

// Get monthly revenue (last 6 months)
$revenue_query = "SELECT 
    DATE_FORMAT(created_at, '%Y-%m') as month,
    COALESCE(SUM(total_amount), 0) as revenue
    FROM orders 
    WHERE payment_status = 'paid' 
    AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC 
    LIMIT 6";
$revenue_result = $conn->query($revenue_query);
$monthly_revenue = [];
while ($row = $revenue_result->fetch_assoc()) {
    $monthly_revenue[] = $row;
}
$monthly_revenue = array_reverse($monthly_revenue); // Reverse to show chronological order
?>

<!-- Winter Admin Header -->
<section class="page-header winter-admin-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1><i class="fas fa-tachometer-alt me-3"></i>Admin Dashboard</h1>
                <p class="lead">Selamat datang di panel administrasi Firezwir Percetakan</p>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="winter-admin-welcome">
                    <i class="fas fa-user-shield me-2"></i>
                    <span>Halo, <?php echo $_SESSION['full_name'] ?? 'Admin'; ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container winter-admin-dashboard py-4">
    <!-- Quick Stats -->
    <div class="row mb-5">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="winter-stat-card primary">
                <div class="winter-stat-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $stats['total_orders']['count']; ?></h3>
                    <span>Total Pesanan</span>
                </div>
                <div class="winter-stat-trend">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="winter-stat-card success">
                <div class="winter-stat-icon">
                    <i class="fas fa-cube"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $stats['total_products']['count']; ?></h3>
                    <span>Total Produk</span>
                </div>
                <div class="winter-stat-trend">
                    <i class="fas fa-box-open"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="winter-stat-card warning">
                <div class="winter-stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $stats['total_customers']['count']; ?></h3>
                    <span>Total Pelanggan</span>
                </div>
                <div class="winter-stat-trend">
                    <i class="fas fa-user-plus"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="winter-stat-card danger">
                <div class="winter-stat-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $stats['unread_messages']['count']; ?></h3>
                    <span>Pesan Baru</span>
                </div>
                <div class="winter-stat-trend">
                    <i class="fas fa-comment"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue and Charts -->
    <div class="row mb-5">
        <div class="col-lg-8 mb-4">
            <div class="winter-chart-card">
                <div class="winter-card-header">
                    <h5><i class="fas fa-chart-line me-2"></i>Pendapatan 6 Bulan Terakhir</h5>
                </div>
                <div class="winter-card-body">
                    <div class="winter-revenue-chart">
                        <canvas id="revenueChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 mb-4">
            <div class="winter-chart-card">
                <div class="winter-card-header">
                    <h5><i class="fas fa-chart-pie me-2"></i>Status Pesanan</h5>
                </div>
                <div class="winter-card-body">
                    <div class="winter-pie-chart">
                        <canvas id="orderStatusChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders and Popular Products -->
    <div class="row">
        <!-- Recent Orders -->
        <div class="col-lg-8 mb-4">
            <div class="winter-table-card">
                <div class="winter-card-header">
                    <h5><i class="fas fa-clock me-2"></i>Pesanan Terbaru</h5>
                    <a href="orders.php" class="winter-btn winter-btn-outline btn-sm">
                        Lihat Semua <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="winter-card-body">
                    <div class="table-responsive">
                        <table class="table winter-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_orders)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <i class="fas fa-inbox fa-2x mb-3 text-muted"></i>
                                            <p class="text-muted mb-0">Belum ada pesanan</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td>
                                            <strong>#<?php echo $order['order_number']; ?></strong>
                                        </td>
                                        <td>
                                            <div class="winter-customer-info">
                                                <strong><?php echo $order['full_name']; ?></strong>
                                                <small class="text-muted"><?php echo $order['email']; ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="winter-amount"><?php echo formatCurrency($order['total_amount']); ?></span>
                                        </td>
                                        <td>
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
                                        </td>
                                        <td>
                                            <small><?php echo date('d M Y', strtotime($order['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <a href="order-detail.php?id=<?php echo $order['id']; ?>" 
                                               class="winter-btn winter-btn-outline btn-sm">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Popular Products -->
        <div class="col-lg-4 mb-4">
            <div class="winter-table-card">
                <div class="winter-card-header">
                    <h5><i class="fas fa-fire me-2"></i>Produk Populer</h5>
                    <a href="products.php" class="winter-btn winter-btn-outline btn-sm">
                        Lihat Semua <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="winter-card-body">
                    <div class="winter-popular-products">
                        <?php if (empty($popular_products)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-cube fa-2x mb-3 text-muted"></i>
                                <p class="text-muted mb-0">Belum ada produk</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($popular_products as $product): ?>
                            <div class="winter-popular-product-item">
                                <div class="winter-product-image">
                                    <img src="/firezwirpercetakan/<?php echo $product['image_path'] ?: 'assets/images/product-placeholder.jpg'; ?>" 
                                         alt="<?php echo $product['name']; ?>">
                                </div>
                                <div class="winter-product-info">
                                    <h6><?php echo $product['name']; ?></h6>
                                    <div class="winter-product-meta">
                                        <span class="winter-product-category"><?php echo $product['category_name']; ?></span>
                                        <span class="winter-product-orders">
                                            <i class="fas fa-shopping-cart me-1"></i>
                                            <?php echo $product['order_count'] ?: 0; ?>
                                        </span>
                                    </div>
                                    <div class="winter-product-price">
                                        <?php echo formatCurrency($product['price']); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="winter-actions-card">
                <div class="winter-card-header">
                    <h5><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                </div>
                <div class="winter-card-body">
                    <div class="row">
                        <div class="col-md-3 col-6 mb-3">
                            <a href="products.php" class="winter-action-item">
                                <div class="winter-action-icon primary">
                                    <i class="fas fa-cube"></i>
                                </div>
                                <span>Kelola Produk</span>
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="orders.php" class="winter-action-item">
                                <div class="winter-action-icon success">
                                    <i class="fas fa-shopping-bag"></i>
                                </div>
                                <span>Kelola Pesanan</span>
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="users.php" class="winter-action-item">
                                <div class="winter-action-icon warning">
                                    <i class="fas fa-users"></i>
                                </div>
                                <span>Kelola User</span>
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="/firezwirpercetakan/admin/incoming-messages.php" class="winter-action-item">
                                <div class="winter-action-icon danger">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <span>Pesan Masuk</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
// Data for charts
const revenueData = {
    labels: [<?php echo implode(', ', array_map(function($item) { 
        return "'" . date('M Y', strtotime($item['month'] . '-01')) . "'"; 
    }, $monthly_revenue)); ?>],
    datasets: [{
        label: 'Pendapatan',
        data: [<?php echo implode(', ', array_map(function($item) { 
            return $item['revenue']; 
        }, $monthly_revenue)); ?>],
        borderColor: '#1e90ff',
        backgroundColor: 'rgba(30, 144, 255, 0.1)',
        borderWidth: 3,
        fill: true,
        tension: 0.4
    }]
};

const statusData = {
    labels: ['Menunggu', 'Dikonfirmasi', 'Diproses', 'Selesai', 'Dibatalkan'],
    datasets: [{
        data: [
            <?php echo $status_distribution['pending'] ?? 0; ?>,
            <?php echo $status_distribution['confirmed'] ?? 0; ?>,
            <?php echo $status_distribution['processing'] ?? 0; ?>,
            <?php echo $status_distribution['completed'] ?? 0; ?>,
            <?php echo $status_distribution['cancelled'] ?? 0; ?>
        ],
        backgroundColor: [
            '#ffc107',
            '#17a2b8',
            '#007bff',
            '#28a745',
            '#dc3545'
        ],
        borderWidth: 2,
        borderColor: '#fff'
    }]
};
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>