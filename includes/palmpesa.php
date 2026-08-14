<?php
// includes/palmpesa.php
// Palmpesa API integration for Tanzania mobile money payments

function processPalmpesaPayment($phone, $amount, $reference, $description = 'Payment') {
    // Palmpesa API Configuration
    $apiUrl = 'https://api.palmpesa.com/v1/payment'; // Replace with actual Palmpesa API URL
    $apiKey = 'YOUR_PALMPESA_API_KEY'; // Replace with actual API key
    $apiSecret = 'YOUR_PALMPESA_API_SECRET'; // Replace with actual API secret
    
    // CRDB Bank Account details (for tracking)
    $bankAccount = '0152779295100';
    $bankName = 'CRDB Bank';
    
    // Validate phone number (Tanzania format)
    // Format: 0712345678 or 255712345678
    if (!preg_match('/^(0|255)[0-9]{9}$/', $phone)) {
        return [
            'success' => false,
            'message' => 'Invalid phone number format. Use 0712345678 or 255712345678'
        ];
    }
    
    // Normalize phone number to international format
    if (substr($phone, 0, 1) === '0') {
        $phone = '255' . substr($phone, 1);
    }
    
    // Prepare payment payload
    $payload = [
        'phone' => $phone,
        'amount' => $amount,
        'reference' => $reference,
        'description' => $description,
        'callback_url' => 'https://yourdomain.com/payment_callback.php', // Replace with your callback URL
        'bank_account' => $bankAccount,
        'bank_name' => $bankName
    ];
    
    // Initialize cURL
    $ch = curl_init();
    
    // Set cURL options
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
        'X-API-Secret: ' . $apiSecret
    ]);
    
    // Execute cURL request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    // Log the payment attempt
    logPaymentAttempt($phone, $amount, $reference, $description, $response, $httpCode);
    
    // Handle response
    if ($httpCode === 200 || $httpCode === 201) {
        $data = json_decode($response, true);
        
        if ($data && isset($data['status']) && $data['status'] === 'success') {
            return [
                'success' => true,
                'transaction_id' => $data['transaction_id'] ?? $reference,
                'message' => 'Payment initiated successfully. Please check your phone for the payment prompt.',
                'status' => $data['status'] ?? 'pending'
            ];
        } elseif ($data && isset($data['status']) && $data['status'] === 'pending') {
            return [
                'success' => true,
                'transaction_id' => $data['transaction_id'] ?? $reference,
                'message' => 'Payment is being processed. You will receive a confirmation shortly.',
                'status' => 'pending'
            ];
        } else {
            $errorMsg = $data['message'] ?? 'Payment initiation failed. Please try again.';
            return [
                'success' => false,
                'message' => $errorMsg
            ];
        }
    } elseif ($error) {
        return [
            'success' => false,
            'message' => 'Connection error: ' . $error
        ];
    } else {
        return [
            'success' => false,
            'message' => 'Payment service is currently unavailable. Please try again later.'
        ];
    }
}

function verifyPalmpesaPayment($reference) {
    // Verify payment status with Palmpesa
    $apiUrl = 'https://api.palmpesa.com/v1/payment/verify/' . $reference;
    $apiKey = 'YOUR_PALMPESA_API_KEY'; // Replace with actual API key
    $apiSecret = 'YOUR_PALMPESA_API_SECRET'; // Replace with actual API secret
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'X-API-Secret: ' . $apiSecret
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $data = json_decode($response, true);
        return [
            'success' => true,
            'status' => $data['status'] ?? 'pending',
            'data' => $data
        ];
    }
    
    return [
        'success' => false,
        'message' => 'Verification failed'
    ];
}

function handlePalmpesaCallback($callbackData) {
    // Process callback from Palmpesa
    $reference = $callbackData['reference'] ?? '';
    $status = $callbackData['status'] ?? '';
    $transactionId = $callbackData['transaction_id'] ?? '';
    $amount = $callbackData['amount'] ?? 0;
    
    if (empty($reference) || empty($status)) {
        return false;
    }
    
    // Update payment status
    $conn = getConnection();
    
    // Check if payment exists
    $checkStmt = $conn->prepare("SELECT id, username, amount FROM payments WHERE payment_reference = ?");
    $checkStmt->bind_param("s", $reference);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    $payment = $result->fetch_assoc();
    $checkStmt->close();
    
    if (!$payment) {
        $conn->close();
        return false;
    }
    
    // Update payment status
    $updateStmt = $conn->prepare("UPDATE payments SET status = ?, transaction_data = JSON_SET(COALESCE(transaction_data, '{}'), '$.transaction_id', ?, '$.callback_data', ?) WHERE payment_reference = ?");
    $callbackDataJson = json_encode($callbackData);
    $updateStmt->bind_param("ssss", $status, $transactionId, $callbackDataJson, $reference);
    $updateStmt->execute();
    $updateStmt->close();
    
    // If payment is completed, activate subscription
    if ($status === 'completed') {
        $username = $payment['username'];
        $amountPaid = $payment['amount'];
        
        // Determine plan based on amount
        if ($amountPaid >= 100000) {
            $plan = 'yearly';
            $expiryDate = date('Y-m-d H:i:s', strtotime('+1 year'));
        } elseif ($amountPaid >= 20000) {
            $plan = 'monthly';
            $expiryDate = date('Y-m-d H:i:s', strtotime('+1 month'));
        } elseif ($amountPaid >= 2000) {
            $plan = 'daily';
            $expiryDate = date('Y-m-d H:i:s', strtotime('+24 hours'));
        } else {
            $plan = 'free';
            $expiryDate = null;
        }
        
        if ($plan !== 'free') {
            // Update user subscription
            $updateUserStmt = $conn->prepare("UPDATE users SET subscription_plan = ?, subscription_expiry = ? WHERE username = ?");
            $updateUserStmt->bind_param("sss", $plan, $expiryDate, $username);
            $updateUserStmt->execute();
            $updateUserStmt->close();
            
            // Save subscription record
            $subStmt = $conn->prepare("INSERT INTO subscriptions (username, plan_type, amount, payment_method, payment_reference, expiry_date, status) VALUES (?, ?, ?, 'palmpesa', ?, ?, 'completed')");
            $subStmt->bind_param("ssdss", $username, $plan, $amountPaid, $reference, $expiryDate);
            $subStmt->execute();
            $subStmt->close();
            
            // Log activity
            logActivity($username, 'payment_completed', "Payment of $amountPaid Tsh completed. Plan: $plan");
        }
    }
    
    $conn->close();
    return true;
}

function logPaymentAttempt($phone, $amount, $reference, $description, $response, $httpCode) {
    $conn = getConnection();
    $logStmt = $conn->prepare("INSERT INTO activity_logs (username, action, details, ip_address) VALUES ('system', 'payment_attempt', ?, ?)");
    $details = "Phone: $phone, Amount: $amount, Reference: $reference, Description: $description, HTTP Code: $httpCode, Response: " . substr($response, 0, 500);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $logStmt->bind_param("ss", $details, $ip);
    $logStmt->execute();
    $logStmt->close();
    $conn->close();
}