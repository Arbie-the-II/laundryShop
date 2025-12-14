<?php
session_start();


// Access Control Check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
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

$database = new Database();
$pdo_conn = $database->connect();

    $customerObj = new Customer($pdo_conn);
    require_once __DIR__ . '/../classes/notification.php';
    $notifObj = new Notification($pdo_conn);

// --- Initialization ---
$new_customer = [
    "name" => "",
    "phone_number" => "",
    "email" => ""
];
$new_customer_errors = [];
$search_term = "";
$existing_customers = [];


// --- LOGIC FOR NEW CUSTOMER CREATION (POST) ---
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'new_customer'){
    
    // 1. Sanitize and Collect Data
    $new_customer["name"] = trim(htmlspecialchars($_POST["name"]));
    $new_customer["phone_number"] = trim(htmlspecialchars($_POST["phone_number"]));
    $new_customer["email"] = trim(htmlspecialchars($_POST["email"] ?? ''));

    // 2. Validation Checks
    if(empty($new_customer["name"])){
        $new_customer_errors["name"] = "Customer name is required.";
    }

    if(empty($new_customer["phone_number"])){
        $new_customer_errors["phone_number"] = "Phone number is required.";
    } elseif ($customerObj->isCustomerExist($new_customer["phone_number"])) {
        $new_customer_errors["phone_number"] = "A customer with this phone number already exists. Please select them below.";
    }
    if (!empty($new_customer['email']) && !filter_var($new_customer['email'], FILTER_VALIDATE_EMAIL)) {
        $new_customer_errors['email'] = 'Please enter a valid email address.';
    }

    // 3. Execution (Customer Creation)
    if(empty(array_filter($new_customer_errors))){
        $customerObj->name = $new_customer["name"];
        $customerObj->phone_number = $new_customer["phone_number"];
        $customerObj->email = $new_customer['email'] ?: null;
        // Generate a verification token and store it
        $customerObj->email_verification_token = bin2hex(random_bytes(16));
        $customerObj->email_verification_sent_at = date('Y-m-d H:i:s');

        if($customerObj->addCustomer()){
            $new_customer_id = $pdo_conn->lastInsertId();

            // audit: customer created
            $audit = new VerificationAudit($pdo_conn);
            $audit->logEvent($new_customer_id, 'created', $customerObj->email_verification_token ?? null, $customerObj->email ?? null, $_SESSION['user_id'] ?? null, $_SERVER['REMOTE_ADDR'] ?? null, 'Customer created');

            // Send verification email if email provided
            $verification_sent = null;
            if(!empty($customerObj->email)) {
                $mailer = new Mailer();
                $verify_url = sprintf("%s/order/verify_customer.php?token=%s", rtrim((isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'], '/'), $customerObj->email_verification_token);
                $subject = 'Verify your Laundry Shop Account';
                $message = "Hello " . htmlspecialchars($customerObj->name) . ",<br><br>Please verify your email by clicking the link below:<br><a href='$verify_url'>$verify_url</a>\n<br><br>Thank you!";
                $verification_sent = $mailer->send($customerObj->email, $subject, $message, true);
                error_log('DEBUG: createcustomer verification send result: ' . ($verification_sent ? 'sent' : 'failed') . ' for email: ' . $customerObj->email);
                if (!$verification_sent) {
                    // Log the verify link so admins can troubleshoot in dev environments
                    error_log('DEBUG: Verification token/link for customer (ID: ' . $new_customer_id . '): ' . $verify_url . ' (token: ' . $customerObj->email_verification_token . ')');
                }
                // Log into audit table
                $audit = new VerificationAudit($pdo_conn);
                $audit->logEvent($new_customer_id, $verification_sent ? 'sent' : 'send_failed', $customerObj->email_verification_token, $customerObj->email, $_SESSION['user_id'] ?? null, $_SERVER['REMOTE_ADDR'] ?? null, $verification_sent ? 'Initial verification sent' : 'Initial send failed');

                // create notifications (customer + admins)
                $notification = new Notification($pdo_conn);
                $notification->create('customer', $new_customer_id, $verification_sent ? 'customer_verification_sent' : 'customer_verification_failed', $verification_sent ? 'Verification Email Sent' : 'Verification Email Failed', $verification_sent ? "A verification email was sent to {$customerObj->email}" : "Failed to send verification to {$customerObj->email}", $verify_url, $_SESSION['user_id'] ?? null);
                $notification->createForAdmins($verification_sent ? "New verification sent for {$customerObj->name}" : "Failed sending verification for {$customerObj->name}", $verification_sent ? "Verification email sent to new customer {$customerObj->name} ({$customerObj->email})." : "Attempt to send verification to new customer {$customerObj->name} failed.", $verify_url, $pdo_conn);
                // Optionally send SMS to phone if no email or if configured
                $sms = new SmsNotifier();
                $phone = trim($_POST['phone_number'] ?? '');
                if ($sms->enabled() && !empty($phone)){
                    $smsMsg = sprintf(SMS_VERIFICATION_TEMPLATE, $customerObj->name, $verify_url);
                    $sms_sent = $sms->send($phone, $smsMsg);
                    if ($sms_sent) error_log('SmsNotifier: sent SMS to ' . $phone);
                    else error_log('SmsNotifier: failed to send SMS to ' . $phone);
                }
            }

            // Notify admins that a verification has been sent for transparency
            $userObj = new User($pdo_conn);
            $admin_emails = $userObj->getAdminEmails();
            if (!empty($admin_emails)) {
                $admin_subject = 'Verification email sent to new customer';
                $admin_message = "A verification email was sent to new customer {$customerObj->name} (Email: {$customerObj->email}) on " . date('Y-m-d H:i:s') . ".";
                foreach ($admin_emails as $admin_email) {
                    if (!empty($admin_email)) {
                        $mailer->send($admin_email, $admin_subject, $admin_message, true);
                    }
                }
            }

            // Redirect to the order creation page (sibling file)
            $redirect_url = "createorder.php?customer_id=" . $new_customer_id;
            if (!is_null($verification_sent)) {
                $redirect_url .= ($verification_sent ? '&verification_sent=1' : '&verification_sent=0');
            }
            header("Location: " . $redirect_url); 
            exit;
        }else{
            $new_customer_errors["general"] = "Error creating the customer in the database.";
        }
    }
}

// --- LOGIC FOR EXISTING CUSTOMER SEARCH (GET or POST) ---
if($_SERVER["REQUEST_METHOD"] == "GET" || $_SERVER["REQUEST_METHOD"] == "POST"){
    // Handle search query for existing customers
    $search_term = isset($_REQUEST["customer_search"]) ? trim(htmlspecialchars($_REQUEST["customer_search"])) : "";
    
    // ASSUMPTION: viewCustomers() method exists in ../classes/customer.php
    $existing_customers = $customerObj->viewCustomers($search_term);
}

// End of PHP logic block - start of HTML presentation
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Selection for New Order</title>
    <style>
        /* Standalone Page Styles */
        body { 
            font-family: Arial, sans-serif; 
            margin: 0; 
            padding: 10px; 
            background-color: #f8f9fa; 
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .main-container {
            width: 100%;
            max-width: 900px; 
            margin: auto;
        }
        h1 { color: #343a40; border-bottom: 2px solid #007bff; padding-bottom: 10px; margin-bottom: 30px; }

        /* General Card/Form Styling */
        .card {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        /* New Customer Form Specifics */
        .new-customer-card h2 { color: #28a745; margin-top: 0; padding-bottom: 10px; border-bottom: 1px dashed #ced4da; }
        label { display: block; margin-top: 15px; font-weight: bold; color: #495057; text-align: left; }
        input[type="text"] { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ced4da; border-radius: 4px; box-sizing: border-box; }
        .form-buttons { display: flex; justify-content: space-between; align-items: center; margin-top: 30px; }
        input[type="submit"] { background-color: #28a745; color: white; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; transition: background-color 0.3s; }
        input[type="submit"]:hover { background-color: #218838; }
        .cancel-link { color: #6c757d; text-decoration: none; padding: 12px 20px; border: 1px solid #ced4da; border-radius: 4px; transition: color 0.3s, border-color 0.3s; }
        .cancel-link:hover { color: #dc3545; border-color: #dc3545; }
        p.error { color: red; margin: 5px 0 0 0; font-size: 0.9em; }

        /* Existing Customer Table Specifics */
        .existing-customer-card h2 { color: #007bff; margin-top: 0; padding-bottom: 10px; border-bottom: 1px dashed #ced4da; }
        .search-controls { display: flex; margin-bottom: 20px; }
        .search-controls input[type="search"] { flex-grow: 1; padding: 10px; border: 1px solid #ced4da; border-radius: 4px 0 0 4px; }
        .search-controls input[type="submit"] { padding: 10px 15px; background-color: #007bff; color: white; border: none; border-radius: 0 4px 4px 0; cursor: pointer; }

        /* Table and Action Button Styles */
        .table-responsive { width: 100%; overflow-x:auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; table-layout: auto; }
        th, td { border: 1px solid #dee2e6; padding: 8px 10px; text-align: left; }
        th { background-color: #f1f6fb; color: #343a40; }
        /* Normalize for input/button/link action elements */
        .action-button, input.action-button, button.action-button, input[type="button"].action-button, input[type="submit"].action-button {
            background-color: #007bff;
            color: white;
            padding: 5px 8px;
            text-decoration: none;
            border-radius: 4px;
            transition: background-color 0.3s;
            font-size: 0.85em;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            box-sizing: border-box;
            height: 36px;
            line-height: 1;
            min-width: 80px;
            overflow: hidden;
            text-overflow: ellipsis;
            border: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            vertical-align: middle;
        }
        .action-button:hover { background-color: #0056b3; }
        
        /* Styles for the Delete button */
        .action-button-group {
            display: flex;
            gap: 6px; /* Spacing between the buttons/forms */
            align-items: center;
            flex-wrap: nowrap;
            justify-content: space-between;
            width: 100%;
        }
        .left-actions { display: flex; gap: 6px; align-items: center; }
        .right-actions { display: flex; gap: 6px; align-items: center; }
        .action-buttonTwo-submit { 
            background-color: #dc3545; 
            color: white; 
            padding: 5px 8px; 
            border: none;
            border-radius: 4px; 
            transition: background-color 0.3s; 
            font-size: 0.85em; 
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex; align-items: center; justify-content: center; box-sizing: border-box;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        /* Make action buttons uniform */
        .btn-fixed {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 38px;
            padding: 8px 14px;
            min-width: 92px;
            width: 92px;
            max-width: 92px;
        }
                /* Responsive: small screens stack actions */
                @media (max-width: 768px) {
                    table, thead, tbody, th, td, tr { display: block; }
                    thead { display: none; }
                    tr { margin-bottom: 1rem; border: 1px solid #eee; padding: 10px; }
                    td { display: flex; justify-content: space-between; padding: 6px 8px; }
                    td.action-col { display: flex; gap: 8px; flex-direction: column; }
                    .action-button-group { flex-direction: column; align-items: flex-start; gap: 10px; }
                    .left-actions, .right-actions { width: 100%; display:flex; gap: 8px; }
                    .action-button { flex: 0 0 auto; }
                    td.email-col { white-space: normal; overflow-wrap: anywhere; }
                }
        .action-buttonTwo-submit:hover { 
            background-color: #a71d2a; 
        }
        
        /* New Alert Styles for Status Messages */
        .status-alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-weight: bold;
        }
        .status-alert.success {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }
        .status-alert.error {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }
        /* Email column: prevent wrapping and overflow */
        td.email-col { max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        td.action-col { white-space: nowrap; overflow: hidden; text-align: right; }

        /* Add consistent spacing for right-actions children */
        .action-button-group .right-actions > * { margin-left: 6px; }

        /* Resend (green) button style */
        .resend-button { background-color: #28a745; width: 92px; min-width: 92px; max-width: 92px; color: #fff; border: none; }
        input.action-button.resend-button, input[type="submit"].action-button.resend-button, input[type="button"].action-button.resend-button { background-color: #28a745 !important; color: #fff !important; }
        input.action-button.resend-button:hover, input[type="submit"].action-button.resend-button:hover, input[type="button"].action-button.resend-button:hover { background-color: #218838 !important; }
        /* Disabled resend button for mobile-only customers: keep green, but lighter and non-interactive */
        input.action-button.resend-button[disabled], input[type="button"].action-button.resend-button.resend-disabled { background-color: #9fd9a9 !important; color: rgba(255,255,255,0.95) !important; pointer-events: none; cursor: default; opacity: 1; filter: none; box-shadow: none; }
    </style>
</head>
<body>
    <div class="main-container">
        
        <div class="header-controls" style="width:100%; display:flex; justify-content: space-between; align-items:center; margin-bottom: 30px;">
            <h1>Customer Selection for New Order</h1>
            <a href="../dashboard.php" class="cancel-link">← Back to Dashboard</a>
        </div>
        
        <?php if (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>
            <div class="status-alert success">
                ✅ Customer "<?= htmlspecialchars($_GET['name']) ?>" has been successfully deleted.
            </div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="status-alert error">
                ❌ Deletion Error: 
                <?php
                    switch ($_GET['error']) {
                        case 'noid': echo 'No customer ID was provided for deletion.'; break;
                        case 'notfound': echo 'The customer profile could not be found.'; break;
                        case 'deletefailed': echo 'An error occurred while attempting to delete the customer.'; break;
                        case 'invalidmethod': echo 'Deletion must be performed via a secure form submission.'; break;
                        default: echo 'An unknown error occurred.'; break;
                    }
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['resend']) && $_GET['resend'] === 'success'): ?>
            <div class="status-alert success">✅ Verification email resent successfully.</div>
        <?php elseif (isset($_GET['resend']) && $_GET['resend'] === 'failed'): ?>
            <div class="status-alert error">❌ Failed to resend verification email.</div>
        <?php elseif (isset($_GET['resend']) && $_GET['resend'] === 'throttled'): ?>
            <div class="status-alert error">❌ Too many resend attempts. Please wait before trying again.</div>
        <?php endif; ?>

        <?php if (isset($_GET['verification'])): ?>
            <?php if ($_GET['verification'] === 'success'): ?>
                <div class="status-alert success">✅ Email successfully verified.</div>
            <?php elseif ($_GET['verification'] === 'expired'): ?>
                <div class="status-alert error">❌ Verification token expired. The customer must request a new verification email.</div>
            <?php elseif ($_GET['verification'] === 'notfound'): ?>
                <div class="status-alert error">❌ Verification token not found or expired.</div>
            <?php elseif ($_GET['verification'] === 'invalid'): ?>
                <div class="status-alert error">❌ Invalid verification request.</div>
            <?php endif; ?>
        <?php endif; ?>
        <div class="card new-customer-card">
            <h2>1. New Walk-in Customer</h2>
            <p>Use this form to add a brand new customer and continue to order details.</p>
            
            <p class="error"><?= $new_customer_errors["general"] ?? "" ?></p>

            <form action="" method="post">
                <input type="hidden" name="action" value="new_customer">
                
                <label for="name">Customer Name <span>*</span></label>
                <input type="text" name="name" id="name" value="<?= htmlspecialchars($new_customer["name"] ?? '') ?>" required>
                <p class="error"><?= $new_customer_errors["name"] ?? "" ?></p>

                <label for="phone_number">Phone Number <span>*</span></label>
                <input type="text" name="phone_number" id="phone_number" value="<?= htmlspecialchars($new_customer["phone_number"] ?? '') ?>" required>
                <p class="error"><?= $new_customer_errors["phone_number"] ?? "" ?></p>

                    <label for="email">Email (optional)</label>
                    <input type="text" name="email" id="email" value="<?= htmlspecialchars($new_customer['email'] ?? '') ?>">
                    <p class="error"><?= $new_customer_errors['email'] ?? '' ?></p>

                <div class="form-buttons">
                    <input type="submit" value="Add Customer" style="margin-right:0;">
                </div>
            </form>
        </div>

        <div class="card existing-customer-card">
            <h2>2. Existing Customer</h2>
            <p>Search for a returning customer below by name or phone number to start a fast order.</p>

            <form action="" method="get" class="search-controls">
                <input type="search" name="customer_search" placeholder="Enter name or phone number..." value="<?= htmlspecialchars($search_term) ?>">
                <input type="submit" value="Search">
            </form>

            <div class="table-responsive">
            <table>
                <colgroup>
                    <col style="width:6%;">
                    <col style="width:22%;">
                    <col style="width:18%;">
                    <col style="width:16%;">
                    <col style="width:6%;">
                    <col style="width:32%;">
                </colgroup>
                <thead>
                    <tr>
                        <th>Customer ID</th>
                        <th>Name</th>
                        <th>Phone Number</th>
                        <th>Email</th>
                        <th>Verified</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($existing_customers)): ?>
                        <?php foreach($existing_customers as $customer): ?>
                        <tr>
                            <td><?= htmlspecialchars($customer["id"]) ?></td>
                            <td><?= htmlspecialchars($customer["name"]) ?></td>
                            <td><?= htmlspecialchars($customer["phone_number"]) ?></td>
                            <td class="email-col" title="<?= htmlspecialchars($customer["email"] ?? '') ?>"><?= htmlspecialchars($customer["email"] ?? '') ?></td>
                            <td><?= !empty($customer['email_verified_at']) ? 'Yes' : 'No' ?></td>
                            <td class="action-col">
                                <div class="action-button-group">
                                    <div class="left-actions">
                                        <a href="createorder.php?customer_id=<?= $customer["id"] ?>" class="action-button btn-fixed">New Order</a>
                                    </div>
                                    <div class="right-actions">
                                        <?php if (!empty($customer['email']) && empty($customer['email_verified_at'])): ?>
                                            <form method="post" action="resend_verification.php" class="ajax-form" data-action="resend">
                                                <input type="hidden" name="customer_id" value="<?= $customer['id'] ?>">
                                                <input type="hidden" name="redirect_to" value="order/createcustomer.php">
                                                <input type="submit" class="action-button btn-fixed resend-button" style="background-color:#28a745;color:#fff;border:none;" value="Resend">
                                            </form>
                                        <?php elseif (empty($customer['email'])): ?>
                                            <input type="button" class="action-button btn-fixed resend-button resend-disabled" disabled value="Resend" title="No email on file — mobile-only" style="background-color:#9fd9a9;color:#fff;border:none;">
                                        <?php endif; ?>
                                        <?php $cust_unread = $notifObj->unreadCountForCustomer($customer['id']); ?>
                                        <a href="#" class="action-link js-view-notifs" data-customer-id="<?= $customer['id'] ?>" style="margin-left:8px">View Notifs</a>
                                        <?php if ($cust_unread > 0): ?>
                                            <span style="background:#dc3545;color:#fff;border-radius:12px;padding:2px 8px;font-size:12px;margin-left:6px;"><?= $cust_unread ?></span>
                                        <?php endif; ?>
                                        <button 
                                            type="button" 
                                            class="action-buttonTwo-submit btn-fixed js-delete-btn"
                                            data-customer-id="<?= $customer['id'] ?>"
                                            data-customer-name="<?= htmlspecialchars($customer['name']) ?>"
                                        >Delete</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 20px;">
                                No customers found. Use the form above to add a new walk-in.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

    </div>
    <!-- Modal to show notifications for a customer -->
    <div id="notif-modal" style="display:none; position:fixed; right:12px; bottom:12px; z-index:99999; width:340px; max-height:70vh; overflow:auto; background:#fff; border-radius:8px; box-shadow:0 6px 18px rgba(0,0,0,0.16); padding:12px;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <strong>Customer notifications</strong>
            <button id="notif-modal-close" class="action-button" style="height:28px; padding:6px; min-width:60px;">Close</button>
        </div>
        <div id="notif-modal-body" style="margin-top:8px;">
            <p style="color:#6c757d">Loading...</p>
        </div>
    </div>
    <script>
        document.addEventListener('click', function(e){
            if (e.target && e.target.classList.contains('js-view-notifs')){
                e.preventDefault();
                const cid = e.target.getAttribute('data-customer-id');
                const body = document.getElementById('notif-modal-body');
                const modal = document.getElementById('notif-modal');
                modal.style.display = 'block';
                body.innerHTML = '<p style="color:#6c757d">Loading...</p>';
                fetch('../api/notifications_for_customer.php?customer_id=' + encodeURIComponent(cid), {credentials:'same-origin'})
                    .then(r => r.json())
                    .then(data => {
                        if (data && data.items && data.items.length){
                            const items = data.items.map(it => `<div style="border-bottom:1px solid #eee; padding:8px 0;"><div style="font-weight:600;">${it.title}</div><div style="font-size:13px;color:#333;">${it.message || ''}</div><div style="font-size:12px;color:#6c757d;">${it.created_at}</div></div>`);
                            body.innerHTML = items.join('');
                        } else {
                            body.innerHTML = '<div style="color:#6c757d">No notifications for this customer.</div>';
                        }
                    }).catch(()=>{ body.innerHTML = '<div style="color:#dc3545">Failed to fetch notifications</div>'; });
            }
        });
        document.getElementById('notif-modal-close').addEventListener('click', function(){ document.getElementById('notif-modal').style.display='none'; });
    </script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const deleteButtons = document.querySelectorAll('.js-delete-btn');
        
        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const customerId = this.getAttribute('data-customer-id');
                const customerName = this.getAttribute('data-customer-name');
                
                // Construct the confirmation message
                const message = `Are you sure you want to permanently delete the customer: ${customerName}? This will remove their profile but their order history will remain, displayed as 'Deleted Customer'.`;
                
                if (confirm(message)) {
                    // If confirmed, dynamically create and submit the form to deletecustomer.php
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'deletecustomer.php';

                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'id';
                    idInput.value = customerId;

                    form.appendChild(idInput);
                    // Append form to body and submit it
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    });
    </script>
</body>
</html>