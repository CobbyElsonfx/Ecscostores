<?php
// Get Package Details AJAX Endpoint
require_once '../../config.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid package ID']);
    exit;
}

$package_id = intval($_GET['id']);

// Get package details
$stmt = $conn->prepare("SELECT * FROM service_packages WHERE id = ?");
$stmt->bind_param("i", $package_id);
$stmt->execute();
$result = $stmt->get_result();
$package = $result->fetch_assoc();
$stmt->close();

if (!$package) {
    echo json_encode(['success' => false, 'message' => 'Package not found']);
    exit;
}

// Get all services for dropdown
$services = [];
$services_query = "SELECT id, service_name FROM services ORDER BY service_name";
$services_result = mysqli_query($conn, $services_query);
while ($service = mysqli_fetch_assoc($services_result)) {
    $services[] = $service;
}

echo json_encode([
    'success' => true,
    'package' => $package,
    'services' => $services
]);
?>

