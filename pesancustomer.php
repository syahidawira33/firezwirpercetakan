<?php
session_start();
require_once 'includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Get user's sent messages
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Query untuk mendapatkan pesan yang dikirim user
$query = "SELECT * FROM contact_messages WHERE user_id = ? OR email = ? ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("isii", $user_id, $user_email, $limit, $offset);
$stmt->execute();
$messages_result = $stmt->get_result();

$user_messages = [];
while ($row = $messages_result->fetch_assoc()) {
    $user_messages[] = $row;
}

// Query untuk mendapatkan balasan admin
$replies_query = "SELECT cr.*, u.full_name as admin_name 
                  FROM contact_replies cr 
                  JOIN contact_messages cm ON cr.message_id = cm.id 
                  JOIN users u ON cr.admin_id = u.id 
                  WHERE cm.user_id = ? OR cm.email = ? 
                  ORDER BY cr.created_at DESC";
$replies_stmt = $conn->prepare($replies_query);
$replies_stmt->bind_param("is", $user_id, $user_email);
$replies_stmt->execute();
$replies_result = $replies_stmt->get_result();

$admin_replies = [];
while ($row = $replies_result->fetch_assoc()) {
    $admin_replies[] = $row;
}

// Count total messages for pagination
$count_query = "SELECT COUNT(*) as total FROM contact_messages WHERE user_id = ? OR email = ?";
$count_stmt = $conn->prepare($count_query);
$count_stmt->bind_param("is", $user_id, $user_email);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_messages = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_messages / $limit);

// Get message stats for user
$stats_query = "SELECT 
    COUNT(*) as total_sent,
    SUM(CASE WHEN is_replied = 1 THEN 1 ELSE 0 END) as replied_messages,
    SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as recent_messages
    FROM contact_messages 
    WHERE user_id = ? OR email = ?";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("is", $user_id, $user_email);
$stats_stmt->execute();
$message_stats = $stats_stmt->get_result()->fetch_assoc() ?? [
    'total_sent' => 0,
    'replied_messages' => 0,
    'recent_messages' => 0
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Saya - Firezwir Percetakan</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    
    <style>
        :root {
            --premium-gold: #FFD700;
            --premium-silver: #C0C0C0;
            --premium-bronze: #CD7F32;
            --deep-space: #0f1419;
            --galaxy-blue: #1a237e;
            --neon-cyan: #00e5ff;
            --neon-purple: #9c27b0;
            --electric-blue: #2979ff;
            --cosmic-purple: #7b1fa2;
            --stardust: rgba(255, 255, 255, 0.1);
            --nebula: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --supernova: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --blackhole: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--blackhole);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
            color: white;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.2) 0%, transparent 50%);
            pointer-events: none;
            z-index: -2;
        }

        .cosmic-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .particle {
            position: absolute;
            background: white;
            border-radius: 50%;
            animation: float 6s infinite ease-in-out;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .premium-header {
            background: var(--nebula);
            padding: 4rem 0;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 50px rgba(0, 0, 0, 0.5);
        }

        .premium-header::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 200%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(255, 255, 255, 0.1), 
                transparent);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .cosmic-back-btn {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 1rem 2rem;
            border-radius: 15px;
            font-weight: 600;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .cosmic-back-btn::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: left 0.6s;
        }

        .cosmic-back-btn:hover::before {
            left: 100%;
        }

        .cosmic-back-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
        }

        .galaxy-stat-card {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            padding: 2.5rem 2rem;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }

        .galaxy-stat-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--supernova);
        }

        .galaxy-stat-card::after {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            transition: all 0.6s;
            opacity: 0;
        }

        .galaxy-stat-card:hover::after {
            opacity: 1;
            animation: galacticShine 1.5s;
        }

        @keyframes galacticShine {
            0% { transform: rotate(45deg) translateX(-100%); }
            100% { transform: rotate(45deg) translateX(100%); }
        }

        .galaxy-stat-card:hover {
            transform: translateY(-10px) scale(1.03);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .galaxy-stat-icon {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            font-size: 2.2rem;
            color: white;
            position: relative;
            transition: all 0.4s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .galaxy-stat-card:hover .galaxy-stat-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .galaxy-stat-card.primary .galaxy-stat-icon { 
            background: var(--nebula);
        }
        .galaxy-stat-card.success .galaxy-stat-icon { 
            background: var(--supernova);
        }
        .galaxy-stat-card.info .galaxy-stat-icon { 
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .cosmic-message-card {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        .cosmic-message-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, 
                rgba(102, 126, 234, 0.1), 
                rgba(118, 75, 162, 0.1));
            border-radius: 18px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .cosmic-message-card:hover::before {
            opacity: 1;
        }

        .cosmic-message-card:hover {
            transform: translateY(-8px) scale(1.01);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .cosmic-message-card.replied {
            border-left: 6px solid #00e676;
        }

        .cosmic-message-card.pending {
            border-left: 6px solid #ff9100;
        }

        .stellar-reply-card {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.08) 0%, 
                rgba(255, 255, 255, 0.03) 100%);
            backdrop-filter: blur(15px);
            border-radius: 15px;
            padding: 2rem;
            margin: 1.5rem 0;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-left: 4px solid var(--neon-cyan);
            position: relative;
            overflow: hidden;
        }

        .cosmic-sender-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.4rem;
            background: var(--nebula);
            color: white;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
        }

        .cosmic-message-card:hover .cosmic-sender-avatar {
            transform: scale(1.1) rotate(5deg);
        }

        .nebula-badge {
            background: var(--supernova);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .cosmic-table-card {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
        }

        .cosmic-table-card .card-header {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.15) 0%, 
                rgba(255, 255, 255, 0.1) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding: 2rem;
            backdrop-filter: blur(10px);
        }

        .cosmic-pagination .page-link {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            margin: 0 0.3rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .cosmic-pagination .page-link:hover {
            background: var(--nebula);
            border-color: var(--electric-blue);
            transform: translateY(-2px);
        }

        .cosmic-pagination .page-item.active .page-link {
            background: var(--supernova);
            border-color: var(--neon-purple);
            box-shadow: 0 5px 20px rgba(156, 39, 176, 0.4);
        }

        .cosmic-alert {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-left: 4px solid;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }

        .quantum-reply-form {
            border-top: 2px solid rgba(255, 255, 255, 0.2);
            padding-top: 2rem;
            margin-top: 2rem;
        }

        .quantum-reply-form .stellar-reply-card {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.12) 0%, 
                rgba(255, 255, 255, 0.06) 100%);
            border-left: 4px solid var(--electric-blue);
        }

        .cosmic-btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 15px;
            font-weight: 600;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            text-decoration: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            font-size: 1rem;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .cosmic-btn::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: left 0.6s;
        }

        .cosmic-btn:hover::before {
            left: 100%;
        }

        .cosmic-btn-primary { 
            background: var(--nebula);
            color: white;
        }
        .cosmic-btn-success { 
            background: var(--supernova);
            color: white;
        }

        .cosmic-btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 12px;
            color: white;
            padding: 0.8rem 1rem;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--electric-blue);
            box-shadow: 0 0 0 0.3rem rgba(41, 121, 255, 0.25);
            color: white;
            transform: translateY(-2px);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }

        /* Advanced Animations */
        @keyframes cosmicPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .cosmic-pulse {
            animation: cosmicPulse 2s infinite;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .premium-header {
                padding: 3rem 0;
            }
            
            .cosmic-message-header {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .galaxy-stat-card {
                padding: 2rem 1.5rem;
            }
            
            .cosmic-message-card {
                padding: 2rem;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 12px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--nebula);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--supernova);
        }

        /* Text Selection */
        ::selection {
            background: var(--electric-blue);
            color: white;
        }
    </style>
</head>
<body>

    <!-- Cosmic Particles Background -->
    <div class="cosmic-particles" id="particles"></div>

    <!-- Premium Cosmic Header -->
    <section class="premium-header">
        <div class="container">
            <a href="index.php" class="cosmic-back-btn animate__animated animate__fadeInLeft">
                <i class="fas fa-arrow-left me-2"></i> 
                <span>Kembali ke Beranda</span>
                <i class="fas fa-rocket ms-2"></i>
            </a>
            
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-4 fw-bold mb-3 animate__animated animate__fadeInDown">
                        <i class="fas fa-comments me-3 cosmic-pulse"></i>Pesan Saya
                    </h1>
                    <p class="lead mb-0 opacity-75 animate__animated animate__fadeInUp">
                        Jelajahi riwayat percakapan Anda dengan tim support kami
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="d-flex align-items-center justify-content-end animate__animated animate__fadeInRight">
                        <div class="cosmic-sender-avatar me-3">
                            <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                        </div>
                        <div class="text-white">
                            <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($user_name); ?></h6>
                            <small class="opacity-75"><?php echo htmlspecialchars($user_email); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container cosmic-customer-messages py-4">
        <!-- Flash Messages -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="cosmic-alert alert-<?php echo $_SESSION['flash_type'] ?? 'info'; ?> alert-dismissible fade show animate__animated animate__bounceIn">
                <div class="d-flex align-items-center">
                    <i class="fas fa-bell me-3 fs-4"></i>
                    <div class="flex-grow-1">
                        <?php echo $_SESSION['flash_message']; ?>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                </div>
            </div>
            <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
        <?php endif; ?>

        <!-- Galaxy Statistics -->
        <div class="row mb-5">
            <div class="col-xl-4 col-md-4 col-6 mb-4">
                <div class="galaxy-stat-card primary animate__animated animate__fadeInUp" style="animation-delay: 0.1s">
                    <div class="galaxy-stat-icon">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <div class="galaxy-stat-info">
                        <h2 class="display-6 fw-bold mb-2"><?php echo $message_stats['total_sent']; ?></h2>
                        <span class="opacity-75">Total Pesan Dikirim</span>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-4 col-6 mb-4">
                <div class="galaxy-stat-card success animate__animated animate__fadeInUp" style="animation-delay: 0.2s">
                    <div class="galaxy-stat-icon">
                        <i class="fas fa-reply-all"></i>
                    </div>
                    <div class="galaxy-stat-info">
                        <h2 class="display-6 fw-bold mb-2"><?php echo $message_stats['replied_messages']; ?></h2>
                        <span class="opacity-75">Pesan Dibalas</span>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-4 col-6 mb-4">
                <div class="galaxy-stat-card info animate__animated animate__fadeInUp" style="animation-delay: 0.3s">
                    <div class="galaxy-stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="galaxy-stat-info">
                        <h2 class="display-6 fw-bold mb-2"><?php echo $message_stats['recent_messages']; ?></h2>
                        <span class="opacity-75">7 Hari Terakhir</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cosmic Messages List -->
        <div class="row">
            <div class="col-12">
                <div class="cosmic-table-card animate__animated animate__fadeInUp">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0 fw-bold">
                                <i class="fas fa-history me-2"></i>Riwayat Percakapan
                            </h4>
                            <span class="nebula-badge">
                                <i class="fas fa-comment-dots me-1"></i>
                                <?php echo $total_messages; ?> Pesan
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($user_messages)): ?>
                            <div class="text-center py-5 animate__animated animate__fadeIn">
                                <div class="cosmic-sender-avatar mx-auto mb-4" style="width: 100px; height: 100px;">
                                    <i class="fas fa-envelope-open fa-2x"></i>
                                </div>
                                <h4 class="text-white mb-3">Belum Ada Percakapan</h4>
                                <p class="opacity-75 mb-4">Mulai percakapan pertama Anda dengan tim support kami</p>
                                <a href="contact.php" class="cosmic-btn cosmic-btn-primary">
                                    <i class="fas fa-plus me-2"></i>Mulai Percakapan
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="cosmic-messages-list">
                                <?php foreach ($user_messages as $index => $message): ?>
                                <div class="cosmic-message-card <?php echo $message['is_replied'] ? 'replied' : 'pending'; ?> animate__animated animate__fadeInUp" style="animation-delay: <?php echo $index * 0.1; ?>s">
                                    <div class="cosmic-message-header d-flex justify-content-between align-items-start mb-4">
                                        <div class="d-flex align-items-center">
                                            <div class="cosmic-sender-avatar me-3">
                                                <i class="fas fa-user-astronaut"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-1 fw-bold">Pesan Anda</h6>
                                                <small class="opacity-75">Kepada: Tim Support Firezwir</small>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="text-white-50 small">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo date('d M Y H:i', strtotime($message['created_at'])); ?>
                                            </div>
                                            <div class="mt-2">
                                                <?php if ($message['is_replied']): ?>
                                                    <span class="nebula-badge">
                                                        <i class="fas fa-check-circle me-1"></i>DIBALAS
                                                    </span>
                                                <?php else: ?>
                                                    <span class="nebula-badge" style="background: var(--supernova);">
                                                        <i class="fas fa-clock me-1"></i>MENUNGGU
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="cosmic-message-subject mb-3">
                                        <h5 class="fw-bold text-white">
                                            <i class="fas fa-tag me-2 opacity-50"></i>
                                            <?php echo htmlspecialchars($message['subject']); ?>
                                        </h5>
                                    </div>
                                    
                                    <div class="cosmic-message-content mb-4">
                                        <p class="mb-0 opacity-90"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                    </div>

                                    <!-- Admin Replies -->
                                    <?php 
                                    $message_replies = array_filter($admin_replies, function($reply) use ($message) {
                                        return $reply['message_id'] == $message['id'];
                                    });
                                    ?>
                                    
                                    <?php if (!empty($message_replies)): ?>
                                        <div class="stellar-replies-section">
                                            <h6 class="mb-3 fw-bold text-success">
                                                <i class="fas fa-reply-all me-2"></i>
                                                Balasan dari Support:
                                            </h6>
                                            <?php foreach ($message_replies as $reply): ?>
                                                <div class="stellar-reply-card">
                                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                                        <div class="d-flex align-items-center">
                                                            <div class="cosmic-sender-avatar me-3" style="width: 45px; height: 45px; background: var(--supernova);">
                                                                <i class="fas fa-user-tie"></i>
                                                            </div>
                                                            <div>
                                                                <strong class="text-white"><?php echo htmlspecialchars($reply['admin_name']); ?></strong>
                                                                <br>
                                                                <small class="opacity-75">
                                                                    <i class="fas fa-clock me-1"></i>
                                                                    <?php echo date('d M Y H:i', strtotime($reply['created_at'])); ?>
                                                                </small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="stellar-reply-subject mb-2">
                                                        <strong class="text-info"><?php echo htmlspecialchars($reply['reply_subject']); ?></strong>
                                                    </div>
                                                    <div class="stellar-reply-content">
                                                        <p class="mb-0 opacity-90"><?php echo nl2br(htmlspecialchars($reply['reply_message'])); ?></p>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php elseif ($message['is_replied']): ?>
                                        <div class="cosmic-alert alert-info">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-sync-alt fa-spin me-3"></i>
                                                <div>
                                                    <strong>Balasan Sedang Diproses</strong>
                                                    <p class="mb-0 opacity-75">Tim support telah membalas pesan Anda. Balasan akan segera muncul di sini.</p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="cosmic-alert alert-warning">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-clock me-3"></i>
                                                <div>
                                                    <strong>Menunggu Balasan</strong>
                                                    <p class="mb-0 opacity-75">Tim support kami biasanya membalas dalam 1-2 jam kerja. Terima kasih atas kesabaran Anda.</p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Quantum Reply Form -->
                                    <div class="quantum-reply-form">
                                        <h6 class="mb-3 fw-bold">
                                            <i class="fas fa-reply me-2 text-primary"></i>
                                            Lanjutkan Percakapan:
                                        </h6>
                                        <form method="POST" action="includes/handle_reply.php" class="stellar-reply-card">
                                            <input type="hidden" name="original_message_id" value="<?php echo $message['id']; ?>">
                                            <input type="hidden" name="original_subject" value="<?php echo htmlspecialchars($message['subject']); ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Subjek Balasan</label>
                                                <input type="text" name="reply_subject" class="form-control" 
                                                       value="Re: <?php echo htmlspecialchars($message['subject']); ?>" required>
                                            </div>
                                            
                                            <div class="mb-4">
                                                <label class="form-label fw-bold">Pesan Balasan</label>
                                                <textarea name="reply_message" class="form-control" rows="5" 
                                                          placeholder="Tulis balasan Anda untuk tim support..." required></textarea>
                                            </div>
                                            
                                            <div class="text-end">
                                                <button type="submit" class="cosmic-btn cosmic-btn-primary">
                                                    <i class="fas fa-paper-plane me-2"></i>Kirim Balasan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Cosmic Pagination -->
                            <?php if ($total_pages > 1): ?>
                            <nav class="cosmic-pagination mt-5">
                                <ul class="pagination justify-content-center">
                                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?>">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                    
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?>">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap & jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Cosmic Particles Animation
    function createParticles() {
        const particlesContainer = document.getElementById('particles');
        const particleCount = 50;
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            
            // Random properties
            const size = Math.random() * 3 + 1;
            const posX = Math.random() * 100;
            const posY = Math.random() * 100;
            const delay = Math.random() * 5;
            const duration = Math.random() * 10 + 5;
            
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            particle.style.left = `${posX}vw`;
            particle.style.top = `${posY}vh`;
            particle.style.animationDelay = `${delay}s`;
            particle.style.animationDuration = `${duration}s`;
            particle.style.opacity = Math.random() * 0.6 + 0.2;
            particle.style.background = `hsl(${Math.random() * 360}, 70%, 70%)`;
            
            particlesContainer.appendChild(particle);
        }
    }

    // Auto-expand message content with smooth animation
    document.querySelectorAll('.cosmic-message-content').forEach(content => {
        content.addEventListener('click', function() {
            this.classList.toggle('expanded');
            const card = this.closest('.cosmic-message-card');
            if (this.classList.contains('expanded')) {
                card.style.transform = 'translateY(-8px) scale(1.02)';
            } else {
                card.style.transform = 'translateY(-8px) scale(1.01)';
            }
        });
    });

    // Smooth scrolling for navigation
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Form submission enhancements
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengirim...';
                submitBtn.disabled = true;
            }
        });
    });

    // Initialize particles on load
    document.addEventListener('DOMContentLoaded', function() {
        createParticles();
        
        // Add entrance animations to elements
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all message cards for scroll animations
        document.querySelectorAll('.cosmic-message-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'all 0.6s ease';
            observer.observe(card);
        });
    });

    // Add hover sound effects (optional)
    document.querySelectorAll('.cosmic-btn, .cosmic-back-btn').forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            // You can add sound effects here if desired
            this.style.transform = 'translateY(-3px) scale(1.05)';
        });
        
        btn.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    </script>
</body>
</html>