<?php
/**
 * Cleanup Expired Registration Orders
 * Run this script via cron job to automatically expire old pending registrations
 * Recommended: Run every hour or daily
 */

require_once 'config.php';

// Set timezone
date_default_timezone_set('Africa/Accra');

// Configuration
$expiry_hours = 24; // Orders pending for more than 24 hours will be cancelled
$log_file = __DIR__ . '/logs/registration_cleanup.log';

// Ensure logs directory exists
if (!is_dir(__DIR__ . '/logs')) {
    mkdir(__DIR__ . '/logs', 0755, true);
}

// Log function
function logMessage($message) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] $message" . PHP_EOL;
    file_put_contents($log_file, $logEntry, FILE_APPEND);
    echo $logEntry;
}

logMessage("Starting registration orders cleanup...");

try {
    // Find expired pending orders
    $check_stmt = $conn->prepare("
        SELECT id, order_reference, email, username, created_at 
        FROM registration_orders 
        WHERE status = 'pending' 
        AND created_at < DATE_SUB(NOW(), INTERVAL ? HOUR)
    ");
    $check_stmt->bind_param("i", $expiry_hours);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $expired_orders = $result->fetch_all(MYSQLI_ASSOC);
    $check_stmt->close();
    
    $count = count($expired_orders);
    logMessage("Found $count expired pending registration orders (older than $expiry_hours hours)");
    
    if ($count > 0) {
        // Update expired orders to 'cancelled'
        $update_stmt = $conn->prepare("
            UPDATE registration_orders 
            SET status = 'cancelled', updated_at = NOW() 
            WHERE status = 'pending' 
            AND created_at < DATE_SUB(NOW(), INTERVAL ? HOUR)
        ");
        $update_stmt->bind_param("i", $expiry_hours);
        
        if ($update_stmt->execute()) {
            $updated = $update_stmt->affected_rows;
            logMessage("Successfully cancelled $updated expired registration orders");
            
            // Log details of cancelled orders
            foreach ($expired_orders as $order) {
                $age = (time() - strtotime($order['created_at'])) / 3600; // hours
                logMessage(sprintf(
                    "Cancelled: %s | Email: %s | Username: %s | Age: %.1f hours",
                    $order['order_reference'],
                    $order['email'],
                    $order['username'],
                    $age
                ));
            }
        } else {
            logMessage("Error updating orders: " . $update_stmt->error);
        }
        $update_stmt->close();
    } else {
        logMessage("No expired orders to clean up");
    }
    
    // Statistics
    $stats_stmt = $conn->prepare("
        SELECT 
            status, 
            COUNT(*) as count,
            SUM(fee_amount) as total_amount
        FROM registration_orders 
        GROUP BY status
    ");
    $stats_stmt->execute();
    $stats_result = $stats_stmt->get_result();
    
    logMessage("Registration Orders Summary:");
    while ($stat = $stats_result->fetch_assoc()) {
        logMessage(sprintf(
            "  %s: %d orders (Total: GHS %.2f)",
            ucfirst($stat['status']),
            $stat['count'],
            $stat['total_amount']
        ));
    }
    $stats_stmt->close();
    
    logMessage("Cleanup completed successfully");
    
} catch (Exception $e) {
    logMessage("Error during cleanup: " . $e->getMessage());
    error_log("Registration cleanup error: " . $e->getMessage());
}

$conn->close();
?>

