<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['new_orders' => 0]);
    exit();
}

// Check for new orders created in the last 5 minutes
$query = "SELECT COUNT(*) as new_orders FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
$result = $conn->query($query);
$data = $result->fetch_assoc();

echo json_encode(['new_orders' => $data['new_orders']]);
?>