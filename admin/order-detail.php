<?php
$page_title = "Detail Pesanan - Admin Panel";
require_once '../includes/config.php';
require_once '../includes/header.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

$order_id = intval($_GET['id'] ?? 0);

// Get order details
$order_query = "SELECT o.*, u.username, u.full_name as user_full_name, u.email as user_email 
                FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id 
                WHERE o.id = ?";
$order_stmt = $conn->prepare($order_query);
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();
$order = $order_result->fetch_assoc();

if (!$order) {
    echo "Pesanan tidak ditemukan";
    exit();
}

// Get order items
$items_query = "SELECT oi.*, p.name as product_name, p.image_path 
                FROM order_items oi 
                LEFT JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
$order_items = [];
while ($row = $items_result->fetch_assoc()) {
    $order_items[] = $row;
}
?>

<!-- Detail pesanan implementation -->
<div class="container">
    <h1>Detail Pesanan #<?php echo $order['order_number']; ?></h1>
    <!-- Implementasi detail pesanan di sini -->
</div>

<?php require_once '../includes/footer.php'; ?>