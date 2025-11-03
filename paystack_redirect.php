<?php
require_once 'config.php';
require_once 'config_paystack.php';
require_once 'app/classes/MinimumTopupManager.php';

$reference = isset($_GET['ref']) ? trim($_GET['ref']) : '';
$amountKobo = isset($_GET['amount']) ? intval($_GET['amount']) : 0; // minor units (pesewas)
$email = isset($_GET['email']) ? trim($_GET['email']) : '';
$paymentType = isset($_GET['type']) ? trim($_GET['type']) : 'bundle'; // 'bundle' or 'topup'

// Basic validation
if ($reference === '' || $amountKobo <= 0 || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo 'Invalid payment initialization parameters';
    exit;
}

// Paystack requires a minimum amount in minor units (typically >= 100)
if ($amountKobo < 100) {
    http_response_code(400);
    echo 'Minimum payment amount is 1.00 GHS';
    exit;
}

// Check minimum top-up configuration (only for user topups, not public bundle purchases)
$amountGHS = $amountKobo / 100; // Convert to GHS

// Only apply minimum topup validation for user topups, not bundle purchases
if ($paymentType === 'topup') {
    $minimumTopupManager = new MinimumTopupManager($conn);
    $validation = $minimumTopupManager->validateTopupAmount($amountGHS);
    if (!$validation['valid']) {
        http_response_code(400);
        echo $validation['message'];
        exit;
    }
}

$callbackBase = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$callbackPath = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
$callbackUrl = $callbackBase . ($callbackPath ? $callbackPath : '') . '/paystack_callback.php';

$payload = [
    'email' => $email,
    'amount' => $amountKobo,
    'reference' => $reference,
    'currency' => 'GHS',
    'callback_url' => $callbackUrl
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $PAYSTACK_BASE_URL . '/transaction/initialize');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $PAYSTACK_SECRET_KEY,
    'Content-Type: application/json'
]);
$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($response === false) {
    $err = curl_error($ch);
    error_log('Paystack init error (first attempt): ' . $err);
    // Retry with relaxed SSL (DEV ONLY fallback)
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    $response = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
}
if ($response === false) {
    $err = curl_error($ch);
    curl_close($ch);
    error_log('Paystack init error (final): ' . $err);
    http_response_code(502);
    echo 'Payment service unavailable';
    exit;
}
$data = json_decode($response, true);
curl_close($ch);

if ($http !== 200 || !($data['status'] ?? false)) {
    error_log('Paystack init failed: ' . $response);
    http_response_code(502);
    echo 'Failed to initialize payment';
    exit;
}

$authUrl = $data['data']['authorization_url'] ?? '';
if (!$authUrl) {
    http_response_code(502);
    echo 'Invalid payment response';
    exit;
}

header('Location: ' . $authUrl);
exit;




