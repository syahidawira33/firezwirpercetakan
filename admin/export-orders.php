<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

$export_type = $_GET['export'] ?? 'excel';

// Implementasi export data ke Excel atau PDF
if ($export_type === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="orders_' . date('Y-m-d') . '.xls"');
    // Generate Excel content
} elseif ($export_type === 'pdf') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="orders_' . date('Y-m-d') . '.pdf"');
    // Generate PDF content
}