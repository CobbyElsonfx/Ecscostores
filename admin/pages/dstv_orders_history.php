<?php
// DSTV Orders History Page for Admin
// Note: Header is included by admin/index.php, so we don't include it here

// Update smartcard number
$success_message = '';
$error_message = '';

if ($_POST && isset($_POST['action']) && $_POST['action'] === 'update_smartcard') {
    $order_id = intval($_POST['order_id']);
    $smartcard_number = trim($_POST['smartcard_number']);
    
    if (empty($smartcard_number)) {
        $error_message = "Smartcard number cannot be empty.";
    } else {
        $update_stmt = $conn->prepare("UPDATE dstv_orders SET smartcard_number = ? WHERE id = ?");
        $update_stmt->bind_param("si", $smartcard_number, $order_id);
        
        if ($update_stmt->execute()) {
            $success_message = "Smartcard number updated successfully!";
        } else {
            $error_message = "Failed to update smartcard number: " . $update_stmt->error;
        }
        $update_stmt->close();
    }
}

// Handle form submissions

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$package_filter = $_GET['package'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build WHERE clause for filtering
$where_conditions = [];
$params = [];
$param_types = '';

if ($status_filter !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if ($package_filter !== 'all') {
    $where_conditions[] = "dstv_package = ?";
    $params[] = $package_filter;
    $param_types .= 's';
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(created_at) >= ?";
    $params[] = $date_from;
    $param_types .= 's';
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(created_at) <= ?";
    $params[] = $date_to;
    $param_types .= 's';
}

if (!empty($search)) {
    $where_conditions[] = "(order_reference LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ? OR customer_email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'ssss';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM dstv_orders $where_clause";
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($param_types, ...$params);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

// Pagination settings
$records_per_page = 25;
$total_pages = ceil($total_records / $records_per_page);
$current_page = isset($_GET['page']) ? max(1, min($total_pages, intval($_GET['page']))) : 1;
$offset = ($current_page - 1) * $records_per_page;

// Get orders with pagination
$orders_query = "SELECT * FROM dstv_orders $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$orders_stmt = $conn->prepare($orders_query);

if (!empty($params)) {
    // Combine all parameters including pagination parameters
    $all_params = array_merge($params, [$records_per_page, $offset]);
    $all_param_types = $param_types . 'ii';
    $orders_stmt->bind_param($all_param_types, ...$all_params);
} else {
    $orders_stmt->bind_param('ii', $records_per_page, $offset);
}

$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
$orders_stmt->close();

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_orders,
    SUM(amount) as total_revenue,
    AVG(amount) as average_order_value
    FROM dstv_orders $where_clause";

$stats_stmt = $conn->prepare($stats_query);
if (!empty($params)) {
    $stats_stmt->bind_param($param_types, ...$params);
}
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
$stats_stmt->close();

// Get available packages for filter - store in array to avoid exhausting result set
$packages_query = "SELECT DISTINCT dstv_package FROM dstv_orders ORDER BY dstv_package";
$packages_result = mysqli_query($conn, $packages_query);
$packages_array = [];
while ($pkg = mysqli_fetch_assoc($packages_result)) {
    $packages_array[] = $pkg;
}
?>

<div class="max-w-7xl mx-auto p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">DSTV Orders History</h1>
        <p class="text-gray-400">View and manage all DSTV subscription orders</p>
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
                <div class="w-12 h-12 bg-red-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-tv text-red-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['total_orders'] ?? 0) ?></div>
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
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['completed_orders'] ?? 0) ?></div>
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
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['paid_orders'] ?? 0) ?></div>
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

    <!-- Filters -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6 mb-8">
        <h3 class="text-xl font-semibold text-white mb-4">Filters</h3>
        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-white font-medium mb-2">Status</label>
                <select name="status" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-red-500">
                    <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Status</option>
                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Paid</option>
                    <option value="processing" <?= $status_filter === 'processing' ? 'selected' : '' ?>>Processing</option>
                    <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="failed" <?= $status_filter === 'failed' ? 'selected' : '' ?>>Failed</option>
                    <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            
            <div>
                <label class="block text-white font-medium mb-2">Package</label>
                <select name="package" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-red-500">
                    <option value="all" <?= $package_filter === 'all' ? 'selected' : '' ?>>All Packages</option>
                    <?php foreach ($packages_array as $package): ?>
                        <option value="<?= htmlspecialchars($package['dstv_package']) ?>" <?= $package_filter === $package['dstv_package'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($package['dstv_package']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-white font-medium mb-2">Date From</label>
                <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>" 
                       class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>
            
            <div>
                <label class="block text-white font-medium mb-2">Date To</label>
                <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>" 
                       class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>
            
            <div>
                <label class="block text-white font-medium mb-2">Search</label>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                       placeholder="Order ref, name, phone..." 
                       class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>
            
            <div class="md:col-span-5 flex gap-4">
                <button type="submit" class="bg-red-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-red-700 transition-colors">
                    <i class="fas fa-search mr-2"></i>Apply Filters
                </button>
                <a href="?page=dstv_orders_history" class="bg-gray-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-gray-700 transition-colors">
                    <i class="fas fa-times mr-2"></i>Clear Filters
                </a>
            </div>
        </form>
    </div>

    <!-- Orders Table -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-semibold text-white">Orders History</h3>
            <div class="text-gray-400 text-sm">
                Showing <?= $offset + 1 ?>-<?= min($offset + $records_per_page, $total_records) ?> of <?= number_format($total_records) ?> orders
                <?php if ($total_records > 0): ?>
                    <span class="text-green-400 ml-2">✓ Orders found</span>
                <?php else: ?>
                    <span class="text-yellow-400 ml-2">⚠ No orders match filters</span>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table id="dstvOrdersTable" class="w-full">
                <thead>
                    <tr class="border-b border-white/10">
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Order Ref</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Customer</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Package</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Smartcard</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Amount</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Date</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $row_count = 0;
                    while ($order = $orders_result->fetch_assoc()): 
                        $row_count++;
                    ?>
                        <tr class="border-b border-white/5 hover:bg-white/5">
                            <td class="py-3 px-4 text-white font-mono text-sm"><?= htmlspecialchars($order['order_reference']) ?></td>
                            <td class="py-3 px-4">
                                <div class="text-white font-medium"><?= htmlspecialchars($order['customer_name']) ?></div>
                                <div class="text-gray-400 text-sm"><?= htmlspecialchars($order['customer_phone']) ?></div>
                                <?php if (!empty($order['customer_email'])): ?>
                                    <div class="text-gray-400 text-sm"><?= htmlspecialchars($order['customer_email']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded-full text-xs font-medium bg-red-500/20 text-red-400">
                                    <?= htmlspecialchars($order['dstv_package']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center">
                                    <span class="text-white font-mono text-sm" id="smartcard-<?= $order['id'] ?>"><?= htmlspecialchars($order['smartcard_number']) ?></span>
                                    <button onclick="copyText('<?= htmlspecialchars($order['smartcard_number'], ENT_QUOTES) ?>', 'smartcard-<?= $order['id'] ?>')" class="ml-2 text-gray-500 hover:text-blue-400 transition-colors" title="Copy smartcard number">
                                        <i class="fas fa-copy text-sm"></i>
                                    </button>
                                    <button onclick="openEditSmartcardModal(<?= $order['id'] ?>, '<?= htmlspecialchars($order['smartcard_number'], ENT_QUOTES) ?>')" class="ml-2 text-gray-500 hover:text-green-400 transition-colors" title="Edit smartcard number">
                                        <i class="fas fa-edit text-sm"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-green-400 font-semibold">GHC <?= number_format($order['amount'], 2) ?></td>
                            <td class="py-3 px-4">
                                <?php
                                $status_colors = [
                                    'pending' => 'bg-yellow-500/20 text-yellow-400',
                                    'paid' => 'bg-blue-500/20 text-blue-400',
                                    'processing' => 'bg-orange-500/20 text-orange-400',
                                    'completed' => 'bg-green-500/20 text-green-400',
                                    'failed' => 'bg-red-500/20 text-red-400',
                                    'cancelled' => 'bg-gray-500/20 text-gray-400'
                                ];
                                $status_color = $status_colors[$order['status']] ?? 'bg-gray-500/20 text-gray-400';
                                ?>
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= $status_color ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-300 text-sm"><?= date('M j, Y H:i', strtotime($order['created_at'])) ?></td>
                            <td class="py-3 px-4">
                                <div class="flex gap-2">
                                    <button onclick="viewOrderDetails(<?= $order['id'] ?>)" 
                                            class="px-3 py-1 bg-blue-500/20 text-blue-400 hover:bg-blue-500/30 rounded-lg font-medium transition-colors text-sm">
                                        <i class="fas fa-eye mr-1"></i>View
                                    </button>
                                    <button onclick="processOrder(<?= $order['id'] ?>)" 
                                            class="px-3 py-1 bg-green-500/20 text-green-400 hover:bg-green-500/30 rounded-lg font-medium transition-colors text-sm">
                                        <i class="fas fa-cog mr-1"></i>Process
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($row_count == 0): ?>
            <div class="text-center py-12">
                <i class="fas fa-tv text-6xl text-gray-600 mb-4"></i>
                <p class="text-gray-400 text-lg mb-2">No orders found</p>
                <p class="text-gray-500 text-sm">Orders will appear here once they are created.</p>
                <?php if ($total_records > 0): ?>
                    <p class="text-yellow-400 text-sm mt-2">Note: Total orders in database: <?= $total_records ?>, but none match the current filters.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="flex items-center justify-between mt-6">
            <div class="text-gray-400 text-sm">
                Page <?= $current_page ?> of <?= $total_pages ?>
            </div>
            <div class="flex gap-2">
                <?php if ($current_page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page - 1])) ?>" 
                       class="px-4 py-2 bg-white/10 text-white rounded-lg hover:bg-white/20 transition-colors">
                        <i class="fas fa-chevron-left mr-1"></i>Previous
                    </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                       class="px-4 py-2 rounded-lg transition-colors <?= $i === $current_page ? 'bg-red-600 text-white' : 'bg-white/10 text-white hover:bg-white/20' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($current_page < $total_pages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page + 1])) ?>" 
                       class="px-4 py-2 bg-white/10 text-white rounded-lg hover:bg-white/20 transition-colors">
                        Next<i class="fas fa-chevron-right ml-1"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Order Details Modal -->
<div id="orderDetailsModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white/10 backdrop-blur-lg border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 id="modalOrderRef" class="text-2xl font-bold text-white"></h3>
                <button onclick="closeOrderDetailsModal()" class="text-gray-400 hover:text-white text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="modalOrderContent" class="space-y-4">
                <!-- Order details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Edit Smartcard Modal -->
<div id="editSmartcardModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white/10 backdrop-blur-lg border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-white">Edit Smartcard Number</h3>
                <button onclick="closeEditSmartcardModal()" class="text-gray-400 hover:text-white text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="update_smartcard">
                <input type="hidden" name="order_id" id="edit_smartcard_order_id">
                
                <div>
                    <label for="edit_smartcard_number" class="block text-white font-medium mb-2">Smartcard Number *</label>
                    <input type="text" name="smartcard_number" id="edit_smartcard_number" required 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500 font-mono">
                </div>
                
                <div class="flex gap-4">
                    <button type="submit" class="flex-1 bg-red-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-red-700 transition-colors">
                        <i class="fas fa-save mr-2"></i>Update Smartcard
                    </button>
                    <button type="button" onclick="closeEditSmartcardModal()" class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-700 transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Process Order Modal -->
<div id="processOrderModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white/10 backdrop-blur-lg border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 id="processModalTitle" class="text-2xl font-bold text-white">Process DSTV Order</h3>
                <button onclick="closeProcessOrderModal()" class="text-gray-400 hover:text-white text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="processOrderForm" method="POST" class="space-y-6">
                <input type="hidden" name="action" value="process_order">
                <input type="hidden" id="processOrderId" name="order_id">
                
                <div>
                    <label class="block text-white font-medium mb-2">DSTV Credentials</label>
                    <div class="flex items-center gap-2">
                        <textarea name="credentials_delivered" id="credentialsDelivered" rows="4" 
                                  class="flex-1 w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500"
                                  placeholder="Enter DSTV credentials, activation codes, or any relevant information"></textarea>
                        <button type="button" onclick="copyTextareaContent('credentialsDelivered')" class="px-3 py-2 bg-blue-500/20 text-blue-400 hover:bg-blue-500/30 rounded-lg transition-colors" title="Copy credentials">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                
                <div>
                    <label class="block text-white font-medium mb-2">Admin Notes</label>
                    <textarea name="admin_notes" id="adminNotes" rows="3" 
                              class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500"
                              placeholder="Add any notes about this order"></textarea>
                </div>
                
                <div class="flex gap-4">
                    <button type="submit" class="flex-1 bg-red-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-red-700 transition-colors">
                        <i class="fas fa-check mr-2"></i>Complete Order
                    </button>
                    <button type="button" onclick="closeProcessOrderModal()" class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-700 transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// View order details
function viewOrderDetails(orderId) {
    // Fetch order details via AJAX
    fetch(`ajax/get_dstv_order_details.php?id=${orderId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('modalOrderRef').textContent = data.order.order_reference;
                document.getElementById('modalOrderContent').innerHTML = data.html;
                document.getElementById('orderDetailsModal').classList.remove('hidden');
            } else {
                alert('Error loading order details: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading order details');
        });
}

// Close order details modal
function closeOrderDetailsModal() {
    document.getElementById('orderDetailsModal').classList.add('hidden');
}

// Process order
function processOrder(orderId) {
    document.getElementById('processOrderId').value = orderId;
    document.getElementById('processModalTitle').textContent = 'Process DSTV Order #' + orderId;
    document.getElementById('processOrderModal').classList.remove('hidden');
}

// Close process order modal
function closeProcessOrderModal() {
    document.getElementById('processOrderModal').classList.add('hidden');
}

function copyTextareaContent(textareaId) {
    const textarea = document.getElementById(textareaId);
    if (textarea) {
        const text = textarea.value.trim();
        if (!text) {
            showCopyNotification('No content to copy', 'error');
            return;
        }
        
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(() => {
                showCopyNotification('Credentials copied to clipboard!');
            }).catch(err => {
                console.error('Failed to copy:', err);
                showCopyNotification('Failed to copy', 'error');
            });
        } else {
            textarea.select();
            try {
                document.execCommand('copy');
                showCopyNotification('Credentials copied to clipboard!');
            } catch (err) {
                console.error('Failed to copy:', err);
                showCopyNotification('Failed to copy', 'error');
            }
        }
    }
}

function copyText(text, elementId) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
            showCopyNotification('Copied to clipboard!');
            if (elementId) {
                const element = document.getElementById(elementId);
                if (element) {
                    const originalColor = element.style.color;
                    element.style.color = '#10b981';
                    setTimeout(() => {
                        element.style.color = originalColor;
                    }, 500);
                }
            }
        }).catch(err => {
            console.error('Failed to copy:', err);
            showCopyNotification('Failed to copy', 'error');
        });
    } else {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.select();
        
        try {
            document.execCommand('copy');
            showCopyNotification('Copied to clipboard!');
            if (elementId) {
                const element = document.getElementById(elementId);
                if (element) {
                    const originalColor = element.style.color;
                    element.style.color = '#10b981';
                    setTimeout(() => {
                        element.style.color = originalColor;
                    }, 500);
                }
            }
        } catch (err) {
            console.error('Failed to copy:', err);
            showCopyNotification('Failed to copy', 'error');
        } finally {
            document.body.removeChild(textarea);
        }
    }
}

function showCopyNotification(message, type = 'success') {
    const existing = document.getElementById('copy-notification');
    if (existing) {
        existing.remove();
    }
    
    const notification = document.createElement('div');
    notification.id = 'copy-notification';
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 transition-all duration-300 ${
        type === 'success' ? 'bg-green-600 text-white' : 'bg-red-600 text-white'
    }`;
    notification.innerHTML = `
        <div class="flex items-center space-x-2">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transform = 'translateY(-20px)';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 3000);
}

function openEditSmartcardModal(orderId, smartcardNumber) {
    document.getElementById('edit_smartcard_order_id').value = orderId;
    document.getElementById('edit_smartcard_number').value = smartcardNumber;
    document.getElementById('editSmartcardModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeEditSmartcardModal() {
    document.getElementById('editSmartcardModal').classList.add('hidden');
    document.body.style.overflow = '';
}

// Close modal when clicking outside
window.addEventListener('click', function(event) {
    const editModal = document.getElementById('editSmartcardModal');
    const processModal = document.getElementById('processOrderModal');
    if (event.target === editModal) {
        closeEditSmartcardModal();
    }
    if (event.target === processModal) {
        closeProcessOrderModal();
    }
});

// Handle process order form submission
document.getElementById('processOrderForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('ajax/process_dstv_order.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Order processed successfully!');
            location.reload();
        } else {
            alert('Error processing order: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error processing order');
    });
});
</script>
