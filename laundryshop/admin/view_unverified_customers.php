<?php
session_start();

// Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

require_once "../classes/database.php";
require_once "../classes/customer.php";

$db = new Database();
$pdo = $db->connect();
$customerObj = new Customer($pdo);
// compute a web-root absolute path for sending forms to order folder (prevents relative path 404s)
$resend_url = dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/order/resend_verification.php';

// Fetch unverified customers who have an email
$sql = "SELECT id, name, phone_number, email, email_verification_sent_at FROM customer WHERE email IS NOT NULL AND email_verified_at IS NULL ORDER BY email_verification_sent_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Unverified Customers</title>
    <link rel="stylesheet" href="../includes/admin_styles.css">
</head>
<body>
    <div class="main-container">
        <div class="card">
            <div class="header">
                <h1 class="h-title">Unverified Customers</h1>
                <div class="actions"><a class="action-link" href="view_users.php">← Back to Users</a></div>
            </div>
    <?php if (isset($_GET['resend']) && $_GET['resend'] === 'success'): ?>
        <div class="status-alert success">Verification email resent successfully.</div>
    <?php elseif (isset($_GET['resend']) && $_GET['resend'] === 'failed'): ?>
        <div class="status-alert error">Failed to resend verification email.</div>
    <?php elseif (isset($_GET['resend']) && $_GET['resend'] === 'throttled'): ?>
        <div class="status-alert error">Too many resend attempts recently. Try again later.</div>
    <?php endif; ?>
            <p>
                <a class="action-link" href="view_users.php">← Back to Users</a>
                <a class="action-link" href="../dashboard.php" style="margin-left:8px">← Dashboard</a>
            </p>

    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Sent At</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['id']) ?></td>
                        <td><?= htmlspecialchars($r['name']) ?></td>
                        <td><?= htmlspecialchars($r['phone_number']) ?></td>
                        <td><?= htmlspecialchars($r['email']) ?></td>
                        <td><?= htmlspecialchars($r['email_verification_sent_at'] ?? '') ?></td>
                        <td>
                            <form method="post" action="<?= htmlspecialchars($resend_url) ?>" class="ajax-form" data-action="resend" style="display:inline;">
                                <input type="hidden" name="customer_id" value="<?= $r['id'] ?>">
                                <input type="hidden" name="redirect_to" value="admin/view_unverified_customers.php">
                                <input type="submit" class="action-button btn-fixed resend-button" value="Resend">
                            </form>
                            <a class="action-link" href="view_verification_audit.php?customer_id=<?= $r['id'] ?>" style="margin-left:8px">View Audit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6">No unverified customers found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
        </div>
    </div>
    <div class="toast-container" id="toast-container" aria-live="polite" aria-atomic="true"></div>
    <script>
        function showToast(type, message, timeout=4000){
            const container = document.getElementById('toast-container');
            if(!container) return;
            const toast = document.createElement('div');
            toast.className = 'toast ' + (type||'info');
            toast.textContent = message;
            container.appendChild(toast);
            setTimeout(()=>{ toast.classList.add('fade-out'); }, timeout);
            setTimeout(()=>{ container.removeChild(toast); }, timeout + 400);
        }

        // Intercept AJAX forms
        document.addEventListener('submit', function(e){
            const form = e.target;
            if(!form.classList.contains('ajax-form')) return;
            e.preventDefault();
            const action = form.getAttribute('action');
            const formData = new FormData(form);
            fetch(action, {method:'POST', body:formData, headers:{'X-Requested-With':'XMLHttpRequest'}})
                .then(r => r.json())
                .then(data => {
                    if(data && data.status){
                        if(data.status === 'success'){
                            showToast('success', data.message || 'Done');
                            // Optionally refresh the row or table
                            setTimeout(()=> location.reload(), 800);
                        } else if(data.status === 'throttled'){
                            showToast('error', data.message || 'Throttled');
                        } else {
                            showToast('error', data.message || 'Failed');
                        }
                    } else {
                        showToast('error','Unexpected response');
                    }
                }).catch(err=>{ console.error(err); showToast('error', 'Network error');});
            return false;
        });
    </script>
</body>
</html>
