<?php
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/auth.php";

// Start admin session separately
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = $_GET["message"] ?? "";

// Check if already logged in as admin
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: index.php?page=admin_dashboard");
    exit();
}

// Generate today's admin ID based on current date, month, hour, minute
function generateAdminId() {
    // Format: YYYYMMDDHHMM (year, month, day, hour, minute)
    return date('YmdHi');
}

// The current admin ID for today
$currentAdminId = generateAdminId();

if(isset($_POST["submit"]) && $_SERVER["REQUEST_METHOD"] == "POST"){
    $adminId = trim($_POST["admin_id"] ?? '');
    $adminEmail = trim($_POST["email"] ?? '');
    $adminPassword = trim($_POST["password"] ?? '');
    
    // Generate the expected admin ID for today
    $expectedAdminId = generateAdminId();
    
    // Validate admin ID matches today's generated ID
    if ($adminId !== $expectedAdminId) {
        $message = "Invalid admin ID. Please use today's generated ID: " . $expectedAdminId;
        header("Location: index.php?page=admin_login&message=" . urlencode($message));
        exit();
    }
    
    // Fetch admin credentials from database
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM admin_login WHERE admin_email = ?");
    $stmt->bind_param("s", $adminEmail);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    
    // If admin exists and password matches
    if ($admin && password_verify($adminPassword, $admin['admin_password'])) {
        // Set admin session (independent from user session)
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_email'] = $admin['admin_email'];
        $_SESSION['admin_session_start'] = time();
        
        // Log admin login activity
        logActivity($admin['admin_id'], 'admin_login', 'Admin logged in successfully from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        
        $message = "Welcome back, Admin!";
        header("Location: index.php?page=admin_dashboard&message=" . urlencode($message));
        exit();
    } else {
        $message = "Invalid admin credentials. Please check your email and password.";
        logActivity('unknown', 'admin_login_failed', "Failed admin login attempt for email: $adminEmail");
        header("Location: index.php?page=admin_login&message=" . urlencode($message));
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Admin Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { margin:0; background:#eaeded; font-family: 'Amazon Ember', Arial, sans-serif; display:flex; justify-content:center; align-items:center; min-height:100vh; }
        .admin-login-container { width:100%; max-width:420px; padding:20px; }
        .admin-login-box { background:#fff; border-radius:8px; padding:40px 32px; box-shadow:0 2px 10px rgba(0,0,0,0.1); }
        .admin-login-header { text-align:center; margin-bottom:32px; }
        .admin-login-header i { font-size:48px; color:#ff9900; }
        .admin-login-header h1 { font-weight:400; margin:12px 0 4px; }
        .admin-login-header p { color:#666; margin:0; }
        .admin-id-info { background:#f0f2f2; padding:12px; border-radius:4px; margin-bottom:20px; text-align:center; border-left:3px solid #ff9900; }
        .admin-id-info strong { color:#ff9900; font-size:18px; letter-spacing:2px; }
        .admin-id-info small { display:block; color:#666; font-size:12px; margin-top:4px; }
        .admin-login-form .form-group { margin-bottom:18px; }
        .admin-login-form label { display:block; font-weight:600; margin-bottom:4px; font-size:14px; }
        .admin-login-form label i { color:#666; margin-right:6px; }
        .admin-login-form input { width:100%; padding:10px 12px; border:1px solid #d5d9dd; border-radius:4px; font-size:14px; box-sizing:border-box; }
        .admin-login-form input:focus { border-color:#ff9900; outline:none; box-shadow:0 0 0 3px rgba(255,153,0,0.2); }
        .btn-admin-login { width:100%; padding:12px; background:#ff9900; border:none; border-radius:4px; color:#fff; font-size:16px; font-weight:600; cursor:pointer; transition:0.2s; }
        .btn-admin-login:hover { background:#e68a00; }
        .btn-admin-login i { margin-right:8px; }
        .admin-login-footer { text-align:center; margin-top:20px; }
        .admin-login-footer a { color:#007185; text-decoration:none; font-size:14px; }
        .admin-login-footer a:hover { text-decoration:underline; }
        .flash-message { padding:10px 16px; border-radius:4px; margin-bottom:16px; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .flash-info { background:#d1ecf1; color:#0c5460; border:1px solid #bee5eb; }
    </style>
</head>
<body>
    <div class="admin-login-container">
        <div class="admin-login-box">
            <div class="admin-login-header">
                <i class="fas fa-shield-alt"></i>
                <h1>Admin Login</h1>
                <p>Secure access to admin panel</p>
            </div>

            <?php if($message): ?>
            <div class="flash-message flash-info"> <?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <div class="admin-id-info">
                <i class="fas fa-key"></i> Today's Admin ID: <strong><?php echo $currentAdminId; ?></strong>
                <small>This ID changes every minute. Use the exact ID shown above.</small>
            </div>
            
            <form action="index.php?page=admin_login" method="post" class="admin-login-form">
                <div class="form-group">
                    <label for="admin_id"><i class="fas fa-user"></i> Admin ID</label>
                    <input type="text" id="admin_id" name="admin_id" placeholder="Enter today's admin ID" required>
                </div>
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" id="email" name="email" placeholder="admin@example.com" required>
                </div>
                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter password" required>
                </div>
                <button type="submit" name="submit" class="btn-admin-login"><i class="fas fa-sign-in-alt"></i> Login</button>
            </form>
        </div>
    </div>
</body>
</html>