<?php
// Check if user is logged in
if (!isLoggedIn()) {
    redirect('index.php?page=login');
}

$productId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$productId) {
    redirect('index.php?page=market');
}

$product = getPostById($productId);
if (!$product) {
    setFlash('Product not found', 'error');
    redirect('index.php?page=market');
}

$currentUser = getCurrentUser();
$userData = getUserByUsername($currentUser);
$profilePic = $userData['profile_pic'] ?? 'default-avatar.png';
$isOwner = ($product['username'] === $currentUser);

// Handle comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    $comment = trim($_POST['comment'] ?? '');
    if (!empty($comment)) {
        $result = addComment($comment, $currentUser, $productId);
        if ($result) {
            setFlash('Comment added successfully!', 'success');
        } else {
            setFlash('Failed to add comment.', 'error');
        }
        redirect('index.php?page=myshop&id=' . $productId);
    }
}

$comments = getComments($productId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['title']); ?> | neverAlone</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Inter', sans-serif; background:#eaeded; }
        .navbar { background:#131a22; padding:0 20px; color:#fff; }
        .nav-container { max-width:1400px; margin:0 auto; display:flex; align-items:center; justify-content:space-between; height:60px; }
        .nav-logo { font-size:24px; font-weight:700; display:flex; align-items:center; gap:8px; }
        .nav-logo i { color:#ff9900; }
        .nav-menu { display:flex; gap:20px; align-items:center; }
        .nav-menu a { color:#ccc; text-decoration:none; font-size:14px; padding:6px 8px; transition:0.2s; }
        .nav-menu a:hover { color:#fff; border-bottom:2px solid #ff9900; }
        .nav-menu a i { margin-right:4px; }
        .nav-user { display:flex; align-items:center; gap:12px; }
        .user-avatar { width:32px; height:32px; border-radius:50%; overflow:hidden; border:2px solid #ff9900; }
        .user-avatar img { width:100%; height:100%; object-fit:cover; }
        .user-badge { color:#ccc; font-size:14px; }
        .product-detail { max-width:1000px; margin:30px auto; padding:0 20px; display:grid; grid-template-columns:1fr 1fr; gap:30px; }
        .product-image-large { background:#fff; border-radius:8px; overflow:hidden; }
        .product-image-large img { width:100%; height:auto; max-height:500px; object-fit:contain; }
        .product-info-detail { background:#fff; border-radius:8px; padding:24px; }
        .product-info-detail h1 { font-size:24px; font-weight:600; }
        .product-info-detail .price { font-size:28px; font-weight:700; color:#b12704; margin:8px 0; }
        .product-info-detail .category { color:#666; }
        .product-info-detail .seller { margin:8px 0; }
        .product-info-detail .description { margin:16px 0; line-height:1.6; color:#333; }
        .btn-back { display:inline-block; padding:8px 16px; background:#f0f2f2; border-radius:4px; text-decoration:none; color:#333; margin-bottom:16px; }
        .btn-back:hover { background:#e0e0e0; }
        .btn-contact { background:#ff9900; color:#131a22; padding:10px 24px; border:none; border-radius:4px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:8px; }
        .btn-contact:hover { background:#e68a00; }
        .comment-section { background:#fff; border-radius:8px; padding:24px; margin-top:24px; }
        .comment-section h3 { margin-bottom:16px; }
        .comment-form { display:flex; gap:8px; margin-bottom:16px; }
        .comment-form input { flex:1; padding:10px 12px; border:1px solid #d5d9dd; border-radius:4px; font-size:14px; }
        .comment-form button { background:#ff9900; border:none; border-radius:4px; padding:10px 20px; color:#131a22; font-weight:600; cursor:pointer; }
        .comment-item { padding:12px 0; border-bottom:1px solid #f0f2f2; }
        .comment-author { font-weight:600; }
        .comment-time { color:#888; font-size:12px; float:right; }
        .comment-text { margin-top:4px; color:#333; }
        .flash-message { padding:12px 16px; border-radius:4px; margin-bottom:16px; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .footer { background:#131a22; color:#ccc; padding:40px 20px 20px; margin-top:40px; }
        .footer-container { max-width:1400px; margin:0 auto; display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:30px; }
        .footer-section h3, .footer-section h4 { color:#fff; margin-bottom:12px; }
        .footer-section h3 i { color:#ff9900; }
        .footer-section a { display:block; color:#ccc; text-decoration:none; padding:4px 0; font-size:14px; }
        .footer-section a:hover { text-decoration:underline; }
        .footer-bottom { text-align:center; padding-top:20px; border-top:1px solid #3a4553; margin-top:20px; font-size:14px; }
        @media(max-width:768px){ .product-detail { grid-template-columns:1fr; } .nav-menu { display:none; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo"><i class="fas fa-leaf"></i><span>neverAlone</span></div>
            <div class="nav-menu">
                <a href="index.php?page=homepage"><i class="fas fa-home"></i> Home</a>
                <a href="index.php?page=market"><i class="fas fa-store"></i> Marketplace</a>
                <a href="index.php?page=public"><i class="fas fa-comments"></i> Chat</a>
                <a href="index.php?page=tusepe"><i class="fas fa-blog"></i> Blog</a>
                <a href="index.php?page=mydashboard"><i class="fas fa-dashboard"></i> Dashboard</a>
                <a href="index.php?page=logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
            <div class="nav-user">
                <div class="user-avatar">
                    <img src="static/users/<?php echo htmlspecialchars($profilePic); ?>" 
                         alt="<?php echo htmlspecialchars($currentUser); ?>"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($currentUser); ?>&background=ff9900&color=fff&size=32'">
                </div>
                <span class="user-badge">@<?php echo htmlspecialchars($currentUser); ?></span>
            </div>
        </div>
    </nav>

    <div class="product-detail">
        <div style="grid-column:1/-1;">
            <a href="javascript:history.back()" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
        
        <div class="product-image-large">
            <?php if (!empty($product['media_path']) && file_exists('static/products/' . $product['media_path'])): ?>
                <img src="static/products/<?php echo htmlspecialchars($product['media_path']); ?>" 
                     alt="<?php echo htmlspecialchars($product['title']); ?>">
            <?php else: ?>
                <img src="https://picsum.photos/seed/<?php echo urlencode($product['title'] . $product['id']); ?>/600/400" 
                     alt="<?php echo htmlspecialchars($product['title']); ?>">
            <?php endif; ?>
        </div>
        
        <div class="product-info-detail">
            <div class="category"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['category']); ?></div>
            <h1><?php echo htmlspecialchars($product['title']); ?></h1>
            <div class="price"><?php echo number_format($product['price'], 0); ?> Tsh</div>
            <div class="seller">
                <i class="fas fa-user"></i> Seller: <?php echo htmlspecialchars($product['username']); ?>
                <?php if (!empty($product['profile_pic'])): ?>
                    <img src="static/users/<?php echo htmlspecialchars($product['profile_pic']); ?>" 
                         alt="<?php echo htmlspecialchars($product['username']); ?>"
                         style="width:24px;height:24px;border-radius:50%;vertical-align:middle;margin-left:8px;"
                         onerror="this.style.display='none'">
                <?php endif; ?>
            </div>
            <div class="description">
                <h4>Description</h4>
                <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            </div>
            
            <?php if (!$isOwner): ?>
                <a href="index.php?page=private&user=<?php echo urlencode($product['username']); ?>" class="btn-contact">
                    <i class="fas fa-envelope"></i> Contact Seller
                </a>
            <?php else: ?>
                <div style="margin-top:16px;color:#666;">
                    <i class="fas fa-info-circle"></i> This is your product listing
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Comments -->
        <div class="comment-section" style="grid-column:1/-1;">
            <h3><i class="fas fa-comments"></i> Comments</h3>
            <?php displayFlash(); ?>
            
            <form method="POST" class="comment-form">
                <input type="text" name="comment" placeholder="Write a comment..." required>
                <button type="submit" name="submit_comment"><i class="fas fa-paper-plane"></i> Post</button>
            </form>
            
            <?php if (empty($comments)): ?>
                <p style="color:#888;">No comments yet. Be the first!</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                    <div class="comment-item">
                        <span class="comment-author">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($comment['username']); ?>
                        </span>
                        <span class="comment-time"><?php echo date('M d, g:i A', strtotime($comment['created_at'])); ?></span>
                        <div class="comment-text"><?php echo htmlspecialchars($comment['comment']); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3><i class="fas fa-leaf"></i> neverAlone</h3>
                <p>Connecting communities through commerce and conversation.</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <a href="index.php?page=homepage"><i class="fas fa-home"></i>Home</a>
                <a href="index.php?page=market"><i class="fas fa-store"></i>Marketplace</a>
                <a href="index.php?page=public"><i class="fas fa-comments"></i>Public Chat</a>
                <a href="index.php?page=tusepe"><i class="fas fa-blog"></i>Blog</a>
            </div>
            <div class="footer-section">
                <h4>Contact Us</h4>
                <a href="https://wa.me/255614047802" target="_blank"><i class="fab fa-whatsapp"></i>WhatsApp</a>
                <a href="tel:255618882762" target="_blank"><i class="fas fa-phone"></i>+255618882762</a>
                <a href="tel:255656078254" target="_blank"><i class="fas fa-phone"></i>+255656078254</a>
                <a href="mailto:sambahustler@gmail.com" target="_blank"><i class="fas fa-envelope"></i>Email Us</a>
            </div>
            <div class="footer-section">
                <h4>Support</h4>
                <a href="index.php?page=subscribe"><i class="fas fa-tag"></i>Pricing</a>
                <a href="index.php?page=policy"><i class="fas fa-file-contract"></i>Terms & Privacy</a>
                <a href="mailto:support@neveralone.com"><i class="fas fa-envelope"></i>support@neveralone.com</a>
            </div>
        </div>
        <div class="footer-bottom"><p>&copy; 2026 neverAlone. All rights reserved.</p></div>
    </footer>
</body>
</html>