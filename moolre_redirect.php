<?php
/**
 * Moolre Payment Redirect
 * Generates a payment link and redirects to Moolre's hosted payment page
 * Works exactly like Paystack redirect
 */

require_once 'config.php';
require_once 'config_moolre.php';
require_once 'app/classes/MinimumTopupManager.php';

$reference = isset($_GET['ref']) ? trim($_GET['ref']) : '';
$amountKobo = isset($_GET['amount']) ? intval($_GET['amount']) : 0;
$email = isset($_GET['email']) ? trim($_GET['email']) : '';
$phone = isset($_GET['phone']) ? trim($_GET['phone']) : '';
$paymentType = isset($_GET['type']) ? trim($_GET['type']) : 'bundle';

// Basic validation
if ($reference === '' || $amountKobo <= 0) {
    http_response_code(400);
    echo 'Invalid payment initialization parameters';
    exit;
}

// Minimum amount check
if ($amountKobo < 100) {
    http_response_code(400);
    echo 'Minimum payment amount is 1.00 GHS';
    exit;
}

// Convert to GHS
$amountGHS = $amountKobo / 100;

// Only apply minimum topup validation for user topups
if ($paymentType === 'topup') {
    $minimumTopupManager = new MinimumTopupManager($conn);
    $validation = $minimumTopupManager->validateTopupAmount($amountGHS);
    if (!$validation['valid']) {
        http_response_code(400);
        echo $validation['message'];
        exit;
    }
}

// Get Moolre configuration
$moolreConfig = getMoolreConfig();
if (empty($moolreConfig['username']) || empty($moolreConfig['public_key']) || empty($moolreConfig['account_number'])) {
    http_response_code(502);
    echo 'Moolre payment gateway not configured';
    exit;
}

// Build callback URLs
$callbackBase = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$callbackPath = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
$callbackUrl = $callbackBase . ($callbackPath ? $callbackPath : '') . '/moolre_callback.php';
// Include reference and email in redirect URL so callback can identify the transaction and user
$redirectParams = ['ref' => $reference];
if (!empty($email)) {
    $redirectParams['email'] = $email;
}
if ($paymentType === 'topup' && isset($_SESSION['user_id'])) {
    $redirectParams['user_id'] = $_SESSION['user_id'];
}
$redirectUrl = $callbackBase . ($callbackPath ? $callbackPath : '') . '/moolre_callback.php?' . http_build_query($redirectParams);

// Use email or generate from reference
$customerEmail = !empty($email) ? $email : 'payment+' . $reference . '@alpha.com';

// Prepare payment link request according to Moolre documentation
$payload = [
    'type' => 1,
    'amount' => number_format($amountGHS, 2, '.', ''),
    'currency' => 'GHS',
    'email' => $customerEmail,
    'reusable' => false,
    'externalref' => $reference,
    'callback' => $callbackUrl,
    'redirect' => $redirectUrl,
    'accountnumber' => $moolreConfig['account_number']
];

// Add metadata for topups to help identify user in callback
if ($paymentType === 'topup' && !empty($email)) {
    $payload['metadata'] = [
        'payment_type' => 'topup',
        'email' => $email,
        'reference' => $reference
    ];
    // Add user_id if available from session
    if (isset($_SESSION['user_id'])) {
        $payload['metadata']['user_id'] = $_SESSION['user_id'];
    }
}

// Add phone number if provided (Moolre may need this for payment initiation)
if (!empty($phone)) {
    // Format phone number: remove non-digits, ensure starts with 0
    $phoneClean = preg_replace('/[^0-9]/', '', $phone);
    if (substr($phoneClean, 0, 3) === '233' && strlen($phoneClean) == 12) {
        $phoneClean = '0' . substr($phoneClean, 3);
    }
    if (preg_match('/^0[0-9]{9}$/', $phoneClean)) {
        $payload['payer'] = $phoneClean;
    }
}

// Call Moolre Payment Link API
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $moolreConfig['base_url'] . '/embed/link');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'X-API-USER: ' . $moolreConfig['username'],
    'X-API-PUBKEY: ' . $moolreConfig['public_key']
]);

$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);

// Retry with relaxed SSL if first attempt fails (dev fallback)
if ($response === false) {
    $err = curl_error($ch);
    error_log('Moolre link generation error (first attempt): ' . $err);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    $response = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
}

if ($response === false) {
    $err = curl_error($ch);
    curl_close($ch);
    error_log('Moolre link generation error (final): ' . $err);
    http_response_code(502);
    echo 'Payment service unavailable';
    exit;
}

$data = json_decode($response, true);
curl_close($ch);

// Log the response for debugging
error_log('Moolre Payment Link Response: ' . json_encode($data));

if ($http !== 200 || !($data['status'] ?? false)) {
    error_log('Moolre link generation failed: ' . $response);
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

// Redirect to Moolre's hosted payment page (just like Paystack!)
header('Location: ' . $authUrl);
exit;

