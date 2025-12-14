<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once __DIR__ . '/../classes/database.php';
require_once __DIR__ . '/../classes/verification_audit.php';

$db = new Database();
$pdo = $db->connect();
$audit = new VerificationAudit($pdo);
$events = $audit->getEventsForCustomer($_GET['customer_id'] ?? 0);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verification Audit Log</title>
    <link rel="stylesheet" href="../includes/admin_styles.css">
</head>
<body>
    <div class="main-container">
        <div class="card">
            <div class="header"><h1 class="h-title">Verification Audit Log</h1></div>
            <p><a href="view_unverified_customers.php" class="action-link">← Back to Unverified Customers</a></p>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Customer</th><th>Event</th><th>Sent To</th><th>Triggered By</th><th>IP</th><th>Notes</th><th>At</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($events)): ?>
                            <?php foreach ($events as $e): ?>
                                <tr>
                                    <td><?= htmlspecialchars($e['id']) ?></td>
                                    <td><?= htmlspecialchars($e['customer_id'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($e['event_type']) ?></td>
                                    <td><?= htmlspecialchars($e['sent_to'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($e['triggered_by'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($e['ip_address'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($e['notes'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($e['created_at'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8">No audit events found for the specified customer.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
