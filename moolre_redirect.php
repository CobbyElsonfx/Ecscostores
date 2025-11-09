<?php
/**
 * Moolre Payment Redirect
 * Generates a payment link and redirects to Moolre's hosted payment page
 * Works exactly like Paystack redirect
 */

// Ensure no output before session_start
if (ob_get_level()) { 
    ob_end_clean(); 
}
ob_start();
session_start();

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

// Convert to GHS
$amountGHS = $amountKobo / 100;

// Apply minimum amount checks ONLY for user topups (not for registration, bundle, etc.)
if ($paymentType === 'topup') {
    // Check minimum amount (1.00 GHS) for topups
    if ($amountKobo < 100) {
        http_response_code(400);
        echo 'Minimum top-up amount is 1.00 GHS';
        exit;
    }
    
    // Check admin-configured minimum topup amount
    $minimumTopupManager = new MinimumTopupManager($conn);
    $validation = $minimumTopupManager->validateTopupAmount($amountGHS);
    if (!$validation['valid']) {
        http_response_code(400);
        echo $validation['message'];
        exit;
    }
}

// For topup payments, create the orders_payments record BEFORE redirecting
// This ensures the callback can find and process the payment
if ($paymentType === 'topup') {
    $userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
    
    if ($userId <= 0) {
        http_response_code(400);
        echo 'User session required for top-up';
        exit;
    }
    
    // Check if payment record already exists (prevent duplicates)
    $checkStmt = $conn->prepare("SELECT id, payment_status FROM orders_payments WHERE payment_reference = ? LIMIT 1");
    $checkStmt->bind_param("s", $reference);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    $existingPayment = $checkResult->fetch_assoc();
    $checkStmt->close();
    
    // If payment doesn't exist, create it with 'pending' status
    if (!$existingPayment) {
        $amountGHS = $amountKobo / 100;
        
        $insertStmt = $conn->prepare("INSERT INTO orders_payments (user_id, total_amount, payment_method, payment_status, payment_reference, created_at) VALUES (?, ?, 'moolre', 'pending', ?, NOW())");
        $insertStmt->bind_param("ids", $userId, $amountGHS, $reference);
        
        if (!$insertStmt->execute()) {
            error_log("Moolre redirect: Failed to create payment record: " . $insertStmt->error);
            $insertStmt->close();
            http_response_code(500);
            echo 'Failed to initialize payment record';
            exit;
        }
        $insertStmt->close();
        error_log("Moolre redirect: Created payment record for topup - Reference: $reference, User: $userId, Amount: $amountGHS");
    } else {
        // Payment record exists - check if already completed
        if ($existingPayment['payment_status'] === 'completed') {
            error_log("Moolre redirect: Payment $reference already completed - redirecting to success");
            header('Location: user_index.php?topup=success&amount=' . number_format($amountKobo / 100, 2));
            exit;
        }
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

