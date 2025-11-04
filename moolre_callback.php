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
                
                if ($checkOrder && $checkOrder['status'] !== 'paid') {
                    $updateStmt = $conn->prepare("UPDATE subscription_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status != 'paid'");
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
        // SECURITY: Check if already paid
        if ($order['status'] !== 'paid') {
            $conn->begin_transaction();
            try {
                $checkStmt = $conn->prepare("SELECT id, status FROM service_orders WHERE order_reference = ? FOR UPDATE");
                $checkStmt->bind_param("s", $reference);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkOrder = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($checkOrder && $checkOrder['status'] !== 'paid') {
                    $updateStmt = $conn->prepare("UPDATE service_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status != 'paid'");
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
    
    // Check if it's a topup transaction (in orders_payments)
    // SECURITY: Check if payment_reference column exists (cache result to avoid repeated queries)
    static $hasPaymentRefColumn = null;
    if ($hasPaymentRefColumn === null) {
        $checkColumn = $conn->query("SHOW COLUMNS FROM orders_payments LIKE 'payment_reference'");
        $hasPaymentRefColumn = $checkColumn && $checkColumn->num_rows > 0;
    }
    
    // Try payment_reference first if column exists, then fall back to ID if reference is numeric
    if ($hasPaymentRefColumn) {
        // Check both payment_reference and id (if reference is numeric)
        if (is_numeric($reference)) {
            $stmt = $conn->prepare("SELECT id, user_id, total_amount, payment_status FROM orders_payments WHERE payment_reference = ? OR id = ?");
            $referenceId = intval($reference);
            $stmt->bind_param("si", $reference, $referenceId);
        } else {
            $stmt = $conn->prepare("SELECT id, user_id, total_amount, payment_status FROM orders_payments WHERE payment_reference = ?");
            $stmt->bind_param("s", $reference);
        }
    } else {
        // Column doesn't exist, only check by ID (must be numeric)
        if (!is_numeric($reference)) {
            return null; // Can't match non-numeric reference without payment_reference column
        }
        $stmt = $conn->prepare("SELECT id, user_id, total_amount, payment_status FROM orders_payments WHERE id = ?");
        $referenceId = intval($reference);
        $stmt->bind_param("i", $referenceId);
    }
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
                    BalanceHistory::log($conn, $userId, $amount, 'topup', null, $txId);
                    
                    $conn->commit();
                    error_log("Moolre callback: Topup processed successfully - Reference: $reference, User: $userId, Amount: $amount");
                } else {
                    $conn->rollback();
                }
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Moolre callback: Error processing topup: " . $e->getMessage());
            }
        }
        
        return 'user_index.php?topup=success&amount=' . urlencode(number_format($amount ?? 0, 2));
    }
    
    // No record found - this is likely a topup that needs to be created
    // Try to find user by email or user_id from callback params
    $userId = 0;
    if ($callbackUserId > 0) {
        $userId = $callbackUserId;
    } elseif (!empty($callbackEmail)) {
        // Look up user by email
        $userStmt = $conn->prepare("SELECT id FROM agents WHERE email = ? LIMIT 1");
        $userStmt->bind_param("s", $callbackEmail);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        if ($user = $userResult->fetch_assoc()) {
            $userId = $user['id'];
        }
        $userStmt->close();
    }
    
    // If we found a user, create the payment record and credit account
    if ($userId > 0) {
        // Use 'value' field - this is the actual credited amount (amount minus fees)
        // According to Moolre docs: value = actual amount credited, amount = amount before fees
        $amount = floatval($transactionData['value'] ?? $transactionData['amount'] ?? 0);
        
        if ($amount <= 0) {
            error_log("Moolre callback: Invalid amount ($amount) for topup reference: $reference");
            return null;
        }
        
        $conn->begin_transaction();
        try {
            // Create payment record first
            if ($hasPaymentRefColumn) {
                $insertStmt = $conn->prepare("INSERT INTO orders_payments (user_id, total_amount, payment_method, payment_status, payment_reference, created_at) VALUES (?, ?, 'moolre', 'completed', ?, NOW())");
                $insertStmt->bind_param("ids", $userId, $amount, $reference);
            } else {
                $insertStmt = $conn->prepare("INSERT INTO orders_payments (user_id, total_amount, payment_method, payment_status, created_at) VALUES (?, ?, 'moolre', 'completed', NOW())");
                $insertStmt->bind_param("id", $userId, $amount);
            }
            $insertStmt->execute();
            $insertStmt->close();
            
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
            
            // Log balance history
            $txId = $transactionData['transactionid'] ?? '';
            BalanceHistory::log($conn, $userId, $amount, 'topup', null, $txId);
            
            $conn->commit();
            error_log("Moolre callback: Topup created and processed - Reference: $reference, User: $userId, Amount: $amount");
            
            return 'user_index.php?topup=success&amount=' . urlencode(number_format($amount, 2));
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Moolre callback: Error creating topup payment: " . $e->getMessage());
        }
    } else {
        error_log("Moolre callback: Could not find user for topup reference: $reference, Email: $callbackEmail, UserID: $callbackUserId");
    }
    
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
    // SECURITY: Check if payment_reference column exists
    static $hasPaymentRefColumnWebhook = null;
    if ($hasPaymentRefColumnWebhook === null) {
        $checkColumn = $conn->query("SHOW COLUMNS FROM orders_payments LIKE 'payment_reference'");
        $hasPaymentRefColumnWebhook = $checkColumn && $checkColumn->num_rows > 0;
    }
    
    // Build query based on column existence and reference type
    if ($hasPaymentRefColumnWebhook) {
        // Column exists - check both payment_reference and id (if reference is numeric)
        if (is_numeric($externalRef)) {
            $stmt = $conn->prepare("SELECT id, user_id, payment_status FROM orders_payments WHERE payment_reference = ? OR id = ?");
            $externalRefId = intval($externalRef);
            $stmt->bind_param("si", $externalRef, $externalRefId);
        } else {
            $stmt = $conn->prepare("SELECT id, user_id, payment_status FROM orders_payments WHERE payment_reference = ?");
            $stmt->bind_param("s", $externalRef);
        }
    } else {
        // Column doesn't exist - only check by ID (must be numeric)
        if (!is_numeric($externalRef)) {
            return; // Can't match non-numeric reference without payment_reference column
        }
        $stmt = $conn->prepare("SELECT id, user_id, payment_status FROM orders_payments WHERE id = ?");
        $externalRefId = intval($externalRef);
        $stmt->bind_param("i", $externalRefId);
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
                BalanceHistory::log($conn, $userId, $amount, 'payment', null, $transactionId);
                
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
                if ($hasPaymentRefColumnWebhook) {
                    $checkStmt = $conn->prepare("SELECT id, payment_status FROM orders_payments WHERE payment_reference = ? FOR UPDATE");
                    $checkStmt->bind_param("s", $externalRef);
                } else {
                    // Can't check by reference without column, skip duplicate check
                    $checkStmt = null;
                }
                
                $existingPayment = null;
                if ($checkStmt) {
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                    $existingPayment = $checkResult->fetch_assoc();
                    $checkStmt->close();
                }
                
                if (!$existingPayment || $existingPayment['payment_status'] !== 'completed') {
                    // Create payment record
                    if ($hasPaymentRefColumnWebhook) {
                        $insertStmt = $conn->prepare("INSERT INTO orders_payments (user_id, total_amount, payment_method, payment_status, payment_reference, created_at) VALUES (?, ?, 'moolre', 'completed', ?, NOW())");
                        $insertStmt->bind_param("ids", $userId, $amount, $externalRef);
                    } else {
                        $insertStmt = $conn->prepare("INSERT INTO orders_payments (user_id, total_amount, payment_method, payment_status, created_at) VALUES (?, ?, 'moolre', 'completed', NOW())");
                        $insertStmt->bind_param("id", $userId, $amount);
                    }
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
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full">
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
            <!-- Header -->
            <div class="<?= $isSuccess ? 'bg-gradient-to-r from-green-600 to-green-700' : 'bg-gradient-to-r from-red-600 to-red-700' ?> p-8 text-white text-center">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-white bg-opacity-20 rounded-full mb-4">
                    <i class="fas <?= $isSuccess ? 'fa-check-circle' : 'fa-times-circle' ?> text-5xl"></i>
                </div>
                <h1 class="text-3xl font-bold mb-2"><?= htmlspecialchars($pageTitle) ?></h1>
                <p class="text-lg opacity-90"><?= htmlspecialchars($message) ?></p>
            </div>

            <!-- Transaction Details -->
            <?php if ($isSuccess && !empty($transactionDetails)): ?>
            <div class="p-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-receipt text-green-600 mr-2"></i>
                    Transaction Details
                </h2>
                
                <div class="bg-gray-50 rounded-xl p-6 space-y-4">
                    <?php if (isset($transactionDetails['transactionid'])): ?>
                    <div class="flex justify-between items-center border-b border-gray-200 pb-3">
                        <span class="text-gray-600 font-medium">Transaction ID</span>
                        <span class="font-mono font-semibold text-gray-800"><?= htmlspecialchars($transactionDetails['transactionid']) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($transactionDetails['externalref'])): ?>
                    <div class="flex justify-between items-center border-b border-gray-200 pb-3">
                        <span class="text-gray-600 font-medium">Reference</span>
                        <span class="font-mono font-semibold text-gray-800"><?= htmlspecialchars($transactionDetails['externalref']) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($transactionDetails['amount'])): ?>
                    <div class="flex justify-between items-center border-b border-gray-200 pb-3">
                        <span class="text-gray-600 font-medium">Amount</span>
                        <span class="text-2xl font-bold text-green-600">GHS <?= number_format(floatval($transactionDetails['amount']), 2) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($transactionDetails['payee'])): ?>
                    <div class="flex justify-between items-center border-b border-gray-200 pb-3">
                        <span class="text-gray-600 font-medium">Phone Number</span>
                        <span class="font-semibold text-gray-800"><?= htmlspecialchars($transactionDetails['payee']) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($transactionDetails['ts'])): ?>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600 font-medium">Date & Time</span>
                        <span class="font-semibold text-gray-800"><?= htmlspecialchars($transactionDetails['ts']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Success Actions -->
                <div class="mt-8 space-y-3">
                    <a href="user_index.php" 
                       class="block w-full bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white text-center font-semibold py-4 px-6 rounded-xl transition-all duration-200 shadow-lg hover:shadow-xl">
                        <i class="fas fa-home mr-2"></i>Go to Dashboard
                    </a>
                    <a href="order-status.php?ref=<?= urlencode($reference) ?>" 
                       class="block w-full bg-blue-100 hover:bg-blue-200 text-blue-700 text-center font-semibold py-3 px-6 rounded-xl transition-all duration-200">
                        <i class="fas fa-search mr-2"></i>Track Order
                    </a>
                </div>
            </div>
            <?php else: ?>
            <!-- Failed/Pending Actions -->
            <div class="p-8">
                <div class="bg-gray-50 rounded-xl p-6 mb-6">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-600 text-xl mr-3 mt-1"></i>
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-800 mb-2">What should I do?</h3>
                            <ul class="text-sm text-gray-600 space-y-2">
                                <li>• Check your phone for any payment prompts</li>
                                <li>• Ensure you have sufficient balance</li>
                                <li>• Try again or use a different payment method</li>
                                <li>• Contact support if you were charged but order failed</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    <button onclick="window.history.back()" 
                            class="w-full bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-semibold py-4 px-6 rounded-xl transition-all duration-200 shadow-lg hover:shadow-xl">
                        <i class="fas fa-redo mr-2"></i>Try Again
                    </button>
                    <a href="user_index.php" 
                       class="block w-full bg-gray-100 hover:bg-gray-200 text-gray-700 text-center font-semibold py-3 px-6 rounded-xl transition-all duration-200">
                        <i class="fas fa-home mr-2"></i>Go to Dashboard
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Reference -->
            <div class="bg-gray-100 px-8 py-4 text-center text-sm text-gray-600">
                <p>Reference: <span class="font-mono font-semibold"><?= htmlspecialchars($reference) ?></span></p>
                <p class="mt-1">Save this reference for future inquiries</p>
            </div>
        </div>
    </div>
</body>
</html>

