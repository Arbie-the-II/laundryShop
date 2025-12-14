<?php
session_start();

//ADMIN ACCESS CONTROL
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../classes/database.php";
require_once "../classes/user.php";

$database = new Database();
$pdo_conn = $database->connect();

$userObj = new User($pdo_conn);

// Check for messages
$success_message = "";
if(isset($_GET['message']) && $_GET['message'] == 'User_Deleted'){
    $success_message = "User successfully deleted.";
} elseif(isset($_GET['error']) && $_GET['error'] == 'Cannot_Delete_Own_Account'){
    $success_message = "Error: You cannot delete your own account while logged in.";
}

// Fetch all users
$users = $userObj->viewUsers();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View System Users</title>
    <link rel="stylesheet" href="../includes/admin_styles.css">
</head>
<body>
    <div class="main-container">
        <div class="card">
            <div class="header">
                <h1 class="h-title">System User List</h1>
                <div class="actions"><a href="../dashboard.php" class="button-link tertiary" style="background:transparent;color:#007bff;padding:6px 10px; border-radius:6px;">← Back to Dashboard</a></div>
            </div>

        <?php if (!empty($success_message)): ?>
            <p class="success"><?= $success_message ?></p>
        <?php endif; ?>

            <p><a href="register_user.php" class="button-link">+ Add New User</a> <a href="view_unverified_customers.php" class="button-link info" style="margin-left: 10px;">📧 Unverified Customers</a> <a href="view_audit_log.php" class="button-link tertiary" style="margin-left: 10px;">🔎 View Audit Log</a></p>

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Date Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                foreach($users as $user){
                    // Prevent admin from deleting their own account while logged in
                    $disable_delete = ($user['id'] == $_SESSION['user_id']);
                    $delete_message = $disable_delete 
                        ? "You cannot delete your own account while logged in." 
                        : "Are you sure you want to delete the user " . $user["username"] . "?";
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($user["username"]) ?></td>
                    <td><?= htmlspecialchars($user["name"]) ?></td>
                    <td><?= htmlspecialchars($user["email"] ?? '') ?></td>
                    <td><span class="role-badge <?= ($user['role'] == 'admin' ? 'admin' : 'staff') ?>"><?= ucfirst($user["role"]) ?></span></td>
                    <td><?= date("Y-m-d", strtotime($user["date_created"])) ?></td>
                    <td>
                        <a href="edit_user.php?id=<?= $user["id"] ?>" class="action-button btn-fixed">Edit</a>
                        <a href="delete_user.php?id=<?= $user["id"] ?>" onclick="return confirm('<?= $delete_message ?>')" class="action-button action-buttonTwo-submit btn-fixed <?= $disable_delete ? 'disabled-delete' : '' ?>">Delete</a>
                    </td>
                </tr>
                <?php } ?>
                <?php if (empty($users)): ?>
                    <tr><td colspan="7" style="text-align: center;">No system users found. Please create the first admin account.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</body>
</html>