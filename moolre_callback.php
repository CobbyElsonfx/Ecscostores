<?php
/**
 * Moolre Payment Callback Handler
 * Handles both POST (webhook from Moolre) and GET (user redirect) requests
 * Documentation: https://docs.moolre.com
 */

require_once 'config.php';
require_once 'app/classes/MoolrePaymentService.php';
require_once 'app/classes/BalanceHistory.php';
use App\classes\BalanceHistory;

// Handle POST request (webhook from Moolre)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Get webhook payload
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
    
    // Validate required fields
    if (empty($externalRef)) {
        http_response_code(400);
        error_log('Moolre Webhook Error: Missing external reference');
        echo json_encode(['status' => 'error', 'message' => 'Missing external reference']);
        exit;
    }
    
    // Process based on transaction status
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
            // Payment pending
            http_response_code(200);
            echo json_encode(['status' => 'success', 'message' => 'Pending payment noted']);
        }
        
    } catch (Exception $e) {
        error_log('Moolre Webhook Processing Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Processing failed']);
    }
    
    exit;
}

// Handle GET request (user redirect after payment)
// Note: POST requests are handled above and exit early, so we only reach here for GET requests
$reference = isset($_GET['ref']) ? trim($_GET['ref']) : '';
$callbackEmail = isset($_GET['email']) ? trim($_GET['email']) : '';
$callbackUserId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

// If no reference in GET, try other parameter names Moolre might use
if (empty($reference)) {
    // Check common parameter names Moolre might use
    $reference = isset($_GET['externalref']) ? trim($_GET['externalref']) : '';
}
if (empty($reference)) {
    $reference = isset($_GET['transactionid']) ? trim($_GET['transactionid']) : '';
}
if (empty($reference)) {
    $reference = isset($_GET['reference']) ? trim($_GET['reference']) : '';
}

// If we have a transaction ID but no reference, we can try to look it up via Moolre API
// But first, let's log the issue for debugging
if (empty($reference)) {
    $transactionId = isset($_GET['transactionid']) ? trim($_GET['transactionid']) : '';
    error_log('Moolre callback: Missing reference parameter. GET params: ' . json_encode($_GET) . ', TransactionID: ' . $transactionId);
    
    // If we have transaction ID, we might be able to look it up, but it's not ideal
    // For now, show a helpful error message
    http_response_code(400);
    die('Invalid callback - missing reference. Please contact support with your transaction details. Transaction ID: ' . htmlspecialchars($transactionId ?: 'N/A'));
}

// Initialize Moolre service
$moolreService = new MoolrePaymentService($conn);

// Check payment status using the status endpoint
$statusResult = $moolreService->checkPaymentStatus($reference);

$pageTitle = 'Payment Verification';
$isSuccess = false;
$message = '';
$transactionDetails = [];

if ($statusResult['success'] && isset($statusResult['data'])) {
    $data = $statusResult['data'];
    $txStatus = $data['txstatus'] ?? 0;
    
    if ($txStatus == 1) {
        // Payment successful
        $isSuccess = true;
        $message = 'Your payment was successful!';
        $transactionDetails = $data;
        
        // Update the corresponding order based on the reference and get redirect URL
        $redirectUrl = updateOrderStatus($conn, $reference, 'paid', $data);
        
        // Redirect to appropriate success page if found
        if ($redirectUrl) {
            header('Location: ' . $redirectUrl);
            exit;
        }
        
    } elseif ($txStatus == 2) {
        // Payment failed
        $message = 'Payment failed. Please try again.';
    } else {
        // Payment pending
        $message = 'Payment is still being processed. Please wait...';
    }
} else {
    $message = 'Unable to verify payment status. Please contact support with reference: ' . htmlspecialchars($reference);
}

/**
 * Update order status based on reference and return redirect URL
 * @return string|null Redirect URL or null if no order found
 */
function updateOrderStatus($conn, $reference, $status, $transactionData) {
    // Check if it's a topup transaction FIRST (in orders_payments)
    // This should be checked early since topups are common and need fast processing
    $stmt = $conn->prepare("SELECT id, user_id, total_amount, payment_status FROM orders_payments WHERE payment_reference = ?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $result = $stmt->get_result();
    $payment = $result->fetch_assoc();
    $stmt->close();
    
    if ($result->num_rows > 0 && $payment) {
        // Record exists - process normally
        // SECURITY: Check if already processed
        if ($payment['payment_status'] !== 'completed') {
            $userId = $payment['user_id'];
            // Use 'value' field - this is the actual credited amount (amount minus fees)
            // According to Moolre docs: value = actual amount credited, amount = amount before fees
            $amount = floatval($transactionData['value'] ?? $transactionData['amount'] ?? $payment['total_amount']);
            $paymentId = $payment['id'];
            
            $conn->begin_transaction();
            try {
                // Re-check with FOR UPDATE lock
                $checkStmt = $conn->prepare("SELECT id, payment_status FROM orders_payments WHERE id = ? FOR UPDATE");
                $checkStmt->bind_param("i", $paymentId);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkPayment = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($checkPayment && $checkPayment['payment_status'] !== 'completed') {
                    // Get balance with lock
                    $balanceStmt = $conn->prepare("SELECT balance FROM agents WHERE id = ? FOR UPDATE");
                    $balanceStmt->bind_param("i", $userId);
                    $balanceStmt->execute();
                    $balanceResult = $balanceStmt->get_result();
                    $balanceStmt->close();
                    
                    // Update user balance
                    $updateStmt = $conn->prepare("UPDATE agents SET balance = balance + ? WHERE id = ?");
                    $updateStmt->bind_param("di", $amount, $userId);
                    $updateStmt->execute();
                    $updateStmt->close();
                    
                    // Update payment status
                    $updateStmt = $conn->prepare("UPDATE orders_payments SET payment_status = 'completed', payment_method = 'moolre', payment_reference = ? WHERE id = ? AND payment_status != 'completed'");
                    $txId = $transactionData['transactionid'] ?? '';
                    $updateStmt->bind_param("si", $txId, $paymentId);
                    $updateStmt->execute();
                    $updateStmt->close();
                    
                    // Log balance history
                    require_once 'app/classes/BalanceHistory.php';
                    BalanceHistory::log($conn, $userId, $amount, 'topup', null, $txId);
                    
                    $conn->commit();
                    error_log("Moolre callback: Topup processed successfully - Reference: $reference, User: $userId, Amount: $amount");
                } else {
                    $conn->rollback();
                    error_log("Moolre callback: Topup payment $reference already processed");
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Moolre callback: Error processing topup: " . $e->getMessage());
            }
        }
        
        $finalAmount = $amount ?? $payment['total_amount'];
        error_log("Moolre callback: Returning success URL for topup - Reference: $reference, Amount: $finalAmount");
        return 'user_index.php?topup=success&amount=' . urlencode(number_format($finalAmount, 2));
    }
    
    // Try different order tables based on reference prefix or payment type
    
    // Check WAEC orders
    $stmt = $conn->prepare("SELECT id, status FROM waec_orders WHERE order_reference = ?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        // SECURITY: Check if already paid
        if ($order['status'] !== 'paid') {
            $conn->begin_transaction();
            try {
                $checkStmt = $conn->prepare("SELECT id, status FROM waec_orders WHERE order_reference = ? FOR UPDATE");
                $checkStmt->bind_param("s", $reference);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkOrder = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($checkOrder && $checkOrder['status'] !== 'paid') {
                    $updateStmt = $conn->prepare("UPDATE waec_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status != 'paid'");
                    $paymentRef = $transactionData['transactionid'] ?? '';
                    $updateStmt->bind_param("ss", $paymentRef, $reference);
                    $updateStmt->execute();
                    $updateStmt->close();
                    $conn->commit();
                } else {
                    $conn->rollback();
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Moolre callback: Error updating WAEC order: " . $e->getMessage());
            }
        }
        $stmt->close();
        return 'waec_success.php?ref=' . urlencode($reference);
    }
    $stmt->close();
    
    // Check DSTV orders
    $stmt = $conn->prepare("SELECT id, status FROM dstv_orders WHERE order_reference = ?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        // SECURITY: Check if already paid
        if ($order['status'] !== 'paid') {
            $conn->begin_transaction();
            try {
                $checkStmt = $conn->prepare("SELECT id, status FROM dstv_orders WHERE order_reference = ? FOR UPDATE");
                $checkStmt->bind_param("s", $reference);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkOrder = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($checkOrder && $checkOrder['status'] !== 'paid') {
                    $updateStmt = $conn->prepare("UPDATE dstv_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status != 'paid'");
                    $paymentRef = $transactionData['transactionid'] ?? '';
                    $updateStmt->bind_param("ss", $paymentRef, $reference);
                    $updateStmt->execute();
                    $updateStmt->close();
                    $conn->commit();
                } else {
                    $conn->rollback();
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Moolre callback: Error updating DSTV order: " . $e->getMessage());
            }
        }
        $stmt->close();
        return 'dstv_success.php?ref=' . urlencode($reference);
    }
    $stmt->close();
    
    // Check registration_orders
    $stmt = $conn->prepare("SELECT id, status FROM registration_orders WHERE order_reference = ?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        // SECURITY: Check if already paid
        if ($order['status'] !== 'paid' && $order['status'] !== 'completed') {
            $conn->begin_transaction();
            try {
                $checkStmt = $conn->prepare("SELECT * FROM registration_orders WHERE order_reference = ? FOR UPDATE");
                $checkStmt->bind_param("s", $reference);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkOrder = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($checkOrder && $checkOrder['status'] !== 'paid' && $checkOrder['status'] !== 'completed') {
                    // Update registration order status
                    $updateStmt = $conn->prepare("UPDATE registration_orders SET status = 'paid', payment_reference = ?, payment_gateway = 'moolre', updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
                    $paymentRef = $transactionData['transactionid'] ?? '';
                    $updateStmt->bind_param("ss", $paymentRef, $reference);
                    $updateStmt->execute();
                    $updateStmt->close();
                    
                    // Create user account
                    $initial_balance = 0.00;
                    $create_user_stmt = $conn->prepare("INSERT INTO agents (username, email, password_hash, balance, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                    $create_user_stmt->bind_param("sssds", $checkOrder['username'], $checkOrder['email'], $checkOrder['password_hash'], $initial_balance, $checkOrder['role']);
                    
                    if ($create_user_stmt->execute()) {
                        // Mark registration as completed
                        $complete_reg_stmt = $conn->prepare("UPDATE registration_orders SET status = 'completed', updated_at = NOW() WHERE order_reference = ?");
                        $complete_reg_stmt->bind_param("s", $reference);
                        $complete_reg_stmt->execute();
                        $complete_reg_stmt->close();
                        
                        $conn->commit();
                        $create_user_stmt->close();
                        error_log("Registration completed successfully via Moolre: $reference");
                    } else {
                        $conn->rollback();
                        error_log("Error creating user account for registration: " . $create_user_stmt->error);
                        $create_user_stmt->close();
                    }
                } else {
                    $conn->rollback();
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Moolre callback: Error processing registration: " . $e->getMessage());
            }
        }
        $stmt->close();
        return 'registration_success.php?ref=' . urlencode($reference);
    }
    $stmt->close();
    
    // Check subscription_orders
    $stmt = $conn->prepare("SELECT id, status FROM subscription_orders WHERE order_reference = ?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        // SECURITY: Check if already paid
        if ($order['status'] !== 'paid') {
            $conn->begin_transaction();
            try {
                $checkStmt = $conn->prepare("SELECT id, status FROM subscription_orders WHERE order_reference = ? FOR UPDATE");
                $checkStmt->bind_param("s", $reference);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkOrder = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($checkOrder && $checkOrder['status'] !== 'paid' && $checkOrder['status'] !== 'completed') {
                    // Try different status values in order of preference
                    // subscription_orders ENUM: 'pending','paid','processing','completed','failed','cancelled'
                    $statusValues = ['paid', 'completed', 'processing'];
                    $updateSuccess = false;
                    $paymentRef = $transactionData['transactionid'] ?? '';
                    
                    foreach ($statusValues as $statusValue) {
                        $updateStmt = $conn->prepare("UPDATE subscription_orders SET status = ?, payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
                        $updateStmt->bind_param("sss", $statusValue, $paymentRef, $reference);
                        
                        if ($updateStmt->execute()) {
                    $conn->commit();
                            error_log("Moolre callback: Subscription order updated successfully with status '$statusValue': $reference");
                            $updateSuccess = true;
                            $updateStmt->close();
                            break;
                        } else {
                            $error_msg = $updateStmt->error;
                            $updateStmt->close();
                            
                            // If it's a status column issue, try next value
                            if (strpos($error_msg, 'status') !== false || strpos($error_msg, 'Data truncated') !== false) {
                                error_log("Moolre callback: Subscription order status '$statusValue' not allowed for reference $reference, trying next value...");
                                continue;
                            } else {
                                // If it's a different error (not status-related), break and handle
                                error_log("Moolre callback: Subscription order update failed with non-status error: $error_msg");
                                break;
                            }
                        }
                    }
                    
                    if ($updateSuccess) {
                        // Send payment confirmation notification to customer
                        require_once 'app/classes/SubscriptionNotificationManager.php';
                        $notificationManager = new SubscriptionNotificationManager($conn);
                        $amount = floatval($transactionData['value'] ?? $transactionData['amount'] ?? 0);
                        if ($amount > 0) {
                            $notificationManager->sendPaymentConfirmation($checkOrder['id'], $amount, $reference);
                        }
                    } else {
                        $conn->rollback();
                        error_log("Moolre callback: Error updating subscription order: All status values failed for reference $reference");
                    }
                } else {
                    $conn->rollback();
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Moolre callback: Error updating subscription order: " . $e->getMessage());
            }
        }
        $stmt->close();
        return 'subscription_success.php?ref=' . urlencode($reference);
    }
    $stmt->close();
    
    // Check service_orders
    $stmt = $conn->prepare("SELECT id, status FROM service_orders WHERE order_reference = ?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        // SECURITY: Check if already paid/completed
        if ($order['status'] !== 'paid' && $order['status'] !== 'completed') {
            $conn->begin_transaction();
            try {
                $checkStmt = $conn->prepare("SELECT id, status FROM service_orders WHERE order_reference = ? FOR UPDATE");
                $checkStmt->bind_param("s", $reference);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkOrder = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($checkOrder && $checkOrder['status'] !== 'paid' && $checkOrder['status'] !== 'completed') {
                    // Try different status values in order of preference
                    // service_orders ENUM: 'pending','processing','completed','failed','cancelled'
                    $statusValues = ['completed', 'processing'];
                    $updateSuccess = false;
                    $paymentRef = $transactionData['transactionid'] ?? '';
                    
                    foreach ($statusValues as $statusValue) {
                        $updateStmt = $conn->prepare("UPDATE service_orders SET status = ?, payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
                        $updateStmt->bind_param("sss", $statusValue, $paymentRef, $reference);
                        
                        if ($updateStmt->execute()) {
                    $conn->commit();
                            error_log("Moolre callback: Service order updated successfully with status '$statusValue': $reference");
                            $updateSuccess = true;
                            $updateStmt->close();
                            break;
                } else {
                            $error_msg = $updateStmt->error;
                            $updateStmt->close();
                            
                            // If it's a status column issue, try next value
                            if (strpos($error_msg, 'status') !== false || strpos($error_msg, 'Data truncated') !== false) {
                                error_log("Moolre callback: Service order status '$statusValue' not allowed for reference $reference, trying next value...");
                                continue;
                            } else {
                                // If it's a different error (not status-related), break and handle
                                error_log("Moolre callback: Service order update failed with non-status error: $error_msg");
                                break;
                            }
                        }
                    }
                    
                    if (!$updateSuccess) {
                        $conn->rollback();
                        error_log("Moolre callback: Error updating service order: All status values failed for reference $reference");
                    }
                } else {
                    $conn->rollback();
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Moolre callback: Error updating service order: " . $e->getMessage());
            }
        }
        $stmt->close();
        return 'subscription_success.php?ref=' . urlencode($reference);
    }
    $stmt->close();
    
    // Check afa_registrations (agent)
    $stmt = $conn->prepare("SELECT id, payment_status FROM afa_registrations WHERE payment_reference = ?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $registration = $result->fetch_assoc();
        // SECURITY: Check if already paid
        if ($registration['payment_status'] !== 'paid') {
            $conn->begin_transaction();
            try {
                $checkStmt = $conn->prepare("SELECT id, payment_status FROM afa_registrations WHERE payment_reference = ? FOR UPDATE");
                $checkStmt->bind_param("s", $reference);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkReg = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($checkReg && $checkReg['payment_status'] !== 'paid') {
                    $updateStmt = $conn->prepare("UPDATE afa_registrations SET payment_status = 'paid', moolre_transaction_id = ?, updated_at = NOW() WHERE payment_reference = ? AND payment_status != 'paid'");
                    $txId = $transactionData['transactionid'] ?? '';
                    $updateStmt->bind_param("ss", $txId, $reference);
                    $updateStmt->execute();
                    $updateStmt->close();
                    $conn->commit();
                } else {
                    $conn->rollback();
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Moolre callback: Error updating AFA registration: " . $e->getMessage());
            }
        }
        $stmt->close();
        return 'public_afa_success.php?ref=' . urlencode($reference);
    }
    $stmt->close();
    
    // Check public_afa_registrations
    $stmt = $conn->prepare("SELECT id, payment_status FROM public_afa_registrations WHERE payment_reference = ?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $registration = $result->fetch_assoc();
        // SECURITY: Check if already paid
        if ($registration['payment_status'] !== 'paid') {
            $conn->begin_transaction();
            try {
                $checkStmt = $conn->prepare("SELECT id, payment_status FROM public_afa_registrations WHERE payment_reference = ? FOR UPDATE");
                $checkStmt->bind_param("s", $reference);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkReg = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($checkReg && $checkReg['payment_status'] !== 'paid') {
                    $updateStmt = $conn->prepare("UPDATE public_afa_registrations SET payment_status = 'paid', updated_at = NOW() WHERE payment_reference = ? AND payment_status != 'paid'");
                    $updateStmt->bind_param("s", $reference);
                    $updateStmt->execute();
                    $updateStmt->close();
                    $conn->commit();
                } else {
                    $conn->rollback();
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Moolre callback: Error updating public AFA registration: " . $e->getMessage());
            }
        }
        $stmt->close();
        return 'public_afa_success.php?ref=' . urlencode($reference);
    }
    $stmt->close();
    
    // No matching order found
    return null;
}

/**
 * Process successful payment (for webhook)
 */
function processSuccessfulPayment($conn, $data) {
    $externalRef = $data['externalref'] ?? '';
    $transactionId = $data['transactionid'] ?? '';
    // Use 'value' field - this is the actual credited amount (amount minus fees)
    // According to Moolre docs: value = actual amount credited, amount = amount before fees
    $amount = floatval($data['value'] ?? $data['amount'] ?? 0);
    
    if ($amount <= 0) {
        error_log("Moolre Webhook: Invalid amount ($amount) for reference: $externalRef");
        return;
    }
    
    if (empty($externalRef)) {
        error_log('Moolre Webhook: Missing external reference in successful payment');
        return;
    }
    
    // Check subscription_orders
    $stmt = $conn->prepare("SELECT id, customer_email FROM subscription_orders WHERE order_reference = ? AND status != 'paid'");
    $stmt->bind_param("s", $externalRef);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        $updateStmt = $conn->prepare("UPDATE subscription_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ?");
        $updateStmt->bind_param("ss", $transactionId, $externalRef);
        $updateStmt->execute();
        $updateStmt->close();
        $stmt->close();
        error_log("Moolre Webhook: Updated subscription order $externalRef");
        return;
    }
    $stmt->close();
    
    // Check service_orders
    $stmt = $conn->prepare("SELECT id, customer_email FROM service_orders WHERE order_reference = ? AND status != 'paid'");
    $stmt->bind_param("s", $externalRef);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        $updateStmt = $conn->prepare("UPDATE service_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ?");
        $updateStmt->bind_param("ss", $transactionId, $externalRef);
        $updateStmt->execute();
        $updateStmt->close();
        $stmt->close();
        error_log("Moolre Webhook: Updated service order $externalRef");
        return;
    }
    $stmt->close();
    
    // Check afa_registrations
    $stmt = $conn->prepare("SELECT id, email FROM afa_registrations WHERE payment_reference = ? AND payment_status != 'paid'");
    $stmt->bind_param("s", $externalRef);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $registration = $result->fetch_assoc();
        $updateStmt = $conn->prepare("UPDATE afa_registrations SET payment_status = 'paid', moolre_transaction_id = ?, updated_at = NOW() WHERE payment_reference = ?");
        $updateStmt->bind_param("ss", $transactionId, $externalRef);
        $updateStmt->execute();
        $updateStmt->close();
        $stmt->close();
        error_log("Moolre Webhook: Updated AFA registration $externalRef");
        return;
    }
    $stmt->close();
    
    // Check orders_payments (topups)
    $stmt = $conn->prepare("SELECT id, user_id, payment_status FROM orders_payments WHERE payment_reference = ?");
    $stmt->bind_param("s", $externalRef);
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
            // Re-check with FOR UPDATE lock to prevent race conditions
            $checkStmt = $conn->prepare("SELECT id, payment_status FROM orders_payments WHERE id = ? FOR UPDATE");
            $checkStmt->bind_param("i", $paymentId);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkPayment = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkPayment && $checkPayment['payment_status'] !== 'completed') {
                // Get balance with lock
                $balanceStmt = $conn->prepare("SELECT balance FROM agents WHERE id = ? FOR UPDATE");
                $balanceStmt->bind_param("i", $userId);
                $balanceStmt->execute();
                $balanceStmt->get_result();
                $balanceStmt->close();
        
        // Update user balance
        $updateStmt = $conn->prepare("UPDATE agents SET balance = balance + ? WHERE id = ?");
        $updateStmt->bind_param("di", $amount, $userId);
        $updateStmt->execute();
        $updateStmt->close();
        
        // Update payment status
                $updateStmt = $conn->prepare("UPDATE orders_payments SET payment_status = 'completed', payment_method = 'moolre', payment_reference = ? WHERE id = ? AND payment_status != 'completed'");
        $updateStmt->bind_param("si", $transactionId, $paymentId);
        $updateStmt->execute();
        $updateStmt->close();
        
        // Log balance history
                BalanceHistory::log($conn, $userId, $amount, 'topup', null, $transactionId);
        
                $conn->commit();
        error_log("Moolre Webhook: Updated topup payment $externalRef");
            } else {
                $conn->rollback();
                error_log("Moolre Webhook: Payment $externalRef already processed (race condition) - preventing duplicate");
            }
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Moolre Webhook: Error processing topup payment: " . $e->getMessage());
        }
        
        $stmt->close();
        return;
    }
    $stmt->close();
    
    // No matching order found - check if this is a topup and try to find user
    // Check metadata if available (from webhook data)
    $metadata = $data['metadata'] ?? [];
    $topupEmail = $metadata['email'] ?? '';
    $topupUserId = isset($metadata['user_id']) ? intval($metadata['user_id']) : 0;
    
    // If we have email or user_id, try to create payment record and credit account
    if (!empty($topupEmail) || $topupUserId > 0) {
        $userId = null;
        
        if ($topupUserId > 0) {
            // Verify user exists
            $userStmt = $conn->prepare("SELECT id FROM agents WHERE id = ? LIMIT 1");
            $userStmt->bind_param("i", $topupUserId);
            $userStmt->execute();
            $userResult = $userStmt->get_result();
            if ($user = $userResult->fetch_assoc()) {
                $userId = $user['id'];
            }
            $userStmt->close();
        }
        
        if (!$userId && !empty($topupEmail)) {
            // Look up user by email
            $userStmt = $conn->prepare("SELECT id FROM agents WHERE email = ? LIMIT 1");
            $userStmt->bind_param("s", $topupEmail);
            $userStmt->execute();
            $userResult = $userStmt->get_result();
            if ($user = $userResult->fetch_assoc()) {
                $userId = $user['id'];
            }
            $userStmt->close();
        }
        
        if ($userId) {
            // Create payment record and credit account
            $conn->begin_transaction();
            try {
                // Re-check with lock to prevent duplicates
                $checkStmt = $conn->prepare("SELECT id, payment_status FROM orders_payments WHERE payment_reference = ? FOR UPDATE");
                $checkStmt->bind_param("s", $externalRef);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $existingPayment = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if (!$existingPayment || $existingPayment['payment_status'] !== 'completed') {
                    // Create payment record
                    $insertStmt = $conn->prepare("INSERT INTO orders_payments (user_id, total_amount, payment_method, payment_status, payment_reference, created_at) VALUES (?, ?, 'moolre', 'completed', ?, NOW())");
                    $insertStmt->bind_param("ids", $userId, $amount, $externalRef);
                    $insertStmt->execute();
                    $insertStmt->close();
                    
                    // Get balance with lock
                    $balanceStmt = $conn->prepare("SELECT balance FROM agents WHERE id = ? FOR UPDATE");
                    $balanceStmt->bind_param("i", $userId);
                    $balanceStmt->execute();
                    $balanceStmt->get_result();
                    $balanceStmt->close();
                    
                    // Update user balance
                    $updateStmt = $conn->prepare("UPDATE agents SET balance = balance + ? WHERE id = ?");
                    $updateStmt->bind_param("di", $amount, $userId);
                    $updateStmt->execute();
                    $updateStmt->close();
                    
                    // Log balance history
                    BalanceHistory::log($conn, $userId, $amount, 'topup', null, $transactionId);
                    
                    $conn->commit();
                    error_log("Moolre Webhook: Created topup payment record and credited account - Reference: $externalRef, User: $userId, Amount: $amount");
                    return;
                } else {
                    $conn->rollback();
                    error_log("Moolre Webhook: Payment $externalRef already processed - preventing duplicate");
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Moolre Webhook: Error creating topup payment record: " . $e->getMessage());
            }
        }
    }
    
    error_log("Moolre Webhook: No matching order found for reference: $externalRef");
}

/**
 * Process failed payment (for webhook)
 */
function processFailedPayment($conn, $data) {
    $externalRef = $data['externalref'] ?? '';
    $transactionId = $data['transactionid'] ?? '';
    
    if (empty($externalRef)) {
        return;
    }
    
    // Update various order tables to mark as failed
    $tables = [
        'subscription_orders' => 'order_reference',
        'service_orders' => 'order_reference',
        'afa_registrations' => 'payment_reference'
    ];
    
    foreach ($tables as $table => $refColumn) {
        $stmt = $conn->prepare("UPDATE $table SET status = 'failed', payment_reference = ?, updated_at = NOW() WHERE $refColumn = ? AND status != 'paid'");
        if ($stmt) {
            $stmt->bind_param("ss", $transactionId, $externalRef);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    error_log("Moolre Webhook: Payment failed for reference: $externalRef");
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

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #111827;
            color: #f9fafb;
        }
    </style>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full">
        <div class="bg-slate-800 border border-slate-700 rounded-2xl shadow-2xl overflow-hidden">
            <!-- Header -->
            <div class="<?= $isSuccess ? 'bg-gradient-to-r from-green-600 to-emerald-600' : 'bg-gradient-to-r from-red-600 to-rose-600' ?> p-6 text-white text-center">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-white bg-opacity-20 rounded-full mb-3">
                    <i class="fas <?= $isSuccess ? 'fa-check-circle' : 'fa-times-circle' ?> text-4xl"></i>
                </div>
                <h1 class="text-2xl font-bold mb-1"><?= htmlspecialchars($pageTitle) ?></h1>
                <p class="text-sm opacity-90"><?= htmlspecialchars($message) ?></p>
            </div>

            <!-- Transaction Details -->
            <?php if ($isSuccess && !empty($transactionDetails)): ?>
            <div class="p-6">
                <h2 class="text-lg font-semibold text-white mb-3 flex items-center">
                    <i class="fas fa-receipt text-green-400 mr-2 text-sm"></i>
                    Transaction Details
                </h2>
                
                <div class="bg-slate-700/50 border border-slate-600 rounded-lg p-4 space-y-3">
                    <?php if (isset($transactionDetails['transactionid'])): ?>
                    <div class="flex justify-between items-center border-b border-slate-600 pb-2">
                        <span class="text-slate-300 text-sm font-medium">Transaction ID</span>
                        <span class="font-mono font-semibold text-white text-sm"><?= htmlspecialchars($transactionDetails['transactionid']) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($transactionDetails['externalref'])): ?>
                    <div class="flex justify-between items-center border-b border-slate-600 pb-2">
                        <span class="text-slate-300 text-sm font-medium">Reference</span>
                        <span class="font-mono font-semibold text-white text-sm"><?= htmlspecialchars($transactionDetails['externalref']) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($transactionDetails['amount'])): ?>
                    <div class="flex justify-between items-center border-b border-slate-600 pb-2">
                        <span class="text-slate-300 text-sm font-medium">Amount</span>
                        <span class="text-xl font-bold text-green-400">GHS <?= number_format(floatval($transactionDetails['amount']), 2) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($transactionDetails['payee'])): ?>
                    <div class="flex justify-between items-center border-b border-slate-600 pb-2">
                        <span class="text-slate-300 text-sm font-medium">Phone Number</span>
                        <span class="font-semibold text-white text-sm"><?= htmlspecialchars($transactionDetails['payee']) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($transactionDetails['ts'])): ?>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-300 text-sm font-medium">Date & Time</span>
                        <span class="font-semibold text-white text-sm"><?= htmlspecialchars($transactionDetails['ts']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Success Actions -->
                <div class="mt-4 space-y-2">
                    <a href="user_index.php" 
                       class="block w-full bg-gradient-to-r from-blue-500 to-indigo-600 hover:from-blue-600 hover:to-indigo-700 text-white text-center font-semibold py-3 px-4 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl text-sm">
                        <i class="fas fa-home mr-2"></i>Go to Dashboard
                    </a>
                    <a href="order-status.php?ref=<?= urlencode($reference) ?>" 
                       class="block w-full bg-slate-700 hover:bg-slate-600 text-white text-center font-semibold py-2 px-4 rounded-lg transition-all duration-200 border border-slate-600 text-sm">
                        <i class="fas fa-search mr-2"></i>Track Order
                    </a>
                </div>
            </div>
            <?php else: ?>
            <!-- Failed/Pending Actions -->
            <div class="p-6">
                <div class="bg-slate-700/50 border border-slate-600 rounded-lg p-4 mb-4">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-400 text-base mr-2 mt-0.5"></i>
                        <div class="flex-1">
                            <h3 class="font-semibold text-white mb-1.5 text-sm">What should I do?</h3>
                            <ul class="text-xs text-slate-300 space-y-1">
                                <li>• Check your phone for any payment prompts</li>
                                <li>• Ensure you have sufficient balance</li>
                                <li>• Try again or use a different payment method</li>
                                <li>• Contact support if you were charged but order failed</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <button onclick="window.history.back()" 
                            class="w-full bg-gradient-to-r from-blue-500 to-indigo-600 hover:from-blue-600 hover:to-indigo-700 text-white font-semibold py-3 px-4 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl text-sm">
                        <i class="fas fa-redo mr-2"></i>Try Again
                    </button>
                    <a href="user_index.php" 
                       class="block w-full bg-slate-700 hover:bg-slate-600 text-white text-center font-semibold py-2 px-4 rounded-lg transition-all duration-200 border border-slate-600 text-sm">
                        <i class="fas fa-home mr-2"></i>Go to Dashboard
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Reference -->
            <div class="bg-slate-800 border-t border-slate-700 px-6 py-3 text-center text-xs text-slate-400">
                <p>Reference: <span class="font-mono font-semibold text-slate-300"><?= htmlspecialchars($reference) ?></span></p>
                <p class="mt-0.5">Save this reference for future inquiries</p>
            </div>
        </div>
    </div>
</body>
</html>

