<?php
require_once "../classes/database.php";
require_once "../classes/customer.php";
require_once "../classes/mailer.php";
require_once "../classes/user.php";
require_once "../classes/verification_audit.php";
require_once "../classes/notification.php";
require_once "../classes/sms_notifier.php";
require_once __DIR__ . '/../includes/config.php';

$db = new Database();
$pdo_conn = $db->connect();
$customerObj = new Customer($pdo_conn);

$token = trim($_GET['token'] ?? '');
if (empty($token)) {
    header('Location: ../order/createcustomer.php?verification=invalid');
    exit;
}

// Fetch the customer row (if exists) to get email and name for notifications
$stmt = $pdo_conn->prepare("SELECT id, name, email, phone_number FROM customer WHERE email_verification_token = :token LIMIT 1");
$stmt->execute([':token' => $token]);
$customer_row = $stmt->fetch(PDO::FETCH_ASSOC);
$verified = $customerObj->verifyByToken($token);
if ($verified === true) {
    // Send confirmation email to the customer
    if (!empty($customer_row['email'])) {
        $mailer = new Mailer();
        $subject = 'Your email is verified';
        $message = "Hello " . htmlspecialchars($customer_row['name']) . ",<br><br>Your email has been successfully verified. Thank you for confirming your email address.<br><br>Thank you!";
        $sent = $mailer->send($customer_row['email'], $subject, $message, true);
        error_log('Verification confirmation email ' . ($sent ? 'sent' : 'failed') . ' to: ' . ($customer_row['email'] ?? 'unknown'));
    }
    // Notify admins
    $userObj = new User($pdo_conn);
    $admin_emails = $userObj->getAdminEmails();
    if (!empty($admin_emails)) {
        $admin_subject = 'Customer email verified';
        $admin_message = "Customer " . ($customer_row['name'] ?? 'Unknown') . " (ID: " . ($customer_row['id'] ?? 'unknown') . ") was verified on " . date('Y-m-d H:i:s') . ".";
        $mailer = $mailer ?? new Mailer();
        foreach ($admin_emails as $admin_email) {
            if (!empty($admin_email)) {
                $mailer->send($admin_email, $admin_subject, $admin_message, true);
            }
        }
    }
    header('Location: ../order/createcustomer.php?verification=success');
    // audit: successful verified
    // create in-system notifications for customer and admins
    $notification = new Notification($pdo_conn);
    if (!empty($customer_row['id'])) {
        $notification->create('customer', $customer_row['id'], 'customer_verified', 'Email Verified', 'Your email has been successfully verified.', null, null);
    }
    $notification->createForAdmins("Customer verified: " . ($customer_row['name'] ?? ''), "Customer " . ($customer_row['name'] ?? '') . " (ID: " . ($customer_row['id'] ?? '') . ") has verified their email.", null, $pdo_conn);
    // Optionally alert via SMS if configured
    $sms = new SmsNotifier();
    if ($sms->enabled() && !empty($customer_row['phone_number'])){
        $sms->send($customer_row['phone_number'], "Your email has been verified.");
    }
    $audit = new VerificationAudit($pdo_conn);
    $audit->logEvent($customer_row['id'] ?? null, 'verified', $token, $customer_row['email'] ?? null, null, $_SERVER['REMOTE_ADDR'] ?? null, 'Customer verified via token');
    exit;
} elseif ($verified === 'expired') {
    // audit: expired
    $audit = new VerificationAudit($pdo_conn);
    $audit->logEvent($customer_row['id'] ?? null, 'expired', $token, $customer_row['email'] ?? null, null, $_SERVER['REMOTE_ADDR'] ?? null, 'Token expired');
    // notify admins and customer
    $notification = new Notification($pdo_conn);
    if (!empty($customer_row['id'])) {
        $notification->create('customer', $customer_row['id'], 'customer_verification_expired', 'Verification Token Expired', 'Verification token expired. Please request a new verification email.', null, null);
    }
    $notification->createForAdmins("Verification token expired for {$customer_row['name']}", "Verification attempt failed due to expiration for customer: " . ($customer_row['name'] ?? ''), null, $pdo_conn);
    header('Location: ../order/createcustomer.php?verification=expired');
    exit;
} else {
    // audit: notfound/invalid
    $audit = new VerificationAudit($pdo_conn);
    $audit->logEvent($customer_row['id'] ?? null, 'invalid', $token, $customer_row['email'] ?? null, null, $_SERVER['REMOTE_ADDR'] ?? null, 'Token not found or invalid');
    // notify admins and customer
    $notification = new Notification($pdo_conn);
    if (!empty($customer_row['id'])) {
        $notification->create('customer', $customer_row['id'], 'customer_verification_invalid', 'Invalid Verification Token', 'Verification token invalid. Please request a new verification email.', null, null);
    }
    $notification->createForAdmins("Invalid verification attempt for {$customer_row['name']}", "Invalid verification token used for customer: " . ($customer_row['name'] ?? ''), null, $pdo_conn);
    header('Location: ../order/createcustomer.php?verification=notfound');
    exit;
}
