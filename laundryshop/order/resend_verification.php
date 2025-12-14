<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

require_once "../classes/database.php";
require_once "../classes/customer.php";
require_once "../classes/mailer.php";
require_once "../classes/user.php";
require_once "../classes/verification_audit.php";
require_once "../classes/notification.php";
require_once "../classes/sms_notifier.php";
require_once __DIR__ . '/../includes/config.php';

$db = new Database();
$pdo = $db->connect();
$customerObj = new Customer($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: createcustomer.php');
    exit;
}
// detect AJAX request
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

function respondJson($payload, $httpCode = 200){
    header('Content-Type: application/json');
    http_response_code($httpCode);
    echo json_encode($payload);
    exit;
}
// Log attempts for debugging (helps trace 404/403 issues when triggered)
error_log('DEBUG: resend_verification invoked: user_id=' . ($_SESSION['user_id'] ?? 'unknown') . ' method=' . $_SERVER['REQUEST_METHOD'] . ' uri=' . ($_SERVER['REQUEST_URI'] ?? 'unknown'));

$customer_id = (int)($_POST['customer_id'] ?? 0);
$redirect_to = $_POST['redirect_to'] ?? '';
if ($customer_id <= 0) {
    header('Location: createcustomer.php?error=invalidid');
    exit;
}

// Fetch customer
$customer = $customerObj->fetchCustomer($customer_id);
if (!$customer) {
    header('Location: createcustomer.php?error=notfound');
    exit;
}

if (empty($customer['email'])) {
    header('Location: createcustomer.php?error=noemail');
    exit;
}

// RATE LIMIT: prevent resends too frequently using customer's email_verification_sent_at
if (!empty($customer['email_verification_sent_at'])) {
    $sent_at = strtotime($customer['email_verification_sent_at']);
    $now = time();
    if (($now - $sent_at) < VERIFICATION_RESEND_COOLDOWN) {
        // log throttled attempt
        $audit = new VerificationAudit($pdo);
        $audit->logEvent($customer_id, 'resent_throttled', $customer['email_verification_token'] ?? null, $customer['email'], $_SESSION['user_id'] ?? null, $_SERVER['REMOTE_ADDR'] ?? null, 'Resend throttled due to cooldown');
        // return JSON if AJAX, otherwise redirect back to referring page with throttle flag
        if ($isAjax) {
            respondJson(['status'=>'throttled','message'=>'You are requesting resends too frequently. Please wait before trying again.']);
        }
        $base_web = dirname(dirname($_SERVER['SCRIPT_NAME']));
        $redirect_to_safe = in_array($redirect_to, ['admin/view_unverified_customers.php', 'order/createcustomer.php']) ? $base_web . '/' . $redirect_to : $base_web . '/order/createcustomer.php';
        header('Location: ' . $redirect_to_safe . '?resend=throttled');
        exit;
    }
}

// Generate token and update
$token = $customerObj->generateVerificationToken($customer_id);
if (!$token) {
    if ($isAjax) respondJson(['status'=>'error','message'=>'Failed to generate token'], 500);
    header('Location: createcustomer.php?error=tokengeneration');
    exit;
}

$verify_url = sprintf("%s/order/verify_customer.php?token=%s", rtrim((isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'], '/'), $token);
$subject = 'Please verify your Laundry Shop email';
$message = "Hello " . htmlspecialchars($customer['name']) . ",<br><br>Please verify your email by clicking the link below:<br><a href='$verify_url'>$verify_url</a><br><br>Thank you!";

// Attempt to send verification email
$mailer = new Mailer();
$sent = $mailer->send($customer['email'], $subject, $message, true);
if (!$sent) {
    error_log('DEBUG: resend_verification failed to send email to ' . $customer['email'] . '; verify link: ' . $verify_url . ' token: ' . $token);
} else {
    error_log('DEBUG: resend_verification sent email to ' . $customer['email'] . ' with token: ' . $token);
}

// Write audit for resend attempt
$audit = new VerificationAudit($pdo);
$audit->logEvent($customer_id, $sent ? 'resent' : 'resend_failed', $token, $customer['email'], $_SESSION['user_id'] ?? null, $_SERVER['REMOTE_ADDR'] ?? null, $sent ? 'Resend success' : 'Resend failed');

// Add in-system notifications: create a customer notification and admin notifications
$notification = new Notification($pdo);
// For customer (they may not be regular logged in users; store by customer_id to be viewed by admins)
$notification->create('customer', $customer_id, $sent ? 'customer_verification_sent' : 'customer_verification_failed', $sent ? 'Verification Email Sent' : 'Verification Email Failed', $sent ? "A verification email was sent to {$customer['email']}" : "Failed to send verification email to {$customer['email']}", $verify_url, $_SESSION['user_id'] ?? null);
// Notify admins in-app
$notification->createForAdmins($sent ? "Verification email resent to {$customer['name']}" : "Failed to resend verification to {$customer['name']}", $sent ? "Verification email was resent to customer {$customer['name']} ({$customer['email']})." : "Attempt to resend verification to {$customer['name']} ({$customer['email']}) failed.", $verify_url, $pdo);

// send SMS to phone if email not available or if configured
$sms = new SmsNotifier();
$phone = $customer['phone_number'] ?? null;
if ($sms->enabled() && !empty($phone)){
    $msg = sprintf(SMS_VERIFICATION_TEMPLATE, $customer['name'], $verify_url);
    $sms->send($phone, $msg);
}

if ($sent) {
    // compute absolute web path locations to ensure correct redirect
    $order_web_dir = dirname($_SERVER['SCRIPT_NAME']);
    $base_web = dirname($order_web_dir);
    $location = $order_web_dir . '/createcustomer.php?resend=success';
    // log and notify admins
    error_log("Resend verification: Email sent to customer_id={$customer_id} ({$customer['email']}) by user_id=" . ($_SESSION['user_id'] ?? 'unknown'));
    // send a notification to admins if available
    $userObjForAdmins = new User($pdo);
    $admin_emails = $userObjForAdmins->getAdminEmails();
    if (!empty($admin_emails)) {
        $admin_subject = "Verification email resent for customer {$customer['name']}";
        $admin_message = "The verification email for customer {$customer['name']} (ID: {$customer_id}) was resent by user ID: " . ($_SESSION['user_id'] ?? 'unknown') . " on " . date('Y-m-d H:i:s') . ".";
        foreach ($admin_emails as $admin_email) {
            if (!empty($admin_email)) {
                $mailer->send($admin_email, $admin_subject, $admin_message, true);
            }
        }
    }
} else {
    $order_web_dir = $order_web_dir ?? dirname($_SERVER['SCRIPT_NAME']);
    $base_web = $base_web ?? dirname($order_web_dir);
    $location = $order_web_dir . '/createcustomer.php?resend=failed';
    error_log("Resend verification: FAILED sending to customer_id={$customer_id} ({$customer['email']}) by user_id=" . ($_SESSION['user_id'] ?? 'unknown'));
}

// If redirect_to is provided and is an allowed admin path, redirect there instead
$allowed = ['admin/view_unverified_customers.php', 'order/createcustomer.php'];
if (!empty($redirect_to) && in_array($redirect_to, $allowed)) {
    $order_web_dir = $order_web_dir ?? dirname($_SERVER['SCRIPT_NAME']);
    $base_web = $base_web ?? dirname($order_web_dir);
    $glue = (strpos($location, '?') !== false) ? '&' : '?';
    $params = substr($location, strpos($location, '?') + 1);
    // Build absolute redirect URL under web root
    $redirect_url = $base_web . '/' . $redirect_to . $glue . $params;
    if ($isAjax) {
        // Craft a friendly JSON payload mirroring redirect status
        $payload = ['status' => $sent ? 'success' : 'error', 'message' => $sent ? 'Verification email resent' : 'Failed to send verification email', 'redirect' => $redirect_url];
        respondJson($payload, $sent ? 200 : 500);
    }
    header('Location: ' . $redirect_url);
    exit;
}
// Fallback: return JSON for AJAX, or redirect to computed default location (absolute path)
if ($isAjax) {
    $payload = ['status' => $sent ? 'success' : 'error', 'message' => $sent ? 'Verification email resent' : 'Failed to send verification email', 'redirect' => $location];
    respondJson($payload, $sent ? 200 : 500);
}
header('Location: ' . $location);
exit;
?>