<?php
// Check admin session (independent from user session)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verify admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php?page=admin_login");
    exit();
}

// Check session timeout (30 minutes)
$sessionTimeout = 1800; // 30 seconds for testing, change to 1800 for production
if (isset($_SESSION['admin_session_start']) && (time() - $_SESSION['admin_session_start']) > $sessionTimeout) {
    session_unset();
    session_destroy();
    header("Location: index.php?page=admin_login&message=" . urlencode("Session expired. Please login again."));
    exit();
}

require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/auth.php";

$message = $_GET["message"] ?? "";

// Get real statistics from database
$conn = getConnection();

// Total users
$userCount = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];

// Total products
$productCount = $conn->query("SELECT COUNT(*) as total FROM posts")->fetch_assoc()['total'];

// Total blog posts
$blogCount = $conn->query("SELECT COUNT(*) as total FROM blog_posts")->fetch_assoc()['total'];

// Total messages
$messageCount = $conn->query("SELECT COUNT(*) as total FROM public_messages")->fetch_assoc()['total'];

// Active subscribers (subscription not expired)
$subscriberCount = $conn->query("SELECT COUNT(*) as total FROM users WHERE subscription_expiry > NOW() AND subscription_plan != 'free'")->fetch_assoc()['total'];

// Online users (last 5 minutes)
$onlineCount = $conn->query("SELECT COUNT(*) as total FROM online_users WHERE last_activity > NOW() - INTERVAL 5 MINUTE")->fetch_assoc()['total'];

// Total payments
$totalPayments = $conn->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed'")->fetch_assoc()['total'] ?? 0;

// Get all users with their subscription details
$usersQuery = "SELECT u.id, u.username, u.email, u.subscription_plan, u.subscription_expiry, u.is_admin, u.created_at,
               CASE 
                   WHEN u.subscription_expiry > NOW() THEN 'active'
                   WHEN u.subscription_plan = 'free' THEN 'free'
                   ELSE 'expired'
               END as sub_status,
               CASE 
                   WHEN u.subscription_expiry > NOW() THEN TIMESTAMPDIFF(DAY, NOW(), u.subscription_expiry)
                   ELSE 0
               END as days_left
               FROM users u
               ORDER BY u.created_at DESC";
$users = $conn->query($usersQuery)->fetch_all(MYSQLI_ASSOC);

// Get recent payment logs
$paymentQuery = "SELECT p.*, u.username 
                 FROM payments p 
                 JOIN users u ON p.username = u.username 
                 ORDER BY p.created_at DESC 
                 LIMIT 20";
$payments = $conn->query($paymentQuery)->fetch_all(MYSQLI_ASSOC);

// Get recent activity logs
$activityQuery = "SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 20";
$activities = $conn->query($activityQuery)->fetch_all(MYSQLI_ASSOC);

// Get subscription stats
$subStats = $conn->query("SELECT 
    COUNT(CASE WHEN subscription_plan = 'daily' AND subscription_expiry > NOW() THEN 1 END) as daily_active,
    COUNT(CASE WHEN subscription_plan = 'monthly' AND subscription_expiry > NOW() THEN 1 END) as monthly_active,
    COUNT(CASE WHEN subscription_plan = 'yearly' AND subscription_expiry > NOW() THEN 1 END) as yearly_active,
    COUNT(CASE WHEN subscription_plan = 'free' THEN 1 END) as free_users
    FROM users")->fetch_assoc();

$conn->close();

// Function to format time left
function timeLeft($expiryDate) {
    if (!$expiryDate) return 'N/A';
    $now = new DateTime();
    $expiry = new DateTime($expiryDate);
    if ($now > $expiry) return 'Expired';
    $diff = $now->diff($expiry);
    return $diff->days . 'd ' . $diff->h . 'h ' . $diff->i . 'm';
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-body { background:#eaeded; font-family: 'Amazon Ember', Arial, sans-serif; margin:0; }
        .admin-dashboard { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 260px; background: #131a22; color: #fff; padding: 20px 0; flex-shrink:0; height:100vh; position:sticky; top:0; overflow-y:auto; }
        .admin-logo { padding: 0 24px 20px; font-size: 22px; font-weight:700; border-bottom:1px solid #3a4553; display:flex; align-items:center; gap:10px; }
        .admin-logo i { color: #ff9900; }
        .admin-badge { background: #ff9900; color:#131a22; font-size:11px; padding:2px 8px; border-radius:12px; margin-left:auto; }
        .admin-nav a { display:flex; align-items:center; gap:12px; padding:12px 24px; color:#ccc; text-decoration:none; transition:0.2s; border-left:3px solid transparent; }
        .admin-nav a:hover, .admin-nav a.active { background:#232f3e; color:#fff; border-left-color:#ff9900; }
        .admin-nav a i { width:20px; text-align:center; }
        .admin-content { flex:1; padding:24px; }
        .admin-topbar { background:#fff; padding:16px 24px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.1); display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
        .admin-topbar h1 { margin:0; font-size:24px; font-weight:400; }
        .admin-user { background:#f0f2f2; padding:8px 16px; border-radius:20px; display:flex; align-items:center; gap:8px; }
        .admin-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:16px; margin-bottom:30px; }
        .stat-card { background:#fff; border-radius:8px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.1); display:flex; align-items:center; gap:16px; }
        .stat-icon { width:48px; height:48px; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-size:20px; }
        .stat-icon.blue { background:#007bff; }
        .stat-icon.green { background:#28a745; }
        .stat-icon.orange { background:#ff9900; }
        .stat-icon.purple { background:#6f42c1; }
        .stat-icon.red { background:#dc3545; }
        .stat-icon.teal { background:#20c997; }
        .stat-info { display:flex; flex-direction:column; }
        .stat-number { font-size:24px; font-weight:700; }
        .stat-label { color:#666; font-size:14px; }
        .admin-table-section { background:#fff; border-radius:8px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.1); margin-bottom:24px; }
        .admin-table-section h2 { font-size:18px; font-weight:400; margin-top:0; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
        .table-responsive { overflow-x:auto; }
        .admin-table { width:100%; border-collapse:collapse; font-size:13px; }
        .admin-table th { background:#f0f2f2; text-align:left; padding:10px 12px; font-weight:600; white-space:nowrap; }
        .admin-table td { padding:10px 12px; border-bottom:1px solid #eee; }
        .admin-table tr:hover td { background:#fafafa; }
        .badge { padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; display:inline-block; }
        .badge-admin { background:#ff9900; color:#131a22; }
        .badge-user { background:#e7e9ec; color:#131a22; }
        .badge-active { background:#28a745; color:#fff; }
        .badge-expired { background:#dc3545; color:#fff; }
        .badge-free { background:#6c757d; color:#fff; }
        .badge-pending { background:#ffc107; color:#131a22; }
        .badge-completed { background:#28a745; color:#fff; }
        .badge-failed { background:#dc3545; color:#fff; }
        .btn-sm { padding:4px 12px; border-radius:4px; font-size:12px; text-decoration:none; border:none; cursor:pointer; display:inline-block; }
        .btn-danger { background:#dc3545; color:#fff; }
        .btn-danger:hover { background:#c82333; }
        .btn-primary-sm { background:#ff9900; color:#131a22; }
        .btn-primary-sm:hover { background:#e68a00; }
        .flash-message { padding:12px 20px; border-radius:6px; margin-bottom:16px; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .total-revenue { background:linear-gradient(135deg,#28a745,#20c997); color:#fff; }
        @media(max-width:768px){ .admin-sidebar { width:200px; } .admin-sidebar a { padding:10px 16px; font-size:13px; } }
        .section-nav { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px; }
        .section-nav a { padding:8px 16px; background:#f0f2f2; border-radius:4px; text-decoration:none; color:#333; font-size:13px; }
        .section-nav a:hover { background:#e0e0e0; }
    </style>
</head>
<body class="admin-body">
    <div class="admin-dashboard">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="admin-logo">
                <i class="fas fa-leaf"></i>
                <span>neverAlone</span>
                <span class="admin-badge">Admin</span>
            </div>
            <nav class="admin-nav">
                <a href="#dashboard" class="active"><i class="fas fa-dashboard"></i> Dashboard</a>
                <a href="#users"><i class="fas fa-users"></i> Users</a>
                <a href="#payments"><i class="fas fa-credit-card"></i> Payments</a>
                <a href="#logs"><i class="fas fa-history"></i> Logs</a>
                <a href="index.php?page=homepage"><i class="fas fa-globe"></i> View Site</a>
                <a href="index.php?page=admin_logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-topbar">
                <h1>Dashboard</h1>
                <div class="admin-user"><i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($_SESSION['admin_email'] ?? 'Admin'); ?></div>
            </div>

            <?php if($message): ?>
            <div class="flash-message flash-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <!-- Stats -->
            <div class="admin-stats">
                <div class="stat-card"><div class="stat-icon blue"><i class="fas fa-users"></i></div><div class="stat-info"><span class="stat-number"><?php echo number_format($userCount); ?></span><span class="stat-label">Total Users</span></div></div>
                <div class="stat-card"><div class="stat-icon green"><i class="fas fa-user-check"></i></div><div class="stat-info"><span class="stat-number"><?php echo number_format($onlineCount); ?></span><span class="stat-label">Online Users</span></div></div>
                <div class="stat-card"><div class="stat-icon orange"><i class="fas fa-box"></i></div><div class="stat-info"><span class="stat-number"><?php echo number_format($productCount); ?></span><span class="stat-label">Total Products</span></div></div>
                <div class="stat-card"><div class="stat-icon purple"><i class="fas fa-crown"></i></div><div class="stat-info"><span class="stat-number"><?php echo number_format($subscriberCount); ?></span><span class="stat-label">Active Subscribers</span></div></div>
                <div class="stat-card"><div class="stat-icon red"><i class="fas fa-comments"></i></div><div class="stat-info"><span class="stat-number"><?php echo number_format($messageCount); ?></span><span class="stat-label">Chat Messages</span></div></div>
                <div class="stat-card total-revenue"><div class="stat-icon" style="background:rgba(255,255,255,0.2);"><i class="fas fa-money-bill-wave"></i></div><div class="stat-info"><span class="stat-number"><?php echo number_format($totalPayments, 0); ?> Tsh</span><span class="stat-label">Total Revenue</span></div></div>
            </div>
            
            <!-- Subscription Stats -->
            <div class="admin-stats" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr));">
                <div class="stat-card"><div class="stat-icon" style="background:#17a2b8;"><i class="fas fa-clock"></i></div><div class="stat-info"><span class="stat-number"><?php echo $subStats['daily_active'] ?? 0; ?></span><span class="stat-label">Daily</span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#007bff;"><i class="fas fa-calendar-week"></i></div><div class="stat-info"><span class="stat-number"><?php echo $subStats['monthly_active'] ?? 0; ?></span><span class="stat-label">Monthly</span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#28a745;"><i class="fas fa-calendar-year"></i></div><div class="stat-info"><span class="stat-number"><?php echo $subStats['yearly_active'] ?? 0; ?></span><span class="stat-label">Yearly</span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#6c757d;"><i class="fas fa-user"></i></div><div class="stat-info"><span class="stat-number"><?php echo $subStats['free_users'] ?? 0; ?></span><span class="stat-label">Free Users</span></div></div>
            </div>
            
            <!-- Users Table -->
            <div class="admin-table-section" id="users">
                <h2><i class="fas fa-users"></i> Registered Users</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Plan</th><th>Time Left</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><span class="badge <?php echo $user['is_admin'] ? 'badge-admin' : 'badge-user'; ?>"><?php echo $user['is_admin'] ? 'admin' : 'user'; ?></span></td>
                                <td><?php echo ucfirst($user['subscription_plan'] ?? 'free'); ?></td>
                                <td><?php echo $user['subscription_expiry'] ? timeLeft($user['subscription_expiry']) : 'N/A'; ?></td>
                                <td>
                                    <?php if ($user['sub_status'] === 'active'): ?>
                                        <span class="badge badge-active">Active</span>
                                    <?php elseif ($user['sub_status'] === 'expired'): ?>
                                        <span class="badge badge-expired">Expired</span>
                                    <?php else: ?>
                                        <span class="badge badge-free">Free</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if (!$user['is_admin']): ?>
                                    <a href="#" class="btn-sm btn-danger" onclick="if(confirm('Delete user <?php echo htmlspecialchars($user['username']); ?>?')){window.location='index.php?page=admin_dashboard&delete_user=<?php echo $user['id']; ?>'}">Delete</a>
                                    <?php else: ?>
                                    <span class="badge badge-admin">Protected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Payments Table -->
            <div class="admin-table-section" id="payments">
                <h2><i class="fas fa-credit-card"></i> Payment Logs</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>ID</th><th>User</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                            <tr><td colspan="7" style="text-align:center;color:#888;">No payments recorded yet.</td></tr>
                            <?php else: ?>
                            <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?php echo $payment['id']; ?></td>
                                <td><?php echo htmlspecialchars($payment['username']); ?></td>
                                <td><?php echo number_format($payment['amount'], 0); ?> Tsh</td>
                                <td><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                                <td><small><?php echo htmlspecialchars($payment['payment_reference']); ?></small></td>
                                <td>
                                    <span class="badge <?php echo $payment['status'] === 'completed' ? 'badge-completed' : ($payment['status'] === 'pending' ? 'badge-pending' : 'badge-failed'); ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d H:i', strtotime($payment['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Activity Logs -->
            <div class="admin-table-section" id="logs">
                <h2><i class="fas fa-history"></i> Recent Activity Logs</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>User</th><th>Action</th><th>Details</th><th>IP Address</th><th>Time</th></tr></thead>
                        <tbody>
                            <?php if (empty($activities)): ?>
                            <tr><td colspan="5" style="text-align:center;color:#888;">No activities logged yet.</td></tr>
                            <?php else: ?>
                            <?php foreach ($activities as $activity): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($activity['username']); ?></td>
                                <td><?php echo htmlspecialchars($activity['action']); ?></td>
                                <td><?php echo htmlspecialchars($activity['details'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($activity['ip_address'] ?? ''); ?></td>
                                <td><?php echo date('Y-m-d H:i:s', strtotime($activity['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>