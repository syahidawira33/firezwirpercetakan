<?php
$page_title = "Kelola Produk - Admin Panel";
$page_css = "admin-products-winter.css";
$page_js = "admin-products-winter.js";
require_once '../includes/config.php';
require_once '../includes/header.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_product':
                addProduct();
                break;
            case 'update_product':
                updateProduct();
                break;
            case 'delete_product':
                deleteProduct();
                break;
            case 'toggle_featured':
                toggleFeatured();
                break;
            case 'toggle_active':
                toggleActive();
                break;
        }
    }
}

// Function to add product
function addProduct() {
    global $conn;
    
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $stock = intval($_POST['stock']);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    // Handle image upload
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $image_path = uploadProductImage($_FILES['image']);
    }
    
    $query = "INSERT INTO products (name, description, price, category_id, stock, image_path, is_featured, created_by) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssdiisii", $name, $description, $price, $category_id, $stock, $image_path, $is_featured, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Produk berhasil ditambahkan!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: products.php');
    exit();
}

// Function to update product
function updateProduct() {
    global $conn;
    
    $id = intval($_POST['product_id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $stock = intval($_POST['stock']);
    
    // Handle image upload
    $image_path = $_POST['current_image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        // Delete old image if exists
        if ($image_path && file_exists("../" . $image_path)) {
            unlink("../" . $image_path);
        }
        $image_path = uploadProductImage($_FILES['image']);
    }
    
    $query = "UPDATE products SET name = ?, description = ?, price = ?, category_id = ?, stock = ?, image_path = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssdiisi", $name, $description, $price, $category_id, $stock, $image_path, $id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Produk berhasil diupdate!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: products.php');
    exit();
}

// Function to delete product
function deleteProduct() {
    global $conn;
    
    $id = intval($_POST['product_id']);
    
    // Get image path to delete file
    $query = "SELECT image_path FROM products WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    
    // Delete image file if exists
    if ($product['image_path'] && file_exists("../" . $product['image_path'])) {
        unlink("../" . $product['image_path']);
    }
    
    $query = "DELETE FROM products WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Produk berhasil dihapus!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: products.php');
    exit();
}

// Function to toggle featured status
function toggleFeatured() {
    global $conn;
    
    $id = intval($_POST['product_id']);
    $current_status = intval($_POST['current_status']);
    $new_status = $current_status ? 0 : 1;
    
    $query = "UPDATE products SET is_featured = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $new_status, $id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Status featured berhasil diubah!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: products.php');
    exit();
}

// Function to toggle active status
function toggleActive() {
    global $conn;
    
    $id = intval($_POST['product_id']);
    $current_status = intval($_POST['current_status']);
    $new_status = $current_status ? 0 : 1;
    
    $query = "UPDATE products SET is_active = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $new_status, $id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Status aktif berhasil diubah!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: products.php');
    exit();
}

// Function to upload product image
function uploadProductImage($file) {
    $upload_dir = "../uploads/products/";
    
    // Create directory if not exists
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Generate unique filename
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $file_extension;
    $target_path = $upload_dir . $filename;
    
    // Check file type
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array(strtolower($file_extension), $allowed_types)) {
        $_SESSION['flash_message'] = "Error: Hanya file JPG, JPEG, PNG, GIF, dan WebP yang diizinkan!";
        $_SESSION['flash_type'] = "danger";
        header('Location: products.php');
        exit();
    }
    
    // Check file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        $_SESSION['flash_message'] = "Error: Ukuran file maksimal 5MB!";
        $_SESSION['flash_type'] = "danger";
        header('Location: products.php');
        exit();
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return "uploads/products/" . $filename;
    } else {
        $_SESSION['flash_message'] = "Error: Gagal mengupload gambar!";
        $_SESSION['flash_type'] = "danger";
        header('Location: products.php');
        exit();
    }
}

// Get all products
$products_query = "SELECT p.*, c.name as category_name 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  ORDER BY p.created_at DESC";
$products_result = $conn->query($products_query);
$products = [];
while ($row = $products_result->fetch_assoc()) {
    $products[] = $row;
}

// Get categories for dropdown
$categories_query = "SELECT * FROM categories WHERE is_active = 1 ORDER BY name";
$categories_result = $conn->query($categories_query);
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row;
}
?>

<!-- Winter Admin Header -->
<section class="page-header winter-admin-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1><i class="fas fa-cube me-3"></i>Kelola Produk</h1>
                <p class="lead">Manage produk dan gambar untuk ditampilkan di website</p>
            </div>
            <div class="col-md-4 text-md-end">
                <button class="winter-btn winter-btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="fas fa-plus me-2"></i>Tambah Produk
                </button>
            </div>
        </div>
    </div>
</section>

<div class="container winter-admin-products py-4">
    <!-- Products Table -->
    <div class="row">
        <div class="col-12">
            <div class="winter-table-card">
                <div class="winter-card-header">
                    <h5><i class="fas fa-list me-2"></i>Daftar Produk</h5>
                    <div class="winter-table-actions">
                        <span class="badge bg-primary">Total: <?php echo count($products); ?> produk</span>
                    </div>
                </div>
                <div class="winter-card-body">
                    <div class="table-responsive">
                        <table class="table winter-table" id="productsTable">
                            <thead>
                                <tr>
                                    <th width="80">Gambar</th>
                                    <th>Nama Produk</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Status</th>
                                    <th>Featured</th>
                                    <th width="120">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($products)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <i class="fas fa-cube fa-3x mb-3 text-muted"></i>
                                            <p class="text-muted mb-0">Belum ada produk</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td>
                                            <div class="winter-product-thumb">
                                                <img src="/firezwirpercetakan/<?php echo $product['image_path'] ?: 'assets/images/product-placeholder.jpg'; ?>" 
                                                     alt="<?php echo $product['name']; ?>"
                                                     class="img-fluid">
                                                <?php if ($product['is_featured']): ?>
                                                    <div class="winter-featured-badge">
                                                        <i class="fas fa-star"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="winter-product-info">
                                                <h6 class="mb-1"><?php echo $product['name']; ?></h6>
                                                <small class="text-muted"><?php echo substr($product['description'], 0, 100); ?>...</small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="winter-category-badge"><?php echo $product['category_name']; ?></span>
                                        </td>
                                        <td>
                                            <span class="winter-price"><?php echo formatCurrency($product['price']); ?></span>
                                        </td>
                                        <td>
                                            <span class="winter-stock <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                                                <?php echo $product['stock']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="toggle_active">
                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $product['is_active']; ?>">
                                                <button type="submit" class="winter-status-toggle <?php echo $product['is_active'] ? 'active' : 'inactive'; ?>">
                                                    <span class="winter-toggle-slider"></span>
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="toggle_featured">
                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $product['is_featured']; ?>">
                                                <button type="submit" class="winter-featured-toggle <?php echo $product['is_featured'] ? 'featured' : 'not-featured'; ?>">
                                                    <i class="fas fa-star"></i>
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="winter-action-buttons">
                                                <button class="winter-btn winter-btn-outline btn-sm" 
                                                        onclick="editProduct(<?php echo $product['id']; ?>)"
                                                        data-bs-toggle="tooltip" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus produk ini?')">
                                                    <input type="hidden" name="action" value="delete_product">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <button type="submit" class="winter-btn winter-btn-danger btn-sm"
                                                            data-bs-toggle="tooltip" title="Hapus">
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
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade winter-modal" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addProductModalLabel">
                    <i class="fas fa-plus me-2"></i>Tambah Produk Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data" id="addProductForm">
                <input type="hidden" name="action" value="add_product">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Nama Produk *</label>
                                <input type="text" name="name" class="winter-form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Kategori *</label>
                                <select name="category_id" class="winter-form-control" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="winter-form-group">
                        <label class="winter-form-label">Deskripsi *</label>
                        <textarea name="description" class="winter-form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Harga (Rp) *</label>
                                <input type="number" name="price" class="winter-form-control" min="0" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Stok *</label>
                                <input type="number" name="stock" class="winter-form-control" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Gambar Produk *</label>
                                <input type="file" name="image" class="winter-form-control" accept="image/*" required>
                                <small class="form-text text-muted">Format: JPG, PNG, GIF, WebP (Max 5MB)</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="winter-form-group">
                        <div class="form-check">
                            <input type="checkbox" name="is_featured" class="form-check-input" id="isFeatured">
                            <label class="form-check-label" for="isFeatured">
                                Jadikan produk unggulan (akan muncul di halaman utama)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="winter-btn winter-btn-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="winter-btn winter-btn-primary">
                        <i class="fas fa-save me-2"></i>Simpan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade winter-modal" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editProductModalLabel">
                    <i class="fas fa-edit me-2"></i>Edit Produk
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data" id="editProductForm">
                <input type="hidden" name="action" value="update_product">
                <input type="hidden" name="product_id" id="editProductId">
                <input type="hidden" name="current_image" id="editCurrentImage">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Nama Produk *</label>
                                <input type="text" name="name" id="editName" class="winter-form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Kategori *</label>
                                <select name="category_id" id="editCategory" class="winter-form-control" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="winter-form-group">
                        <label class="winter-form-label">Deskripsi *</label>
                        <textarea name="description" id="editDescription" class="winter-form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Harga (Rp) *</label>
                                <input type="number" name="price" id="editPrice" class="winter-form-control" min="0" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Stok *</label>
                                <input type="number" name="stock" id="editStock" class="winter-form-control" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Gambar Produk</label>
                                <input type="file" name="image" class="winter-form-control" accept="image/*">
                                <small class="form-text text-muted">Kosongkan jika tidak ingin mengubah gambar</small>
                                <div class="mt-2" id="editImagePreview"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="winter-btn winter-btn-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="winter-btn winter-btn-primary">
                        <i class="fas fa-save me-2"></i>Update Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
// Function to edit product
function editProduct(productId) {
    // Fetch product data via AJAX
    fetch(`../api/get_product.php?id=${productId}`)
        .then(response => response.json())
        .then(product => {
            // Fill form fields
            document.getElementById('editProductId').value = product.id;
            document.getElementById('editName').value = product.name;
            document.getElementById('editDescription').value = product.description;
            document.getElementById('editPrice').value = product.price;
            document.getElementById('editStock').value = product.stock;
            document.getElementById('editCategory').value = product.category_id;
            document.getElementById('editCurrentImage').value = product.image_path;
            
            // Show image preview
            const imagePreview = document.getElementById('editImagePreview');
            imagePreview.innerHTML = `
                <img src="/firezwirpercetakan/${product.image_path}" 
                     alt="${product.name}" 
                     class="img-thumbnail" 
                     style="max-height: 100px;">
                <small class="d-block text-muted mt-1">Gambar saat ini</small>
            `;
            
            // Show modal
            const editModal = new bootstrap.Modal(document.getElementById('editProductModal'));
            editModal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading product data');
        });
}

// Image preview for add form
document.getElementById('addProductForm').addEventListener('change', function(e) {
    if (e.target.name === 'image') {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                // Create preview if not exists
                let preview = document.getElementById('imagePreview');
                if (!preview) {
                    preview = document.createElement('div');
                    preview.id = 'imagePreview';
                    preview.className = 'mt-2';
                    e.target.parentNode.appendChild(preview);
                }
                preview.innerHTML = `
                    <img src="${e.target.result}" 
                         alt="Preview" 
                         class="img-thumbnail" 
                         style="max-height: 100px;">
                    <small class="d-block text-muted mt-1">Preview gambar</small>
                `;
            };
            reader.readAsDataURL(file);
        }
    }
});

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>