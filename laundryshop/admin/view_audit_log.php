<?php
session_start();

// ADMIN ACCESS CONTROL
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../classes/database.php";
require_once "../classes/user.php";

$database = new Database();
$pdo_conn = $database->connect();
$userObj = new User($pdo_conn);

$sql = "SELECT a.id, a.changed_by, a.changed_user, a.old_role, a.new_role, a.changed_at, 
               cb.username AS changed_by_username, cu.username AS changed_user_username
        FROM admin_audit_log a
        LEFT JOIN user cb ON a.changed_by = cb.id
        LEFT JOIN user cu ON a.changed_user = cu.id
        ORDER BY a.changed_at DESC";
$stmt = $pdo_conn->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Audit Log - Role Changes</title>
    <link rel="stylesheet" href="../includes/admin_styles.css">
</head>
<body>
    <div class="main-container">
        <div class="card">
            <div class="header">
                <h1 class="h-title">Audit Log - Role Changes</h1>
                <div class="actions"><a href="view_users.php" class="button-link tertiary" style="background:transparent;color:#007bff;padding:6px 10px; border-radius:6px;">← Back to Users</a></div>
            </div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Changed By</th>
                <th>Changed User</th>
                <th>Old Role</th>
                <th>New Role</th>
                <th>Changed At</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['id']) ?></td>
                    <td><?= htmlspecialchars($row['changed_by_username'] ?? 'Deleted') ?> (<?= htmlspecialchars($row['changed_by'] ?? '') ?>)</td>
                    <td><?= htmlspecialchars($row['changed_user_username'] ?? 'Deleted') ?> (<?= htmlspecialchars($row['changed_user'] ?? '') ?>)</td>
                    <td><?= htmlspecialchars($row['old_role']) ?></td>
                    <td><?= htmlspecialchars($row['new_role']) ?></td>
                    <td><?= htmlspecialchars($row['changed_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
                <tr><td colspan="6" style="text-align:center;">No audit entries yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
        </div>
    </div>
</body>
</html>
