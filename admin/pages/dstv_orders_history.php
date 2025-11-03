<?php
// DSTV Orders History Page for Admin
// Note: Header is included by admin/index.php, so we don't include it here

// Handle form submissions
$success_message = '';
$error_message = '';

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

// Get available packages for filter
$packages_query = "SELECT DISTINCT dstv_package FROM dstv_orders ORDER BY dstv_package";
$packages_result = mysqli_query($conn, $packages_query);
?>

<div class="max-w-7xl mx-auto p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">DSTV Orders History</h1>
        <p class="text-gray-400">View and manage all DSTV subscription orders</p>
    </div>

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
                    <?php while ($package = mysqli_fetch_assoc($packages_result)): ?>
                        <option value="<?= htmlspecialchars($package['dstv_package']) ?>" <?= $package_filter === $package['dstv_package'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($package['dstv_package']) ?>
                        </option>
                    <?php endwhile; ?>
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
                    <?php while ($order = $orders_result->fetch_assoc()): ?>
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
                            <td class="py-3 px-4 text-white font-mono text-sm"><?= htmlspecialchars($order['smartcard_number']) ?></td>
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
                                    <?php if ($order['status'] === 'paid' || $order['status'] === 'processing'): ?>
                                        <button onclick="processOrder(<?= $order['id'] ?>)" 
                                                class="px-3 py-1 bg-green-500/20 text-green-400 hover:bg-green-500/30 rounded-lg font-medium transition-colors text-sm">
                                            <i class="fas fa-cog mr-1"></i>Process
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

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
                    <textarea name="credentials_delivered" id="credentialsDelivered" rows="4" 
                              class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500"
                              placeholder="Enter DSTV credentials, activation codes, or any relevant information"></textarea>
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
