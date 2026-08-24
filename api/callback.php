<?php
// api/callback.php
require_once __DIR__ . "/../includes/functions.php";

// Accept JSON payload from PalmPesa
$payload = file_get_contents('php://input');
$data = json_decode($payload, true);

// Log the raw webhook for debugging
$conn = getConnection();
$logStmt = $conn->prepare("INSERT INTO activity_logs (username, action, details) VALUES ('SYSTEM', 'palmpesa_webhook', ?)");
$logDetails = "Received: " . $payload;
$logStmt->bind_param("s", $logDetails);
$logStmt->execute();
$logStmt->close();

if (!$data || !isset($data['transaction_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid payload']);
    exit();
}

$transactionId = $data['transaction_id'];
$status = strtolower($data['status'] ?? ''); // 'completed', 'failed', etc.

if ($status === 'completed' || $status === 'successful' || $status === 'success') {
    // 1. Update Payments table
    $stmt = $conn->prepare("UPDATE payments SET status = 'completed', updated_at = NOW() WHERE payment_reference = ? AND status = 'pending'");
    $stmt->bind_param("s", $transactionId);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        // Payment was pending and is now updated. Let's upgrade subscription.
        
        // Find the subscription linked to this payment
        $subStmt = $conn->prepare("SELECT username, plan_type FROM subscriptions WHERE payment_reference = ?");
        $subStmt->bind_param("s", $transactionId);
        $subStmt->execute();
        $subResult = $subStmt->get_result();
        
        if ($subResult->num_rows > 0) {
            $sub = $subResult->fetch_assoc();
            $username = $sub['username'];
            $plan = $sub['plan_type'];
            
            // Calculate new expiry date based on plan
            if ($plan === 'daily') {
                $expiryDate = date('Y-m-d H:i:s', strtotime('+24 hours'));
            } elseif ($plan === 'monthly') {
                $expiryDate = date('Y-m-d H:i:s', strtotime('+1 month'));
            } else {
                $expiryDate = date('Y-m-d H:i:s', strtotime('+1 year'));
            }
            
            // Update the subscriptions table
            $updateSub = $conn->prepare("UPDATE subscriptions SET status = 'completed', expiry_date = ?, updated_at = NOW() WHERE payment_reference = ?");
            $updateSub->bind_param("ss", $expiryDate, $transactionId);
            $updateSub->execute();
            
            // Upgrade the user in the users table
            $updateUser = $conn->prepare("UPDATE users SET subscription_plan = ?, subscription_expiry = ? WHERE username = ?");
            $updateUser->bind_param("sss", $plan, $expiryDate, $username);
            $updateUser->execute();
            
            // Log the successful upgrade
            logActivity($username, 'subscription_upgraded', "Subscription automatically upgraded to $plan via PalmPesa webhook");
        }
    }
} elseif ($status === 'failed' || $status === 'cancelled') {
    // Update Payments and Subscriptions to failed
    $stmt = $conn->prepare("UPDATE payments SET status = 'failed', updated_at = NOW() WHERE payment_reference = ?");
    $stmt->bind_param("s", $transactionId);
    $stmt->execute();
    
    $stmt2 = $conn->prepare("UPDATE subscriptions SET status = 'failed', updated_at = NOW() WHERE payment_reference = ?");
    $stmt2->bind_param("s", $transactionId);
    $stmt2->execute();
}

http_response_code(200);
echo json_encode(['success' => true, 'message' => 'Webhook processed successfully']);
?>
