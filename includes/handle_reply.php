<?php
session_start();
require_once 'config.php'; // Pastikan hanya require config.php

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $originalMessageId = intval($_POST['original_message_id']);
    $replySubject = trim($_POST['reply_subject']);
    $replyMessage = trim($_POST['reply_message']);
    $userId = $_SESSION['user_id'];
    $userEmail = $_SESSION['user_email'];
    $userName = $_SESSION['user_name'];

    // Validasi input
    if (empty($replySubject) || empty($replyMessage)) {
        $_SESSION['flash_message'] = "Subjek dan pesan balasan harus diisi!";
        $_SESSION['flash_type'] = "danger";
        header('Location: /firezwirpercetakan/pesancustomer.php');
        exit();
    }

    // Buat pesan balasan sebagai pesan baru ke admin
    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message, user_id, is_read, is_replied) VALUES (?, ?, ?, ?, ?, 0, 0)");
    $stmt->bind_param("ssssi", $userName, $userEmail, $replySubject, $replyMessage, $userId);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Balasan telah dikirim ke admin!";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Gagal mengirim balasan. Silakan coba lagi.";
        $_SESSION['flash_type'] = "danger";
    }
    
    header('Location: /firezwirpercetakan/pesancustomer.php');
    exit();
}
?>