<?php
// includes/admin_header.php
// Check admin session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php?page=admin_login");
    exit();
}

// Session timeout
$sessionTimeout = 1800;
if (isset($_SESSION['admin_session_start']) && (time() - $_SESSION['admin_session_start']) > $sessionTimeout) {
    session_unset();
    session_destroy();
    header("Location: index.php?page=admin_login&message=" . urlencode("Session expired. Please login again."));
    exit();
}
$_SESSION['admin_session_start'] = time();

$current_page = $_GET['page'] ?? 'admin_dashboard';
$message = $_GET["message"] ?? "";
?>
<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Admin Panel</title>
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
        .admin-table-section h2 { font-size:18px; font-weight:400; margin-top:0; margin-bottom:16px; display:flex; align-items:center; justify-content:space-between; }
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
        .btn-sm { padding:4px 12px; border-radius:4px; font-size:12px; text-decoration:none; border:none; cursor:pointer; display:inline-flex; align-items:center; gap:4px; }
        .btn-danger { background:#dc3545; color:#fff; }
        .btn-danger:hover { background:#c82333; }
        .btn-primary-sm { background:#ff9900; color:#131a22; }
        .btn-primary-sm:hover { background:#e68a00; }
        .btn-info { background:#17a2b8; color:#fff; }
        .btn-info:hover { background:#138496; }
        .flash-message { padding:12px 20px; border-radius:6px; margin-bottom:16px; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .total-revenue { background:linear-gradient(135deg,#28a745,#20c997); color:#fff; }
        
        .admin-filters { display:flex; gap:12px; margin-bottom:20px; background:#f8f9fa; padding:16px; border-radius:8px; align-items:flex-end; flex-wrap:wrap; }
        .filter-group { display:flex; flex-direction:column; gap:6px; }
        .filter-group label { font-size:12px; font-weight:600; color:#666; }
        .filter-group input, .filter-group select { padding:8px 12px; border:1px solid #ddd; border-radius:4px; font-size:13px; }
        .filter-group input:focus, .filter-group select:focus { border-color:#ff9900; outline:none; }
        .btn-filter { padding:8px 16px; background:#131a22; color:#fff; border:none; border-radius:4px; font-size:13px; cursor:pointer; height:37px; }
        .btn-filter:hover { background:#232f3e; }
        
        @media(max-width:768px){ .admin-sidebar { width:200px; } .admin-sidebar a { padding:10px 16px; font-size:13px; } }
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
                <a href="index.php?page=admin_dashboard" class="<?php echo $current_page === 'admin_dashboard' ? 'active' : ''; ?>"><i class="fas fa-dashboard"></i> Dashboard</a>
                <a href="index.php?page=admin_users" class="<?php echo $current_page === 'admin_users' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Users</a>
                <a href="index.php?page=admin_payments" class="<?php echo $current_page === 'admin_payments' ? 'active' : ''; ?>"><i class="fas fa-credit-card"></i> Payments</a>
                <a href="index.php?page=admin_logs" class="<?php echo $current_page === 'admin_logs' ? 'active' : ''; ?>"><i class="fas fa-history"></i> Logs</a>
                <a href="index.php?page=homepage"><i class="fas fa-globe"></i> View Site</a>
                <a href="index.php?page=admin_logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-topbar">
                <h1><?php echo $pageTitle ?? 'Dashboard'; ?></h1>
                <div class="admin-user"><i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($_SESSION['admin_email'] ?? 'Admin'); ?></div>
            </div>

            <?php if($message): ?>
            <div class="flash-message flash-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
