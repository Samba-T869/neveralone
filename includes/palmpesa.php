<?php
// includes/palmpesa.php
// Palmpesa API integration

function processPalmpesaPayment($phone, $amount, $reference, $description = 'Payment') {
    // This is a simulated integration. Replace with actual Palmpesa API endpoints.
    
    // In production, you would call the Palmpesa API here:
    // 1. Authenticate with Palmpesa
    // 2. Initiate payment request
    // 3. Return transaction status
    
    // For now, we'll simulate a successful payment
    // This should be replaced with actual API calls
    
    // Validate phone number (Tanzania format)
    if (!preg_match('/^(0|255)[0-9]{9}$/', $phone)) {
        return [
            'success' => false,
            'message' => 'Invalid phone number format. Use 0712345678 or 255712345678'
        ];
    }
    
    // Simulate API call
    $ch = curl_init();
    $apiUrl = 'https://api.palmpesa.com/v1/payment'; // Replace with actual URL
    
    $payload = [
        'phone' => $phone,
        'amount' => $amount,
        'reference' => $reference,
        'description' => $description,
        'callback_url' => 'https://yourdomain.com/payment_callback.php'
    ];
    
    // For simulation, we'll consider it successful
    // In production, uncomment and use actual API
    
    /*
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer YOUR_API_KEY'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $data = json_decode($response, true);
        if ($data['status'] === 'success') {
            return [
                'success' => true,
                'transaction_id' => $data['transaction_id'],
                'message' => 'Payment initiated successfully'
            ];
        }
    }
    */
    
    // Simulate successful payment (for demo purposes)
    // In production, this would be removed
    return [
        'success' => true,
        'transaction_id' => 'PALM' . time() . rand(1000, 9999),
        'message' => 'Payment initiated successfully'
    ];
}

function verifyPalmpesaPayment($reference) {
    // Verify payment status with Palmpesa
    // In production, call Palmpesa API to check payment status
    
    $ch = curl_init();
    $apiUrl = 'https://api.palmpesa.com/v1/payment/verify/' . $reference;
    
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer YOUR_API_KEY'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $data = json_decode($response, true);
        return [
            'success' => true,
            'status' => $data['status'] ?? 'completed',
            'data' => $data
        ];
    }
    
    return [
        'success' => false,
        'message' => 'Verification failed'
    ];
}

// Payment callback handler
function handlePalmpesaCallback($callbackData) {
    // Process callback from Palmpesa
    $reference = $callbackData['reference'] ?? '';
    $status = $callbackData['status'] ?? '';
    
    if (empty($reference) || empty($status)) {
        return false;
    }
    
    // Update payment status
    updatePaymentStatus($reference, $status);
    
    // If payment is completed, activate subscription
    if ($status === 'completed') {
        // Get payment details
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT username, amount FROM payments WHERE payment_reference = ?");
        $stmt->bind_param("s", $reference);
        $stmt->execute();
        $result = $stmt->get_result();
        $payment = $result->fetch_assoc();
        $stmt->close();
        $conn->close();
        
        if ($payment) {
            // Determine plan based on amount
            $plan = ($payment['amount'] >= 100000) ? 'yearly' : 'monthly';
            $expiryDate = ($plan === 'monthly') 
                ? date('Y-m-d H:i:s', strtotime('+1 month'))
                : date('Y-m-d H:i:s', strtotime('+1 year'));
            
            updateUserSubscription($payment['username'], $plan, $expiryDate);
        }
    }
    
    return true;
}
?>