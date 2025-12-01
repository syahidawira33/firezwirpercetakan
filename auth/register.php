<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: /firezwirpercetakan/index.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Validation
    $errors = [];

    // Validate required fields
    if (empty($username)) {
        $errors['username'] = "Username harus diisi";
    }
    
    if (empty($email)) {
        $errors['email'] = "Email harus diisi";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Format email tidak valid";
    }
    
    if (empty($full_name)) {
        $errors['full_name'] = "Nama lengkap harus diisi";
    }

    // Check if username already exists
    if (empty($errors['username'])) {
        $check_username = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_username->bind_param("s", $username);
        $check_username->execute();
        if ($check_username->get_result()->num_rows > 0) {
            $errors['username'] = "Username sudah digunakan";
        }
    }

    // Check if email already exists
    if (empty($errors['email'])) {
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        if ($check_email->get_result()->num_rows > 0) {
            $errors['email'] = "Email sudah terdaftar";
        }
    }

    // Validate password
    if (empty($password)) {
        $errors['password'] = "Password harus diisi";
    } elseif (strlen($password) < 6) {
        $errors['password'] = "Password minimal 6 karakter";
    }

    if (empty($confirm_password)) {
        $errors['confirm_password'] = "Konfirmasi password harus diisi";
    } elseif ($password !== $confirm_password) {
        $errors['confirm_password'] = "Password tidak cocok";
    }

    // If no errors, create user
    if (empty($errors)) {
        $hashed_password = hashPassword($password);
        
        $query = "INSERT INTO users (username, email, password, full_name, phone, address, role) 
                  VALUES (?, ?, ?, ?, ?, ?, 'customer')";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssss", $username, $email, $hashed_password, $full_name, $phone, $address);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Registrasi berhasil! Silakan login.";
            $_SESSION['flash_type'] = "success";
            header('Location: login.php');
            exit();
        } else {
            $errors['general'] = "Terjadi kesalahan. Silakan coba lagi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Firezwir Percetakan</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --ice-blue: #a0d2eb;
            --snow-white: #f0f8ff;
            --frost-cyan: #87ceeb;
            --polar-blue: #4682b4;
            --silver: #c0c0c0;
            --deep-ice: #1e90ff;
            --auth-bg: linear-gradient(135deg, #e6f7ff 0%, #f0f8ff 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--auth-bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Snow Background */
        body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><path fill="%23a0d2eb" opacity="0.1" d="M30,30 Q50,10 70,30 T90,30 T70,50 T90,70 T70,90 T50,70 T30,90 T10,70 T30,50 T10,30 T30,30 Z"/></svg>');
            animation: snowFall 20s linear infinite;
            pointer-events: none;
        }

        /* Auth Container */
        .auth-container {
            width: 100%;
            max-width: 450px;
            position: relative;
            z-index: 2;
        }

        .auth-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(160, 210, 235, 0.2);
            border: 2px solid rgba(160, 210, 235, 0.3);
            overflow: hidden;
        }

        .auth-header {
            background: linear-gradient(135deg, var(--ice-blue), var(--frost-cyan));
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .auth-header::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><path fill="%23ffffff" opacity="0.1" d="M30,30 Q50,10 70,30 T90,30 T70,50 T90,70 T70,90 T50,70 T30,90 T10,70 T30,50 T10,30 T30,30 Z"/></svg>');
            animation: snowFall 15s linear infinite;
        }

        .auth-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }

        .auth-header h1 {
            margin-bottom: 0.5rem;
            font-weight: 700;
            font-size: 1.8rem;
        }

        .auth-header p {
            margin: 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .auth-body {
            padding: 2.5rem;
        }

        /* Form Styles */
        .auth-form {
            margin-top: 1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            color: var(--polar-blue);
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid rgba(160, 210, 235, 0.3);
            border-radius: 10px;
            background: white;
            color: #333;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-control:focus {
            border-color: var(--ice-blue);
            box-shadow: 0 0 0 3px rgba(160, 210, 235, 0.1);
            outline: none;
        }

        .form-control.is-invalid {
            border-color: #dc3545;
        }

        .invalid-feedback {
            display: block;
            color: #dc3545;
            font-size: 0.85rem;
            margin-top: 0.3rem;
            display: flex;
            align-items: center;
        }

        .invalid-feedback i {
            font-size: 0.8rem;
            margin-right: 0.3rem;
        }

        /* Alert */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            border: 2px solid transparent;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            color: #721c24;
            border-color: rgba(220, 53, 69, 0.2);
        }

        .alert i {
            margin-right: 0.5rem;
        }

        /* Form Check */
        .form-check {
            margin-bottom: 1.5rem;
        }

        .form-check-input {
            margin-right: 0.5rem;
        }

        .form-check-label {
            color: #666;
            font-size: 0.9rem;
        }

        /* Links */
        .auth-link {
            color: var(--deep-ice);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .auth-link:hover {
            color: var(--polar-blue);
            text-decoration: underline;
        }

        /* Buttons */
        .auth-btn {
            position: relative;
            padding: 1rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            overflow: hidden;
            backdrop-filter: blur(10px);
            border: 2px solid transparent;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            cursor: pointer;
        }

        .auth-btn-primary {
            background: linear-gradient(135deg, var(--ice-blue), var(--frost-cyan));
            color: white;
            box-shadow: 0 8px 25px rgba(160, 210, 235, 0.3);
        }

        .auth-btn-outline {
            background: rgba(255, 255, 255, 0.9);
            color: var(--polar-blue);
            border-color: var(--ice-blue);
            box-shadow: 0 5px 15px rgba(160, 210, 235, 0.2);
        }

        .auth-btn:hover {
            transform: translateY(-3px);
            text-decoration: none !important;
        }

        .auth-btn-primary:hover {
            background: linear-gradient(135deg, var(--frost-cyan), var(--deep-ice));
            box-shadow: 0 12px 30px rgba(135, 206, 235, 0.4);
            color: white;
        }

        .auth-btn-outline:hover {
            background: var(--ice-blue);
            color: white;
            border-color: var(--ice-blue);
        }

        .auth-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* Back to Home */
        .back-home {
            text-align: center;
            margin-top: 2rem;
        }

        .back-home a {
            color: var(--polar-blue);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .back-home a:hover {
            color: var(--deep-ice);
        }

        .back-home i {
            margin-right: 0.5rem;
        }

        /* Animation */
        @keyframes snowFall {
            0% {
                background-position: 0 0;
            }
            100% {
                background-position: 0 100px;
            }
        }

        /* Responsive */
        @media (max-width: 576px) {
            .auth-header {
                padding: 2rem 1.5rem;
            }
            
            .auth-body {
                padding: 2rem 1.5rem;
            }
            
            .auth-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }
            
            .auth-header h1 {
                font-size: 1.5rem;
            }
        }

        /* Password strength */
        .password-strength {
            margin-top: 0.5rem;
        }

        .strength-bar {
            height: 4px;
            border-radius: 2px;
            background: #e9ecef;
            margin-top: 0.3rem;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .strength-weak {
            background: #dc3545;
            width: 25%;
        }

        .strength-medium {
            background: #ffc107;
            width: 50%;
        }

        .strength-strong {
            background: #28a745;
            width: 75%;
        }

        .strength-very-strong {
            background: #20c997;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h1>Daftar Akun</h1>
                <p>Bergabung dengan Firezwir Percetakan</p>
            </div>

            <div class="auth-body">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $errors['general']; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="auth-form" id="registerForm">
                    <div class="form-group">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control <?php echo isset($errors['username']) ? 'is-invalid' : ''; ?>" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                               required maxlength="50">
                        <?php if (isset($errors['username'])): ?>
                            <div class="invalid-feedback">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $errors['username']; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               required>
                        <?php if (isset($errors['email'])): ?>
                            <div class="invalid-feedback">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $errors['email']; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nama Lengkap *</label>
                        <input type="text" name="full_name" class="form-control <?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>" 
                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" 
                               required maxlength="100">
                        <?php if (isset($errors['full_name'])): ?>
                            <div class="invalid-feedback">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $errors['full_name']; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Password *</label>
                        <input type="password" name="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" 
                               required id="passwordInput" minlength="6">
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $errors['password']; ?>
                            </div>
                        <?php endif; ?>
                        <div id="passwordStrength"></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Konfirmasi Password *</label>
                        <input type="password" name="confirm_password" class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>" 
                               required id="confirmPasswordInput">
                        <?php if (isset($errors['confirm_password'])): ?>
                            <div class="invalid-feedback">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $errors['confirm_password']; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nomor Telepon</label>
                        <input type="tel" name="phone" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" 
                               maxlength="20">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Alamat</label>
                        <textarea name="address" class="form-control" rows="2" maxlength="255"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="agreeTerms" required>
                        <label class="form-check-label" for="agreeTerms">
                            Saya menyetujui <a href="/firezwirpercetakan/terms.php" class="auth-link">Syarat & Ketentuan</a> 
                            dan <a href="/firezwirpercetakan/privacy.php" class="auth-link">Kebijakan Privasi</a>
                        </label>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="auth-btn auth-btn-primary" id="submitBtn">
                            <i class="fas fa-user-plus me-2"></i>Daftar Sekarang
                        </button>
                    </div>

                    <div class="text-center">
                        <p class="mb-0">
                            Sudah punya akun? 
                            <a href="login.php" class="auth-link">Login di sini</a>
                        </p>
                    </div>
                </form>
            </div>
        </div>

        <div class="back-home">
            <a href="/firezwirpercetakan/index.php">
                <i class="fas fa-arrow-left"></i> Kembali ke Beranda
            </a>
        </div>
    </div>

    <script>
        // Password strength indicator
        const passwordInput = document.getElementById('passwordInput');
        const confirmInput = document.getElementById('confirmPasswordInput');
        const passwordStrength = document.getElementById('passwordStrength');
        const registerForm = document.getElementById('registerForm');
        const submitBtn = document.getElementById('submitBtn');

        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                updatePasswordStrength(this.value);
                checkPasswordMatch(passwordInput.value, confirmInput.value);
            });
        }

        if (confirmInput && passwordInput) {
            confirmInput.addEventListener('input', function() {
                checkPasswordMatch(passwordInput.value, this.value);
            });
        }

        function updatePasswordStrength(password) {
            let strength = 0;
            let feedback = '';
            
            // Remove existing strength indicator
            if (passwordStrength) {
                passwordStrength.innerHTML = '';
            }

            if (password.length > 0) {
                // Calculate strength
                if (password.length >= 6) strength++;
                if (password.length >= 8) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^A-Za-z0-9]/.test(password)) strength++;

                let strengthClass = 'strength-weak';
                let strengthText = 'Lemah';
                let strengthColor = '#dc3545';

                if (strength >= 3) {
                    strengthClass = 'strength-medium';
                    strengthText = 'Sedang';
                    strengthColor = '#ffc107';
                }
                if (strength >= 4) {
                    strengthClass = 'strength-strong';
                    strengthText = 'Kuat';
                    strengthColor = '#28a745';
                }
                if (strength >= 5) {
                    strengthClass = 'strength-very-strong';
                    strengthText = 'Sangat Kuat';
                    strengthColor = '#20c997';
                }

                const indicator = document.createElement('div');
                indicator.className = 'password-strength';
                indicator.innerHTML = `
                    <small style="color: ${strengthColor}; font-weight: 500;">Kekuatan password: ${strengthText}</small>
                    <div class="strength-bar">
                        <div class="strength-fill ${strengthClass}"></div>
                    </div>
                `;

                if (passwordStrength) {
                    passwordStrength.appendChild(indicator);
                }
            }
        }

        function checkPasswordMatch(password, confirmPassword) {
            const existingError = confirmInput.parentNode.querySelector('.invalid-feedback.dynamic');
            if (existingError) {
                existingError.remove();
            }

            if (confirmPassword.length > 0) {
                if (password !== confirmPassword) {
                    confirmInput.classList.add('is-invalid');
                    showConfirmPasswordError('Password tidak cocok');
                } else {
                    confirmInput.classList.remove('is-invalid');
                }
            } else {
                confirmInput.classList.remove('is-invalid');
            }
        }

        function showConfirmPasswordError(message) {
            const errorDiv = document.createElement('div');
            errorDiv.className = 'invalid-feedback dynamic';
            errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i>${message}`;
            
            confirmInput.parentNode.appendChild(errorDiv);
        }

        // Form submission loading state
        if (registerForm) {
            registerForm.addEventListener('submit', function(e) {
                const password = passwordInput.value;
                const confirmPassword = confirmInput.value;
                
                // Final validation
                if (password !== confirmPassword) {
                    e.preventDefault();
                    checkPasswordMatch(password, confirmPassword);
                    return;
                }
                
                if (password.length < 6) {
                    e.preventDefault();
                    return;
                }

                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
                    submitBtn.disabled = true;
                }
            });
        }

        // Real-time validation
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
        });

        function validateField(field) {
            const value = field.value.trim();
            const fieldName = field.name;
            
            // Remove existing dynamic errors
            const existingError = field.parentNode.querySelector('.invalid-feedback.dynamic');
            if (existingError) {
                existingError.remove();
            }

            // Validation rules
            if (field.required && !value) {
                showFieldError(field, 'Field ini harus diisi');
                return;
            }

            switch(fieldName) {
                case 'email':
                    if (value && !isValidEmail(value)) {
                        showFieldError(field, 'Format email tidak valid');
                    }
                    break;
                case 'password':
                    if (value && value.length < 6) {
                        showFieldError(field, 'Password minimal 6 karakter');
                    }
                    break;
                case 'username':
                    if (value && !/^[a-zA-Z0-9_]+$/.test(value)) {
                        showFieldError(field, 'Username hanya boleh mengandung huruf, angka, dan underscore');
                    }
                    break;
            }
        }

        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        function showFieldError(field, message) {
            field.classList.add('is-invalid');
            const errorDiv = document.createElement('div');
            errorDiv.className = 'invalid-feedback dynamic';
            errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i>${message}`;
            field.parentNode.appendChild(errorDiv);
        }

        // Initialize password strength on page load if there's already a value
        document.addEventListener('DOMContentLoaded', function() {
            if (passwordInput && passwordInput.value) {
                updatePasswordStrength(passwordInput.value);
            }
        });
    </script>
</body>
</html>