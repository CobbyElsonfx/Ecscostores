<?php
// Get filter parameters
$filter_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$filter_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$filter_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$filter_phone = isset($_GET['phone']) ? trim($_GET['phone']) : '';

// Build queries based on user role
$orders_data = [];

// Build WHERE conditions
$where_conditions = [];
$params = [];
$param_types = '';

// Date filtering
if (!empty($filter_date_from) && !empty($filter_date_to)) {
    $where_conditions[] = "DATE(created_at) BETWEEN ? AND ?";
    $params[] = $filter_date_from;
    $params[] = $filter_date_to;
    $param_types .= 'ss';
} elseif (!empty($filter_date)) {
    $where_conditions[] = "DATE(created_at) = ?";
    $params[] = $filter_date;
    $param_types .= 's';
}

// Phone filtering
if (!empty($filter_phone)) {
    $where_conditions[] = "beneficiary_number LIKE ?";
    $params[] = '%' . $filter_phone . '%';
    $param_types .= 's';
}

// User-specific filtering (only show their own orders)
$where_conditions[] = "agent_id = ?";
$params[] = $user_id;
$param_types .= 'i';

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get orders data
$orders_query = "SELECT * FROM agent_orders $where_clause ORDER BY created_at DESC LIMIT 100";
$orders_stmt = $conn->prepare($orders_query);

if (!empty($params)) {
    $orders_stmt->bind_param($param_types, ...$params);
}

$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();

while ($order = $orders_result->fetch_assoc()) {
    $orders_data[] = $order;
}

$orders_stmt->close();

// Calculate statistics
$totalAmount = 0;
$totalDataMB = 0;
$pendingOrders = 0;
$deliveredOrders = 0;

foreach ($orders_data as $order) {
    // Sum total amount
    $totalAmount += floatval($order['amount']);
    
    // Count orders by status
    if ($order['status'] === 'pending' || $order['status'] === 'processing') {
        $pendingOrders++;
    } elseif ($order['status'] === 'delivered') {
        $deliveredOrders++;
    }
    
    // Parse package size and convert to MB
    $packageSize = trim($order['package_size']);
    if (preg_match('/(\d+(?:\.\d+)?)\s*(GB|MB)/i', $packageSize, $matches)) {
        $size = floatval($matches[1]);
        $unit = strtoupper($matches[2]);
        
        if ($unit === 'GB') {
            $totalDataMB += $size * 1024; // Convert GB to MB
        } else {
            $totalDataMB += $size; // Already in MB
        }
    }
}

// Convert MB to GB
$totalDataGB = round($totalDataMB / 1024, 2);
$totalOrders = count($orders_data);
?>

<!-- Today's Orders Section -->
<div class="bg-gray-800 rounded-2xl p-6 mb-6 shadow-lg border border-gray-700">
    <div class="mb-6">
        <h2 class="text-xl font-bold text-white">
            <i class="fas fa-chart-line mr-2"></i>Order History
        </h2>
    </div>

    <!-- Statistics Cards with Glass Effect -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4 mb-6">
        <!-- Total Orders -->
        <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-xl p-3 sm:p-4 shadow-lg hover:bg-white/10 transition-all duration-300">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-shopping-cart text-blue-400 text-base sm:text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs sm:text-sm text-gray-400 mb-0.5 sm:mb-1">Total Orders</p>
                    <p class="text-lg sm:text-xl font-bold text-white leading-tight"><?php echo number_format($totalOrders); ?></p>
                </div>
            </div>
        </div>

        <!-- Pending Orders -->
        <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-xl p-3 sm:p-4 shadow-lg hover:bg-white/10 transition-all duration-300">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-yellow-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-clock text-yellow-400 text-base sm:text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs sm:text-sm text-gray-400 mb-0.5 sm:mb-1">Pending</p>
                    <p class="text-lg sm:text-xl font-bold text-white leading-tight"><?php echo number_format($pendingOrders); ?></p>
                </div>
            </div>
        </div>

        <!-- Delivered Orders -->
        <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-xl p-3 sm:p-4 shadow-lg hover:bg-white/10 transition-all duration-300">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check-circle text-green-400 text-base sm:text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs sm:text-sm text-gray-400 mb-0.5 sm:mb-1">Delivered</p>
                    <p class="text-lg sm:text-xl font-bold text-white leading-tight"><?php echo number_format($deliveredOrders); ?></p>
                </div>
            </div>
        </div>

        <!-- Total Data Served -->
        <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-xl p-3 sm:p-4 shadow-lg hover:bg-white/10 transition-all duration-300">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-purple-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-database text-purple-400 text-base sm:text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs sm:text-sm text-gray-400 mb-0.5 sm:mb-1">Data Served</p>
                    <p class="text-base sm:text-lg font-bold text-white leading-tight"><?php echo number_format($totalDataGB, 2); ?>GB</p>
                    <p class="text-[10px] sm:text-xs text-gray-400 leading-none"><?php echo number_format($totalDataMB, 0); ?>MB</p>
                </div>
            </div>
        </div>

        <!-- Total Amount Spent -->
        <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-xl p-3 sm:p-4 shadow-lg hover:bg-white/10 transition-all duration-300">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-emerald-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-money-bill-wave text-emerald-400 text-base sm:text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs sm:text-sm text-gray-400 mb-0.5 sm:mb-1">Total Spent</p>
                    <p class="text-base sm:text-lg font-bold text-white leading-tight"><?php echo number_format($totalAmount, 2); ?></p>
                    <p class="text-[10px] sm:text-xs text-gray-400 leading-none">GHS</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-gray-700 rounded-xl p-4 mb-6">
        <h3 class="text-lg font-semibold text-white mb-4">
            <i class="fas fa-filter mr-2"></i>Filters
        </h3>
        
        <form method="GET" class="space-y-4">
            <input type="hidden" name="page" value="today_orders">
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- Date From -->
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Date From</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>" 
                           class="w-full border border-gray-600 bg-gray-800 text-white rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                
                <!-- Date To -->
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Date To</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>" 
                           class="w-full border border-gray-600 bg-gray-800 text-white rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                
                <!-- Phone Number -->
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Phone Number</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($filter_phone); ?>" 
                           placeholder="Search by phone..."
                           class="w-full border border-gray-600 bg-gray-800 text-white rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                </div>
                
                <!-- Action Buttons -->
            <div class="flex items-center space-x-2 pt-2">
                    <button type="submit" class="bg-blue-500 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-600 transition-colors">
                        <i class="fas fa-search mr-2"></i>Apply Filters
                    </button>
                    <a href="?page=today_orders" class="bg-gray-500 text-white px-6 py-2 rounded-lg font-medium hover:bg-gray-600 transition-colors">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
            </div>
        </form>
    </div>

    <!-- Orders Cards -->
                <?php if (empty($orders_data)): ?>
    <div class="bg-gray-700 rounded-xl p-12 text-center">
        <div class="w-20 h-20 bg-gray-600 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-inbox text-4xl text-gray-400"></i>
        </div>
        <p class="text-xl font-semibold text-white mb-2">No orders found</p>
                        <p class="text-sm text-gray-400">Try adjusting your filters or check back later</p>
    </div>
                <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                    <?php foreach ($orders_data as $order): ?>
        <div class="bg-gradient-to-br from-gray-800 to-gray-700 rounded-lg p-2 shadow-lg border border-gray-600 hover:border-gray-500 transition-all duration-300 hover:shadow-xl hover:scale-[1.01]">
            <!-- Card Header -->
            <div class="flex items-center justify-between mb-1">
                <div class="flex items-center space-x-1.5">
                    <div class="w-5 h-5 bg-gradient-to-r from-blue-500 to-indigo-600 rounded flex items-center justify-center">
                        <i class="fas fa-shopping-cart text-white text-[9px]"></i>
                    </div>
                    <div>
                        <p class="text-[9px] text-gray-400 font-medium leading-tight">Order ID</p>
                        <p class="text-[10px] font-bold text-white font-mono leading-tight">#<?php echo $order['id']; ?></p>
                    </div>
                </div>
                <span class="px-1.5 py-0.5 text-[9px] font-semibold rounded-full
                                <?php 
                    switch($order['status']) {
                        case 'delivered': echo 'bg-green-500/20 text-green-300 border border-green-500/30'; break;
                        case 'pending': echo 'bg-yellow-500/20 text-yellow-300 border border-yellow-500/30'; break;
                        case 'processing': echo 'bg-blue-500/20 text-blue-300 border border-blue-500/30'; break;
                        case 'failed': 
                        case 'api_failed': echo 'bg-red-500/20 text-red-300 border border-red-500/30'; break;
                        default: echo 'bg-gray-500/20 text-gray-300 border border-gray-500/30';
                                }
                                ?>">
                    <i class="fas 
                                <?php 
                                switch($order['status']) {
                            case 'delivered': echo 'fa-check-circle'; break;
                            case 'pending': echo 'fa-clock'; break;
                            case 'processing': echo 'fa-spinner'; break;
                                    case 'failed': 
                            case 'api_failed': echo 'fa-times-circle'; break;
                            default: echo 'fa-question-circle';
                        }
                        ?> mr-0.5 text-[8px] <?php echo $order['status'] === 'processing' ? 'fa-spin' : ''; ?>"></i>
                    <span class="text-[8px]"><?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?></span>
                </span>
            </div>
            
            <!-- Card Body -->
            <div class="space-y-1">
                <!-- Phone Number -->
                <div class="flex items-center space-x-1.5">
                    <div class="w-5 h-5 bg-gray-600 rounded flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-mobile-alt text-blue-400 text-[9px]"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-[9px] text-gray-400 leading-tight">Phone</p>
                        <p class="text-xs font-semibold text-white truncate leading-tight"><?php echo htmlspecialchars($order['beneficiary_number']); ?></p>
                    </div>
                </div>
                
                <!-- Package & Network -->
                <div class="grid grid-cols-2 gap-1.5">
                    <div>
                        <p class="text-[9px] text-gray-400 mb-0 leading-tight">Package</p>
                        <div class="flex items-center space-x-0.5">
                            <i class="fas fa-database text-purple-400 text-[9px]"></i>
                            <p class="text-[10px] font-semibold text-white truncate leading-tight"><?php echo htmlspecialchars($order['package_size']); ?></p>
                        </div>
                    </div>
                    <div>
                        <p class="text-[9px] text-gray-400 mb-0 leading-tight">Network</p>
                        <span class="inline-flex items-center px-1 py-0.5 text-[9px] font-medium rounded-full
                            <?php 
                            switch($order['network_type']) {
                                case 'mtn': echo 'bg-yellow-500/20 text-yellow-300 border border-yellow-500/30'; break;
                                case 'telecel': echo 'bg-red-500/20 text-red-300 border border-red-500/30'; break;
                                case 'airtel_tigo': echo 'bg-orange-500/20 text-orange-300 border border-orange-500/30'; break;
                                case 'big_time': echo 'bg-purple-500/20 text-purple-300 border border-purple-500/30'; break;
                                default: echo 'bg-gray-500/20 text-gray-300 border border-gray-500/30';
                                }
                                ?>">
                            <span class="text-[8px]"><?php echo strtoupper($order['network_type']); ?></span>
                            </span>
                    </div>
                </div>
                
                <!-- Amount & Date -->
                <div class="pt-1 border-t border-gray-600">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[9px] text-gray-400 leading-tight">Amount</p>
                            <p class="text-sm font-bold text-green-400 leading-tight"><?php echo number_format($order['amount'], 2); ?> GHS</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[9px] text-gray-400 leading-tight"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                            <p class="text-[9px] text-gray-500 leading-tight"><?php echo date('g:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- External Transaction Info (if available) -->
                <?php if (!empty($order['external_transaction_id']) || !empty($order['external_reference'])): ?>
                <div class="pt-1 border-t border-gray-600">
                    <p class="text-[9px] text-gray-400 mb-0 leading-tight">Transaction Ref</p>
                    <div class="flex items-center space-x-0.5">
                        <i class="fas fa-receipt text-gray-400 text-[9px]"></i>
                        <p class="text-[9px] font-mono text-gray-300 truncate leading-tight">
                            <?php echo htmlspecialchars($order['external_transaction_id'] ?? $order['external_reference'] ?? 'N/A'); ?>
                        </p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Pagination Info -->
    <?php if (!empty($orders_data)): ?>
    <div class="mt-6 bg-gray-700 rounded-xl p-4 text-center">
        <div class="flex items-center justify-center space-x-2 text-sm text-gray-300">
            <i class="fas fa-info-circle text-blue-400"></i>
            <p>Showing <span class="font-semibold text-white"><?php echo count($orders_data); ?></span> orders (limited to 100 most recent)</p>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Export Options -->
<?php if (!empty($orders_data)): ?>
<div class="bg-gray-800 rounded-2xl p-6 shadow-lg border border-gray-700">
    <h3 class="text-lg font-bold text-white mb-4">
        <i class="fas fa-download mr-2"></i>Export Data
    </h3>
    
    <div class="flex flex-wrap gap-3">
        <button onclick="exportToCSV()" class="bg-green-500 text-white px-4 py-2 rounded-lg font-medium hover:bg-green-600 transition-colors">
            <i class="fas fa-file-csv mr-2"></i>Export as CSV
        </button>
        <button onclick="printOrders()" class="bg-blue-500 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-600 transition-colors">
            <i class="fas fa-print mr-2"></i>Print Orders
        </button>
    </div>
</div>
<?php endif; ?>

<script>
    function exportToCSV() {
        const orders = <?php echo json_encode($orders_data); ?>;
        const headers = ['Order ID', 'Phone Number', 'Package Size', 'Network', 'Amount (GHS)', 'Status', 'Date'];
        
        let csvContent = headers.join(',') + '\n';
        
        orders.forEach(order => {
            const row = [
                order.id,
                order.beneficiary_number,
                order.package_size,
                order.network_type.toUpperCase(),
                order.amount,
                order.status.replace('_', ' '),
                new Date(order.created_at).toLocaleString()
            ];
            csvContent += row.join(',') + '\n';
        });
        
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'orders_<?php echo date('Y-m-d'); ?>.csv';
        a.click();
        window.URL.revokeObjectURL(url);
    }
    
    function printOrders() {
        window.print();
    }
</script>
