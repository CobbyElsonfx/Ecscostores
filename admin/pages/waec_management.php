<?php
// WAEC Management Page for Admin
// Note: Header is included by admin/index.php, so we don't include it here
// require_once '../includes/header.php';
// require_once '../../config.php';

// Handle form submissions
$success_message = '';
$error_message = '';

// Update pricing
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'update_pricing') {
    $bece_price = floatval($_POST['bece_price']);
    $wassce_price = floatval($_POST['wassce_price']);
    
    if ($bece_price > 0 && $wassce_price > 0) {
        // Update BECE pricing
        $stmt = $conn->prepare("UPDATE waec_pricing SET price = ? WHERE exam_type = 'BECE'");
        $stmt->bind_param("d", $bece_price);
        $stmt->execute();
        $stmt->close();
        
        // Update WASSCE pricing
        $stmt = $conn->prepare("UPDATE waec_pricing SET price = ? WHERE exam_type = 'WASSCE'");
        $stmt->bind_param("d", $wassce_price);
        $stmt->execute();
        $stmt->close();
        
        $success_message = "Pricing updated successfully!";
    } else {
        $error_message = "Please enter valid prices.";
    }
}

// Send pins
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'send_pins') {
    $order_id = intval($_POST['order_id']);
    $pins = trim($_POST['pins']);
    $admin_notes = trim($_POST['admin_notes']);
    
    if (!empty($pins)) {
        // Get order details for notification
        $order_stmt = $conn->prepare("SELECT * FROM waec_orders WHERE id = ?");
        $order_stmt->bind_param("i", $order_id);
        $order_stmt->execute();
        $order_result = $order_stmt->get_result();
        $order_details = $order_result->fetch_assoc();
        $order_stmt->close();
        
        // Update order with pins and mark as completed
        $stmt = $conn->prepare("UPDATE waec_orders SET pins_delivered = ?, admin_notes = ?, status = 'completed', delivery_status = 'sent', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssi", $pins, $admin_notes, $order_id);
        
        if ($stmt->execute()) {
            // Mark pins as used
            $pin_codes = explode(',', $pins);
            foreach ($pin_codes as $pin_code) {
                $pin_code = trim($pin_code);
                if (!empty($pin_code)) {
                    $pin_stmt = $conn->prepare("UPDATE waec_pins SET is_used = 1, order_id = ?, used_at = NOW() WHERE pin_code = ? AND is_used = 0");
                    $pin_stmt->bind_param("is", $order_id, $pin_code);
                    $pin_stmt->execute();
                    $pin_stmt->close();
                }
            }
            
            // Send notifications
            require_once '../app/classes/WAECNotificationManager.php';
            $notificationManager = new WAECNotificationManager($conn);
            
            $notification_sent = $notificationManager->sendPinsToCustomer(
                $order_id, 
                $pins, 
                $order_details['delivery_method']
            );
            
            if ($notification_sent) {
                $success_message = "Pins sent successfully and customer notified!";
            } else {
                $success_message = "Pins sent successfully, but notification failed. Please contact customer manually.";
            }
            
        } else {
            $error_message = "Error sending pins: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Please enter pin codes.";
    }
}

// Get current pricing
$pricing_query = "SELECT exam_type, price FROM waec_pricing WHERE is_active = 1";
$pricing_result = mysqli_query($conn, $pricing_query);
$current_pricing = [];
while ($row = mysqli_fetch_assoc($pricing_result)) {
    $current_pricing[$row['exam_type']] = $row['price'];
}

// Get pending orders
$orders_query = "SELECT * FROM waec_orders WHERE status IN ('paid', 'processing') ORDER BY created_at DESC";
$orders_result = mysqli_query($conn, $orders_query);

// Get available pins
$pins_query = "SELECT exam_type, COUNT(*) as available FROM waec_pins WHERE is_used = 0 GROUP BY exam_type";
$pins_result = mysqli_query($conn, $pins_query);
$available_pins = [];
while ($row = mysqli_fetch_assoc($pins_result)) {
    $available_pins[$row['exam_type']] = $row['available'];
}

// Get order statistics
$stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
    SUM(amount) as total_revenue
    FROM waec_orders";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<div class="max-w-7xl mx-auto p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">WAEC Pins Management</h1>
        <p class="text-gray-400">Manage WAEC result checker orders and pin delivery</p>
    </div>

    <!-- Messages -->
    <?php if (!empty($success_message)): ?>
        <div class="bg-green-500/10 border border-green-500/30 text-green-300 px-4 py-3 rounded-xl mb-6 flex items-center">
            <i class="fas fa-check-circle mr-3"></i>
            <span><?= htmlspecialchars($success_message) ?></span>
            <button onclick="this.parentElement.remove()" class="ml-auto text-green-400 hover:text-green-300">
                <i class="fas fa-times"></i>
            </button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-300 px-4 py-3 rounded-xl mb-6 flex items-center">
            <i class="fas fa-exclamation-circle mr-3"></i>
            <span><?= htmlspecialchars($error_message) ?></span>
            <button onclick="this.parentElement.remove()" class="ml-auto text-red-400 hover:text-red-300">
                <i class="fas fa-times"></i>
            </button>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-shopping-cart text-blue-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= $stats['total_orders'] ?? 0 ?></div>
                    <div class="text-gray-400 text-sm">Total Orders</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-check-circle text-green-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= $stats['completed_orders'] ?? 0 ?></div>
                    <div class="text-gray-400 text-sm">Completed</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-yellow-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-clock text-yellow-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= $stats['paid_orders'] ?? 0 ?></div>
                    <div class="text-gray-400 text-sm">Paid Orders</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-purple-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-money-bill-wave text-purple-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white">GHC <?= number_format($stats['total_revenue'] ?? 0, 2) ?></div>
                    <div class="text-gray-400 text-sm">Total Revenue</div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Pricing Management -->
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
            <div class="flex items-center mb-6">
                <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-dollar-sign text-green-400"></i>
                </div>
                <h3 class="text-xl font-semibold text-white">Pricing Management</h3>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="update_pricing">
                
                <div>
                    <label for="bece_price" class="block text-white font-medium mb-2">BECE Price (GHC)</label>
                    <input type="number" 
                           id="bece_price" 
                           name="bece_price" 
                           step="0.01" 
                           min="0"
                           value="<?= $current_pricing['BECE'] ?? 5.00 ?>"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                           required>
                </div>
                
                <div>
                    <label for="wassce_price" class="block text-white font-medium mb-2">WASSCE Price (GHC)</label>
                    <input type="number" 
                           id="wassce_price" 
                           name="wassce_price" 
                           step="0.01" 
                           min="0"
                           value="<?= $current_pricing['WASSCE'] ?? 7.00 ?>"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                           required>
                </div>
                
                <button type="submit" class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white py-3 px-6 rounded-xl font-semibold hover:from-green-600 hover:to-green-700 transition-all transform hover:scale-105">
                    <i class="fas fa-save mr-2"></i>Update Pricing
                </button>
            </form>
        </div>

        <!-- Pin Inventory -->
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
            <div class="flex items-center mb-6">
                <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-key text-blue-400"></i>
                </div>
                <h3 class="text-xl font-semibold text-white">Pin Inventory</h3>
            </div>
            
            <div class="space-y-4">
                <div class="flex justify-between items-center p-4 bg-white/5 border border-white/10 rounded-lg">
                    <div>
                        <div class="text-white font-semibold">BECE Pins</div>
                        <div class="text-gray-400 text-sm">Available for delivery</div>
                    </div>
                    <div class="text-2xl font-bold text-blue-400"><?= $available_pins['BECE'] ?? 0 ?></div>
                </div>
                
                <div class="flex justify-between items-center p-4 bg-white/5 border border-white/10 rounded-lg">
                    <div>
                        <div class="text-white font-semibold">WASSCE Pins</div>
                        <div class="text-gray-400 text-sm">Available for delivery</div>
                    </div>
                    <div class="text-2xl font-bold text-purple-400"><?= $available_pins['WASSCE'] ?? 0 ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Orders -->
    <div class="mt-8 bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
        <div class="flex items-center mb-6">
            <div class="w-10 h-10 bg-orange-500/20 rounded-lg flex items-center justify-center mr-3">
                <i class="fas fa-list text-orange-400"></i>
            </div>
            <h3 class="text-xl font-semibold text-white">Pending Orders</h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-white/10">
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Order Ref</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Customer</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Exam Type</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Quantity</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Amount</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Date</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                        <tr class="border-b border-white/5">
                            <td class="py-3 px-4 text-white font-mono"><?= htmlspecialchars($order['order_reference']) ?></td>
                            <td class="py-3 px-4">
                                <div class="text-white"><?= htmlspecialchars($order['customer_name']) ?></div>
                                <div class="text-gray-400 text-sm"><?= htmlspecialchars($order['customer_phone']) ?></div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= $order['exam_type'] === 'BECE' ? 'bg-blue-500/20 text-blue-400' : 'bg-purple-500/20 text-purple-400' ?>">
                                    <?= $order['exam_type'] ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-white"><?= $order['quantity'] ?></td>
                            <td class="py-3 px-4 text-green-400 font-semibold">GHC <?= number_format($order['amount'], 2) ?></td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= $order['status'] === 'paid' ? 'bg-green-500/20 text-green-400' : 'bg-yellow-500/20 text-yellow-400' ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-300"><?= date('M j, Y H:i', strtotime($order['created_at'])) ?></td>
                            <td class="py-3 px-4">
                                <button onclick="openSendPinsModal(<?= $order['id'] ?>, '<?= htmlspecialchars($order['order_reference']) ?>', '<?= $order['exam_type'] ?>', <?= $order['quantity'] ?>, '<?= htmlspecialchars($order['customer_name']) ?>', '<?= htmlspecialchars($order['customer_phone']) ?>', '<?= htmlspecialchars($order['customer_email']) ?>')" 
                                        class="px-3 py-1 bg-green-500/20 text-green-400 hover:bg-green-500/30 rounded-lg font-medium transition-all">
                                    <i class="fas fa-paper-plane mr-1"></i>Send Pins
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Send Pins Modal -->
<div id="sendPinsModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white/10 backdrop-blur-lg border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 id="modalOrderRef" class="text-2xl font-bold text-white"></h3>
                <button onclick="closeSendPinsModal()" class="text-gray-400 hover:text-white text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="sendPinsForm" method="POST" class="space-y-6">
                <input type="hidden" name="action" value="send_pins">
                <input type="hidden" id="modalOrderId" name="order_id">
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-white font-medium mb-2">Customer</label>
                        <div id="modalCustomer" class="text-gray-300"></div>
                    </div>
                    <div>
                        <label class="block text-white font-medium mb-2">Contact</label>
                        <div id="modalContact" class="text-gray-300"></div>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-white font-medium mb-2">Exam Type</label>
                        <div id="modalExamType" class="text-gray-300"></div>
                    </div>
                    <div>
                        <label class="block text-white font-medium mb-2">Quantity</label>
                        <div id="modalQuantity" class="text-gray-300"></div>
                    </div>
                </div>
                
                <div>
                    <label for="pins" class="block text-white font-medium mb-2">Pin Codes</label>
                    <textarea id="pins" 
                              name="pins" 
                              rows="4"
                              class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                              placeholder="Enter pin codes separated by commas (e.g., PIN123456789, PIN987654321)"
                              required></textarea>
                    <p class="text-gray-400 text-sm mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        Separate multiple pins with commas
                    </p>
                </div>
                
                <div>
                    <label for="admin_notes" class="block text-white font-medium mb-2">Admin Notes (Optional)</label>
                    <textarea id="admin_notes" 
                              name="admin_notes" 
                              rows="3"
                              class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                              placeholder="Add any notes about this order..."></textarea>
                </div>
                
                <button type="submit" class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white py-3 px-6 rounded-xl font-semibold hover:from-green-600 hover:to-green-700 transition-all transform hover:scale-105">
                    <i class="fas fa-paper-plane mr-2"></i>Send Pins to Customer
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function openSendPinsModal(orderId, orderRef, examType, quantity, customerName, customerPhone, customerEmail) {
    document.getElementById('modalOrderId').value = orderId;
    document.getElementById('modalOrderRef').textContent = 'Send Pins - ' + orderRef;
    document.getElementById('modalCustomer').textContent = customerName;
    document.getElementById('modalContact').textContent = customerPhone + ' / ' + customerEmail;
    document.getElementById('modalExamType').textContent = examType;
    document.getElementById('modalQuantity').textContent = quantity + ' pin(s)';
    
    document.getElementById('sendPinsModal').classList.remove('hidden');
}

function closeSendPinsModal() {
    document.getElementById('sendPinsModal').classList.add('hidden');
    document.getElementById('sendPinsForm').reset();
}
</script>

<?php 
// Note: Footer is included by admin/index.php, so we don't include it here
// require_once '../includes/footer.php'; 
?>
