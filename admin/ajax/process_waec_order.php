<?php
// Process WAEC Order AJAX Endpoint
require_once '../../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!isset($_POST['action']) || $_POST['action'] !== 'process_order') {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

if (!isset($_POST['order_id']) || !is_numeric($_POST['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

$order_id = intval($_POST['order_id']);
$pins_delivered = trim($_POST['pins_delivered'] ?? '');
$admin_notes = trim($_POST['admin_notes'] ?? '');

if (empty($pins_delivered)) {
    echo json_encode(['success' => false, 'message' => 'WAEC pins are required']);
    exit;
}

// Get order details first - allow processing orders with any status
$stmt = $conn->prepare("SELECT * FROM waec_orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

// Start transaction
$conn->begin_transaction();

try {
    // Update order with pins and mark as completed
    $update_stmt = $conn->prepare("UPDATE waec_orders SET pins_delivered = ?, admin_notes = ?, status = 'completed', delivery_status = 'sent', updated_at = NOW() WHERE id = ?");
    $update_stmt->bind_param("ssi", $pins_delivered, $admin_notes, $order_id);
    
    if (!$update_stmt->execute()) {
        throw new Exception("Failed to update order: " . $update_stmt->error);
    }
    $update_stmt->close();
    
    // If pins are provided, mark them as used in the waec_pins table
    if (!empty($pins_delivered)) {
        // Parse pins (format: SERIAL|PIN or SERIAL PIN or just PIN)
        $pin_lines = preg_split('/[\n,\r]+/', $pins_delivered);
        
        foreach ($pin_lines as $pin_entry) {
            $pin_entry = trim($pin_entry);
            if (empty($pin_entry)) continue;
            
            // Extract PIN code (12 digits)
            $pin_code = '';
            if (preg_match('/[\s\|]+(\d{12})$/', $pin_entry, $matches)) {
                // Format: SERIAL|PIN or SERIAL PIN
                $pin_code = $matches[1];
            } elseif (preg_match('/^(\d{12})$/', $pin_entry)) {
                // Just PIN
                $pin_code = $pin_entry;
            }
            
            if (!empty($pin_code)) {
                $pin_stmt = $conn->prepare("UPDATE waec_pins SET is_used = 1, order_id = ?, used_at = NOW() WHERE pin_code = ? AND is_used = 0");
                $pin_stmt->bind_param("is", $order_id, $pin_code);
                $pin_stmt->execute();
                $pin_stmt->close();
            }
        }
    }
    
    // Log the completion
    error_log("WAEC order completed: Order ID $order_id, Reference: " . $order['order_reference']);
    
    // Send notifications to customer
    require_once '../../app/classes/WAECNotificationManager.php';
    $notificationManager = new WAECNotificationManager($conn);
    
    $delivery_method = $order['delivery_method'] ?? 'both';
    $notification_sent = $notificationManager->sendPinsToCustomer(
        $order_id, 
        $pins_delivered, 
        $delivery_method
    );
    
    if (!$notification_sent) {
        error_log("WAEC notification sending failed for order ID: $order_id");
    } else {
        error_log("WAEC notifications sent successfully for order ID: $order_id");
    }
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Order processed successfully',
        'order_id' => $order_id
    ]);
    
} catch (Exception $e) {
    // Rollback transaction
    $conn->rollback();
    
    error_log("Error processing WAEC order: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Error processing order: ' . $e->getMessage()
    ]);
}
?>






