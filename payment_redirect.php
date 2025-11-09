<?php
/**
 * Payment Gateway Router
 * Routes payments to the active payment gateway (Paystack or Moolre)
 */

// Ensure no output before session_start
if (ob_get_level()) { 
    ob_end_clean(); 
}
ob_start();
session_start();

require_once 'config.php';
require_once 'config_moolre.php';

// Get payment parameters
$reference = isset($_GET['ref']) ? trim($_GET['ref']) : '';
$amountKobo = isset($_GET['amount']) ? intval($_GET['amount']) : 0; // Amount in minor units (pesewas/kobo)
$email = isset($_GET['email']) ? trim($_GET['email']) : '';
$phone = isset($_GET['phone']) ? trim($_GET['phone']) : '';
$paymentType = isset($_GET['type']) ? trim($_GET['type']) : 'bundle';
$userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : (isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0);

// Basic validation with detailed error logging
if ($reference === '' || $amountKobo <= 0) {
    http_response_code(400);
    error_log("Payment redirect error - Reference: '" . htmlspecialchars($reference) . "', Amount: $amountKobo, Type: $paymentType, Email: '" . htmlspecialchars($email) . "'");
    
    // Check if this is a registration payment
    if ($paymentType === 'registration') {
        // Try to fetch the order to see what went wrong
        $check_stmt = $conn->prepare("SELECT order_reference, fee_amount, email FROM registration_orders WHERE order_reference = ? LIMIT 1");
        $check_stmt->bind_param("s", $_GET['ref'] ?? '');
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $check_data = $check_result->fetch_assoc();
        $check_stmt->close();
        
        if ($check_data) {
            error_log("Registration order found - Reference: " . $check_data['order_reference'] . ", Fee: " . $check_data['fee_amount'] . ", Email: " . $check_data['email']);
        } else {
            error_log("Registration order NOT found for reference: " . ($_GET['ref'] ?? 'N/A'));
        }
    }
    
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>Payment Error</title>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    </head>
    <body class="bg-gray-100">
        <div class="min-h-screen flex items-center justify-center p-4">
            <div class="max-w-md w-full bg-white rounded-lg shadow-lg p-6">
                <div class="text-center">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                        <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </div>
                    <h3 class="mt-4 text-lg font-medium text-gray-900">Invalid Payment Parameters</h3>
                    <p class="mt-2 text-sm text-gray-500">We encountered an error processing your payment request. Please try again or contact support.</p>
                    <div class="mt-4 space-y-2">
                        <a href="register.php" class="block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                            Return to Registration
                        </a>
                        <a href="index.php" class="block bg-gray-200 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-300">
                            Go Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>';
    exit;
}

// If phone or email is missing, try to fetch from database based on payment type
if (empty($phone) || empty($email)) {
    $fetchedData = fetchPaymentContactInfo($conn, $reference, $paymentType, $userId);
    if (empty($phone) && !empty($fetchedData['phone'])) {
        $phone = $fetchedData['phone'];
    }
    if (empty($email) && !empty($fetchedData['email'])) {
        $email = $fetchedData['email'];
    }
}

// Get active payment gateway from configuration
$activeGateway = getActivePaymentGateway();

// Fallback: If email is still empty and we have a phone number, generate a temporary email for Paystack
// This is required because Paystack mandates an email address
if (empty($email) && !empty($phone) && $activeGateway === 'paystack') {
    // Generate a temporary email from phone number (sanitize phone number first)
    $sanitizedPhone = preg_replace('/[^0-9]/', '', $phone);
    $email = 'user' . $sanitizedPhone . '@temp.escostores.com';
}

// Log the routing decision
error_log("Payment routing: Gateway=$activeGateway, Reference=$reference, Amount=$amountKobo, Type=$paymentType");

// Route to appropriate gateway
if ($activeGateway === 'moolre') {
    // Note: Phone number is optional for Moolre
    // Users can enter it on the Moolre hosted payment page
    // Only enforce phone requirement for specific payment types that absolutely need it
    $phoneRequiredTypes = []; // Empty array means phone is always optional
    
    if (in_array($paymentType, $phoneRequiredTypes) && empty($phone)) {
        http_response_code(400);
        echo '<!DOCTYPE html>
        <html>
        <head>
            <title>Payment Error</title>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
        </head>
        <body class="bg-gray-100">
            <div class="min-h-screen flex items-center justify-center p-4">
                <div class="max-w-md w-full bg-white rounded-lg shadow-lg p-6">
                    <div class="text-center">
                        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                            <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </div>
                        <h3 class="mt-4 text-lg font-medium text-gray-900">Phone Number Required</h3>
                        <p class="mt-2 text-sm text-gray-500">A valid phone number is required for Mobile Money payment.</p>
                        <button onclick="window.history.back()" class="mt-4 bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                            Go Back
                        </button>
                    </div>
                </div>
            </div>
        </body>
        </html>';
        exit;
    }
    
    // Normalize phone number for Moolre (remove +233 country code if present) - only if phone is provided
    $normalizedPhone = !empty($phone) ? normalizeGhanaPhoneNumber($phone) : '';
    
    // Route to Moolre - phone is optional, users can enter it on Moolre's payment page
    $moolreParams = [
        'ref' => $reference,
        'amount' => $amountKobo,
        'type' => $paymentType
    ];
    
    // Include email if available (for registration and other payment types)
    if (!empty($email)) {
        $moolreParams['email'] = $email;
    }
    
    // Only include phone if provided
    if (!empty($normalizedPhone)) {
        $moolreParams['phone'] = $normalizedPhone;
    }
    
    $redirectUrl = 'moolre_redirect.php?' . http_build_query($moolreParams);
    
    header('Location: ' . $redirectUrl);
    exit;
} else {
    // Default to Paystack
    $redirectUrl = 'paystack_redirect.php?' . http_build_query([
        'ref' => $reference,
        'amount' => $amountKobo,
        'email' => $email,
        'type' => $paymentType
    ]);
    
    header('Location: ' . $redirectUrl);
    exit;
}

/**
 * Fetch payment contact info (phone and email) based on payment type
 * 
 * @param mysqli $conn Database connection
 * @param string $reference Payment reference
 * @param string $paymentType Type of payment
 * @param int $userId User ID
 * @return array Array with 'phone' and 'email' keys
 */
function fetchPaymentContactInfo($conn, $reference, $paymentType, $userId) {
    $result = ['phone' => '', 'email' => ''];
    
    try {
        switch ($paymentType) {
            case 'afa_registration':
            case 'public_afa_registration':
                // Get phone and email from afa_registrations table using payment_reference
                $table = ($paymentType === 'public_afa_registration') ? 'public_afa_registrations' : 'afa_registrations';
                $stmt = $conn->prepare("SELECT phone_number, email FROM $table WHERE payment_reference = ? LIMIT 1");
                $stmt->bind_param("s", $reference);
                $stmt->execute();
                $data = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                if ($data) {
                    $result['phone'] = $data['phone_number'];
                    $result['email'] = $data['email'] ?? '';
                }
                break;
                
            case 'topup':
                // Get email and phone (if exists) from agents table using user_id
                if ($userId > 0) {
                    $stmt = $conn->prepare("SELECT email, phone FROM agents WHERE id = ? LIMIT 1");
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $data = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                    
                    if ($data) {
                        $result['email'] = $data['email'];
                        $result['phone'] = $data['phone'] ?? '';
                    }
                }
                break;
                
            case 'registration':
                // Get email from registration_orders table
                $stmt = $conn->prepare("SELECT email FROM registration_orders WHERE order_reference = ? LIMIT 1");
                $stmt->bind_param("s", $reference);
                $stmt->execute();
                $data = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                if ($data) {
                    $result['email'] = $data['email'];
                }
                break;
                
            case 'bundle':
            case 'dstv':
            case 'waec':
                // Get phone from orders table using reference
                $stmt = $conn->prepare("SELECT beneficiary_number, user_email FROM orders WHERE reference = ? LIMIT 1");
                $stmt->bind_param("s", $reference);
                $stmt->execute();
                $data = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                if ($data) {
                    $result['phone'] = $data['beneficiary_number'];
                    $result['email'] = $data['user_email'];
                }
                break;
                
            case 'subscription':
                // Get phone from user or subscription table
                if ($userId > 0) {
                    $stmt = $conn->prepare("SELECT email, phone FROM agents WHERE id = ? LIMIT 1");
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $data = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                    
                    if ($data) {
                        $result['email'] = $data['email'];
                        $result['phone'] = $data['phone'] ?? '';
                    }
                }
                break;
        }
    } catch (Exception $e) {
        error_log("Error fetching payment contact info: " . $e->getMessage());
    }
    
    return $result;
}

/**
 * Normalize Ghana phone number for Moolre API
 * Moolre expects format: 0XXXXXXXXX (10 digits starting with 0)
 */
function normalizeGhanaPhoneNumber($phone) {
    // Remove all non-digit characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Remove country code (233) if present
    if (substr($phone, 0, 3) === '233') {
        $phone = '0' . substr($phone, 3);
    }
    
    // Ensure it starts with 0
    if (substr($phone, 0, 1) !== '0') {
        $phone = '0' . $phone;
    }
    
    return $phone;
}

