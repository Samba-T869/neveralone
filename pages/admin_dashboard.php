<?php
$message = $_GET["message"] ?? "";
?>
<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Amazon-inspired admin styles */
        .admin-body { background: #eaeded; font-family: 'Amazon Ember', Arial, sans-serif; margin:0; }
        .admin-dashboard { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 260px; background: #131a22; color: #fff; padding: 20px 0; flex-shrink:0; }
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
        .stat-info { display:flex; flex-direction:column; }
        .stat-number { font-size:24px; font-weight:700; }
        .stat-label { color:#666; font-size:14px; }
        .admin-table-section { background:#fff; border-radius:8px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.1); margin-bottom:24px; }
        .admin-table-section h2 { font-size:18px; font-weight:400; margin-top:0; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
        .table-responsive { overflow-x:auto; }
        .admin-table { width:100%; border-collapse:collapse; font-size:14px; }
        .admin-table th { background:#f0f2f2; text-align:left; padding:10px 12px; font-weight:600; }
        .admin-table td { padding:10px 12px; border-bottom:1px solid #eee; }
        .admin-table tr:hover td { background:#fafafa; }
        .badge { padding:3px 10px; border-radius:12px; font-size:12px; font-weight:600; }
        .badge-admin { background:#ff9900; color:#131a22; }
        .badge-user { background:#e7e9ec; color:#131a22; }
        .btn-sm { padding:4px 12px; border-radius:4px; font-size:12px; text-decoration:none; border:none; cursor:pointer; display:inline-block; }
        .btn-danger { background:#dc3545; color:#fff; }
        .btn-danger:hover { background:#c82333; }
        .flash-message { padding:12px 20px; border-radius:6px; margin-bottom:16px; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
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
                <a href="index.php?page=admin_dashboard" class="active"><i class="fas fa-dashboard"></i> Dashboard</a>
                <a href="#users"><i class="fas fa-users"></i> Users</a>
                <a href="#products"><i class="fas fa-box"></i> Products</a>
                <a href="#logs"><i class="fas fa-history"></i> Logs</a>
                <a href="index.php?page=homepage"><i class="fas fa-globe"></i> View Site</a>
                <a href="index.php?page=logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-topbar">
                <h1>Dashboard</h1>
                <div class="admin-user"><i class="fas fa-user-shield"></i> Admin</div>
            </div>

            <?php if($message): ?>
            <!-- Flash message placeholder -->
            <div class="flash-message flash-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?>!</div>
            <?php endif; ?>
            
            <!-- Stats -->
            <div class="admin-stats">
                <div class="stat-card"><div class="stat-icon blue"><i class="fas fa-users"></i></div><div class="stat-info"><span class="stat-number">1,284</span><span class="stat-label">Total Users</span></div></div>
                <div class="stat-card"><div class="stat-icon green"><i class="fas fa-user-check"></i></div><div class="stat-info"><span class="stat-number">47</span><span class="stat-label">Online Users</span></div></div>
                <div class="stat-card"><div class="stat-icon orange"><i class="fas fa-box"></i></div><div class="stat-info"><span class="stat-number">356</span><span class="stat-label">Total Products</span></div></div>
                <div class="stat-card"><div class="stat-icon purple"><i class="fas fa-crown"></i></div><div class="stat-info"><span class="stat-number">189</span><span class="stat-label">Subscribers</span></div></div>
                <div class="stat-card"><div class="stat-icon red"><i class="fas fa-comments"></i></div><div class="stat-info"><span class="stat-number">2,451</span><span class="stat-label">Chat Messages</span></div></div>
            </div>
            
            <!-- Users Table -->
            <div class="admin-table-section" id="users">
                <h2><i class="fas fa-users"></i> Registered Users</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Plan</th><th>Expiry</th><th>Joined</th><th>Actions</th></tr></thead>
                        <tbody>
                            <tr><td>1</td><td>johndoe</td><td>john@example.com</td><td><span class="badge badge-user">user</span></td><td>Pro</td><td>2027-01-15</td><td>2025-06-10</td><td><a href="#" class="btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</a></td></tr>
                            <tr><td>2</td><td>janedoe</td><td>jane@example.com</td><td><span class="badge badge-user">user</span></td><td>none</td><td>-</td><td>2025-08-22</td><td><a href="#" class="btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</a></td></tr>
                            <tr><td>3</td><td>admin</td><td>admin@neveralone.com</td><td><span class="badge badge-admin">admin</span></td><td>Pro</td><td>2028-05-30</td><td>2024-12-01</td><td><span class="badge badge-admin">Protected</span></td></tr>
                            <tr><td>4</td><td>mike_seller</td><td>mike@shop.com</td><td><span class="badge badge-user">user</span></td><td>Pro</td><td>2026-11-10</td><td>2025-03-14</td><td><a href="#" class="btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</a></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Admin Logs -->
            <div class="admin-table-section" id="logs">
                <h2><i class="fas fa-history"></i> Recent Admin Activity</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>Admin</th><th>Action</th><th>Details</th><th>IP Address</th><th>Time</th></tr></thead>
                        <tbody>
                            <tr><td>1</td><td>Login</td><td>Logged in from IP: 192.168.1.1</td><td>192.168.1.1</td><td>2025-07-26 10:15:22</td></tr>
                            <tr><td>1</td><td>Delete User</td><td>Deleted user ID: 12</td><td>192.168.1.1</td><td>2025-07-26 09:45:03</td></tr>
                            <tr><td>3</td><td>Suspend User</td><td>Suspended user ID: 8</td><td>10.0.0.5</td><td>2025-07-25 22:30:11</td></tr>
                            <tr><td>1</td><td>Update Product</td><td>Updated product ID: 45</td><td>192.168.1.1</td><td>2025-07-25 16:20:44</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>