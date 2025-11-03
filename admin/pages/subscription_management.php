<?php
// Subscription Management Page for Admin
// Note: Header is included by admin/index.php, so we don't include it here
// require_once '../includes/header.php';
// require_once '../../config.php';

// Handle form submissions
$success_message = '';
$error_message = '';

// Send credentials
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'send_credentials') {
    $order_id = intval($_POST['order_id']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $email = trim($_POST['email']);
    $additional_info = trim($_POST['additional_info']);
    $admin_notes = trim($_POST['admin_notes']);
    
    if (!empty($username) || !empty($password) || !empty($email)) {
        // Update order with credentials and mark as completed
        $credentials_json = json_encode([
            'username' => $username,
            'password' => $password,
            'email' => $email,
            'additional_info' => $additional_info
        ]);
        
        $stmt = $conn->prepare("UPDATE subscription_orders SET credentials_delivered = ?, admin_notes = ?, status = 'completed', delivery_status = 'sent', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssi", $credentials_json, $admin_notes, $order_id);
        
        if ($stmt->execute()) {
            // Mark credentials as used
            $credential_id = intval($_POST['credential_id']);
            $cred_stmt = $conn->prepare("UPDATE subscription_credentials SET is_used = 1, order_id = ?, used_at = NOW() WHERE id = ?");
            $cred_stmt->bind_param("ii", $order_id, $credential_id);
            $cred_stmt->execute();
            $cred_stmt->close();
            
            // Send notifications
            require_once '../app/classes/SubscriptionNotificationManager.php';
            $notificationManager = new SubscriptionNotificationManager($conn);
            
            $credentials = [
                'username' => $username,
                'password' => $password,
                'email' => $email,
                'additional_info' => $additional_info
            ];
            
            $notification_sent = $notificationManager->sendCredentialsToCustomer(
                $order_id, 
                $credentials, 
                $_POST['delivery_method']
            );
            
            if ($notification_sent) {
                $success_message = "Credentials sent successfully and customer notified!";
            } else {
                $success_message = "Credentials sent successfully, but notification failed. Please contact customer manually.";
            }
            
        } else {
            $error_message = "Error sending credentials: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Please provide at least one credential (username, password, or email).";
    }
}

// Get pending orders
$orders_query = "
    SELECT so.*, s.service_name, s.service_icon, s.service_color, 
           sp.package_name, sp.duration, sp.requirements
    FROM subscription_orders so
    JOIN services s ON so.service_id = s.id
    JOIN service_packages sp ON so.package_id = sp.id
    WHERE so.status IN ('paid', 'processing')
    ORDER BY so.created_at DESC
";
$orders_result = mysqli_query($conn, $orders_query);

// Get available credentials
$credentials_query = "
    SELECT sc.*, s.service_name, sp.package_name
    FROM subscription_credentials sc
    JOIN services s ON sc.service_id = s.id
    JOIN service_packages sp ON sc.package_id = sp.id
    WHERE sc.is_used = 0
    ORDER BY s.service_name, sp.package_name
";
$credentials_result = mysqli_query($conn, $credentials_query);

// Get order statistics
$stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
    SUM(amount) as total_revenue
    FROM subscription_orders";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<div class="max-w-7xl mx-auto p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">Subscription Management</h1>
        <p class="text-gray-400">Manage subscription orders and credential delivery</p>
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

    <!-- Available Credentials -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6 mb-8">
        <div class="flex items-center mb-6">
            <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center mr-3">
                <i class="fas fa-key text-blue-400"></i>
            </div>
            <h3 class="text-xl font-semibold text-white">Available Credentials</h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-white/10">
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Service</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Package</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Username</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Email</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($credential = mysqli_fetch_assoc($credentials_result)): ?>
                        <tr class="border-b border-white/5">
                            <td class="py-3 px-4 text-white"><?= htmlspecialchars($credential['service_name']) ?></td>
                            <td class="py-3 px-4 text-white"><?= htmlspecialchars($credential['package_name']) ?></td>
                            <td class="py-3 px-4 text-white"><?= htmlspecialchars($credential['username'] ?? '') ?></td>
                            <td class="py-3 px-4 text-white"><?= htmlspecialchars($credential['email'] ?? '') ?></td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-500/20 text-green-400">
                                    Available
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pending Orders -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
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
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Service</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Package</th>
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
                                <div class="flex items-center">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-2" style="background: linear-gradient(135deg, <?= $order['service_color'] ?>, <?= $order['service_color'] ?>cc);">
                                        <i class="<?= $order['service_icon'] ?> text-white text-sm"></i>
                                    </div>
                                    <span class="text-white"><?= htmlspecialchars($order['service_name']) ?></span>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-white"><?= htmlspecialchars($order['package_name']) ?></td>
                            <td class="py-3 px-4 text-green-400 font-semibold">GHC <?= number_format($order['amount'], 2) ?></td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= $order['status'] === 'paid' ? 'bg-green-500/20 text-green-400' : 'bg-yellow-500/20 text-yellow-400' ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-300"><?= date('M j, Y H:i', strtotime($order['created_at'])) ?></td>
                            <td class="py-3 px-4">
                                <button onclick="openSendCredentialsModal(<?= $order['id'] ?>, '<?= htmlspecialchars($order['order_reference']) ?>', '<?= htmlspecialchars($order['service_name']) ?>', '<?= htmlspecialchars($order['package_name']) ?>', '<?= htmlspecialchars($order['customer_name']) ?>', '<?= htmlspecialchars($order['customer_phone']) ?>', '<?= htmlspecialchars($order['customer_email']) ?>', '<?= $order['delivery_method'] ?>')" 
                                        class="px-3 py-1 bg-green-500/20 text-green-400 hover:bg-green-500/30 rounded-lg font-medium transition-all">
                                    <i class="fas fa-paper-plane mr-1"></i>Send Credentials
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Send Credentials Modal -->
<div id="sendCredentialsModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white/10 backdrop-blur-lg border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 id="modalOrderRef" class="text-2xl font-bold text-white"></h3>
                <button onclick="closeSendCredentialsModal()" class="text-gray-400 hover:text-white text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="sendCredentialsForm" method="POST" class="space-y-6">
                <input type="hidden" name="action" value="send_credentials">
                <input type="hidden" id="modalOrderId" name="order_id">
                <input type="hidden" id="modalCredentialId" name="credential_id">
                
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
                        <label class="block text-white font-medium mb-2">Service</label>
                        <div id="modalService" class="text-gray-300"></div>
                    </div>
                    <div>
                        <label class="block text-white font-medium mb-2">Package</label>
                        <div id="modalPackage" class="text-gray-300"></div>
                    </div>
                </div>
                
                <div>
                    <label for="username" class="block text-white font-medium mb-2">Username</label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                           placeholder="Enter username">
                </div>
                
                <div>
                    <label for="password" class="block text-white font-medium mb-2">Password</label>
                    <input type="text" 
                           id="password" 
                           name="password" 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                           placeholder="Enter password">
                </div>
                
                <div>
                    <label for="email" class="block text-white font-medium mb-2">Email</label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                           placeholder="Enter email">
                </div>
                
                <div>
                    <label for="additional_info" class="block text-white font-medium mb-2">Additional Information</label>
                    <textarea id="additional_info" 
                              name="additional_info" 
                              rows="3"
                              class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                              placeholder="Any additional information for the customer..."></textarea>
                </div>
                
                <div>
                    <label for="delivery_method" class="block text-white font-medium mb-2">Delivery Method</label>
                    <select id="delivery_method" 
                            name="delivery_method" 
                            class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                            required>
                        <option value="sms">SMS Only</option>
                        <option value="email">Email Only</option>
                        <option value="both">Both SMS & Email</option>
                    </select>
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
                    <i class="fas fa-paper-plane mr-2"></i>Send Credentials to Customer
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function openSendCredentialsModal(orderId, orderRef, serviceName, packageName, customerName, customerPhone, customerEmail, deliveryMethod) {
    document.getElementById('modalOrderId').value = orderId;
    document.getElementById('modalOrderRef').textContent = 'Send Credentials - ' + orderRef;
    document.getElementById('modalCustomer').textContent = customerName;
    document.getElementById('modalContact').textContent = customerPhone + ' / ' + customerEmail;
    document.getElementById('modalService').textContent = serviceName;
    document.getElementById('modalPackage').textContent = packageName;
    document.getElementById('delivery_method').value = deliveryMethod;
    
    document.getElementById('sendCredentialsModal').classList.remove('hidden');
}

function closeSendCredentialsModal() {
    document.getElementById('sendCredentialsModal').classList.add('hidden');
    document.getElementById('sendCredentialsForm').reset();
}
</script>

<?php 
// Note: Footer is included by admin/index.php, so we don't include it here
// require_once '../includes/footer.php'; 
?>
