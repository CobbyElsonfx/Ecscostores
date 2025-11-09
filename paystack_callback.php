<?php
require_once 'config.php';
require_once 'config_paystack.php';
require_once 'app/classes/BalanceHistory.php';
require_once 'app/classes/NotificationManager.php';
use App\classes\BalanceHistory;

$reference = isset($_GET['reference']) ? trim($_GET['reference']) : '';
if ($reference === '') {
    http_response_code(400);
    echo 'Missing payment reference';
    exit;
}

$verify = paystackVerifyTransaction($reference);
$ok = $verify['success'] && (($verify['data']['data']['status'] ?? '') === 'success');


// If payment successful, handle different payment types
if ($ok) {
    $paymentData = $verify['data']['data'] ?? [];
    $customerEmail = $paymentData['customer']['email'] ?? '';
    $amountPaid = intval($paymentData['amount'] ?? 0); // in pesewas
    $amountGHS = $amountPaid / 100; // convert to GHS
    
    // Check if this is a WAEC order first
    $waec_stmt = $conn->prepare("SELECT * FROM waec_orders WHERE order_reference = ? AND status = 'pending'");
    $waec_stmt->bind_param("s", $reference);
    $waec_stmt->execute();
    $waec_result = $waec_stmt->get_result();
    
    if ($waec_order = $waec_result->fetch_assoc()) {
        // SECURITY: Check if already paid to prevent duplicates
        if ($waec_order['status'] === 'paid') {
            error_log("Paystack callback: WAEC order $reference already paid - preventing duplicate");
            header('Location: waec_success.php?ref=' . urlencode($reference));
            exit;
        }
        
        // SECURITY: Use transaction
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE lock
            $checkStmt = $conn->prepare("SELECT id, status FROM waec_orders WHERE order_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $reference);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkOrder = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkOrder && $checkOrder['status'] === 'paid') {
                $conn->rollback();
                error_log("Paystack callback: WAEC order $reference already paid (race condition) - preventing duplicate");
                header('Location: waec_success.php?ref=' . urlencode($reference));
                exit;
            }
            
            // This is a WAEC order - update its status
            $update_waec_stmt = $conn->prepare("UPDATE waec_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status != 'paid'");
            $update_waec_stmt->bind_param("ss", $reference, $reference);
            
            if ($update_waec_stmt->execute()) {
                $conn->commit();
                error_log("WAEC order updated successfully: $reference");
                header('Location: waec_success.php?ref=' . urlencode($reference));
                exit;
            } else {
                $conn->rollback();
                error_log("Error updating WAEC order: " . $update_waec_stmt->error);
                header('Location: waec.php?payment=error');
                exit;
            }
            $update_waec_stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Paystack callback: Error updating WAEC order: " . $e->getMessage());
            header('Location: waec.php?payment=error');
            exit;
        }
    } else {
        // Check if this is a DSTV order
        $dstv_stmt = $conn->prepare("SELECT * FROM dstv_orders WHERE order_reference = ? AND status = 'pending'");
        $dstv_stmt->bind_param("s", $reference);
        $dstv_stmt->execute();
        $dstv_result = $dstv_stmt->get_result();
        
    if ($dstv_order = $dstv_result->fetch_assoc()) {
        // SECURITY: Check if already paid to prevent duplicates
        if ($dstv_order['status'] === 'paid') {
            error_log("Paystack callback: DSTV order $reference already paid - preventing duplicate");
            header('Location: dstv_success.php?ref=' . urlencode($reference));
            exit;
        }
        
        // SECURITY: Use transaction
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE lock
            $checkStmt = $conn->prepare("SELECT id, status FROM dstv_orders WHERE order_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $reference);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkOrder = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkOrder && $checkOrder['status'] === 'paid') {
                $conn->rollback();
                error_log("Paystack callback: DSTV order $reference already paid (race condition) - preventing duplicate");
                header('Location: dstv_success.php?ref=' . urlencode($reference));
                exit;
            }
            
            // This is a DSTV order - update its status
            $update_dstv_stmt = $conn->prepare("UPDATE dstv_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status != 'paid'");
            $update_dstv_stmt->bind_param("ss", $reference, $reference);
            
            if ($update_dstv_stmt->execute()) {
                $conn->commit();
                error_log("DSTV order updated successfully: $reference");
                header('Location: dstv_success.php?ref=' . urlencode($reference));
                exit;
            } else {
                $conn->rollback();
                error_log("Error updating DSTV order: " . $update_dstv_stmt->error);
                header('Location: dstv.php?payment=error');
                exit;
            }
            $update_dstv_stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Paystack callback: Error updating DSTV order: " . $e->getMessage());
            header('Location: dstv.php?payment=error');
            exit;
        }
        }
        $dstv_stmt->close();
    }
    
    // Check if this is a registration order (independent check)
    $reg_stmt = $conn->prepare("SELECT * FROM registration_orders WHERE order_reference = ? AND status = 'pending'");
    $reg_stmt->bind_param("s", $reference);
    $reg_stmt->execute();
    $reg_result = $reg_stmt->get_result();
    
    if ($reg_order = $reg_result->fetch_assoc()) {
        // SECURITY: Check if already paid
        if ($reg_order['status'] === 'paid' || $reg_order['status'] === 'completed') {
            error_log("Paystack callback: Registration order $reference already paid - preventing duplicate");
            header('Location: registration_success.php?ref=' . urlencode($reference));
            exit;
        }
        
        // SECURITY: Use transaction
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE lock
            $checkStmt = $conn->prepare("SELECT id, status FROM registration_orders WHERE order_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $reference);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkOrder = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkOrder && ($checkOrder['status'] === 'paid' || $checkOrder['status'] === 'completed')) {
                $conn->rollback();
                error_log("Paystack callback: Registration order $reference already paid (race condition) - preventing duplicate");
                header('Location: registration_success.php?ref=' . urlencode($reference));
                exit;
            }
            
            // Update registration order status
            $update_reg_stmt = $conn->prepare("UPDATE registration_orders SET status = 'paid', payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
            $update_reg_stmt->bind_param("ss", $reference, $reference);
            
            if ($update_reg_stmt->execute()) {
                // Now create the user account
                $initial_balance = 0.00;
                $create_user_stmt = $conn->prepare("INSERT INTO agents (username, email, password_hash, balance, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                $create_user_stmt->bind_param("sssds", $reg_order['username'], $reg_order['email'], $reg_order['password_hash'], $initial_balance, $reg_order['role']);
                
                if ($create_user_stmt->execute()) {
                    // Mark registration as completed
                    $complete_reg_stmt = $conn->prepare("UPDATE registration_orders SET status = 'completed', updated_at = NOW() WHERE order_reference = ?");
                    $complete_reg_stmt->bind_param("s", $reference);
                    $complete_reg_stmt->execute();
                    $complete_reg_stmt->close();
                    
                    $conn->commit();
                    $create_user_stmt->close();
                    error_log("Registration completed successfully: $reference - User account created");
                    header('Location: registration_success.php?ref=' . urlencode($reference));
                    exit;
                } else {
                    $conn->rollback();
                    error_log("Error creating user account for registration: " . $create_user_stmt->error);
                    header('Location: register.php?payment=error&ref=' . urlencode($reference));
                    exit;
                }
                $update_reg_stmt->close();
            } else {
                $conn->rollback();
                error_log("Error updating registration order: " . $update_reg_stmt->error);
                header('Location: register.php?payment=error');
                exit;
            }
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Paystack callback: Error processing registration: " . $e->getMessage());
            header('Location: register.php?payment=error');
            exit;
        }
        $reg_stmt->close();
    }
    
    // Check if this is a subscription order (independent check)
    error_log("Paystack callback: Checking for subscription order with reference: $reference");
    $sub_stmt = $conn->prepare("SELECT * FROM subscription_orders WHERE order_reference = ?");
    $sub_stmt->bind_param("s", $reference);
    $sub_stmt->execute();
    $sub_result = $sub_stmt->get_result();
    
    if ($sub_order = $sub_result->fetch_assoc()) {
            error_log("Paystack callback: Found subscription order $reference with status: {$sub_order['status']}");
            // SECURITY: Check if already paid/completed to prevent duplicates
            if ($sub_order['status'] === 'paid' || $sub_order['status'] === 'completed') {
                error_log("Paystack callback: Subscription order $reference already paid/completed - preventing duplicate");
                header('Location: subscription_success.php?ref=' . urlencode($reference));
                exit;
            }
        
        // Only process if status is pending
        if ($sub_order['status'] !== 'pending') {
            error_log("Paystack callback: Subscription order $reference has status '{$sub_order['status']}' - skipping");
            header('Location: subscription_success.php?ref=' . urlencode($reference));
            exit;
        }
        
        error_log("Paystack callback: Processing subscription order $reference with pending status");
        
        // SECURITY: Use transaction
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE lock
            $checkStmt = $conn->prepare("SELECT id, status FROM subscription_orders WHERE order_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $reference);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkOrder = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkOrder && ($checkOrder['status'] === 'paid' || $checkOrder['status'] === 'completed')) {
                $conn->rollback();
                error_log("Paystack callback: Subscription order $reference already paid/completed (race condition) - preventing duplicate");
                header('Location: subscription_success.php?ref=' . urlencode($reference));
                exit;
            }
            
            // This is a subscription order - update its status
            // Try different status values in order of preference
            // subscription_orders ENUM: 'pending','paid','processing','completed','failed','cancelled'
            $statusValues = ['paid', 'completed', 'processing'];
            $updateSuccess = false;
            $lastError = '';
            
            foreach ($statusValues as $statusValue) {
                $update_sub_stmt = $conn->prepare("UPDATE subscription_orders SET status = ?, payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
                $update_sub_stmt->bind_param("sss", $statusValue, $reference, $reference);
                
                if ($update_sub_stmt->execute()) {
                    $conn->commit();
                    error_log("Subscription order updated successfully with status '$statusValue': $reference");
                    $updateSuccess = true;
                    $update_sub_stmt->close();
                    break;
                } else {
                    $lastError = $update_sub_stmt->error;
                    $update_sub_stmt->close();
                    
                    // If it's a status column issue, try next value
                    if (strpos($lastError, 'status') !== false || strpos($lastError, 'Data truncated') !== false) {
                        error_log("Subscription order status '$statusValue' not allowed for reference $reference, trying next value...");
                        continue;
                    } else {
                        // If it's a different error (not status-related), break and handle
                        error_log("Subscription order update failed with non-status error: $lastError");
                        break;
                    }
                }
            }
            
            if ($updateSuccess) {
                // Send payment confirmation notification to customer
                require_once 'app/classes/SubscriptionNotificationManager.php';
                $notificationManager = new SubscriptionNotificationManager($conn);
                $amountGHS = $amountPaid / 100;
                $orderId = $checkOrder['id'] ?? $sub_order['id'];
                $notificationManager->sendPaymentConfirmation($orderId, $amountGHS, $reference);
                
                header('Location: subscription_success.php?ref=' . urlencode($reference));
                exit;
            } else {
                $conn->rollback();
                error_log("Error updating subscription order: All status values failed. Last error: $lastError");
                header('Location: services.php?payment=error');
                exit;
            }
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Paystack callback: Error updating subscription order: " . $e->getMessage());
            header('Location: services.php?payment=error');
            exit;
        }
        $sub_stmt->close();
    }
    
    // Check if this is a service order (regular service, not subscription)
    $service_stmt = $conn->prepare("SELECT * FROM service_orders WHERE order_reference = ? AND status = 'pending'");
    $service_stmt->bind_param("s", $reference);
    $service_stmt->execute();
    $service_result = $service_stmt->get_result();
    
    if ($service_order = $service_result->fetch_assoc()) {
            // SECURITY: Check if already paid/completed to prevent duplicates
            if ($service_order['status'] === 'paid' || $service_order['status'] === 'completed') {
                error_log("Paystack callback: Service order $reference already paid/completed - preventing duplicate");
                header('Location: subscription_success.php?ref=' . urlencode($reference));
                exit;
            }
        
        // SECURITY: Use transaction
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE lock
            $checkStmt = $conn->prepare("SELECT id, status FROM service_orders WHERE order_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $reference);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkOrder = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkOrder && ($checkOrder['status'] === 'paid' || $checkOrder['status'] === 'completed')) {
                $conn->rollback();
                error_log("Paystack callback: Service order $reference already paid/completed (race condition) - preventing duplicate");
                header('Location: subscription_success.php?ref=' . urlencode($reference));
                exit;
            }
            
            // This is a service order - update its status
            // Try different status values in order of preference
            // service_orders ENUM: 'pending','processing','completed','failed','cancelled'
            $statusValues = ['completed', 'processing'];
            $updateSuccess = false;
            $lastError = '';
            
            foreach ($statusValues as $statusValue) {
                $update_service_stmt = $conn->prepare("UPDATE service_orders SET status = ?, payment_reference = ?, updated_at = NOW() WHERE order_reference = ? AND status = 'pending'");
                $update_service_stmt->bind_param("sss", $statusValue, $reference, $reference);
                
                if ($update_service_stmt->execute()) {
                    $conn->commit();
                    error_log("Service order updated successfully with status '$statusValue': $reference");
                    $updateSuccess = true;
                    $update_service_stmt->close();
                    break;
                } else {
                    $lastError = $update_service_stmt->error;
                    $update_service_stmt->close();
                    
                    // If it's a status column issue, try next value
                    if (strpos($lastError, 'status') !== false || strpos($lastError, 'Data truncated') !== false) {
                        error_log("Service order status '$statusValue' not allowed for reference $reference, trying next value...");
                        continue;
                    } else {
                        // If it's a different error (not status-related), break and handle
                        error_log("Service order update failed with non-status error: $lastError");
                        break;
                    }
                }
            }
            
            if ($updateSuccess) {
                // Send payment confirmation notification to customer
                require_once 'app/classes/SubscriptionNotificationManager.php';
                $notificationManager = new SubscriptionNotificationManager($conn);
                $amountGHS = $amountPaid / 100;
                $orderId = $checkOrder['id'] ?? $service_order['id'];
                $notificationManager->sendPaymentConfirmation($orderId, $amountGHS, $reference);
                
                header('Location: subscription_success.php?ref=' . urlencode($reference));
                exit;
            } else {
                $conn->rollback();
                error_log("Error updating service order: All status values failed. Last error: $lastError");
                header('Location: services.php?payment=error');
                exit;
            }
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Paystack callback: Error updating service order: " . $e->getMessage());
            header('Location: services.php?payment=error');
            exit;
        }
        $service_stmt->close();
    }
    
    // Check if this is an AFA registration (agent)
    $afa_stmt = $conn->prepare("SELECT * FROM afa_registrations WHERE payment_reference = ? AND payment_status = 'pending'");
    $afa_stmt->bind_param("s", $reference);
    $afa_stmt->execute();
    $afa_result = $afa_stmt->get_result();
    
    if ($afa_registration = $afa_result->fetch_assoc()) {
        // SECURITY: Check if already paid to prevent duplicates
        if ($afa_registration['payment_status'] === 'paid') {
            error_log("Paystack callback: AFA registration $reference already paid - preventing duplicate");
            header('Location: public_afa_success.php?ref=' . urlencode($reference));
            exit;
        }
        
        // SECURITY: Use transaction
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE lock
            $checkStmt = $conn->prepare("SELECT id, payment_status FROM afa_registrations WHERE payment_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $reference);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkReg = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkReg && $checkReg['payment_status'] === 'paid') {
                $conn->rollback();
                error_log("Paystack callback: AFA registration $reference already paid (race condition) - preventing duplicate");
                header('Location: public_afa_success.php?ref=' . urlencode($reference));
                exit;
            }
            
            // This is an AFA registration - update payment status
            $update_afa_stmt = $conn->prepare("UPDATE afa_registrations SET payment_status = 'paid', updated_at = NOW() WHERE payment_reference = ? AND payment_status != 'paid'");
            $update_afa_stmt->bind_param("s", $reference);
            
            if ($update_afa_stmt->execute()) {
                $conn->commit();
                error_log("AFA registration payment updated successfully: $reference");
                header('Location: public_afa_success.php?ref=' . urlencode($reference));
                exit;
            } else {
                $conn->rollback();
                error_log("Error updating AFA registration: " . $update_afa_stmt->error);
                header('Location: afa_registration.php?payment=error');
                exit;
            }
            $update_afa_stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Paystack callback: Error updating AFA registration: " . $e->getMessage());
            header('Location: afa_registration.php?payment=error');
            exit;
        }
        $afa_stmt->close();
    }
    
    // Check if this is a public AFA registration
    $public_afa_stmt = $conn->prepare("SELECT * FROM public_afa_registrations WHERE payment_reference = ? AND payment_status = 'pending'");
    $public_afa_stmt->bind_param("s", $reference);
    $public_afa_stmt->execute();
    $public_afa_result = $public_afa_stmt->get_result();
    
    if ($public_afa_registration = $public_afa_result->fetch_assoc()) {
        // SECURITY: Check if already paid to prevent duplicates
        if ($public_afa_registration['payment_status'] === 'paid') {
            error_log("Paystack callback: Public AFA registration $reference already paid - preventing duplicate");
            header('Location: public_afa_success.php?ref=' . urlencode($reference));
            exit;
        }
        
        // SECURITY: Use transaction
        $conn->begin_transaction();
        try {
            // Re-check with FOR UPDATE lock
            $checkStmt = $conn->prepare("SELECT id, payment_status FROM public_afa_registrations WHERE payment_reference = ? FOR UPDATE");
            $checkStmt->bind_param("s", $reference);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkReg = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            if ($checkReg && $checkReg['payment_status'] === 'paid') {
                $conn->rollback();
                error_log("Paystack callback: Public AFA registration $reference already paid (race condition) - preventing duplicate");
                header('Location: public_afa_success.php?ref=' . urlencode($reference));
                exit;
            }
            
            // This is a public AFA registration - update payment status
            $update_public_afa_stmt = $conn->prepare("UPDATE public_afa_registrations SET payment_status = 'paid', updated_at = NOW() WHERE payment_reference = ? AND payment_status != 'paid'");
            $update_public_afa_stmt->bind_param("s", $reference);
            
            if ($update_public_afa_stmt->execute()) {
                $conn->commit();
                error_log("Public AFA registration payment updated successfully: $reference");
                header('Location: public_afa_success.php?ref=' . urlencode($reference));
                exit;
            } else {
                $conn->rollback();
                error_log("Error updating public AFA registration: " . $update_public_afa_stmt->error);
                header('Location: public_afa_registration.php?payment=error');
                exit;
            }
            $update_public_afa_stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Paystack callback: Error updating public AFA registration: " . $e->getMessage());
            header('Location: public_afa_registration.php?payment=error');
            exit;
        }
        $public_afa_stmt->close();
    }
    
    // This is a user balance topup - handle as before
    if ($customerEmail && $amountGHS > 0) {
        // CRITICAL: Check if this payment reference was already processed to prevent duplicates
        // Check 1: orders_payments table (check if column exists first)
        $existingPayment = null;
        $checkColumn = $conn->query("SHOW COLUMNS FROM orders_payments LIKE 'payment_reference'");
        
        if ($checkColumn && $checkColumn->num_rows > 0) {
            // Column exists, use it
            $checkStmt = $conn->prepare("SELECT id, user_id, payment_status FROM orders_payments WHERE payment_reference = ? LIMIT 1");
            $checkStmt->bind_param("s", $reference);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $existingPayment = $checkResult->fetch_assoc();
            $checkStmt->close();
        }
        
        // If payment already processed, just redirect (prevent duplicate credit)
        if ($existingPayment && $existingPayment['payment_status'] === 'completed') {
            error_log("Paystack callback: Payment $reference already processed - preventing duplicate");
            header('Location: user_index.php?topup=success&amount=' . $amountGHS . '&already_processed=1');
            exit;
        }
        
        // Find user by email
        $stmt = $conn->prepare("SELECT id, username, role FROM agents WHERE email = ?");
        $stmt->bind_param("s", $customerEmail);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            $userId = $user['id'];
            $userRole = $user['role'];
            $stmt->close();
            
            // Start database transaction for atomicity
            $conn->begin_transaction();
            
            try {
                // Re-check within transaction to prevent race conditions (double-check pattern)
                // Check if payment_reference column exists
                $doubleCheckPayment = null;
                $checkColumn = $conn->query("SHOW COLUMNS FROM orders_payments LIKE 'payment_reference'");
                
                if ($checkColumn && $checkColumn->num_rows > 0) {
                    $doubleCheckStmt = $conn->prepare("SELECT id, payment_status FROM orders_payments WHERE payment_reference = ? LIMIT 1 FOR UPDATE");
                    $doubleCheckStmt->bind_param("s", $reference);
                    $doubleCheckStmt->execute();
                    $doubleCheckResult = $doubleCheckStmt->get_result();
                    $doubleCheckPayment = $doubleCheckResult->fetch_assoc();
                    $doubleCheckStmt->close();
                }
                
                // If another process already completed this payment, rollback and exit
                if ($doubleCheckPayment && $doubleCheckPayment['payment_status'] === 'completed') {
                    $conn->rollback();
                    error_log("Paystack callback: Payment $reference already processed (race condition detected) - preventing duplicate");
                    header('Location: user_index.php?topup=success&amount=' . $amountGHS . '&already_processed=1');
                    exit;
                }
                
                // Create or update payment record FIRST (before crediting balance)
                if ($doubleCheckPayment) {
                    // Update existing record
                    $paymentStmt = $conn->prepare("UPDATE orders_payments SET payment_status = 'completed', payment_method = 'paystack', total_amount = ?, updated_at = NOW() WHERE id = ? AND payment_status != 'completed'");
                    $paymentStmt->bind_param("di", $amountGHS, $doubleCheckPayment['id']);
                    $paymentStmt->execute();
                    $paymentStmt->close();
                } else {
                    // Create new payment record
                    // Check if payment_reference column exists
                    $checkColumn = $conn->query("SHOW COLUMNS FROM orders_payments LIKE 'payment_reference'");
                    
                    if ($checkColumn && $checkColumn->num_rows > 0) {
                        // Column exists, include it in INSERT
                        $paymentStmt = $conn->prepare("INSERT INTO orders_payments (user_id, total_amount, payment_method, payment_status, payment_reference, created_at) VALUES (?, ?, 'paystack', 'completed', ?, NOW())");
                        $paymentStmt->bind_param("ids", $userId, $amountGHS, $reference);
                    } else {
                        // Column doesn't exist, INSERT without it
                        $paymentStmt = $conn->prepare("INSERT INTO orders_payments (user_id, total_amount, payment_method, payment_status, created_at) VALUES (?, ?, 'paystack', 'completed', NOW())");
                        $paymentStmt->bind_param("id", $userId, $amountGHS);
                    }
                    $paymentStmt->execute();
                    $paymentStmt->close();
                }
                
                // Get current balance (within transaction)
                $balanceStmt = $conn->prepare("SELECT balance FROM agents WHERE id = ? FOR UPDATE");
                $balanceStmt->bind_param("i", $userId);
                $balanceStmt->execute();
                $balanceResult = $balanceStmt->get_result();
                $currentBalance = $balanceResult->fetch_assoc()['balance'];
                $balanceStmt->close();
                
                // Update balance
                $updateStmt = $conn->prepare("UPDATE agents SET balance = balance + ? WHERE id = ?");
                $updateStmt->bind_param("di", $amountGHS, $userId);
                $updateStmt->execute();
                $updateStmt->close();
                
                // Log balance change
                BalanceHistory::log($conn, $userId, $amountGHS, 'topup', null, $reference);
                
                // Commit transaction
                $conn->commit();
                
                // Send notification (outside transaction)
                $notificationManager = new NotificationManager($conn);
                $notificationData = [
                    'amount' => number_format($amountGHS, 2),
                    'balance' => number_format($currentBalance + $amountGHS, 2)
                ];
                $notificationManager->sendNotification($userId, 'balance_topup', $notificationData);
                
                error_log("Paystack topup processed successfully: Reference=$reference, User=$userId, Amount=$amountGHS");
                
                // Redirect to user dashboard
                header('Location: user_index.php?topup=success&amount=' . $amountGHS);
                exit;
            } catch (Exception $e) {
                // Rollback on error
                $conn->rollback();
                error_log("Paystack topup error: " . $e->getMessage() . " - Reference: $reference");
                header('Location: user_index.php?topup=error&reference=' . urlencode($reference));
                exit;
            }
        } else {
            // User not found - redirect to login with error message
            header('Location: login.php?error=user_not_found');
            exit;
        }
    }
    // If we reach here and payment was successful but no order type matched, log it
    if ($ok) {
        error_log("Paystack callback: Payment successful ($reference) but no matching order found in any table. Checking subscription_orders...");
        
        // Double-check subscription_orders without status filter
        $final_check = $conn->prepare("SELECT id, order_reference, status FROM subscription_orders WHERE order_reference = ?");
        $final_check->bind_param("s", $reference);
        $final_check->execute();
        $final_result = $final_check->get_result();
        
        if ($final_order = $final_result->fetch_assoc()) {
            error_log("Paystack callback: Found subscription order {$reference} with status: {$final_order['status']}");
            // If already completed or paid, redirect to success
            if ($final_order['status'] === 'paid' || $final_order['status'] === 'completed') {
                header('Location: subscription_success.php?ref=' . urlencode($reference));
                exit;
            }
            // Otherwise, redirect to error since we couldn't update it
            error_log("Paystack callback: Subscription order found but status is '{$final_order['status']}' - cannot update");
            header('Location: services.php?payment=error');
            exit;
        }
        
        // Check service_orders too
        $final_check = $conn->prepare("SELECT id, order_reference, status FROM service_orders WHERE order_reference = ?");
        $final_check->bind_param("s", $reference);
        $final_check->execute();
        $final_result = $final_check->get_result();
        
        if ($final_order = $final_result->fetch_assoc()) {
            error_log("Paystack callback: Found service order {$reference} with status: {$final_order['status']}");
            // If already completed or paid, redirect to success
            if ($final_order['status'] === 'paid' || $final_order['status'] === 'completed') {
                header('Location: subscription_success.php?ref=' . urlencode($reference));
                exit;
            }
            // Otherwise, redirect to error
            error_log("Paystack callback: Service order found but status is '{$final_order['status']}' - cannot update");
            header('Location: services.php?payment=error');
            exit;
        }
        
        error_log("Paystack callback: Payment successful but no order found for reference: $reference");
    }
}

// If we reach here, payment was not successful or user not found
// Redirect to dashboard with error message
header('Location: services.php?payment=error');
exit;




