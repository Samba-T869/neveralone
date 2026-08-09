<?php
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/auth.php";

// Check if already logged in
if (isLoggedIn()) {
    redirect('index.php?page=homepage');
}

$errors = [];
$success = false;
$username = '';
$email = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';
    $confirm_password = $_POST["confirm"] ?? '';
    $profile_pic = null;

    // Validation
    if (empty($username)) {
        $errors[] = "Username is required";
    } elseif (strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Username can only contain letters, numbers, and underscores";
    }

    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    // Check if username or email already exists
    if (empty($errors)) {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT username, email FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            if ($row['username'] === $username) {
                $errors[] = "Username already taken";
            }
            if ($row['email'] === $email) {
                $errors[] = "Email already registered";
            }
        }
        $stmt->close();
        $conn->close();
    }

    // Handle profile picture upload
    if (empty($errors) && isset($_FILES["profile_pic"]) && $_FILES["profile_pic"]["error"] === UPLOAD_ERR_OK) {
        $pic = $_FILES["profile_pic"];
        $uploadDir = __DIR__ . "/../static/users/";
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($pic["tmp_name"]);
        
        if (!in_array($fileType, $allowedTypes)) {
            $errors[] = "Only JPEG, PNG, GIF, and WEBP images are allowed";
        } elseif ($pic["size"] > 5 * 1024 * 1024) {
            $errors[] = "Profile picture must be less than 5MB";
        } else {
            $ext = pathinfo($pic["name"], PATHINFO_EXTENSION);
            $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $targetPath = $uploadDir . $filename;
            
            if (move_uploaded_file($pic["tmp_name"], $targetPath)) {
                $profile_pic = $filename;
            } else {
                $errors[] = "Failed to upload profile picture";
            }
        }
    }

    // Register user if no errors
    if (empty($errors)) {
        $result = registerUser($username, $email, $password, $profile_pic);
        
        if ($result) {
            $success = true;
            setFlash("Account created successfully! Please login.", 'success');
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Create Account</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { margin:0; background:#eaeded; font-family:'Amazon Ember',Arial,sans-serif; display:flex; justify-content:center; align-items:center; min-height:100vh; }
        .container { width:100%; max-width:440px; padding:20px; }
        .card { background:#fff; padding:32px 28px; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
        .card h1 { font-weight:400; font-size:28px; text-align:center; margin-bottom:24px; }
        .card h2 { font-size:14px; font-weight:600; margin-bottom:4px; }
        .form-group { margin-bottom:16px; }
        .form-group input { width:100%; padding:10px 12px; border:1px solid #d5d9dd; border-radius:4px; font-size:14px; box-sizing:border-box; }
        .form-group input:focus { border-color:#ff9900; outline:none; box-shadow:0 0 0 3px rgba(255,153,0,0.2); }
        .file-label { display:inline-block; background:#f0f2f2; padding:8px 16px; border-radius:4px; cursor:pointer; font-size:14px; }
        .form-group input[type="file"] { display:none; }
        .show-hide { display:flex; align-items:center; gap:8px; margin:12px 0; font-size:14px; }
        .show-hide input { width:auto; }
        .btn-register { width:100%; padding:12px; background:#ff9900; border:none; border-radius:4px; font-size:16px; font-weight:600; cursor:pointer; transition:0.2s; }
        .btn-register:hover { background:#e68a00; }
        .check { text-align:center; margin-top:16px; font-size:14px; }
        .check a { color:#007185; text-decoration:none; }
        .check a:hover { text-decoration:underline; }
        .top-links { text-align:right; margin-bottom:12px; }
        .top-links a { color:#007185; text-decoration:none; font-size:14px; margin-left:12px; }
        .top-links a:hover { text-decoration:underline; }
        .top-links a.active { font-weight:600; }
        .flash-message { padding:10px 16px; border-radius:4px; margin-bottom:16px; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .error-list { margin-bottom:16px; }
        .error-list .flash-error { margin-bottom:8px; }
        .profile-preview { text-align:center; margin-bottom:16px; }
        .profile-preview img { width:80px; height:80px; border-radius:50%; object-fit:cover; border:2px solid #ddd; }
        .success-message { text-align:center; padding:20px; }
        .success-message i { font-size:48px; color:#28a745; }
        .success-message h2 { color:#28a745; }
    </style>
</head>
<body>
    <div class="container">
        <div class="top-links">
            <a href="index.php?page=login">Login</a>
            <a href="index.php?page=register" class="active">Register</a>
        </div>
        <div class="card">
            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <h2>Account Created!</h2>
                    <p>Your account has been created successfully.</p>
                    <a href="index.php?page=login" class="btn-register" style="display:inline-block;text-decoration:none;margin-top:12px;">Login Now</a>
                </div>
            <?php else: ?>
                <h1>CREATE ACCOUNT.</h1>

                <?php if (!empty($errors)): ?>
                    <div class="error-list">
                        <?php foreach ($errors as $error): ?>
                            <div class="flash-message flash-error">
                                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php displayFlash(); ?>

                <form method="POST" action="index.php?page=register" enctype="multipart/form-data">
                    <div class="form-group">
                        <h2>Username.*</h2>
                        <input type="text" id="username" name="username" placeholder="username" 
                               value="<?php echo htmlspecialchars($username); ?>" required>
                    </div>
                    <div class="form-group">
                        <h2>Email address.*</h2>
                        <input type="email" id="email" name="email" placeholder="youremail@gmail.com"
                               value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    <div class="form-group">
                        <h2>Add profile picture (optional).</h2>
                        <input type="file" accept="image/*" id="photo" name="profile_pic">
                        <label for="photo" class="file-label"><i class="fas fa-upload"></i> Choose profile picture</label>
                        <small style="display:block;color:#666;font-size:12px;margin-top:4px;">Supported: JPEG, PNG, GIF, WEBP (Max 5MB)</small>
                    </div>
                    <div class="form-group">
                        <h2>Password.*</h2>
                        <input type="password" name="password" id="password" placeholder="Password" required>
                        <small style="display:block;color:#666;font-size:12px;margin-top:4px;">Password must be at least 6 characters</small>
                    </div>
                    <div class="form-group">
                        <h2>Confirm password.*</h2>
                        <input type="password" name="confirm" id="password2" placeholder="Confirm password" required>
                    </div>
                    <div class="show-hide">
                        <input type="checkbox" id="showPassword">
                        <label for="showPassword">Show Password</label>
                    </div>
                    <button type="submit" name="submit" class="btn-register"><i class="fas fa-user-plus"></i> Create Account</button>
                    <div class="check">
                        <label>Already have an account? <a href="index.php?page=login">Login</a></label>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('password');
            const password2 = document.getElementById('password2');
            const showPassword = document.getElementById('showPassword');
            showPassword.addEventListener('change', function() {
                const type = this.checked ? 'text' : 'password';
                password.type = type;
                password2.type = type;
            });

            const photoInput = document.getElementById('photo');
            photoInput.addEventListener('change', function(e) {
                const file = this.files[0];
                if (file) {
                    if (file.size > 5 * 1024 * 1024) {
                        alert('File is too large. Maximum size is 5MB.');
                        this.value = '';
                        return;
                    }
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        let preview = document.querySelector('.profile-preview');
                        if (!preview) {
                            preview = document.createElement('div');
                            preview.className = 'profile-preview';
                            const card = document.querySelector('.card');
                            const form = document.querySelector('form');
                            card.insertBefore(preview, form);
                        }
                        preview.innerHTML = `<img src="${e.target.result}" alt="Profile preview">`;
                    };
                    reader.readAsDataURL(file);
                }
            });
        });
    </script>
</body>
</html>