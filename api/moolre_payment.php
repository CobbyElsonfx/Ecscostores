<?php
/**
 * Moolre Payment API Endpoint
 * Handles payment initiation and status checking
 */

header('Content-Type: application/json');

require_once '../config.php';
require_once '../app/classes/MoolrePaymentService.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);
    exit;
}

$action = $input['action'];
$moolreService = new MoolrePaymentService($conn);

try {
    switch ($action) {
        case 'initiate':
            // Initiate payment
            $reference = $input['reference'] ?? '';
            $amount = floatval($input['amount'] ?? 0);
            $phone = $input['phone'] ?? '';
            $channel = intval($input['channel'] ?? 13); // Default to MTN
            $otpCode = $input['otpCode'] ?? null;
            $type = $input['type'] ?? 'payment';
            
            if (empty($reference) || $amount <= 0 || empty($phone)) {
                throw new Exception('Missing required parameters');
            }
            
            // Set reference message based on payment type
            $referenceMessage = match($type) {
                'topup' => 'Account Top-up',
                'subscription' => 'Subscription Payment',
                'afa_registration' => 'AFA Registration',
                'waec' => 'WAEC Pin Purchase',
                'dstv' => 'DSTV Subscription',
                'bundle' => 'Data Bundle Purchase',
                default => 'Payment'
            };
            
            $result = $moolreService->initiatePayment(
                $phone,
                $amount,
                $reference,
                $channel,
                $otpCode,
                $referenceMessage
            );
            
            echo json_encode($result);
            break;
            
        case 'status':
            // Check payment status
            $reference = $input['reference'] ?? '';
            
            if (empty($reference)) {
                throw new Exception('Missing reference parameter');
            }
            
            $result = $moolreService->checkPaymentStatus($reference);
            echo json_encode($result);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

