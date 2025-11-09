<?php
// Include required classes
require_once 'config_api.php';
require_once 'app/classes/ExternalAPIService.php';
require_once 'app/classes/BalanceHistory.php';
require_once 'app/classes/AdminNotificationManager.php';
use App\classes\BalanceHistory;
// Direct database query for site data using secure methods
use App\classes\Database;

// Session security measures
if (!isset($_SESSION['user_id'])) {
    header('Location: logout.php');
    exit();
}

// Clean up any stale submission flags (older than 5 minutes)
$currentTime = time();
if (isset($_SESSION['submission_timestamps'])) {
    foreach ($_SESSION['submission_timestamps'] as $key => $timestamp) {
        if ($currentTime - $timestamp > 300) { // 5 minutes
            unset($_SESSION['submission_timestamps'][$key]);
            unset($_SESSION[$key]);
        }
    }
}

// Validate session integrity - allow agent, super_agent, and customer
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['agent', 'super_agent', 'customer'])) {
    header('Location: logout.php');
    exit();
}

// CSRF protection for sensitive operations
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}



$result = Database::preparedQuery("SELECT * FROM `site`");
if ($result['success'] && !empty($result['data'])) {
    $siteData = $result['data'][0]; // Get first row
} else {
    $siteData = false;
    error_log("Failed to get site data: " . ($result['error'] ?? 'Unknown error'));
}
date_default_timezone_set('GMT');

// Get user's current balance and information with validation
$stmt = $conn->prepare("SELECT username, email, balance, role, phone FROM agents WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header('Location: logout.php');
    exit();
}

$balance = isset($user['balance']) ? floatval($user['balance']) : 0;
$username = isset($user['username']) ? htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') : 'Unknown';
$user_email = isset($user['email']) ? htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') : '';
$user_phone = isset($user['phone']) ? htmlspecialchars($user['phone'], ENT_QUOTES, 'UTF-8') : '';
$role = isset($user['role']) ? $user['role'] : 'agent';

// Payment configuration and minimum top-up are now loaded in user_index.php for all pages

// Validate balance
if (!validateBalance($balance)) {
    error_log("Invalid balance detected for user $user_id: $balance");
    $balance = 0;
}

// Initialize notification manager and get notifications
$notificationManager = new AdminNotificationManager($conn);
$notifications = $notificationManager->getUserNotifications($user_id, $role, 5, 0, true); // Get 5 unread notifications
$unreadCount = $notificationManager->getUnreadCount($user_id, $role);

// Minimum top-up manager is initialized in user_index.php for all pages

// Handle notification actions
if (isset($_POST['mark_notification_read'])) {
    $notificationId = intval($_POST['notification_id']);
    $result = $notificationManager->markAsRead($notificationId, $user_id, $role);
    if ($result['success']) {
        // Update notification count immediately
        $unreadCount = $notificationManager->getUnreadCount($user_id, $role);
        $notifications = $notificationManager->getUserNotifications($user_id, $role, 5, 0, true);
        // Show success message without redirect
        $success_message = "Notification marked as read!";
    } else {
        $error_message = "Failed to mark notification as read: " . $result['message'];
    }
}

if (isset($_POST['mark_all_read'])) {
    $result = $notificationManager->markAllAsRead($user_id, $role);
    if ($result['success']) {
        // Update notification count immediately
        $unreadCount = $notificationManager->getUnreadCount($user_id, $role);
        $notifications = $notificationManager->getUserNotifications($user_id, $role, 5, 0, true);
        // Show success message without redirect
        $success_message = "All notifications marked as read!";
    } else {
        $error_message = "Failed to mark all notifications as read: " . $result['message'];
    }
}

// Initialize cart if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Cart validation and security functions
function validateCartItem($item) {
    // Validate required fields
    if (!isset($item['bundle']) || !isset($item['cost']) || !isset($item['beneficiary_number']) || !isset($item['network_type'])) {
        return ['valid' => false, 'error' => 'Missing required cart item fields'];
    }
    
    // Validate bundle format
    if (!preg_match('/^\d+(\.\d+)?GB$/', $item['bundle'])) {
        return ['valid' => false, 'error' => 'Invalid bundle format'];
    }
    
    // Validate cost (must be positive number)
    if (!is_numeric($item['cost']) || $item['cost'] <= 0 || $item['cost'] > 10000) {
        return ['valid' => false, 'error' => 'Invalid cost value'];
    }
    
    // Validate beneficiary number (10 digits)
    if (!preg_match('/^\d{10}$/', $item['beneficiary_number'])) {
        return ['valid' => false, 'error' => 'Invalid phone number format'];
    }
    
    // Validate network type
    if (!in_array($item['network_type'], ['mtn', 'telecel', 'airtel_tigo', 'big_time'])) {
        return ['valid' => false, 'error' => 'Invalid network type'];
    }
    
    return ['valid' => true];
}

function validateCart($cart) {
    if (!is_array($cart)) {
        return ['valid' => false, 'error' => 'Cart must be an array'];
    }
    
    if (count($cart) > 50) { // Limit cart size
        return ['valid' => false, 'error' => 'Cart size limit exceeded (max 50 items)'];
    }
    
    $totalCost = 0;
    $networkTypes = [];
    
    foreach ($cart as $index => $item) {
        $validation = validateCartItem($item);
        if (!$validation['valid']) {
            return ['valid' => false, 'error' => "Item $index: " . $validation['error']];
        }
        
        $totalCost += $item['cost'];
        
        // Check for network mixing
        if (!in_array($item['network_type'], $networkTypes)) {
            $networkTypes[] = $item['network_type'];
        }
    }
    
    // Validate total cost bounds
    if ($totalCost <= 0 || $totalCost > 50000) { // Max 50,000 GHS per cart
        return ['valid' => false, 'error' => 'Invalid total cost'];
    }
    
    // Check for network mixing (only allow one network type per cart)
    if (count($networkTypes) > 1) {
        return ['valid' => false, 'error' => 'Cannot mix different network types in one cart'];
    }
    
    return ['valid' => true, 'total_cost' => $totalCost];
}

function sanitizeCartItem($item) {
    return [
        'bundle' => htmlspecialchars(trim($item['bundle']), ENT_QUOTES, 'UTF-8'),
        'cost' => floatval($item['cost']),
        'beneficiary_number' => preg_replace('/[^0-9]/', '', $item['beneficiary_number']),
        'network_type' => in_array($item['network_type'], ['mtn', 'telecel', 'airtel_tigo', 'big_time']) ? $item['network_type'] : 'mtn'
    ];
}

function validateBalance($balance) {
    if (!is_numeric($balance) || $balance < 0 || $balance > 1000000) { // Max 1M GHS balance
        return false;
    }
    return true;
}

// Network validation function
function validatePhoneForNetwork($phoneNumber, $networkType) {
    $phone = preg_replace('/[^0-9]/', '', $phoneNumber);
    
    // Check if phone number is 10 digits
    if (strlen($phone) !== 10) {
        return false;
    }
    
    $prefix = substr($phone, 0, 3);
    
    $networkPrefixes = [
        'mtn' => ['024', '025', '053', '054', '055', '059'],
        'telecel' => ['020', '050'],
        'airtel_tigo' => ['027', '057', '026', '056'],
        'big_time' => ['027', '057', '026', '056']
    ];
    
    return isset($networkPrefixes[$networkType]) && in_array($prefix, $networkPrefixes[$networkType]);
}

// shouldUseExternalAPI() function is already declared in config_api.php

// Handle bulk text input
if (isset($_POST['add_bulk_orders'])) {
    $bulkText = trim($_POST['bulk_orders_text']);
    $networkType = trim($_POST['network_type']);
    
    // Check if cart already has items from a different network
    if (!empty($_SESSION['cart'])) {
        $existingNetwork = $_SESSION['cart'][0]['network_type'];
        if ($existingNetwork !== $networkType) {
            $networkNames = [
                'mtn' => 'MTN',
                'telecel' => 'Telecel (Vodafone)',
                'airtel_tigo' => 'AirtelTigo'
            ];
            $error_message = "Cannot mix networks! Your cart contains {$networkNames[$existingNetwork]} orders. Please checkout or clear cart before adding {$networkNames[$networkType]} orders.";
        } else {
            // Same network, proceed with bulk processing
            processBulkOrders($bulkText, $networkType, $role);
        }
        } else {
            // Empty cart, proceed with bulk processing
            processBulkOrders($bulkText, $networkType, $role);
        }
    }

// Helper function to process bulk orders
function processBulkOrders($bulkText, $networkType, $role) {
    global $conn, $success_message, $error_message;
    
    // Validate input parameters
    if (!in_array($networkType, ['mtn', 'telecel', 'airtel_tigo', 'big_time'])) {
        $error_message = "Invalid network type";
        return;
    }
    
    if (!in_array($role, ['agent', 'super_agent', 'customer'])) {
        $error_message = "Invalid user role";
        return;
    }
    
    // Validate and sanitize bulk text
    $bulkText = trim($bulkText);
    if (strlen($bulkText) > 10000) { // Limit bulk text size
        $error_message = "Bulk text too large (max 10,000 characters)";
        return;
    }
    
    $lines = explode("\n", $bulkText);
    $addedCount = 0;
    $rejectedOrders = [];
    $lineNumber = 0;
    
    // Limit number of lines
    if (count($lines) > 100) {
        $error_message = "Too many lines in bulk text (max 100 lines)";
        return;
    }
    
    foreach ($lines as $line) {
        $lineNumber++;
        $line = trim($line);
        if (empty($line)) continue;
        
        // Split by space or tab to get phone number and bundle size
        $parts = preg_split('/[\s\t]+/', $line, 2);
        if (count($parts) >= 2) {
            $beneficiaryNumber = trim($parts[0]);
            $packageSize = floatval(trim($parts[1]));
            
            // Validate phone number format first
            $cleanPhone = preg_replace('/[^0-9]/', '', $beneficiaryNumber);
            if (strlen($cleanPhone) !== 10) {
                $rejectedOrders[] = "Line $lineNumber: $beneficiaryNumber - Phone number must be 10 digits";
                continue;
            }
            
            // Validate phone number against selected network
            if (!validatePhoneForNetwork($beneficiaryNumber, $networkType)) {
                $networkNames = [
                    'mtn' => 'MTN',
                    'telecel' => 'Telecel (Vodafone)',
                    'airtel_tigo' => 'AirtelTigo',
                    'big_time' => 'Big-Time'
                ];
                $networkPrefixes = [
                    'mtn' => ['024', '025', '053', '054', '055', '059'],
                    'telecel' => ['020', '050'],
                    'airtel_tigo' => ['027', '057', '026', '056'],
                    'big_time' => ['028', '058']
                ];
                $validPrefixes = implode(', ', $networkPrefixes[$networkType]);
                $rejectedOrders[] = "Line $lineNumber: $beneficiaryNumber - Invalid prefix for {$networkNames[$networkType]}. Valid prefixes: $validPrefixes";
                continue;
            }
            
            // Validate package size bounds
            if ($packageSize <= 0 || $packageSize > 1000) {
                $rejectedOrders[] = "Line $lineNumber: $beneficiaryNumber - Invalid package size (must be between 0.1 and 1000 GB)";
                continue;
            }
            
            // Get custom pricing for exact package size
            require_once 'app/classes/CustomPricingManager.php';
            $pricingManager = new CustomPricingManager($conn);
            $bundleLabel = $packageSize . 'GB';
            $pricingResult = $pricingManager->calculatePrice($bundleLabel, $networkType, $role);
            $cost = $pricingResult['price'];
            
            // Validate pricing result
            if ($cost === null || $cost === false || !is_numeric($cost) || $cost <= 0 || $cost > 10000) {
                $rejectedOrders[] = "Line $lineNumber: $beneficiaryNumber $packageSize GB - No valid pricing set for this package size";
                continue;
            }
            
            // Create cart item with validation
            $cartItem = [
                'bundle' => $packageSize . 'GB',
                'cost' => floatval($cost),
                'beneficiary_number' => $cleanPhone,
                'network_type' => $networkType
            ];
            
            // Validate cart item before adding
            $itemValidation = validateCartItem($cartItem);
            if (!$itemValidation['valid']) {
                $rejectedOrders[] = "Line $lineNumber: $beneficiaryNumber - " . $itemValidation['error'];
                continue;
            }
            
            // Sanitize and add to cart
            $sanitizedItem = sanitizeCartItem($cartItem);
            $_SESSION['cart'][] = $sanitizedItem;
            $addedCount++;
        } else {
            $rejectedOrders[] = "Line $lineNumber: Invalid format (expected: phone_number package_size)";
        }
    }
    
    // Validate entire cart after adding items
    $cartValidation = validateCart($_SESSION['cart']);
    if (!$cartValidation['valid']) {
        // Clear cart if validation fails
        $_SESSION['cart'] = [];
        $error_message = "Cart validation failed: " . $cartValidation['error'];
        return;
    }
    
    // Provide detailed feedback
    if ($addedCount > 0) {
        $success_message = "Successfully added $addedCount orders from bulk text!";
        if (!empty($rejectedOrders)) {
            $success_message .= " " . count($rejectedOrders) . " orders were rejected.";
            $_SESSION['bulk_rejected_orders'] = $rejectedOrders;
        }
    } else {
        $error_message = "No valid orders found in the text.";
        if (!empty($rejectedOrders)) {
            $_SESSION['bulk_rejected_orders'] = $rejectedOrders;
        }
    }
    
}

// Add bundle to cart manually
if (isset($_POST['add_to_cart'])) {
    $selectedPackage = $_POST['bundle_size'];
    $networkType = $_POST['network_type'];
    $beneficiaryNumber = $_POST['beneficiary_number'];
    
    // Check if cart already has items from a different network
    if (!empty($_SESSION['cart'])) {
        $existingNetwork = $_SESSION['cart'][0]['network_type'];
        if ($existingNetwork !== $networkType) {
            $networkNames = [
                'mtn' => 'MTN',
                'telecel' => 'Telecel (Vodafone)',
                'airtel_tigo' => 'AirtelTigo'
            ];
            $error_message = "Cannot mix networks! Your cart contains {$networkNames[$existingNetwork]} orders. Please checkout or clear cart before adding {$networkNames[$networkType]} orders.";
        } else {
            // Same network, proceed with adding
            addToCart($selectedPackage, $networkType, $beneficiaryNumber, $role, $balance);
        }
        } else {
            // Empty cart, proceed with adding
            addToCart($selectedPackage, $networkType, $beneficiaryNumber, $role, $balance);
        }
    }

// Helper function to add item to cart
function addToCart($selectedPackage, $networkType, $beneficiaryNumber, $role, $balance) {
    global $conn, $success_message, $error_message;
    
    // Validate input parameters
    if (!in_array($networkType, ['mtn', 'telecel', 'airtel_tigo', 'big_time'])) {
        $error_message = "Invalid network type";
        return;
    }
    
    if (!in_array($role, ['agent', 'super_agent', 'customer'])) {
        $error_message = "Invalid user role";
        return;
    }
    
    // Validate and sanitize package selection
    $selectedPackage = trim($selectedPackage);
    if (empty($selectedPackage) || !preg_match('/^\d+(\.\d+)?GB$/', $selectedPackage)) {
        $error_message = "Invalid package format";
        return;
    }
    
    // Validate phone number format first
    $cleanPhone = preg_replace('/[^0-9]/', '', $beneficiaryNumber);
    if (strlen($cleanPhone) !== 10) {
        $error_message = "Phone number must be 10 digits";
        return;
    }
    
    // Validate phone number against selected network
    if (!validatePhoneForNetwork($beneficiaryNumber, $networkType)) {
        $networkNames = [
            'mtn' => 'MTN',
            'telecel' => 'Telecel (Vodafone)',
            'airtel_tigo' => 'AirtelTigo',
            'big_time' => 'Big-Time'
        ];
        $networkPrefixes = [
            'mtn' => ['024', '025', '053', '054', '055', '059'],
            'telecel' => ['020', '050'],
            'airtel_tigo' => ['027', '057', '026', '056'],
            'big_time' => ['028', '058']
        ];
        $validPrefixes = implode(', ', $networkPrefixes[$networkType]);
        $error_message = "Invalid phone number for {$networkNames[$networkType]}. Valid prefixes: $validPrefixes";
        return;
    }
    
    // Get custom pricing for the selected package
    require_once 'app/classes/CustomPricingManager.php';
    $pricingManager = new CustomPricingManager($conn);
    $pricingResult = $pricingManager->calculatePrice($selectedPackage, $networkType, $role);
    $cost = $pricingResult['price'];
    
    // Validate pricing result
    if ($cost === null || $cost === false || !is_numeric($cost) || $cost <= 0 || $cost > 10000) {
        $error_message = "No valid pricing set for " . $selectedPackage . ". Please contact admin to set up pricing for this package.";
        return;
    }
    
    // Create cart item with validation
    $cartItem = [
        'bundle' => $selectedPackage,
        'cost' => floatval($cost),
        'beneficiary_number' => $cleanPhone,
        'network_type' => $networkType
    ];
    
    // Validate cart item
    $itemValidation = validateCartItem($cartItem);
    if (!$itemValidation['valid']) {
        $error_message = $itemValidation['error'];
        return;
    }
    
    // Check balance
    if ($balance < $cost) {
        $shortfall = $cost - $balance;
        $error_message = "Insufficient balance! You need GHS " . number_format($shortfall, 2) . " more to add this " . $selectedPackage . " bundle.";
        return;
    }
    
    // Validate entire cart before adding
    $tempCart = $_SESSION['cart'];
    $tempCart[] = $cartItem;
    $cartValidation = validateCart($tempCart);
    
    if (!$cartValidation['valid']) {
        $error_message = "Cannot add item to cart: " . $cartValidation['error'];
        return;
    }
    
    // Sanitize and add to cart
    $sanitizedItem = sanitizeCartItem($cartItem);
    $_SESSION['cart'][] = $sanitizedItem;
    $success_message = "Bundle added to cart!";
}

// Remove item from cart
if (isset($_POST['remove_item'])) {
    $index = $_POST['item_index'];
    unset($_SESSION['cart'][$index]);
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    $success_message = "Item removed from cart!";
}

// Clear rejected orders
if (isset($_POST['clear_rejected_orders'])) {
    unset($_SESSION['bulk_rejected_orders']);
    $success_message = "Rejected orders cleared!";
}

// Checkout
if (isset($_POST['checkout'])) {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error_message = "Invalid request. Please try again.";
    } elseif (isset($_SESSION['checkout_in_progress']) && $_SESSION['checkout_in_progress'] === true) {
        $error_message = "Checkout already in progress. Please wait for the current transaction to complete.";
    } else {
        // Set checkout in progress flag with timestamp
        $_SESSION['checkout_in_progress'] = true;
        $_SESSION['submission_timestamps']['checkout_in_progress'] = time();
        // Validate cart before processing
        $cartValidation = validateCart($_SESSION['cart']);
        if (!$cartValidation['valid']) {
            $error_message = "Cart validation failed: " . $cartValidation['error'];
            $_SESSION['cart'] = []; // Clear invalid cart
        } else {
            $totalCost = $cartValidation['total_cost'];
            
            // Re-validate balance with fresh data to prevent race conditions
            $stmt = $conn->prepare("SELECT balance FROM agents WHERE id = ? FOR UPDATE");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $currentBalance = $result->fetch_assoc()['balance'];
            $stmt->close();
            
            if (!validateBalance($currentBalance)) {
                $error_message = "Invalid balance detected. Please refresh and try again.";
            } elseif ($currentBalance < $totalCost) {
                $shortfall = $totalCost - $currentBalance;
                $error_message = "Insufficient balance for checkout! You need GHS " . number_format($shortfall, 2) . " more to complete this order.";
            } else {
                // Start database transaction
                $conn->autocommit(false);
                
                try {
                    $newBalance = $currentBalance - $totalCost;
                    
                    // Update balance with prepared statement
                    $stmt = $conn->prepare("UPDATE agents SET balance = ? WHERE id = ?");
                    $stmt->bind_param("di", $newBalance, $user_id);
                    if (!$stmt->execute()) {
                        throw new Exception("Failed to update balance");
                    }
                    $stmt->close();
                    
                    // Record payment transaction
                    $stmt = $conn->prepare("INSERT INTO orders_payments (user_id, total_amount) VALUES (?, ?)");
                    $stmt->bind_param("id", $user_id, $totalCost);
                    if (!$stmt->execute()) {
                        throw new Exception("Failed to record payment");
                    }
                    $stmt->close();

                    $apiResults = [];
                    $successCount = 0;
                    $failedCount = 0;

                    foreach ($_SESSION['cart'] as $item) {
                        // Validate each cart item before processing
                        $itemValidation = validateCartItem($item);
                        if (!$itemValidation['valid']) {
                            $failedCount++;
                            $apiResults[] = "❌ " . $item['beneficiary_number'] . " - " . $itemValidation['error'];
                            continue;
                        }
                        
                        $bundle = $item['bundle'];
                        $cost = $item['cost'];
                        $beneficiaryNumber = $item['beneficiary_number'];
                        $networkType = $item['network_type'];

                        // Set status: 'delivered' for airtel_tigo, 'pending' for others
                        $orderStatus = ($networkType === 'airtel_tigo') ? 'delivered' : 'pending';

                        // Insert into agent_orders table
                        $stmt = $conn->prepare("INSERT INTO agent_orders (agent_id, package_size, amount, beneficiary_number, network_type, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                        $stmt->bind_param("isssss", $user_id, $bundle, $cost, $beneficiaryNumber, $networkType, $orderStatus);
                        if (!$stmt->execute()) {
                            throw new Exception("Failed to create order for $beneficiaryNumber");
                        }
                        $agentOrderId = $stmt->insert_id;
                        $stmt->close();

                        // Log per-order item balance change
                        if (!BalanceHistory::log($conn, $user_id, -1 * $cost, 'order', $agentOrderId, $beneficiaryNumber)) {
                            error_log("Failed to log balance history for order $agentOrderId");
                        }

                        // Check if we should use external API for this network
                        if (shouldUseExternalAPI($networkType)) {
                            $apiService = new ExternalAPIService($networkType);
                            $capacity = $apiService->convertPackageSize($bundle);
                            $cleanPhone = $apiService->validatePhoneNumber($beneficiaryNumber);
                            
                            if ($cleanPhone) {
                                // Call external API with agent order ID for tracking
                                $apiResponse = $apiService->purchaseData($cleanPhone, $networkType, $capacity, 'wallet', $agentOrderId);
                                
                                if ($apiResponse['success']) {
                                    // Get the external API's transaction reference
                                    $externalApiReference = $apiResponse['data']['data']['transactionReference'] ?? null;
                                    $purchaseId = $apiResponse['data']['data']['purchaseId'] ?? null;
                                    
                                    $dataWebsiteTransactionId = $purchaseId ? (string)$purchaseId : null;
                                    
                                    // Keep status as 'delivered' for airtel_tigo, 'pending' for others
                                    $apiSuccessStatus = ($networkType === 'airtel_tigo') ? 'delivered' : 'pending';
                                    
                                    // Update agent_orders with external transaction details
                                    $updateStmt = $conn->prepare("UPDATE agent_orders SET status = ?, external_transaction_id = ?, external_reference = ? WHERE id = ?");
                                    $updateStmt->bind_param("sssi", $apiSuccessStatus, $dataWebsiteTransactionId, $externalApiReference, $agentOrderId);
                                    $updateStmt->execute();
                                    $updateStmt->close();
                                    
                                    $successCount++;
                                    $statusMsg = ($networkType === 'airtel_tigo') ? 'Delivered' : 'Pending Delivery';
                                    $apiResults[] = "✅ $beneficiaryNumber ($bundle) - API Success ($statusMsg)";
                                } else {
                                    // API call failed
                                    $updateStmt = $conn->prepare("UPDATE agent_orders SET status = 'failed' WHERE id = ?");
                                    $updateStmt->bind_param("i", $agentOrderId);
                                    $updateStmt->execute();
                                    $updateStmt->close();
                                    
                                    $errorMsg = $apiResponse['error'] ?? 'Unknown API error';
                                    $failedCount++;
                                    $apiResults[] = "❌ $beneficiaryNumber ($bundle) - API Failed: $errorMsg";
                                }
                            } else {
                                $failedCount++;
                                $apiResults[] = "❌ $beneficiaryNumber ($bundle) - Invalid phone number";
                            }
                        } else {
                            // External API not enabled for this network
                            $successCount++;
                            $apiResults[] = "✅ $beneficiaryNumber ($bundle) - Order saved (No external API)";
                        }
                    }

                    // Commit transaction
                    $conn->commit();
                    $conn->autocommit(true);
                    
                    $_SESSION['cart'] = [];
                    
                    // Create detailed success message
                    $message = "Checkout successful! ";
                    if ($successCount > 0) {
                        $message .= "$successCount orders processed successfully. ";
                    }
                    if ($failedCount > 0) {
                        $message .= "$failedCount orders failed. ";
                    }
                    $message .= "Check your order history for details.";
                    
                    // Store success message in session so it persists after redirect
                    $_SESSION['checkout_success_message'] = $message;
                    
                    // Store API results in session for detailed view (optional)
                    $_SESSION['last_checkout_results'] = $apiResults;
                    
                    // Clear checkout in progress flag
                    unset($_SESSION['checkout_in_progress']);
                    unset($_SESSION['submission_timestamps']['checkout_in_progress']);
                    
                    header('Location: user_index.php?page=dashboard&checkout=success');
                    exit();
                    
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $conn->rollback();
                    $conn->autocommit(true);
                    
                    // Clear checkout in progress flag on error
                    unset($_SESSION['checkout_in_progress']);
                    unset($_SESSION['submission_timestamps']['checkout_in_progress']);
                    
                    error_log("Checkout failed: " . $e->getMessage());
                    $error_message = "Checkout failed. Please try again.";
                }
            }
        }
    }
}

// Calculate total cost with validation
$totalCost = 0;
if (!empty($_SESSION['cart'])) {
    $cartValidation = validateCart($_SESSION['cart']);
    if ($cartValidation['valid']) {
        $totalCost = $cartValidation['total_cost'];
    } else {
        // Clear invalid cart
        $_SESSION['cart'] = [];
        $error_message = "Cart contains invalid items and has been cleared: " . $cartValidation['error'];
    }
}

// Handle checkout success/failure messages
if (isset($_GET['checkout'])) {
    if ($_GET['checkout'] === 'success') {
        // Check if there's a detailed message in session
        if (isset($_SESSION['checkout_success_message'])) {
            $success_message = $_SESSION['checkout_success_message'];
            unset($_SESSION['checkout_success_message']);
        } else {
            $success_message = "Checkout successful! Your orders have been processed.";
        }
    } elseif ($_GET['checkout'] === 'failed') {
        $error_message = "Checkout failed. Please try again or contact support.";
    }
}

// Handle top-up success/failure messages
if (isset($_GET['topup'])) {
    if ($_GET['topup'] === 'success' && isset($_GET['amount'])) {
    $topupAmount = floatval($_GET['amount']);
    $success_message = "Top-up successful! Your account has been credited with GHS " . number_format($topupAmount, 2);
    } elseif ($_GET['topup'] === 'failed') {
        $reference = isset($_GET['reference']) ? htmlspecialchars($_GET['reference']) : 'Unknown';
        $error_message = "Top-up failed. Reference: " . $reference . ". Please try again or contact support.";
    }
}

// Handle notification success messages
if (isset($_GET['notification'])) {
    switch ($_GET['notification']) {
        case 'marked_read':
            $success_message = "Notification marked as read!";
            break;
        case 'all_marked_read':
            $success_message = "All notifications marked as read!";
            break;
    }
}
?>

<!-- Compact Dashboard Header -->
<div class="mb-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <!-- Welcome Section -->
        <div class="flex items-center space-x-3">
            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl flex items-center justify-center shadow-lg">
                <i class="fas fa-user-tie text-white text-xl"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-white">Welcome back, <?php echo $username; ?>!</h1>
                <p class="text-sm text-gray-400">Ready to process data bundles?</p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="flex flex-wrap gap-2">
            <a href="?page=today_orders" class="flex items-center px-3 py-2 bg-purple-500/20 text-purple-300 rounded-lg hover:bg-purple-500/30 transition-colors text-sm">
                <i class="fas fa-chart-line mr-1"></i>Today's Orders
            </a>
            <a href="?page=balance_history" class="flex items-center px-3 py-2 bg-blue-500/20 text-blue-300 rounded-lg hover:bg-blue-500/30 transition-colors text-sm">
                <i class="fas fa-history mr-1"></i>History
            </a>
            <a href="?page=api_keys" class="flex items-center px-3 py-2 bg-green-500/20 text-green-300 rounded-lg hover:bg-green-500/30 transition-colors text-sm">
                <i class="fas fa-key mr-1"></i>API Keys
            </a>
        </div>
    </div>
</div>

<!-- Compact Balance & Stats Grid -->
<div class="mb-6">
    <!-- Balance Card -->
    <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl p-4 shadow-lg border border-gray-700">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-gradient-to-r from-green-400 to-emerald-500 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-wallet text-white text-lg"></i>
            </div>
            <div>
                    <h3 class="text-base font-semibold text-white">Account Balance</h3>
                    <p class="text-xs text-gray-400">Available funds for data purchases</p>
            </div>
        </div>
            <div class="text-right">
                <p class="text-2xl font-bold text-white"><?php echo number_format($balance, 2); ?> GHS</p>
                <p class="text-xs text-gray-400">Current Balance</p>
    </div>
            </div>
        
        <!-- Compact Balance Actions -->
        <div class="flex flex-wrap gap-2">
            <button onclick="showTopUpModal()" class="flex items-center px-3 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors text-sm">
                <i class="fas fa-plus mr-1"></i>Top Up
            </button>
            <a href="?page=balance_history" class="flex items-center px-3 py-2 bg-gray-700 text-gray-300 rounded-lg hover:bg-gray-600 transition-colors text-sm">
                <i class="fas fa-chart-line mr-1"></i>History
        </a>
    </div>
</div>

<!-- Top-Up Modal is now in user_footer.php (shared across all pages) -->

<!-- Compact Order Creation Section -->
<div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl p-4 sm:p-6 shadow-lg border border-gray-700 mb-6 mt-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4">
        <div class="mb-3 sm:mb-0">
            <h2 class="text-xl font-bold text-white mb-1">Create Data Orders</h2>
            <p class="text-sm text-gray-400">Add single orders or bulk upload multiple orders</p>
        </div>
        
        <!-- Compact Tab Navigation -->
        <div class="flex bg-gray-700 p-1 rounded-lg w-full sm:w-auto">
            <button onclick="showTab('single')" class="tab-btn active flex-1 sm:flex-none px-4 py-2 rounded-lg text-xs font-medium transition-all flex items-center justify-center" id="single-tab">
                <i class="fas fa-plus mr-1"></i>Single Order
            </button>
            <button onclick="showTab('bulk')" class="tab-btn flex-1 sm:flex-none px-4 py-2 rounded-lg text-xs font-medium transition-all flex items-center justify-center" id="bulk-tab">
                <i class="fas fa-paste mr-1"></i>Bulk Upload
            </button>
        </div>
    </div>

    <!-- Compact Single Order Form -->
    <div id="single-content" class="tab-content">
        <form action="" method="post" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- Network Selection -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-white mb-2">
                        <i class="fas fa-network-wired mr-2 text-blue-400"></i>Network Provider
                    </label>
                    <select name="network_type" id="network_type" class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-3 py-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" required onchange="updatePhonePlaceholder()">
                        <option value="">Choose Network</option>
                        <option value="mtn">MTN Ghana</option>
                        <option value="telecel">Telecel (Vodafone)</option>
                        <option value="airtel_tigo">AirtelTigo</option>
                        <option value="big_time">Big-Time Ghana</option>
                    </select>
                </div>
                
                <!-- Phone Number -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-white mb-2">
                        <i class="fas fa-mobile-alt mr-2 text-green-400"></i>Phone Number
                    </label>
                    <input type="text" name="beneficiary_number" id="beneficiary_number" class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-3 py-3 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" placeholder="0247965501" required>
                    <div id="phone_validation" class="mt-1 text-xs"></div>
                </div>
                
                <!-- Package Selection -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-white mb-2">
                        <i class="fas fa-database mr-2 text-purple-400"></i>Data Package
                    </label>
                    <select name="bundle_size" id="bundle_size" class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-3 py-3 text-sm focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all" required onchange="updateSelectedPackage()">
                        <option value="">Select Package</option>
                    </select>
                    <div class="mt-2 p-2 bg-gray-800 rounded-lg">
                        <p class="text-xs text-gray-400">Estimated Cost:</p>
                        <p class="text-base font-bold text-green-400" id="calculated_price">GHS 0.00</p>
                </div>
            </div>
            </div>
            
            <!-- Compact Submit Button -->
            <div class="pt-3">
                <button type="submit" name="add_to_cart" class="w-full bg-gradient-to-r from-green-500 to-emerald-600 text-white py-3 rounded-lg font-semibold hover:from-green-600 hover:to-emerald-700 transition-all shadow-lg">
                    <i class="fas fa-cart-plus mr-2"></i>Add to Shopping Cart
            </button>
            </div>
        </form>
    </div>

    <!-- Compact Bulk Order Form -->
    <div id="bulk-content" class="tab-content hidden">
        <form action="" method="post" class="space-y-4">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- Network Selection -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-white mb-2">
                        <i class="fas fa-network-wired mr-2 text-blue-400"></i>Network Provider
                </label>
                    <select name="network_type" class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-3 py-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" required>
                        <option value="">Choose Network</option>
                        <option value="mtn">MTN Ghana</option>
                    <option value="telecel">Telecel (Vodafone)</option>
                    <option value="airtel_tigo">AirtelTigo</option>
                    <option value="big_time">Big-Time Ghana</option>
                </select>
            </div>
                
                <!-- Format Guide -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-white mb-2">
                        <i class="fas fa-info-circle mr-2 text-yellow-400"></i>Format Guide
                </label>
                    <div class="bg-gray-800 rounded-lg p-3 border border-gray-600">
                        <p class="text-xs text-gray-300 mb-2">Enter each order on a new line:</p>
                        <div class="bg-gray-900 rounded p-2 font-mono text-xs text-green-400">
                            0247965501 8<br>
                            0246145475 2<br>
                            059854479 5
            </div>
                        <p class="text-xs text-gray-400 mt-1">Format: phone_number space bundle_size_in_GB</p>
                    </div>
                </div>
            </div>
            
            <!-- Bulk Orders Textarea -->
            <div class="space-y-2">
                <label class="block text-sm font-medium text-white mb-2">
                    <i class="fas fa-paste mr-2 text-purple-400"></i>Bulk Orders Data
                </label>
                <textarea name="bulk_orders_text" rows="6" class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-3 py-3 text-sm focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all resize-none font-mono" placeholder="0247965501 8&#10;0246145475 2&#10;059854479 5" required></textarea>
                <div class="flex items-center justify-between text-xs text-gray-400">
                    <span><i class="fas fa-lightbulb mr-1"></i>Tip: Copy and paste from Excel or text files</span>
                    <span id="bulk_count" class="text-blue-400">0 orders detected</span>
                </div>
            </div>
            
            <!-- Compact Submit Button -->
            <div class="pt-3">
                <button type="submit" name="add_bulk_orders" class="w-full bg-gradient-to-r from-blue-500 to-indigo-600 text-white py-3 rounded-lg font-semibold hover:from-blue-600 hover:to-indigo-700 transition-all shadow-lg">
                    <i class="fas fa-upload mr-2"></i>Process Bulk Orders
            </button>
            </div>
        </form>
    </div>
</div>

<!-- Compact Rejected Orders Display -->
<?php if (!empty($_SESSION['bulk_rejected_orders'])): ?>
<div class="bg-red-900/20 border border-red-500/30 rounded-xl p-4 mb-4">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-base font-bold text-red-300">
            <i class="fas fa-exclamation-triangle mr-2"></i>Rejected Orders
        </h3>
        <span class="bg-red-500/20 text-red-300 px-2 py-1 rounded-full text-xs font-medium">
            <?php echo count($_SESSION['bulk_rejected_orders']); ?> rejected
        </span>
    </div>
    
    <div class="space-y-2 max-h-60 overflow-y-auto">
        <?php foreach ($_SESSION['bulk_rejected_orders'] as $rejectedOrder): ?>
        <div class="bg-gray-800 border border-red-500/30 rounded-lg p-3">
            <div class="flex items-start gap-3">
                <i class="fas fa-times-circle text-red-400 mt-0.5"></i>
                <span class="text-sm text-red-300"><?php echo htmlspecialchars($rejectedOrder); ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="mt-4 pt-4 border-t border-red-500/30">
        <p class="text-sm text-red-300">
            <i class="fas fa-info-circle mr-1"></i>
            Only orders with valid package sizes that exist in the system are added to cart.
        </p>
        <form action="" method="post" class="mt-3">
            <button type="submit" name="clear_rejected_orders" class="text-red-400 hover:text-red-300 text-sm font-medium">
                <i class="fas fa-times mr-1"></i>Clear Rejected Orders
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Simplified Cart Section -->
<?php if (!empty($_SESSION['cart'])): ?>
<div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-xl p-4 sm:p-6 shadow-lg border border-gray-700 mb-6">
    <!-- Cart Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 gap-3">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 sm:w-12 sm:h-12 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center flex-shrink-0">
                <i class="fas fa-shopping-cart text-white text-base sm:text-xl"></i>
            </div>
            <div>
                <h3 class="text-lg sm:text-xl font-bold text-white">Shopping Cart</h3>
                <p class="text-xs sm:text-sm text-gray-400"><?php echo count($_SESSION['cart']); ?> item<?php echo count($_SESSION['cart']) !== 1 ? 's' : ''; ?></p>
            </div>
        </div>
        <div class="flex items-center justify-between sm:justify-end gap-3">
            <span class="bg-green-500/20 text-green-300 px-3 py-1.5 sm:px-4 sm:py-2 rounded-full text-sm font-semibold">
                <?php echo number_format($totalCost, 2); ?> GHS
            </span>
        </div>
    </div>
    
    <!-- Cart Items -->
    <div class="space-y-2 sm:space-y-3">
        <?php foreach ($_SESSION['cart'] as $index => $item): ?>
        <div class="bg-gray-700/50 rounded-lg p-3 sm:p-4 border border-gray-600">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <!-- Left: Phone & Details -->
                <div class="flex-1 min-w-0">
                    <div class="flex items-start sm:items-center gap-2 sm:gap-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-gradient-to-r from-blue-400 to-blue-600 rounded-lg flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-mobile-alt text-white text-xs sm:text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm sm:text-base font-semibold text-white truncate"><?php echo htmlspecialchars($item['beneficiary_number']); ?></p>
                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                <p class="text-xs text-gray-300"><?php echo htmlspecialchars($item['bundle']); ?></p>
                                <span class="inline-block px-2 py-0.5 text-xs font-medium rounded-full
                                <?php 
                                switch($item['network_type']) {
                                    case 'mtn': echo 'bg-yellow-500/20 text-yellow-300 border border-yellow-500/30'; break;
                                    case 'telecel': echo 'bg-red-500/20 text-red-300 border border-red-500/30'; break;
                                    case 'airtel_tigo': echo 'bg-orange-500/20 text-orange-300 border border-orange-500/30'; break;
                                    case 'big_time': echo 'bg-purple-500/20 text-purple-300 border border-purple-500/30'; break;
                                    default: echo 'bg-gray-500/20 text-gray-300 border border-gray-500/30';
                                }
                                ?>">
                                    <?php echo strtoupper($item['network_type']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Right: Price & Remove -->
                <div class="flex items-center justify-between sm:justify-end gap-3 sm:gap-4">
                    <div class="text-right sm:text-right">
                        <p class="text-base sm:text-lg font-bold text-green-400"><?php echo htmlspecialchars(number_format($item['cost'], 2)); ?> GHS</p>
                    </div>
                    <form action="" method="post" class="inline">
                        <input type="hidden" name="item_index" value="<?php echo $index; ?>">
                        <button type="submit" name="remove_item" class="w-8 h-8 sm:w-9 sm:h-9 bg-red-500/20 text-red-400 rounded-lg hover:bg-red-500/30 transition-colors flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-trash text-xs sm:text-sm"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Recent Activity - Commented out
<div class="bg-white rounded-2xl p-6 mb-6 shadow-lg border border-gray-200/50">
    <h3 class="text-lg font-bold text-gray-900 mb-4">
        <i class="fas fa-list-ul mr-2"></i>Recent Activity
    </h3>
</div>
-->

<!-- Simplified Checkout Section -->
<?php if (!empty($_SESSION['cart'])): ?>
<div class="fixed bottom-0 left-0 right-0 sm:bottom-4 sm:left-auto sm:right-4 sm:w-auto sm:max-w-md z-50">
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-t-xl sm:rounded-xl p-4 shadow-2xl border-t border-gray-700 sm:border sm:border-gray-700 backdrop-blur-lg">
        <div class="flex flex-col gap-3">
            <!-- Total Display -->
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-300">Total Amount</span>
                <span class="text-xl font-bold text-green-400"><?php echo number_format($totalCost, 2); ?> GHS</span>
            </div>
            
            <!-- Checkout Button -->
            <form action="" method="post" class="w-full">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <button type="submit" name="checkout" class="w-full bg-gradient-to-r from-green-500 to-emerald-600 text-white py-3 rounded-lg font-bold shadow-lg hover:from-green-600 hover:to-emerald-700 transition-all flex items-center justify-center">
                    <i class="fas fa-credit-card mr-2"></i>Checkout Now
                </button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($_SESSION['cart'])): ?>
<!-- Spacer to prevent content overlap with fixed checkout button on mobile -->
<div class="cart-checkout-spacer block sm:hidden"></div>
<?php endif; ?>

<script>
    const networkPrefixes = {
        'mtn': ['024', '025', '053', '054', '055', '059'],
        'telecel': ['020', '050'],
        'airtel_tigo': ['027', '057', '026', '056'],
        'big_time': ['027', '057', '026', '056']
    };

    const networkNames = {
        'mtn': 'MTN',
        'telecel': 'Telecel (Vodafone)',
        'airtel_tigo': 'AirtelTigo',
        'big_time': 'Big-Time'
    };

    function showTab(tabName) {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.add('hidden');
        });
        
        // Remove active class from all tabs
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('bg-gray-600', 'text-white', 'shadow-sm');
            btn.classList.add('text-gray-400');
        });
        
        // Show selected tab content
        document.getElementById(tabName + '-content').classList.remove('hidden');
        
        // Add active class to selected tab
        document.getElementById(tabName + '-tab').classList.add('bg-gray-600', 'text-white', 'shadow-sm');
        document.getElementById(tabName + '-tab').classList.remove('text-gray-400');
        
        // Update bulk order counter if switching to bulk tab
        if (tabName === 'bulk') {
            updateBulkOrderCount();
        }
    }

    // Enhanced bulk order counter
    function updateBulkOrderCount() {
        const textarea = document.querySelector('textarea[name="bulk_orders_text"]');
        const counter = document.getElementById('bulk_count');
        
        if (textarea && counter) {
            const lines = textarea.value.trim().split('\n').filter(line => line.trim() !== '');
            const orderCount = lines.length;
            counter.textContent = `${orderCount} orders detected`;
            counter.className = orderCount > 0 ? 'text-blue-400' : 'text-gray-400';
        }
    }

    // Add event listener for bulk textarea
    document.addEventListener('DOMContentLoaded', function() {
        const bulkTextarea = document.querySelector('textarea[name="bulk_orders_text"]');
        if (bulkTextarea) {
            bulkTextarea.addEventListener('input', updateBulkOrderCount);
        }
        
        // Update notification bell count when notifications are marked as read
        updateNotificationBellCount();
    });
    
    // Function to update notification bell count
    function updateNotificationBellCount() {
        const notificationBells = document.querySelectorAll('.notification-bell');
        const notificationBadges = document.querySelectorAll('.notification-badge');
        
        notificationBells.forEach(bell => {
            if (<?php echo $unreadCount; ?> > 0) {
                bell.classList.add('has-notifications');
            } else {
                bell.classList.remove('has-notifications');
            }
        });
        
        notificationBadges.forEach(badge => {
            if (<?php echo $unreadCount; ?> > 0) {
                badge.textContent = <?php echo $unreadCount; ?> > 9 ? '9+' : <?php echo $unreadCount; ?>;
                badge.style.display = 'flex';
            } else {
                badge.style.display = 'none';
            }
        });
    }
    
    // Handle notification form submissions with AJAX
    function handleNotificationFormSubmission(form) {
        const formData = new FormData(form);
        const notificationId = formData.get('notification_id');
        const isMarkAllRead = form.querySelector('button[name="mark_all_read"]');
        
        // Show loading state
        const submitButton = form.querySelector('button[type="submit"]');
        const originalContent = submitButton.innerHTML;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        submitButton.disabled = true;
        
        // Prepare request data
        const requestData = {
            action: isMarkAllRead ? 'mark_all_read' : 'mark_read',
            notification_id: notificationId
        };
        
        // Submit to AJAX endpoint
        fetch('../api/update_notification.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(requestData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update notification count in UI
                updateNotificationCount(data.unread_count);
                
                // Update notification list with fresh data
                updateDashboardNotificationList(data.notifications);
                
                // Show success message
                showNotificationToast('success', data.message);
            } else {
                throw new Error(data.message || 'Failed to update notification');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotificationToast('error', 'Failed to update notification. Please try again.');
        })
        .finally(() => {
            // Restore button state
            submitButton.innerHTML = originalContent;
            submitButton.disabled = false;
        });
    }
    
    // Update notification count in UI
    function updateNotificationCount(count) {
        const notificationBells = document.querySelectorAll('.notification-bell');
        const notificationBadges = document.querySelectorAll('.notification-badge');
        
        notificationBells.forEach(bell => {
            if (count > 0) {
                bell.classList.add('has-notifications');
            } else {
                bell.classList.remove('has-notifications');
            }
        });
        
        notificationBadges.forEach(badge => {
            if (count > 0) {
                badge.textContent = count > 9 ? '9+' : count;
                badge.style.display = 'flex';
            } else {
                badge.style.display = 'none';
            }
        });
    }
    
    // Update notification list in dashboard with fresh data
    function updateDashboardNotificationList(notifications) {
        // Find notification sections in dashboard and update them
        const notificationSections = document.querySelectorAll('.notification-section');
        
        notificationSections.forEach(section => {
            if (notifications.length === 0) {
                section.innerHTML = `
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-gradient-to-r from-gray-700 to-gray-600 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-bell-slash text-2xl text-gray-400"></i>
                        </div>
                        <p class="text-sm text-gray-300 font-medium">No notifications</p>
                        <p class="text-xs text-gray-400 mt-1">You're all caught up!</p>
                    </div>
                `;
            } else {
                let notificationsHTML = '';
                notifications.forEach(notification => {
                    notificationsHTML += `
                        <div class="py-4 border-b border-gray-600 last:border-b-0 hover:bg-gradient-to-r hover:from-gray-700 hover:to-gray-600 transition-all duration-200">
                            <div class="flex items-start justify-between">
                                <div class="flex-1 min-w-0 pr-4">
                                    <div class="flex items-center space-x-2 mb-1">
                                        <div class="w-2 h-2 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full"></div>
                                        <h4 class="text-sm font-semibold text-white">${escapeHtml(notification.title)}</h4>
                                    </div>
                                    <p class="text-sm text-gray-300 mb-2 leading-relaxed">${escapeHtml(notification.message.length > 80 ? notification.message.substring(0, 80) + '...' : notification.message)}</p>
                                    <p class="text-xs text-gray-400 flex items-center">
                                        <i class="fas fa-clock mr-1"></i>${formatDate(notification.created_at)}
                                    </p>
                                </div>
                                <form method="POST" class="flex-shrink-0">
                                    <input type="hidden" name="notification_id" value="${notification.id}">
                                    <button type="submit" name="mark_notification_read" class="p-2 text-gray-400 hover:text-white transition-all duration-200 rounded-full hover:bg-gradient-to-r hover:from-green-500 hover:to-emerald-600 hover:shadow-lg transform hover:scale-105">
                                        <i class="fas fa-check text-sm"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    `;
                });
                
                // Add mark all read button if there are notifications
                if (notifications.length > 0) {
                    notificationsHTML += `
                        <div class="px-6 py-3 border-t border-gray-600 bg-gradient-to-r from-gray-800 to-gray-700">
                            <form method="POST">
                                <button type="submit" name="mark_all_read" class="w-full py-2 px-4 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl text-sm font-semibold hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                    <i class="fas fa-check-double mr-2"></i>Mark All Read
                                </button>
                            </form>
                        </div>
                    `;
                }
                
                section.innerHTML = notificationsHTML;
            }
        });
        
        // Re-attach event listeners to new forms
        attachDashboardNotificationFormListeners();
    }
    
    // Helper functions for dashboard
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { 
            month: 'short', 
            day: 'numeric', 
            hour: 'numeric', 
            minute: '2-digit',
            hour12: true 
        });
    }
    
    // Attach event listeners to dashboard notification forms
    function attachDashboardNotificationFormListeners() {
        const notificationForms = document.querySelectorAll('form[method="POST"]');
        notificationForms.forEach(form => {
            if (form.querySelector('input[name="notification_id"]') || form.querySelector('button[name="mark_all_read"]')) {
                // Remove existing listeners to prevent duplicates
                form.removeEventListener('submit', handleNotificationFormSubmission);
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    handleNotificationFormSubmission(this);
                });
            }
        });
    }
    
    // Show notification toast
    function showNotificationToast(type, message) {
        const toast = document.createElement('div');
        toast.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg transition-all duration-300 ${
            type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
        }`;
        toast.innerHTML = `
            <div class="flex items-center space-x-2">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 3000);
    }
    
    // Add event listeners to notification forms
    document.addEventListener('DOMContentLoaded', function() {
        attachDashboardNotificationFormListeners();
    });

    // Top-up modal functions are now in user_footer.php (shared across all pages)

    function updatePhonePlaceholder() {
        const networkSelect = document.getElementById('network_type');
        const phoneInput = document.getElementById('beneficiary_number');
        const network = networkSelect.value;
        
        if (network && networkPrefixes[network]) {
            const prefix = networkPrefixes[network][0];
            phoneInput.placeholder = `e.g., ${prefix}1234567`;
            phoneInput.title = `Enter ${networkNames[network]} number starting with: ${networkPrefixes[network].join(', ')}`;
        } else {
            phoneInput.placeholder = '0247965501';
            phoneInput.title = 'Enter phone number';
        }
        
        document.getElementById('phone_validation').innerHTML = '';
    }

    function validatePhoneNumber() {
        const phoneInput = document.getElementById('beneficiary_number');
        const networkSelect = document.getElementById('network_type');
        const validationDiv = document.getElementById('phone_validation');
        
        const phone = phoneInput.value.trim();
        const network = networkSelect.value;
        
        if (!phone || !network) {
            validationDiv.innerHTML = '';
            return;
        }
        
        const cleanPhone = phone.replace(/\D/g, '');
        
        if (cleanPhone.length !== 10) {
            validationDiv.innerHTML = '<span class="text-red-400"><i class="fas fa-times-circle mr-1"></i>Phone number must be 10 digits</span>';
            return;
        }
        
        const prefix = cleanPhone.substring(0, 3);
        
        if (networkPrefixes[network] && networkPrefixes[network].includes(prefix)) {
            validationDiv.innerHTML = '<span class="text-green-400"><i class="fas fa-check-circle mr-1"></i>Valid ' + networkNames[network] + ' number</span>';
        } else {
            const validPrefixes = networkPrefixes[network] ? networkPrefixes[network].join(', ') : '';
            validationDiv.innerHTML = '<span class="text-red-400"><i class="fas fa-times-circle mr-1"></i>Invalid prefix for ' + networkNames[network] + '. Valid prefixes: ' + validPrefixes + '</span>';
        }
    }

    // Store available packages globally
    let availablePackages = [];

    function loadAvailablePackages() {
        const networkType = document.getElementById('network_type').value;
        
        if (!networkType) {
            document.getElementById('bundle_size').innerHTML = '<option value="">Select a package...</option>';
            document.getElementById('calculated_price').innerText = "GHS 0.00";
            return;
        }
        
        fetch('get_available_packages.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'network_type=' + encodeURIComponent(networkType) + '&user_role=<?php echo $role; ?>'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.packages) {
                availablePackages = data.packages;
                updatePackageDropdown();
            } else {
                document.getElementById('bundle_size').innerHTML = '<option value="">No packages available</option>';
                document.getElementById('calculated_price').innerText = "No packages available";
            }
        })
        .catch(error => {
            console.error('Error loading packages:', error);
            document.getElementById('bundle_size').innerHTML = '<option value="">Error loading packages</option>';
            document.getElementById('calculated_price').innerText = "Error loading packages";
        });
    }

    function updatePackageDropdown() {
        const bundleSelect = document.getElementById('bundle_size');
        bundleSelect.innerHTML = '<option value="">Select a package...</option>';
        
        availablePackages.forEach(package => {
            const option = document.createElement('option');
            option.value = package.package_size;
            option.textContent = package.display_text;
            option.dataset.cost = package.cost;
            option.dataset.packageSizeGb = package.package_size_gb;
            bundleSelect.appendChild(option);
        });
    }

    function updateSelectedPackage() {
        const bundleSelect = document.getElementById('bundle_size');
        const selectedOption = bundleSelect.options[bundleSelect.selectedIndex];
        
        if (selectedOption && selectedOption.dataset.cost) {
            const price = parseFloat(selectedOption.dataset.cost).toFixed(2);
            document.getElementById('calculated_price').innerText = "GHS " + price;
        } else {
            document.getElementById('calculated_price').innerText = "GHS 0.00";
        }
    }

    // Event listeners
    document.addEventListener('DOMContentLoaded', function() {
        const phoneInput = document.getElementById('beneficiary_number');
        const networkSelect = document.getElementById('network_type');
        
        if (phoneInput) {
            phoneInput.addEventListener('input', function() {
                this.value = this.value.replace(/\D/g, '');
                if (this.value.length > 10) {
                    this.value = this.value.substring(0, 10);
                }
                validatePhoneNumber();
            });
        }
        
        if (networkSelect) {
            networkSelect.addEventListener('change', function() {
                updatePhonePlaceholder();
                loadAvailablePackages();
            });
        }
    });
</script>

<style>
    /* Notification Bell Animation */
    .notification-bell {
        animation: none;
    }
    
    .notification-bell.has-notifications {
        animation: shake 0.5s ease-in-out 3;
    }
    
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-2px); }
        75% { transform: translateX(2px); }
    }
    
    /* Mobile cart spacing - prevent overlap with fixed checkout */
    @media (max-width: 640px) {
        .cart-checkout-spacer {
            height: 100px;
        }
    }
</style>

<!-- Enhanced Notification System -->
<?php if (isset($success_message)): ?>
<div id="notification-success" class="notification-toast notification-success">
    <div class="notification-content">
        <div class="notification-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="notification-body">
            <h4 class="notification-title">Success!</h4>
            <p class="notification-message"><?php echo htmlspecialchars($success_message); ?></p>
        </div>
        <button class="notification-close" onclick="closeNotification(this)">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="notification-progress"></div>
</div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
<div id="notification-error" class="notification-toast notification-error">
    <div class="notification-content">
        <div class="notification-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="notification-body">
            <h4 class="notification-title">Error!</h4>
            <p class="notification-message"><?php echo htmlspecialchars($error_message); ?></p>
        </div>
        <button class="notification-close" onclick="closeNotification(this)">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="notification-progress"></div>
</div>
<?php endif; ?>

<script>
    // Enhanced notification system
    function closeNotification(button) {
        const notification = button.closest('.notification-toast');
        notification.classList.add('notification-hide');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }

    // Auto-hide notifications with progress bar
    document.addEventListener('DOMContentLoaded', function() {
        const notifications = document.querySelectorAll('.notification-toast');
        
        notifications.forEach(notification => {
            // Show notification with animation
            setTimeout(() => {
                notification.classList.add('notification-show');
            }, 100);
            
            // Start progress bar animation
            const progressBar = notification.querySelector('.notification-progress');
            if (progressBar) {
                progressBar.style.animation = 'notification-progress 5s linear forwards';
            }
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                if (notification.classList.contains('notification-show')) {
                    notification.classList.add('notification-hide');
                    setTimeout(() => {
                        notification.remove();
                    }, 300);
                }
            }, 5000);
        });
    });
</script>

<style>
    /* Enhanced Notification Styles */
    .notification-toast {
        position: fixed;
        top: 20px;
        right: 20px;
        min-width: 320px;
        max-width: 400px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        z-index: 9999;
        transform: translateX(100%);
        opacity: 0;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border-left: 4px solid;
        overflow: hidden;
    }

    .notification-toast.notification-show {
        transform: translateX(0);
        opacity: 1;
    }

    .notification-toast.notification-hide {
        transform: translateX(100%);
        opacity: 0;
    }

    .notification-success {
        border-left-color: #10b981;
    }

    .notification-error {
        border-left-color: #ef4444;
    }

    .notification-content {
        display: flex;
        align-items: flex-start;
        padding: 16px;
        gap: 12px;
    }

    .notification-icon {
        flex-shrink: 0;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .notification-success .notification-icon {
        background: #d1fae5;
        color: #10b981;
    }

    .notification-error .notification-icon {
        background: #fee2e2;
        color: #ef4444;
    }

    .notification-body {
        flex: 1;
        min-width: 0;
    }

    .notification-title {
        font-size: 14px;
        font-weight: 600;
        margin: 0 0 4px 0;
        color: #1f2937;
    }

    .notification-message {
        font-size: 13px;
        color: #6b7280;
        margin: 0;
        line-height: 1.4;
    }

    .notification-close {
        flex-shrink: 0;
        background: none;
        border: none;
        color: #9ca3af;
        cursor: pointer;
        padding: 4px;
        border-radius: 4px;
        transition: all 0.2s;
        font-size: 12px;
    }

    .notification-close:hover {
        background: #f3f4f6;
        color: #374151;
    }

    .notification-progress {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 3px;
        background: #e5e7eb;
        width: 100%;
    }

    .notification-success .notification-progress {
        background: linear-gradient(90deg, #10b981, #34d399);
    }

    .notification-error .notification-progress {
        background: linear-gradient(90deg, #ef4444, #f87171);
    }

    @keyframes notification-progress {
        from {
            width: 100%;
        }
        to {
            width: 0%;
        }
    }

    /* Mobile responsiveness */
    @media (max-width: 640px) {
        .notification-toast {
            top: 10px;
            right: 10px;
            left: 10px;
            min-width: auto;
            max-width: none;
            border-radius: 8px;
        }
        
        .notification-content {
            padding: 12px;
            gap: 8px;
        }
        
        .notification-icon {
            width: 20px;
            height: 20px;
            font-size: 12px;
        }
        
        .notification-title {
            font-size: 13px;
            margin-bottom: 2px;
        }
        
        .notification-message {
            font-size: 12px;
            line-height: 1.3;
        }
        
        .notification-close {
            padding: 2px;
            font-size: 10px;
        }
    }
    
    /* Small mobile devices */
    @media (max-width: 375px) {
        .notification-toast {
            top: 5px;
            right: 5px;
            left: 5px;
        }
        
        .notification-content {
            padding: 10px;
        }
        
        .notification-title {
            font-size: 12px;
        }
        
        .notification-message {
            font-size: 11px;
        }
    }

    /* Hover effects */
    .notification-toast:hover {
        transform: translateX(0) scale(1.02);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
    }

    .notification-toast:hover .notification-progress {
        animation-play-state: paused;
    }
</style>
