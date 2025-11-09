<?php
// Clear ALL output buffers to prevent corruption
while (ob_get_level()) {
    ob_end_clean();
}

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Suppress any output from included files
ob_start();

require_once '../../config.php';
require_once '../../app/classes/AdminAuth.php';

// Clear any output from config.php
ob_end_clean();

// Include PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$adminAuth = new AdminAuth($conn);

// Check if admin is authenticated
if (!$adminAuth->isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON input
$raw_input = file_get_contents('php://input');
$input = json_decode($raw_input, true);

// If no input from php://input, try to get from POST data (for testing)
if (empty($raw_input) && !empty($_POST)) {
    $input = $_POST;
}





if (!$input || !isset($input['order_ids']) || !is_array($input['order_ids'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing or invalid order IDs']);
    exit;
}

$order_ids = array_map('intval', $input['order_ids']);
$source = isset($input['source']) ? $input['source'] : 'orders';
$network_type = isset($input['network_type']) ? $input['network_type'] : null;

// Debug logging
error_log("Export XLSX - Order IDs: " . json_encode($order_ids));
error_log("Export XLSX - Source: " . $source);
error_log("Export XLSX - Network Type: " . $network_type);

if (empty($order_ids)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No orders selected']);
    exit;
}

try {
    // Create placeholders for the IN clause
    $placeholders = str_repeat('?,', count($order_ids) - 1) . '?';
    
    // Query to get order details based on source
    if ($source === 'agent_orders') {
        $sql = "SELECT 
                    ao.id,
                    ao.package_size,
                    ao.amount,
                    ao.beneficiary_number,
                    ao.status,
                    ao.created_at,
                    ao.network_type,
                    COALESCE(a.username, CONCAT('Agent #', ao.agent_id), 'Unknown Agent') as username,
                    a.role
                FROM agent_orders ao
                LEFT JOIN agents a ON ao.agent_id = a.id
                WHERE ao.id IN ($placeholders)";
        
        if ($network_type) {
            $sql .= " AND ao.network_type = ?";
        }
        
        $sql .= " ORDER BY ao.id DESC";
    } else {
        $sql = "SELECT 
                    o.id,
                    o.package_size,
                    o.amount,
                    o.beneficiary_number,
                    o.status,
                    o.created_at,
                    COALESCE(a.username, CONCAT('Agent #', o.user_id), 'Unknown Agent') as username,
                    a.role
                FROM orders o
                LEFT JOIN agents a ON o.user_id = a.id
                WHERE o.id IN ($placeholders)
                ORDER BY o.id DESC";
    }
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Failed to prepare statement: " . $conn->error);
    }
    
    // Bind parameters
    $types = str_repeat('i', count($order_ids));
    $params = $order_ids;
    
    if ($source === 'agent_orders' && $network_type) {
        $types .= 's';
        $params[] = $network_type;
    }
    
    $stmt->bind_param($types, ...$params);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to execute query: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    // Set filename for XLSX download
    $filename_prefix = $source === 'agent_orders' ? 'agent_orders' : 'orders';
    if ($network_type) {
        $filename_prefix .= '_' . $network_type;
    }
    $filename = $filename_prefix . '_export_' . date('Y-m-d_H-i-s') . '.xlsx';
    
    // Create new Spreadsheet object
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set headers: Beneficiary Number, Size in GB, (empty), Size in GB
    $sheet->setCellValue('A1', 'Beneficiary Number');
    $sheet->setCellValue('B1', 'Size in GB');
    $sheet->setCellValue('C1', '');
    $sheet->setCellValue('D1', 'Size in GB');
    
    // Style header row
    $headerStyle = [
        'font' => [
            'bold' => true,
        ],
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'E0E0E0'],
        ],
    ];
    $sheet->getStyle('A1:D1')->applyFromArray($headerStyle);
    
    // Write data rows
    $rowIndex = 2;
    while ($row = $result->fetch_assoc()) {
        // Convert package size to GB and MB
        $package_size_gb = '';
        $package_size_mb = '';
        
        if (!empty($row['package_size'])) {
            // Extract number from package size (e.g., "1GB" -> 1 GB, "500MB" -> 0.488 GB)
            if (preg_match('/(\d+(?:\.\d+)?)\s*(GB|MB)/i', $row['package_size'], $matches)) {
                $size = floatval($matches[1]);
                $unit = strtoupper($matches[2]);
                
                if ($unit === 'GB') {
                    $package_size_gb = $size; // Already in GB
                    $package_size_mb = $size * 1024; // Convert GB to MB
                } else {
                    $package_size_gb = round($size / 1024, 2); // Convert MB to GB
                    $package_size_mb = $size; // Already in MB
                }
            }
        }
        
        // Write row data: Beneficiary Number, Size in GB, (empty), Size in GB
        $sheet->setCellValue('A' . $rowIndex, $row['beneficiary_number']);
        $sheet->setCellValue('B' . $rowIndex, $package_size_gb);
        $sheet->setCellValue('C' . $rowIndex, '');
        $sheet->setCellValue('D' . $rowIndex, $package_size_gb);
        
        $rowIndex++;
    }
    
    // Auto-size columns
    foreach (range('A', 'D') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    $stmt->close();
    
    // ✅ Write to temporary file first (more reliable than php://output)
    $temp_file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('xlsx_export_', true) . '.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($temp_file);

    // ✅ Clear ALL output buffers before sending file
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // ✅ Set headers (after file is created so we know the size)
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($temp_file));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    // ✅ Read and output the file
    readfile($temp_file);
    
    // ✅ Clean up temporary file
    @unlink($temp_file);
    
    exit;
    
} catch (Exception $e) {
    // Clear any output before sending error
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    error_log("Export XLSX Error: " . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Export failed: ' . $e->getMessage()]);
    exit;
}
