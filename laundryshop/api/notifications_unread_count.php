<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized', 'count' => 0]);
    exit;
}
require_once __DIR__ . '/../classes/database.php';
require_once __DIR__ . '/../classes/notification.php';
$db = new Database();
$pdo = $db->connect();
$notif = new Notification($pdo);
$count = $notif->unreadCountForUser($_SESSION['user_id']);
echo json_encode(['status' => 'success', 'count' => $count]);
exit;
?>