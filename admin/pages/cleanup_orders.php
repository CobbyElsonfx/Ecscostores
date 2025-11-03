<?php
// Start output buffering to prevent any output before JSON
ob_start();

// Set JSON header first
header('Content-Type: application/json');

// Set error reporting to prevent HTML error output
error_reporting(0);
ini_set('display_errors', 0);

try {
    session_start();
    require_once '../config.php';
    require_once '../app/classes/AdminAuth.php';

    $adminAuth = new AdminAuth($conn);
    
    // Check database connection
    if (!$conn || mysqli_connect_error()) {
        throw new Exception('Database connection failed: ' . mysqli_connect_error());
    }
} catch (Exception $e) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'System error: ' . $e->getMessage()]);
    exit;
}

// Check if admin is authenticated (for AJAX requests, return JSON error instead of redirect)
if (!$adminAuth->isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please login']);
    exit;
}

// Check session timeout (2 hours)
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 7200) {
    $adminAuth->logout();
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session expired - Please login again']);
    exit;
}

// Get admin info (with validation)
$admin_id = $_SESSION['admin_id'] ?? null;
$admin_username = $_SESSION['admin_username'] ?? null;

if (!$admin_id || !$admin_username) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid session - Please login again']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Validate JSON input
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit;
}

$action = $input['action'] ?? '';
$order_ids = $input['order_ids'] ?? [];
$source_table = $input['source_table'] ?? '';

if (empty($action) || empty($order_ids) || empty($source_table)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

// Validate source table to prevent SQL injection
$allowed_tables = ['pending_databundle_orders', 'completed_databundle_orders'];
if (!in_array($source_table, $allowed_tables)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid source table']);
    exit;
}

// Validate order_ids are integers
foreach ($order_ids as $order_id) {
    if (!is_numeric($order_id) || $order_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid order ID: ' . $order_id]);
        exit;
    }
}

$conn->begin_transaction();

try {
    $cleaned_count = 0;
    
    foreach ($order_ids as $order_id) {
        // Get the order from source table (using prepared statement with table name validation)
        $select_sql = "SELECT * FROM `$source_table` WHERE id = ?";
        $select_stmt = $conn->prepare($select_sql);
        if (!$select_stmt) {
            throw new Exception("Failed to prepare SELECT statement: " . $conn->error);
        }
        
        $select_stmt->bind_param("i", $order_id);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        
        if ($result->num_rows > 0) {
            $order = $result->fetch_assoc();
            
            // Prepare variables for bind_param (must be variables, not expressions)
            $verified_id = isset($order['verified_id']) ? $order['verified_id'] : null;
            $external_transaction_id = $order['external_transaction_id'] ?? null;
            $api_response_data = $order['api_response_data'] ?? null;
            
            // For required timestamp fields, use current time if null or invalid
            $payment_verified_at = (!empty($order['payment_verified_at']) && $order['payment_verified_at'] !== '0000-00-00 00:00:00') 
                ? $order['payment_verified_at'] : date('Y-m-d H:i:s');
            $processed_at = (!empty($order['processed_at']) && $order['processed_at'] !== '0000-00-00 00:00:00') 
                ? $order['processed_at'] : date('Y-m-d H:i:s');
            $created_at = (!empty($order['created_at']) && $order['created_at'] !== '0000-00-00 00:00:00') 
                ? $order['created_at'] : date('Y-m-d H:i:s');
            
            // Insert into cleanup table
            $insert_sql = "INSERT INTO cleanup_databundle_orders (
                original_id, verified_id, momo_name, momo_number, package, package_mb, 
                amount_paid, reference, megabytes, received, network_type, 
                external_transaction_id, api_response_data, status, 
                payment_verified_at, processed_at, cleaned_at, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)";
            
            $insert_stmt = $conn->prepare($insert_sql);
            if (!$insert_stmt) {
                throw new Exception("Failed to prepare INSERT statement: " . $conn->error);
            }
            
            // Prepare all variables for bind_param (must be variables, not expressions)
            $original_id = $order['id'];
            $momo_name = $order['momo_name'];
            $momo_number = $order['momo_number'];
            $package = $order['package'];
            $package_mb = $order['package_mb'];
            $amount_paid = $order['amount_paid'];
            $reference = $order['reference'];
            $megabytes = $order['megabytes'];
            $received = $order['received'];
            $network_type = $order['network_type'];
            $status = $order['status'] ?? 'delivered';
            
            $insert_stmt->bind_param("iissssdsiisssssss", 
                $original_id,
                $verified_id,
                $momo_name,
                $momo_number,
                $package,
                $package_mb,
                $amount_paid,
                $reference,
                $megabytes,
                $received,
                $network_type,
                $external_transaction_id,
                $api_response_data,
                $status,
                $payment_verified_at,
                $processed_at,
                $created_at
            );
            
            if ($insert_stmt->execute()) {
                // Delete from source table (using prepared statement with table name validation)
                $delete_sql = "DELETE FROM `$source_table` WHERE id = ?";
                $delete_stmt = $conn->prepare($delete_sql);
                if (!$delete_stmt) {
                    throw new Exception("Failed to prepare DELETE statement: " . $conn->error);
                }
                
                $delete_stmt->bind_param("i", $order_id);
                if ($delete_stmt->execute()) {
                    $cleaned_count++;
                } else {
                    error_log("Failed to delete from source table: " . $delete_stmt->error);
                }
                $delete_stmt->close();
            } else {
                error_log("Failed to insert into cleanup table: " . $insert_stmt->error);
                error_log("Order data: " . json_encode($order));
            }
            $insert_stmt->close();
        }
        $select_stmt->close();
    }
    
    $conn->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => "Successfully cleaned up $cleaned_count order(s)",
        'cleaned_count' => $cleaned_count
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    error_log("Cleanup error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error cleaning up orders: ' . $e->getMessage()]);
}

// Clean output buffer and ensure only JSON is sent
ob_end_clean();
?>
