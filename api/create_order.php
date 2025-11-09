<?php
// create_order.php
require_once '../config.php';
require_once '../config_api.php';
require_once __DIR__ . '/../app/classes/BalanceHistory.php';
require_once __DIR__ . '/../app/classes/ExternalAPIService.php';
require_once __DIR__ . '/../app/classes/ApiKeyManager.php';
require_once __DIR__ . '/../app/classes/CustomPricingManager.php';

use App\classes\BalanceHistory;

date_default_timezone_set('GMT');
header('Content-Type: application/json; charset=utf-8');

// Initialize API key manager and pricing manager
$apiKeyManager = new ApiKeyManager($conn);
$pricingManager = new CustomPricingManager($conn);

// ------------------ Helpers ------------------
function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function validatePhone($phone) {
    $p = preg_replace('/[^0-9+]/', '', (string)$phone);
    $digits = preg_replace('/\D/', '', $p);
    return (strlen($digits) >= 9 && strlen($digits) <= 13) ? $digits : false;
}

function parsePackageSizeGb($raw) {
    if ($raw === null) return 0.0;
    $s = trim((string)$raw);
    if ($s === '') return 0.0;
    // MB specified
    if (stripos($s, 'MB') !== false) {
        $num = floatval(preg_replace('/[^0-9.]/', '', $s));
        return ($num > 0) ? round($num / 1024, 4) : 0.0;
    }
    // GB specified or just numeric
    if (stripos($s, 'GB') !== false) {
        $num = floatval(preg_replace('/[^0-9.]/', '', $s));
        return ($num > 0) ? round($num, 4) : 0.0;
    }
    // plain numeric
    $num = floatval(preg_replace('/[^0-9.]/', '', $s));
    return ($num > 0) ? round($num, 4) : 0.0;
}

function formatBundleLabel($gb) {
    // Make "5GB" or "1.5GB" nicely
    if (floor($gb) == $gb) return intval($gb) . 'GB';
    $str = rtrim(rtrim(sprintf('%.2f', $gb), '0'), '.');
    return $str . 'GB';
}


function detectNetworkType($phoneNumber) {
    $phone = preg_replace('/[^0-9]/', '', $phoneNumber);
    $prefix = substr($phone, 0, 3);
    
    $networkPrefixes = [
        'mtn' => ['024', '025', '053', '054', '055', '059'],
        'telecel' => ['020', '050'],
        'airtel_tigo' => ['027', '057', '026', '056'],
        'big_time' => ['027', '057', '026', '056']
    ];
    
    foreach ($networkPrefixes as $network => $prefixes) {
        if (in_array($prefix, $prefixes)) {
            return $network;
        }
    }
    
    return null; // Return null if prefix not recognized
}

// Google Sheets integration removed - orders now go to database only

// ------------------ Accept input ------------------
$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) {
    // fallback to form-data
    $input = $_POST;
}

if (!is_array($input)) {
    respond(['status' => 'error', 'message' => 'Invalid JSON input'], 400);
}

// ===========================================
// API KEY AUTHENTICATION
// ===========================================

// Get API key from headers or request body
$apiKey = null;
$apiSecret = null;

// Check Authorization header (Bearer token format)
$headers = getallheaders();
if (isset($headers['Authorization'])) {
    $authHeader = $headers['Authorization'];
    if (preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
        $apiKey = $matches[1];
    }
}

// Check X-API-Key header
if (!$apiKey && isset($headers['X-API-Key'])) {
    $apiKey = $headers['X-API-Key'];
}

// Check request body for API key
if (!$apiKey) {
    $apiKey = $input['api_key'] ?? $input['apikey'] ?? null;
    $apiSecret = $input['api_secret'] ?? $input['apisecret'] ?? null;
}

if (!$apiKey) {
    respond(['status' => 'error', 'message' => 'API key required. Provide via Authorization header, X-API-Key header, or request body'], 401);
}

// Validate API key
$startTime = microtime(true);
$validation = $apiKeyManager->validateApiKey($apiKey, $apiSecret);
$responseTime = round((microtime(true) - $startTime) * 1000);

if (!$validation['valid']) {
    // Don't log failed authentication attempts with invalid API key IDs
    // This prevents foreign key constraint errors
    respond(['status' => 'error', 'message' => $validation['message']], 401);
}

// Check rate limit
$rateLimitCheck = $apiKeyManager->checkRateLimit($validation['key_data']['id'], 'create_order');
if (!$rateLimitCheck['allowed']) {
    respond(['status' => 'error', 'message' => $rateLimitCheck['message'], 'rate_limit' => $rateLimitCheck], 429);
}

// Extract user information from validation
$userId = $validation['user_id'];
$username = $validation['username'];
$userRole = $validation['role'];
$userBalance = $validation['balance'];

// Determine orders: bulk (orders array) or single (top-level beneficiary + package_size)
$incomingOrders = [];

if (isset($input['orders']) && is_array($input['orders'])) {
    // Bulk: each item may use different key names — accept aliases
    foreach ($input['orders'] as $idx => $item) {
        if (!is_array($item)) continue;
        $benefRaw = $item['beneficiary'] ?? $item['beneficiary_number'] ?? $item['phone'] ?? null;
        $sizeRaw  = $item['package_size'] ?? $item['bundle_size'] ?? $item['size'] ?? null;
        $incomingOrders[] = ['beneficiary_raw' => $benefRaw, 'size_raw' => $sizeRaw, 'index' => $idx];
    }
} else {
    // Single
    $benefRaw = $input['beneficiary'] ?? $input['beneficiary_number'] ?? $input['phone'] ?? null;
    $sizeRaw  = $input['package_size'] ?? $input['bundle_size'] ?? $input['size'] ?? null;
    $incomingOrders[] = ['beneficiary_raw' => $benefRaw, 'size_raw' => $sizeRaw, 'index' => 0];
}

// Validate & normalize incoming orders
$validOrders = [];
$failedOrders = [];

foreach ($incomingOrders as $i => $row) {
    $idx = $row['index'] ?? $i;
    $benefRaw = $row['beneficiary_raw'];
    $sizeRaw = $row['size_raw'];

    $phone = validatePhone($benefRaw);
    $sizeGb = parsePackageSizeGb($sizeRaw);

    if (!$phone) {
        $failedOrders[] = ['index' => $idx, 'reason' => 'Invalid beneficiary number', 'raw' => $benefRaw];
        continue;
    }
    if ($sizeGb <= 0) {
        $failedOrders[] = ['index' => $idx, 'reason' => 'Invalid package_size', 'raw' => $sizeRaw];
        continue;
    }

    // Use custom pricing manager to calculate cost
    $bundleLabel = formatBundleLabel($sizeGb);
    
    // Detect network type for pricing
    $networkType = detectNetworkType($phone);
    if ($networkType === null) {
        $failedOrders[] = ['index' => $idx, 'reason' => 'Unrecognized network prefix for phone number ' . $phone, 'raw' => $benefRaw];
        continue;
    }
    
    $pricingResult = $pricingManager->calculatePrice($bundleLabel, $networkType, $userRole);
    $cost = $pricingResult['price'];
    
    // Check if custom pricing was found
    if ($cost === null) {
        $failedOrders[] = ['index' => $idx, 'reason' => 'No custom pricing set for ' . $bundleLabel . ' on ' . $networkType . ' network', 'raw' => $sizeRaw];
        continue;
    }

    $validOrders[] = [
        'index' => $idx,
        'beneficiary' => $phone,
        'size_gb' => $sizeGb,
        'bundle_label' => $bundleLabel,
        'cost' => $cost,
        'network_type' => $networkType
    ];
}

// If no valid orders, return error with details
if (count($validOrders) === 0) {
    respond(['status' => 'error', 'message' => 'No valid orders found', 'failed' => $failedOrders], 400);
}

// ------------------ User Information (Already Authenticated) ------------------
$agentId = $userId;
$role = $userRole;

// Total cost calculation
$totalCost = 0.0;
foreach ($validOrders as $v) $totalCost += $v['cost'];
$totalCost = round($totalCost, 2);

// ------------------ Transaction: ensure balance & insert ------------------
$conn->begin_transaction();

$stmt = $conn->prepare("SELECT balance FROM agents WHERE id = ? FOR UPDATE");
if (!$stmt) {
    $conn->rollback();
    respond(['status' => 'error', 'message' => 'DB prepare failed (lock balance)'], 500);
}
$stmt->bind_param("i", $agentId);
$stmt->execute();
$br = $stmt->get_result()->fetch_assoc();
$stmt->close();

$currentBalance = floatval($br['balance']);
if ($currentBalance < $totalCost) {
    $conn->rollback();
    respond(['status' => 'error', 'message' => 'Insufficient balance', 'required' => $totalCost, 'current_balance' => $currentBalance], 402);
}

$newBalance = round($currentBalance - $totalCost, 2);

// Update balance
$stmt = $conn->prepare("UPDATE agents SET balance = ? WHERE id = ?");
if (!$stmt) {
    $conn->rollback();
    respond(['status' => 'error', 'message' => 'DB prepare failed (update balance)'], 500);
}
$stmt->bind_param("di", $newBalance, $agentId);
$ok = $stmt->execute();
$stmt->close();
if (!$ok) {
    $conn->rollback();
    respond(['status' => 'error', 'message' => 'Failed to update balance'], 500);
}

// Insert one orders_payments record for total bulk
$stmt = $conn->prepare("INSERT INTO orders_payments (user_id, total_amount) VALUES (?, ?)");
if (!$stmt) {
    $conn->rollback();
    respond(['status' => 'error', 'message' => 'DB prepare failed (orders_payments insert)'], 500);
}
$stmt->bind_param("id", $agentId, $totalCost);
$ok = $stmt->execute();
$stmt->close();
if (!$ok) {
    $conn->rollback();
    respond(['status' => 'error', 'message' => 'Failed to insert orders_payments'], 500);
}

// Insert orders with network type detection
$insertStmt = $conn->prepare("INSERT INTO agent_orders (agent_id, package_size, amount, beneficiary_number, network_type, order_source, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
if (!$insertStmt) {
    $conn->rollback();
    respond(['status' => 'error', 'message' => 'DB prepare failed (agent_orders insert)'], 500);
}

$orderIds = [];
$apiResults = [];

foreach ($validOrders as $v) {
    $pkg = $v['bundle_label'];
    $amt = $v['cost'];
    $bn = $v['beneficiary'];
    $networkType = $v['network_type'];
    
    // Set status: 'delivered' for airtel_tigo, 'pending' for others
    $orderStatus = ($networkType === 'airtel_tigo') ? 'delivered' : 'pending';
    
    $orderSource = 'api';
    $insertStmt->bind_param("issssss", $agentId, $pkg, $amt, $bn, $networkType, $orderSource, $orderStatus);
    if (!$insertStmt->execute()) {
        $insertStmt->close();
        $conn->rollback();
        respond(['status' => 'error', 'message' => 'Failed inserting order for ' . $bn], 500);
    }
    $orderId = $conn->insert_id;
    $orderIds[] = $orderId;

    // Log per-order item balance change
    BalanceHistory::log($conn, $agentId, -1 * $amt, 'order', $orderId, $bn);
    
    // Process with external API if needed
    if (shouldUseExternalAPI($networkType)) {
        $apiService = new ExternalAPIService($networkType);
        $capacity = $apiService->convertPackageSize($pkg);
        $cleanPhone = $apiService->validatePhoneNumber($bn);
        
        // Call external API with internal network code and order ID for tracking
        $apiResponse = $apiService->purchaseData($cleanPhone, $networkType, $capacity, 'wallet', $orderId);
        
        if ($apiResponse['success']) {
            // Get the external API's transaction reference
            // ExternalAPIService wraps the response in data.data structure
            $externalApiReference = $apiResponse['data']['data']['transactionReference'] ?? null;
            
            // Get the data website's purchase ID (this is the order ID from data website)
            $purchaseId = $apiResponse['data']['data']['purchaseId'] ?? null;
            
            // Use the purchase ID directly as the transaction ID
            $dataWebsiteTransactionId = $purchaseId ? (string)$purchaseId : null;
            
            // Update order with both transaction IDs
            $api_response_data = json_encode($apiResponse['data']);
            $updateStmt = $conn->prepare("UPDATE agent_orders SET external_transaction_id = ?, external_reference = ?, api_response_data = ?, status_updated_at = NOW() WHERE id = ?");
            $updateStmt->bind_param("sssi", $dataWebsiteTransactionId, $externalApiReference, $api_response_data, $orderId);
            $updateStmt->execute();
            $updateStmt->close();
            
            // Determine status based on network type (airtel_tigo is delivered, others are pending)
            $currentStatus = ($networkType === 'airtel_tigo') ? 'delivered' : 'pending';
            $statusMessage = ($networkType === 'airtel_tigo') ? 'Order delivered successfully' : 'Order submitted to external API successfully, awaiting delivery confirmation';
            
            // Log API submission (status remains as set)
            $history_stmt = $conn->prepare("INSERT INTO order_status_history (order_id, old_status, new_status, change_reason, changed_by, external_data) VALUES (?, ?, ?, 'Order submitted to external API successfully', 'system', ?)");
            $history_stmt->bind_param("isss", $orderId, $currentStatus, $currentStatus, $api_response_data);
            $history_stmt->execute();
            $history_stmt->close();
            
            $apiResults[] = [
                'order_id' => $orderId,
                'beneficiary' => $bn,
                'status' => $currentStatus,
                'transaction_reference' => $dataWebsiteTransactionId,
                'message' => $statusMessage
            ];
        } else {
            // Update order status to failed
            $api_response_data = json_encode(['error' => $apiResponse['error']]);
            $updateStmt = $conn->prepare("UPDATE agent_orders SET status = 'failed', api_response_data = ?, status_updated_at = NOW() WHERE id = ?");
            $updateStmt->bind_param("si", $api_response_data, $orderId);
            $updateStmt->execute();
            $updateStmt->close();
            
            // Log failure
            $history_stmt = $conn->prepare("INSERT INTO order_status_history (order_id, old_status, new_status, change_reason, changed_by, external_data) VALUES (?, 'pending', 'failed', 'API call failed', 'system', ?)");
            $history_stmt->bind_param("is", $orderId, $api_response_data);
            $history_stmt->execute();
            $history_stmt->close();
            
            $apiResults[] = [
                'order_id' => $orderId,
                'beneficiary' => $bn,
                'status' => 'failed',
                'error' => $apiResponse['error']
            ];
        }
    } else {
        // MTN orders are handled locally
        $apiResults[] = [
            'order_id' => $orderId,
            'beneficiary' => $bn,
            'status' => 'local',
            'message' => 'MTN order processed locally'
        ];
    }
}
$insertStmt->close();

$conn->commit();

// ------------------ Build response ------------------
$response = [
    'status' => count($failedOrders) ? 'partial' : 'success',
    'processed' => count($validOrders),
    'failed' => count($failedOrders),
    'errors' => $failedOrders,
    'total_cost' => $totalCost,
    'new_balance' => $newBalance,
    'order_ids' => $orderIds,
    'api_results' => $apiResults,
    'message' => 'Orders successfully saved to database and processed',
    'rate_limit' => $rateLimitCheck
];

// Log successful API usage
$totalResponseTime = round((microtime(true) - $startTime) * 1000);
$apiKeyManager->logApiUsage($validation['key_data']['id'], $userId, 'create_order', 
    $_SERVER['REQUEST_METHOD'], $_SERVER['REMOTE_ADDR'] ?? 'unknown', 
    $_SERVER['HTTP_USER_AGENT'] ?? '', $input, 201, $totalResponseTime);

respond($response, 201);
