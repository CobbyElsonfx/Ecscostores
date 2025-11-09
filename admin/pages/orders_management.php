<?php
require_once '../config.php';
require_once '../app/classes/AdminAuth.php';

$adminAuth = new AdminAuth($conn);

if (!$adminAuth->isAuthenticated()) {
    header('Location: admin_login.php');
    exit;
}

// Read filters (GET)
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$agent_filter = isset($_GET['agent']) ? trim($_GET['agent']) : '';
$network_filter = isset($_GET['network']) ? trim($_GET['network']) : '';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$time_from = isset($_GET['time_from']) ? trim($_GET['time_from']) : '';
$time_to = isset($_GET['time_to']) ? trim($_GET['time_to']) : '';

// DataTables will handle pagination, so we don't need server-side pagination

// Regular orders table query removed - only agent orders are managed here

// Build queries for agent_orders tabs (MTN, Telecel, AirtelTigo) similar to admin_dashboard
$agentTimestampColumn = 'created_at';
$checkAgentTs = $conn->query("SHOW COLUMNS FROM agent_orders LIKE 'created_at'");
if (!$checkAgentTs || $checkAgentTs->num_rows === 0) {
    $agentTimestampColumn = 'order_date';
}
if ($checkAgentTs) { $checkAgentTs->close(); }

// Helper to build agent orders query with filters
function buildAgentOrdersQuery($conn, $network, $agentTimestampColumn, $status_filter, $agent_filter, $date_from, $time_from, $date_to, $time_to) {
    $where = ["ao.network_type = '" . mysqli_real_escape_string($conn, $network) . "'"];
    
    // Add 3-day limit by default (unless specific date filters are provided)
    if ($date_from === '' && $date_to === '') {
        $where[] = "ao." . $agentTimestampColumn . " >= DATE_SUB(NOW(), INTERVAL 3 DAY)";
    }
    
    if ($status_filter !== '') {
        $where[] = "ao.status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
    }
    if ($agent_filter !== '') {
        $safe = mysqli_real_escape_string($conn, $agent_filter);
        $where[] = "a.username LIKE '%{$safe}%'";
    }
    if ($date_from !== '') {
        $from = $date_from . ($time_from !== '' ? (" " . $time_from . ":00") : ' 00:00:00');
        $where[] = "ao." . $agentTimestampColumn . " >= '" . mysqli_real_escape_string($conn, $from) . "'";
    }
    if ($date_to !== '') {
        $to = $date_to . ($time_to !== '' ? (" " . $time_to . ":59") : ' 23:59:59');
        $where[] = "ao." . $agentTimestampColumn . " <= '" . mysqli_real_escape_string($conn, $to) . "'";
    }
    $whereSql = implode(' AND ', $where);
    return "SELECT ao.*, COALESCE(a.username, CONCAT('Agent #', ao.agent_id), 'Unknown Agent') as agent_name,
                   COALESCE(ao.order_source, 'dashboard') as order_source
            FROM agent_orders ao
            LEFT JOIN agents a ON ao.agent_id = a.id
            WHERE {$whereSql}
            ORDER BY ao." . $agentTimestampColumn . " DESC";
}

$agent_mtn_orders_query = buildAgentOrdersQuery($conn, 'mtn', $agentTimestampColumn, $status_filter, $agent_filter, $date_from, $time_from, $date_to, $time_to);
$agent_mtn_orders_result = mysqli_query($conn, $agent_mtn_orders_query);

$agent_telecel_orders_query = buildAgentOrdersQuery($conn, 'telecel', $agentTimestampColumn, $status_filter, $agent_filter, $date_from, $time_from, $date_to, $time_to);
$agent_telecel_orders_result = mysqli_query($conn, $agent_telecel_orders_query);

$agent_airtel_tigo_orders_query = buildAgentOrdersQuery($conn, 'airtel_tigo', $agentTimestampColumn, $status_filter, $agent_filter, $date_from, $time_from, $date_to, $time_to);
$agent_airtel_tigo_orders_result = mysqli_query($conn, $agent_airtel_tigo_orders_query);

$agent_big_time_orders_query = buildAgentOrdersQuery($conn, 'big_time', $agentTimestampColumn, $status_filter, $agent_filter, $date_from, $time_from, $date_to, $time_to);
$agent_big_time_orders_result = mysqli_query($conn, $agent_big_time_orders_query);

// Set page variables for header
$page_title = 'Orders Management';
$page_description = 'Manage and monitor all orders across the platform';
?>

<div class="p-6">
        <!-- Filters and Bulk Operations -->
        <div class="form-card mb-6 p-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Filters -->
                <div>
                    <h3 class="text-lg font-semibold text-dark-primary mb-4">Filters</h3>
                    <form method="GET" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-dark-secondary mb-2">Status</label>
                                <select name="status" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="delivered" <?= $status_filter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                    <option value="failed" <?= $status_filter === 'failed' ? 'selected' : '' ?>>Failed</option>
                                    <option value="api_failed" <?= $status_filter === 'api_failed' ? 'selected' : '' ?>>API Failed</option>
                                </select>
                            </div>
                                    <div>
                                        <label class="block text-sm font-medium text-dark-secondary mb-2">Network</label>
                                        <select name="network" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                            <option value="" <?= $network_filter === '' ? 'selected' : '' ?>>All</option>
                                            <option value="mtn" <?= $network_filter === 'mtn' ? 'selected' : '' ?>>MTN</option>
                                            <option value="telecel" <?= $network_filter === 'telecel' ? 'selected' : '' ?>>Telecel</option>
                                            <option value="airtel_tigo" <?= $network_filter === 'airtel_tigo' ? 'selected' : '' ?>>AirtelTigo</option>
                                            <option value="big_time" <?= $network_filter === 'big_time' ? 'selected' : '' ?>>Big-Time</option>
                                        </select>
                                    </div>
                            <div>
                                <label class="block text-sm font-medium text-dark-secondary mb-2">Agent Username</label>
                                <input type="text" name="agent" value="<?= htmlspecialchars($agent_filter) ?>" placeholder="Search by username" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-dark-secondary mb-2">Date From</label>
                                <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-dark-secondary mb-2">Date To</label>
                                <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-dark-secondary mb-2">Time From</label>
                                <input type="time" name="time_from" value="<?= htmlspecialchars($time_from) ?>" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-dark-secondary mb-2">Time To</label>
                                <input type="time" name="time_to" value="<?= htmlspecialchars($time_to) ?>" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                        </div>
                        <div class="flex space-x-3">
                            <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                <i class="fas fa-search mr-2"></i>Apply Filters
                            </button>
                            <a href="orders_management.php" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                                <i class="fas fa-times mr-2"></i>Clear Filters
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Bulk Operations -->
                <div>
                    <h3 class="text-lg font-semibold text-dark-primary mb-4">Bulk Operations</h3>
                    
                    <!-- Bulk Update by Selection -->
                            <form method="POST" id="bulkUpdateForm" class="mb-4" onsubmit="return submitBulkUpdate(event)">
                        <div class="flex space-x-3">
                                    <select name="new_status" id="bulk_new_status" class="flex-1 p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select Status</option>
                                <option value="pending">Pending</option>
                                <option value="delivered">Delivered</option>
                                <option value="failed">Failed</option>
                                <option value="api_failed">API Failed</option>
                            </select>
                            <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                                <i class="fas fa-check mr-2"></i>Update Selected
                            </button>
                        </div>
                    </form>
                    
                    <!-- Bulk Selection Controls -->
                    <div class="mb-4">
                        <div class="flex space-x-3">
                            <button onclick="selectAllOrders()" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                                <i class="fas fa-check-square mr-2"></i>Select All Orders
                            </button>
                            <button onclick="deselectAllOrders()" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                                <i class="fas fa-square mr-2"></i>Deselect All Orders
                            </button>
                        </div>
                        <p class="text-sm text-gray-600 mt-2">
                            <i class="fas fa-info-circle mr-1"></i>
                            Each network tab has its own "Export Selected (Excel)" button. Use the individual network export buttons to export orders from specific networks.
                        </p>
                    </div>

                    <!-- Bulk Update by Time Range -->
                    <form method="POST" id="bulkUpdateByRangeForm" onsubmit="return submitBulkUpdateByRange(event)">
                        <div class="space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-dark-secondary mb-1">From Date</label>
                                    <input type="date" name="date_from" required class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-dark-secondary mb-1">To Date</label>
                                    <input type="date" name="date_to" required class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-dark-secondary mb-1">From Time (Optional)</label>
                                    <input type="time" name="time_from" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-dark-secondary mb-1">To Time (Optional)</label>
                                    <input type="time" name="time_to" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-dark-secondary mb-1">Current Status (Optional)</label>
                                    <select name="current_status" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">All Statuses</option>
                                        <option value="pending">Pending</option>
                                        <option value="delivered">Delivered</option>
                                        <option value="failed">Failed</option>
                                        <option value="api_failed">API Failed</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-dark-secondary mb-1">New Status</label>
                                    <select name="new_status" required class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">Select Status</option>
                                        <option value="pending">Pending</option>
                                        <option value="delivered">Delivered</option>
                                        <option value="failed">Failed</option>
                                        <option value="api_failed">API Failed</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-dark-secondary mb-1">Agent Filter (Optional)</label>
                                <input type="text" name="agent_filter" placeholder="Filter by agent username" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                                    <div>
                                        <label class="block text-sm font-medium text-dark-secondary mb-1">Network (Optional)</label>
                                        <select name="network_type" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                            <option value="">All</option>
                                            <option value="mtn">MTN</option>
                                            <option value="telecel">Telecel</option>
                                            <option value="airtel_tigo">AirtelTigo</option>
                                            <option value="big_time">Big-Time</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-dark-secondary mb-1">Network</label>
                                        <select name="network_type" class="w-full p-2 border border-dark-primary bg-dark-tertiary text-dark-primary rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                            <option value="">All</option>
                                            <option value="mtn">MTN</option>
                                            <option value="telecel">Telecel</option>
                                            <option value="airtel_tigo">AirtelTigo</option>
                                            <option value="big_time">Big-Time</option>
                                        </select>
                                    </div>
                            <button type="submit" class="w-full bg-purple-500 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded">
                                        <i class="fas fa-calendar-check mr-2"></i>Update Agent Orders by Time Range
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

                <!-- Agent Orders Management -->
                <div class="cute-card mb-8 p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-dark-primary">
                            <i class="fas fa-users mr-2 text-blue-600"></i>Agent Orders Management
                        </h2>
                        <p class="text-sm text-gray-300">Manage orders placed by agents</p>
                                </div>
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-center">
                            <i class="fas fa-info-circle text-blue-600 mr-3"></i>
                                <div>
                                <p class="text-blue-800 font-medium">Note:</p>
                                <p class="text-blue-700 text-sm">Regular customer orders from bundle.php are now managed through the orders management system.</p>
                                <p class="text-blue-700 text-sm mt-1"><strong>Performance Note:</strong> Only orders from the last 3 days are displayed by default. Use date filters to view older orders.</p>
                                </div>
                            </div>
                    </div>
                </div>

                <!-- Network Tabs -->
                <div class="bg-white rounded-2xl card-shadow p-6">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex space-x-1 bg-gray-100 p-1 rounded-xl">
                            <button onclick="switchNetworkTab('agent-mtn', this)" class="network-tab-button flex-1 px-4 py-2 rounded-lg transition-all active">
                                <i class="fas fa-users mr-2"></i>Agent MTN Orders
                            </button>
                            <button onclick="switchNetworkTab('agent-telecel', this)" class="network-tab-button flex-1 px-4 py-2 rounded-lg transition-all">
                                <i class="fas fa-users mr-2"></i>Agent Telecel Orders
                    </button>
                            <button onclick="switchNetworkTab('agent-airtel-tigo', this)" class="network-tab-button flex-1 px-4 py-2 rounded-lg transition-all">
                                <i class="fas fa-users mr-2"></i>Agent AirtelTigo Orders
                    </button>
                            <button onclick="switchNetworkTab('agent-big-time', this)" class="network-tab-button flex-1 px-4 py-2 rounded-lg transition-all">
                                <i class="fas fa-users mr-2"></i>Agent Big-Time Orders
                    </button>
                        </div>
                    </div>


                    <!-- Agent MTN Orders Tab -->
                    <div id="agent-mtn-network-tab" class="network-tab-content active" style="display: block;">
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-6">
                                <div>
                                    <h3 class="text-xl font-bold text-dark-primary">Agent MTN Orders</h3>
                                    <p class="text-gray-300">MTN orders placed by agents</p>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-medium">
                                        Total: <?php 
                                        $agent_mtn_count_query = "SELECT COUNT(*) as total FROM agent_orders WHERE network_type = 'mtn' AND created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)";
                                        $agent_mtn_count_result = mysqli_query($conn, $agent_mtn_count_query);
                                        $agent_mtn_count = mysqli_fetch_assoc($agent_mtn_count_result)['total'];
                                        echo $agent_mtn_count;
                                        ?>
                                    </span>
                                    <button onclick="exportSelectedAgentOrders('mtn', this)" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded text-sm">
                        <i class="fas fa-download mr-2"></i>Export Selected (Excel)
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto p-4 table-container">
                                <table id="agentMtnOrdersTable" class="min-w-full divide-y divide-dark-primary bg-dark-secondary text-dark-primary display" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider"><input type="checkbox" id="selectAllAgentMtn" onchange="toggleAllAgentMtn(this)"></th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">ID</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Agent Name</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Source</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Package Size</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Amount</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Beneficiary Number</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Status</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Created At</th>
                        </tr>
                    </thead>
                                    <tbody class="divide-y divide-dark-primary">
                                        <?php 
                                        while ($row = mysqli_fetch_assoc($agent_mtn_orders_result)): ?>
                                        <tr data-beneficiary="<?= htmlspecialchars($row['beneficiary_number']) ?>" data-package-size="<?= htmlspecialchars($row['package_size']) ?>" class="hover:bg-dark-tertiary transition-colors">
                                            <td class="px-4 py-3 whitespace-nowrap"><input type="checkbox" class="order-checkbox" value="<?= htmlspecialchars($row['id']) ?>"></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['id']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['agent_name']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary">
                                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= ($row['order_source'] ?? 'dashboard') === 'api' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' ?>">
                                                    <?= ($row['order_source'] ?? 'dashboard') === 'api' ? 'API' : 'Dashboard' ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['package_size']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary">GHC <?= number_format($row['amount'], 2) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['beneficiary_number']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="px-2 py-1 rounded-full text-xs font-medium
                                                    <?php 
                                                    switch($row['status']) {
                                                        case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                                        case 'delivered': echo 'bg-green-100 text-green-800'; break;
                                                        case 'failed': echo 'bg-red-100 text-red-800'; break;
                                                        case 'api_failed': echo 'bg-orange-100 text-orange-800'; break;
                                                        default: echo 'bg-gray-100 text-dark-primary';
                                                    }
                                                    ?>">
                                                    <?= $row['status'] === 'api_failed' ? 'API Failed' : ucfirst($row['status']) ?>
                                </span>
                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= date('M j, Y g:i A', strtotime($row['created_at'])) ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Agent Telecel Orders Tab -->
                    <div id="agent-telecel-network-tab" class="network-tab-content" style="display: none;">
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-6">
                                <div>
                                    <h3 class="text-xl font-bold text-dark-primary">Agent Telecel Orders</h3>
                                    <p class="text-gray-300">Telecel orders placed by agents</p>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-medium">
                                        Total: <?php 
                                        $agent_telecel_count_query = "SELECT COUNT(*) as total FROM agent_orders WHERE network_type = 'telecel' AND created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)";
                                        $agent_telecel_count_result = mysqli_query($conn, $agent_telecel_count_query);
                                        $agent_telecel_count = mysqli_fetch_assoc($agent_telecel_count_result)['total'];
                                        echo $agent_telecel_count;
                                        ?>
                                    </span>
                                    <button onclick="exportSelectedAgentOrders('telecel', this)" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded text-sm">
                                        <i class="fas fa-download mr-2"></i>Export Selected (Excel)
                                    </button>
                                </div>
                            </div>
                            
                            <div class="overflow-x-auto p-4 table-container">
                                <table id="agentTelecelOrdersTable" class="min-w-full divide-y divide-dark-primary bg-dark-secondary text-dark-primary display" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider"><input type="checkbox" id="selectAllAgentTelecel" onchange="toggleAllAgentTelecel(this)"></th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">ID</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Agent Name</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Source</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Package Size</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Amount</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Beneficiary Number</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Status</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Created At</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-dark-primary">
                                        <?php 
                                        while ($row = mysqli_fetch_assoc($agent_telecel_orders_result)): ?>
                                        <tr data-beneficiary="<?= htmlspecialchars($row['beneficiary_number']) ?>" data-package-size="<?= htmlspecialchars($row['package_size']) ?>" class="hover:bg-dark-tertiary transition-colors">
                                            <td class="px-4 py-3 whitespace-nowrap"><input type="checkbox" class="order-checkbox" value="<?= htmlspecialchars($row['id']) ?>"></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['id']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['agent_name']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary">
                                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= ($row['order_source'] ?? 'dashboard') === 'api' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' ?>">
                                                    <?= ($row['order_source'] ?? 'dashboard') === 'api' ? 'API' : 'Dashboard' ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['package_size']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary">GHC <?= number_format($row['amount'], 2) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['beneficiary_number']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="px-2 py-1 rounded-full text-xs font-medium
                                                    <?php 
                                                    switch($row['status']) {
                                                        case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                                        case 'delivered': echo 'bg-green-100 text-green-800'; break;
                                                        case 'failed': echo 'bg-red-100 text-red-800'; break;
                                                        case 'api_failed': echo 'bg-orange-100 text-orange-800'; break;
                                                        default: echo 'bg-gray-100 text-dark-primary';
                                                    }
                                                    ?>">
                                    <?= ucfirst($row['status']) ?>
                                </span>
                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= date('M j, Y g:i A', strtotime($row['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Agent AirtelTigo Orders Tab -->
                    <div id="agent-airtel-tigo-network-tab" class="network-tab-content" style="display: none;">
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-6">
                                <div>
                                    <h3 class="text-xl font-bold text-dark-primary">Agent AirtelTigo Orders</h3>
                                    <p class="text-gray-300">AirtelTigo orders placed by agents</p>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <span class="px-3 py-1 bg-orange-100 text-orange-800 rounded-full text-sm font-medium">
                                        Total: <?php 
                                        $agent_airtel_tigo_count_query = "SELECT COUNT(*) as total FROM agent_orders WHERE network_type = 'airtel_tigo' AND created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)";
                                        $agent_airtel_tigo_count_result = mysqli_query($conn, $agent_airtel_tigo_count_query);
                                        $agent_airtel_tigo_count = mysqli_fetch_assoc($agent_airtel_tigo_count_result)['total'];
                                        echo $agent_airtel_tigo_count;
                                        ?>
                                    </span>
                                    <button onclick="exportSelectedAgentOrders('airtel_tigo', this)" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded text-sm">
                                        <i class="fas fa-download mr-2"></i>Export Selected (Excel)
                                    </button>
                                </div>
                            </div>
                            
                            <div class="overflow-x-auto p-4 table-container">
                                <table id="agentAirtelTigoOrdersTable" class="min-w-full divide-y divide-dark-primary bg-dark-secondary text-dark-primary display" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider"><input type="checkbox" id="selectAllAgentAirtelTigo" onchange="toggleAllAgentAirtelTigo(this)"></th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">ID</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Agent Name</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Source</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Package Size</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Amount</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Beneficiary Number</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Status</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Created At</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-dark-primary">
                                        <?php 
                                        while ($row = mysqli_fetch_assoc($agent_airtel_tigo_orders_result)): ?>
                                        <tr data-beneficiary="<?= htmlspecialchars($row['beneficiary_number']) ?>" data-package-size="<?= htmlspecialchars($row['package_size']) ?>" class="hover:bg-dark-tertiary transition-colors">
                                            <td class="px-4 py-3 whitespace-nowrap"><input type="checkbox" class="order-checkbox" value="<?= htmlspecialchars($row['id']) ?>"></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['id']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['agent_name']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary">
                                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= ($row['order_source'] ?? 'dashboard') === 'api' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' ?>">
                                                    <?= ($row['order_source'] ?? 'dashboard') === 'api' ? 'API' : 'Dashboard' ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['package_size']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary">GHC <?= number_format($row['amount'], 2) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['beneficiary_number']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="px-2 py-1 rounded-full text-xs font-medium
                                                    <?php 
                                                    switch($row['status']) {
                                                        case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                                        case 'delivered': echo 'bg-green-100 text-green-800'; break;
                                                        case 'failed': echo 'bg-red-100 text-red-800'; break;
                                                        case 'api_failed': echo 'bg-orange-100 text-orange-800'; break;
                                                        default: echo 'bg-gray-100 text-dark-primary';
                                                    }
                                                    ?>">
                                    <?= ucfirst($row['status']) ?>
                                </span>
                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= date('M j, Y g:i A', strtotime($row['created_at'])) ?></td>
                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Agent Big-Time Orders Tab -->
                    <div id="agent-big-time-network-tab" class="network-tab-content" style="display: none;">
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-6">
                                <div>
                                    <h3 class="text-xl font-bold text-dark-primary">Agent Big-Time Orders</h3>
                                    <p class="text-gray-300">Big-Time orders placed by agents</p>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <span class="px-3 py-1 bg-purple-100 text-purple-800 rounded-full text-sm font-medium">
                                        Total: <?php 
                                        $agent_big_time_count_query = "SELECT COUNT(*) as total FROM agent_orders WHERE network_type = 'big_time' AND created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)";
                                        $agent_big_time_count_result = mysqli_query($conn, $agent_big_time_count_query);
                                        $agent_big_time_count = mysqli_fetch_assoc($agent_big_time_count_result)['total'];
                                        echo $agent_big_time_count;
                                        ?>
                                    </span>
                                    <button onclick="exportSelectedAgentOrders('big_time', this)" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded text-sm">
                                        <i class="fas fa-download mr-2"></i>Export Selected (Excel)
                                    </button>
                                </div>
                            </div>
                            
                            <div class="overflow-x-auto p-4 table-container">
                                <table id="agentBigTimeOrdersTable" class="min-w-full divide-y divide-dark-primary bg-dark-secondary text-dark-primary display" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider"><input type="checkbox" id="selectAllAgentBigTime" onchange="toggleAllAgentBigTime(this)"></th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">ID</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Agent Name</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Source</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Package Size</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Amount</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Beneficiary Number</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Status</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-dark-secondary uppercase tracking-wider">Created At</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-dark-primary">
                                        <?php 
                                        while ($row = mysqli_fetch_assoc($agent_big_time_orders_result)): ?>
                                        <tr data-beneficiary="<?= htmlspecialchars($row['beneficiary_number']) ?>" data-package-size="<?= htmlspecialchars($row['package_size']) ?>" class="hover:bg-dark-tertiary transition-colors">
                                            <td class="px-4 py-3 whitespace-nowrap"><input type="checkbox" class="order-checkbox" value="<?= htmlspecialchars($row['id']) ?>"></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['id']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['agent_name']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary">
                                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= ($row['order_source'] ?? 'dashboard') === 'api' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' ?>">
                                                    <?= ($row['order_source'] ?? 'dashboard') === 'api' ? 'API' : 'Dashboard' ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['package_size']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary">GHC <?= number_format($row['amount'], 2) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= htmlspecialchars($row['beneficiary_number']) ?></td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="px-2 py-1 rounded-full text-xs font-medium
                                                    <?php 
                                                    switch($row['status']) {
                                                        case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                                        case 'delivered': echo 'bg-green-100 text-green-800'; break;
                                                        case 'failed': echo 'bg-red-100 text-red-800'; break;
                                                        case 'api_failed': echo 'bg-orange-100 text-orange-800'; break;
                                                        default: echo 'bg-gray-100 text-dark-primary';
                                                    }
                                                    ?>">
                                    <?= $row['status'] === 'api_failed' ? 'API Failed' : ucfirst($row['status']) ?>
                                </span>
                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-dark-primary"><?= date('M j, Y g:i A', strtotime($row['created_at'])) ?></td>
                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
            </div>
        </div>
    </div>

    <!-- DataTables CSS - Additional styles for this page -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">

    <style>
    .network-tab-content {
        display: none;
    }
    .network-tab-content.active {
        display: block !important;
    }
    .network-tab-button {
        transition: all 0.3s ease;
    }
    .network-tab-button.active {
        background-color: #3b82f6;
        color: white;
    }
    
    /* DataTables Dark Theme Overrides */
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_processing,
    .dataTables_wrapper .dataTables_paginate {
        color: #f9fafb !important;
    }
    
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        background-color: #374151 !important;
        border-color: #4b5563 !important;
        color: #f9fafb !important;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        color: #f9fafb !important;
        background-color: #374151 !important;
        border-color: #4b5563 !important;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
        background-color: #4b5563 !important;
        color: #f9fafb !important;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background-color: #3b82f6 !important;
        color: white !important;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
        color: #6b7280 !important;
    }
    </style>

    <!-- DataTables JS - Additional scripts for this page -->
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>

    <script>
    function showToast(msg, type = 'success') {
        alert(msg);
    }
    function getSelectedOrderIds() {
        const checkboxes = document.querySelectorAll('.order-checkbox:checked');
        console.log('Found checkboxes:', checkboxes.length);
        const ids = Array.from(checkboxes).map(cb => {
            console.log('Checkbox value:', cb.value);
            return cb.value;
        });
        console.log('Selected IDs:', ids);
        return ids;
    }
    function selectAll() {
        document.querySelectorAll('.order-checkbox').forEach(cb => cb.checked = true);
        const master = document.getElementById('selectAllCheckbox');
        if (master) master.checked = true;
    }
    function deselectAll() {
        document.querySelectorAll('.order-checkbox').forEach(cb => cb.checked = false);
        const master = document.getElementById('selectAllCheckbox');
        if (master) master.checked = false;
    }
    function toggleAllCheckboxes() {
        const master = document.getElementById('selectAllCheckbox');
        document.querySelectorAll('.order-checkbox').forEach(cb => cb.checked = master.checked);
    }
    
    // Network-specific select all functions
    function toggleAllAgentMtn(checkbox) {
        const table = document.getElementById('agentMtnOrdersTable');
        if (table) {
            const checkboxes = table.querySelectorAll('.order-checkbox');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
        }
    }
    
    function toggleAllAgentTelecel(checkbox) {
        const table = document.getElementById('agentTelecelOrdersTable');
        if (table) {
            const checkboxes = table.querySelectorAll('.order-checkbox');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
        }
    }
    
    function toggleAllAgentAirtelTigo(checkbox) {
        const table = document.getElementById('agentAirtelTigoOrdersTable');
        if (table) {
            const checkboxes = table.querySelectorAll('.order-checkbox');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
        }
    }
    
    function toggleAllAgentBigTime(checkbox) {
        const table = document.getElementById('agentBigTimeOrdersTable');
        if (table) {
            const checkboxes = table.querySelectorAll('.order-checkbox');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
        }
    }
    
    // Global select all/deselect all functions for bulk operations
    function selectAllOrders() {
        document.querySelectorAll('.order-checkbox').forEach(cb => cb.checked = true);
        // Also update the individual "select all" checkboxes in table headers
        document.querySelectorAll('input[id^="selectAllAgent"]').forEach(cb => cb.checked = true);
        showToast('All orders selected', 'success');
    }
    
    function deselectAllOrders() {
        document.querySelectorAll('.order-checkbox').forEach(cb => cb.checked = false);
        // Also update the individual "select all" checkboxes in table headers
        document.querySelectorAll('input[id^="selectAllAgent"]').forEach(cb => cb.checked = false);
        showToast('All orders deselected', 'success');
    }
    
    
    // Network-specific export functions
    function exportSelectedAgentOrders(networkType, buttonElement) {
        // Get only the selected orders from the current network tab
        let tableId;
        switch(networkType) {
            case 'mtn':
                tableId = 'agentMtnOrdersTable';
                break;
            case 'telecel':
                tableId = 'agentTelecelOrdersTable';
                break;
            case 'airtel_tigo':
                tableId = 'agentAirtelTigoOrdersTable';
                break;
            case 'big_time':
                tableId = 'agentBigTimeOrdersTable';
                break;
            default:
                showToast('Invalid network type', 'error');
                return;
        }
        
        const table = document.getElementById(tableId);
        if (!table) {
            showToast('Network table not found', 'error');
            return;
        }
        
        const checkboxes = table.querySelectorAll('.order-checkbox:checked');
        const ids = Array.from(checkboxes).map(cb => cb.value);
        
        console.log('Export - Selected IDs for', networkType, ':', ids);
        
        if (ids.length === 0) { 
            showToast(`Select at least one order from ${networkType.toUpperCase()} tab to export`, 'error'); 
            return; 
        }
        
        // Show loading state
        const button = buttonElement || (event && event.target) || document.querySelector(`button[onclick*="exportSelectedAgentOrders('${networkType}')"]`);
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Exporting...';
        button.disabled = true;
        
        // Make AJAX request to export endpoint
        fetch('pages/export_orders_csv.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                order_ids: ids,
                source: 'agent_orders',
                network_type: networkType
            })
        })
        .then(response => {
            if (response.ok) {
                // Get filename from Content-Disposition header
                const contentDisposition = response.headers.get('Content-Disposition');
                let filename = 'agent_orders_export.xlsx';
                if (contentDisposition) {
                    const filenameMatch = contentDisposition.match(/filename="(.+)"/);
                    if (filenameMatch) {
                        filename = filenameMatch[1];
                    }
                }
                
                // Create download link
                return response.blob().then(blob => {
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                    
                    showToast(`Successfully exported ${ids.length} ${networkType.toUpperCase()} order(s)`, 'success');
                });
            } else {
                return response.json().then(data => {
                    showToast(data.message || 'Export failed', 'error');
                });
            }
        })
        .catch(error => {
            console.error('Export error:', error);
            showToast('Export failed. Please try again.', 'error');
        })
        .finally(() => {
            // Restore button state
            if (button) {
                button.innerHTML = originalText;
                button.disabled = false;
            }
        });
    }
    function exportSelected() {
        const ids = getSelectedOrderIds();
        if (ids.length === 0) { 
            showToast('Select at least one order to export', 'error'); 
            return; 
        }
        
        // Show loading state
        const button = event.target;
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Exporting...';
        button.disabled = true;
        
        // Make AJAX request to export endpoint
        fetch('pages/export_orders_csv.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                order_ids: ids,
                source: 'agent_orders'
            })
        })
        .then(response => {
            if (response.ok) {
                // Get filename from Content-Disposition header
                const contentDisposition = response.headers.get('Content-Disposition');
                let filename = 'orders_export.xlsx';
                if (contentDisposition) {
                    const filenameMatch = contentDisposition.match(/filename="(.+)"/);
                    if (filenameMatch) {
                        filename = filenameMatch[1];
                    }
                }
                
                // Create download link
                return response.blob().then(blob => {
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                    
                    showToast(`Successfully exported ${ids.length} ${networkType.toUpperCase()} order(s)`, 'success');
                });
            } else {
                return response.json().then(data => {
                    showToast(data.message || 'Export failed', 'error');
                });
            }
        })
        .catch(error => {
            console.error('Export error:', error);
            showToast('Export failed. Please try again.', 'error');
        })
        .finally(() => {
            // Restore button state
            button.innerHTML = originalText;
            button.disabled = false;
        });
    }
    function submitBulkUpdate(e) {
        e.preventDefault();
        const ids = getSelectedOrderIds();
        const newStatus = document.getElementById('bulk_new_status').value;
        if (ids.length === 0) { showToast('Select orders to update', 'error'); return false; }
        if (!newStatus) { showToast('Select a new status', 'error'); return false; }
        if (!confirm(`Update ${ids.length} order(s) to ${newStatus}?`)) return false;

        fetch('pages/bulk_update_status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_ids: ids, status: newStatus })
        }).then(r => {
            console.log('Response status:', r.status);
            return r.json();
        }).then(data => {
            console.log('Response data:', data);
            if (data.success) {
                showToast(data.message, 'success');
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(data.message || 'Failed to update', 'error');
            }
        }).catch(error => {
            console.error('Fetch error:', error);
            showToast('Request failed: ' + error.message, 'error');
        });
        return false;
    }
    function submitBulkUpdateByRange(e) {
        e.preventDefault();
        const form = e.target;
        const date_from = form.date_from.value;
        const date_to = form.date_to.value;
        const time_from = form.time_from.value;
        const time_to = form.time_to.value;
        const current_status = form.current_status.value;
        const new_status = form.new_status.value;
        const agent_filter = form.agent_filter.value;
        const network_type = form.network_type.value;
        if (!date_from || !date_to || !new_status) { showToast('Missing required fields', 'error'); return false; }
        const start = date_from + (time_from ? (' ' + time_from) : ' 00:00');
        const end = date_to + (time_to ? (' ' + time_to) : ' 23:59');
        if (!confirm(`Update orders between\n${start} and ${end}\nto ${new_status}?`)) return false;

        fetch('pages/bulk_update_status_by_time.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ start, end, status: new_status, current_status, agent_filter, network_type })
        }).then(r => r.json()).then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(data.message || 'Failed to update by range', 'error');
            }
        }).catch(() => showToast('Request failed', 'error'));
        return false;
    }

    // Network tab functionality
    function switchNetworkTab(tabName, clickedButton = null) {
        console.log('Switching to tab:', tabName);
        
        // Hide all network tab contents
        const allTabs = document.querySelectorAll('.network-tab-content');
        allTabs.forEach(tab => {
            tab.style.display = 'none';
            tab.classList.remove('active');
        });
        
        // Remove active class from all buttons
        const allButtons = document.querySelectorAll('.network-tab-button');
        allButtons.forEach(btn => btn.classList.remove('active'));
        
        // Show selected tab
        const selectedTab = document.getElementById(tabName + '-network-tab');
        if (selectedTab) {
            selectedTab.style.display = 'block';
            selectedTab.classList.add('active');
            console.log('Showing tab:', tabName + '-network-tab');
        } else {
            console.error('Tab not found:', tabName + '-network-tab');
        }
        
        // Add active class to clicked button (only if button was clicked, not programmatically)
        if (clickedButton) {
            clickedButton.classList.add('active');
        } else {
            // Find the corresponding button and activate it
            const button = document.querySelector(`[onclick="switchNetworkTab('${tabName}')"]`);
            if (button) {
                button.classList.add('active');
            }
        }
    }
    
    // Initialize tabs when page loads
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Orders Management page loaded - initializing...');
        // Ensure MTN tab is shown by default
        switchNetworkTab('agent-mtn');
        
        // Initialize DataTables for all network tables with a delay to ensure DOM is ready
        setTimeout(function() {
            console.log('Starting DataTables initialization...');
            initializeDataTables();
        }, 500);
        
        // Additional fallback - force DataTables to show
        setTimeout(function() {
            if ($('#agentMtnOrdersTable').length > 0 && !$.fn.DataTable.isDataTable('#agentMtnOrdersTable')) {
                console.log('Force initializing DataTables...');
                $('#agentMtnOrdersTable').DataTable({
                    pageLength: 25,
                    responsive: true
                });
            }
        }, 2000);
        
        // Fallback initialization in case the first attempt fails
        setTimeout(function() {
            if (!$.fn.DataTable.isDataTable('#agentMtnOrdersTable')) {
                console.log('Fallback initialization triggered...');
                initializeDataTables();
            }
        }, 1000);
    });
    
    // DataTables initialization function
    function initializeDataTables() {
        console.log('Initializing DataTables...');
        
        // Check if jQuery and DataTables are available
        if (typeof $ === 'undefined') {
            console.error('jQuery is not loaded');
            alert('jQuery is not loaded - DataTables cannot initialize');
            return;
        }
        
        if (typeof $.fn.DataTable === 'undefined') {
            console.error('DataTables is not loaded');
            alert('DataTables is not loaded - Please check script includes');
            return;
        }
        
        console.log('jQuery version:', $.fn.jquery);
        console.log('DataTables available:', typeof $.fn.DataTable);
        
        // Custom time formatting function
        function formatDateTime(data, type, row) {
            if (type === 'display' || type === 'type') {
                if (data) {
                    try {
                        // Handle different date formats from database
                        let date;
                        if (data.includes(' ')) {
                            // Format: "2024-01-15 14:30:00"
                            date = new Date(data);
                        } else if (data.includes('-')) {
                            // Format: "2024-01-15"
                            date = new Date(data + 'T00:00:00');
                        } else {
                            // Try parsing as is
                            date = new Date(data);
                        }
                        
                        // Check if date is valid
                        if (isNaN(date.getTime())) {
                            console.warn('Invalid date:', data);
                            return data; // Return original data if parsing fails
                        }
                        
                        return date.toLocaleString('en-US', {
                            year: 'numeric',
                            month: 'short',
                            day: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit',
                            hour12: true
                        });
                    } catch (error) {
                        console.warn('Date formatting error:', error, 'Data:', data);
                        return data; // Return original data if formatting fails
                    }
                }
            }
            return data;
        }
        
        // Initialize DataTables for Agent MTN Orders
        console.log('Initializing MTN table...');
        const mtnTable = $('#agentMtnOrdersTable');
        console.log('MTN table found:', mtnTable.length);
        
        // Check if table is visible
        if (mtnTable.length === 0) {
            console.log('MTN table not found, skipping initialization');
            return;
        }
        
        if ($.fn.DataTable.isDataTable('#agentMtnOrdersTable')) {
            console.log('Destroying existing MTN DataTable...');
            $('#agentMtnOrdersTable').DataTable().destroy();
        }
        try {
            $('#agentMtnOrdersTable').DataTable({
                responsive: true,
                pageLength: 25,
                order: [[7, 'desc']], // Order by Created At column (index 7)
                dom: 'Bfrtip',
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                },
                buttons: [
                    'excel', 'pdf'
                ],
                columnDefs: [
                    {
                        targets: [0], // checkbox column - make it non-sortable
                        orderable: false,
                        searchable: false
                    }
                    // Temporarily disable date formatting to see raw data
                    // {
                    //     targets: [7], // created_at column
                    //     render: formatDateTime
                    // }
                ],
                drawCallback: function() {
                    // Re-initialize checkbox functionality after DataTables redraw
                    initializeCheckboxes();
                }
            });
            console.log('MTN DataTable initialized successfully');
            
            // Add visual indicator that DataTables is working
            $('#agentMtnOrdersTable').closest('.table-container').prepend('<div class="bg-green-100 text-green-800 p-2 mb-2 rounded">✓ DataTables Active - 25 rows per page</div>');
        } catch (error) {
            console.error('Error initializing MTN DataTable:', error);
            $('#agentMtnOrdersTable').closest('.table-container').prepend('<div class="bg-red-100 text-red-800 p-2 mb-2 rounded">✗ DataTables Failed: ' + error.message + '</div>');
        }
        
        // Initialize DataTables for Agent Telecel Orders
        console.log('Initializing Telecel table...');
        const telecelTable = $('#agentTelecelOrdersTable');
        console.log('Telecel table found:', telecelTable.length);
        
        if (telecelTable.length === 0) {
            console.log('Telecel table not found, skipping initialization');
            return;
        }
        
        if ($.fn.DataTable.isDataTable('#agentTelecelOrdersTable')) {
            console.log('Destroying existing Telecel DataTable...');
            $('#agentTelecelOrdersTable').DataTable().destroy();
        }
        try {
            $('#agentTelecelOrdersTable').DataTable({
            responsive: true,
            pageLength: 25,
            order: [[7, 'desc']], // Order by Created At column (index 7)
            dom: 'Bfrtip',
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            },
            buttons: [
                'excel', 'pdf'
            ],
            columnDefs: [
                {
                    targets: [0], // checkbox column - make it non-sortable
                    orderable: false,
                    searchable: false
                }
                // Temporarily disable date formatting to see raw data
                // {
                //     targets: [7], // created_at column
                //     render: formatDateTime
                // }
            ],
            drawCallback: function() {
                // Re-initialize checkbox functionality after DataTables redraw
                initializeCheckboxes();
            }
        });
        console.log('Telecel DataTable initialized successfully');
        
        // Add visual indicator that DataTables is working
        $('#agentTelecelOrdersTable').closest('.table-container').prepend('<div class="bg-green-100 text-green-800 p-2 mb-2 rounded">✓ DataTables Active - 25 rows per page</div>');
        } catch (error) {
            console.error('Error initializing Telecel DataTable:', error);
            $('#agentTelecelOrdersTable').closest('.table-container').prepend('<div class="bg-red-100 text-red-800 p-2 mb-2 rounded">✗ DataTables Failed: ' + error.message + '</div>');
        }
        
        // Initialize DataTables for Agent AirtelTigo Orders
        console.log('Initializing AirtelTigo table...');
        const airtelTigoTable = $('#agentAirtelTigoOrdersTable');
        console.log('AirtelTigo table found:', airtelTigoTable.length);
        
        if (airtelTigoTable.length === 0) {
            console.log('AirtelTigo table not found, skipping initialization');
            return;
        }
        
        if ($.fn.DataTable.isDataTable('#agentAirtelTigoOrdersTable')) {
            console.log('Destroying existing AirtelTigo DataTable...');
            $('#agentAirtelTigoOrdersTable').DataTable().destroy();
        }
        try {
            $('#agentAirtelTigoOrdersTable').DataTable({
            responsive: true,
            pageLength: 25,
            order: [[7, 'desc']], // Order by Created At column (index 7)
            dom: 'Bfrtip',
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            },
            buttons: [
                'excel', 'pdf'
            ],
            columnDefs: [
                {
                    targets: [0], // checkbox column - make it non-sortable
                    orderable: false,
                    searchable: false
                }
                // Temporarily disable date formatting to see raw data
                // {
                //     targets: [7], // created_at column
                //     render: formatDateTime
                // }
            ],
            drawCallback: function() {
                // Re-initialize checkbox functionality after DataTables redraw
                initializeCheckboxes();
            }
        });
        console.log('AirtelTigo DataTable initialized successfully');
        
        // Add visual indicator that DataTables is working
        $('#agentAirtelTigoOrdersTable').closest('.table-container').prepend('<div class="bg-green-100 text-green-800 p-2 mb-2 rounded">✓ DataTables Active - 25 rows per page</div>');
        } catch (error) {
            console.error('Error initializing AirtelTigo DataTable:', error);
            $('#agentAirtelTigoOrdersTable').closest('.table-container').prepend('<div class="bg-red-100 text-red-800 p-2 mb-2 rounded">✗ DataTables Failed: ' + error.message + '</div>');
        }
        
        // Initialize DataTables for Agent Big-Time Orders
        console.log('Initializing Big-Time table...');
        const bigTimeTable = $('#agentBigTimeOrdersTable');
        console.log('Big-Time table found:', bigTimeTable.length);
        
        if (bigTimeTable.length === 0) {
            console.log('Big-Time table not found, skipping initialization');
        } else {
            if ($.fn.DataTable.isDataTable('#agentBigTimeOrdersTable')) {
                console.log('Destroying existing Big-Time DataTable...');
                $('#agentBigTimeOrdersTable').DataTable().destroy();
            }
            try {
                $('#agentBigTimeOrdersTable').DataTable({
                    responsive: true,
                    pageLength: 25,
                    order: [[7, 'desc']], // Order by Created At column (index 7)
                    dom: 'Bfrtip',
                    language: {
                        search: "Search:",
                        lengthMenu: "Show _MENU_ entries",
                        info: "Showing _START_ to _END_ of _TOTAL_ entries",
                        paginate: {
                            first: "First",
                            last: "Last",
                            next: "Next",
                            previous: "Previous"
                        }
                    },
                    buttons: [
                        'excel', 'pdf'
                    ],
                    columnDefs: [
                        {
                            targets: [0], // checkbox column - make it non-sortable
                            orderable: false,
                            searchable: false
                        }
                    ],
                    drawCallback: function() {
                        // Re-initialize checkbox functionality after DataTables redraw
                        initializeCheckboxes();
                    }
                });
                console.log('Big-Time DataTable initialized successfully');
                
                // Add visual indicator that DataTables is working
                $('#agentBigTimeOrdersTable').closest('.table-container').prepend('<div class="bg-green-100 text-green-800 p-2 mb-2 rounded">✓ DataTables Active - 25 rows per page</div>');
            } catch (error) {
                console.error('Error initializing Big-Time DataTable:', error);
                $('#agentBigTimeOrdersTable').closest('.table-container').prepend('<div class="bg-red-100 text-red-800 p-2 mb-2 rounded">✗ DataTables Failed: ' + error.message + '</div>');
            }
        }
    }
    
    // Function to initialize checkbox functionality
    function initializeCheckboxes() {
        // Re-bind checkbox events after DataTables redraw
        $('.order-checkbox').off('change').on('change', function() {
            // Handle individual checkbox change
        });
        
        // Re-bind select all checkboxes
        $('#selectAllAgentMtn').off('change').on('change', function() {
            const isChecked = this.checked;
            $('#agentMtnOrdersTable tbody tr').each(function() {
                $(this).find('.order-checkbox').prop('checked', isChecked);
            });
        });
        
        $('#selectAllAgentTelecel').off('change').on('change', function() {
            const isChecked = this.checked;
            $('#agentTelecelOrdersTable tbody tr').each(function() {
                $(this).find('.order-checkbox').prop('checked', isChecked);
            });
        });
        
        $('#selectAllAgentAirtelTigo').off('change').on('change', function() {
            const isChecked = this.checked;
            $('#agentAirtelTigoOrdersTable tbody tr').each(function() {
                $(this).find('.order-checkbox').prop('checked', isChecked);
            });
        });
        
        $('#selectAllAgentBigTime').off('change').on('change', function() {
            const isChecked = this.checked;
            $('#agentBigTimeOrdersTable tbody tr').each(function() {
                $(this).find('.order-checkbox').prop('checked', isChecked);
            });
        });
    }
    </script>