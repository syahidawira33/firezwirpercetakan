<?php
$page_title = "Produk - Firezwir Percetakan";
$page_css = "products-winter.css";
$page_js = "products-winter.js";
require_once 'includes/config.php';
require_once 'includes/header.php';

// Tambahkan di bagian atas file products.php, setelah require header
?>
<!-- Winter Products Header -->
<section class="page-header">
    <div class="container">
        <h2>Produk Percetakan</h2>
        <p>Temukan berbagai produk percetakan berkualitas dengan tema winter</p>
    </div>
</section>

<div class="container py-4">
    <!-- ... konten products.php yang sudah ada ... -->
</div>
<?php

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$category_id = $_GET['category'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

// Build query
$query = "SELECT p.*, c.name as category_name FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.is_active = 1";
$count_query = "SELECT COUNT(*) as total FROM products p WHERE p.is_active = 1";
$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $count_query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ss';
}

if (!empty($category_id)) {
    $query .= " AND p.category_id = ?";
    $count_query .= " AND p.category_id = ?";
    $params[] = $category_id;
    $types .= 'i';
}

if (!empty($min_price)) {
    $query .= " AND p.price >= ?";
    $count_query .= " AND p.price >= ?";
    $params[] = $min_price;
    $types .= 'd';
}

if (!empty($max_price)) {
    $query .= " AND p.price <= ?";
    $count_query .= " AND p.price <= ?";
    $params[] = $max_price;
    $types .= 'd';
}

$query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Get products
$stmt = $conn->prepare($query);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Get total count for pagination
$count_stmt = $conn->prepare($count_query);
if (!empty($types)) {
    // Remove limit and offset params for count
    $count_params = array_slice($params, 0, count($params) - 2);
    $count_types = substr($types, 0, -2);
    if (!empty($count_types)) {
        $count_stmt->bind_param($count_types, ...$count_params);
    }
} else {
    // No filters applied
    $count_stmt = $conn->prepare($count_query);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_products = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_products / $limit);

$categories = getCategories();
?>

<div class="row">
    <!-- Sidebar Filters -->
    <div class="col-lg-3 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filters</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="">
                    <!-- Search -->
                    <div class="mb-3">
                        <label class="form-label">Search</label>
                        <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Cari produk...">
                    </div>
                    
                    <!-- Category Filter -->
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select class="form-select" name="category">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Price Range -->
                    <div class="mb-3">
                        <label class="form-label">Range Harga</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" class="form-control" name="min_price" 
                                       value="<?php echo htmlspecialchars($min_price); ?>" placeholder="Min">
                            </div>
                            <div class="col-6">
                                <input type="number" class="form-control" name="max_price" 
                                       value="<?php echo htmlspecialchars($max_price); ?>" placeholder="Max">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Filter Buttons -->
                    <div class="d-grid gap-2">
                        <button type="submit" class="winter-btn winter-btn-primary btn-lg">
                            <i class="fas fa-search me-1"></i>Terapkan Filter
                        </button>
                        <a href="/firezwirpercetakan/products.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i>Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Categories List -->
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Kategori</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <a href="/firezwirpercetakan/products.php" 
                       class="list-group-item list-group-item-action <?php echo empty($category_id) ? 'active' : ''; ?>">
                        Semua Kategori
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="/firezwirpercetakan/products.php?category=<?php echo $cat['id']; ?>" 
                           class="list-group-item list-group-item-action <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                            <?php echo $cat['name']; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Products Grid -->
    <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1">Produk Percetakan</h2>
                <p class="text-muted mb-0">Menampilkan <?php echo $total_products; ?> produk</p>
            </div>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-sort me-1"></i>Urutkan
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="?sort=newest">Terbaru</a></li>
                    <li><a class="dropdown-item" href="?sort=price_low">Harga Terendah</a></li>
                    <li><a class="dropdown-item" href="?sort=price_high">Harga Tertinggi</a></li>
                    <li><a class="dropdown-item" href="?sort=popular">Populer</a></li>
                </ul>
            </div>
        </div>
        
        <?php if (empty($products)): ?>
            <div class="text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h4 class="text-muted">Produk tidak ditemukan</h4>
                <p class="text-muted">Coba ubah filter pencarian Anda</p>
                <a href="/firezwirpercetakan/products.php" class="btn btn-primary">Lihat Semua Produk</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($products as $product): ?>
                <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                    <div class="card product-card h-100 border-0 shadow-sm">
                        <div class="position-relative">
                            <img src="/firezwirpercetakan/<?php echo $product['image_path'] ?: 'assets/images/product-placeholder.jpg'; ?>" 
                                 class="card-img-top" alt="<?php echo $product['name']; ?>" 
                                 style="height: 200px; object-fit: cover;">
                            <?php if ($product['is_featured']): ?>
                                <span class="position-absolute top-0 start-0 bg-warning text-dark px-2 py-1 m-2 small rounded">
                                    <i class="fas fa-star me-1"></i>Featured
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h6 class="card-title fw-bold"><?php echo $product['name']; ?></h6>
                            <p class="card-text text-muted small flex-grow-1">
                                <?php echo substr($product['description'], 0, 80); ?>...
                            </p>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="h6 text-primary mb-0"><?php echo formatCurrency($product['price']); ?></span>
                                    <span class="badge bg-light text-dark"><?php echo $product['category_name']; ?></span>
                                </div>
                                <div class="d-grid gap-2">
                                    <a href="/firezwirpercetakan/product-detail.php?id=<?php echo $product['id']; ?>" 
                                       class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-eye me-1"></i>Detail
                                    </a>
                                    <?php if (isLoggedIn()): ?>
                                        <form method="POST" action="/firezwirpercetakan/cart.php" class="d-inline">
                                            <input type="hidden" name="action" value="add">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                                <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <a href="/firezwirpercetakan/auth/login.php" class="btn btn-primary btn-sm">
                                            <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Product pagination" class="mt-5">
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
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>