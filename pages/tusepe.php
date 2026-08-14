<?php
// Check if user is logged in
if (!isLoggedIn()) {
    redirect('index.php?page=login');
}

// Get current user data
$currentUser = getCurrentUser();
$userData = null;
$profilePic = 'default-avatar.png';

if ($currentUser) {
    $userData = getUserByUsername($currentUser);
    if ($userData && !empty($userData['profile_pic'])) {
        $profilePic = $userData['profile_pic'];
    }
}

// Handle post creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_post'])) {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $price = !empty($_POST['price']) ? floatval($_POST['price']) : null;
    
    if (empty($title) || empty($category) || empty($content)) {
        setFlash('Please fill in all required fields.', 'error');
    } else {
        // Handle file upload
        $mediaPath = null;
        $mediaType = null;
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../static/blog_media';
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/webm'];
            $uploadedFile = uploadFile($_FILES['image'], $uploadDir, $allowedTypes);
            
            if ($uploadedFile) {
                $mediaPath = $uploadedFile;
                $mediaType = getFileType($_FILES['image']['type']);
            }
        }
        
        // Save to database
        $conn = getConnection();
        $stmt = $conn->prepare("INSERT INTO blog_posts (username, title, category, content, price, media_type, media_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssdss", $currentUser, $title, $category, $content, $price, $mediaType, $mediaPath);
        
        if ($stmt->execute()) {
            setFlash('Post created successfully!', 'success');
            redirect('index.php?page=tusepe');
            exit();
        } else {
            setFlash('Error creating post: ' . $conn->error, 'error');
        }
        $stmt->close();
    }
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_submit'])) {
    $postId = intval($_POST['post_id'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    
    if ($postId > 0 && !empty($comment)) {
        $conn = getConnection();
        $stmt = $conn->prepare("INSERT INTO blog_comments (post_id, username, comment) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $postId, $currentUser, $comment);
        
        if ($stmt->execute()) {
            setFlash('Comment added successfully!', 'success');
            exit();
        } else {
            setFlash('Error adding comment: ' . $conn->error, 'error');
        }
        $stmt->close();
    } else {
        setFlash('Please enter a comment.', 'error');
    }
    redirect('index.php?page=tusepe');
}

// Handle post deletion
if (isset($_GET['delete_post']) && isLoggedIn()) {
    $postId = intval($_GET['delete_post']);
    $conn = getConnection();

    // Check if user owns the post
    $stmt = $conn->prepare("SELECT username FROM blog_posts WHERE id = ?");
    $stmt->bind_param("i", $postId);
    $stmt->execute();
    $result = $stmt->get_result();
    $post = $result->fetch_assoc();
    $stmt->close();
    
    // Delete the media file if it exists
        if ($post['media_path'] && file_exists(__DIR__ . '/../static/blog_media/' . $post['media_path'])) {
            unlink(__DIR__ . '/../static/blog_media/' . $post['media_path']);
        }

    if ($post && $post['username'] === $currentUser) {
        // Delete post (cascade will delete comments)
        $stmt = $conn->prepare("DELETE FROM blog_posts WHERE id = ?");
        $stmt->bind_param("i", $postId);
        if ($stmt->execute()) {
            setFlash('Post deleted successfully.', 'success');
        } else {
            setFlash('Error deleting post.', 'error');
        }
        $stmt->close();
    } else {
        setFlash('You do not have permission to delete this post.', 'error');
    }
    redirect('index.php?page=tusepe');
}

// Fetch all blog posts with user profile pics
$conn = getConnection();
$sql = "SELECT bp.*, u.profile_pic 
        FROM blog_posts bp 
        JOIN users u ON bp.username = u.username 
        ORDER BY bp.created_at DESC";
$posts = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// Fetch comments for all posts in one query
$commentSql = "SELECT bc.*, u.profile_pic 
               FROM blog_comments bc 
               JOIN users u ON bc.username = u.username 
               ORDER BY bc.created_at ASC";
$allComments = $conn->query($commentSql)->fetch_all(MYSQLI_ASSOC);

// Group comments by post_id
$commentsByPost = [];
foreach ($allComments as $comment) {
    $commentsByPost[$comment['post_id']][] = $comment;
}

$conn->close();

// Truncate text
function truncateText($text, $length = 300) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

// Get file icon based on media type
function getFileIcon($mediaType) {
    switch ($mediaType) {
        case 'image':
            return 'fa-image';
        case 'video':
            return 'fa-video';
        case 'pdf':
            return 'fa-file-pdf';
        default:
            return 'fa-file';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Blog</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Inter', sans-serif; background:#eaeded; }
        .navbar { background:#131a22; padding:0 20px; color:#fff; position: fixed; right: 0; left: 0; top: 0; width: 100%; z-index: 1000;}
        .nav-container { max-width:1400px; margin:0 auto; display:flex; align-items:center; justify-content:space-between; height:60px; }
        .nav-logo { font-size:24px; font-weight:700; display:flex; align-items:center; gap:8px; }
        .nav-logo i { color:#ff9900; }
        .nav-menu { display:flex; gap:20px; align-items:center; }
        .nav-menu a { color:#ccc; text-decoration:none; font-size:14px; padding:6px 8px; transition:0.2s; }
        .nav-menu a:hover, .nav-menu a.active { color:#fff; border-bottom:2px solid #ff9900; }
        .nav-menu a i { margin-right:4px; }
        .nav-user { display:flex; align-items:center; gap:12px; }
        .user-info { display:flex; align-items:center; gap:8px; }
        .user-avatar { width:32px; height:32px; border-radius:50%; overflow:hidden; border:2px solid #ff9900; flex-shrink:0; }
        .user-avatar img { width:100%; height:100%; object-fit:cover; }
        .user-badge { color:#ccc; font-size:14px; }
        .sub-badge { background:#ff9900; color:#131a22; padding:2px 10px; border-radius:12px; font-size:12px; font-weight:600; }
        .blog-header { background:linear-gradient(135deg,#232f3e,#131a22); color:#fff; padding:40px 20px; text-align:center; margin-top: 40px;}
        .blog-header h1 { font-weight:300; font-size:32px; }
        .blog-header h1 i { color:#ff9900; }
        .blog-header p { color:#ccc; }
        .btn-primary { background:#ff9900; padding:15px; border:none; border-radius:50%; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; position:fixed; right:20px; bottom:122px; z-index:100; }
        .fa-plus{ font-size: 1.2rem; color: #ffffff;}
        .btn-primary:hover { background:#e68a00; }
        .blog-header .btn-secondary { background:transparent; color:#fff; padding:10px 24px; border:1px solid #fff; border-radius:4px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:8px; margin-top:12px; }
        .blog-header .btn-secondary:hover { background:rgba(255,255,255,0.1); }
        .post-form-container { max-width:800px; margin:20px auto; padding:0 20px; }
        .post-form { background:#fff; border-radius:8px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.05); }
        .post-form h2 { font-weight:400; font-size:20px; margin-bottom:16px; }
        .post-form h2 i { color:#ff9900; }
        .post-form .form-group { margin-bottom:14px; }
        .post-form label { display:block; font-weight:500; font-size:14px; margin-bottom:4px; }
        .post-form input, .post-form textarea { width:100%; padding:10px 12px; border:1px solid #d5d9dd; border-radius:4px; font-size:14px; box-sizing:border-box; }
        .post-form input:focus, .post-form textarea:focus { border-color:#ff9900; outline:none; box-shadow:0 0 0 3px rgba(255,153,0,0.2); }
        .post-form .btn-primary { background:#ff9900; color:#131a22; padding:10px 24px; border:none; border-radius:4px; font-weight:600; cursor:pointer; }
        .post-form .btn-secondary { background:#f0f2f2; color:#131a22; padding:10px 24px; border:none; border-radius:4px; font-weight:600; cursor:pointer; margin-left:8px; }
        .btn-primarya { background:#ff9900; padding:10px 24px; border:none; border-radius:4px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; }
        .btn-primarya:hover { background:#e68a00; }
        .blog-container { max-width:900px; margin:20px auto 40px; padding:0 20px; }
        .blog-post { background:#fff; border-radius:8px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.05); margin-bottom:24px; }
        .blog-post-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px; }
        .post-author { display:flex; align-items:center; gap:12px; }
        .author-avatar { width:44px; height:44px; border-radius:50%; object-fit:cover; border:2px solid #ff9900; }
        .author-avatar-placeholder { width:44px; height:44px; border-radius:50%; background:#f0f2f2; display:flex; align-items:center; justify-content:center; color:#888; }
        .author-name { font-weight:600; }
        .post-date { color:#888; font-size:13px; margin-left:8px; }
        .delete-btn { color:#dc3545; text-decoration:none; font-size:14px; padding:4px 8px; }
        .delete-btn:hover { text-decoration:underline; }
        .blog-post-content { display:grid; grid-template-columns:200px 1fr; gap:16px; }
        .post-image { position:relative; }
        .post-image img { width:100%; max-height:200px; object-fit:cover; border-radius:4px; }
        .post-image .file-icon { width:100%; height:150px; display:flex; align-items:center; justify-content:center; background:#f0f2f2; border-radius:4px; font-size:48px; color:#888; }
        .post-text h2 { font-weight:500; font-size:20px; margin-bottom:4px; }
        .post-category { background:#f0f2f2; padding:2px 12px; border-radius:12px; font-size:12px; display:inline-block; }
        .post-price { font-weight:700; color:#b12704; display:block; margin:6px 0; }
        .post-text p { color:#444; line-height:1.6; margin-top:8px; }
        .post-comments { margin-top:16px; border-top:1px solid #e7e9ec; padding-top:12px; }
        .toggle-comments { background:none; border:none; color:#007185; cursor:pointer; font-weight:500; font-size:14px; }
        .toggle-comments:hover { text-decoration:underline; }
        .comments-container { margin-top:12px; }
        .comment-form { display:flex; gap:8px; margin-bottom:12px; }
        .comment-form input { flex:1; padding:8px 12px; border:1px solid #d5d9dd; border-radius:4px; font-size:14px; }
        .comment-form button { background:#ff9900; border:none; border-radius:4px; padding:8px 16px; color:#131a22; font-weight:600; cursor:pointer; }
        .comment-item { padding:8px 0; border-bottom:1px solid #f0f2f2; }
        .comment-avatar { width:24px; height:24px; border-radius:50%; vertical-align:middle; margin-right:6px; }
        .comment-author { font-weight:600; font-size:13px; }
        .comment-text { margin-left:8px; color:#333; font-size:14px; }
        .comment-time { color:#888; font-size:12px; float:right; }
        .empty-state { text-align:center; padding:60px 20px; color:#666; }
        .empty-state i { font-size:48px; color:#ccc; margin-bottom:16px; }
        .empty-state .btn-primary { background:#ff9900; color:#131a22; padding:10px 24px; border:none; border-radius:4px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:8px; }
        .footer { background:#131a22; color:#ccc; padding:40px 20px 20px; margin-top:40px; }
        .footer-container { max-width:1400px; margin:0 auto; display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:30px; }
        .footer-section h3, .footer-section h4 { color:#fff; margin-bottom:12px; }
        .footer-section h3 i { color:#ff9900; }
        .footer-section a { display:block; color:#ccc; text-decoration:none; padding:4px 0; font-size:14px; }
        .footer-section a:hover { text-decoration:underline; }
        .footer-bottom { text-align:center; padding-top:20px; border-top:1px solid #3a4553; margin-top:20px; font-size:14px; }
        .flash-message { padding:12px 16px; border-radius:4px; margin-bottom:16px; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        @media(max-width:768px){ .nav-menu { display:none; } .blog-post-content { grid-template-columns:1fr; } }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo"><i class="fas fa-leaf"></i><span>neverAlone</span></div>
            <div class="nav-menu">
                <a href="index.php?page=homepage"><i class="fas fa-home"></i> Home</a>
                <a href="index.php?page=market"><i class="fas fa-store"></i> Marketplace</a>
                <a href="index.php?page=public"><i class="fas fa-comments"></i> Chat</a>
                <a href="index.php?page=tusepe" class="active"><i class="fas fa-blog"></i> Blog</a>
                <a href="index.php?page=mydashboard"><i class="fas fa-dashboard"></i> Dashboard</a>
                <?php if(isLoggedIn()):?>
                    <a href="index.php?page=logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php endif; ?>
            </div>
            <div class="nav-user">
                <div class="user-info">
                    <div class="user-avatar">
                        <img src="static/users/<?php echo htmlspecialchars($profilePic); ?>" 
                             alt="<?php echo htmlspecialchars($currentUser ?? 'Guest'); ?>" 
                             onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($currentUser ?? 'Guest'); ?>&background=ff9900&color=fff&size=32'">
                    </div>
                    <span class="user-badge">@<?php echo htmlspecialchars($currentUser ?? 'Guest'); ?></span>
                </div>
                <span class="sub-badge"><i class="fas fa-crown"></i> Pro</span>
            </div>
        </div>
    </nav>

    <!-- Blog Header -->
    <div class="blog-header">
        <div class="blog-header-content">
            <h1><i class="fas fa-pen-fancy"></i> Community Blog</h1>
            <p>Share your products, services, and ideas with the community</p>
        </div>
    </div>

    <button class="btn-primary" onclick="togglePostForm()" title="Add a post"><i class="fas fa-plus"></i></button>

    <!-- Create Post Form -->
    <div class="post-form-container" id="postForm" style="display:none;">
        <div class="post-form">
            <h2><i class="fas fa-pencil-alt"></i> Create New Post</h2>
            <?php displayFlash(); ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Title *</label>
                    <input type="text" id="title" name="title" placeholder="Enter post title" required>
                </div>
                <div class="form-group">
                    <label for="category">Category *</label>
                    <input type="text" id="category" name="category" placeholder="e.g., Electronics, Fashion, Services" required>
                </div>
                <div class="form-group">
                    <label for="price">Price (optional)</label>
                    <input type="number" id="price" name="price" placeholder="0.00" step="0.01" min="0">
                </div>
                <div class="form-group">
                    <label for="content">Content *</label>
                    <textarea id="content" name="content" rows="6" placeholder="Describe your product or service..." required></textarea>
                </div>
                <div class="form-group">
                    <label for="file">Upload Image or Video</label>
                    <input type="file" id="file" name="image" accept="image/*,video/*">
                </div>
                <button type="submit" name="submit_post" class="btn-primarya">Publish Post</button>
                <button type="button" class="btn-secondary" onclick="togglePostForm()">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Blog Posts -->
    <div class="blog-container">
        <?php if (empty($posts)): ?>
            <div class="empty-state">
                <i class="fas fa-blog"></i>
                <h2>No posts yet</h2>
                <p>Be the first to share something with the community!</p>
                <button class="btn-primary" onclick="togglePostForm()"><i class="fas fa-plus"></i> Create First Post</button>
            </div>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <div class="blog-post" id="post-<?php echo $post['id']; ?>">
                    <div class="blog-post-header">
                        <div class="post-author">
                            <?php if (!empty($post['profile_pic'])): ?>
                                <img src="static/users/<?php echo htmlspecialchars($post['profile_pic']); ?>" 
                                     alt="<?php echo htmlspecialchars($post['username']); ?>" 
                                     class="author-avatar"
                                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                <div class="author-avatar-placeholder" style="display:none;"><i class="fas fa-user"></i></div>
                            <?php else: ?>
                                <div class="author-avatar-placeholder"><i class="fas fa-user"></i></div>
                            <?php endif; ?>
                            <div>
                                <span class="author-name"><?php echo htmlspecialchars($post['username']); ?></span>
                                <span class="post-date"><i class="fas fa-calendar"></i> <?php echo date('M d, Y \a\t g:i A', strtotime($post['created_at'])); ?></span>
                            </div>
                        </div>
                        <?php if ($post['username'] === $currentUser): ?>
                            <a href="index.php?page=tusepe&delete_post=<?php echo $post['id']; ?>" class="delete-btn" onclick="return confirm('Delete this post?');"><i class="fas fa-trash"></i></a>
                        <?php endif; ?>
                    </div>
                    <div class="blog-post-content">
                        <div class="post-image">
                            <?php if (!empty($post['media_path']) && $post['media_type'] === 'image'): ?>
                                <img src="static/blog_media/<?php echo htmlspecialchars($post['media_path']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
                            <?php elseif (!empty($post['media_path']) && $post['media_type'] === 'video'): ?>
                                <video width="100%" style="max-height:200px;" controls>
                                    <source src="static/blog_media/<?php echo htmlspecialchars($post['media_path']); ?>">
                                    Your browser does not support the video tag.
                                </video>
                            <?php elseif (!empty($post['media_path'])): ?>
                                <div class="file-icon"><i class="fas <?php echo getFileIcon($post['media_type']); ?>"></i></div>
                            <?php else: ?>
                                <div class="file-icon"><i class="fas fa-image"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="post-text">
                            <h2><?php echo htmlspecialchars($post['title']); ?></h2>
                            <span class="post-category"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($post['category']); ?></span>
                            <span class="post-price"><i class="fas fa-tag"></i> <?php echo formatPrice($post['price']); ?></span>
                            <p><?php echo nl2br(htmlspecialchars(truncateText($post['content']))); ?></p>
                        </div>
                    </div>
                    <div class="post-comments">
                        <?php 
                        $commentCount = isset($commentsByPost[$post['id']]) ? count($commentsByPost[$post['id']]) : 0;
                        ?>
                        <button class="toggle-comments" onclick="toggleComments(<?php echo $post['id']; ?>)">
                            <i class="fas fa-comment"></i> Comments (<?php echo $commentCount; ?>)
                        </button>
                        <div class="comments-container" id="comments-<?php echo $post['id']; ?>" style="display:none;">
                            <div class="comment-form">
                                <form method="POST">
                                    <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                    <input type="text" name="comment" placeholder="Write a comment..." required>
                                    <button type="submit" name="comment_submit"><i class="fas fa-paper-plane"></i></button>
                                </form>
                            </div>
                            <div class="comments-list">
                                <?php if (isset($commentsByPost[$post['id']])): ?>
                                    <?php foreach ($commentsByPost[$post['id']] as $comment): ?>
                                        <div class="comment-item">
                                            <?php if (!empty($comment['profile_pic'])): ?>
                                                <img src="static/users/<?php echo htmlspecialchars($comment['profile_pic']); ?>" 
                                                     alt="<?php echo htmlspecialchars($comment['username']); ?>" 
                                                     class="comment-avatar"
                                                     onerror="this.style.display='none';">
                                            <?php endif; ?>
                                            <span class="comment-author"><i class="fas fa-user"></i> <?php echo htmlspecialchars($comment['username']); ?></span>
                                            <span class="comment-text"><?php echo htmlspecialchars($comment['comment']); ?></span>
                                            <span class="comment-time"><?php echo date('M d, g:i A', strtotime($comment['created_at'])); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p style="color:#888;font-size:13px;padding:8px 0;">No comments yet. Be the first!</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Footer -->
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

    <script>
        function togglePostForm() {
            const form = document.getElementById('postForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
            // Scroll to form if opening
            if (form.style.display === 'block') {
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
        
        function toggleComments(postId) {
            const container = document.getElementById('comments-' + postId);
            const isHidden = container.style.display === 'none';
            container.style.display = isHidden ? 'block' : 'none';
            
            // If showing, load comments if needed
            if (isHidden && container.querySelector('.comments-list').children.length === 0) {
                // The comments are already loaded from the initial page load
                // No need for AJAX as we load all comments upfront
            }
        }
        
        // Auto-hide flash messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const flashMessages = document.querySelectorAll('.flash-message');
            flashMessages.forEach(function(msg) {
                setTimeout(function() {
                    msg.style.transition = 'opacity 0.5s';
                    msg.style.opacity = '0';
                    setTimeout(function() {
                        msg.style.display = 'none';
                    }, 500);
                }, 5000);
            });
        });
    </script>
</body>
</html>