<?php
require_once 'config.php';
require_once 'app/classes/CustomPricingManager.php';

header('Content-Type: application/json; charset=utf-8');

// Initialize pricing manager
$pricingManager = new CustomPricingManager($conn);

// Get parameters
$networkType = $_POST['network_type'] ?? $_GET['network_type'] ?? 'all';
$userRole = $_POST['user_role'] ?? $_GET['user_role'] ?? 'all';

try {
    // Get all available packages for the specified network and role
    $packages = $pricingManager->getAllCustomPricing($networkType, $userRole);
    
    // If no specific packages found, try to get packages for 'all' network or 'all' role
    if (empty($packages)) {
        if ($networkType !== 'all') {
            $packages = $pricingManager->getAllCustomPricing('all', $userRole);
        }
        if (empty($packages) && $userRole !== 'all') {
            $packages = $pricingManager->getAllCustomPricing($networkType, 'all');
        }
        if (empty($packages)) {
            $packages = $pricingManager->getAllCustomPricing('all', 'all');
        }
    }
    
    // Format packages for frontend
    $formattedPackages = [];
    foreach ($packages as $package) {
        $formattedPackages[] = [
            'id' => $package['id'],
            'package_size' => $package['package_size'],
            'package_size_gb' => floatval($package['package_size_gb']),
            'cost' => floatval($package['cost']),
            'network_type' => $package['network_type'],
            'user_role' => $package['user_role'],
            'display_text' => $package['package_size'] . ' - GHS ' . number_format($package['cost'], 2)
        ];
    }
    
    // Sort by package size (GB)
    usort($formattedPackages, function($a, $b) {
        return $a['package_size_gb'] <=> $b['package_size_gb'];
    });
    
    echo json_encode([
        'success' => true,
        'packages' => $formattedPackages,
        'network_type' => $networkType,
        'user_role' => $userRole
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error retrieving packages: ' . $e->getMessage()
    ]);
}
?>
