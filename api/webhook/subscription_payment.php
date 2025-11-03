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
        
        // Update subscription order status
        $stmt = $conn->prepare("UPDATE subscription_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
        $stmt->bind_param("ss", $reference, $reference);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                error_log("Subscription order updated successfully: $reference");
                
                // Log the successful payment
                $log_message = "Subscription Payment successful - Reference: $reference, Amount: GHC $amount";
                error_log($log_message);
                
                // You can add additional logic here like:
                // - Send confirmation email to customer
                // - Notify admin of new paid order
                // - Update inventory
                
            } else {
                error_log("No subscription order found for reference: $reference");
            }
        } else {
            error_log("Error updating subscription order: " . $stmt->error);
        }
        $stmt->close();
        
    } elseif ($event_type === 'charge.failed') {
        $reference = $data['reference'];
        
        // Update order status to failed
        $stmt = $conn->prepare("UPDATE subscription_orders SET status = 'failed', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
        $stmt->bind_param("ss", $reference, $reference);
        $stmt->execute();
        $stmt->close();
        
        error_log("Subscription Payment failed for reference: $reference");
    }
}

http_response_code(200);
echo "OK";
?>




