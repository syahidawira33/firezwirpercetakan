<?php
// Start output buffering at the VERY BEGINNING
ob_start();

$page_title = "Keranjang - Firezwir Percetakan";
$page_css = "cart-winter.css";
$page_js = "cart-winter.js";
require_once 'includes/config.php';
require_once 'includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                addToCartDB($_POST['product_id'], $_POST['quantity'] ?? 1);
                break;
            case 'update':
                updateCartItem($_POST['cart_id'], $_POST['quantity']);
                break;
            case 'remove':
                removeFromCartDB($_POST['cart_id']);
                break;
            case 'clear':
                clearCartDB();
                break;
        }
        
        // Clear output buffer before redirect
        ob_end_clean();
        header('Location: /firezwirpercetakan/cart.php');
        exit();
    }
}

// Cart functions for database
function addToCartDB($product_id, $quantity = 1) {
    global $conn;
    $user_id = $_SESSION['user_id'];
    
    // Check if item already in cart
    $stmt = $conn->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update quantity
        $stmt = $conn->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $quantity, $user_id, $product_id);
    } else {
        // Insert new item
        $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $user_id, $product_id, $quantity);
    }
    
    return $stmt->execute();
}

function updateCartItem($cart_id, $quantity) {
    global $conn;
    $user_id = $_SESSION['user_id'];
    
    if ($quantity <= 0) {
        return removeFromCartDB($cart_id);
    }
    
    $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("iii", $quantity, $cart_id, $user_id);
    return $stmt->execute();
}

function removeFromCartDB($cart_id) {
    global $conn;
    $user_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_id, $user_id);
    return $stmt->execute();
}

function clearCartDB() {
    global $conn;
    $user_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    return $stmt->execute();
}

function getCartItemsDB() {
    global $conn;
    $user_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("
        SELECT c.*, p.name, p.price, p.image_path, p.category_id, cat.name as category_name 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        LEFT JOIN categories cat ON p.category_id = cat.id 
        WHERE c.user_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    
    return $items;
}

function calculateCartTotalDB() {
    $cart_items = getCartItemsDB();
    $total = 0;
    
    foreach ($cart_items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    return $total;
}

// Get cart items
$cart_items = getCartItemsDB();
$total_amount = calculateCartTotalDB();
?>

<!-- Winter Cart Header -->
<section class="cart-header winter-premium py-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="display-6 fw-bold mb-0">
                    <i class="fas fa-snowflake me-2"></i>Keranjang Belanja
                </h1>
            </div>
        </div>
    </div>
</section>

<div class="container winter-cart-container py-5">
    <?php if (empty($cart_items)): ?>
        <div class="text-center py-5">
            <i class="fas fa-shopping-cart fa-4x mb-4 text-muted"></i>
            <h3 class="text-muted mb-3">Keranjang Anda Kosong</h3>
            <p class="text-muted mb-4">Yuk, tambahkan produk percetakan favorit Anda!</p>
            <a href="/firezwirpercetakan/products.php" class="winter-btn winter-btn-primary btn-lg">
                <i class="fas fa-shopping-bag me-2"></i>Jelajahi Produk
            </a>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <div class="winter-cart-card">
                    <div class="winter-card-header">
                        <h4><i class="fas fa-shopping-cart me-2"></i>Item Keranjang</h4>
                    </div>
                    <div class="winter-card-body">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="winter-cart-item" id="cart-item-<?php echo $item['id']; ?>">
                            <div class="cart-item-image">
                                <?php if ($item['image_path']): ?>
                                    <img src="/firezwirpercetakan/<?php echo $item['image_path']; ?>" 
                                         alt="<?php echo $item['name']; ?>">
                                <?php else: ?>
                                    <div class="no-image-placeholder">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="cart-item-details">
                                <h6><?php echo htmlspecialchars($item['name']); ?></h6>
                                <small class="text-muted"><?php echo $item['category_name']; ?></small>
                                <div class="cart-item-price"><?php echo formatCurrency($item['price']); ?></div>
                            </div>
                            <div class="cart-item-quantity">
                                <form method="POST" class="quantity-form" data-cart-id="<?php echo $item['id']; ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                    <input type="hidden" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                           id="quantity-<?php echo $item['id']; ?>">
                                    <div class="quantity-controls">
                                        <button type="button" class="qty-btn qty-minus" 
                                                onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                        <input type="text" value="<?php echo $item['quantity']; ?>" 
                                               class="quantity-input" readonly
                                               id="display-quantity-<?php echo $item['id']; ?>">
                                        <button type="button" class="qty-btn qty-plus"
                                                onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </form>
                            </div>
                            <div class="cart-item-subtotal" id="subtotal-<?php echo $item['id']; ?>">
                                <?php echo formatCurrency($item['price'] * $item['quantity']); ?>
                            </div>
                            <div class="cart-item-actions">
                                <form method="POST" class="d-inline remove-form">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn btn-link text-danger p-0 remove-btn">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="winter-order-summary">
                    <div class="winter-card-header">
                        <h4><i class="fas fa-receipt me-2"></i>Ringkasan Belanja</h4>
                    </div>
                    <div class="winter-card-body">
                        <div class="winter-order-totals">
                            <div class="order-total-row">
                                <span>Subtotal:</span>
                                <span id="cart-subtotal"><?php echo formatCurrency($total_amount); ?></span>
                            </div>
                            <div class="order-total-row">
                                <span>Biaya Admin:</span>
                                <span><?php echo formatCurrency(5000); ?></span>
                            </div>
                            <div class="order-total-row total">
                                <span>Total:</span>
                                <span id="cart-total"><?php echo formatCurrency($total_amount + 5000); ?></span>
                            </div>
                        </div>

                        <div class="winter-cart-actions mt-4">
                            <a href="/firezwirpercetakan/checkout.php" class="winter-btn winter-btn-primary w-100 mb-3">
                                <i class="fas fa-credit-card me-2"></i>Lanjut ke Checkout
                            </a>
                            <a href="/firezwirpercetakan/products.php" class="winter-btn winter-btn-outline w-100 mb-2">
                                <i class="fas fa-shopping-bag me-2"></i>Lanjut Belanja
                            </a>
                            <form method="POST">
                                <input type="hidden" name="action" value="clear">
                                <button type="submit" class="winter-btn winter-btn-outline w-100" 
                                        onclick="return confirm('Kosongkan seluruh keranjang?')">
                                    <i class="fas fa-trash me-2"></i>Kosongkan Keranjang
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// JavaScript untuk tombol + dan -
function updateQuantity(cartId, change) {
    // Ambil elemen input
    const quantityInput = document.getElementById('quantity-' + cartId);
    const displayInput = document.getElementById('display-quantity-' + cartId);
    
    // Hitung nilai baru
    let newQuantity = parseInt(quantityInput.value) + change;
    
    // Validasi: minimal 1
    if (newQuantity < 1) {
        // Jika kurang dari 1, hapus item langsung tanpa konfirmasi
        if (confirm('Item akan dihapus dari keranjang. Lanjutkan?')) {
            removeCartItem(cartId);
        }
        return;
    }
    
    // Update nilai input
    quantityInput.value = newQuantity;
    displayInput.value = newQuantity;
    
    // Kirim form untuk update
    submitQuantityForm(cartId);
}

function submitQuantityForm(cartId) {
    const form = document.querySelector('.quantity-form[data-cart-id="' + cartId + '"]');
    if (form) {
        form.submit();
    }
}

function removeCartItem(cartId) {
    // Cari form remove dan submit
    const removeForm = document.getElementById('cart-item-' + cartId).querySelector('.remove-form');
    if (removeForm) {
        removeForm.submit();
    }
}

// Update subtotal secara dinamis (jika ingin real-time tanpa refresh)
function updateSubtotal(cartId, price, quantity) {
    const subtotalElement = document.getElementById('subtotal-' + cartId);
    if (subtotalElement) {
        const subtotal = price * quantity;
        subtotalElement.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
    }
}
</script>

<?php 
require_once 'includes/footer.php'; 
// End output buffering and flush
ob_end_flush();
?>