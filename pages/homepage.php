<?php

$currentUser = getCurrentUser() ?? "Guest";
$userData = getUserByUsername($currentUser);
$profilePic = $userData['profile_pic'] ?? 'default-avatar.png';
$isSubscribed = hasActiveSubscription($currentUser);

// Get featured products
$featuredProducts = getPosts(4);

// Get latest blog posts
$latestBlogs = getBlogPosts(3);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Home</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Inter', sans-serif; background:#eaeded; }
        .navbar { background:#131a22; padding:0 20px; color:#fff; }
        .nav-container { max-width:1400px; margin:0 auto; display:flex; align-items:center; justify-content:space-between; height:60px; }
        .nav-logo { font-size:24px; font-weight:700; display:flex; align-items:center; gap:8px; }
        .nav-logo i { color:#ff9900; }
        .nav-menu { display:flex; gap:20px; align-items:center; flex-wrap:wrap; }
        .nav-menu a { color:#ccc; text-decoration:none; font-size:14px; padding:6px 8px; transition:0.2s; }
        .nav-menu a:hover, .nav-menu a.active { color:#fff; border-bottom:2px solid #ff9900; }
        .nav-menu a i { margin-right:4px; }
        .nav-user { display:flex; align-items:center; gap:12px; }
        .user-avatar { width:32px; height:32px; border-radius:50%; overflow:hidden; border:2px solid #ff9900; }
        .user-avatar img { width:100%; height:100%; object-fit:cover; }
        .user-badge { color:#ccc; font-size:14px; }
        .sub-badge { background:#ff9900; color:#131a22; padding:2px 10px; border-radius:12px; font-size:12px; font-weight:600; }
        .hero { background: linear-gradient(135deg, #232f3e 0%, #131a22 100%); color:#fff; padding:60px 20px; text-align:center; }
        .hero h1 { font-size:42px; font-weight:300; margin-bottom:12px; }
        .hero p { font-size:18px; color:#ccc; max-width:600px; margin:0 auto 24px; }
        .hero-buttons { display:flex; gap:16px; justify-content:center; flex-wrap:wrap; }
        .btn-primary { background:#ff9900; color:#131a22; padding:12px 28px; border-radius:8px; text-decoration:none; font-weight:600; display:inline-flex; align-items:center; gap:8px; transition:0.2s; border:none; cursor:pointer; }
        .btn-primary:hover { background:#e68a00; }
        .btn-secondary { background:transparent; color:#fff; padding:12px 28px; border-radius:8px; text-decoration:none; font-weight:600; display:inline-flex; align-items:center; gap:8px; border:1px solid #fff; transition:0.2s; }
        .btn-secondary:hover { background:rgba(255,255,255,0.1); }
        .section-header { max-width:1400px; margin:30px auto 16px; padding:0 20px; display:flex; justify-content:space-between; align-items:center; }
        .section-header h2 { font-weight:400; font-size:22px; }
        .section-header h2 i { color:#ff9900; margin-right:8px; }
        .view-all { color:#007185; text-decoration:none; font-weight:500; }
        .view-all:hover { text-decoration:underline; }
        .product-grid { max-width:1400px; margin:0 auto 40px; padding:0 20px; display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:20px; }
        .product-card { background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 2px 4px rgba(0,0,0,0.05); transition:0.2s; }
        .product-card:hover { box-shadow:0 4px 12px rgba(0,0,0,0.1); transform:translateY(-2px); }
        .product-image { position:relative; height:200px; overflow:hidden; background:#f0f2f2; }
        .product-image img { width:100%; height:100%; object-fit:cover; }
        .product-category { position:absolute; top:10px; left:10px; background:rgba(0,0,0,0.7); color:#fff; padding:2px 12px; border-radius:12px; font-size:12px; }
        .product-info { padding:16px; }
        .product-info h3 { font-size:16px; font-weight:600; margin-bottom:4px; }
        .product-seller { color:#555; font-size:13px; margin-bottom:6px; }
        .product-seller i { color:#ff9900; }
        .product-description { color:#666; font-size:13px; margin-bottom:10px; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
        .product-bottom { display:flex; justify-content:space-between; align-items:center; }
        .product-price { font-weight:700; color:#b12704; font-size:18px; }
        .btn-see-more { background:#ffd814; color:#131a22; padding:6px 16px; border-radius:20px; text-decoration:none; font-size:13px; font-weight:600; transition:0.2s; border:none; cursor:pointer; }
        .btn-see-more:hover { background:#f7ca00; }
        .blog-grid { max-width:1400px; margin:0 auto 40px; padding:0 20px; display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:24px; }
        .blog-card { background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 2px 4px rgba(0,0,0,0.05); }
        .blog-image { height:160px; overflow:hidden; background:#f0f2f2; }
        .blog-image img { width:100%; height:100%; object-fit:cover; }
        .blog-content { padding:16px; }
        .blog-category { background:#f0f2f2; padding:2px 12px; border-radius:12px; font-size:12px; display:inline-block; }
        .blog-content h3 { font-size:18px; margin:8px 0; }
        .blog-meta { color:#555; font-size:13px; margin-bottom:6px; }
        .blog-excerpt { color:#666; font-size:14px; margin-bottom:8px; }
        .blog-price { font-weight:600; color:#b12704; }
        .btn-read-more { color:#007185; text-decoration:none; font-weight:500; font-size:14px; }
        .btn-read-more:hover { text-decoration:underline; }
        .cta-section { background:#fff; padding:50px 20px; margin:20px auto; max-width:1400px; border-radius:8px; }
        .cta-content { max-width:1000px; margin:0 auto; text-align:center; }
        .cta-content h2 { font-weight:400; font-size:28px; }
        .cta-content h2 i { color:#ff9900; }
        .cta-plans { display:flex; gap:30px; justify-content:center; margin-top:30px; flex-wrap:wrap; }
        .plan-card { background:#f7f8fa; border-radius:8px; padding:30px; flex:1; max-width:320px; min-width:240px; border:1px solid #e7e9ec; }
        .plan-card.popular { border-color:#ff9900; position:relative; }
        .popular-badge { background:#ff9900; color:#131a22; padding:4px 16px; border-radius:20px; font-size:12px; font-weight:600; position:absolute; top:-12px; left:50%; transform:translateX(-50%); }
        .plan-card h3 { font-size:20px; font-weight:500; margin-bottom:8px; }
        .plan-card .price { font-size:28px; font-weight:700; color:#131a22; }
        .plan-card ul { list-style:none; padding:0; text-align:left; margin:16px 0; }
        .plan-card ul li { padding:4px 0; font-size:14px; color:#555; }
        .plan-card ul li i { color:#28a745; margin-right:8px; width:18px; }
        .empty-state { text-align:center; padding:60px 20px; color:#666; grid-column:1/-1; }
        .empty-state i { font-size:48px; color:#ccc; margin-bottom:16px; }
        .footer { background:#131a22; color:#ccc; padding:40px 20px 20px; margin-top:40px; }
        .footer-container { max-width:1400px; margin:0 auto; display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:30px; }
        .footer-section h3, .footer-section h4 { color:#fff; margin-bottom:12px; }
        .footer-section h3 i { color:#ff9900; }
        .footer-section a { display:block; color:#ccc; text-decoration:none; padding:4px 0; font-size:14px; }
        .footer-section a:hover { text-decoration:underline; }
        .footer-bottom { text-align:center; padding-top:20px; border-top:1px solid #3a4553; margin-top:20px; font-size:14px; }
        .flash-message { padding:12px 16px; border-radius:4px; margin-bottom:16px; max-width:1400px; margin:10px auto; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        @media(max-width:768px){ .nav-menu { display:none; } .hero h1 { font-size:28px; } }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo"><i class="fas fa-leaf"></i><span>neverAlone</span></div>
            <div class="nav-menu">
                <a href="index.php?page=homepage" class="active"><i class="fas fa-home"></i> Home</a>
                <a href="index.php?page=market"><i class="fas fa-store"></i> Marketplace</a>
                <a href="index.php?page=public"><i class="fas fa-comments"></i> Chat</a>
                <a href="index.php?page=tusepe"><i class="fas fa-blog"></i> Blog</a>
                <?php if($isSubscribed): ?>
                    <a href="index.php?page=mydashboard"><i class="fas fa-dashboard"></i> Dashboard</a>
                <?php endif ; ?>
                <?php if(isLoggedIn()): ?>
                    <a href="index.php?page=logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php endif ; ?>
            </div>
            <?php if(isLoggedIn()): ?>
            <div class="nav-user">
                <div class="user-avatar">
                    <img src="static/users/<?php echo htmlspecialchars($profilePic); ?>" 
                         alt="<?php echo htmlspecialchars($currentUser); ?>" 
                         onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($currentUser); ?>&background=ff9900&color=fff&size=32'">
                </div>
                <span class="user-badge">@<?php echo htmlspecialchars($currentUser); ?></span>
                <?php if ($isSubscribed): ?>
                    <span class="sub-badge"><i class="fas fa-crown"></i> Pro</span>
                <?php endif; ?>
            </div>
            <?php endif ; ?>
        </div>
    </nav>

    <!-- Flash Messages -->
    <?php displayFlash(); ?>

    <!-- Hero -->
    <section class="hero">
        <div class="hero-content">
            <h1>Welcome back, <?php echo htmlspecialchars($currentUser); ?>!</h1>
            <p>Discover amazing products, connect with others, and grow your business</p>
            <div class="hero-buttons">
                <a href="index.php?page=market" class="btn-primary"><i class="fas fa-shopping-bag"></i> Browse Marketplace</a>
                <?php if (!$isSubscribed): ?>
                    <a href="index.php?page=subscribe" class="btn-secondary"><i class="fas fa-rocket"></i> Subscribe Now</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="featured-section">
        <div class="section-header">
            <h2><i class="fas fa-star"></i> Featured Products</h2>
            <a href="index.php?page=market" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="product-grid">
            <?php if (empty($featuredProducts)): ?>
                <div class="empty-state">
                    <i class="fas fa-store"></i>
                    <p>No products available yet. Be the first to post!</p>
                    <a href="index.php?page=mydashboard" class="btn-primary" style="display:inline-block;margin-top:12px;">
                        <i class="fas fa-plus-circle"></i> Add Product
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($featuredProducts as $product): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php if (!empty($product['media_path']) && file_exists('static/products/' . $product['media_path'])): ?>
                                <img src="static/products/<?php echo htmlspecialchars($product['media_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['title']); ?>">
                            <?php else: ?>
                                <img src="https://picsum.photos/seed/<?php echo urlencode($product['title'] . $product['id']); ?>/400/300" 
                                     alt="<?php echo htmlspecialchars($product['title']); ?>">
                            <?php endif; ?>
                            <span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span>
                        </div>
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($product['title']); ?></h3>
                            <p class="product-seller"><i class="fas fa-user"></i> <?php echo htmlspecialchars($product['username']); ?></p>
                            <p class="product-description"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . (strlen($product['description']) > 100 ? '...' : ''); ?></p>
                            <div class="product-bottom">
                                <span class="product-price"><?php echo number_format($product['price'], 0); ?> Tsh</span>
                                <a href="index.php?page=myshop&id=<?php echo $product['id']; ?>" class="btn-see-more">See More</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Blog Posts -->
    <section class="blog-section">
        <div class="section-header">
            <h2><i class="fas fa-newspaper"></i> Latest Posts</h2>
            <a href="index.php?page=tusepe" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="blog-grid">
            <?php if (empty($latestBlogs)): ?>
                <div class="empty-state">
                    <i class="fas fa-blog"></i>
                    <p>No blog posts yet. Share something with the community!</p>
                    <a href="index.php?page=tusepe" class="btn-primary" style="display:inline-block;margin-top:12px;">
                        <i class="fas fa-pen"></i> Write a Post
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($latestBlogs as $blog): ?>
                    <div class="blog-card">
                        <div class="blog-image">
                            <?php if (!empty($blog['media_path']) && file_exists('static/blog_media/' . $blog['media_path'])): ?>
                                <img src="static/blog_media/<?php echo htmlspecialchars($blog['media_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($blog['title']); ?>">
                            <?php else: ?>
                                <img src="https://picsum.photos/seed/blog<?php echo $blog['id']; ?>/400/300" 
                                     alt="<?php echo htmlspecialchars($blog['title']); ?>">
                            <?php endif; ?>
                        </div>
                        <div class="blog-content">
                            <span class="blog-category"><?php echo htmlspecialchars($blog['category']); ?></span>
                            <h3><?php echo htmlspecialchars($blog['title']); ?></h3>
                            <p class="blog-meta"><i class="fas fa-user"></i> <?php echo htmlspecialchars($blog['username']); ?> | <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($blog['created_at'])); ?></p>
                            <p class="blog-excerpt"><?php echo htmlspecialchars(substr($blog['content'], 0, 120)) . (strlen($blog['content']) > 120 ? '...' : ''); ?></p>
                            <?php if ($blog['price'] > 0): ?>
                                <p class="blog-price"><i class="fas fa-tag"></i> <?php echo number_format($blog['price'], 0); ?> Tsh</p>
                            <?php endif; ?>
                            <a href="index.php?page=tusepe#post-<?php echo $blog['id']; ?>" class="btn-read-more">Read More <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- CTA -->
    <?php if (!$isSubscribed): ?>
    <section class="cta-section">
        <div class="cta-content">
            <h2><i class="fas fa-crown"></i> Unlock Full Potential</h2>
            <p>Subscribe to neverAlone Pro and start selling your products today!</p>
            <div class="cta-plans">
                <div class="plan-card">
                    <h3>Monthly</h3>
                    <p class="price">20,000 Tsh</p>
                    <ul>
                        <li><i class="fas fa-check"></i> Post unlimited products</li>
                        <li><i class="fas fa-check"></i> Premium support</li>
                        <li><i class="fas fa-check"></i> Analytics dashboard</li>
                    </ul>
                    <a href="index.php?page=subscribe" class="btn-primary">Subscribe Now</a>
                </div>
                <div class="plan-card popular">
                    <span class="popular-badge">Best Value</span>
                    <h3>Yearly</h3>
                    <p class="price">100,000 Tsh</p>
                    <ul>
                        <li><i class="fas fa-check"></i> Everything in Monthly</li>
                        <li><i class="fas fa-check"></i> 2 months free</li>
                        <li><i class="fas fa-check"></i> Featured listings</li>
                        <li><i class="fas fa-check"></i> Priority support</li>
                    </ul>
                    <a href="index.php?page=subscribe" class="btn-primary">Subscribe Now</a>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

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
                <a href="index.php?page=public"><i class="fas fa-comments"></i>Chat</a>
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
                <a href="mailto:support@neveralone.com" target="_blank"><i class="fas fa-envelope"></i>support@neveralone.com</a>
            </div>
        </div>
        <div class="footer-bottom"><p>&copy; 2026 neverAlone. All rights reserved.</p></div>
    </footer>
</body>
</html>