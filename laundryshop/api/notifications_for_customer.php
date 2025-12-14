<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized', 'items' => []]);
    exit;
}
$customer_id = (int)($_GET['customer_id'] ?? 0);
if ($customer_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid customer', 'items' => []]);
    exit;
}
require_once __DIR__ . '/../classes/database.php';
require_once __DIR__ . '/../classes/notification.php';
$db = new Database();
$pdo = $db->connect();
$notif = new Notification($pdo);
$items = $notif->fetchForCustomer($customer_id, 50);
echo json_encode(['status' => 'success', 'items' => $items]);
exit;
?>