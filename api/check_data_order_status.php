<?php
/**
 * Simple script to check order status from data website
 * This can be run as a cron job or called manually
 */

require_once '../config.php';
require_once '../app/classes/DataIntegrationConfig.php';

use App\classes\DataIntegrationConfig;

// Create logs directory if it doesn't exist
if (!is_dir('../logs')) {
    mkdir('../logs', 0755, true);
}

// Log file path
$log_file = '../logs/cron.log';

// Simple logging function
function cronLog($message, $type = 'INFO') {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] [$type] $message\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    
    // Also output to console if running from command line
    if (php_sapi_name() === 'cli') {
        echo $log_entry;
    }
}

// Start logging
cronLog("=== CRON JOB STARTED ===");
cronLog("PHP Version: " . PHP_VERSION);
cronLog("Script Path: " . __FILE__);
cronLog("Server Time: " . date('Y-m-d H:i:s'));
cronLog("Timezone: " . date_default_timezone_get());

// Get configuration
$configManager = new DataIntegrationConfig($conn);

// Check if integration is enabled
if (!$configManager->isEnabled()) {
    cronLog("Data integration is disabled or not properly configured", 'WARNING');
    exit(0);
}

cronLog("Data integration is enabled", 'SUCCESS');

$DATA_WEBSITE_URL = $configManager->getDataWebsiteUrl();
$DATA_WEBSITE_API_KEY = $configManager->getApiKey();

cronLog("Data Website URL: " . $DATA_WEBSITE_URL);
cronLog("API Key: " . (empty($DATA_WEBSITE_API_KEY) ? 'Not set' : 'Set (' . strlen($DATA_WEBSITE_API_KEY) . ' chars)'));

// Debug: Check what orders exist in database
$debug_stmt = $conn->prepare("
    SELECT 
        (SELECT COUNT(*) FROM orders) as total_orders,
        (SELECT COUNT(*) FROM agent_orders) as total_agent_orders,
        (SELECT COUNT(CASE WHEN external_transaction_id IS NOT NULL AND external_transaction_id != '' THEN 1 END) FROM orders) as orders_with_external_id,
        (SELECT COUNT(CASE WHEN external_transaction_id IS NOT NULL AND external_transaction_id != '' THEN 1 END) FROM agent_orders) as agent_orders_with_external_id,
        (SELECT COUNT(CASE WHEN status IN ('pending', 'processing') THEN 1 END) FROM orders) as pending_processing_orders,
        (SELECT COUNT(CASE WHEN status IN ('pending', 'processing') THEN 1 END) FROM agent_orders) as pending_processing_agent_orders
");
$debug_stmt->execute();
$debug_result = $debug_stmt->get_result();
$debug_data = $debug_result->fetch_assoc();
$debug_stmt->close();

cronLog("Database Debug - Orders table: " . $debug_data['total_orders'] . " total, " . $debug_data['orders_with_external_id'] . " with external_id, " . $debug_data['pending_processing_orders'] . " pending/processing");
cronLog("Database Debug - Agent_orders table: " . $debug_data['total_agent_orders'] . " total, " . $debug_data['agent_orders_with_external_id'] . " with external_id, " . $debug_data['pending_processing_agent_orders'] . " pending/processing");

// Get orders that have external_transaction_id from agent_orders table only
$stmt = $conn->prepare("
    SELECT id, external_transaction_id, status, created_at, beneficiary_number, package_size
    FROM agent_orders 
    WHERE external_transaction_id IS NOT NULL 
    AND external_transaction_id != ''
    ORDER BY created_at DESC
    LIMIT 20
");

$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($orders)) {
    cronLog("No orders to check", 'INFO');
    exit(0);
}

cronLog("Found " . count($orders) . " orders to check", 'INFO');

foreach ($orders as $order) {
    $orderId = $order['id'];
    $externalTransactionId = $order['external_transaction_id'];
    $currentStatus = $order['status'];
    
    // Call data website API
    $params = [
        'order_id' => $externalTransactionId,
        'api_key' => $DATA_WEBSITE_API_KEY
    ];
    $url = $DATA_WEBSITE_URL . '/api/check_order_status.php?' . http_build_query($params);
    
    // Log the API call
    cronLog("Checking order $orderId from agent_orders (External ID: $externalTransactionId)");
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'method' => 'GET',
            'user_agent' => 'Escostores-Cron/1.0'
        ]
    ]);
    
    $start_time = microtime(true);
    $response = @file_get_contents($url, false, $context);
    $end_time = microtime(true);
    $response_time = round(($end_time - $start_time) * 1000, 2);
    
    if ($response === false) {
        cronLog("Failed to call API for order $orderId - Network error", 'ERROR');
        continue;
    }
    
    $data = json_decode($response, true);
    
    if ($data && $data['success'] && isset($data['order'])) {
        $externalStatus = $data['order']['status'];
        cronLog("API response for order $orderId: External Status = $externalStatus (Response time: {$response_time}ms)", 'SUCCESS');
        
        // Map external status to internal status (direct mapping - no conversion)
        $status_mapping = [
            'delivered' => 'delivered',
            'pending' => 'pending',
            'failed' => 'failed'
        ];
        
        $mappedStatus = $status_mapping[strtolower($externalStatus)] ?? 'processing';
        $currentStatusLower = strtolower(trim($currentStatus));
        $mappedStatusLower = strtolower(trim($mappedStatus));
        
        cronLog("Status mapping - External: '$externalStatus' -> Internal: '$mappedStatus' | Current: '$currentStatus'", 'INFO');
        
        // If status is different, update Escostores
        if ($currentStatusLower !== $mappedStatusLower) {
            // Update status in agent_orders table
            $updateStmt = $conn->prepare("UPDATE agent_orders SET status = ?, status_updated_at = NOW() WHERE id = ?");
            $updateStmt->bind_param("si", $mappedStatus, $orderId);
            $updateStmt->execute();
            $updateStmt->close();
            
            cronLog("Order $orderId in agent_orders status updated: $currentStatus -> $mappedStatus", 'SUCCESS');
        } else {
            cronLog("Order $orderId: Status already matches ($currentStatus)", 'INFO');
        }
    } else {
        cronLog("Failed to get status for order $orderId - Invalid API response: " . substr($response, 0, 200), 'ERROR');
    }
    
    // Small delay to avoid overwhelming the API
    usleep(500000); // 0.5 seconds
}

cronLog("=== CRON JOB COMPLETED ===");
cronLog("Total execution time: " . round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']), 2) . " seconds");
cronLog("Memory usage: " . number_format(memory_get_usage(true)) . " bytes");
cronLog("");
?>
