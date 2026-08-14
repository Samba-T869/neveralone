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

// Handle product addition
$flashMessage = null;
$flashType = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    
    // Validation
    $errors = [];
    if (empty($title)) $errors[] = "Product title is required";
    if (empty($category)) $errors[] = "Category is required";
    if (empty($description)) $errors[] = "Description is required";
    if ($price <= 0) $errors[] = "Valid price is required";
    
    // Handle file upload
    $mediaType = null;
    $mediaPath = null;
    
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFile($_FILES['product_image'], __DIR__ . '/../static/products');
        if ($uploadResult) {
            $mediaPath = $uploadResult;
            $mediaType = getFileType($_FILES['product_image']['type']);
        } else {
            $errors[] = "Failed to upload image. Please ensure it's a valid image file (JPEG, PNG, GIF)";
        }
    }
    
    if (empty($errors)) {
        $conn = getConnection();
        $stmt = $conn->prepare("INSERT INTO posts (username, title, category, description, price, media_type, media_path, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssssdss", $currentUser, $title, $category, $description, $price, $mediaType, $mediaPath);
        
        if ($stmt->execute()) {
            $flashMessage = "Product added successfully!";
            $flashType = "success";
            // Clear form data after successful submission
            $_POST = array();
            exit();
        } else {
            $flashMessage = "Failed to add product. Please try again.";
            $flashType = "error";
        }
        $stmt->close();
    } else {
        $flashMessage = implode("<br>", $errors);
        $flashType = "error";
    }
}

// Handle product deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $postId = intval($_GET['delete']);
    $conn = getConnection();
    
    // Check if the post belongs to the current user
    $checkStmt = $conn->prepare("SELECT media_path FROM posts WHERE id = ? AND username = ?");
    $checkStmt->bind_param("is", $postId, $currentUser);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        $post = $result->fetch_assoc();
        // Delete the media file if it exists
        if ($post['media_path'] && file_exists(__DIR__ . '/../static/products/' . $post['media_path'])) {
            unlink(__DIR__ . '/../static/products/' . $post['media_path']);
        }
        
        $deleteStmt = $conn->prepare("DELETE FROM posts WHERE id = ? AND username = ?");
        $deleteStmt->bind_param("is", $postId, $currentUser);
        if ($deleteStmt->execute()) {
            $flashMessage = "Product deleted successfully!";
            $flashType = "success";
        } else {
            $flashMessage = "Failed to delete product.";
            $flashType = "error";
        }
        $deleteStmt->close();
    } else {
        $flashMessage = "You don't have permission to delete this product.";
        $flashType = "error";
    }
    $checkStmt->close();
}

// Get user's products
$userProducts = [];
$conn = getConnection();
$stmt = $conn->prepare("SELECT id, title, category, description, price, media_path, created_at FROM posts WHERE username = ? ORDER BY created_at DESC");
$stmt->bind_param("s", $currentUser);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $userProducts[] = $row;
}
$stmt->close();

// Get total product count
$totalProducts = count($userProducts);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | My Dashboard</title>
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
        .dashboard-container { max-width:1200px; margin:24px auto; padding:0 20px; }
        .dashboard-header { background:#fff; border-radius:8px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.05); margin-bottom:24px; }
        .dashboard-title h1 { font-weight:400; font-size:28px; }
        .dashboard-title h1 i { color:#ff9900; margin-right:8px; }
        .dashboard-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:16px; margin-top:16px; }
        .stat-card { background:#f7f8fa; padding:16px; border-radius:8px; text-align:center; }
        .stat-card i { font-size:24px; color:#ff9900; }
        .stat-number { display:block; font-size:24px; font-weight:700; margin:4px 0; }
        .stat-label { color:#666; font-size:13px; }
        .add-product-section, .my-products-section { background:#fff; border-radius:8px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.05); margin-bottom:24px; }
        .add-product-section h2, .my-products-section h2 { font-weight:400; font-size:20px; margin-bottom:16px; }
        .add-product-section h2 i, .my-products-section h2 i { color:#ff9900; margin-right:8px; }
        .product-form .form-row { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
        .product-form .form-group { margin-bottom:14px; }
        .product-form label { display:block; font-weight:500; font-size:14px; margin-bottom:4px; }
        .product-form input, .product-form textarea, .product-form select { width:100%; padding:10px 12px; border:1px solid #d5d9dd; border-radius:4px; font-size:14px; box-sizing:border-box; }
        .product-form input:focus, .product-form textarea:focus { border-color:#ff9900; outline:none; box-shadow:0 0 0 3px rgba(255,153,0,0.2); }
        .btn-primary { background:#ff9900; color:#131a22; padding:10px 24px; border:none; border-radius:4px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:8px; transition:0.2s; }
        .btn-primary:hover { background:#e68a00; }
        .product-grid-dashboard { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:16px; }
        .product-card-dashboard { background:#f7f8fa; border-radius:8px; overflow:hidden; transition:0.2s; }
        .product-card-dashboard:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,0.1); }
        .product-image-dashboard { height:150px; overflow:hidden; background:#f0f2f2; }
        .product-image-dashboard img { width:100%; height:100%; object-fit:cover; }
        .product-info-dashboard { padding:12px; }
        .product-info-dashboard h3 { font-size:14px; font-weight:600; }
        .product-price-dashboard { font-weight:700; color:#b12704; font-size:16px; }
        .product-category-dashboard { color:#666; font-size:13px; }
        .product-actions { display:flex; gap:8px; margin-top:8px; }
        .btn-view { background:#ffd814; color:#131a22; padding:4px 12px; border-radius:4px; text-decoration:none; font-size:13px; font-weight:500; }
        .btn-delete { background:#dc3545; color:#fff; padding:4px 12px; border-radius:4px; text-decoration:none; font-size:13px; font-weight:500; border:none; cursor:pointer; }
        .btn-delete:hover { background:#c82333; }
        .empty-state { text-align:center; padding:40px; color:#666; }
        .empty-state i { font-size:48px; color:#ccc; margin-bottom:16px; }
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
        @media(max-width:768px){ .nav-menu { display:none; } .product-form .form-row { grid-template-columns:1fr; } }
        .input-error { border-color:#dc3545 !important; }
        .error-text { color:#dc3545; font-size:12px; margin-top:4px; }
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
                <a href="index.php?page=tusepe"><i class="fas fa-blog"></i> Blog</a>
                <a href="index.php?page=mydashboard" class="active"><i class="fas fa-dashboard"></i> Dashboard</a>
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

    <!-- Dashboard -->
    <div class="dashboard-container">
        <!-- Flash Messages -->
        <?php if ($flashMessage): ?>
            <div class="flash-message flash-<?php echo $flashType; ?>">
                <i class="fas fa-<?php echo $flashType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> 
                <?php echo $flashMessage; ?>
            </div>
        <?php endif; ?>

        <div class="dashboard-header">
            <div class="dashboard-title">
                <h1><i class="fas fa-dashboard"></i> My Dashboard</h1>
                <p>Manage your products and business</p>
            </div>
            <div class="dashboard-stats">
                <div class="stat-card"><i class="fas fa-box"></i><span class="stat-number"><?php echo $totalProducts; ?></span><span class="stat-label">Total Products</span></div>
                <div class="stat-card"><i class="fas fa-calendar-check"></i><span class="stat-number">Pro</span><span class="stat-label">Plan</span></div>
                <div class="stat-card"><i class="fas fa-clock"></i><span class="stat-number">Dec 31, 2026</span><span class="stat-label">Expiry Date</span></div>
            </div>
        </div>

        <!-- Add Product -->
        <div class="add-product-section">
            <h2><i class="fas fa-plus-circle"></i> Add New Product</h2>
            <form method="POST" enctype="multipart/form-data" class="product-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="title">Product Title <span style="color:red;">*</span></label>
                        <input type="text" id="title" name="title" placeholder="Enter product name" 
                               value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="price">Price (Tsh) <span style="color:red;">*</span></label>
                        <input type="number" id="price" name="price" placeholder="0.00" step="0.01" 
                               value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="category">Category <span style="color:red;">*</span></label>
                    <select id="category" name="category" required>
                        <option value="">Select a category</option>
                        <option value="Clothing" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Clothing') ? 'selected' : ''; ?>>Clothing</option>
                        <option value="Electronics" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Electronics') ? 'selected' : ''; ?>>Electronics</option>
                        <option value="Furniture" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Furniture') ? 'selected' : ''; ?>>Furniture</option>
                        <option value="Jewelry" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Jewelry') ? 'selected' : ''; ?>>Jewelry</option>
                        <option value="Food" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Food') ? 'selected' : ''; ?>>Food</option>
                        <option value="Art" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Art') ? 'selected' : ''; ?>>Art</option>
                        <option value="Services" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Services') ? 'selected' : ''; ?>>Services</option>
                        <option value="Other" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="description">Description <span style="color:red;">*</span></label>
                    <textarea id="description" name="description" rows="4" placeholder="Describe your product..." required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="product_image">Product Image</label>
                    <input type="file" id="product_image" name="product_image" accept="image/*">
                    <small style="color:#666;display:block;margin-top:4px;">Supported formats: JPEG, PNG, GIF. Max size: 5MB</small>
                </div>
                <button type="submit" name="add_product" class="btn-primary"><i class="fas fa-save"></i> Add Product</button>
            </form>
        </div>

        <!-- My Products -->
        <div class="my-products-section">
            <h2><i class="fas fa-boxes"></i> My Products</h2>
            <?php if (empty($userProducts)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p>You haven't added any products yet.</p>
                    <p style="font-size:14px;margin-top:4px;">Start by adding your first product using the form above!</p>
                </div>
            <?php else: ?>
                <div class="product-grid-dashboard">
                    <?php foreach ($userProducts as $product): ?>
                        <div class="product-card-dashboard">
                            <div class="product-image-dashboard">
                                <?php if (!empty($product['media_path']) && file_exists('static/products/' . $product['media_path'])): ?>
                                    <img src="static/products/<?php echo htmlspecialchars($product['media_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['title']); ?>">
                                <?php else: ?>
                                    <img src="https://picsum.photos/seed/<?php echo urlencode($product['title']); ?>/400/300" 
                                         alt="<?php echo htmlspecialchars($product['title']); ?>">
                                <?php endif; ?>
                            </div>
                            <div class="product-info-dashboard">
                                <h3><?php echo htmlspecialchars($product['title']); ?></h3>
                                <p class="product-price-dashboard"><?php echo number_format($product['price'], 0); ?> Tsh</p>
                                <p class="product-category-dashboard"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['category']); ?></p>
                                <div class="product-actions">
                                    <a href="index.php?page=myshop&id=<?php echo $product['id']; ?>" class="btn-view">View</a>
                                    <a href="index.php?page=mydashboard&delete=<?php echo $product['id']; ?>" 
                                       class="btn-delete" 
                                       onclick="return confirm('Are you sure you want to delete this product? This action cannot be undone.')">
                                       Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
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