<?php
session_start();

// Access control: only admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../classes/database.php";
require_once "../classes/user.php";

$database = new Database();
$pdo_conn = $database->connect();
$userObj = new User($pdo_conn);

$errors = [];
$status_message = '';

if (!isset($_GET['id'])) {
    header('Location: view_users.php?error=noid');
    exit;
}

$uid = (int) $_GET['id'];
$targetUser = $userObj->fetchUser($uid);
if (!$targetUser) {
    header('Location: view_users.php?error=notfound');
    exit;
}

// Prevent editing self role to keep safety
$isSelf = ($_SESSION['user_id'] == $uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(htmlspecialchars($_POST['name'] ?? ''));
    $role = trim(htmlspecialchars($_POST['role'] ?? 'staff'));
    $new_password = $_POST['password'] ?? null;
    $confirm_password = $_POST['confirm_password'] ?? null;
    $email = trim(htmlspecialchars($_POST['email'] ?? ''));
    $admin_confirm_password = $_POST['admin_confirm_password'] ?? null; // required for role change

    if (empty($name)) {
        $errors['name'] = 'Full name is required.';
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (empty($role) || !in_array($role, ['staff', 'admin'])) {
        $errors['role'] = 'Invalid role.';
    }
    if ($new_password) {
        if (strlen($new_password) < 6) $errors['password'] = 'Password must be at least 6 characters.';
        if ($new_password !== $confirm_password) $errors['confirm_password'] = 'Passwords do not match.';
    }

    // If role is changing, validate admin's password
    $role_changed = ($role !== $targetUser['role']);
    if ($role_changed) {
        if (empty($admin_confirm_password)) {
            $errors['admin_confirm_password'] = 'Please confirm your password to change role.';
        } else {
            // verify admin password using loginUser
            $admin_user_record = $userObj->loginUser($_SESSION['username'], $admin_confirm_password);
            if (!$admin_user_record) {
                $errors['admin_confirm_password'] = 'Admin password confirmation failed.';
            }
        }
    }

    // Prevent self-downgrade and last-admin downgrade
    if ($isSelf && $role === 'staff') {
        $errors['role'] = 'You cannot downgrade your own account while logged in.';
    }
    if ($role_changed && $targetUser['role'] === 'admin' && $role === 'staff') {
        $adminCount = $userObj->countAdmins();
        if ($adminCount <= 1) {
            $errors['role'] = 'Cannot downgrade the last admin account.';
        }
    }

    if (empty($errors)) {
        $old_role = $targetUser['role'];
        $old_email = $targetUser['email'] ?? '';
        $updated = $userObj->updateUserById($uid, $name, $role, $new_password ?: null, !empty($email) ? $email : null);
        if ($updated) {
            if ($role_changed) {
                $userObj->logRoleChange($_SESSION['user_id'], $uid, $old_role, $role);
                // Send notification email to the user if they have an email
                require_once "../classes/mailer.php";
                $mailer = new Mailer();
                // Re-fetch user to get updated email
                $targetUser = $userObj->fetchUser($uid);
                $send_to_email = !empty($targetUser['email']) ? $targetUser['email'] : $old_email;
                if (!empty($send_to_email)) {
                    $subject = 'Your account role has changed';
                    $message = "Hello {$targetUser['username']},<br><br>Your role has been changed from {$old_role} to {$role} by {$_SESSION['username']}. If you did not expect this change, contact your system administrator.<br><br>Thank you.";
                    $mailer->send($send_to_email, $subject, $message, true);
                }
                // Send a copy to the admin who made the change if they have an email
                $adminUser = $userObj->fetchUser($_SESSION['user_id']);
                if ($adminUser && !empty($adminUser['email'])) {
                    $admin_subject = "You changed {$targetUser['username']}'s role to {$role}";
                    $admin_message = "Hello {$adminUser['username']},<br><br>You updated the role of user {$targetUser['username']} from {$old_role} to {$role}. If this was not intentional, please review the change.<br><br>Thank you.";
                    $mailer->send($adminUser['email'], $admin_subject, $admin_message, true);
                }
            }
            $status_message = 'User updated successfully.';
            $targetUser = $userObj->fetchUser($uid);
        } else {
            $errors['general'] = 'Failed to update user.';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit User</title>
    <link rel="stylesheet" href="../includes/admin_styles.css">
</head>
<body>
    <div class="main-container">
        <div class="card">
            <div class="header">
                <h1 class="h-title">Edit User: <?= htmlspecialchars($targetUser['username']) ?></h1>
                <div class="actions"><a href="view_users.php" class="button-link tertiary" style="background:transparent;color:#007bff;padding:6px 10px; border-radius:6px;">← Back to Users</a></div>
            </div>
            
            <?php if ($status_message): ?><p class="success"><?= htmlspecialchars($status_message) ?></p><?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div class="error" style="color:var(--danger);">
                <?php foreach ($errors as $e) echo '<p>' . htmlspecialchars($e) . '</p>'; ?>
                </div>
            <?php endif; ?>
<?php if ($status_message): ?><p style="color:green"><?= htmlspecialchars($status_message) ?></p><?php endif; ?>
<?php if (!empty($errors)): ?>
    <div style="color:red;">
    <?php foreach ($errors as $e) echo '<p>' . htmlspecialchars($e) . '</p>'; ?>
    </div>
<?php endif; ?>

<form method="post">
    <label>Full Name</label>
    <input class="form-control" type="text" name="name" value="<?= htmlspecialchars($targetUser['name']) ?>" required>
    <label>Email (optional)</label>
    <input class="form-control" type="email" name="email" value="<?= htmlspecialchars($targetUser['email'] ?? '') ?>">
    <?php if (!empty($errors['email'])): ?><p style="color:red"><?= htmlspecialchars($errors['email']) ?></p><?php endif; ?>

    <label>Role</label>
    <select class="form-control" name="role">
        <option value="staff" <?= ($targetUser['role'] == 'staff') ? 'selected' : '' ?>>Staff</option>
        <option value="admin" <?= ($targetUser['role'] == 'admin') ? 'selected' : '' ?>>Admin</option>
    </select>

    <label>New Password (leave blank to keep current)</label>
    <input class="form-control" type="password" name="password">
    <label>Confirm New Password</label>
    <input class="form-control" type="password" name="confirm_password">

    <label>Confirm your admin password (required for role change)</label>
    <input class="form-control" type="password" name="admin_confirm_password">

    <div class="form-actions" style="margin-top:12px;">
        <input type="submit" class="action-button btn-fixed" value="Update User">
        <a class="button-link tertiary" href="view_users.php">Cancel</a>
    </div>
</form>
        </div>
    </div>
</body>
</html>
