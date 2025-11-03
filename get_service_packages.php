<?php
// API endpoint to get service packages
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['service_id'])) {
    $service_id = intval($_POST['service_id']);
    
    $query = "SELECT * FROM service_packages WHERE service_id = ? AND is_active = 1 ORDER BY sort_order, package_name";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $packages = [];
    while ($row = $result->fetch_assoc()) {
        $packages[] = [
            'id' => $row['id'],
            'package_name' => $row['package_name'],
            'package_description' => $row['package_description'],
            'price' => number_format($row['price'], 2),
            'duration' => $row['duration'],
            'requirements' => $row['requirements']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'packages' => $packages
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);
}
?>






