<?php
// includes/auth.php
require_once __DIR__ . '/functions.php';

// Registration
function registerUser($username, $email, $password, $profilePic = null) {
    $conn = getConnection();
    $hashedPassword = generateHash($password);
    
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, profile_pic) 
                           VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $email, $hashedPassword, $profilePic);
    
    $result = $stmt->execute();
    $stmt->close();
    $conn->close();
    
    if ($result) {
        // Log activity
        logActivity($username, 'register', 'User registered successfully');
        return true;
    }
    return false;
}

// Login
function loginUser($username, $password) {
    $user = getUserByUsername($username);
    
    if ($user && verifyPassword($password, $user['password'])) {
        $_SESSION['user'] = $username;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['is_admin'] = (bool)$user['is_admin'];
        
        // Update online status
        updateOnlineStatus($username);
        
        // Log activity
        logActivity($username, 'login', 'User logged in');
        
        return true;
    }
    return false;
}

// Update online status
function updateOnlineStatus($username) {
    $conn = getConnection();
    $session_id = session_id();
    
    // Check if user already has online record
    $check = $conn->prepare("SELECT username FROM online_users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE online_users SET session_id = ?, last_activity = NOW() WHERE username = ?");
        $stmt->bind_param("ss", $session_id, $username);
    } else {
        $stmt = $conn->prepare("INSERT INTO online_users (username, session_id, last_activity) VALUES (?, ?, NOW())");
        $stmt->bind_param("ss", $username, $session_id);
    }
    
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

// Get online users
function getOnlineUsers() {
    $conn = getConnection();
    // Remove users inactive for more than 5 minutes
    $conn->query("DELETE FROM online_users WHERE last_activity < NOW() - INTERVAL 5 MINUTE");
    
    $result = $conn->query("SELECT username FROM online_users ORDER BY username");
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row['username'];
    }
    $conn->close();
    return $users;
}

// Log user activity
function logActivity($username, $action, $details = null) {
    $conn = getConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (username, action, details, ip_address, user_agent) 
                           VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $username, $action, $details, $ip, $userAgent);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}
?>