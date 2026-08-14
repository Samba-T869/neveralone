<?php
// Check if user is logged in
if (!isLoggedIn()) {
    redirect('index.php?page=login');
}

$currentUser = getCurrentUser();
$userData = getUserByUsername($currentUser);
$profilePic = $userData['profile_pic'] ?? 'default-avatar.png';
$isSubscribed = hasActiveSubscription($currentUser);

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : 'all';
$page = isset($_GET['p']) ? max(1, intval($_GET['p'])) : 1;
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Build query
$conn = getConnection();
$query = "SELECT p.*, u.profile_pic FROM posts p 
          JOIN users u ON p.username = u.username 
          WHERE p.status = 'active'";
$countQuery = "SELECT COUNT(*) as total FROM posts p WHERE p.status = 'active'";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ss";
    $countQuery .= " AND (title LIKE ? OR description LIKE ?)";
}

if ($category !== 'all' && !empty($category)) {
    $query .= " AND p.category = ?";
    $params[] = $category;
    $types .= "s";
    $countQuery .= " AND category = ?";
}

$query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;
$types .= "ii";

// Execute count query for pagination
$countStmt = $conn->prepare($countQuery);
if (!empty($search) && $category !== 'all') {
    $countStmt->bind_param("sss", $searchParam, $searchParam, $category);
} elseif (!empty($search)) {
    $countStmt->bind_param("ss", $searchParam, $searchParam);
} elseif ($category !== 'all') {
    $countStmt->bind_param("s", $category);
}
$countStmt->execute();
$countResult = $countStmt->get_result();
$totalCount = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalCount / $perPage);
$countStmt->close();

// Execute main query
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$allProducts = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get categories
$categoryStmt = $conn->prepare("SELECT DISTINCT category FROM posts WHERE status = 'active' AND category IS NOT NULL AND category != '' ORDER BY category");
$categoryStmt->execute();
$categoryResult = $categoryStmt->get_result();
$categories = [];
while ($row = $categoryResult->fetch_assoc()) {
    $categories[] = $row['category'];
}
$categoryStmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Marketplace</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Inter', sans-serif; background:#eaeded; }
        .navbar { background:#131a22; padding:0 20px; color:#fff; }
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
        .market-header { background:linear-gradient(135deg,#232f3e,#131a22); color:#fff; padding:40px 20px; text-align:center; }
        .market-header h1 { font-weight:300; font-size:32px; }
        .market-header h1 i { color:#ff9900; }
        .market-filters { max-width:1400px; margin:20px auto 0; padding:0 20px; }
        .filter-container { display:flex; gap:16px; flex-wrap:wrap; background:#fff; padding:16px 20px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05); }
        .search-box { flex:1; min-width:200px; }
        .search-box form { display:flex; align-items:center; border:1px solid #d5d9dd; border-radius:4px; background:#fff; }
        .search-box i { padding:0 12px; color:#888; }
        .search-box input { border:none; padding:10px 0; font-size:14px; width:100%; outline:none; }
        .search-box button { background:none; border:none; padding:0 12px; color:#888; cursor:pointer; }
        .search-box button:hover { color:#ff9900; }
        .category-filter select { padding:10px 16px; border:1px solid #d5d9dd; border-radius:4px; background:#fff; font-size:14px; cursor:pointer; }
        .category-filter select:focus { outline:none; border-color:#ff9900; }
        .market-container { max-width:1400px; margin:20px auto 40px; padding:0 20px; }
        .product-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:20px; }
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
        .btn-see-more { background:#ffd814; color:#131a22; padding:6px 16px; border-radius:20px; text-decoration:none; font-size:13px; font-weight:600; transition:0.2s; }
        .btn-see-more:hover { background:#f7ca00; }
        .empty-state { text-align:center; padding:60px 20px; color:#666; grid-column:1/-1; }
        .empty-state i { font-size:48px; color:#ccc; margin-bottom:16px; }
        .empty-state .btn-primary { background:#ff9900; color:#131a22; padding:10px 24px; border-radius:8px; text-decoration:none; display:inline-block; margin-top:12px; font-weight:600; }
        .empty-state .btn-primary:hover { background:#e68a00; }
        .footer { background:#131a22; color:#ccc; padding:40px 20px 20px; margin-top:40px; }
        .footer-container { max-width:1400px; margin:0 auto; display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:30px; }
        .footer-section h3, .footer-section h4 { color:#fff; margin-bottom:12px; }
        .footer-section h3 i { color:#ff9900; }
        .footer-section a { display:block; color:#ccc; text-decoration:none; padding:4px 0; font-size:14px; }
        .footer-section a:hover { text-decoration:underline; }
        .footer-bottom { text-align:center; padding-top:20px; border-top:1px solid #3a4553; margin-top:20px; font-size:14px; }
        .seller-avatar { width:20px; height:20px; border-radius:50%; margin-left:6px; vertical-align:middle; }
        .product-seller .avatar-small { width:20px; height:20px; border-radius:50%; vertical-align:middle; margin-right:4px; }
        @media(max-width:768px){ .nav-menu { display:none; } .filter-container { flex-direction:column; } }
        .clear-filters { display:inline-block; padding:6px 12px; background:#f0f0f0; border-radius:4px; text-decoration:none; color:#333; font-size:13px; }
        .clear-filters:hover { background:#e0e0e0; }
        /* Same styles as before, plus pagination */
        .pagination { display:flex; justify-content:center; gap:8px; margin-top:20px; }
        .pagination a, .pagination span { padding:8px 14px; background:#fff; border-radius:4px; text-decoration:none; color:#007185; border:1px solid #e7e9ec; }
        .pagination a:hover { background:#f0f2f2; }
        .pagination .current { background:#ff9900; color:#131a22; border-color:#ff9900; }
        .pagination .disabled { color:#999; pointer-events:none; }
        .no-products { text-align:center; padding:60px 20px; color:#666; }
        /* ... rest of styles ... */
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo"><i class="fas fa-leaf"></i><span>neverAlone</span></div>
            <div class="nav-menu">
                <a href="index.php?page=homepage"><i class="fas fa-home"></i> Home</a>
                <a href="index.php?page=market" class="active"><i class="fas fa-store"></i> Marketplace</a>
                <a href="index.php?page=public"><i class="fas fa-comments"></i> Chat</a>
                <a href="index.php?page=tusepe"><i class="fas fa-blog"></i> Blog</a>
                <?php if($isSubscribed):?>
                <a href="index.php?page=mydashboard"><i class="fas fa-dashboard"></i> Dashboard</a>
                <?php endif; ?>
                <a href="index.php?page=logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
            <div class="nav-user">
                <div class="user-info">
                    <div class="user-avatar">
                        <img src="static/users/<?php echo htmlspecialchars($profilePic); ?>" 
                             alt="<?php echo htmlspecialchars($currentUser); ?>" 
                             onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($currentUser); ?>&background=ff9900&color=fff&size=32'">
                    </div>
                    <span class="user-badge">@<?php echo htmlspecialchars($currentUser); ?></span>
                </div>
                <?php if (hasActiveSubscription($currentUser)): ?>
                    <span class="sub-badge"><i class="fas fa-crown"></i> Pro</span>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Marketplace Header -->
    <div class="market-header">
        <div class="market-header-content">
            <h1><i class="fas fa-store"></i> Marketplace</h1>
            <p>Discover products from trusted sellers</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="market-filters">
        <div class="filter-container">
            <div class="search-box">
                <form method="GET" action="index.php">
                    <input type="hidden" name="page" value="market">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search products..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit"><i class="fas fa-arrow-right"></i></button>
                </form>
            </div>
            <div class="category-filter">
                <form method="GET" action="index.php">
                    <input type="hidden" name="page" value="market">
                    <?php if (!empty($search)): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <?php endif; ?>
                    <select name="category" onchange="this.form.submit()">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" 
                                    <?php echo ($category === $cat) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <?php if (!empty($search) || $category !== 'all'): ?>
                <a href="index.php?page=market" class="clear-filters">
                    <i class="fas fa-times"></i> Clear Filters
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Products -->
    <div class="market-container">
        <?php if (empty($allProducts)): ?>
            <div class="no-products">
                <i class="fas fa-store-slash" style="font-size:48px;color:#ccc;display:block;margin-bottom:16px;"></i>
                <h3>No products found</h3>
                <p><?php echo (!empty($search) || $category !== 'all') ? 'No products match your search criteria.' : 'There are no products available yet.'; ?></p>
                <?php if (empty($search) && $category === 'all'): ?>
                    <a href="index.php?page=mydashboard" class="btn-primary" style="display:inline-block;margin-top:12px;">
                        <i class="fas fa-plus-circle"></i> Add Your First Product
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($allProducts as $product): ?>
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
                            <p class="product-seller">
                                <i class="fas fa-user"></i> 
                                <?php echo htmlspecialchars($product['username']); ?>
                            </p>
                            <p class="product-description"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . (strlen($product['description']) > 100 ? '...' : ''); ?></p>
                            <div class="product-bottom">
                                <span class="product-price"><?php echo number_format($product['price'], 0); ?> Tsh</span>
                                <a href="index.php?page=myshop&id=<?php echo $product['id']; ?>" class="btn-see-more">See More</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=market&p=<?php echo ($page - 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>">&laquo; Previous</a>
                    <?php else: ?>
                        <span class="disabled">&laquo; Previous</span>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=market&p=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=market&p=<?php echo ($page + 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>">Next &raquo;</a>
                    <?php else: ?>
                        <span class="disabled">Next &raquo;</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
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
</body>
</html>