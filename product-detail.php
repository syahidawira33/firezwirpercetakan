<?php
$page_title = "Detail Produk - Firezwir Percetakan";
$page_css = "product-detail-winter.css";
$page_js = "product-detail-winter.js";
require_once 'includes/config.php';
require_once 'includes/header.php';

// Check if product ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: /firezwirpercetakan/products.php');
    exit();
}

$product_id = intval($_GET['id']);

// Get product details
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.id = ? AND p.is_active = 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    echo '<div class="container py-5">
            <div class="winter-empty-state">
                <div class="winter-empty-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <h3>Produk Tidak Ditemukan</h3>
                <p>Produk yang Anda cari tidak tersedia atau telah dihapus.</p>
                <a href="/firezwirpercetakan/products.php" class="winter-btn winter-btn-primary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Produk
                </a>
            </div>
          </div>';
    require_once 'includes/footer.php';
    exit();
}

// Get related products
$related_query = "SELECT p.*, c.name as category_name 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 
                  ORDER BY p.is_featured DESC, p.created_at DESC 
                  LIMIT 4";
$related_stmt = $conn->prepare($related_query);
$related_stmt->bind_param("ii", $product['category_id'], $product_id);
$related_stmt->execute();
$related_result = $related_stmt->get_result();
$related_products = [];
while ($row = $related_result->fetch_assoc()) {
    $related_products[] = $row;
}

// Get product reviews
$reviews_query = "SELECT pr.*, u.full_name, u.username 
                  FROM product_reviews pr 
                  LEFT JOIN users u ON pr.user_id = u.id 
                  WHERE pr.product_id = ? AND pr.is_approved = 1 
                  ORDER BY pr.created_at DESC 
                  LIMIT 10";
$reviews_stmt = $conn->prepare($reviews_query);
$reviews_stmt->bind_param("i", $product_id);
$reviews_stmt->execute();
$reviews_result = $reviews_stmt->get_result();
$reviews = [];
while ($row = $reviews_result->fetch_assoc()) {
    $reviews[] = $row;
}

// Calculate average rating
$avg_rating_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as review_count 
                     FROM product_reviews 
                     WHERE product_id = ? AND is_approved = 1";
$avg_stmt = $conn->prepare($avg_rating_query);
$avg_stmt->bind_param("i", $product_id);
$avg_stmt->execute();
$avg_result = $avg_stmt->get_result();
$rating_data = $avg_result->fetch_assoc();
$avg_rating = $rating_data['avg_rating'] ? round($rating_data['avg_rating'], 1) : 0;
$review_count = $rating_data['review_count'] ? $rating_data['review_count'] : 0;
?>

<!-- Winter Page Header -->
<section class="page-header winter-product-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
    
                <h1><i class="fas fa-cube me-3"></i><?php echo $product['name']; ?></h1>
                <p class="lead">Detail produk percetakan berkualitas premium</p>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="winter-product-rating">
                    <div class="winter-rating-stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?php echo $i <= floor($avg_rating) ? 'active' : ''; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <span class="winter-rating-text"><?php echo $avg_rating; ?> (<?php echo $review_count; ?> ulasan)</span>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container winter-product-detail py-5">
    <div class="row">
        <!-- Product Images -->
        <div class="col-lg-6 mb-5">
            <div class="winter-product-gallery">
                <div class="winter-main-image">
                    <img src="/firezwirpercetakan/<?php echo $product['image_path'] ?: 'assets/images/product-placeholder.jpg'; ?>" 
                         alt="<?php echo $product['name']; ?>" 
                         class="img-fluid winter-product-img">
                    <?php if ($product['is_featured']): ?>
                        <div class="winter-product-badge">
                            <i class="fas fa-star me-1"></i>FEATURED
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Product Info -->
        <div class="col-lg-6 mb-5">
            <div class="winter-product-info">
                <div class="winter-product-header">
                    <h2 class="winter-product-title"><?php echo $product['name']; ?></h2>
                    <div class="winter-product-meta">
                        <span class="winter-product-category">
                            <i class="fas fa-tag me-2"></i><?php echo $product['category_name']; ?>
                        </span>
                        <span class="winter-product-stock">
                            <i class="fas fa-box me-2"></i>
                            <?php echo $product['stock'] > 0 ? 'Stok: ' . $product['stock'] : 'Stok Habis'; ?>
                        </span>
                    </div>
                </div>

                <div class="winter-product-price-section">
                    <h3 class="winter-product-price"><?php echo formatCurrency($product['price']); ?></h3>
                    <p class="winter-price-note">Harga sudah termasuk PPN dan biaya desain dasar</p>
                </div>

                <div class="winter-product-description">
                    <h5><i class="fas fa-info-circle me-2"></i>Deskripsi Produk</h5>
                    <p><?php echo nl2br($product['description']); ?></p>
                </div>

                <!-- Order Form -->
                <div class="winter-order-form">
                    <form method="POST" action="/firezwirpercetakan/cart.php" class="winter-product-form">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="winter-form-label">Jumlah</label>
                                <div class="winter-quantity-selector">
                                    <button type="button" class="winter-qty-btn" onclick="decreaseQuantity()">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" 
                                           class="winter-qty-input" id="quantityInput">
                                    <button type="button" class="winter-qty-btn" onclick="increaseQuantity()">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="winter-form-label">Subtotal</label>
                                <div class="winter-subtotal">
                                    <span id="subtotalAmount"><?php echo formatCurrency($product['price']); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="winter-product-actions mt-4">
                            <div class="row g-3">
                                <div class="col-6">
                                    <?php if (isLoggedIn()): ?>
                                        <button type="submit" class="winter-btn winter-btn-primary w-100" 
                                                <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>>
                                            <i class="fas fa-cart-plus me-2"></i>
                                            <?php echo $product['stock'] > 0 ? 'Tambah ke Keranjang' : 'Stok Habis'; ?>
                                        </button>
                                    <?php else: ?>
                                        <a href="/firezwirpercetakan/auth/login.php" class="winter-btn winter-btn-primary w-100">
                                            <i class="fas fa-cart-plus me-2"></i>Login untuk Beli
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div class="col-6">
                                    <?php if (isLoggedIn() && $product['stock'] > 0): ?>
                                        <button type="button" class="winter-btn winter-btn-outline w-100" onclick="buyNow()">
                                            <i class="fas fa-bolt me-2"></i>Beli Sekarang
                                        </button>
                                    <?php else: ?>
                                        <a href="/firezwirpercetakan/contact.php" class="winter-btn winter-btn-outline w-100">
                                            <i class="fas fa-question-circle me-2"></i>Tanya Stok
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Product Features -->
                <div class="winter-product-features mt-4">
                    <div class="row">
                        <div class="col-6">
                            <div class="winter-feature-item">
                                <i class="fas fa-shipping-fast"></i>
                                <span>Pengiriman Cepat</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="winter-feature-item">
                                <i class="fas fa-award"></i>
                                <span>Kualitas Premium</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="winter-feature-item">
                                <i class="fas fa-headset"></i>
                                <span>Support 24/7</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="winter-feature-item">
                                <i class="fas fa-undo"></i>
                                <span>Garansi Hasil</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Details Tabs -->
    <div class="row">
        <div class="col-12">
            <div class="winter-product-tabs">
                <ul class="nav nav-tabs winter-tabs" id="productTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="specs-tab" data-bs-toggle="tab" data-bs-target="#specs" type="button" role="tab">
                            <i class="fas fa-list-alt me-2"></i>Spesifikasi
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">
                            <i class="fas fa-star me-2"></i>Ulasan (<?php echo $review_count; ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="shipping-tab" data-bs-toggle="tab" data-bs-target="#shipping" type="button" role="tab">
                            <i class="fas fa-truck me-2"></i>Pengiriman
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content winter-tab-content" id="productTabsContent">
                    <!-- Specifications Tab -->
                    <div class="tab-pane fade show active" id="specs" role="tabpanel">
                        <div class="winter-specs-grid">
                            <div class="winter-spec-item">
                                <i class="fas fa-layer-group"></i>
                                <div>
                                    <strong>Kategori</strong>
                                    <span><?php echo $product['category_name']; ?></span>
                                </div>
                            </div>
                            <div class="winter-spec-item">
                                <i class="fas fa-box"></i>
                                <div>
                                    <strong>Stok Tersedia</strong>
                                    <span><?php echo $product['stock']; ?> unit</span>
                                </div>
                            </div>
                            <div class="winter-spec-item">
                                <i class="fas fa-barcode"></i>
                                <div>
                                    <strong>Kode Produk</strong>
                                    <span>PROD-<?php echo str_pad($product['id'], 4, '0', STR_PAD_LEFT); ?></span>
                                </div>
                            </div>
                            <div class="winter-spec-item">
                                <i class="fas fa-calendar"></i>
                                <div>
                                    <strong>Ditambahkan</strong>
                                    <span><?php echo date('d M Y', strtotime($product['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Tab -->
                    <div class="tab-pane fade" id="reviews" role="tabpanel">
                        <?php if (empty($reviews)): ?>
                            <div class="winter-empty-reviews">
                                <i class="fas fa-comment-slash"></i>
                                <h5>Belum Ada Ulasan</h5>
                                <p>Jadilah yang pertama memberikan ulasan untuk produk ini</p>
                            </div>
                        <?php else: ?>
                            <div class="winter-reviews-list">
                                <?php foreach ($reviews as $review): ?>
                                <div class="winter-review-item">
                                    <div class="winter-review-header">
                                        <div class="winter-reviewer">
                                            <strong><?php echo $review['full_name'] ?: $review['username']; ?></strong>
                                            <div class="winter-review-rating">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'active' : ''; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <span class="winter-review-date">
                                            <?php echo date('d M Y', strtotime($review['created_at'])); ?>
                                        </span>
                                    </div>
                                    <div class="winter-review-content">
                                        <p><?php echo nl2br($review['review']); ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Shipping Tab -->
                    <div class="tab-pane fade" id="shipping" role="tabpanel">
                        <div class="winter-shipping-info">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="winter-shipping-item">
                                        <i class="fas fa-shipping-fast"></i>
                                        <div>
                                            <h6>Pengiriman Standar</h6>
                                            <p>2-3 hari kerja</p>
                                            <small>Gratis ongkir untuk order di atas Rp 500.000</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="winter-shipping-item">
                                        <i class="fas fa-rocket"></i>
                                        <div>
                                            <h6>Pengiriman Express</h6>
                                            <p>1 hari kerja</p>
                                            <small>Biaya tambahan Rp 25.000</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($related_products)): ?>
    <div class="row mt-5">
        <div class="col-12">
            <div class="winter-related-products">
                <h3 class="winter-section-title">
                    <i class="fas fa-th-large me-3"></i>Produk Terkait
                </h3>
                <div class="row">
                    <?php foreach ($related_products as $related): ?>
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="winter-product-card">
                            <div class="winter-product-image">
                                <img src="/firezwirpercetakan/<?php echo $related['image_path'] ?: 'assets/images/product-placeholder.jpg'; ?>" 
                                     alt="<?php echo $related['name']; ?>">
                                <?php if ($related['is_featured']): ?>
                                    <div class="winter-product-badge">
                                        <i class="fas fa-star me-1"></i>FEATURED
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="winter-product-content">
                                <h5 class="winter-product-title"><?php echo $related['name']; ?></h5>
                                <p class="winter-product-description"><?php echo substr($related['description'], 0, 80); ?>...</p>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="winter-product-price"><?php echo formatCurrency($related['price']); ?></span>
                                    <span class="winter-product-category"><?php echo $related['category_name']; ?></span>
                                </div>
                                <div class="winter-product-actions">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <a href="/firezwirpercetakan/product-detail.php?id=<?php echo $related['id']; ?>" 
                                               class="winter-btn winter-btn-outline w-100">
                                                <i class="fas fa-eye me-1"></i>Detail
                                            </a>
                                        </div>
                                        <div class="col-6">
                                            <?php if (isLoggedIn()): ?>
                                                <form method="POST" action="/firezwirpercetakan/cart.php" class="d-inline w-100">
                                                    <input type="hidden" name="action" value="add">
                                                    <input type="hidden" name="product_id" value="<?php echo $related['id']; ?>">
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit" class="winter-btn winter-btn-primary w-100">
                                                        <i class="fas fa-cart-plus me-1"></i>Add
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <a href="/firezwirpercetakan/auth/login.php" class="winter-btn winter-btn-primary w-100">
                                                    <i class="fas fa-cart-plus me-1"></i>Add
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
let productPrice = <?php echo $product['price']; ?>;

function increaseQuantity() {
    const input = document.getElementById('quantityInput');
    const max = parseInt(input.getAttribute('max'));
    let value = parseInt(input.value);
    if (value < max) {
        input.value = value + 1;
        updateSubtotal();
    }
}

function decreaseQuantity() {
    const input = document.getElementById('quantityInput');
    let value = parseInt(input.value);
    if (value > 1) {
        input.value = value - 1;
        updateSubtotal();
    }
}

function updateSubtotal() {
    const quantity = parseInt(document.getElementById('quantityInput').value);
    const subtotal = productPrice * quantity;
    document.getElementById('subtotalAmount').textContent = formatCurrency(subtotal);
}

function formatCurrency(amount) {
    return 'Rp ' + amount.toLocaleString('id-ID');
}

function buyNow() {
    const quantity = document.getElementById('quantityInput').value;
    const form = document.querySelector('.winter-product-form');
    const buyNowInput = document.createElement('input');
    buyNowInput.type = 'hidden';
    buyNowInput.name = 'buy_now';
    buyNowInput.value = '1';
    form.appendChild(buyNowInput);
    form.submit();
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('quantityInput').addEventListener('change', updateSubtotal);
    document.getElementById('quantityInput').addEventListener('input', updateSubtotal);
});
</script>