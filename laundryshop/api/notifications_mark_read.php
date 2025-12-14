<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
    echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
    exit;
}
$id = (int)($_POST['id'] ?? 0);
if ($id <= 0){
    echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
    exit;
}
require_once __DIR__ . '/../classes/database.php';
require_once __DIR__ . '/../classes/notification.php';
$db = new Database();
$pdo = $db->connect();
$notif = new Notification($pdo);
// secure: verify ownership
$stmt = $pdo->prepare("SELECT recipient_type, user_id, customer_id FROM notifications WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { echo json_encode(['status'=>'error','message'=>'Not found']); exit; }
// Only allow marking for the current user (when recipient_type == 'user' and user_id == session user_id) or admin users
if ($row['recipient_type'] === 'user' && (int)$row['user_id'] !== (int)$_SESSION['user_id'] && $_SESSION['role'] !== 'admin'){
    echo json_encode(['status'=>'error','message'=>'Forbidden']);
    exit;
}
$success = $notif->markRead($id);
if ($success) echo json_encode(['status' => 'success']); else echo json_encode(['status' => 'error', 'message' => 'Failed to mark read']);
exit;
?>