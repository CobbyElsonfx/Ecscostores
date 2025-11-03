<?php
require_once 'config.php';

// Get filter parameters
$search_order_id = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';
$search_phone = isset($_GET['phone']) ? trim($_GET['phone']) : '';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_network = isset($_GET['network']) ? $_GET['network'] : '';

// Check if any search/filter was performed
$has_search = $search_order_id || $search_phone || $filter_date || $filter_status || $filter_network;

// Only execute query if search/filter is active
$orders_result = false;
if ($has_search) {
    // Build query with filters using prepared statements
    $whereConditions = [];
    $params = [];
    $paramTypes = '';

    if ($search_order_id) {
        $whereConditions[] = "order_reference LIKE ?";
        $params[] = "%$search_order_id%";
        $paramTypes .= 's';
    }

    if ($search_phone) {
        $whereConditions[] = "beneficiary_number LIKE ?";
        $params[] = "%$search_phone%";
        $paramTypes .= 's';
    }

    if ($filter_date) {
        $whereConditions[] = "DATE(created_at) = ?";
        $params[] = $filter_date;
        $paramTypes .= 's';
    }

    if ($filter_status) {
        $whereConditions[] = "status = ?";
        $params[] = $filter_status;
        $paramTypes .= 's';
    }

    if ($filter_network) {
        $whereConditions[] = "network_type = ?";
        $params[] = $filter_network;
        $paramTypes .= 's';
    }

    $whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

    // Get orders using prepared statement
    $orders_query = "SELECT * FROM orders $whereClause ORDER BY created_at DESC LIMIT 100";
    if (!empty($params)) {
        $stmt = mysqli_prepare($conn, $orders_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $paramTypes, ...$params);
            mysqli_stmt_execute($stmt);
            $orders_result = mysqli_stmt_get_result($stmt);
        }
    } else {
        $orders_result = mysqli_query($conn, $orders_query);
    }
}
?>

<?php require_once 'header.php'; ?>

<style>
    /* Order card styling */
    .order-card {
        transition: all 0.2s ease;
    }
    
    .order-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
    }
    
    /* Force all labels to be white - override tech.css */
    label {
        color: #ffffff !important;
    }
</style>

  <!-- Enhanced Glass Background -->
  <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
        <div class="absolute inset-0 bg-gradient-to-br from-blue-900/30 via-purple-900/20 to-orange-900/30"></div>
        <div class="absolute inset-0 bg-gradient-to-tr from-cyan-500/10 via-transparent to-pink-500/10"></div>
        <div class="particles-container absolute inset-0"></div>
        
        <!-- Floating Glass Orbs -->
        <div class="absolute top-20 left-10 w-96 h-96 bg-gradient-to-br from-blue-500/20 to-cyan-500/10 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute bottom-20 right-10 w-[500px] h-[500px] bg-gradient-to-br from-orange-500/15 to-pink-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 2s;"></div>
        <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-[700px] h-[700px] bg-gradient-to-br from-purple-500/10 to-indigo-500/5 rounded-full blur-3xl animate-pulse" style="animation-delay: 4s;"></div>
    </div>

    <!-- Main Content -->
    <div class="pt-16 min-h-screen py-8">
        <div class="container mx-auto px-4">
            
            <!-- Page Header -->
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-white mb-2">Check Order Status</h1>
                <p class="text-gray-300">Search and track your data bundle orders</p>
            </div>

            <!-- Search and Filter Form -->
            <div class="bg-white/5 backdrop-blur-xl rounded-2xl p-6 border border-white/10 mb-8">
                <form method="GET" class="space-y-4">
                    <!-- Search Fields -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="order_id" class="block text-white font-medium mb-2">
                                <i class="fas fa-hashtag mr-2 text-blue-400"></i>Order ID
                            </label>
                            <input 
                                type="text" 
                                id="order_id" 
                                name="order_id" 
                                value="<?= htmlspecialchars($search_order_id) ?>"
                                class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none transition-all" 
                                placeholder="Enter Order ID"
                            >
                        </div>
                        
                        <div>
                            <label for="phone" class="block text-white font-medium mb-2">
                                <i class="fas fa-phone mr-2 text-blue-400"></i>Phone Number
                            </label>
                            <input 
                                type="text" 
                                id="phone" 
                                name="phone" 
                                value="<?= htmlspecialchars($search_phone) ?>"
                                class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none transition-all" 
                                placeholder="Enter phone number"
                            >
                        </div>
                    </div>

                    <!-- Filter Fields -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="date" class="block text-white font-medium mb-2">
                                <i class="fas fa-calendar mr-2 text-blue-400"></i>Date
                            </label>
                            <input
                                type="date"
                                id="date"
                                name="date"
                                value="<?= htmlspecialchars($filter_date) ?>"
                                class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                            >
                        </div>
                        
                        <div>
                            <label for="status" class="block text-white font-medium mb-2">
                                <i class="fas fa-info-circle mr-2 text-blue-400"></i>Status
                            </label>
                            <select
                                id="status"
                                name="status"
                                class="w-full bg-slate-700 border border-white/20 rounded-lg p-3 text-white focus:outline-none transition-all"
                            >
                                <option value="">All Status</option>
                                <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="delivered" <?= $filter_status === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                <option value="failed" <?= $filter_status === 'failed' ? 'selected' : '' ?>>Failed</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="network" class="block text-white font-medium mb-2">
                                <i class="fas fa-signal mr-2 text-blue-400"></i>Network
                            </label>
                            <select
                                id="network"
                                name="network"
                                class="w-full bg-slate-700 border border-white/20 rounded-lg p-3 text-white focus:outline-none transition-all"
                            >
                                <option value="">All Networks</option>
                                <option value="mtn" <?= $filter_network === 'mtn' ? 'selected' : '' ?>>MTN</option>
                                <option value="telecel" <?= $filter_network === 'telecel' ? 'selected' : '' ?>>Telecel</option>
                                <option value="airtel_tigo" <?= $filter_network === 'airtel_tigo' ? 'selected' : '' ?>>AirtelTigo</option>
                            </select>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-col sm:flex-row gap-3 pt-4">
                        <button type="submit" class="flex-1 bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition-all flex items-center justify-center">
                            <i class="fas fa-search mr-2"></i>Search Orders
                        </button>
                        <a href="order-status.php" class="flex-1 bg-gray-600 text-white py-3 rounded-lg font-semibold hover:bg-gray-700 transition-all text-center flex items-center justify-center">
                            <i class="fas fa-times mr-2"></i>Clear Filters
                        </a>
                    </div>
                </form>
            </div>

            <!-- Orders Results -->
            <?php if (!$has_search): ?>
                <!-- Initial State - No Search -->
                <div class="bg-gray-800/40 backdrop-blur-sm rounded-2xl p-12 border border-gray-600 text-center">
                    <div class="w-24 h-24 bg-blue-500/20 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-search text-blue-400 text-4xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-white mb-3">Search for Your Orders</h2>
                    <p class="text-gray-300 mb-4 max-w-md mx-auto">
                        Enter your Order ID or Phone Number above to track your orders. You can also use the filters to narrow down results.
                    </p>
                    <div class="flex items-center justify-center gap-8 mt-8">
                        <div class="text-center">
                            <div class="w-12 h-12 bg-purple-500/20 rounded-lg flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-hashtag text-purple-400"></i>
                            </div>
                            <p class="text-sm text-gray-400">By Order ID</p>
                        </div>
                        <div class="text-center">
                            <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-phone text-green-400"></i>
                            </div>
                            <p class="text-sm text-gray-400">By Phone</p>
                        </div>
                        <div class="text-center">
                            <div class="w-12 h-12 bg-orange-500/20 rounded-lg flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-filter text-orange-400"></i>
                            </div>
                            <p class="text-sm text-gray-400">By Filters</p>
                        </div>
                    </div>
                </div>
            <?php elseif ($orders_result && mysqli_num_rows($orders_result) > 0): ?>
                <!-- Orders Found - Display Cards -->
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xl font-bold text-white">
                            <i class="fas fa-box text-blue-400 mr-2"></i>Search Results
                        </h2>
                        <span class="text-gray-400 text-sm">
                            <?= mysqli_num_rows($orders_result) ?> order(s) found
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                    <div class="order-card bg-gray-800/60 backdrop-blur-sm border border-gray-600 rounded-xl p-6 hover:border-blue-500/50">
                        <!-- Order Header -->
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <p class="text-xs text-gray-400 mb-1">Order ID</p>
                                <p class="font-mono text-sm font-bold text-blue-400"><?= htmlspecialchars($order['order_reference']) ?></p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold
                                <?php 
                                switch($order['status']) {
                                    case 'delivered': echo 'bg-green-500/20 text-green-300 border border-green-500/30'; break;
                                    case 'pending': echo 'bg-yellow-500/20 text-yellow-300 border border-yellow-500/30'; break;
                                    case 'failed': echo 'bg-red-500/20 text-red-300 border border-red-500/30'; break;
                                    default: echo 'bg-gray-500/20 text-gray-300 border border-gray-500/30';
                                }
                                ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </div>

                        <!-- Order Details -->
                        <div class="space-y-3 mb-4">
                            <!-- Network -->
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-400">Network</span>
                                <span class="px-2.5 py-1 rounded-lg text-xs font-medium
                                    <?php 
                                    switch($order['network_type']) {
                                        case 'mtn': echo 'bg-yellow-500/20 text-yellow-300'; break;
                                        case 'telecel': echo 'bg-red-500/20 text-red-300'; break;
                                        case 'airtel_tigo': echo 'bg-orange-500/20 text-orange-300'; break;
                                        default: echo 'bg-gray-500/20 text-gray-300';
                                    }
                                    ?>">
                                    <?= strtoupper($order['network_type']) ?>
                                </span>
                            </div>

                            <!-- Package -->
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-400">Package</span>
                                <span class="text-sm font-semibold text-white"><?= htmlspecialchars($order['package_size']) ?></span>
                            </div>

                            <!-- Beneficiary -->
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-400">Beneficiary</span>
                                <span class="font-mono text-sm text-gray-300"><?= htmlspecialchars($order['beneficiary_number']) ?></span>
                            </div>

                            <!-- Amount -->
                            <div class="flex items-center justify-between pt-2 border-t border-gray-600">
                                <span class="text-sm text-gray-400">Amount</span>
                                <span class="text-lg font-bold text-green-400">GHC <?= number_format($order['amount'], 2) ?></span>
                            </div>
                        </div>

                        <!-- Order Footer -->
                        <div class="pt-3 border-t border-gray-600">
                            <div class="flex items-center text-xs text-gray-400">
                                <i class="fas fa-clock mr-2"></i>
                                <?= date('M j, Y - g:i A', strtotime($order['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <!-- No Results Found -->
                <div class="bg-gray-800/40 backdrop-blur-sm rounded-2xl p-12 border border-gray-600 text-center">
                    <div class="w-20 h-20 bg-gray-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-inbox text-gray-400 text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-white mb-2">No Orders Found</h3>
                    <p class="text-gray-400 mb-6">
                        We couldn't find any orders matching your search criteria.<br>
                        Please check your search terms and try again.
                    </p>
                    <a href="order-status.php" class="inline-flex items-center bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                        <i class="fas fa-redo mr-2"></i>Clear Search
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php require_once 'footer.php'; ?>

    <script>
        // Input validation and formatting
        document.addEventListener('DOMContentLoaded', function() {
            // Order ID - convert to uppercase
            const orderIdInput = document.getElementById('order_id');
            if (orderIdInput) {
                orderIdInput.addEventListener('input', function() {
                    this.value = this.value.toUpperCase();
                });
            }

            // Phone - only numbers
            const phoneInput = document.getElementById('phone');
            if (phoneInput) {
                phoneInput.addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }
        });
    </script>
</body>
</html>