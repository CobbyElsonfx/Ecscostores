<?php
require_once '../config.php';
require_once '../config_api.php';
require_once '../app/classes/AdminAuth.php';
require_once '../app/classes/ExternalAPIService.php';

$adminAuth = new AdminAuth($conn);

// Check if admin is authenticated
if (!$adminAuth->isAuthenticated()) {
    header('Location: admin_login.php');
    exit();
}

// Get admin info
$admin_id = $_SESSION['admin_id'];
$admin_username = $_SESSION['admin_username'];

// Get system statistics
$stats = [];

// Initialize basic statistics with default values
$stats['total_agents'] = 0;

// Initialize databundle statistics with default values
$stats['pending_databundle_orders'] = 0;
$stats['verified_databundle_orders'] = 0;
$stats['completed_databundle_orders'] = 0;
$stats['processing_databundle_orders'] = 0;

// Databundle workflow statistics
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM pending_databundle_orders");
if (!$result) {
    error_log("Error querying pending_databundle_orders: " . mysqli_error($conn));
} else {
    $stats['pending_databundle_orders'] = mysqli_fetch_assoc($result)['total'] ?? 0;
}

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM verified_databundle_orders");
if (!$result) {
    error_log("Error querying verified_databundle_orders: " . mysqli_error($conn));
} else {
    $stats['verified_databundle_orders'] = mysqli_fetch_assoc($result)['total'] ?? 0;
}

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM completed_databundle_orders");
if (!$result) {
    error_log("Error querying completed_databundle_orders: " . mysqli_error($conn));
} else {
    $stats['completed_databundle_orders'] = mysqli_fetch_assoc($result)['total'] ?? 0;
}

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM processing_databundle_orders");
if (!$result) {
    error_log("Error querying processing_databundle_orders: " . mysqli_error($conn));
} else {
    $stats['processing_databundle_orders'] = mysqli_fetch_assoc($result)['total'] ?? 0;
}

// Admin Daily Stats
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

// Initialize daily statistics with default values
$daily_stats['today_delivered_gb'] = 0;

// Today's delivered data (GB) - from completed orders
$result = mysqli_query($conn, "SELECT SUM(CAST(REPLACE(package_mb, ' MB', '') AS UNSIGNED)/1024) as total_gb FROM completed_databundle_orders WHERE DATE(processed_at) = '$today'");
$daily_stats['today_delivered_gb'] = $result ? round(mysqli_fetch_assoc($result)['total_gb'] ?? 0, 2) : 0;

// Initialize pending statistics
$daily_stats['today_pending_databundle'] = 0;

// Pending orders today
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM pending_databundle_orders WHERE DATE(created_at) = '$today'");
$daily_stats['today_pending_databundle'] = $result ? (mysqli_fetch_assoc($result)['total'] ?? 0) : 0;

$daily_stats['today_total_pending'] = $daily_stats['today_pending_databundle'];

// Get network-specific statistics
$network_stats = [];
$networks = ['mtn', 'telecel', 'airtel_tigo', 'big_time'];
foreach ($networks as $network) {
    $pending_result = mysqli_query($conn, "SELECT * FROM pending_databundle_orders WHERE network_type = '$network'");
    $verified_result = mysqli_query($conn, "SELECT * FROM verified_databundle_orders WHERE network_type = '$network'");
    $processing_result = mysqli_query($conn, "SELECT * FROM processing_databundle_orders WHERE network_type = '$network'");
    $completed_result = mysqli_query($conn, "SELECT * FROM completed_databundle_orders WHERE network_type = '$network'");
    $cleanup_result = mysqli_query($conn, "SELECT * FROM cleanup_databundle_orders WHERE network_type = '$network'");
    
    // Log any query errors
    if (!$pending_result) error_log("Error querying pending_databundle_orders for $network: " . mysqli_error($conn));
    if (!$verified_result) error_log("Error querying verified_databundle_orders for $network: " . mysqli_error($conn));
    if (!$processing_result) error_log("Error querying processing_databundle_orders for $network: " . mysqli_error($conn));
    if (!$completed_result) error_log("Error querying completed_databundle_orders for $network: " . mysqli_error($conn));
    if (!$cleanup_result) error_log("Error querying cleanup_databundle_orders for $network: " . mysqli_error($conn));
    
    $network_stats[$network] = [
        'pending' => $pending_result ? mysqli_num_rows($pending_result) : 0,
        'verified' => $verified_result ? mysqli_num_rows($verified_result) : 0,
        'processing' => $processing_result ? mysqli_num_rows($processing_result) : 0,
        'completed' => $completed_result ? mysqli_num_rows($completed_result) : 0,
        'cleanup' => $cleanup_result ? mysqli_num_rows($cleanup_result) : 0
    ];
}

// Get active tab from URL parameter
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'overview';

// Helper function to check if API config exists for a network
function hasApiConfig($conn, $network_type) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM api_config WHERE network_type = ? AND is_active = 1");
    $stmt->bind_param("s", $network_type);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return ($row['count'] > 0);
}

// Helper function to format error messages
function formatErrorMessage($error_msg, $error_type, $remaining_balance, $api_endpoint) {
    $network_name = strpos($api_endpoint, 'escostores.com') !== false ? 'MTN API' : 'External API';
    
    switch ($error_type) {
        case 'insufficient_balance':
            return "❌ Insufficient balance in $network_name" . ($remaining_balance ? " (Balance: $remaining_balance)" : "");
        case 'incorrect_details':
            return "❌ Incorrect details provided to $network_name";
        case 'connection_error':
            return "❌ Connection error with $network_name";
        case 'authentication_error':
            return "❌ Authentication failed with $network_name";
        case 'authorization_error':
            return "❌ Authorization failed with $network_name";
        case 'server_error':
            return "❌ Server error in $network_name";
        case 'api_error':
            return "❌ API error from $network_name: $error_msg";
        default:
            return "❌ Error from $network_name: $error_msg";
    }
}

// Handle workflow form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify_payment'])) {
        // Handle payment verification
        $selected_orders = $_POST['selected_orders'] ?? [];
        if (!empty($selected_orders)) {
            foreach ($selected_orders as $order_id) {
                // Move from pending to verified
                $order_id = intval($order_id);
                $result = mysqli_query($conn, "SELECT * FROM pending_databundle_orders WHERE id = $order_id");
                if ($row = mysqli_fetch_assoc($result)) {
                    // Insert into verified table
                    $stmt = mysqli_prepare($conn, "INSERT INTO verified_databundle_orders (momo_name, momo_number, package, package_mb, amount_paid, reference, megabytes, received, network_type, external_transaction_id, api_response_data, payment_verified_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    mysqli_stmt_bind_param($stmt, "ssssdssisss", $row['momo_name'], $row['momo_number'], $row['package'], $row['package_mb'], $row['amount_paid'], $row['reference'], $row['megabytes'], $row['received'], $row['network_type'], $row['external_transaction_id'], $row['api_response_data']);
                    mysqli_stmt_execute($stmt);
                    
                    // Delete from pending table
                    mysqli_query($conn, "DELETE FROM pending_databundle_orders WHERE id = $order_id");
                }
            }
            $message = "Orders moved to verified successfully!";
            $message_type = "success";
        }
    }
    
    if (isset($_POST['process_orders'])) {
        // Handle move from verified to processing with conditional API calls
        $selected_orders = $_POST['selected_orders'] ?? [];
        if (!empty($selected_orders)) {
            $successful_orders = 0;
            $failed_orders = 0;
            $error_messages = [];
            
            // Check if global API is enabled
            $globalApiEnabled = false;
            $apiCheckStmt = $conn->prepare("SELECT config_value FROM payment_config WHERE config_key = 'api_enabled'");
            $apiCheckStmt->execute();
            $apiResult = $apiCheckStmt->get_result();
            if ($apiRow = $apiResult->fetch_assoc()) {
                $globalApiEnabled = (bool)$apiRow['config_value'];
            }
            $apiCheckStmt->close();
            
            foreach ($selected_orders as $order_id) {
                $order_id = intval($order_id);
                $result = mysqli_query($conn, "SELECT * FROM verified_databundle_orders WHERE id = $order_id");
                if ($row = mysqli_fetch_assoc($result)) {
                    
                    if ($globalApiEnabled && hasApiConfig($conn, $row['network_type'])) {
                        // API is enabled and network has configuration - make API call first
                        $apiService = new ExternalAPIService($row['network_type']);
                        $capacity = $apiService->convertPackageSize($row['package']);
                        $cleanPhone = $apiService->validatePhoneNumber($row['momo_number']);
                        
                        // Make API call
                        $apiResponse = $apiService->purchaseData($cleanPhone, $row['network_type'], $capacity);
                    } else {
                        // API is disabled OR network has no API configuration - simulate successful response for direct processing
                        $reason = $globalApiEnabled ? "No API config for {$row['network_type']}" : "API disabled";
                        $apiResponse = [
                            'success' => true,
                            'data' => [
                                'transactionReference' => 'MANUAL-' . time() . '-' . $order_id,
                                'purchaseId' => 'MANUAL-' . $order_id,
                                'message' => "Processed manually ($reason)"
                            ],
                            'error' => null
                        ];
                        
                        if ($globalApiEnabled) {
                            error_log("API Configuration Missing: Order {$row['reference']} - Network: {$row['network_type']} - Falling back to manual processing");
                        }
                    }
                    
                    if ($apiResponse['success']) {
                        // API call successful - move to processing
                        // Handle nested data structure in API response
                        $externalApiReference = null;
                        $purchaseId = null;
                        
                        if (isset($apiResponse['data']['data'])) {
                            // Nested structure: data.data.transactionReference
                            $externalApiReference = isset($apiResponse['data']['data']['transactionReference']) ? $apiResponse['data']['data']['transactionReference'] : null;
                            $purchaseId = isset($apiResponse['data']['data']['purchaseId']) ? $apiResponse['data']['data']['purchaseId'] : null;
                        } else {
                            // Direct structure: data.transactionReference
                            $externalApiReference = isset($apiResponse['data']['transactionReference']) ? $apiResponse['data']['transactionReference'] : null;
                            $purchaseId = isset($apiResponse['data']['purchaseId']) ? $apiResponse['data']['purchaseId'] : null;
                        }
                        
                        // Use the purchase ID directly as the transaction ID
                        $dataWebsiteTransactionId = $purchaseId ? (string)$purchaseId : null;
                        
                        $api_response_data = json_encode($apiResponse['data']);
                        
                        $stmt = mysqli_prepare($conn, "INSERT INTO processing_databundle_orders (original_id, verified_id, momo_name, momo_number, package, package_mb, amount_paid, reference, megabytes, received, network_type, external_transaction_id, api_response_data, payment_verified_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        mysqli_stmt_bind_param($stmt, "iissssdssisssss", $row['original_id'], $row['id'], $row['momo_name'], $row['momo_number'], $row['package'], $row['package_mb'], $row['amount_paid'], $row['reference'], $row['megabytes'], $row['received'], $row['network_type'], $dataWebsiteTransactionId, $api_response_data, $row['payment_verified_at'], $row['created_at']);
                        mysqli_stmt_execute($stmt);
                        
                        // Update main orders table with data website transaction ID
                        $updateMainOrderStmt = mysqli_prepare($conn, "UPDATE orders SET external_transaction_id = ?, external_reference = ?, api_response_data = ?, status_updated_at = NOW() WHERE order_reference = ?");
                        mysqli_stmt_bind_param($updateMainOrderStmt, "ssss", $dataWebsiteTransactionId, $externalApiReference, $api_response_data, $row['reference']);
                        mysqli_stmt_execute($updateMainOrderStmt);
                        mysqli_stmt_close($updateMainOrderStmt);
                        
                        // Delete from verified table
                        mysqli_query($conn, "DELETE FROM verified_databundle_orders WHERE id = $order_id");
                        $successful_orders++;
                        
                        // Log successful processing
                        $logType = $globalApiEnabled ? "API Processing Success" : "Manual Processing Success";
                        error_log("$logType: Order {$row['reference']} - Network: {$row['network_type']} - Transaction: $dataWebsiteTransactionId");
                    } else {
                        // API call failed - keep in verified table but log error
                        $error_msg = $apiResponse['error'];
                        $error_type = isset($apiResponse['error_type']) ? $apiResponse['error_type'] : 'unknown_error';
                        $remaining_balance = isset($apiResponse['remaining_balance']) ? $apiResponse['remaining_balance'] : null;
                        $api_endpoint = $apiService->getApiEndpoint();
                        
                        // Format error message based on error type
                        $formatted_error = formatErrorMessage($error_msg, $error_type, $remaining_balance, $api_endpoint);
                        
                        // Update verified order with error information
                        $error_data = json_encode([
                            'error' => $error_msg,
                            'error_type' => $error_type,
                            'formatted_error' => $formatted_error,
                            'remaining_balance' => $remaining_balance,
                            'attempted_at' => date('Y-m-d H:i:s'),
                            'api_endpoint' => $api_endpoint,
                            'network_routed' => $row['network_type']
                        ]);
                        
                        $updateStmt = mysqli_prepare($conn, "UPDATE verified_databundle_orders SET api_response_data = ? WHERE id = ?");
                        mysqli_stmt_bind_param($updateStmt, "si", $error_data, $order_id);
                        mysqli_stmt_execute($updateStmt);
                        
                        $failed_orders++;
                        $error_messages[] = "Order {$row['reference']} ({$row['network_type']}): $formatted_error";
                        
                        // Log failed API call
                        error_log("API Processing Failed: Order {$row['reference']} - Network: {$row['network_type']} - Error Type: $error_type - Error: $error_msg");
                    }
                }
            }
            
            // Prepare success message
            $apiStatus = $globalApiEnabled ? "via API" : "manually (API disabled)";
            if ($successful_orders > 0 && $failed_orders == 0) {
                $message = "$successful_orders orders processed successfully $apiStatus!";
                $message_type = "success";
            } elseif ($successful_orders > 0 && $failed_orders > 0) {
                $message = "$successful_orders orders processed successfully $apiStatus, $failed_orders failed. Check logs for details.";
                $message_type = "warning";
            } else {
                $message = "All $failed_orders orders failed to process. Check logs for details.";
                $message_type = "error";
            }
            
            // Add specific error messages if any
            if (!empty($error_messages)) {
                $message .= "<br><br>Error details:<br>" . implode("<br>", array_slice($error_messages, 0, 5));
                if (count($error_messages) > 5) {
                    $message .= "<br>... and " . (count($error_messages) - 5) . " more errors";
                }
            }
        }
    }
    
    if (isset($_POST['deliver_orders'])) {
        // Handle move from processing to completed
        $selected_orders = $_POST['selected_orders'] ?? [];
        if (!empty($selected_orders)) {
            foreach ($selected_orders as $order_id) {
                $order_id = intval($order_id);
                $result = mysqli_query($conn, "SELECT * FROM processing_databundle_orders WHERE id = $order_id");
                if ($row = mysqli_fetch_assoc($result)) {
                    // Insert into completed table
                    $stmt = mysqli_prepare($conn, "INSERT INTO completed_databundle_orders (original_id, verified_id, momo_name, momo_number, package, package_mb, amount_paid, reference, megabytes, received, network_type, external_transaction_id, api_response_data, status, payment_verified_at, processed_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'delivered', ?, NOW(), ?)");
                    mysqli_stmt_bind_param($stmt, "iissssdssisssss", $row['original_id'], $row['verified_id'], $row['momo_name'], $row['momo_number'], $row['package'], $row['package_mb'], $row['amount_paid'], $row['reference'], $row['megabytes'], $row['received'], $row['network_type'], $row['external_transaction_id'], $row['api_response_data'], $row['payment_verified_at'], $row['created_at']);
                    mysqli_stmt_execute($stmt);
                    
                    // Update main orders table status to delivered
                    $updateMainOrderStmt = mysqli_prepare($conn, "UPDATE orders SET status = 'delivered', status_updated_at = NOW() WHERE order_reference = ?");
                    mysqli_stmt_bind_param($updateMainOrderStmt, "s", $row['reference']);
                    mysqli_stmt_execute($updateMainOrderStmt);
                    mysqli_stmt_close($updateMainOrderStmt);
                    
                    // Delete from processing table
                    mysqli_query($conn, "DELETE FROM processing_databundle_orders WHERE id = $order_id");
                }
            }
            $message = "Orders marked as delivered successfully!";
            $message_type = "success";
        }
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    // Log logout
    error_log("Admin logout: " . $admin_username . " from IP: " . $_SERVER['REMOTE_ADDR']);
    
    // Destroy session
    session_destroy();
    header('Location: admin_login.php');
    exit();
}

// Handle success/error messages
$message = '';
$message_type = '';

// Final safety check - ensure all required variables are available
if (!isset($stats)) $stats = [];
if (!isset($daily_stats)) $daily_stats = [];
if (!isset($network_stats)) $network_stats = [];

// Ensure all required statistics keys exist
$required_stats = [
    'total_agents',
    'active_agents_month',
    'regular_agents',
    'super_agents',
    'pending_databundle_orders', 'verified_databundle_orders', 
    'completed_databundle_orders', 'processing_databundle_orders'
];

foreach ($required_stats as $key) {
    if (!isset($stats[$key])) {
        $stats[$key] = 0;
    }
}

// Ensure all required daily stats keys exist
$required_daily_stats = [
    'today_delivered_gb',
    'today_agent_delivered_gb',
    'today_pending_databundle'
];

foreach ($required_daily_stats as $key) {
    if (!isset($daily_stats[$key])) {
        $daily_stats[$key] = 0;
    }
}

// Calculate derived values
$daily_stats['today_total_delivered_gb'] = $daily_stats['today_delivered_gb'];
$daily_stats['today_total_pending'] = $daily_stats['today_pending_databundle'];
?>

<!-- Welcome Section -->
<div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-2xl shadow-lg border border-blue-500/20 mb-8 overflow-hidden">
    <div class="p-8">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-shopping-cart text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-white mb-2">Regular Orders Management</h1>
                    <p class="text-blue-100 text-lg">Manage your databundle orders through the workflow system</p>
                </div>
            </div>
            <div class="text-right">
                <div class="bg-white bg-opacity-10 rounded-xl p-4 backdrop-blur-sm">
                    <p class="text-blue-100 text-sm font-medium">Last Updated</p>
                    <p class="text-white text-xl font-semibold"><?= date('M j, Y g:i A', time()) ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Message Display -->
<?php if (!empty($message)): ?>
<div class="mb-6 p-4 rounded-lg <?= $message_type === 'success' ? 'bg-green-900/20 border border-green-500/30 text-green-200' : ($message_type === 'error' ? 'bg-red-900/20 border border-red-500/30 text-red-200' : 'bg-yellow-900/20 border border-yellow-500/30 text-yellow-200') ?>">
    <?= $message ?>
</div>
<?php endif; ?>

<!-- Workflow Overview -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
    <div class="bg-yellow-900/20 border border-yellow-500/30 rounded-xl p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-yellow-300 text-sm font-medium">Pending Verification</p>
                <p class="text-3xl font-bold text-yellow-200"><?= $stats['pending_databundle_orders'] ?? 0 ?></p>
                <p class="text-xs text-yellow-400 mt-1">New databundle orders waiting for payment verification</p>
            </div>
            <div class="w-12 h-12 bg-yellow-800/30 rounded-full flex items-center justify-center">
                <i class="fas fa-clock text-yellow-400 text-xl"></i>
            </div>
        </div>
    </div>

    <div class="bg-green-900/20 border border-green-500/30 rounded-xl p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-green-300 text-sm font-medium">Payment Verified</p>
                <p class="text-3xl font-bold text-green-200"><?= $stats['verified_databundle_orders'] ?? 0 ?></p>
                <p class="text-xs text-green-400 mt-1">Ready for processing</p>
            </div>
            <div class="w-12 h-12 bg-green-800/30 rounded-full flex items-center justify-center">
                <i class="fas fa-check-circle text-green-400 text-xl"></i>
            </div>
        </div>
    </div>

    <div class="bg-blue-900/20 border border-blue-500/30 rounded-xl p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-blue-300 text-sm font-medium">Completed</p>
                <p class="text-3xl font-bold text-blue-200"><?= $stats['completed_databundle_orders'] ?? 0 ?></p>
                <p class="text-xs text-blue-400 mt-1">Delivered orders</p>
            </div>
            <div class="w-12 h-12 bg-blue-800/30 rounded-full flex items-center justify-center">
                <i class="fas fa-truck text-blue-400 text-xl"></i>
            </div>
        </div>
    </div>

    <div class="bg-red-900/20 border border-red-500/30 rounded-xl p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-red-300 text-sm font-medium">Processing</p>
                <p class="text-3xl font-bold text-red-200"><?= $stats['processing_databundle_orders'] ?? 0 ?></p>
                <p class="text-xs text-red-400 mt-1">Orders being processed</p>
            </div>
            <div class="w-12 h-12 bg-red-800/30 rounded-full flex items-center justify-center">
                <i class="fas fa-cog text-red-400 text-xl"></i>
            </div>
        </div>
    </div>
</div>

<!-- Workflow Management -->
<div class="bg-slate-800 rounded-2xl shadow-lg border border-slate-700 mb-8">
    <div class="p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-gray-100">
                <i class="fas fa-sitemap mr-2 text-purple-400"></i>Databundle Workflow Management
            </h2>
            <p class="text-sm text-gray-300">Manage databundle orders through the 4-stage workflow system</p>
        </div>
        
        <div class="bg-blue-900/20 border border-blue-500/30 rounded-lg p-4 mb-6">
            <div class="flex items-center">
                <i class="fas fa-info-circle text-blue-400 mr-3"></i>
                <div>
                    <p class="text-blue-200 font-medium">Workflow Process:</p>
                    <p class="text-blue-300 text-sm">Pending → Verified → Processing → Completed</p>
                </div>
            </div>
        </div>

        <!-- Network Filter -->
        <div class="bg-slate-700 rounded-2xl shadow-sm border border-slate-600 mb-6">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-100">Select Network to Manage</h3>
                    <div class="flex space-x-2 flex-wrap gap-2">
                        <button onclick="filterByNetwork('all', this)" class="network-filter-btn bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-globe"></i>All Networks
                        </button>
                        <button onclick="filterByNetwork('mtn', this)" class="network-filter-btn bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-mobile-alt"></i>MTN
                        </button>
                        <button onclick="filterByNetwork('telecel', this)" class="network-filter-btn bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-mobile-alt"></i>Telecel
                        </button>
                        <button onclick="filterByNetwork('airtel_tigo', this)" class="network-filter-btn bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-mobile-alt"></i>AirtelTigo
                        </button>
                        <button onclick="filterByNetwork('big_time', this)" class="network-filter-btn bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-mobile-alt"></i>Big-Time
                        </button>
                    </div>
                </div>
                <div id="network-stats" class="grid grid-cols-3 gap-4 text-center">
                    <div class="bg-yellow-900/20 border border-yellow-500/30 p-3 rounded-lg">
                        <p class="text-sm text-yellow-300">MTN Orders</p>
                        <p class="text-xl font-bold text-yellow-200" id="mtn-count"><?= $network_stats['mtn']['pending'] + $network_stats['mtn']['verified'] + $network_stats['mtn']['processing'] + $network_stats['mtn']['completed'] ?></p>
                    </div>
                    <div class="bg-red-900/20 border border-red-500/30 p-3 rounded-lg">
                        <p class="text-sm text-red-300">Telecel Orders</p>
                        <p class="text-xl font-bold text-red-200" id="telecel-count"><?= $network_stats['telecel']['pending'] + $network_stats['telecel']['verified'] + $network_stats['telecel']['processing'] + $network_stats['telecel']['completed'] ?></p>
                    </div>
                    <div class="bg-blue-900/20 border border-blue-500/30 p-3 rounded-lg">
                        <p class="text-sm text-blue-300">AirtelTigo Orders</p>
                        <p class="text-xl font-bold text-blue-200" id="airtel-count"><?= $network_stats['airtel_tigo']['pending'] + $network_stats['airtel_tigo']['verified'] + $network_stats['airtel_tigo']['processing'] + $network_stats['airtel_tigo']['completed'] ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Four Window Workflow -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
            <!-- Pending Window -->
            <div class="bg-slate-800 rounded-2xl shadow-lg">
                <div class="p-4 border-b border-slate-700 bg-yellow-900/30">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-yellow-300">
                            <i class="fas fa-clock mr-2"></i>Pending
                        </h3>
                        <span class="px-2 py-1 bg-yellow-600 text-yellow-100 rounded-full text-sm font-medium" id="pending-count">
                            <?= $stats['pending_databundle_orders'] ?? 0 ?>
                        </span>
                    </div>
                </div>
                <div class="p-4">
                    <div class="mb-3 flex space-x-2">
                        <button onclick="selectAllPending()" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 text-sm rounded">
                            <i class="fas fa-check-square"></i>Select All
                        </button>
                    </div>
                    <div class="space-y-2 max-h-96 overflow-y-auto" id="pending-orders">
                        <?php 
                        $pending_result = mysqli_query($conn, "SELECT * FROM pending_databundle_orders ORDER BY created_at DESC LIMIT 15");
                        while ($row = mysqli_fetch_assoc($pending_result)): 
                        ?>
                        <div class="order-card p-2 border border-gray-200 rounded-lg hover:shadow-md transition-all" 
                             data-order-id="<?= $row['id'] ?>" 
                             data-network="<?= $row['network_type'] ?>">
                            <div class="flex items-start space-x-2">
                                <input type="checkbox" class="pending-checkbox mt-1" value="<?= $row['id'] ?>">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-sm font-semibold text-gray-100"><?= htmlspecialchars($row['reference']) ?></span>
                                        <span class="px-2 py-1 rounded-full text-xs font-medium
                                            <?php 
                                            switch($row['network_type']) {
                                                case 'mtn': echo 'bg-yellow-100 text-yellow-800'; break;
                                                case 'telecel': echo 'bg-red-100 text-red-800'; break;
                                                case 'airtel_tigo': echo 'bg-blue-100 text-blue-800'; break;
                                            }
                                            ?>">
                                            <?= ucfirst(str_replace('_', ' ', $row['network_type'])) ?>
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-300">
                                        <p><strong><?= htmlspecialchars($row['momo_name']) ?></strong></p>
                                        <p class="font-mono"><?= htmlspecialchars($row['momo_number']) ?></p>
                                        <p><?= htmlspecialchars($row['package']) ?> - GHC <?= number_format($row['amount_paid'] ?? 0, 2) ?></p>
                                        <p class="text-gray-500"><?= date('M j, g:i A', strtotime($row['created_at'])) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <div class="mt-4 space-y-2">
                        <button onclick="verifySelectedOrders()" class="w-full bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-check"></i>Verify Selected
                        </button>
                        <button onclick="cleanupSelectedPending()" class="w-full bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-trash"></i>Cleanup Selected
                        </button>
                    </div>
                </div>
            </div>

            <!-- Verified Window -->
            <div class="bg-slate-800 rounded-2xl shadow-lg">
                <div class="p-4 border-b border-slate-700 bg-green-900/30">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-green-300">
                            <i class="fas fa-check-circle mr-2"></i>Verified
                        </h3>
                        <span class="px-2 py-1 bg-green-600 text-green-100 rounded-full text-sm font-medium" id="verified-count">
                            <?= $stats['verified_databundle_orders'] ?? 0 ?>
                        </span>
                    </div>
                </div>
                <div class="p-4">
                    <div class="mb-3 flex space-x-2">
                        <button onclick="selectAllVerified()" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 text-sm rounded">
                            <i class="fas fa-check-square"></i>Select All
                        </button>
                        <button onclick="deselectAllVerified()" class="bg-gray-500 hover:bg-gray-600 text-white px-3 py-1 text-sm rounded">
                            <i class="fas fa-square"></i>Deselect All
                        </button>
                    </div>
                    <div class="space-y-2 max-h-96 overflow-y-auto" id="verified-orders">
                        <?php 
                        $verified_result = mysqli_query($conn, "SELECT * FROM verified_databundle_orders ORDER BY payment_verified_at DESC LIMIT 15");
                        while ($row = mysqli_fetch_assoc($verified_result)): 
                        ?>
                        <div class="order-card p-2 border border-gray-200 rounded-lg hover:shadow-md transition-all" 
                             data-order-id="<?= $row['id'] ?>" 
                             data-network="<?= $row['network_type'] ?>">
                            <div class="flex items-start space-x-2">
                                <input type="checkbox" class="verified-checkbox mt-1" value="<?= $row['id'] ?>">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-sm font-semibold text-gray-100"><?= htmlspecialchars($row['reference']) ?></span>
                                        <span class="px-2 py-1 rounded-full text-xs font-medium
                                            <?php 
                                            switch($row['network_type']) {
                                                case 'mtn': echo 'bg-yellow-100 text-yellow-800'; break;
                                                case 'telecel': echo 'bg-red-100 text-red-800'; break;
                                                case 'airtel_tigo': echo 'bg-blue-100 text-blue-800'; break;
                                            }
                                            ?>">
                                            <?= ucfirst(str_replace('_', ' ', $row['network_type'])) ?>
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-300">
                                        <p><strong><?= htmlspecialchars($row['momo_name']) ?></strong></p>
                                        <p class="font-mono"><?= htmlspecialchars($row['momo_number']) ?></p>
                                        <p><?= htmlspecialchars($row['package']) ?> - GHC <?= number_format($row['amount_paid'] ?? 0, 2) ?></p>
                                        <p class="text-gray-500">Verified: <?= date('M j, g:i A', strtotime($row['payment_verified_at'])) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <div class="mt-4">
                        <button onclick="processSelectedOrders()" class="w-full bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-cog mr-1"></i>Process Selected
                        </button>
                    </div>
                </div>
            </div>

            <!-- Processing Window -->
            <div class="bg-slate-800 rounded-2xl shadow-lg">
                <div class="p-4 border-b border-slate-700 bg-purple-900/30">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-purple-300">
                            <i class="fas fa-cog mr-2"></i>Processing
                        </h3>
                        <span class="px-2 py-1 bg-purple-600 text-purple-100 rounded-full text-sm font-medium" id="processing-count">
                            <?php 
                            $processing_count = mysqli_query($conn, "SELECT COUNT(*) as count FROM processing_databundle_orders");
                            $processing_count = mysqli_fetch_assoc($processing_count)['count'];
                            echo $processing_count;
                            ?>
                        </span>
                    </div>
                </div>
                <div class="p-4">
                    <div class="mb-3 flex space-x-2">
                        <button onclick="selectAllProcessing()" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 text-sm rounded">
                            <i class="fas fa-check-square"></i>Select All
                        </button>
                    </div>
                    <div class="space-y-2 max-h-96 overflow-y-auto" id="processing-orders">
                        <?php 
                        $processing_result = mysqli_query($conn, "SELECT * FROM processing_databundle_orders ORDER BY created_at DESC LIMIT 15");
                        while ($row = mysqli_fetch_assoc($processing_result)): 
                        ?>
                        <div class="order-card p-2 border border-gray-200 rounded-lg hover:shadow-md transition-all" 
                             data-order-id="<?= $row['id'] ?>" 
                             data-network="<?= $row['network_type'] ?>">
                            <div class="flex items-start space-x-2">
                                <input type="checkbox" class="processing-checkbox mt-1" value="<?= $row['id'] ?>">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-sm font-semibold text-gray-100"><?= htmlspecialchars($row['reference']) ?></span>
                                        <span class="px-2 py-1 rounded-full text-xs font-medium
                                            <?php 
                                            switch($row['network_type']) {
                                                case 'mtn': echo 'bg-yellow-100 text-yellow-800'; break;
                                                case 'telecel': echo 'bg-red-100 text-red-800'; break;
                                                case 'airtel_tigo': echo 'bg-blue-100 text-blue-800'; break;
                                            }
                                            ?>">
                                            <?= ucfirst(str_replace('_', ' ', $row['network_type'])) ?>
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-300">
                                        <p><strong><?= htmlspecialchars($row['momo_name']) ?></strong></p>
                                        <p class="font-mono"><?= htmlspecialchars($row['momo_number']) ?></p>
                                        <p><?= htmlspecialchars($row['package']) ?> - GHC <?= number_format($row['amount_paid'] ?? 0, 2) ?></p>
                                        <p class="text-gray-500">Processing: <?= date('M j, g:i A', strtotime($row['created_at'])) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <div class="mt-4">
                        <button onclick="deliverSelectedOrders()" class="w-full bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-check mr-1"></i>Mark as Delivered
                        </button>
                    </div>
                </div>
            </div>

            <!-- Completed Window -->
            <div class="bg-slate-800 rounded-2xl shadow-lg">
                <div class="p-4 border-b border-slate-700 bg-blue-900/30">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-blue-300">
                            <i class="fas fa-truck mr-2"></i>Delivered
                        </h3>
                        <span class="px-2 py-1 bg-blue-600 text-blue-100 rounded-full text-sm font-medium" id="completed-count">
                            <?= $stats['completed_databundle_orders'] ?? 0 ?>
                        </span>
                    </div>
                </div>
                <div class="p-4">
                    <div class="mb-3 flex space-x-2">
                        <button onclick="selectAllDelivered()" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 text-sm rounded">
                            <i class="fas fa-check-square"></i>Select All
                        </button>
                        <button onclick="deselectAllDelivered()" class="bg-gray-500 hover:bg-gray-600 text-white px-3 py-1 text-sm rounded">
                            <i class="fas fa-square"></i>Deselect All
                        </button>
                    </div>
                    <div class="space-y-2 max-h-80 overflow-y-auto" id="completed-orders">
                        <?php 
                        $completed_result = mysqli_query($conn, "SELECT * FROM completed_databundle_orders ORDER BY processed_at DESC LIMIT 15");
                        while ($row = mysqli_fetch_assoc($completed_result)): 
                        ?>
                        <div class="order-card p-3 border border-gray-200 rounded-lg" 
                             data-order-id="<?= $row['id'] ?>"
                             data-network="<?= $row['network_type'] ?>">
                            <div class="flex items-start space-x-2">
                                <input type="checkbox" class="delivered-checkbox mt-1" value="<?= $row['id'] ?>">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-sm font-semibold text-gray-100"><?= htmlspecialchars($row['reference']) ?></span>
                                        <div class="flex space-x-1">
                                            <span class="px-2 py-1 rounded-full text-xs font-medium
                                                <?php 
                                                switch($row['network_type']) {
                                                    case 'mtn': echo 'bg-yellow-100 text-yellow-800'; break;
                                                    case 'telecel': echo 'bg-red-100 text-red-800'; break;
                                                    case 'airtel_tigo': echo 'bg-blue-100 text-blue-800'; break;
                                                }
                                                ?>">
                                                <?= ucfirst(str_replace('_', ' ', $row['network_type'])) ?>
                                            </span>
                                            <span class="px-2 py-1 rounded-full text-xs font-medium
                                                <?php 
                                                switch($row['status']) {
                                                    case 'delivered': echo 'bg-green-100 text-green-800'; break;
                                                    case 'failed': echo 'bg-red-100 text-red-800'; break;
                                                }
                                                ?>">
                                                <?= ucfirst($row['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-xs text-gray-300">
                                        <p><strong><?= htmlspecialchars($row['momo_name']) ?></strong></p>
                                        <p class="font-mono"><?= htmlspecialchars($row['momo_number']) ?></p>
                                        <p><?= htmlspecialchars($row['package']) ?> - GHC <?= number_format($row['amount_paid'] ?? 0, 2) ?></p>
                                        <p class="text-gray-500">Delivered: <?= date('M j, g:i A', strtotime($row['processed_at'])) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <div class="mt-4 space-y-2">
                        <button onclick="exportCompletedOrders()" class="w-full bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-download mr-1"></i>Export Data
                        </button>
                        <button onclick="cleanupSelectedDelivered()" class="w-full bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded-lg text-sm transition-all">
                            <i class="fas fa-trash"></i>Cleanup Selected
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Functions -->
<script>
// Network filtering
function filterByNetwork(network, button) {
    // Remove active class from all buttons
    document.querySelectorAll('.network-filter-btn').forEach(btn => {
        btn.classList.remove('ring-2', 'ring-blue-500');
    });
    
    // Add active class to clicked button
    button.classList.add('ring-2', 'ring-blue-500');
    
    // Filter orders by network
    const orderCards = document.querySelectorAll('.order-card');
    orderCards.forEach(card => {
        const cardNetwork = card.getAttribute('data-network');
        if (network === 'all' || cardNetwork === network) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// Selection functions for Pending
function selectAllPending() {
    const checkboxes = document.querySelectorAll('.pending-checkbox');
    checkboxes.forEach(cb => cb.checked = true);
    showMessage(`Selected ${checkboxes.length} pending order(s)`, 'success');
}

// Selection functions for Verified
function selectAllVerified() {
    const checkboxes = document.querySelectorAll('.verified-checkbox');
    checkboxes.forEach(cb => cb.checked = true);
    showMessage(`Selected ${checkboxes.length} verified order(s)`, 'success');
}

function deselectAllVerified() {
    const checkboxes = document.querySelectorAll('.verified-checkbox');
    checkboxes.forEach(cb => cb.checked = false);
    showMessage('Deselected all verified orders', 'info');
}

// Selection functions for Processing
function selectAllProcessing() {
    const checkboxes = document.querySelectorAll('.processing-checkbox');
    checkboxes.forEach(cb => cb.checked = true);
    showMessage(`Selected ${checkboxes.length} processing order(s)`, 'success');
}

// Selection functions for Delivered
function selectAllDelivered() {
    const checkboxes = document.querySelectorAll('.delivered-checkbox');
    checkboxes.forEach(cb => cb.checked = true);
    showMessage(`Selected ${checkboxes.length} delivered orders`, 'success');
}

function deselectAllDelivered() {
    const checkboxes = document.querySelectorAll('.delivered-checkbox');
    checkboxes.forEach(cb => cb.checked = false);
    showMessage('Deselected all delivered orders', 'info');
}

// Workflow action functions
function verifySelectedOrders() {
    const selected = document.querySelectorAll('.pending-checkbox:checked');
    if (selected.length === 0) {
        showMessage('Please select orders to verify', 'error');
        return;
    }
    
    const orderIds = Array.from(selected).map(cb => cb.value);
    
    // Submit form with selected orders
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    orderIds.forEach(id => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selected_orders[]';
        input.value = id;
        form.appendChild(input);
    });
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'verify_payment';
    actionInput.value = '1';
    form.appendChild(actionInput);
    
    document.body.appendChild(form);
    form.submit();
}

function processSelectedOrders() {
    const selected = document.querySelectorAll('.verified-checkbox:checked');
    if (selected.length === 0) {
        showMessage('Please select orders to process', 'error');
        return;
    }
    
    const orderIds = Array.from(selected).map(cb => cb.value);
    
    // Show processing message
    showMessage(`Processing ${orderIds.length} selected order(s)...`, 'info');
    
    // Submit form with selected orders
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    orderIds.forEach(id => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selected_orders[]';
        input.value = id;
        form.appendChild(input);
    });
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'process_orders';
    actionInput.value = '1';
    form.appendChild(actionInput);
    
    document.body.appendChild(form);
    form.submit();
}

function deliverSelectedOrders() {
    const selected = document.querySelectorAll('.processing-checkbox:checked');
    if (selected.length === 0) {
        showMessage('Please select orders to mark as delivered', 'error');
        return;
    }
    
    const orderIds = Array.from(selected).map(cb => cb.value);
    
    // Submit form with selected orders
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    orderIds.forEach(id => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selected_orders[]';
        input.value = id;
        form.appendChild(input);
    });
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'deliver_orders';
    actionInput.value = '1';
    form.appendChild(actionInput);
    
    document.body.appendChild(form);
    form.submit();
}

function exportCompletedOrders() {
    // Export functionality for completed orders
    alert('Export functionality will be implemented');
}

// Cleanup functions
function cleanupSelectedPending() {
    const selected = document.querySelectorAll('.pending-checkbox:checked');
    if (selected.length === 0) {
        showMessage('Please select orders to cleanup', 'error');
        return;
    }
    
    if (confirm(`Are you sure you want to cleanup ${selected.length} pending order(s)? This action cannot be undone.`)) {
        const orderIds = Array.from(selected).map(checkbox => checkbox.value);
        cleanupOrders(orderIds, 'pending_databundle_orders');
    }
}

function cleanupSelectedDelivered() {
    const selected = document.querySelectorAll('.delivered-checkbox:checked');
    if (selected.length === 0) {
        showMessage('Please select orders to cleanup', 'error');
        return;
    }
    
    if (confirm(`Are you sure you want to cleanup ${selected.length} delivered order(s)? This action cannot be undone.`)) {
        const orderIds = Array.from(selected).map(checkbox => checkbox.value);
        cleanupOrders(orderIds, 'completed_databundle_orders');
    }
}

function cleanupOrders(orderIds, sourceTable) {
    showMessage('Cleaning up orders...', 'info');
    
    fetch('pages/cleanup_orders.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'cleanup',
            order_ids: orderIds,
            source_table: sourceTable
        })
    })
    .then(response => {
        console.log('Response status:', response.status);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        if (data.success) {
            showMessage(data.message, 'success');
            // Reload the page to update the display
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Error cleaning up orders: ' + error.message, 'error');
    });
}

// Message display function
function showMessage(message, type) {
    // Create message element
    const messageDiv = document.createElement('div');
    messageDiv.className = `mb-6 p-4 rounded-lg ${type === 'success' ? 'bg-green-900/20 border border-green-500/30 text-green-200' : (type === 'error' ? 'bg-red-900/20 border border-red-500/30 text-red-200' : 'bg-yellow-900/20 border border-yellow-500/30 text-yellow-200')}`;
    messageDiv.innerHTML = message;
    
    // Insert at the top of the page content
    const pageContent = document.querySelector('.p-6');
    if (pageContent) {
        pageContent.insertBefore(messageDiv, pageContent.firstChild);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (messageDiv.parentNode) {
                messageDiv.parentNode.removeChild(messageDiv);
            }
        }, 5000);
    }
}
</script>