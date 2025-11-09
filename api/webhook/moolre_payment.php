<?php
/**
 * Moolre Payment Webhook Handler
 * Receives and processes payment notifications from Moolre
 * Documentation: https://docs.moolre.com
 */

require_once '../../config.php';
require_once '../../app/classes/MoolrePaymentService.php';
require_once '../../app/classes/BalanceHistory.php';
require_once '../../app/classes/NotificationManager.php';

use App\classes\BalanceHistory;

// Log incoming webhook
$webhookPayload = file_get_contents('php://input');
error_log('Moolre Webhook Received: ' . $webhookPayload);

// Parse JSON payload
$webhookData = json_decode($webhookPayload, true);

if (!$webhookData) {
    http_response_code(400);
    error_log('Moolre Webhook Error: Invalid JSON payload');
    echo json_encode(['status' => 'error', 'message' => 'Invalid payload']);
    exit;
}

// Initialize Moolre service
$moolreService = new MoolrePaymentService($conn);

// Extract data from nested structure (Moolre sends data in 'data' field)
// According to documentation: https://docs.moolre.com
$transactionData = $webhookData['data'] ?? $webhookData;

// Verify webhook authenticity (if secret is configured)
// Secret is in the data field according to Moolre documentation
$webhookSecret = getWebhookSecret();
if (!empty($webhookSecret)) {
    if (!$moolreService->verifyWebhook($transactionData, $webhookSecret)) {
        http_response_code(403);
        error_log('Moolre Webhook Error: Invalid secret');
        echo json_encode(['status' => 'error', 'message' => 'Invalid secret']);
        exit;
    }
}

// Extract webhook data from transactionData (nested data field)
$txStatus = intval($transactionData['txstatus'] ?? 0);
$externalRef = $transactionData['externalref'] ?? '';
$transactionId = $transactionData['transactionid'] ?? '';
$amount = floatval($transactionData['amount'] ?? 0);
$value = floatval($transactionData['value'] ?? 0); // Use 'value' - actual credited amount (amount minus fees)
$payer = $transactionData['payer'] ?? '';
$accountNumber = $transactionData['accountnumber'] ?? '';
$terminalId = $transactionData['terminalid'] ?? '';
$thirdPartyRef = $transactionData['thirdpartyref'] ?? '';
$timestamp = $transactionData['ts'] ?? '';

// Validate required fields
if (empty($externalRef)) {
    http_response_code(400);
    error_log('Moolre Webhook Error: Missing external reference');
    echo json_encode(['status' => 'error', 'message' => 'Missing external reference']);
    exit;
}

// Process based on transaction status
// According to Moolre docs: txstatus 1=Success, 0=Pending, 2=Failed
try {
    if ($txStatus == 1) {
        // Payment successful
        processSuccessfulPayment($conn, $transactionData);
        
        http_response_code(200);
        echo json_encode(['status' => 'success', 'message' => 'Webhook processed']);
        
    } elseif ($txStatus == 2) {
        // Payment failed
        processFailedPayment($conn, $transactionData);
        
        http_response_code(200);
        echo json_encode(['status' => 'success', 'message' => 'Failed payment recorded']);
        
    } else {
        // Payment pending (txstatus == 0)
        error_log("Moolre Webhook: Payment pending for reference: $externalRef");
        http_response_code(200);
        echo json_encode(['status' => 'success', 'message' => 'Pending payment noted']);
    }
    
} catch (Exception $e) {
    error_log('Moolre Webhook Processing Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Processing failed']);
}

/**
 * Process successful payment
 */
function processSuccessfulPayment($conn, $data) {
    $externalRef = $data['externalref'];
    $transactionId = $data['transactionid'] ?? '';
    // Use 'value' field - this is the actual credited amount (amount minus fees)
    // According to Moolre docs: value = actual amount credited, amount = amount before fees
    $amount = floatval($data['value'] ?? $data['amount'] ?? 0);
    
    if ($amount <= 0) {
        error_log("Moolre Webhook: Invalid amount ($amount) for reference: $externalRef");
        return;
    }
    
    // Check subscription_orders
    $stmt = $conn->prepare("SELECT id, customer_email, status FROM subscription_orders WHERE order_reference = ?");
    $stmt->bind_param("s", $externalRef);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        
        // SECURITY: Check if already paid to prevent duplicates
        if ($order['status'] === 'paid') {
            error_log("Moolre Webhook: Subscription order $externalRef already paid - preventing duplicate");
            $stmt->close();
            return;
        }
        
        // SECURITY: Use transaction
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE lock
            $checkStmt = $conn->prepare("SELECT id, status FROM subscription_orders WHERE order_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $externalRef);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkOrder = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkOrder && $checkOrder['status'] === 'paid') {
                $conn->rollback();
                error_log("Moolre Webhook: Subscription order $externalRef already paid (race condition) - preventing duplicate");
                $stmt->close();
                return;
            }
            
            $updateStmt = $conn->prepare("UPDATE subscription_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status != 'paid'");
            $updateStmt->bind_param("ss", $transactionId, $externalRef);
            $updateStmt->execute();
            $updateStmt->close();
            
            $conn->commit();
            
            // Send payment confirmation notification to customer
            require_once '../../app/classes/SubscriptionNotificationManager.php';
            $notificationManager = new SubscriptionNotificationManager($conn);
            $notificationManager->sendPaymentConfirmation($order['id'], $amount, $externalRef);
            
            error_log("Moolre Webhook: Updated subscription order $externalRef");
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Moolre Webhook: Error updating subscription order: " . $e->getMessage());
        }
        
        $stmt->close();
        return;
    }
    $stmt->close();
    
    // Check service_orders
    $stmt = $conn->prepare("SELECT id, customer_email, status FROM service_orders WHERE order_reference = ?");
    $stmt->bind_param("s", $externalRef);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        
        // SECURITY: Check if already paid/completed to prevent duplicates
        if ($order['status'] === 'paid' || $order['status'] === 'completed') {
            error_log("Moolre Webhook: Service order $externalRef already paid/completed - preventing duplicate");
            $stmt->close();
            return;
        }
        
        // SECURITY: Use transaction
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE lock
            $checkStmt = $conn->prepare("SELECT id, status FROM service_orders WHERE order_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $externalRef);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkOrder = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkOrder && ($checkOrder['status'] === 'paid' || $checkOrder['status'] === 'completed')) {
                $conn->rollback();
                error_log("Moolre Webhook: Service order $externalRef already paid/completed (race condition) - preventing duplicate");
                $stmt->close();
                return;
            }
            
            // Try 'paid' first, if it fails due to column constraint, try 'completed'
            $updateStmt = $conn->prepare("UPDATE service_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status != 'paid' AND status != 'completed'");
            $updateStmt->bind_param("ss", $transactionId, $externalRef);
            
            if ($updateStmt->execute()) {
                $conn->commit();
                error_log("Moolre Webhook: Service order updated successfully: $externalRef");
            } else {
                $error_msg = $updateStmt->error;
                $updateStmt->close();
                
                // If 'paid' status is not allowed, try 'completed' instead
                if (strpos($error_msg, 'status') !== false || strpos($error_msg, 'Data truncated') !== false) {
                    error_log("Moolre Webhook: Service order status 'paid' not allowed, trying 'completed' instead: $externalRef");
                    $updateStmt = $conn->prepare("UPDATE service_orders SET status = 'completed', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
                    $updateStmt->bind_param("ss", $transactionId, $externalRef);
                    
                    if ($updateStmt->execute()) {
                        $conn->commit();
                        error_log("Moolre Webhook: Service order updated successfully with 'completed' status: $externalRef");
                    } else {
                        $conn->rollback();
                        error_log("Moolre Webhook: Error updating service order (tried 'completed'): " . $updateStmt->error);
                        throw new Exception("Failed to update service order status");
                    }
                    $updateStmt->close();
                } else {
                    $conn->rollback();
                    error_log("Moolre Webhook: Error updating service order: " . $error_msg);
                    throw new Exception("Failed to update service order: " . $error_msg);
                }
            }
            $updateStmt->close();
            
            // Send notification (outside transaction)
            sendPaymentNotification($conn, $order['customer_email'], 'service', $amount, $transactionId);
            
            error_log("Moolre Webhook: Updated service order $externalRef");
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Moolre Webhook: Error updating service order: " . $e->getMessage());
        }
        
        $stmt->close();
        return;
    }
    $stmt->close();
    
    // Check afa_registrations (agent)
    $stmt = $conn->prepare("SELECT id, user_id FROM afa_registrations WHERE payment_reference = ? AND payment_status != 'paid'");
    $stmt->bind_param("s", $externalRef);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $registration = $result->fetch_assoc();
        // SECURITY: Use transaction and check for duplicates
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE to prevent race conditions
            $checkStmt = $conn->prepare("SELECT id, payment_status FROM afa_registrations WHERE payment_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $externalRef);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkReg = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkReg && $checkReg['payment_status'] === 'paid') {
                $conn->rollback();
                error_log("Moolre Webhook: AFA registration $externalRef already paid - preventing duplicate");
                return;
            }
            
            $updateStmt = $conn->prepare("UPDATE afa_registrations SET payment_status = 'paid', moolre_transaction_id = ?, updated_at = NOW() WHERE payment_reference = ? AND payment_status != 'paid'");
            $updateStmt->bind_param("ss", $transactionId, $externalRef);
            $updateStmt->execute();
            $updateStmt->close();
            
            $conn->commit();
            error_log("Moolre Webhook: Updated AFA registration $externalRef");
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Moolre Webhook: Error updating AFA registration: " . $e->getMessage());
        }
        
        $stmt->close();
        return;
    }
    $stmt->close();
    
    // Check public_afa_registrations
    $stmt = $conn->prepare("SELECT id FROM public_afa_registrations WHERE payment_reference = ? AND payment_status != 'paid'");
    $stmt->bind_param("s", $externalRef);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $registration = $result->fetch_assoc();
        // SECURITY: Use transaction and check for duplicates
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE to prevent race conditions
            $checkStmt = $conn->prepare("SELECT id, payment_status FROM public_afa_registrations WHERE payment_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $externalRef);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkReg = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkReg && $checkReg['payment_status'] === 'paid') {
                $conn->rollback();
                error_log("Moolre Webhook: Public AFA registration $externalRef already paid - preventing duplicate");
                return;
            }
            
            $updateStmt = $conn->prepare("UPDATE public_afa_registrations SET payment_status = 'paid', updated_at = NOW() WHERE payment_reference = ? AND payment_status != 'paid'");
            $updateStmt->bind_param("s", $externalRef);
            $updateStmt->execute();
            $updateStmt->close();
            
            $conn->commit();
            error_log("Moolre Webhook: Updated public AFA registration $externalRef");
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Moolre Webhook: Error updating public AFA registration: " . $e->getMessage());
        }
        
        $stmt->close();
        return;
    }
    $stmt->close();
    
    // Check orders_payments (topups)
    // SECURITY: Check if payment_reference column exists
    $checkColumn = $conn->query("SHOW COLUMNS FROM orders_payments LIKE 'payment_reference'");
    $hasPaymentRefColumn = $checkColumn && $checkColumn->num_rows > 0;
    
    if ($hasPaymentRefColumn) {
        $stmt = $conn->prepare("SELECT id, user_id, payment_status FROM orders_payments WHERE payment_reference = ?");
        $stmt->bind_param("s", $externalRef);
    } else {
        $stmt = $conn->prepare("SELECT id, user_id, payment_status FROM orders_payments WHERE id = ?");
        $stmt->bind_param("i", intval($externalRef));
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $payment = $result->fetch_assoc();
        
        // SECURITY: Check if already processed to prevent duplicates
        if ($payment['payment_status'] === 'completed') {
            error_log("Moolre Webhook: Payment $externalRef already processed - preventing duplicate");
            $stmt->close();
            return;
        }
        
        $userId = $payment['user_id'];
        $paymentId = $payment['id'];
        
        // SECURITY: Use transaction to ensure atomicity
        $conn->begin_transaction();
        try {
            // Re-check within transaction with FOR UPDATE lock to prevent race conditions
            if ($hasPaymentRefColumn) {
                $checkStmt = $conn->prepare("SELECT id, payment_status FROM orders_payments WHERE payment_reference = ? FOR UPDATE");
                $checkStmt->bind_param("s", $externalRef);
            } else {
                $checkStmt = $conn->prepare("SELECT id, payment_status FROM orders_payments WHERE id = ? FOR UPDATE");
                $checkStmt->bind_param("i", $paymentId);
            }
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkPayment = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkPayment && $checkPayment['payment_status'] === 'completed') {
                $conn->rollback();
                error_log("Moolre Webhook: Payment $externalRef already processed (race condition) - preventing duplicate");
                $stmt->close();
                return;
            }
            
            // Get current balance with lock
            $balanceStmt = $conn->prepare("SELECT balance FROM agents WHERE id = ? FOR UPDATE");
            $balanceStmt->bind_param("i", $userId);
            $balanceStmt->execute();
            $balanceResult = $balanceStmt->get_result();
            $currentBalance = $balanceResult->fetch_assoc()['balance'];
            $balanceStmt->close();
            
            // Update user balance
            $updateStmt = $conn->prepare("UPDATE agents SET balance = balance + ? WHERE id = ?");
            $updateStmt->bind_param("di", $amount, $userId);
            $updateStmt->execute();
            $updateStmt->close();
            
            // Update payment status
            if ($hasPaymentRefColumn) {
                $updateStmt = $conn->prepare("UPDATE orders_payments SET payment_status = 'completed', payment_method = 'moolre', payment_reference = ? WHERE id = ? AND payment_status != 'completed'");
                $updateStmt->bind_param("si", $transactionId, $paymentId);
            } else {
                $updateStmt = $conn->prepare("UPDATE orders_payments SET payment_status = 'completed', payment_method = 'moolre' WHERE id = ? AND payment_status != 'completed'");
                $updateStmt->bind_param("i", $paymentId);
            }
            $updateStmt->execute();
            $updateStmt->close();
            
            // Log balance history
            BalanceHistory::log($conn, $userId, $amount, 'topup', null, $transactionId);
            
            // Commit transaction
            $conn->commit();
            
            // Send notification (outside transaction)
            $notificationManager = new NotificationManager($conn);
            $notificationManager->createNotification(
                $userId,
                'Payment Successful',
                "Your account has been credited with GHS " . number_format($amount, 2) . " via Moolre Mobile Money.",
                'success'
            );
            
            error_log("Moolre Webhook: Updated topup payment $externalRef - User: $userId, Amount: $amount");
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Moolre Webhook: Error processing topup: " . $e->getMessage());
            throw $e;
        }
        
        $stmt->close();
        return;
    }
    $stmt->close();
    
    error_log("Moolre Webhook: No matching order found for reference: $externalRef");
}

/**
 * Process failed payment
 */
function processFailedPayment($conn, $data) {
    $externalRef = $data['externalref'];
    $transactionId = $data['transactionid'] ?? '';
    
    // Update various order tables to mark as failed
    $tables = [
        'subscription_orders' => 'order_reference',
        'service_orders' => 'order_reference',
        'afa_registrations' => 'payment_reference'
    ];
    
    foreach ($tables as $table => $refColumn) {
        $stmt = $conn->prepare("UPDATE $table SET status = 'failed', payment_reference = ?, updated_at = NOW() WHERE $refColumn = ?");
        if ($stmt) {
            $stmt->bind_param("ss", $transactionId, $externalRef);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    error_log("Moolre Webhook: Payment failed for reference: $externalRef");
}

/**
 * Send payment notification
 */
function sendPaymentNotification($conn, $email, $type, $amount, $transactionId) {
    try {
        // You can implement email notification here
        error_log("Payment notification sent to $email for $type: GHS $amount (Txn: $transactionId)");
    } catch (Exception $e) {
        error_log("Failed to send payment notification: " . $e->getMessage());
    }
}

/**
 * Get webhook secret from configuration
 */
function getWebhookSecret() {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT config_value FROM payment_config WHERE config_key = 'moolre_webhook_secret'");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        return $row ? $row['config_value'] : '';
    } catch (Exception $e) {
        error_log('Error getting webhook secret: ' . $e->getMessage());
        return '';
    }
}

