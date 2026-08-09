<?php
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/auth.php";

// Check if already logged in
if (isLoggedIn()) {
    redirect('index.php?page=homepage');
}

$error = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"] ?? '');
    $password = $_POST["password"] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Please enter username and password";
    } else {
        if (loginUser($username, $password)) {
            setFlash("Welcome back, $username!", 'success');
            redirect('index.php?page=homepage');
            exit();
        } else {
            $error = "Invalid username or password";
            logActivity('unknown', 'login_failed', "Failed login attempt for: $username");
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { margin:0; background:#eaeded; font-family:'Amazon Ember',Arial,sans-serif; display:flex; justify-content:center; align-items:center; min-height:100vh; }
        .container { width:100%; max-width:400px; padding:20px; }
        .header { text-align:center; margin-bottom:24px; }
        .header h1 { font-weight:400; font-size:28px; }
        .card { background:#fff; padding:32px 28px; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
        .links { display:flex; gap:16px; margin-bottom:16px; }
        .links a { color:#007185; text-decoration:none; font-size:14px; }
        .links a:hover { text-decoration:underline; }
        .links a.active { font-weight:600; }
        .form-group { margin-bottom:16px; }
        .form-group label { display:block; font-weight:600; font-size:14px; margin-bottom:4px; }
        .input-field { display:flex; align-items:center; border:1px solid #d5d9dd; border-radius:4px; background:#fff; }
        .input-field i { padding:0 12px; color:#888; }
        .input-field input { border:none; padding:10px 0; font-size:14px; width:100%; outline:none; background:transparent; }
        .input-field input:focus { border-color:#ff9900; box-shadow:0 0 0 3px rgba(255,153,0,0.2); }
        .toggle-password { cursor:pointer; padding:0 12px; color:#888; }
        .submit-btn { width:100%; padding:12px; background:#ff9900; border:none; border-radius:4px; font-size:16px; font-weight:600; cursor:pointer; transition:0.2s; }
        .submit-btn:hover { background:#e68a00; }
        .flash-message { padding:10px 16px; border-radius:4px; margin-bottom:16px; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header"><h1>Login to Continue</h1></div>
        <div class="card">
            <div class="links">
                <a href="index.php?page=login" class="active">Login</a>
                <a href="index.php?page=register">Register</a>
            </div>
            
            <?php if ($error): ?>
                <div class="flash-message flash-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php displayFlash(); ?>
            
            <form method="POST" action="index.php?page=login">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" id="username" name="username" placeholder="Enter your username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-field">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                        <i class="fas fa-eye toggle-password" onclick="togglePassword(this)"></i>
                    </div>
                </div>
                <button type="submit" class="submit-btn" name="submit"><i class="fas fa-sign-in-alt"></i> Login</button>
            </form>
        </div>
    </div>
    <script>
        function togglePassword(element) {
            const input = element.closest('.input-field').querySelector('input');
            if (input.type === 'password') {
                input.type = 'text';
                element.classList.remove('fa-eye');
                element.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                element.classList.remove('fa-eye-slash');
                element.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>