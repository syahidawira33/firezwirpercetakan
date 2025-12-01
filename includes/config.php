<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_firezwir');

// Website configuration
define('SITE_NAME', 'Firezwir Percetakan');
define('SITE_URL', 'http://localhost/firezwirpercetakan');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

// Create database connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ==================== CORE FUNCTIONS ====================

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /firezwirpercetakan/auth/login.php');
        exit();
    }
}

/**
 * Redirect if not admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: /firezwirpercetakan/index.php');
        exit();
    }
}

/**
 * Verify password with hash
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Get cart count for current user
 */
function getCartCount() {
    global $conn;
    
    if (!isset($_SESSION['user_id'])) {
        return 0;
    }
    
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT SUM(quantity) as total_count FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['total_count'] ?? 0;
}

/**
 * Generate order ID (FZ202501010001)
 */
function generateOrderId() {
    return 'FZ' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Generate order number (ORD-20250101-ABC123)
 */
function generateOrderNumber() {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $random_string = '';
    for ($i = 0; $i < 6; $i++) {
        $random_string .= $characters[rand(0, strlen($characters) - 1)];
    }
    return 'ORD-' . date('Ymd') . '-' . $random_string;
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Get cart items for current user
 */
function getCartItems() {
    global $conn;
    
    if (!isset($_SESSION['user_id'])) {
        return [];
    }
    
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

/**
 * Calculate cart total
 */
function calculateCartTotal() {
    $cart_items = getCartItems();
    $total = 0;
    
    foreach ($cart_items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    return $total;
}

/**
 * Clear user's cart
 */
function clearCart() {
    global $conn;
    
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    return $stmt->execute();
}

/**
 * Clear specific user's cart
 */
function clearUserCart($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    return $stmt->execute();
}

/**
 * Enhanced file upload function
 */
function uploadFiles($files, $type, $max_files = 10) {
    $upload_dir = "uploads/$type/";
    $uploaded_files = [];
    
    // Create directory if not exists
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Validation
    $allowed_types = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg', 
        'png' => 'image/png',
        'pdf' => 'application/pdf',
        'ai' => 'application/illustrator',
        'psd' => 'image/vnd.adobe.photoshop',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    
    $max_size = ($type === 'payment_files') ? 5 * 1024 * 1024 : 10 * 1024 * 1024;
    
    $file_count = is_array($files['name']) ? count($files['name']) : 1;
    
    for ($i = 0; $i < $file_count && count($uploaded_files) < $max_files; $i++) {
        $file_name = is_array($files['name']) ? $files['name'][$i] : $files['name'];
        $file_tmp = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
        $file_size = is_array($files['size']) ? $files['size'][$i] : $files['size'];
        $file_error = is_array($files['error']) ? $files['error'][$i] : $files['error'];
        
        if ($file_error === UPLOAD_ERR_OK) {
            // Validate file size
            if ($file_size > $max_size) {
                continue;
            }
            
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Validate file type
            if (!array_key_exists($file_ext, $allowed_types)) {
                continue;
            }
            
            // Generate safe file name
            $safe_name = preg_replace("/[^a-zA-Z0-9\._-]/", "_", pathinfo($file_name, PATHINFO_FILENAME));
            $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
            $file_path = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $file_path)) {
                $uploaded_files[] = [
                    'original_name' => $file_name,
                    'saved_name' => $new_file_name,
                    'file_path' => $file_path,
                    'file_size' => $file_size,
                    'file_type' => $file_ext,
                    'uploaded_at' => date('Y-m-d H:i:s')
                ];
            }
        }
    }
    
    return !empty($uploaded_files) ? $uploaded_files : false;
}

/**
 * Process checkout function - FIXED VERSION
 */
function processCheckout() {
    global $conn;
    
    // Validate required fields
    $required_fields = ['customer_name', 'customer_phone', 'customer_address', 'payment_method'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            return ['success' => false, 'message' => 'Semua field wajib diisi!'];
        }
    }
    
    // Validate cart
    $cart_items = getCartItems();
    if (empty($cart_items)) {
        return ['success' => false, 'message' => 'Keranjang belanja kosong!'];
    }
    
    try {
        $conn->begin_transaction();
        
        // Handle file uploads
        $design_files_data = [];
        $payment_proof_data = null;
        
        // Upload design files - FIXED: menggunakan 'customer_files'
        if (!empty($_FILES['design_files']['name'][0])) {
            $design_files = uploadFiles($_FILES['design_files'], 'customer_files', 10);
            if ($design_files) {
                $design_files_data = $design_files;
            } else {
                return ['success' => false, 'message' => 'Gagal mengupload file desain! Pastikan format file sesuai (JPG, PNG, PDF, AI, PSD, DOC, DOCX) dan ukuran maksimal 10MB per file.'];
            }
        } else {
            return ['success' => false, 'message' => 'Harap upload file desain untuk pesanan Anda!'];
        }
        
        // Upload payment proof - FIXED: menggunakan 'payment_files'
        if (!empty($_FILES['payment_proof']['name'])) {
            $payment_proof = uploadFiles($_FILES['payment_proof'], 'payment_files', 1);
            if ($payment_proof) {
                // Simpan hanya file_path string, bukan array
                $payment_proof_data = $payment_proof[0]['file_path'];
            } else {
                return ['success' => false, 'message' => 'Gagal mengupload bukti pembayaran! Pastikan format file sesuai (JPG, PNG, PDF) dan ukuran maksimal 5MB.'];
            }
        } else {
            return ['success' => false, 'message' => 'Harap upload bukti pembayaran!'];
        }
        
        // Generate order identifiers
        $order_code = generateOrderId();
        $order_number = generateOrderNumber();
        $user_id = $_SESSION['user_id'];
        $user_email = $_SESSION['user_email'];
        
        // Calculate total with admin fee
        $subtotal = calculateCartTotal();
        $admin_fee = 5000;
        $total_amount = $subtotal + $admin_fee;
        
        // Insert order - FIXED: tambah field yang diperlukan
        $stmt = $conn->prepare("INSERT INTO orders 
            (order_code, order_number, user_id, customer_name, customer_email, 
             customer_phone, customer_address, notes, total_amount, payment_method, 
             payment_proof, status, payment_status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending')");
        
        $special_instructions = $_POST['special_instructions'] ?? '';
        
        $stmt->bind_param("ssissssdsss", 
            $order_code, $order_number, $user_id, 
            $_POST['customer_name'], $user_email, $_POST['customer_phone'],
            $_POST['customer_address'], $special_instructions, $total_amount,
            $_POST['payment_method'], $payment_proof_data
        );
        
        if (!$stmt->execute()) {
            throw new Exception("Gagal membuat order: " . $stmt->error);
        }
        
        $order_db_id = $conn->insert_id;
        $stmt->close();
        
        // Insert order items with design files - FIXED: simpan JSON design files
        foreach ($cart_items as $item) {
            // Simpan design files sebagai JSON
            $customer_file_json = !empty($design_files_data) ? json_encode($design_files_data) : null;
            
            $stmt = $conn->prepare("INSERT INTO order_items 
                (order_id, product_id, product_name, price, quantity, subtotal, customer_file, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $subtotal_item = $item['price'] * $item['quantity'];
            
            $stmt->bind_param("iisdiiss", 
                $order_db_id, $item['product_id'], $item['name'], 
                $item['price'], $item['quantity'], $subtotal_item,
                $customer_file_json, $special_instructions
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Gagal menambahkan item order: " . $stmt->error);
            }
            $stmt->close();
        }
        
        // Clear cart
        clearUserCart($user_id);
        
        $conn->commit();
        
        return [
            'success' => true, 
            'order_id' => $order_db_id, 
            'order_code' => $order_code,
            'order_number' => $order_number
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Checkout Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan sistem. Silakan coba lagi.'];
    }
}

/**
 * Ensure upload directories exist
 */
function ensureUploadDirs() {
    $dirs = [
        'uploads/customer_files',
        'uploads/payment_files',
        'uploads/designs',
        'uploads/payments'
    ];
    
    foreach ($dirs as $dir) {
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
    }
}

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get user by ID
 */
function getUserById($userId) {
    global $conn;
    $stmt = $conn->prepare("SELECT id, username, email, full_name, phone, address, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Get product by ID
 */
function getProductById($productId) {
    global $conn;
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ? AND p.is_active = 1");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Get featured products
 */
function getFeaturedProducts($limit = 6) {
    global $conn;
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_featured = 1 AND p.is_active = 1 ORDER BY p.created_at DESC LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    return $products;
}

/**
 * Get all categories
 */
function getCategories() {
    global $conn;
    $result = $conn->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");
    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    return $categories;
}

/**
 * Register new user
 */
function registerUser($username, $email, $password, $full_name = null, $phone = null, $address = null) {
    global $conn;
    
    // Check if user already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->bind_param("ss", $email, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return ['success' => false, 'message' => 'Email atau username sudah terdaftar'];
    }
    
    // Hash password
    $hashed_password = hashPassword($password);
    
    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, address, role) VALUES (?, ?, ?, ?, ?, ?, 'user')");
    $stmt->bind_param("ssssss", $username, $email, $hashed_password, $full_name, $phone, $address);
    
    if ($stmt->execute()) {
        return ['success' => true, 'user_id' => $conn->insert_id];
    } else {
        return ['success' => false, 'message' => 'Gagal mendaftarkan user: ' . $stmt->error];
    }
}

/**
 * Login user
 */
function loginUser($email_or_username, $password) {
    global $conn;
    
    // Get user by email or username
    $stmt = $conn->prepare("SELECT id, username, email, password, role, full_name FROM users WHERE email = ? OR username = ?");
    $stmt->bind_param("ss", $email_or_username, $email_or_username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'Email/username atau password salah'];
    }
    
    $user = $result->fetch_assoc();
    
    // Verify password
    if (!verifyPassword($password, $user['password'])) {
        return ['success' => false, 'message' => 'Email/username atau password salah'];
    }
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_username'] = $user['username'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_fullname'] = $user['full_name'];
    
    return ['success' => true, 'user' => $user];
}

/**
 * Logout user
 */
function logoutUser() {
    session_destroy();
    session_start(); // Start new session if needed after destroy
}
?>