<?php
// Check if user is logged in
if (!isLoggedIn()) {
    redirect('index.php?page=login');
}

$currentUser = getCurrentUser();
$userData = getUserByUsername($currentUser);
$profilePic = $userData['profile_pic'] ?? 'default-avatar.png';

$error = null;
$success = false;

// Handle subscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscribe'])) {
    $plan = $_POST['plan'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'palmpesa';
    
    if (empty($plan) || !in_array($plan, ['daily', 'monthly', 'yearly'])) {
        $error = 'Please select a valid plan.';
    } elseif (empty($phone) || !preg_match('/^[0-9]{10,15}$/', $phone)) {
        $error = 'Please enter a valid phone number.';
    } else {
        // Determine amount
        if ($plan === 'daily') {
            $amount = 2000;
        } elseif ($plan === 'monthly') {
            $amount = 20000;
        } else {
            $amount = 100000;
        }
        
        // Generate payment reference
        $reference = generateReference('SUB');
        
        // Process payment with Palmpesa
        require_once __DIR__ . '/../includes/palmpesa.php';
        $paymentResult = processPalmpesaPayment($phone, $amount, $reference, 'Subscription - ' . $plan);
        
        if ($paymentResult['success']) {
            // Save payment record as pending
            processPayment($currentUser, $amount, 'palmpesa', $reference, [
                'phone' => $phone,
                'plan' => $plan,
                'payment_status' => $paymentResult['status'] ?? 'pending'
            ]);
            
            // Update payment status based on response
            if ($paymentResult['status'] === 'completed') {
                // Calculate expiry
                if ($plan === 'daily') {
                    $expiryDate = date('Y-m-d H:i:s', strtotime('+24 hours'));
                } elseif ($plan === 'monthly') {
                    $expiryDate = date('Y-m-d H:i:s', strtotime('+1 month'));
                } else {
                    $expiryDate = date('Y-m-d H:i:s', strtotime('+1 year'));
                }
                
                // Update user subscription
                updateUserSubscription($currentUser, $plan, $expiryDate);
                
                // Save subscription record
                $conn = getConnection();
                $stmt = $conn->prepare("INSERT INTO subscriptions (username, plan_type, amount, payment_method, payment_reference, expiry_date, status) VALUES (?, ?, ?, 'palmpesa', ?, ?, 'completed')");
                $stmt->bind_param("ssdss", $currentUser, $plan, $amount, $reference, $expiryDate);
                $stmt->execute();
                $stmt->close();
                
                // Update payment status to completed
                updatePaymentStatus($reference, 'completed');
                
                // Log activity
                logActivity($currentUser, 'subscribe', "Subscribed to $plan plan via Palmpesa");
                
                $success = true;
                setFlash('Subscription successful! Welcome to Pro!', 'success');
                redirect('index.php?page=homepage');
                exit();
            } else {
                // Payment is pending - inform user to check phone
                setFlash('Payment initiated! Please check your phone for the payment prompt and confirm.', 'info');
                redirect('index.php?page=subscribe');
                exit();
            }
        } else {
            $error = 'Payment failed: ' . ($paymentResult['message'] ?? 'Unknown error');
            // Log failed payment
            logActivity($currentUser, 'subscribe_failed', "Failed subscription to $plan: " . ($paymentResult['message'] ?? 'Unknown error'));
        }
    }
}

$currentSubscription = getUserSubscription($currentUser);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Subscribe</title>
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
        .subscribe-page { max-width:900px; margin:30px auto; padding:0 20px; }
        .subscribe-container { background:#fff; border-radius:8px; padding:32px; box-shadow:0 2px 10px rgba(0,0,0,0.05); }
        .subscribe-header { text-align:center; margin-bottom:30px; }
        .subscribe-header .back-link { display:inline-block; color:#007185; text-decoration:none; font-weight:500; margin-bottom:12px; }
        .subscribe-header .back-link:hover { text-decoration:underline; }
        .subscribe-header h1 { font-weight:400; font-size:28px; }
        .subscribe-header h1 i { color:#ff9900; }
        .subscribe-header p { color:#666; }
        .subscribe-plans { display:grid; grid-template-columns:1fr 1fr 1fr; gap:24px; margin-bottom:30px; }
        .plan-card { border:1px solid #e7e9ec; border-radius:8px; padding:24px; text-align:center; cursor:pointer; transition:0.2s; position:relative; }
        .plan-card:hover { border-color:#ff9900; box-shadow:0 2px 8px rgba(255,153,0,0.1); }
        .plan-card.selected { border-color:#ff9900; background:#fff9f0; }
        .plan-card.popular { border-color:#ff9900; }
        .popular-badge { background:#ff9900; color:#131a22; padding:2px 16px; border-radius:20px; font-size:12px; font-weight:600; position:absolute; top:-10px; left:50%; transform:translateX(-50%); }
        .plan-card h2 { font-weight:500; font-size:20px; }
        .plan-card .price { font-size:32px; font-weight:700; color:#131a22; margin:8px 0 4px; }
        .plan-card .price-note { color:#666; font-size:14px; }
        .plan-features { list-style:none; padding:0; text-align:left; margin:16px 0; }
        .plan-features li { padding:4px 0; font-size:14px; color:#555; }
        .plan-features li i { color:#28a745; margin-right:8px; }
        .plan-card input[type="radio"] { display:none; }
        .payment-section { border-top:1px solid #e7e9ec; padding-top:24px; }
        .payment-section h3 { font-weight:400; font-size:18px; margin-bottom:16px; }
        .payment-section h3 i { color:#ff9900; margin-right:8px; }
        .form-group { margin-bottom:16px; }
        .form-group label { display:block; font-weight:500; font-size:14px; margin-bottom:4px; }
        .input-with-icon { display:flex; align-items:center; border:1px solid #d5d9dd; border-radius:4px; background:#fff; }
        .input-with-icon i { padding:0 12px; color:#888; }
        .input-with-icon input, .input-with-icon select { border:none; padding:10px 0; font-size:14px; width:100%; outline:none; background:transparent; }
        .input-with-icon input:focus, .input-with-icon select:focus { border-color:#ff9900; box-shadow:0 0 0 3px rgba(255,153,0,0.2); }
        .form-group small { color:#666; font-size:13px; display:block; margin-top:4px; }
        .btn-primary { background:#ff9900; color:#131a22; padding:12px 28px; border:none; border-radius:4px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:8px; transition:0.2s; width:100%; justify-content:center; font-size:16px; }
        .btn-primary:hover { background:#e68a00; }
        .btn-primary:disabled { opacity:0.5; cursor:not-allowed; }
        .secure-badge { text-align:center; margin-top:20px; color:#666; font-size:14px; }
        .secure-badge i { color:#28a745; margin-right:8px; }
        .flash-message { padding:12px 16px; border-radius:4px; margin-bottom:16px; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .flash-info { background:#d1ecf1; color:#0c5460; border:1px solid #bee5eb; }
        .current-subscription { background:#f7f8fa; padding:12px 16px; border-radius:4px; margin-bottom:16px; }
        .current-subscription .badge { display:inline-block; padding:2px 12px; border-radius:12px; font-size:12px; font-weight:600; }
        .current-subscription .badge.active { background:#28a745; color:#fff; }
        .current-subscription .badge.inactive { background:#dc3545; color:#fff; }
        .payment-methods { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:16px; }
        .payment-method { display:flex; align-items:center; gap:8px; padding:8px 16px; border:1px solid #d5d9dd; border-radius:4px; cursor:pointer; transition:0.2s; }
        .payment-method:hover { border-color:#ff9900; }
        .payment-method.selected { border-color:#ff9900; background:#fff9f0; }
        .payment-method img { height:24px; width:auto; }
        .payment-method input[type="radio"] { display:none; }
        @media(max-width:768px){ .subscribe-plans { grid-template-columns:1fr; } }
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

    <div class="subscribe-page">
        <div class="subscribe-container">
            <div class="subscribe-header">
                <h1><i class="fas fa-crown"></i> Subscribe to neverAlone Pro</h1>
                <p>Unlock premium features and start selling your products today</p>
            </div>

            <?php if ($error): ?>
                <div class="flash-message flash-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php displayFlash(); ?>

            <?php if ($currentSubscription && $currentSubscription['is_active']): ?>
                <div class="current-subscription">
                    <strong>Current Plan:</strong> 
                    <span class="badge active"><?php echo ucfirst($currentSubscription['plan']); ?></span>
                    <span style="margin-left:12px;color:#666;">Expires: <?php echo date('M d, Y', strtotime($currentSubscription['expiry'])); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?page=subscribe">
                <div class="subscribe-plans">
                    <div class="plan-card <?php echo (!isset($_POST['plan']) || $_POST['plan'] === 'daily') ? 'selected' : ''; ?>" onclick="selectPlan('daily')">
                        <input type="radio" name="plan" value="daily" id="plan_daily" <?php echo (!isset($_POST['plan']) || $_POST['plan'] === 'daily') ? 'checked' : ''; ?>>
                        <h2>24 Hours</h2>
                        <p class="price">2,000 Tsh</p>
                        <p class="price-note">24 hours access</p>
                        <ul class="plan-features">
                            <li><i class="fas fa-check"></i> Post unlimited products</li>
                            <li><i class="fas fa-check"></i> Premium support</li>
                            <li><i class="fas fa-check"></i> Analytics dashboard</li>
                        </ul>
                    </div>
                    <div class="plan-card <?php echo (isset($_POST['plan']) && $_POST['plan'] === 'monthly') ? 'selected' : ''; ?>" onclick="selectPlan('monthly')">
                        <input type="radio" name="plan" value="monthly" id="plan_monthly" <?php echo (isset($_POST['plan']) && $_POST['plan'] === 'monthly') ? 'checked' : ''; ?>>
                        <h2>Monthly</h2>
                        <p class="price">20,000 Tsh</p>
                        <p class="price-note">per month</p>
                        <ul class="plan-features">
                            <li><i class="fas fa-check"></i> Post 2+ products</li>
                            <li><i class="fas fa-check"></i> Premium support</li>
                            <li><i class="fas fa-check"></i> Analytics dashboard</li>
                        </ul>
                    </div>
                    <div class="plan-card popular <?php echo (isset($_POST['plan']) && $_POST['plan'] === 'yearly') ? 'selected' : ''; ?>" onclick="selectPlan('yearly')">
                        <span class="popular-badge">Best Value</span>
                        <input type="radio" name="plan" value="yearly" id="plan_yearly" <?php echo (isset($_POST['plan']) && $_POST['plan'] === 'yearly') ? 'checked' : ''; ?>>
                        <h2>Yearly</h2>
                        <p class="price">100,000 Tsh</p>
                        <p class="price-note">per year (2 months free)</p>
                        <ul class="plan-features">
                            <li><i class="fas fa-check"></i> Everything in Monthly</li>
                            <li><i class="fas fa-check"></i> 2 months free</li>
                            <li><i class="fas fa-check"></i> Featured listings</li>
                            <li><i class="fas fa-check"></i> Priority support</li>
                        </ul>
                    </div>
                </div>

                <div class="payment-section">
                    <h3><i class="fas fa-mobile-alt"></i> Payment Details</h3>
                    
                    <!-- Payment Methods -->
                    <div class="payment-methods">
                        <label class="payment-method selected">
                            <input type="radio" name="payment_method" value="palmpesa" checked>
                            <i class="fas fa-phone"></i> Palmpesa
                        </label>
                        <span style="color:#888;font-size:13px;display:flex;align-items:center;">Payments are processed securely via Palmpesa</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <div class="input-with-icon">
                            <i class="fas fa-phone"></i>
                            <input type="tel" id="phone" name="phone" placeholder="0712345678" 
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                        </div>
                        <small>Enter your mobile money number (Airtel Money, M-Pesa, Tigo Pesa, Halopesa)</small>
                    </div>
                    
                    <button type="submit" name="subscribe" class="btn-primary">
                        <i class="fas fa-lock"></i> Pay Now via Palmpesa
                    </button>
                    
                    <div style="margin-top:12px;text-align:center;font-size:13px;color:#888;">
                        <i class="fas fa-info-circle"></i> You will receive a payment prompt on your phone. Confirm to complete payment.
                    </div>
                </div>
            </form>

            <div class="secure-badge">
                <i class="fas fa-shield-alt"></i>
                <span>Secure payment via Palmpesa | Bank: CRDB Account: 0152779295100</span>
            </div>
        </div>
    </div>

    <script>
        function selectPlan(plan) {
            document.getElementById('plan_' + plan).checked = true;
            
            // Update visual selection
            document.querySelectorAll('.plan-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.querySelector('.plan-card:has(input[value="' + plan + '"])')?.classList.add('selected');
        }
        
        // Payment method selection
        document.querySelectorAll('.payment-method').forEach(el => {
            el.addEventListener('click', function() {
                document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
                this.classList.add('selected');
                this.querySelector('input[type="radio"]').checked = true;
            });
        });
    </script>
</body>
</html>