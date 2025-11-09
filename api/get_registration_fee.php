<?php
/**
 * API Endpoint to get registration fee for a role
 */
header('Content-Type: application/json');
require_once '../config.php';

$role = $_GET['role'] ?? $_POST['role'] ?? '';

if (empty($role)) {
    echo json_encode([
        'success' => false,
        'message' => 'Role is required'
    ]);
    exit;
}

// Get registration fee for the role
$stmt = $conn->prepare("SELECT fee_amount, is_active FROM registration_fees WHERE role = ?");
$stmt->bind_param("s", $role);
$stmt->execute();
$result = $stmt->get_result();
$fee_data = $result->fetch_assoc();
$stmt->close();

if ($fee_data) {
    $fee_amount = floatval($fee_data['fee_amount']);
    $is_active = intval($fee_data['is_active']);
    
    // If fees are disabled or amount is 0, registration is free
    $is_free = ($is_active == 0 || $fee_amount == 0);
    
    echo json_encode([
        'success' => true,
        'fee_amount' => $fee_amount,
        'is_free' => $is_free,
        'is_active' => $is_active
    ]);
} else {
    // Default to free if no fee is set
    echo json_encode([
        'success' => true,
        'fee_amount' => 0,
        'is_free' => true,
        'is_active' => 0
    ]);
}
?>









