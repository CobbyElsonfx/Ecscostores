<?php
// Get Subscription Order Details AJAX Endpoint
require_once '../../config.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

$order_id = intval($_GET['id']);

// Get order details with service and package information
$stmt = $conn->prepare("SELECT so.*, ds.service_name, ds.service_icon, ds.service_color, 
                               dsp.package_name, dsp.duration, dsp.requirements 
                        FROM subscription_orders so 
                        LEFT JOIN services ds ON so.service_id = ds.id 
                        LEFT JOIN service_packages dsp ON so.package_id = dsp.id 
                        WHERE so.id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

// Generate HTML for order details
$status_colors = [
    'pending' => 'bg-yellow-500/20 text-yellow-400',
    'paid' => 'bg-blue-500/20 text-blue-400',
    'processing' => 'bg-orange-500/20 text-orange-400',
    'completed' => 'bg-green-500/20 text-green-400',
    'failed' => 'bg-red-500/20 text-red-400',
    'cancelled' => 'bg-gray-500/20 text-gray-400'
];

$status_color = $status_colors[$order['status']] ?? 'bg-gray-500/20 text-gray-400';

$html = '
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div>
        <h4 class="text-lg font-semibold text-white mb-4">Order Information</h4>
        <div class="space-y-3">
            <div>
                <label class="text-gray-400 text-sm font-medium">Order Reference</label>
                <p class="text-white font-mono">' . htmlspecialchars($order['order_reference'] ?? 'N/A') . '</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Status</label>
                <p><span class="px-2 py-1 rounded-full text-xs font-medium ' . $status_color . '">' . ucfirst($order['status']) . '</span></p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Service</label>
                <p><span class="px-3 py-1 rounded-full text-sm font-medium bg-purple-500/20 text-purple-400">
                    ' . (!empty($order['service_icon']) ? '<i class="' . htmlspecialchars($order['service_icon']) . ' mr-1"></i>' : '') . 
                    htmlspecialchars($order['service_name'] ?? 'N/A') . '
                </span></p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Package</label>
                <p class="text-white">' . htmlspecialchars($order['package_name'] ?? 'N/A') . '</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Duration</label>
                <p class="text-white">' . htmlspecialchars($order['duration'] ?? 'N/A') . '</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Amount</label>
                <p class="text-green-400 font-semibold">GHC ' . number_format($order['amount'] ?? 0, 2) . '</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Delivery Method</label>
                <p class="text-white">' . ucfirst($order['delivery_method'] ?? 'email') . '</p>
            </div>
        </div>
    </div>
    
    <div>
        <h4 class="text-lg font-semibold text-white mb-4">Customer Information</h4>
        <div class="space-y-3">
            <div>
                <label class="text-gray-400 text-sm font-medium">Customer Name</label>
                <p class="text-white">' . htmlspecialchars($order['customer_name'] ?? 'N/A') . '</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Phone Number</label>
                <p class="text-white">' . htmlspecialchars($order['customer_phone'] ?? 'N/A') . '</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Email</label>
                <p class="text-white">' . (empty($order['customer_email']) ? 'Not provided' : htmlspecialchars($order['customer_email'])) . '</p>
            </div>
        </div>
    </div>
</div>';

// Package requirements
if (!empty($order['requirements'])) {
    $html .= '
    <div class="mt-6">
        <h4 class="text-lg font-semibold text-white mb-4">Package Requirements</h4>
        <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-lg p-4">
            <p class="text-yellow-400 text-sm">' . nl2br(htmlspecialchars($order['requirements'])) . '</p>
        </div>
    </div>';
}

// Order Timeline
$html .= '
<div class="mt-6">
    <h4 class="text-lg font-semibold text-white mb-4">Order Timeline</h4>
    <div class="space-y-3">
        <div>
            <label class="text-gray-400 text-sm font-medium">Created At</label>
            <p class="text-white">' . date('M j, Y H:i:s', strtotime($order['created_at'] ?? 'now')) . '</p>
        </div>
        ' . (!empty($order['updated_at']) ? '
        <div>
            <label class="text-gray-400 text-sm font-medium">Updated At</label>
            <p class="text-white">' . date('M j, Y H:i:s', strtotime($order['updated_at'])) . '</p>
        </div>
        ' : '') . '
        ' . (!empty($order['payment_reference']) ? '
        <div>
            <label class="text-gray-400 text-sm font-medium">Payment Reference</label>
            <p class="text-white font-mono">' . htmlspecialchars($order['payment_reference']) . '</p>
        </div>
        ' : '') . '
    </div>
</div>';

// Delivered credentials
if (!empty($order['credentials_delivered'])) {
    $credentials = json_decode($order['credentials_delivered'], true);
    if ($credentials) {
        $html .= '
        <div class="mt-6">
            <h4 class="text-lg font-semibold text-white mb-4">Delivered Credentials</h4>
            <div class="bg-slate-800/50 rounded-lg p-4 space-y-2">';
        
        if (!empty($credentials['username'])) {
            $html .= '
                <div>
                    <label class="text-gray-400 text-sm">Username</label>
                    <p class="text-white font-mono">' . htmlspecialchars($credentials['username']) . '</p>
                </div>';
        }
        
        if (!empty($credentials['password'])) {
            $html .= '
                <div>
                    <label class="text-gray-400 text-sm">Password</label>
                    <p class="text-white font-mono">' . htmlspecialchars($credentials['password']) . '</p>
                </div>';
        }
        
        if (!empty($credentials['email'])) {
            $html .= '
                <div>
                    <label class="text-gray-400 text-sm">Email</label>
                    <p class="text-white font-mono">' . htmlspecialchars($credentials['email']) . '</p>
                </div>';
        }
        
        if (!empty($credentials['additional_info'])) {
            $html .= '
                <div>
                    <label class="text-gray-400 text-sm">Additional Information</label>
                    <p class="text-white">' . nl2br(htmlspecialchars($credentials['additional_info'])) . '</p>
                </div>';
        }
        
        $html .= '
            </div>
        </div>';
    }
}

// Delivery status
if (!empty($order['delivery_status'])) {
    $html .= '
    <div class="mt-6">
        <h4 class="text-lg font-semibold text-white mb-4">Delivery Status</h4>
        <div class="bg-slate-800/50 rounded-lg p-4">
            <p class="text-white"><span class="px-2 py-1 rounded-full text-xs font-medium ' . ($order['delivery_status'] === 'sent' ? 'bg-green-500/20 text-green-400' : 'bg-yellow-500/20 text-yellow-400') . '">' . ucfirst($order['delivery_status']) . '</span></p>
        </div>
    </div>';
}

// Admin notes
if (!empty($order['admin_notes'])) {
    $html .= '
    <div class="mt-6">
        <h4 class="text-lg font-semibold text-white mb-4">Admin Notes</h4>
        <div class="bg-slate-800/50 rounded-lg p-4">
            <p class="text-white">' . nl2br(htmlspecialchars($order['admin_notes'])) . '</p>
        </div>
    </div>';
}

echo json_encode([
    'success' => true,
    'order' => $order,
    'html' => $html
]);
?>

