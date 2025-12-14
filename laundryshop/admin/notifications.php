<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

require_once '../classes/database.php';
require_once '../classes/notification.php';

$db = new Database();
$pdo = $db->connect();
$notif = new Notification($pdo);
$items = $notif->fetchForUser($_SESSION['user_id'], 200);

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notifications</title>
    <link rel="stylesheet" href="../includes/admin_styles.css">
</head>
<body>
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
<div style="padding:16px; max-width:900px; margin-left:260px;">
    <div class="card">
        <div class="header">
            <h1 class="h-title">Notifications</h1>
        </div>
        <p>Here are your recent notifications.</p>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Title</th>
                        <th>Message</th>
                        <th>Link</th>
                        <th>Read</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($items)): ?>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td><?= htmlspecialchars($it['created_at']) ?></td>
                                <td><?= htmlspecialchars($it['title']) ?></td>
                                <td><?= htmlspecialchars($it['message']) ?></td>
                                <td><?php if (!empty($it['link'])): ?><a href="<?= htmlspecialchars($it['link']) ?>">Open</a><?php endif; ?></td>
                                <td><?= $it['is_read'] ? 'Yes' : 'No' ?></td>
                                <td>
                                    <?php if (!$it['is_read']): ?>
                                        <button class="action-button" data-id="<?= $it['id'] ?>" onclick="markRead(<?= $it['id'] ?>)">Mark Read</button>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6">No notifications</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function markRead(id){
    fetch('../api/notifications_mark_read.php', {method:'POST', body: new URLSearchParams({id:id}), credentials: 'same-origin'})
        .then(r => r.json()).then(data=>{
            if(data && data.status === 'success'){
                location.reload();
            } else {
                alert('Failed to mark as read');
            }
        }).catch(()=>alert('Network error'));
}
</script>
</body>
</html>