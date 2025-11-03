<?php
// Paystack Webhook Handler
require_once '../../config.php';
require_once '../../config_paystack.php';

// Validate Paystack signature
$input = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
if (!$signature) {
    http_response_code(400);
    echo 'Missing signature';
    exit;
}

$expected = hash_hmac('sha512', $input, $PAYSTACK_SECRET_KEY);
if (!hash_equals($expected, $signature)) {
    http_response_code(403);
    echo 'Invalid signature';
    exit;
}

$event = json_decode($input, true);
if (!is_array($event)) {
    http_response_code(400);
    echo 'Invalid payload';
    exit;
}

$type = $event['event'] ?? '';
$data = $event['data'] ?? [];
$reference = $data['reference'] ?? '';
$status = $data['status'] ?? '';

if ($type === 'charge.success' && $status === 'success' && $reference !== '') {
    // Verify server-side to be safe
    $verify = paystackVerifyTransaction($reference);
    $ok = $verify['success'] && (($verify['data']['data']['status'] ?? '') === 'success');
    if (!$ok) {
        http_response_code(202);
        echo 'Verification deferred';
        exit;
    }

    // Find order across workflow tables by reference (pending is expected)
    // SECURITY: Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT * FROM pending_databundle_orders WHERE reference = ? LIMIT 1");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if ($row) {
        // Move to verified table
        $stmt = mysqli_prepare($conn, "INSERT INTO verified_databundle_orders (original_id, momo_name, momo_number, package, package_mb, amount_paid, reference, megabytes, received, network_type, external_transaction_id, api_response_data, payment_verified_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $external_id = $data['id'] ?? null;
        $api_data = json_encode($data);
        $original_id = $row['id'];
        mysqli_stmt_bind_param($stmt, "issssdssisss", $original_id, $row['momo_name'], $row['momo_number'], $row['package'], $row['package_mb'], $row['amount_paid'], $row['reference'], $row['megabytes'], $row['received'], $row['network_type'], $external_id, $api_data);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Update main orders table status to paid
        $updateMain = mysqli_prepare($conn, "UPDATE orders SET status = 'paid', status_updated_at = NOW(), external_transaction_id = ? WHERE order_reference = ?");
        mysqli_stmt_bind_param($updateMain, "ss", $external_id, $row['reference']);
        mysqli_stmt_execute($updateMain);
        mysqli_stmt_close($updateMain);

        // Remove from pending - SECURITY: Use prepared statement
        $deleteStmt = $conn->prepare("DELETE FROM pending_databundle_orders WHERE id = ?");
        $deleteStmt->bind_param("i", $row['id']);
        $deleteStmt->execute();
        $deleteStmt->close();

        http_response_code(200);
        echo 'ok';
        exit;
    }
}

http_response_code(200);
echo 'ignored';




