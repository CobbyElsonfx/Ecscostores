<?php
// Automated order status checker
require_once "config.php";
require_once "app/classes/ExternalAPIService.php";

$logFile = "logs/order_status_check.log";

function logStatusCheck($message) {
    global $logFile;
    $timestamp = date("Y-m-d H:i:s");
    $logEntry = "[$timestamp] $message\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

logStatusCheck("Starting automated status check");

// Get orders that need status checking
$stmt = $conn->prepare("
    SELECT id, external_transaction_id, beneficiary_number, package_size, status, network_type
    FROM agent_orders 
    WHERE external_transaction_id IS NOT NULL 
    AND external_transaction_id != ''
    AND status IN ('processing', 'pending')
    AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY created_at DESC 
    LIMIT 20
");

$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

logStatusCheck("Found " . count($orders) . " orders to check");

foreach ($orders as $order) {
    try {
        $apiService = new ExternalAPIService($order["network_type"]);
        $statusResponse = $apiService->checkTransactionStatus($order["external_transaction_id"]);
        
        if ($statusResponse["success"]) {
            $externalStatus = $statusResponse["data"]["status"] ?? "unknown";
            
            $status_mapping = [
                "completed" => "delivered",
                "success" => "delivered",
                "delivered" => "delivered", 
                "failed" => "failed",
                "error" => "failed",
                "cancelled" => "cancelled",
                "refunded" => "refunded",
                "pending" => "processing",
                "processing" => "processing"
            ];
            
            $newStatus = $status_mapping[strtolower($externalStatus)] ?? "processing";
            
            if ($order["status"] !== $newStatus) {
                $updateStmt = $conn->prepare("UPDATE agent_orders SET status = ?, status_updated_at = NOW() WHERE id = ?");
                $updateStmt->bind_param("si", $newStatus, $order["id"]);
                $updateStmt->execute();
                $updateStmt->close();
                
                logStatusCheck("Order {$order["id"]} status updated: {$order["status"]} -> $newStatus");
            }
        } else {
            logStatusCheck("Failed to check order {$order["id"]}: " . ($statusResponse["error"] ?? "Unknown error"));
        }
    } catch (Exception $e) {
        logStatusCheck("Error checking order {$order["id"]}: " . $e->getMessage());
    }
    
    // Small delay to avoid overwhelming the API
    usleep(500000); // 0.5 seconds
}

logStatusCheck("Automated status check completed");
?>