<?php
$page_title = "Kelola User - Admin Panel";
$page_css = "admin-users-winter.css";
$page_js = "admin-users-winter.js";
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
            case 'add_user':
                addUser();
                break;
            case 'update_user':
                updateUser();
                break;
            case 'delete_user':
                deleteUser();
                break;
            case 'toggle_active':
                toggleUserActive();
                break;
            case 'change_role':
                changeUserRole();
                break;
        }
    }
}

// Function to add user
function addUser() {
    global $conn;
    
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $role = $_POST['role'] ?? 'customer';
    
    // Validation
    $errors = [];
    
    // Check if username already exists
    $check_username = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check_username->bind_param("s", $username);
    $check_username->execute();
    if ($check_username->get_result()->num_rows > 0) {
        $errors['username'] = "Username sudah digunakan";
    }
    
    // Check if email already exists
    $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check_email->bind_param("s", $email);
    $check_email->execute();
    if ($check_email->get_result()->num_rows > 0) {
        $errors['email'] = "Email sudah terdaftar";
    }
    
    // Validate password
    if (strlen($password) < 6) {
        $errors['password'] = "Password minimal 6 karakter";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO users (username, email, password, full_name, phone, address, role) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssssss", $username, $email, $hashed_password, $full_name, $phone, $address, $role);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "User berhasil ditambahkan!";
            $_SESSION['flash_type'] = "success";
        } else {
            $_SESSION['flash_message'] = "Error: " . $stmt->error;
            $_SESSION['flash_type'] = "danger";
        }
    } else {
        $_SESSION['flash_message'] = "Error: " . implode(", ", $errors);
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: users.php');
    exit();
}

// Function to update user
function updateUser() {
    global $conn;
    
    $user_id = intval($_POST['user_id']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    // Check if username already exists (excluding current user)
    $check_username = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $check_username->bind_param("si", $username, $user_id);
    $check_username->execute();
    if ($check_username->get_result()->num_rows > 0) {
        $_SESSION['flash_message'] = "Error: Username sudah digunakan";
        $_SESSION['flash_type'] = "danger";
        header('Location: users.php');
        exit();
    }
    
    // Check if email already exists (excluding current user)
    $check_email = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $check_email->bind_param("si", $email, $user_id);
    $check_email->execute();
    if ($check_email->get_result()->num_rows > 0) {
        $_SESSION['flash_message'] = "Error: Email sudah terdaftar";
        $_SESSION['flash_type'] = "danger";
        header('Location: users.php');
        exit();
    }
    
    $query = "UPDATE users SET username = ?, email = ?, full_name = ?, phone = ?, address = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssssi", $username, $email, $full_name, $phone, $address, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "User berhasil diupdate!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: users.php');
    exit();
}

// Function to delete user
function deleteUser() {
    global $conn;
    
    $user_id = intval($_POST['user_id']);
    
    // Prevent admin from deleting themselves
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['flash_message'] = "Error: Tidak bisa menghapus akun sendiri!";
        $_SESSION['flash_type'] = "danger";
        header('Location: users.php');
        exit();
    }
    
    $query = "DELETE FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "User berhasil dihapus!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: users.php');
    exit();
}

// Function to toggle user active status
function toggleUserActive() {
    global $conn;
    
    $user_id = intval($_POST['user_id']);
    $current_status = intval($_POST['current_status']);
    $new_status = $current_status ? 0 : 1;
    
    // Prevent admin from deactivating themselves
    if ($user_id == $_SESSION['user_id'] && $new_status == 0) {
        $_SESSION['flash_message'] = "Error: Tidak bisa menonaktifkan akun sendiri!";
        $_SESSION['flash_type'] = "danger";
        header('Location: users.php');
        exit();
    }
    
    $query = "UPDATE users SET is_active = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $new_status, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Status user berhasil diubah!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: users.php');
    exit();
}

// Function to change user role
function changeUserRole() {
    global $conn;
    
    $user_id = intval($_POST['user_id']);
    $new_role = $_POST['role'];
    
    // Prevent admin from changing their own role
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['flash_message'] = "Error: Tidak bisa mengubah role akun sendiri!";
        $_SESSION['flash_type'] = "danger";
        header('Location: users.php');
        exit();
    }
    
    $query = "UPDATE users SET role = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $new_role, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Role user berhasil diubah!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Error: " . $stmt->error;
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: users.php');
    exit();
}

// Get filter parameters
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query for users
$query = "SELECT * FROM users WHERE 1=1";
$count_query = "SELECT COUNT(*) as total FROM users WHERE 1=1";
$params = [];
$types = '';

// Apply filters
if (!empty($role_filter)) {
    $query .= " AND role = ?";
    $count_query .= " AND role = ?";
    $params[] = $role_filter;
    $types .= 's';
}

if (!empty($status_filter)) {
    $query .= " AND is_active = ?";
    $count_query .= " AND is_active = ?";
    $params[] = $status_filter;
    $types .= 'i';
}

if (!empty($search)) {
    $query .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $count_query .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

$query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Get users
$stmt = $conn->prepare($query);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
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
$total_users = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_users / $limit);

// Get user statistics
$stats_query = "SELECT 
    COUNT(*) as total_users,
    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_users,
    SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) as customer_users,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_users,
    SUM(CASE WHEN last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as recent_users
    FROM users";
$stats_result = $conn->query($stats_query);
$user_stats = $stats_result->fetch_assoc();
?>

<!-- Winter Admin Header -->
<section class="page-header winter-admin-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1><i class="fas fa-users me-3"></i>Kelola User</h1>
                <p class="lead">Manage semua user dan akses sistem</p>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="winter-admin-actions">
                    <button class="winter-btn winter-btn-outline me-2" data-bs-toggle="modal" data-bs-target="#filterModal">
                        <i class="fas fa-filter me-2"></i>Filter
                    </button>
                    <button class="winter-btn winter-btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fas fa-user-plus me-2"></i>Tambah User
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container winter-admin-users py-4">
    <!-- User Statistics -->
    <div class="row mb-5">
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card primary">
                <div class="winter-stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $user_stats['total_users']; ?></h3>
                    <span>Total User</span>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card warning">
                <div class="winter-stat-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $user_stats['admin_users']; ?></h3>
                    <span>Admin</span>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card info">
                <div class="winter-stat-icon">
                    <i class="fas fa-user"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $user_stats['customer_users']; ?></h3>
                    <span>Customer</span>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card success">
                <div class="winter-stat-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $user_stats['active_users']; ?></h3>
                    <span>Aktif</span>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card danger">
                <div class="winter-stat-icon">
                    <i class="fas fa-user-times"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $user_stats['inactive_users']; ?></h3>
                    <span>Nonaktif</span>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-4">
            <div class="winter-stat-card secondary">
                <div class="winter-stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="winter-stat-info">
                    <h3><?php echo $user_stats['recent_users']; ?></h3>
                    <span>Aktif 7 Hari</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Users Table -->
    <div class="row">
        <div class="col-12">
            <div class="winter-table-card">
                <div class="winter-card-header">
                    <h5><i class="fas fa-list me-2"></i>Daftar User</h5>
                    <div class="winter-table-actions">
                        <span class="badge bg-primary">Total: <?php echo $total_users; ?> user</span>
                    </div>
                </div>
                <div class="winter-card-body">
                    <!-- Active Filters -->
                    <?php if ($role_filter || $status_filter || $search): ?>
                    <div class="winter-active-filters mb-3">
                        <small class="text-muted me-2">Filter aktif:</small>
                        <?php if ($role_filter): ?>
                            <span class="badge bg-info me-1">
                                Role: <?php echo ucfirst($role_filter); ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['role' => ''])); ?>" class="text-white ms-1">×</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($status_filter): ?>
                            <span class="badge bg-info me-1">
                                Status: <?php echo $status_filter ? 'Aktif' : 'Nonaktif'; ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['status' => ''])); ?>" class="text-white ms-1">×</a>
                            </span>
                        <?php endif; ?>
                        <?php if ($search): ?>
                            <span class="badge bg-info me-1">
                                Pencarian: <?php echo htmlspecialchars($search); ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="text-white ms-1">×</a>
                            </span>
                        <?php endif; ?>
                        <a href="users.php" class="btn btn-sm btn-outline-secondary">Clear All</a>
                    </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table winter-table" id="usersTable">
                            <thead>
                                <tr>
                                    <th width="60">ID</th>
                                    <th>User</th>
                                    <th>Kontak</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Login Terakhir</th>
                                    <th>Tanggal Daftar</th>
                                    <th width="120">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <i class="fas fa-users fa-3x mb-3 text-muted"></i>
                                            <p class="text-muted mb-0">Belum ada user</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <strong>#<?php echo $user['id']; ?></strong>
                                        </td>
                                        <td>
                                            <div class="winter-user-info">
                                                <div class="winter-user-avatar">
                                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                                </div>
                                                <div class="winter-user-details">
                                                    <strong><?php echo $user['username']; ?></strong>
                                                    <small class="text-muted d-block"><?php echo $user['full_name']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="winter-contact-info">
                                                <small class="d-block"><?php echo $user['email']; ?></small>
                                                <?php if ($user['phone']): ?>
                                                    <small class="text-muted"><?php echo $user['phone']; ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="change_role">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <select name="role" class="winter-role-select winter-role-<?php echo $user['role']; ?>" 
                                                        onchange="this.form.submit()" 
                                                        <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                                    <option value="customer" <?php echo $user['role'] === 'customer' ? 'selected' : ''; ?>>Customer</option>
                                                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="toggle_active">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $user['is_active']; ?>">
                                                <button type="submit" class="winter-status-toggle <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>"
                                                        <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                                    <span class="winter-toggle-slider"></span>
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="winter-login-info">
                                                <?php if ($user['last_login']): ?>
                                                    <small class="d-block"><?php echo date('d M Y', strtotime($user['last_login'])); ?></small>
                                                    <small class="text-muted"><?php echo date('H:i', strtotime($user['last_login'])); ?></small>
                                                <?php else: ?>
                                                    <small class="text-muted">Belum login</small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <small><?php echo date('d M Y', strtotime($user['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="winter-action-buttons">
                                                <button class="winter-btn winter-btn-outline btn-sm" 
                                                        onclick="editUser(<?php echo $user['id']; ?>)"
                                                        data-bs-toggle="tooltip" title="Edit User">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus user ini?')">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" class="winter-btn winter-btn-danger btn-sm"
                                                            data-bs-toggle="tooltip" title="Hapus User"
                                                            <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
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

<!-- Add User Modal -->
<div class="modal fade winter-modal" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addUserModalLabel">
                    <i class="fas fa-user-plus me-2"></i>Tambah User Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="addUserForm">
                <input type="hidden" name="action" value="add_user">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Username *</label>
                                <input type="text" name="username" class="winter-form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Email *</label>
                                <input type="email" name="email" class="winter-form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Password *</label>
                                <input type="password" name="password" class="winter-form-control" required minlength="6">
                                <small class="form-text text-muted">Minimal 6 karakter</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Role *</label>
                                <select name="role" class="winter-form-control" required>
                                    <option value="customer">Customer</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="winter-form-group">
                        <label class="winter-form-label">Nama Lengkap *</label>
                        <input type="text" name="full_name" class="winter-form-control" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Nomor Telepon</label>
                                <input type="tel" name="phone" class="winter-form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Alamat</label>
                                <textarea name="address" class="winter-form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="winter-btn winter-btn-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="winter-btn winter-btn-primary">
                        <i class="fas fa-save me-2"></i>Simpan User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade winter-modal" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editUserModalLabel">
                    <i class="fas fa-edit me-2"></i>Edit User
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editUserForm">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" id="editUserId">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Username *</label>
                                <input type="text" name="username" id="editUsername" class="winter-form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Email *</label>
                                <input type="email" name="email" id="editEmail" class="winter-form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="winter-form-group">
                        <label class="winter-form-label">Nama Lengkap *</label>
                        <input type="text" name="full_name" id="editFullName" class="winter-form-control" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Nomor Telepon</label>
                                <input type="tel" name="phone" id="editPhone" class="winter-form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="winter-form-group">
                                <label class="winter-form-label">Alamat</label>
                                <textarea name="address" id="editAddress" class="winter-form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="winter-btn winter-btn-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="winter-btn winter-btn-primary">
                        <i class="fas fa-save me-2"></i>Update User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Filter Modal -->
<div class="modal fade winter-modal" id="filterModal" tabindex="-1" aria-labelledby="filterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="filterModalLabel">
                    <i class="fas fa-filter me-2"></i>Filter User
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="GET" action="">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="winter-form-label">Role</label>
                            <select name="role" class="winter-form-control">
                                <option value="">Semua Role</option>
                                <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                <option value="customer" <?php echo $role_filter === 'customer' ? 'selected' : ''; ?>>Customer</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="winter-form-label">Status</label>
                            <select name="status" class="winter-form-control">
                                <option value="">Semua Status</option>
                                <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Aktif</option>
                                <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="winter-form-label">Pencarian</label>
                            <input type="text" name="search" class="winter-form-control" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Cari berdasarkan username, email, atau nama...">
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

<?php require_once '../includes/footer.php'; ?>

<script>
// Function to edit user
function editUser(userId) {
    // Fetch user data via AJAX
    fetch(`../api/get_user.php?id=${userId}`)
        .then(response => response.json())
        .then(user => {
            // Fill form fields
            document.getElementById('editUserId').value = user.id;
            document.getElementById('editUsername').value = user.username;
            document.getElementById('editEmail').value = user.email;
            document.getElementById('editFullName').value = user.full_name;
            document.getElementById('editPhone').value = user.phone || '';
            document.getElementById('editAddress').value = user.address || '';
            
            // Show modal
            const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
            editModal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading user data');
        });
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Add search functionality
function addSearchInput() {
    const tableActions = document.querySelector('.winter-table-actions');
    if (tableActions && !document.getElementById('searchInput')) {
        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.id = 'searchInput';
        searchInput.placeholder = 'Cari user...';
        searchInput.className = 'winter-form-control winter-search-input';
        searchInput.style.width = '200px';
        searchInput.value = '<?php echo htmlspecialchars($search); ?>';
        searchInput.oninput = function() {
            // Implement live search if needed
        };
        
        tableActions.prepend(searchInput);
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    addSearchInput();
});
</script>