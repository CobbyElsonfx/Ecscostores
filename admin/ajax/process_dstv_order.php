<?php
// Process DSTV Order AJAX Endpoint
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
$credentials_delivered = trim($_POST['credentials_delivered'] ?? '');
$admin_notes = trim($_POST['admin_notes'] ?? '');

if (empty($credentials_delivered)) {
    echo json_encode(['success' => false, 'message' => 'Credentials are required']);
    exit;
}

// Get order details first - allow processing orders with any status
$stmt = $conn->prepare("SELECT * FROM dstv_orders WHERE id = ?");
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
    // Update order with credentials and mark as completed
    $update_stmt = $conn->prepare("UPDATE dstv_orders SET credentials_delivered = ?, admin_notes = ?, status = 'completed', delivery_status = 'sent', updated_at = NOW() WHERE id = ?");
    $update_stmt->bind_param("ssi", $credentials_delivered, $admin_notes, $order_id);
    
    if (!$update_stmt->execute()) {
        throw new Exception("Failed to update order: " . $update_stmt->error);
    }
    $update_stmt->close();
    
    // Log the completion
    error_log("DSTV order completed: Order ID $order_id, Reference: " . $order['order_reference']);
    
    // Send notifications to customer
    require_once '../../app/classes/DSTVNotificationManager.php';
    $notificationManager = new DSTVNotificationManager($conn);
    
    $delivery_method = $order['delivery_method'] ?? 'both';
    $notification_sent = $notificationManager->sendCredentialsToCustomer(
        $order_id, 
        $credentials_delivered, 
        $delivery_method
    );
    
    if (!$notification_sent) {
        error_log("DSTV notification sending failed for order ID: $order_id");
    } else {
        error_log("DSTV notifications sent successfully for order ID: $order_id");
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
    
    error_log("Error processing DSTV order: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Error processing order: ' . $e->getMessage()
    ]);
}
?>






