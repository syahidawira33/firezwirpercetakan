<?php
$page_title = "Home - Firezwir Percetakan";
$page_css = "home-winter.css";
$page_js = "home-winter.js";
require_once 'includes/config.php';
require_once 'includes/header.php';

$featured_products = getFeaturedProducts(6);
$categories = getCategories();
?>

<!-- Winter Hero Section -->
<section class="hero-section winter-premium text-dark py-5 mb-5">
    <!-- Snow Flakes -->
    <div class="snow-flake" style="width: 8px; height: 8px; left: 5%; animation-delay: 0s;"></div>
    <div class="snow-flake" style="width: 12px; height: 12px; left: 15%; animation-delay: 2s;"></div>
    <div class="snow-flake" style="width: 6px; height: 6px; left: 25%; animation-delay: 4s;"></div>
    <div class="snow-flake" style="width: 10px; height: 10px; left: 35%; animation-delay: 6s;"></div>
    <div class="snow-flake" style="width: 8px; height: 8px; left: 45%; animation-delay: 8s;"></div>
    <div class="snow-flake" style="width: 14px; height: 14px; left: 55%; animation-delay: 10s;"></div>
    <div class="snow-flake" style="width: 7px; height: 7px; left: 65%; animation-delay: 12s;"></div>
    <div class="snow-flake" style="width: 11px; height: 11px; left: 75%; animation-delay: 14s;"></div>
    <div class="snow-flake" style="width: 9px; height: 9px; left: 85%; animation-delay: 16s;"></div>
    <div class="snow-flake" style="width: 13px; height: 13px; left: 95%; animation-delay: 18s;"></div>
    
    <div class="container py-5">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">Solusi Percetakan <span class="text-primary">Terbaik</span> Anda</h1>
                <p class="lead mb-4">Dari brosur hingga banner, kami menghadirkan keunggulan percetakan dengan kualitas terbaik. Hasil cetak tajam, elegan, dan profesional.</p>
                <div class="hero-buttons">
                    <a href="/firezwirpercetakan/products.php" class="winter-btn winter-btn-primary me-3">
                        <i class="fas fa-snowflake me-2"></i>Jelajahi Produk
                    </a>
                    <?php if (!isLoggedIn()): ?>
                        <a href="/firezwirpercetakan/about.php" class="winter-btn winter-btn-outline">
                            <i class="fas fa-info-circle me-2"></i>Tentang Kami
                        </a>
                    <?php endif; ?>
                </div>
                
                <!-- Quick Stats -->
                <div class="row mt-5 pt-4">
                    <div class="col-4 text-center">
                        <h4 class="fw-bold" style="color: var(--deep-ice);">500+</h4>
                        <small style="color: var(--polar-blue);">Proyek Selesai</small>
                    </div>
                    <div class="col-4 text-center">
                        <h4 class="fw-bold" style="color: var(--deep-ice);">99%</h4>
                        <small style="color: var(--polar-blue);">Kepuasan Klien</small>
                    </div>
                    <div class="col-4 text-center">
                        <h4 class="fw-bold" style="color: var(--deep-ice);">24/7</h4>
                        <small style="color: var(--polar-blue);">Support Aktif</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-frost">
                    <img src="/firezwirpercetakan/image/hiasan.png" alt="Premium Printing Services" class="img-fluid">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Winter Features Section -->
<section class="features-section winter-premium py-5">
    <div class="container">
        <div class="section-header">
            <h2>Mengapa Memilih <span style="color: var(--deep-ice);">Firezwir</span>?</h2>
            <p>Kami menghadirkan keunggulan percetakan dengan standar kualitas tertinggi</p>
        </div>
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="winter-feature-card">
                    <div class="winter-feature-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h5>Proses Cepat</h5>
                    <p>Pengerjaan cepat dengan teknologi terdepan. Pesanan Anda siap tepat waktu dengan kualitas terjamin.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="winter-feature-card">
                    <div class="winter-feature-icon">
                        <i class="fas fa-award"></i>
                    </div>
                    <h5>Kualitas Premium</h5>
                    <p>Menggunakan bahan terbaik dan mesin canggih untuk hasil cetak yang tajam dan tahan lama.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="winter-feature-card">
                    <div class="winter-feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h5>Support Professional</h5>
                    <p>Tim support siap membantu Anda kapan saja dengan solusi terbaik untuk kebutuhan percetakan.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Winter Categories Section -->
<section class="categories-section winter-premium py-5">
    <div class="container">
        <div class="section-header">
            <h2 style="color: var(--polar-blue);">Kategori <span style="color: var(--deep-ice);">Produk</span></h2>
            <p style="color: var(--polar-blue);">Temukan berbagai jenis produk percetakan berkualitas kami</p>
        </div>
        <div class="row">
            <?php foreach ($categories as $category): ?>
            <div class="col-md-4 mb-4">
                <div class="winter-category-card">
                    <div class="winter-category-icon">
                        <i class="fas fa-<?php 
                            switch($category['id']) {
                                case 1: echo 'newspaper'; break;
                                case 2: echo 'id-card'; break;
                                case 3: echo 'flag'; break;
                                case 4: echo 'sticky-note'; break;
                                case 5: echo 'certificate'; break;
                                default: echo 'cube';
                            }
                        ?>"></i>
                    </div>
                    <h5><?php echo $category['name']; ?></h5>
                    <p><?php echo $category['description']; ?></p>
                    <a href="/firezwirpercetakan/products.php?category=<?php echo $category['id']; ?>" class="winter-btn winter-btn-outline">
                        <i class="fas fa-arrow-right me-2"></i>Jelajahi
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Winter Products Section -->
<section class="products-section winter-premium py-5">
    <div class="container">
        <div class="section-header">
            <h2>Produk <span style="color: var(--deep-ice);">Unggulan</span></h2>
            <p>Produk terbaik dengan kualitas premium dan harga kompetitif</p>
        </div>
        <div class="row">
            <?php if (empty($featured_products)): ?>
                <div class="col-12 text-center">
                    <div class="winter-feature-card">
                        <i class="fas fa-box-open fa-3x mb-3" style="color: var(--ice-blue);"></i>
                        <h5 style="color: var(--polar-blue);">Produk Segera Hadir</h5>
                        <p class="text-muted">Produk unggulan kami sedang dipersiapkan dengan kualitas terbaik</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($featured_products as $product): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="winter-product-card">
                        <div class="winter-product-image">
                            <img src="/firezwirpercetakan/<?php echo $product['image_path'] ?: 'assets/images/product-placeholder.jpg'; ?>" 
                                 alt="<?php echo $product['name']; ?>">
                            <?php if ($product['is_featured']): ?>
                                <div class="winter-product-badge">
                                    <i class="fas fa-star me-1"></i>FEATURED
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="winter-product-content">
                            <h5 class="winter-product-title"><?php echo $product['name']; ?></h5>
                            <p class="winter-product-description"><?php echo substr($product['description'], 0, 100); ?>...</p>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="winter-product-price"><?php echo formatCurrency($product['price']); ?></span>
                                <span class="winter-product-category"><?php echo $product['category_name']; ?></span>
                            </div>
                            <div class="winter-product-actions">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <a href="/firezwirpercetakan/product-detail.php?id=<?php echo $product['id']; ?>" 
                                           class="winter-btn winter-btn-outline w-100">
                                            <i class="fas fa-eye me-1"></i>Detail
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <?php if (isLoggedIn()): ?>
                                            <form method="POST" action="/firezwirpercetakan/cart.php" class="d-inline w-100">
                                                <input type="hidden" name="action" value="add">
                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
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
            <?php endif; ?>
        </div>
        <div class="row mt-5">
            <div class="col-12 text-center">
                <a href="/firezwirpercetakan/products.php" class="winter-btn winter-btn-primary btn-lg">
                    <i class="fas fa-shopping-bag me-2"></i>Lihat Semua Produk
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Winter Stats Section -->
<section class="stats-section winter-premium py-5">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-3 col-6 mb-4">
                <div class="winter-stat-item">
                    <h2 class="display-4 fw-bold" data-count="500">0</h2>
                    <p class="mb-0">Proyek Selesai</p>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-4">
                <div class="winter-stat-item">
                    <h2 class="display-4 fw-bold" data-count="250">0</h2>
                    <p class="mb-0">Klien Puas</p>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-4">
                <div class="winter-stat-item">
                    <h2 class="display-4 fw-bold" data-count="50">0</h2>
                    <p class="mb-0">Produk Tersedia</p>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-4">
                <div class="winter-stat-item">
                    <h2 class="display-4 fw-bold" data-count="3">0</h2>
                    <p class="mb-0">Tahun Pengalaman</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Winter CTA Section -->
<section class="cta-section winter-premium py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h3 class="text-white fw-bold mb-3">Siap Meningkatkan Bisnis Anda?</h3>
                <p class="text-white mb-0">Konsultasikan kebutuhan percetakan Anda dengan tim profesional kami</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="/firezwirpercetakan/contact.php" class="winter-btn winter-btn-outline btn-lg">
                    <i class="fas fa-phone me-2"></i>Hubungi Kami
                </a>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>