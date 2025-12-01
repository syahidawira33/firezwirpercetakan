<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: /firezwirpercetakan/auth/login.php');
    exit();
}

$order_id = intval($_GET['id'] ?? 0);

// Get order details untuk invoice
// Implementasi cetak invoice di sini
?>

<!DOCTYPE html>
<html>
<head>
    <title>Invoice #<?php echo $order['order_number']; ?></title>
    <style>
        /* Styles untuk invoice yang bisa dicetak */
    </style>
</head>
<body>
    <!-- Konten invoice -->
    <script>window.print();</script>
</body>
</html>