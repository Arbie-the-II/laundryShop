<?php 

$is_admin = ($_SESSION['role'] === 'admin');

// Function to check if a link is currently active
function isActive($fileName) {
    return (strpos($_SERVER['SCRIPT_NAME'], $fileName) !== false) ? 'active' : '';
}


// If the script is NOT in the root directory, path_prefix = "../"
$path_prefix = (basename(dirname($_SERVER['SCRIPT_NAME'])) === basename(getcwd())) ? "" : "../";
?>

<div class="sidebar">
    <div class="sidebar-header" style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
        <div style="display:flex;align-items:center;gap:8px;">
            <h2>Laundry Shop <br>Order System</h2>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
            <?php
            // show notification bell for logged-in users; query unread count
            if (isset($_SESSION['user_id'])) {
                require_once __DIR__ . '/../classes/database.php';
                require_once __DIR__ . '/../classes/notification.php';
                $db = new Database();
                $pdo_local = $db->connect();
                $notifObj = new Notification($pdo_local);
                $unread = $notifObj->unreadCountForUser($_SESSION['user_id']);
            ?>
            <a href="<?= $path_prefix ?>admin/notifications.php" style="text-decoration:none;color:inherit;display:flex;align-items:center;gap:8px;">
                <span style="position:relative;display:inline-block;padding:6px;border-radius:50%;background:#fff;color:#343a40;box-shadow:0 2px 6px rgba(0,0,0,0.08);">
                    &#128276;
                    <?php if (!empty($unread)): ?>
                        <span id="notif-badge" style="position:absolute;right:-6px;top:-6px;background:#dc3545;color:white;border-radius:10px;padding:2px 6px;font-size:12px;"><?= $unread ?></span>
                    <?php else: ?>
                        <span id="notif-badge" style="display:none"></span>
                    <?php endif; ?>
                </span>
            </a>
            <?php } ?>
            <script>
            // Poll unread notification every 15 seconds
            (function(){
                const badge = document.getElementById('notif-badge');
                if (!badge) return;
                function refresh(){
                    fetch('<?= $path_prefix ?>api/notifications_unread_count.php', {credentials:'same-origin'})
                        .then(r=>r.json()).then(j=>{
                            if (j && j.count !== undefined){
                                if (j.count > 0){ badge.style.display='inline-block'; badge.textContent = j.count; }
                                else { badge.style.display='none'; }
                            }
                        }).catch(()=>{});
                }
                setInterval(refresh, 15000);
                // initial refresh
                refresh();
            })();
            </script>
        </div>
    </div>
    

    <ul class="nav-list">
        
        <li><a href="<?= $path_prefix ?>../dashboard.php" class="<?= isActive('dashboard.php') ?>">Dashboard</a></li>
        
        <li class="nav-heading">Orders & Customers</li>
        <li><a href="<?= $path_prefix ?>order/createcustomer.php" class="<?= isActive('createcustomer.php') ?>">Create New Order</a></li>
        <li><a href="<?= $path_prefix ?>order/vieworders.php" class="<?= isActive('vieworders.php') ?>">View All Orders</a></li>
        
        
        <?php if ($is_admin): ?>
        <li class="nav-heading">System Management</li>
            <li><a href="<?= $path_prefix ?>reports/index.php" class="<?= isActive('reports/index.php') ?>">Reporting & Analytics</a></li>
            <li><a href="<?= $path_prefix ?>admin/view_users.php" class="<?= isActive('view_users.php') ?>">User Management</a></li>
            <li><a href="<?= $path_prefix ?>admin/pricing.php" class="<?= isActive('pricing.php') ?>">Manage Prices</a></li>
            <?php endif; ?>
        
        <li class="nav-heading">User</li>
        <li><a href="<?= $path_prefix ?>logout.php">Logout &nbsp; </a></li>
    </ul>
</div>


