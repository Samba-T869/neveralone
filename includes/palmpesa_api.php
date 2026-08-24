<?php
require_once __DIR__ . "/../config/palmpesa.php";

/**
 * Initiates a mobile payment via PalmPesa
 * 
 * @param array $data Contains name, email, phone, amount, transaction_id, address, postcode, buyer_uuid
 * @return array Response from PalmPesa API
 */
function initiatePalmPesaPayment($data) {
    $url = PALMPESA_BASE_URL . '/api/pay-via-mobile';
    
    // Add user_id to the payload
    $data['user_id'] = PALMPESA_USER_ID;
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . PALMPESA_API_TOKEN,
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    
    if ($err) {
        return ['success' => false, 'message' => 'cURL Error: ' . $err];
    }
    
    $responseData = json_decode($response, true);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        return ['success' => true, 'data' => $responseData];
    } else {
        return ['success' => false, 'message' => $responseData['message'] ?? 'Unknown API Error', 'data' => $responseData];
    }
}

/**
 * Checks the status of a specific order
 * 
 * @param string $transactionId The unique transaction ID
 * @return array Response from PalmPesa API
 */
function checkPalmPesaOrderStatus($transactionId) {
    $url = PALMPESA_BASE_URL . '/api/order-status';
    
    $data = [
        'user_id' => PALMPESA_USER_ID,
        'transaction_id' => $transactionId
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . PALMPESA_API_TOKEN,
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    
    if ($err) {
        return ['success' => false, 'message' => 'cURL Error: ' . $err];
    }
    
    $responseData = json_decode($response, true);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        return ['success' => true, 'data' => $responseData];
    } else {
        return ['success' => false, 'message' => $responseData['message'] ?? 'Unknown API Error'];
    }
}
?>
