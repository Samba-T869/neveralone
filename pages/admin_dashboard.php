<?php
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/auth.php";

$pageTitle = 'Dashboard Overview';
include __DIR__ . "/../includes/admin_header.php";

// Get real statistics from database
$conn = getConnection();

// Total users
$userCount = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];

// Total products
$productCount = $conn->query("SELECT COUNT(*) as total FROM posts")->fetch_assoc()['total'];

// Total messages
$messageCount = $conn->query("SELECT COUNT(*) as total FROM public_messages")->fetch_assoc()['total'];

// Active subscribers (subscription not expired)
$subscriberCount = $conn->query("SELECT COUNT(*) as total FROM users WHERE subscription_expiry > NOW() AND subscription_plan != 'free'")->fetch_assoc()['total'];

// Online users (last 5 minutes)
$onlineCount = $conn->query("SELECT COUNT(*) as total FROM online_users WHERE last_activity > NOW() - INTERVAL 5 MINUTE")->fetch_assoc()['total'];

// Total payments
$totalPayments = $conn->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed'")->fetch_assoc()['total'] ?? 0;

// Get subscription stats
$subStats = $conn->query("SELECT 
    COUNT(CASE WHEN subscription_plan = 'daily' AND subscription_expiry > NOW() THEN 1 END) as daily_active,
    COUNT(CASE WHEN subscription_plan = 'monthly' AND subscription_expiry > NOW() THEN 1 END) as monthly_active,
    COUNT(CASE WHEN subscription_plan = 'yearly' AND subscription_expiry > NOW() THEN 1 END) as yearly_active,
    COUNT(CASE WHEN subscription_plan = 'free' THEN 1 END) as free_users
    FROM users")->fetch_assoc();

// Get very recent activity for quick glance
$activityQuery = "SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 5";
$recentActivities = $conn->query($activityQuery)->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>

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

<!-- Quick Activity Snapshot -->
<div class="admin-table-section">
    <h2>
        <span><i class="fas fa-bolt"></i> Recent Activity Snapshot</span>
        <a href="index.php?page=admin_logs" class="btn-sm btn-info">View All Logs</a>
    </h2>
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr><th>User</th><th>Action</th><th>Time</th></tr></thead>
            <tbody>
                <?php if (empty($recentActivities)): ?>
                <tr><td colspan="3" style="text-align:center;color:#888;">No recent activities.</td></tr>
                <?php else: ?>
                <?php foreach ($recentActivities as $activity): ?>
                <tr>
                    <td><?php echo htmlspecialchars($activity['username']); ?></td>
                    <td><?php echo htmlspecialchars($activity['action']); ?></td>
                    <td><?php echo date('H:i', strtotime($activity['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . "/../includes/admin_footer.php"; ?>