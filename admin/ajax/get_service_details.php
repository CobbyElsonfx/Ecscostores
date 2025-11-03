<?php
// Get Service Details AJAX Endpoint
require_once '../../config.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid service ID']);
    exit;
}

$service_id = intval($_GET['id']);

// Get service details
$stmt = $conn->prepare("SELECT * FROM services WHERE id = ?");
$stmt->bind_param("i", $service_id);
$stmt->execute();
$result = $stmt->get_result();
$service = $result->fetch_assoc();
$stmt->close();

if (!$service) {
    echo json_encode(['success' => false, 'message' => 'Service not found']);
    exit;
}

echo json_encode([
    'success' => true,
    'service' => $service
]);
?>

