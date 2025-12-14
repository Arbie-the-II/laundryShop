<?php
session_start();

require_once "../classes/database.php";
require_once "../classes/user.php";

$database = new Database();
$pdo_conn = $database->connect();

$userObj = new User($pdo_conn);

// --- ACCESS CONTROL FOR FIRST-TIME SETUP ---
$total_users_count = $userObj->countAllUsers();

if ($total_users_count > 0) {
    // Users exist: Require logged-in 'admin' role
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header("Location: ../login.php");
        exit;
    }
}

$user = [
    "username" => "",
    "name" => "",
    "role" => ($total_users_count > 0) ? "staff" : "admin",
    "email" => "",
    "password" => "",
    "confirm_password" => ""
];
$errors = [];
$username_exists_allow_downgrade = false;
$admin_confirm_password = '';
$username_exists_allow_downgrade = false; // flag for allowing admin-to-staff downgrade via same username

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Sanitize and Collect Data
    $user["username"] = trim(htmlspecialchars($_POST["username"]));
    $user["name"] = trim(htmlspecialchars($_POST["name"]));
    $user["password"] = $_POST["password"];
    $user["confirm_password"] = $_POST["confirm_password"];
    $user['email'] = trim(htmlspecialchars($_POST['email'] ?? ''));
    $admin_confirm_password = $_POST['admin_confirm_password'] ?? '';
    
    if ($total_users_count === 0) {
        $user["role"] = 'admin';
    } else {
        $user["role"] = trim(htmlspecialchars($_POST["role"]));
    }

    // 2. Validation Checks
    if (empty($user["username"])) {
        $errors["username"] = "Username is required.";
    } elseif ($userObj->isUserExist($user["username"])) {
        // Allow Admin to convert an existing Admin user to Staff by using the same username
        if ($total_users_count > 0 && isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && $user["role"] === 'staff') {
            // We'll handle this case later during execution; mark as allowed but set a flag
            $username_exists_allow_downgrade = true;
        } else {
            $errors["username"] = "Username already exists.";
        }
    }

    if (empty($user["name"])) {
        $errors["name"] = "Full name is required.";
    }
    if (!empty($user['email']) && !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    
    if (empty($user["role"]) || !in_array($user["role"], ['staff', 'admin'])) {
        $errors["role"] = "Invalid role selected.";
    }

    if (empty($user["password"]) || strlen($user["password"]) < 6) {
        $errors["password"] = "Password must be at least 6 characters.";
    } elseif ($user["password"] !== $user["confirm_password"]) {
        $errors["confirm_password"] = "Passwords do not match.";
    }

    // 3. Execution (Registration)
    if (empty(array_filter($errors))) {
        $userObj->username = $user["username"];
        $userObj->name = $user["name"];
        $userObj->role = $user["role"];
        $userObj->email = $user['email'] ?? null;
        // registerUser() expects the plaintext password to be stored in $userObj->password_hash
        $userObj->password_hash = $user["password"];

        // If username existed and admin is downgrading to staff, perform update instead of insert
        if (!empty($username_exists_allow_downgrade) && $username_exists_allow_downgrade === true) {
            $existingUser = $userObj->fetchUserByUsername($userObj->username);
            if ($existingUser && $existingUser['role'] === 'admin') {
                // Prevent admin from downgrading their own account while logged in
                if (isset($_SESSION['user_id']) && $existingUser['id'] == $_SESSION['user_id']) {
                    $errors['username'] = "You cannot downgrade your own account while logged in.";
                } else {
                    // require admin confirm password to allow downgrade
                    if (empty($admin_confirm_password)) {
                        $errors['admin_confirm_password'] = 'Please confirm your password to change the role.';
                    } else {
                        $admin_user_record = $userObj->loginUser($_SESSION['username'], $admin_confirm_password);
                        if (!$admin_user_record) {
                            $errors['admin_confirm_password'] = 'Admin password confirmation failed.';
                        }
                    }
                    
                    // Prevent downgrading the last remaining admin
                    $adminCount = $userObj->countAdmins();
                    if ($adminCount <= 1) {
                        $errors['general'] = "Cannot downgrade the last admin account. At least one admin must remain.";
                    } else {
                // Update: change role to staff, update name and password
                        $updated = $userObj->updateUserById($existingUser['id'], $userObj->name, 'staff', $user["password"], $userObj->email);
                        if ($updated) {
                        // Audit the role change
                        $userObj->logRoleChange($_SESSION['user_id'], $existingUser['id'], 'admin', 'staff');
                            // Send notification email to the changed user if they have an email
                            require_once "../classes/mailer.php";
                            $mailer = new Mailer();
                            // pick the updated email if provided, otherwise fallback to existing
                            $notify_email = !empty($userObj->email) ? $userObj->email : $existingUser['email'];
                            if (!empty($notify_email)) {
                                $subject = 'Your account role has changed';
                                $message = "Hello {$existingUser['username']},<br><br>Your role has been changed from Admin to Staff by {$_SESSION['username']}. If you did not expect this change, contact your system administrator.<br><br>Thank you.";
                                $mailer->send($notify_email, $subject, $message, true);
                            }
                            // Send a copy to the admin who performed the change
                            $adminRecord = $userObj->fetchUser($_SESSION['user_id']);
                            if ($adminRecord && !empty($adminRecord['email'])) {
                                $admin_subject = "You changed {$existingUser['username']}'s role to Staff";
                                $admin_message = "Hello {$adminRecord['username']},<br><br>You updated the role of user {$existingUser['username']} from Admin to Staff. If this was not intentional, please review the change.<br><br>Thank you.";
                                $mailer->send($adminRecord['email'], $admin_subject, $admin_message, true);
                            }
                        } else {
                            $errors['general'] = "Failed to update existing user to staff.";
                        }
                    }
                }
            } else {
                // This case shouldn't normally happen, but fallback to error
                $errors['general'] = "Cannot downgrade user role: user not found or already staff.";
            }
        } else {
            if ($userObj->registerUser()) {
            // send welcome/notification email if provided
            if (!empty($userObj->email)) {
                require_once "../classes/mailer.php";
                $mailer = new Mailer();
                $subject = 'Your account has been created';
                $message = "Hello {$userObj->username},<br><br>Your account has been created with role: {$userObj->role}. You can login using your username and password.<br><br>Thank you.";
                $mailer->send($userObj->email, $subject, $message, true);
            }
            // Redirect to login page after creating the first account, or dashboard otherwise
            $redirect_page = ($total_users_count === 0) ? "../login.php?success=Account_Created_Successfully" : "../dashboard.php?success=User_Created_Successfully";
            header("Location: " . $redirect_page);
            exit;
        } else {
            $errors["general"] = "Error creating user account in the database.";
        }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register New System User</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 12px;
        }
        .container {
            width: 100%;
            max-width: 720px;
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .main-container { width: 100%; max-width: 980px; margin: auto; padding: 20px; }
        h1 {
            color: #343a40;
            margin-top: 0;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        h2 {
            color: #dc3545;
            text-align: center;
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
            color: #495057;
        }
        input[type="text"],
        input[type="password"],
        select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            box-sizing: border-box;
        }
        input[type="submit"] {
            background-color: #28a745;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
            transition: background-color 0.3s;
        }
        input[type="submit"]:hover {
            background-color: #218838;
        }
        a {
            color: #007bff;
            text-decoration: none;
            margin-left: 15px;
        }
        a:hover {
            text-decoration: underline;
        }
        span {
            color: red;
        }
        p.error {
            color: red;
            margin: 5px 0 0 0;
            font-size: 0.9em;
        }
        fieldset {
            margin-top: 25px;
            padding: 20px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
        }
        legend {
            font-weight: bold;
            color: #007bff;
            padding: 0 10px;
            font-size: 1.1em;
        }
        @media (max-width: 768px) {
            .container { padding: 20px; }
            .main-container { padding: 12px; }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="container">
        <?php if ($total_users_count === 0): ?>
            <h2 style="color: #007bff;">&#9888; Initial System Setup</h2>
            <p style="text-align: center; font-weight: bold;">Create the first **Admin** account to proceed.</p>
        <?php else: ?>
            <h1>Register New System User</h1>
            <p>Admin: **<?= htmlspecialchars($_SESSION['name']) ?>**</p>
        <?php endif; ?>

        <label>Fields with <span>*</span> are required</label>
        <p class="error"><?= $errors["general"] ?? "" ?></p>

        <form action="" method="post">
            <fieldset>
                <legend>User Details</legend>
                <label for="name">Full Name <span>*</span></label>
                <input type="text" name="name" id="name" value="<?= htmlspecialchars($user["name"]) ?>" required>
                <p class="error"><?= $errors["name"] ?? "" ?></p>

                <label for="username">Username <span>*</span></label>
                <input type="text" name="username" id="username" value="<?= htmlspecialchars($user["username"]) ?>" required>
                <p class="error"><?= $errors["username"] ?? "" ?></p>

                <label for="email">Email</label>
                <input type="text" name="email" id="email" value="<?= htmlspecialchars($user["email"] ?? '') ?>">
                <p class="error"><?= $errors["email"] ?? "" ?></p>

                <label for="role">User Role <span>*</span></label>
                <?php if ($total_users_count === 0): ?>
                    <input type="text" value="Admin" disabled style="font-weight: bold; background-color: #e9ecef;">
                    <input type="hidden" name="role" value="admin">
                <?php else: ?>
                    <select name="role" id="role">
                        <option value="staff" <?= ($user["role"] == "staff") ? "selected" : "" ?>>Staff</option>
                        <option value="admin" <?= ($user["role"] == "admin") ? "selected" : "" ?>>Admin</option>
                    </select>
                <?php endif; ?>
                <p class="error"><?= $errors["role"] ?? "" ?></p>
            </fieldset>
            
            <fieldset>
                <legend>Security</legend>
                <label for="password">Password (min 6 chars) <span>*</span></label>
                <input type="password" name="password" id="password" required>
                <p class="error"><?= $errors["password"] ?? "" ?></p>

                <label for="confirm_password">Confirm Password <span>*</span></label>
                <input type="password" name="confirm_password" id="confirm_password" required>
                <p class="error"><?= $errors["confirm_password"] ?? "" ?></p>

                    <label for="admin_confirm_password">Confirm Your Password (required to change role for existing admin)</label>
                    <input type="password" name="admin_confirm_password" id="admin_confirm_password">
                    <p class="error"><?= $errors["admin_confirm_password"] ?? "" ?></p>
            </fieldset>

            <input type="submit" value="Create Account">
            <?php if ($total_users_count > 0): ?>
                <a href="../dashboard.php">Cancel</a>
            <?php endif; ?>
        </form>
        </div>
    </div>
</body>
</html>