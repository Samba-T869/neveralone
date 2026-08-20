<?php
require_once __DIR__ . '/../config/database.php';
require_once 'auth.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user']);
}

function isAdmin() {
    if(isset($_SESSION['admin_id']) && $_SESSION['admin_logged_in'] === true){
        return true;
    }
}

function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function escapeString($str) {
    $conn = getConnection();
    return $conn->real_escape_string($str);
}

function generateHash($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// File upload functions
function uploadFile($file, $targetDir, $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'video/mp4', 'video/webm', 'audio/mpeg', 'application/pdf']) {
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    $fileType = $file['type'];
    if (!in_array($fileType, $allowedTypes)) {
        return null;
    }
    
    // Check file size (max 10MB)
    if ($file['size'] > 10 * 1024 * 1024) {
        return null;
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    $targetPath = $targetDir . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $filename;
    }
    
    return null;
}

function getFileType($mimeType) {
    if (strpos($mimeType, 'image/') === 0) return 'image';
    if (strpos($mimeType, 'video/') === 0) return 'video';
    if (strpos($mimeType, 'audio/') === 0) return 'audio';
    if ($mimeType === 'application/pdf') return 'pdf';
    return 'other';
}

// User functions
function getAllUsers() {
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
    $users = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    return $users;
}

function getUserByUsername($username) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $user;
}

function getUserById($id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $user;
}

// Message functions
function getPublicMessages($limit = 50) {
    $conn = getConnection();
    $result = $conn->query("SELECT sender_username, message_text, file_path, file_type, 
                           DATE_FORMAT(timestamp, '%H:%i') as display_time, timestamp 
                           FROM public_messages 
                           ORDER BY timestamp ASC 
                           LIMIT $limit");
    $messages = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    return $messages;
}

function savePublicMessage($sender, $message, $filePath = null, $fileType = null) {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO public_messages (sender_username, message_text, file_path, file_type) 
                           VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $sender, $message, $filePath, $fileType);
    $result = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $result;
}

function getPrivateMessages($user1, $user2) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM private_messages 
                           WHERE (sender_username = ? AND recipient_username = ?) 
                           OR (recipient_username = ? AND sender_username = ?) 
                           ORDER BY timestamp ASC");
    $stmt->bind_param("ssss", $user1, $user2, $user1, $user2);
    $stmt->execute();
    $result = $stmt->get_result();
    $messages = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $conn->close();
    return $messages;
}

function savePrivateMessage($sender, $recipient, $message, $filePath = null, $fileType = null) {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO private_messages (sender_username, recipient_username, message_text, file_path, file_type) 
                           VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $sender, $recipient, $message, $filePath, $fileType);
    $result = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $result;
}

// Post functions
function createPost($username, $title, $category, $description, $price, $mediaType = null, $mediaPath = null) {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO posts (username, title, category, description, price, media_type, media_path) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssdss", $username, $title, $category, $description, $price, $mediaType, $mediaPath);
    $result = $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    $conn->close();
    
    if ($result) {
        logActivity($username, 'create_post', "Created post: $title");
    }
    return $result ? $id : false;
}

function getPosts($limit = null) {
    $conn = getConnection();
    $sql = "SELECT p.*, u.profile_pic 
            FROM posts p 
            JOIN users u ON p.username = u.username 
            WHERE p.status = 'active'
            ORDER BY p.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    
    $result = $conn->query($sql);
    $posts = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    return $posts;
}

function getPostById($id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT p.*, u.profile_pic 
                           FROM posts p 
                           JOIN users u ON p.username = u.username 
                           WHERE p.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $post = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $post;
}

function updatePost($id, $title, $category, $description, $price) {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE posts SET title = ?, category = ?, description = ?, price = ? WHERE id = ?");
    $stmt->bind_param("sssdi", $title, $category, $description, $price, $id);
    $result = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $result;
}

function deletePost($id, $username) {
    $conn = getConnection();
    
    // Get the post to check ownership and delete file
    $stmt = $conn->prepare("SELECT media_path FROM blog_posts WHERE id = ? AND username = ?");
    $stmt->bind_param("is", $id, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $post = $result->fetch_assoc();
    $stmt->close();
    
    if ($post) {
        // Delete media file if exists - using the correct path
        if (!empty($post['media_path']) && file_exists(__DIR__ . '/../static/blog_media/' . $post['media_path'])) {
            unlink(__DIR__ . '/../static/blog_media/' . $post['media_path']);
        }
        
        $stmt = $conn->prepare("DELETE FROM blog_posts WHERE id = ? AND username = ?");
        $stmt->bind_param("is", $id, $username);
        $result = $stmt->execute();
        $stmt->close();
        $conn->close();
        
        if ($result) {
            logActivity($username, 'delete_blog_post', "Deleted blog post ID: $id");
        }
        return $result;
    }
    
    $conn->close();
    return false;
}

function addComment($comment, $username, $postId) {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO blog_comments (comment, username, post_id) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $comment, $username, $postId);
    $result = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $result;
}

function getComments($postId) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT c.*, u.profile_pic 
                           FROM blog_comments c 
                           JOIN users u ON c.username = u.username 
                           WHERE c.post_id = ? 
                           ORDER BY c.created_at ASC");
    $stmt->bind_param("i", $postId);
    $stmt->execute();
    $result = $stmt->get_result();
    $comments = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $conn->close();
    return $comments;
}

// Blog functions
function createBlogPost($username, $title, $category, $content, $price = null, $mediaType = null, $mediaPath = null) {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO blog_posts (username, title, category, content, price, media_type, media_path) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssdss", $username, $title, $category, $content, $price, $mediaType, $mediaPath);
    $result = $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    $conn->close();
    
    if ($result) {
        logActivity($username, 'create_blog_post', "Created blog post: $title");
    }
    return $result ? $id : false;
}

function getBlogPosts($limit = null) {
    $conn = getConnection();
    $sql = "SELECT bp.*, u.profile_pic 
            FROM blog_posts bp 
            JOIN users u ON bp.username = u.username 
            WHERE bp.status = 'published'
            ORDER BY bp.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    
    $result = $conn->query($sql);
    $posts = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    return $posts;
}

function getBlogPostById($id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT bp.*, u.profile_pic 
                           FROM blog_posts bp 
                           JOIN users u ON bp.username = u.username 
                           WHERE bp.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $post = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $post;
}

function deleteBlogPost($id, $username) {
    $conn = getConnection();
    
    // Check ownership
    $stmt = $conn->prepare("SELECT media_path FROM blog_posts WHERE id = ? AND username = ?");
    $stmt->bind_param("is", $id, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $post = $result->fetch_assoc();
    $stmt->close();
    
    if ($post) {
        if ($post['media_path'] && file_exists(__DIR__ . '/../static/blog_media/' . $post['media_path'])) {
            unlink(__DIR__ . '/../static/blog_media/' . $post['media_path']);
        }
        
        $stmt = $conn->prepare("DELETE FROM blog_posts WHERE id = ? AND username = ?");
        $stmt->bind_param("is", $id, $username);
        $result = $stmt->execute();
        $stmt->close();
        $conn->close();
        return $result;
    }
    
    $conn->close();
    return false;
}

// Subscription functions
function getUserSubscription($username) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT subscription_plan, subscription_expiry FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    
    if (!$user) return null;
    
    $isActive = $user['subscription_expiry'] && strtotime($user['subscription_expiry']) > time();
    
    return [
        'plan' => $user['subscription_plan'],
        'expiry' => $user['subscription_expiry'],
        'is_active' => $isActive
    ];
}

function updateUserSubscription($username, $plan, $expiryDate) {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE users SET subscription_plan = ?, subscription_expiry = ? WHERE username = ?");
    $stmt->bind_param("sss", $plan, $expiryDate, $username);
    $result = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $result;
}

// Payment functions
function processPayment($username, $amount, $method, $reference, $data = null) {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO payments (username, amount, payment_method, payment_reference, transaction_data, status) 
                           VALUES (?, ?, ?, ?, ?, 'pending')");
    $jsonData = $data ? json_encode($data) : null;
    $stmt->bind_param("sdsss", $username, $amount, $method, $reference, $jsonData);
    $result = $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    $conn->close();
    return $result ? $id : false;
}

function updatePaymentStatus($reference, $status) {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE payments SET status = ? WHERE payment_reference = ?");
    $stmt->bind_param("ss", $status, $reference);
    $result = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $result;
}

// Flash messages
function setFlash($message, $type = 'success') {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function displayFlash() {
    $flash = getFlash();
    if ($flash) {
        $type = $flash['type'];
        $message = htmlspecialchars($flash['message']);
        echo "<div class='flash-message flash-$type'>$message</div>";
    }
}

function logoutUser() {
    // Remove online status
    if (isset($_SESSION['user'])) {
        $username = $_SESSION['user'];
        $conn = getConnection();
        $stmt = $conn->prepare("DELETE FROM online_users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        
        logActivity($username, 'logout', 'User logged out');
    }
    
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
}

// Helper to get user's subscription status
function hasActiveSubscription($username) {
    $sub = getUserSubscription($username);
    return $sub && $sub['is_active'];
}

// Helper to format price
function formatPrice($price) {
    if ($price === null || $price == 0) {
        return 'Free';
    }
    return number_format($price, 0, '.', ',') . ' Tsh';
}

// Helper to get random string for references
function generateReference($prefix = 'PAY') {
    return $prefix . time() . bin2hex(random_bytes(4));
}
?>