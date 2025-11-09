<?php
// Subscription Payment Webhook Handler
require_once '../../config.php';
require_once '../../config_paystack.php';

// Get the raw POST data
$input = file_get_contents('php://input');
$event = json_decode($input, true);

// SECURITY: Verify the webhook signature
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
if (empty($signature)) {
    http_response_code(400);
    error_log('Subscription Payment Webhook: Missing signature');
    exit('Missing signature');
}

$expected = hash_hmac('sha512', $input, $PAYSTACK_SECRET_KEY);
if (!hash_equals($expected, $signature)) {
    http_response_code(403);
    error_log('Subscription Payment Webhook: Invalid signature');
    exit('Invalid signature');
}

if ($event && isset($event['event'])) {
    $event_type = $event['event'];
    $data = $event['data'];
    
    if ($event_type === 'charge.success') {
        $reference = $data['reference'];
        $status = $data['status'];
        $amount = $data['amount'] / 100; // Convert from pesewas to cedis (GHS)
        
        // SECURITY: Check if order exists and get current status
        $stmt = $conn->prepare("SELECT id, customer_email, customer_phone, customer_name, delivery_method, status FROM subscription_orders WHERE order_reference = ?");
        $stmt->bind_param("s", $reference);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            error_log("Paystack Webhook: Subscription order $reference not found");
            $stmt->close();
            http_response_code(200);
            echo "OK";
            exit;
        }
        
        $order = $result->fetch_assoc();
        $stmt->close();
        
        // SECURITY: Check if already paid/completed to prevent duplicates
        if ($order['status'] === 'paid' || $order['status'] === 'completed') {
            error_log("Paystack Webhook: Subscription order $reference already paid/completed - preventing duplicate");
            http_response_code(200);
            echo "OK";
            exit;
        }
        
        // SECURITY: Only process if status is pending
        if ($order['status'] !== 'pending') {
            error_log("Paystack Webhook: Subscription order $reference has status '{$order['status']}' - skipping");
            http_response_code(200);
            echo "OK";
            exit;
        }
        
        // SECURITY: Use transaction with FOR UPDATE lock
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE lock to prevent race conditions
            $checkStmt = $conn->prepare("SELECT id, status FROM subscription_orders WHERE order_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $reference);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkOrder = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkOrder && ($checkOrder['status'] === 'paid' || $checkOrder['status'] === 'completed')) {
                $conn->rollback();
                error_log("Paystack Webhook: Subscription order $reference already paid/completed (race condition) - preventing duplicate");
                http_response_code(200);
                echo "OK";
                exit;
            }
            
            // Update subscription order status
            $updateStmt = $conn->prepare("UPDATE subscription_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
            $updateStmt->bind_param("ss", $reference, $reference);
            
            if ($updateStmt->execute()) {
                $conn->commit();
                error_log("Paystack Webhook: Subscription order updated successfully: $reference");
                
                // Log the successful payment
                $log_message = "Subscription Payment successful - Reference: $reference, Amount: GHC $amount";
                error_log($log_message);
                
                // Send payment confirmation notification to customer
                require_once '../../app/classes/SubscriptionNotificationManager.php';
                $notificationManager = new SubscriptionNotificationManager($conn);
                
                // Send payment confirmation
                $notificationManager->sendPaymentConfirmation($order['id'], $amount, $reference);
                
            } else {
                $conn->rollback();
                error_log("Paystack Webhook: Error updating subscription order: " . $updateStmt->error);
            }
            $updateStmt->close();
            
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Paystack Webhook: Exception updating subscription order: " . $e->getMessage());
        }
        
    } elseif ($event_type === 'charge.failed') {
        $reference = $data['reference'];
        
        // SECURITY: Use transaction for failed payment update
        $conn->begin_transaction();
        try {
            // Check if order exists
            $checkStmt = $conn->prepare("SELECT id, status FROM subscription_orders WHERE order_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $reference);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkOrder = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkOrder && $checkOrder['status'] === 'pending') {
                // Update order status to failed
                $updateStmt = $conn->prepare("UPDATE subscription_orders SET status = 'failed', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
                $updateStmt->bind_param("ss", $reference, $reference);
                $updateStmt->execute();
                $updateStmt->close();
                
                $conn->commit();
                error_log("Paystack Webhook: Subscription Payment failed for reference: $reference");
            } else {
                $conn->rollback();
                error_log("Paystack Webhook: Subscription order $reference not found or already processed");
            }
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Paystack Webhook: Exception updating failed payment: " . $e->getMessage());
        }
    }
}

http_response_code(200);
echo "OK";
?>




