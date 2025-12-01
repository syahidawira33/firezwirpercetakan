<?php
session_start();
require_once '../includes/config.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handlePostActions();
}

// Get messages data
$filters = getCurrentFilters();
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$messages = getMessages($filters, $page, $limit);
$total_messages = getMessagesCount($filters);
$total_pages = ceil($total_messages / $limit);
$message_stats = getMessageStats();

// Functions
function handlePostActions() {
    global $conn;
    
    if (!isset($_POST['action'])) return;
    
    $action = $_POST['action'];
    $message_id = intval($_POST['message_id'] ?? 0);
    
    switch ($action) {
        case 'mark_read':
            $stmt = $conn->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
            $stmt->bind_param("i", $message_id);
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Pesan ditandai sebagai sudah dibaca!";
                $_SESSION['flash_type'] = "success";
            }
            break;
            
        case 'mark_unread':
            $stmt = $conn->prepare("UPDATE contact_messages SET is_read = 0 WHERE id = ?");
            $stmt->bind_param("i", $message_id);
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Pesan ditandai sebagai belum dibaca!";
                $_SESSION['flash_type'] = "success";
            }
            break;
            
        case 'delete_message':
            $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
            $stmt->bind_param("i", $message_id);
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Pesan berhasil dihapus!";
                $_SESSION['flash_type'] = "success";
            }
            break;
            
        case 'reply_message':
            $reply_subject = trim($_POST['reply_subject'] ?? '');
            $reply_message = trim($_POST['reply_message'] ?? '');
            $admin_id = $_SESSION['user_id'];
            
            if (!empty($reply_subject) && !empty($reply_message)) {
                // Simpan balasan ke tabel contact_replies
                $stmt = $conn->prepare("INSERT INTO contact_replies (message_id, admin_id, reply_subject, reply_message) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("iiss", $message_id, $admin_id, $reply_subject, $reply_message);
                
                if ($stmt->execute()) {
                    // Update status pesan menjadi sudah dibalas
                    $updateStmt = $conn->prepare("UPDATE contact_messages SET is_replied = 1 WHERE id = ?");
                    $updateStmt->bind_param("i", $message_id);
                    $updateStmt->execute();
                    
                    $_SESSION['flash_message'] = "Balasan telah dikirim!";
                    $_SESSION['flash_type'] = "success";
                } else {
                    $_SESSION['flash_message'] = "Gagal mengirim balasan.";
                    $_SESSION['flash_type'] = "danger";
                }
            }
            break;
            
        case 'mark_all_read':
            $stmt = $conn->prepare("UPDATE contact_messages SET is_read = 1 WHERE is_read = 0");
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Semua pesan ditandai sebagai sudah dibaca!";
                $_SESSION['flash_type'] = "success";
            }
            break;
    }
    
    // Redirect to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF'] . "?" . $_SERVER['QUERY_STRING']);
    exit();
}

function getCurrentFilters() {
    return [
        'status' => $_GET['status'] ?? '',
        'search' => $_GET['search'] ?? '',
        'date_from' => $_GET['date_from'] ?? '',
        'date_to' => $_GET['date_to'] ?? ''
    ];
}

function getMessagesCount($filters = []) {
    global $conn;
    
    $query = "SELECT COUNT(*) as total FROM contact_messages WHERE 1=1";
    $params = [];
    $types = '';
    
    if (!empty($filters['status'])) {
        if ($filters['status'] === 'read') {
            $query .= " AND is_read = 1";
        } elseif ($filters['status'] === 'unread') {
            $query .= " AND is_read = 0";
        }
    }
    
    if (!empty($filters['search'])) {
        $query .= " AND (name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
        $search_term = "%{$filters['search']}%";
        $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
        $types .= 'ssss';
    }
    
    if (!empty($filters['date_from'])) {
        $query .= " AND DATE(created_at) >= ?";
        $params[] = $filters['date_from'];
        $types .= 's';
    }
    
    if (!empty($filters['date_to'])) {
        $query .= " AND DATE(created_at) <= ?";
        $params[] = $filters['date_to'];
        $types .= 's';
    }
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['total'] ?? 0;
}

function getMessages($filters = [], $page = 1, $limit = 10) {
    global $conn;
    
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT * FROM contact_messages WHERE 1=1";
    $params = [];
    $types = '';
    
    if (!empty($filters['status'])) {
        if ($filters['status'] === 'read') {
            $query .= " AND is_read = 1";
        } elseif ($filters['status'] === 'unread') {
            $query .= " AND is_read = 0";
        }
    }
    
    if (!empty($filters['search'])) {
        $query .= " AND (name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
        $search_term = "%{$filters['search']}%";
        $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
        $types .= 'ssss';
    }
    
    if (!empty($filters['date_from'])) {
        $query .= " AND DATE(created_at) >= ?";
        $params[] = $filters['date_from'];
        $types .= 's';
    }
    
    if (!empty($filters['date_to'])) {
        $query .= " AND DATE(created_at) <= ?";
        $params[] = $filters['date_to'];
        $types .= 's';
    }
    
    $query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params = array_merge($params, [$limit, $offset]);
    $types .= 'ii';
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    
    return $messages;
}

function getMessageStats() {
    global $conn;
    
    $stats_query = "SELECT 
        COUNT(*) as total_messages,
        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread_messages,
        SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) as read_messages,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as recent_messages,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) as today_messages,
        SUM(CASE WHEN is_replied = 1 THEN 1 ELSE 0 END) as replied_messages
        FROM contact_messages";
    
    $stats_result = $conn->query($stats_query);
    return $stats_result->fetch_assoc() ?? [
        'total_messages' => 0,
        'unread_messages' => 0,
        'read_messages' => 0,
        'recent_messages' => 0,
        'today_messages' => 0,
        'replied_messages' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Masuk - Admin Panel - Firezwir Percetakan</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
    --ice-blue: #a0d2eb;
    --frost-cyan: #87ceeb;
    --polar-blue: #4682b4;
    --deep-ice: #1e90ff;
    --snow-white: #f8f9fa;
    --glacier-blue: #e6f3ff;
    --arctic-teal: #48cae4;
    --crystal-white: #ffffff;
    --frosted-glass: rgba(255, 255, 255, 0.25);
    --snow-shadow: rgba(160, 210, 235, 0.15);
    --success: #28a745;
    --danger: #dc3545;
    --warning: #ffc107;
    --info: #17a2b8;
    --premium-gold: #ffd700;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: linear-gradient(135deg, #e6f3ff 0%, #f0f8ff 50%, #e1f5fe 100%);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    min-height: 100vh;
    position: relative;
    overflow-x: hidden;
}

body::before {
    content: "";
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: 
        radial-gradient(circle at 10% 20%, rgba(160, 210, 235, 0.1) 0%, transparent 20%),
        radial-gradient(circle at 90% 80%, rgba(135, 206, 235, 0.1) 0%, transparent 20%),
        radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.15) 0%, transparent 50%);
    pointer-events: none;
    z-index: -1;
}

.winter-admin-header {
    background: linear-gradient(135deg, var(--ice-blue) 0%, var(--frost-cyan) 50%, var(--arctic-teal) 100%);
    color: white;
    padding: 3rem 0;
    margin-bottom: 3rem;
    box-shadow: 0 8px 32px rgba(160, 210, 235, 0.4);
    position: relative;
    overflow: hidden;
    border-bottom: 4px solid var(--premium-gold);
}

.winter-admin-header::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: 
        url("data:image/svg+xml,%3Csvg width='120' height='120' viewBox='0 0 120 120' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23ffffff' fill-opacity='0.15' fill-rule='evenodd'/%3E%3C/svg%3E"),
        linear-gradient(90deg, transparent 0%, rgba(255,255,255,0.1) 50%, transparent 100%);
    opacity: 0.6;
    animation: snowDrift 20s linear infinite;
}

@keyframes snowDrift {
    0% { transform: translateX(-100px); }
    100% { transform: translateX(100px); }
}

.winter-back-btn {
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    border: 2px solid rgba(255, 255, 255, 0.8);
    color: white;
    padding: 0.7rem 1.5rem;
    border-radius: 12px;
    font-weight: 600;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.7rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    position: relative;
    overflow: hidden;
}

.winter-back-btn::before {
    content: "";
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
    transition: left 0.6s;
}

.winter-back-btn:hover::before {
    left: 100%;
}

.winter-back-btn:hover {
    background: rgba(255, 255, 255, 0.9);
    color: var(--deep-ice);
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

.winter-stat-card {
    background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(255,255,255,0.7) 100%);
    backdrop-filter: blur(15px);
    border-radius: 20px;
    padding: 2rem 1.5rem;
    text-align: center;
    box-shadow: 
        0 8px 32px var(--snow-shadow),
        inset 0 1px 0 rgba(255,255,255,0.8);
    border: 1px solid rgba(255,255,255,0.5);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    height: 100%;
    position: relative;
    overflow: hidden;
}

.winter-stat-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--ice-blue), var(--frost-cyan), var(--arctic-teal));
    box-shadow: 0 2px 8px rgba(160, 210, 235, 0.5);
}

.winter-stat-card::after {
    content: "";
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
    transform: rotate(45deg);
    transition: all 0.6s;
    opacity: 0;
}

.winter-stat-card:hover::after {
    opacity: 1;
    animation: shine 1.5s;
}

@keyframes shine {
    0% { transform: rotate(45deg) translateX(-100%); }
    100% { transform: rotate(45deg) translateX(100%); }
}

.winter-stat-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 
        0 15px 40px rgba(160, 210, 235, 0.3),
        inset 0 1px 0 rgba(255,255,255,0.8);
}

.winter-stat-card.primary { border-top: 4px solid var(--deep-ice); }
.winter-stat-card.success { border-top: 4px solid var(--success); }
.winter-stat-card.danger { border-top: 4px solid var(--danger); }
.winter-stat-card.warning { border-top: 4px solid var(--warning); }
.winter-stat-card.info { border-top: 4px solid var(--info); }
.winter-stat-card.secondary { border-top: 4px solid #6c757d; }

.winter-stat-icon {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    font-size: 1.8rem;
    color: white;
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    position: relative;
    transition: all 0.3s ease;
}

.winter-stat-card:hover .winter-stat-icon {
    transform: scale(1.1) rotate(5deg);
}

.winter-stat-card.primary .winter-stat-icon { 
    background: linear-gradient(135deg, var(--deep-ice), var(--polar-blue));
}
.winter-stat-card.success .winter-stat-icon { 
    background: linear-gradient(135deg, var(--success), #20c997);
}
.winter-stat-card.danger .winter-stat-icon { 
    background: linear-gradient(135deg, var(--danger), #e83e8c);
}
.winter-stat-card.warning .winter-stat-icon { 
    background: linear-gradient(135deg, var(--warning), #fd7e14);
}
.winter-stat-card.info .winter-stat-icon { 
    background: linear-gradient(135deg, var(--info), var(--arctic-teal));
}
.winter-stat-card.secondary .winter-stat-icon { 
    background: linear-gradient(135deg, #6c757d, #495057);
}

.winter-message-card {
    background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0.85) 100%);
    backdrop-filter: blur(10px);
    border-radius: 16px;
    padding: 2rem;
    margin-bottom: 1.5rem;
    border: 1px solid rgba(255,255,255,0.6);
    border-left: 6px solid;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    box-shadow: 
        0 4px 20px rgba(160, 210, 235, 0.15),
        inset 0 1px 0 rgba(255,255,255,0.8);
    position: relative;
    overflow: hidden;
}

.winter-message-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(160, 210, 235, 0.03), rgba(135, 206, 235, 0.08));
    border-radius: 14px;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.winter-message-card:hover::before {
    opacity: 1;
}

.winter-message-card.unread {
    border-color: rgba(220, 53, 69, 0.3);
    border-left-color: var(--danger);
    background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(255, 240, 240, 0.9) 100%);
}

.winter-message-card.read {
    border-color: rgba(160, 210, 235, 0.4);
    border-left-color: var(--ice-blue);
}

.winter-message-card:hover {
    transform: translateY(-5px) scale(1.01);
    box-shadow: 
        0 12px 35px rgba(160, 210, 235, 0.25),
        inset 0 1px 0 rgba(255,255,255,0.8);
}

.winter-btn {
    padding: 0.7rem 1.3rem;
    border: none;
    border-radius: 12px;
    font-weight: 600;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    display: inline-flex;
    align-items: center;
    gap: 0.7rem;
    text-decoration: none;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    position: relative;
    overflow: hidden;
    font-size: 0.9rem;
}

.winter-btn::before {
    content: "";
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
    transition: left 0.6s;
}

.winter-btn:hover::before {
    left: 100%;
}

.winter-btn-primary { 
    background: linear-gradient(135deg, var(--deep-ice), var(--polar-blue));
    color: white;
}
.winter-btn-success { 
    background: linear-gradient(135deg, var(--success), #20c997);
    color: white;
}
.winter-btn-danger { 
    background: linear-gradient(135deg, var(--danger), #e83e8c);
    color: white;
}
.winter-btn-info { 
    background: linear-gradient(135deg, var(--info), var(--arctic-teal));
    color: white;
}
.winter-btn-outline { 
    background: transparent; 
    border: 2px solid var(--ice-blue); 
    color: var(--polar-blue);
    backdrop-filter: blur(10px);
}

.winter-btn:hover {
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

.winter-btn-primary:hover { 
    background: linear-gradient(135deg, #1c7ed6, #3b5998);
}
.winter-btn-success:hover { 
    background: linear-gradient(135deg, #218838, #1e7e34);
}
.winter-btn-danger:hover { 
    background: linear-gradient(135deg, #c82333, #bd2130);
}
.winter-btn-info:hover { 
    background: linear-gradient(135deg, #138496, #117a8b);
}
.winter-btn-outline:hover { 
    background: var(--ice-blue); 
    color: white;
    border-color: var(--ice-blue);
}

.winter-sender-avatar {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.4rem;
    background: linear-gradient(135deg, var(--ice-blue), var(--frost-cyan));
    color: white;
    box-shadow: 0 4px 15px rgba(160, 210, 235, 0.4);
    transition: all 0.3s ease;
}

.winter-message-card:hover .winter-sender-avatar {
    transform: scale(1.1) rotate(5deg);
}

.winter-message-content {
    max-height: 100px;
    overflow: hidden;
    position: relative;
    cursor: pointer;
    transition: all 0.4s ease;
    line-height: 1.6;
}

.winter-message-content.expanded {
    max-height: none;
}

.winter-message-content::after {
    content: "";
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 30px;
    background: linear-gradient(transparent, rgba(255,255,255,0.9));
    opacity: 1;
    transition: opacity 0.4s ease;
    pointer-events: none;
}

.winter-message-content.expanded::after {
    opacity: 0;
}

.winter-unread-badge {
    background: linear-gradient(135deg, var(--danger), #e83e8c);
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 700;
    box-shadow: 0 3px 10px rgba(220, 53, 69, 0.4);
    letter-spacing: 0.5px;
}

.winter-replied-badge {
    background: linear-gradient(135deg, var(--success), #20c997);
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 700;
    box-shadow: 0 3px 10px rgba(40, 167, 69, 0.4);
    letter-spacing: 0.5px;
}

.winter-table-card {
    background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0.85) 100%);
    backdrop-filter: blur(15px);
    border-radius: 20px;
    box-shadow: 
        0 10px 40px rgba(160, 210, 235, 0.2),
        inset 0 1px 0 rgba(255,255,255,0.8);
    border: 1px solid rgba(255,255,255,0.6);
    overflow: hidden;
}

.winter-table-card .card-header {
    background: linear-gradient(135deg, rgba(160, 210, 235, 0.1) 0%, rgba(135, 206, 235, 0.2) 100%);
    border-bottom: 1px solid rgba(160, 210, 235, 0.3);
    padding: 1.5rem 2rem;
    backdrop-filter: blur(10px);
}

.winter-active-filters {
    padding: 1.2rem;
    background: linear-gradient(135deg, rgba(160, 210, 235, 0.15) 0%, rgba(135, 206, 235, 0.25) 100%);
    border-radius: 12px;
    border: 2px dashed var(--ice-blue);
    backdrop-filter: blur(10px);
}

.winter-pagination .page-link {
    border: 2px solid var(--ice-blue);
    color: var(--polar-blue);
    margin: 0 0.3rem;
    border-radius: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
    background: rgba(255,255,255,0.8);
}

.winter-pagination .page-link:hover {
    background: var(--ice-blue);
    color: white;
    transform: translateY(-2px);
}

.winter-pagination .page-item.active .page-link {
    background: linear-gradient(135deg, var(--ice-blue), var(--frost-cyan));
    border-color: var(--ice-blue);
    color: white;
    box-shadow: 0 4px 15px rgba(160, 210, 235, 0.4);
}

.alert {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    backdrop-filter: blur(10px);
    background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0.85) 100%);
    border-left: 4px solid;
}

.modal-content {
    border-radius: 20px;
    border: none;
    box-shadow: 0 20px 60px rgba(0,0,0,0.2);
    background: linear-gradient(135deg, rgba(255,255,255,0.98) 0%, rgba(255,255,255,0.9) 100%);
    backdrop-filter: blur(20px);
    overflow: hidden;
}

.modal-header {
    background: linear-gradient(135deg, var(--ice-blue) 0%, var(--frost-cyan) 50%, var(--arctic-teal) 100%);
    color: white;
    border-radius: 20px 20px 0 0;
    border-bottom: 2px solid rgba(255,255,255,0.3);
    padding: 1.5rem 2rem;
}

.modal-header .btn-close {
    filter: brightness(0) invert(1);
    opacity: 0.8;
    transition: all 0.3s ease;
}

.modal-header .btn-close:hover {
    opacity: 1;
    transform: scale(1.1);
}

.form-control, .form-select {
    border-radius: 10px;
    border: 2px solid rgba(160, 210, 235, 0.4);
    transition: all 0.3s ease;
    background: rgba(255,255,255,0.8);
    padding: 0.75rem 1rem;
}

.form-control:focus, .form-select:focus {
    border-color: var(--ice-blue);
    box-shadow: 0 0 0 0.3rem rgba(160, 210, 235, 0.25);
    background: rgba(255,255,255,0.95);
    transform: translateY(-2px);
}

.badge {
    border-radius: 10px;
    font-weight: 600;
    padding: 0.5rem 0.8rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

/* Snowflake animation */
.snowflake {
    position: fixed;
    top: -10px;
    color: rgba(255, 255, 255, 0.8);
    font-size: 1rem;
    animation: snowfall linear infinite;
    pointer-events: none;
    z-index: 9999;
    text-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
}

@keyframes snowfall {
    0% {
        transform: translateY(-10px) rotate(0deg);
        opacity: 0;
    }
    10% {
        opacity: 1;
    }
    90% {
        opacity: 1;
    }
    100% {
        transform: translateY(100vh) rotate(360deg);
        opacity: 0;
    }
}

/* Loading animation for buttons */
.winter-btn.loading {
    pointer-events: none;
}

.winter-btn.loading::after {
    content: "";
    position: absolute;
    width: 20px;
    height: 20px;
    top: 50%;
    left: 50%;
    margin-left: -10px;
    margin-top: -10px;
    border: 2px solid transparent;
    border-top: 2px solid currentColor;
    border-radius: 50%;
    animation: button-spinner 0.8s linear infinite;
}

@keyframes button-spinner {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .winter-message-header {
        flex-direction: column;
        gap: 1rem;
    }
    
    .winter-message-actions {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .winter-message-actions .winter-btn {
        width: 100%;
        justify-content: center;
    }
    
    .winter-stat-card {
        padding: 1.5rem 1rem;
    }
    
    .winter-admin-header {
        padding: 2rem 0;
    }
}

/* Premium scrollbar */
::-webkit-scrollbar {
    width: 8px;
}

::-webkit-scrollbar-track {
    background: rgba(160, 210, 235, 0.1);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--ice-blue), var(--frost-cyan));
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, var(--deep-ice), var(--polar-blue));
}
    </style>
</head>
<body>

    <!-- Winter Admin Header -->
<section class="page-header winter-admin-header">
    <div class="container">
        <!-- Premium Back Button -->
        <a href="dashboard.php" class="winter-back-btn">
            <i class="fas fa-arrow-left me-2"></i> 
            <span>Kembali ke Dashboard</span>
            <i class="fas fa-home ms-1"></i>
        </a>
        
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="display-5 fw-bold">
                    <i class="fas fa-envelope-open-text me-3"></i>Pesan Masuk
                </h1>
                <p class="lead mb-0">Kelola semua pesan dari form kontak pengunjung dengan antarmuka premium</p>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="winter-admin-actions">
                    <button class="winter-btn winter-btn-outline me-2" data-bs-toggle="modal" data-bs-target="#filterModal">
                        <i class="fas fa-filter me-2"></i>Filter
                    </button>
                    <?php if ($message_stats['unread_messages'] > 0): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="mark_all_read">
                            <button type="submit" class="winter-btn winter-btn-success me-2" onclick="return confirm('Tandai semua pesan sebagai sudah dibaca?')">
                                <i class="fas fa-envelope-open me-2"></i>Tandai Semua Dibaca
                            </button>
                        </form>
                        <span class="badge bg-danger fs-6">
                            <i class="fas fa-bell me-1"></i><?php echo $message_stats['unread_messages']; ?> Belum Dibaca
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

    <div class="container winter-admin-messages py-4">
        <!-- Flash Messages -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['flash_type'] ?? 'info'; ?> alert-dismissible fade show">
                <?php echo $_SESSION['flash_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
        <?php endif; ?>

        <!-- Message Statistics -->
        <div class="row mb-5">
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="winter-stat-card primary">
                    <div class="winter-stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="winter-stat-info">
                        <h3><?php echo $message_stats['total_messages']; ?></h3>
                        <span>Total Pesan</span>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="winter-stat-card danger">
                    <div class="winter-stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="winter-stat-info">
                        <h3><?php echo $message_stats['unread_messages']; ?></h3>
                        <span>Belum Dibaca</span>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="winter-stat-card success">
                    <div class="winter-stat-icon">
                        <i class="fas fa-envelope-open"></i>
                    </div>
                    <div class="winter-stat-info">
                        <h3><?php echo $message_stats['read_messages']; ?></h3>
                        <span>Sudah Dibaca</span>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="winter-stat-card info">
                    <div class="winter-stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="winter-stat-info">
                        <h3><?php echo $message_stats['recent_messages']; ?></h3>
                        <span>7 Hari Terakhir</span>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="winter-stat-card warning">
                    <div class="winter-stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="winter-stat-info">
                        <h3><?php echo $message_stats['today_messages']; ?></h3>
                        <span>Hari Ini</span>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="winter-stat-card secondary">
                    <div class="winter-stat-icon">
                        <i class="fas fa-reply"></i>
                    </div>
                    <div class="winter-stat-info">
                        <h3><?php echo $message_stats['replied_messages']; ?></h3>
                        <span>Telah Dibalas</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages List -->
        <div class="row">
            <div class="col-12">
                <div class="winter-table-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Pesan</h5>
                        <div class="d-flex align-items-center">
                            <input type="text" id="searchInput" class="form-control me-2" 
                                   placeholder="Cari pesan..." value="<?php echo htmlspecialchars($filters['search']); ?>"
                                   style="width: 200px;">
                            <span class="badge bg-primary">Total: <?php echo $total_messages; ?> pesan</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Active Filters -->
                        <?php if ($filters['status'] || $filters['search'] || $filters['date_from'] || $filters['date_to']): ?>
                        <div class="winter-active-filters mb-3">
                            <small class="text-muted me-2">Filter aktif:</small>
                            <?php if ($filters['status']): ?>
                                <span class="badge bg-info me-1">
                                    Status: <?php echo $filters['status'] === 'read' ? 'Sudah Dibaca' : 'Belum Dibaca'; ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['status' => ''])); ?>" class="text-white ms-1">×</a>
                                </span>
                            <?php endif; ?>
                            <?php if ($filters['search']): ?>
                                <span class="badge bg-info me-1">
                                    Pencarian: <?php echo htmlspecialchars($filters['search']); ?>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="text-white ms-1">×</a>
                                </span>
                            <?php endif; ?>
                            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-sm btn-outline-secondary">Clear All</a>
                        </div>
                        <?php endif; ?>

                        <?php if (empty($messages)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-envelope-open fa-3x mb-3 text-muted"></i>
                                <h4 class="text-muted">Tidak ada pesan</h4>
                                <p class="text-muted">Belum ada pesan yang masuk</p>
                            </div>
                        <?php else: ?>
                            <div class="winter-messages-list">
                                <?php foreach ($messages as $message): ?>
                                <div class="winter-message-card <?php echo $message['is_read'] ? 'read' : 'unread'; ?>">
                                    <div class="winter-message-header d-flex justify-content-between align-items-start mb-3">
                                        <div class="d-flex align-items-center">
                                            <div class="winter-sender-avatar me-3">
                                                <?php echo strtoupper(substr($message['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($message['name']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($message['email']); ?></small>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="winter-message-time text-muted small">
                                                <?php echo date('d M Y H:i', strtotime($message['created_at'])); ?>
                                            </div>
                                            <div class="mt-1">
                                                <?php if (!$message['is_read']): ?>
                                                    <span class="winter-unread-badge">BARU</span>
                                                <?php endif; ?>
                                                <?php if ($message['is_replied']): ?>
                                                    <span class="winter-replied-badge">SUDAH DIBALAS</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="winter-message-subject mb-2">
                                        <strong class="h6"><?php echo htmlspecialchars($message['subject']); ?></strong>
                                    </div>
                                    
                                    <div class="winter-message-content mb-3">
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                    </div>
                                    
                                    <div class="winter-message-actions">
                                        <?php if ($message['is_read']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="mark_unread">
                                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                <button type="submit" class="winter-btn winter-btn-outline btn-sm">
                                                    <i class="fas fa-envelope me-1"></i>Tandai Belum Dibaca
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="mark_read">
                                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                <button type="submit" class="winter-btn winter-btn-success btn-sm">
                                                    <i class="fas fa-envelope-open me-1"></i>Tandai Sudah Dibaca
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <button class="winter-btn winter-btn-info btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#replyModal"
                                                onclick="setReplyMessage(<?php echo $message['id']; ?>, '<?php echo addslashes(htmlspecialchars($message['email'])); ?>', '<?php echo addslashes(htmlspecialchars($message['subject'])); ?>')">
                                            <i class="fas fa-reply me-1"></i>Balas
                                        </button>
                                        
                                        <button class="winter-btn winter-btn-danger btn-sm delete-btn" 
                                                data-message-id="<?php echo $message['id']; ?>">
                                            <i class="fas fa-trash me-1"></i>Hapus
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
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
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Modal -->
    <div class="modal fade" id="filterModal" tabindex="-1" aria-labelledby="filterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="filterModalLabel">
                        <i class="fas fa-filter me-2"></i>Filter Pesan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="GET" action="">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="">Semua Status</option>
                                    <option value="unread" <?php echo $filters['status'] === 'unread' ? 'selected' : ''; ?>>Belum Dibaca</option>
                                    <option value="read" <?php echo $filters['status'] === 'read' ? 'selected' : ''; ?>>Sudah Dibaca</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Pencarian</label>
                                <input type="text" name="search" class="form-control" 
                                       value="<?php echo htmlspecialchars($filters['search']); ?>" 
                                       placeholder="Cari berdasarkan nama, email, atau subjek...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Dari Tanggal</label>
                                <input type="date" name="date_from" class="form-control" 
                                       value="<?php echo htmlspecialchars($filters['date_from']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Sampai Tanggal</label>
                                <input type="date" name="date_to" class="form-control" 
                                       value="<?php echo htmlspecialchars($filters['date_to']); ?>">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter me-2"></i>Terapkan Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reply Modal -->
    <div class="modal fade" id="replyModal" tabindex="-1" aria-labelledby="replyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="replyModalLabel">
                        <i class="fas fa-reply me-2"></i>Balas Pesan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="replyForm">
                    <input type="hidden" name="action" value="reply_message">
                    <input type="hidden" name="message_id" id="replyMessageId">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Kepada</label>
                            <input type="email" id="replyToEmail" class="form-control" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Subjek *</label>
                            <input type="text" name="reply_subject" id="replySubject" class="form-control" required 
                                   value="Re: ">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Pesan Balasan *</label>
                            <textarea name="reply_message" class="form-control" rows="8" required 
                                      placeholder="Tulis balasan Anda di sini..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i>Kirim Balasan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="fas fa-trash me-2"></i>Hapus Pesan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus pesan ini? Tindakan ini tidak dapat dibatalkan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <form method="POST" id="deleteForm" style="display: inline;">
                        <input type="hidden" name="action" value="delete_message">
                        <input type="hidden" name="message_id" id="deleteMessageId">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-2"></i>Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap & jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Global functions
    function setReplyMessage(messageId, email, subject) {
        $('#replyMessageId').val(messageId);
        $('#replyToEmail').val(email);
        $('#replySubject').val('Re: ' + subject);
        
        setTimeout(() => {
            $('#replyModal textarea[name="reply_message"]').focus();
        }, 300);
    }

    // Search functionality
    $('#searchInput').on('input', function() {
        clearTimeout(this.searchTimeout);
        this.searchTimeout = setTimeout(() => {
            const query = $(this).val().trim();
            const urlParams = new URLSearchParams(window.location.search);
            
            if (query === "") {
                urlParams.delete("search");
            } else {
                urlParams.set("search", query);
                urlParams.delete("page");
            }
            
            window.location.href = "?" + urlParams.toString();
        }, 500);
    });

    // Delete button functionality
    $('.delete-btn').on('click', function(e) {
        e.preventDefault();
        const messageId = $(this).data('message-id');
        $('#deleteMessageId').val(messageId);
        $('#deleteModal').modal('show');
    });

    // Form submission loading states
    $('#deleteForm').on('submit', function() {
        $(this).find('button[type="submit"]')
            .html('<i class="fas fa-spinner fa-spin me-2"></i>Menghapus...')
            .prop('disabled', true);
    });

    $('#replyForm').on('submit', function() {
        $(this).find('button[type="submit"]')
            .html('<i class="fas fa-spinner fa-spin me-2"></i>Mengirim...')
            .prop('disabled', true);
    });

    // Auto-expand message content
    $('.winter-message-content').on('click', function() {
        $(this).toggleClass('expanded');
    });

    // Quick actions loading states
    $('.winter-message-actions form').on('submit', function(e) {
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.html('<i class="fas fa-spinner fa-spin me-1"></i>Memproses...')
                 .prop('disabled', true);
    });

    // Mark all read confirmation
    $('form[action=""]').on('submit', function(e) {
        const submitBtn = $(this).find('button[type="submit"]');
        if (submitBtn.text().includes('Tandai Semua Dibaca')) {
            if (!confirm('Tandai semua pesan sebagai sudah dibaca?')) {
                e.preventDefault();
            } else {
                submitBtn.html('<i class="fas fa-spinner fa-spin me-2"></i>Memproses...')
                         .prop('disabled', true);
            }
        }
    });
    </script>
    <script>
// Snowflake effect
function createSnowflake() {
    const snowflake = document.createElement('div');
    snowflake.className = 'snowflake';
    snowflake.innerHTML = '❄';
    snowflake.style.left = Math.random() * 100 + 'vw';
    snowflake.style.animationDuration = Math.random() * 3 + 2 + 's';
    snowflake.style.opacity = Math.random() * 0.6 + 0.4;
    snowflake.style.fontSize = Math.random() * 10 + 10 + 'px';
    document.body.appendChild(snowflake);
    
    setTimeout(() => {
        snowflake.remove();
    }, 5000);
}

// Create snowflakes periodically
setInterval(createSnowflake, 100);

// Enhanced button loading states
document.querySelectorAll('.winter-btn').forEach(button => {
    button.addEventListener('click', function(e) {
        if (this.type === 'submit' || this.closest('form')) {
            this.classList.add('loading');
            setTimeout(() => {
                this.classList.remove('loading');
            }, 2000);
        }
    });
});

// Enhanced message content expansion
document.querySelectorAll('.winter-message-content').forEach(content => {
    content.addEventListener('click', function() {
        this.classList.toggle('expanded');
        const card = this.closest('.winter-message-card');
        if (this.classList.contains('expanded')) {
            card.style.transform = 'translateY(-5px) scale(1.02)';
        } else {
            card.style.transform = 'translateY(-5px) scale(1.01)';
        }
    });
});
</script>
</body>
</html>