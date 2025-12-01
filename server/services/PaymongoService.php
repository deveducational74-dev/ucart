<?php
class PaymongoService {
    private $secretKey;
    private $baseUrl = 'https://api.paymongo.com/v1';

    public function __construct() {
        $this->secretKey = 'sk_test_etBXiTxf3UyzHAZJ32irqMRV'; 
    }

public function createPaymentLink($amount, $description, $email) {
    // Create a debug log file
    $debugLog = __DIR__ . '/../../paymongo_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    
    file_put_contents($debugLog, "\n\n=== PAYMONGO DEBUG $timestamp ===\n", FILE_APPEND);
    file_put_contents($debugLog, "Email: $email, Amount: $amount, Desc: $description\n", FILE_APPEND);

    $baseUrl = 'http://localhost:8000/public/pages';
    $successUrl = $baseUrl . '/payment-result.php?status=success&email=' . urlencode($email) . '&amount=' . $amount;
    $failedUrl = $baseUrl . '/payment-result.php?status=failed&email=' . urlencode($email) . '&amount=' . $amount;

    $data = [
        'data' => [
            'attributes' => [
                'amount' => intval($amount * 100),
                'description' => $description,
                'remarks' => 'Payment for ' . $email,
                'redirect' => [
                    'success' => $successUrl,
                    'failed' => $failedUrl
                ]
            ]
        ]
    ];

    $payload = json_encode($data, JSON_UNESCAPED_SLASHES);

    // Prepare the API call
    $url = $this->baseUrl . '/links';
    $auth = base64_encode($this->secretKey . ':');
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Basic ' . $auth
        ],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    file_put_contents($debugLog, "HTTP Code: $httpCode\n", FILE_APPEND);
    file_put_contents($debugLog, "cURL Error: $curlError\n", FILE_APPEND);
    file_put_contents($debugLog, "Full Response:\n$response\n", FILE_APPEND);

    curl_close($ch);

    // Debug: Show the exact response structure
    file_put_contents($debugLog, "=== RESPONSE ANALYSIS ===\n", FILE_APPEND);
    
    if ($response) {
        $result = json_decode($response, true);
        file_put_contents($debugLog, "Parsed Response Structure:\n" . print_r($result, true) . "\n", FILE_APPEND);
        
        if ($httpCode === 200) {
            // Check different possible response structures
            if (isset($result['data']['attributes']['url'])) {
                $paymentUrl = $result['data']['attributes']['url'];
                file_put_contents($debugLog, "✅ SUCCESS - Found URL: $paymentUrl\n", FILE_APPEND);
                return [
                    'success' => true,
                    'payment_link' => $paymentUrl,
                    'paymongo_id' => $result['data']['id']
                ];
            } elseif (isset($result['data']['attributes']['checkout_url'])) {
                $paymentUrl = $result['data']['attributes']['checkout_url'];
                file_put_contents($debugLog, "✅ SUCCESS - Found checkout_url: $paymentUrl\n", FILE_APPEND);
                return [
                    'success' => true,
                    'payment_link' => $paymentUrl,
                    'paymongo_id' => $result['data']['id']
                ];
            } else {
                file_put_contents($debugLog, "❌ No URL found in response. Available keys:\n", FILE_APPEND);
                if (isset($result['data'])) {
                    file_put_contents($debugLog, "Data keys: " . print_r(array_keys($result['data']), true) . "\n", FILE_APPEND);
                    if (isset($result['data']['attributes'])) {
                        file_put_contents($debugLog, "Attribute keys: " . print_r(array_keys($result['data']['attributes']), true) . "\n", FILE_APPEND);
                    }
                }
            }
        }
    }

    file_put_contents($debugLog, "=== END DEBUG ===\n", FILE_APPEND);
    return ['success' => false, 'error' => 'HTTP ' . $httpCode . ' - No payment URL in response'];
}
}
?>