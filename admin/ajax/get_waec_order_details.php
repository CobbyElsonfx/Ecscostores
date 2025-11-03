<?php
// Get WAEC Order Details AJAX Endpoint
require_once '../../config.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

$order_id = intval($_GET['id']);

// Get order details
$stmt = $conn->prepare("SELECT * FROM waec_orders WHERE id = ?");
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
                <p class="text-white font-mono">' . htmlspecialchars($order['order_reference']) . '</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Status</label>
                <p><span class="px-2 py-1 rounded-full text-xs font-medium ' . $status_color . '">' . ucfirst($order['status']) . '</span></p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Exam Type</label>
                <p><span class="px-2 py-1 rounded-full text-xs font-medium ' . ($order['exam_type'] === 'BECE' ? 'bg-blue-500/20 text-blue-400' : 'bg-purple-500/20 text-purple-400') . '">' . htmlspecialchars($order['exam_type']) . '</span></p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Quantity</label>
                <p class="text-white">' . $order['quantity'] . ' pin(s)</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Amount</label>
                <p class="text-green-400 font-semibold">GHC ' . number_format($order['amount'], 2) . '</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Delivery Method</label>
                <p class="text-white">' . ucfirst($order['delivery_method']) . '</p>
            </div>
        </div>
    </div>
    
    <div>
        <h4 class="text-lg font-semibold text-white mb-4">Customer Information</h4>
        <div class="space-y-3">
            <div>
                <label class="text-gray-400 text-sm font-medium">Customer Name</label>
                <p class="text-white">' . htmlspecialchars($order['customer_name']) . '</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Phone Number</label>
                <p class="text-white">' . htmlspecialchars($order['customer_phone']) . '</p>
            </div>
            <div>
                <label class="text-gray-400 text-sm font-medium">Email</label>
                <p class="text-white">' . (empty($order['customer_email']) ? 'Not provided' : htmlspecialchars($order['customer_email'])) . '</p>
            </div>
        </div>
    </div>
</div>

<div class="mt-6">
    <h4 class="text-lg font-semibold text-white mb-4">Order Timeline</h4>
    <div class="space-y-3">
        <div>
            <label class="text-gray-400 text-sm font-medium">Created At</label>
            <p class="text-white">' . date('M j, Y H:i:s', strtotime($order['created_at'])) . '</p>
        </div>
        <div>
            <label class="text-gray-400 text-sm font-medium">Updated At</label>
            <p class="text-white">' . date('M j, Y H:i:s', strtotime($order['updated_at'])) . '</p>
        </div>
        ' . (!empty($order['payment_reference']) ? '
        <div>
            <label class="text-gray-400 text-sm font-medium">Payment Reference</label>
            <p class="text-white font-mono">' . htmlspecialchars($order['payment_reference']) . '</p>
        </div>
        ' : '') . '
    </div>
</div>';

if (!empty($order['pins_delivered'])) {
    $html .= '
    <div class="mt-6">
        <h4 class="text-lg font-semibold text-white mb-4">Delivered Pins</h4>
        <div class="bg-slate-800/50 rounded-lg p-4">
            <pre class="text-white font-mono text-sm whitespace-pre-wrap">' . htmlspecialchars($order['pins_delivered']) . '</pre>
        </div>
    </div>';
}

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





