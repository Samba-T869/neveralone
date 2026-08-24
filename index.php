<?php
require_once __DIR__ . '/includes/functions.php';

$page = $_GET['page'] ?? 'loadpage';
$allowedPages = [
    'loadpage', 'homepage', 'register', 'login', 'public', 'private', 
    'market', 'tusepe', 'policy', 'logout', 'reviews', 'subscribe', 
    'mydashboard', 'admin_login', 'admin_dashboard', 'myshop',
    'admin_users', 'admin_payments', 'admin_logs', 'admin_logout'
];

if (!in_array($page, $allowedPages)) {
    $page = 'loadpage';
}

// Handle logout
if ($page === 'logout') {
    logoutUser();
    setFlash('Logged out successfully');
    redirect('index.php?page=homepage');
    exit();
}

// Admin pages protection
$adminPages = ['admin_login', 'admin_dashboard', 'admin_users', 'admin_payments', 'admin_logs', 'admin_logout'];
if (in_array($page, $adminPages) && $page !== 'admin_login') {
    if (!isAdmin()) {
        setFlash('Unauthorized access', 'error');
        redirect('index.php?page=admin_login');
        exit();
    }
}

// Include the requested page
$pageFile = __DIR__ . '/pages/' . $page . '.php';
if (file_exists($pageFile)) {
    include $pageFile;
} else {
    include __DIR__ . '/pages/loadpage.php';
}
?>