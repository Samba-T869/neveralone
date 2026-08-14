<?php
// pages/admin_logout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log admin logout activity
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    $adminEmail = $_SESSION['admin_email'] ?? 'unknown';
    logActivity($adminEmail, 'admin_logout', 'Admin logged out');
}

// Clear admin session only (keep user session intact)
unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_email']);
unset($_SESSION['admin_session_start']);

// Redirect to admin login
header("Location: index.php?page=admin_login&message=" . urlencode("Logged out successfully"));
exit();