<?php
// Unified Subscription Orders Management Page
// Combines subscription_management.php and subscription_orders_history.php
// Note: Header is included by admin/index.php

$success_message = '';
$error_message = '';

// Handle Send Credentials form submission
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'send_credentials') {
    $order_id = intval($_POST['order_id']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $email = trim($_POST['email']);
    $additional_info = trim($_POST['additional_info']);
    $admin_notes = trim($_POST['admin_notes']);
    
    if (!empty($username) || !empty($password) || !empty($email)) {
        $credentials_json = json_encode([
            'username' => $username,
            'password' => $password,
            'email' => $email,
            'additional_info' => $additional_info
        ]);
        
        $stmt = $conn->prepare("UPDATE subscription_orders SET credentials_delivered = ?, admin_notes = ?, status = 'completed', delivery_status = 'sent', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssi", $credentials_json, $admin_notes, $order_id);
        
        if ($stmt->execute()) {
            // Mark credential as used if provided
            if (!empty($_POST['credential_id'])) {
                $credential_id = intval($_POST['credential_id']);
                $cred_stmt = $conn->prepare("UPDATE subscription_credentials SET is_used = 1, order_id = ?, used_at = NOW() WHERE id = ?");
                $cred_stmt->bind_param("ii", $order_id, $credential_id);
                $cred_stmt->execute();
                $cred_stmt->close();
            }
            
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

// Get current view (default: pending)
$current_view = $_GET['view'] ?? 'pending';

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$service_filter = $_GET['service'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build WHERE clause based on view and filters
$where_conditions = [];
$params = [];
$param_types = '';

if ($current_view === 'pending') {
    // Pending view: show only paid and processing orders
    $where_conditions[] = "so.status IN ('paid', 'processing')";
} else {
    // All view: apply status filter if set
    if ($status_filter !== 'all') {
        $where_conditions[] = "so.status = ?";
        $params[] = $status_filter;
        $param_types .= 's';
    }
}

if ($service_filter !== 'all') {
    $where_conditions[] = "s.service_name = ?";
    $params[] = $service_filter;
    $param_types .= 's';
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(so.created_at) >= ?";
    $params[] = $date_from;
    $param_types .= 's';
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(so.created_at) <= ?";
    $params[] = $date_to;
    $param_types .= 's';
}

if (!empty($search)) {
    $where_conditions[] = "(so.order_reference LIKE ? OR so.customer_name LIKE ? OR so.customer_phone LIKE ? OR so.customer_email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'ssss';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Pagination settings
$records_per_page = ($current_view === 'pending') ? 50 : 25;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $records_per_page;

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total 
                FROM subscription_orders so 
                LEFT JOIN services s ON so.service_id = s.id 
                LEFT JOIN service_packages sp ON so.package_id = sp.id 
                $where_clause";
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($param_types, ...$params);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_records / $records_per_page);

// Get orders with pagination
$orders_query = "SELECT so.*, s.service_name, s.service_icon, s.service_color, 
                        sp.package_name, sp.duration, sp.requirements
                 FROM subscription_orders so 
                 LEFT JOIN services s ON so.service_id = s.id 
                 LEFT JOIN service_packages sp ON so.package_id = sp.id 
                 $where_clause 
                 ORDER BY so.created_at DESC 
                 LIMIT ? OFFSET ?";
$orders_stmt = $conn->prepare($orders_query);

if (!empty($params)) {
    $all_params = array_merge($params, [$records_per_page, $offset]);
    $all_param_types = $param_types . 'ii';
    $orders_stmt->bind_param($all_param_types, ...$all_params);
} else {
    $orders_stmt->bind_param('ii', $records_per_page, $offset);
}

$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
$orders_stmt->close();

// Get comprehensive statistics (no filters, for entire dataset)
$stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_orders,
    SUM(amount) as total_revenue,
    AVG(amount) as average_order_value
    FROM subscription_orders";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get available credentials with grouped counts
$credentials_summary_query = "
    SELECT s.service_name, sp.package_name, s.service_icon, s.service_color,
           COUNT(*) as available_count,
           sc.service_id, sc.package_id
    FROM subscription_credentials sc
    JOIN services s ON sc.service_id = s.id
    JOIN service_packages sp ON sc.package_id = sp.id
    WHERE sc.is_used = 0
    GROUP BY sc.service_id, sc.package_id, s.service_name, sp.package_name, s.service_icon, s.service_color
    ORDER BY s.service_name, sp.package_name
";
$credentials_summary = mysqli_query($conn, $credentials_summary_query);
if (!$credentials_summary) {
    error_log("Credentials summary query failed: " . mysqli_error($conn));
    $credentials_summary = false; // Ensure it's a boolean false for checking later
}

// Get total available credentials count
$total_creds_query = "SELECT COUNT(*) as total FROM subscription_credentials WHERE is_used = 0";
$total_creds_result = mysqli_query($conn, $total_creds_query);
if ($total_creds_result) {
    $total_credentials = mysqli_fetch_assoc($total_creds_result)['total'] ?? 0;
} else {
    error_log("Total credentials query failed: " . mysqli_error($conn));
    $total_credentials = 0;
}

// Get available services for filter
$services_query = "SELECT DISTINCT s.service_name 
                   FROM subscription_orders so 
                   LEFT JOIN services s ON so.service_id = s.id 
                   WHERE s.service_name IS NOT NULL 
                   ORDER BY s.service_name";
$services_result = mysqli_query($conn, $services_query);
?>

<style>
    label { color: #ffffff !important; }
</style>

<div class="max-w-7xl mx-auto p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">Subscription Orders Management</h1>
        <p class="text-gray-400">Manage subscription orders, send credentials, and view complete history</p>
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
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8">
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-4">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-indigo-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-shopping-cart text-indigo-400"></i>
                </div>
                <div>
                    <div class="text-xl font-bold text-white"><?= number_format($stats['total_orders'] ?? 0) ?></div>
                    <div class="text-gray-400 text-xs">Total Orders</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-4">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-check-circle text-green-400"></i>
                </div>
                <div>
                    <div class="text-xl font-bold text-white"><?= number_format($stats['completed_orders'] ?? 0) ?></div>
                    <div class="text-gray-400 text-xs">Completed</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-4">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-clock text-blue-400"></i>
                </div>
                <div>
                    <div class="text-xl font-bold text-white"><?= number_format($stats['paid_orders'] ?? 0) ?></div>
                    <div class="text-gray-400 text-xs">Paid Orders</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-4">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-orange-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-spinner text-orange-400"></i>
                </div>
                <div>
                    <div class="text-xl font-bold text-white"><?= number_format($stats['processing_orders'] ?? 0) ?></div>
                    <div class="text-gray-400 text-xs">Processing</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-4">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-purple-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-money-bill-wave text-purple-400"></i>
                </div>
                <div>
                    <div class="text-xl font-bold text-white">GHC <?= number_format($stats['total_revenue'] ?? 0, 2) ?></div>
                    <div class="text-gray-400 text-xs">Total Revenue</div>
                </div>
            </div>
        </div>
    </div>

    <!-- View Tabs -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl mb-8">
        <div class="flex border-b border-white/10">
            <a href="?page=subscription_orders_unified&view=pending" 
               class="flex-1 px-6 py-4 text-center font-semibold transition-colors <?= $current_view === 'pending' ? 'text-white bg-white/5 border-b-2 border-blue-500' : 'text-gray-400 hover:text-white hover:bg-white/5' ?>">
                <i class="fas fa-clipboard-list mr-2"></i>Pending Orders <?= ($stats['paid_orders'] + $stats['processing_orders']) > 0 ? '<span class="ml-2 px-2 py-1 bg-red-500 text-white text-xs rounded-full">' . ($stats['paid_orders'] + $stats['processing_orders']) . '</span>' : '' ?>
            </a>
            <a href="?page=subscription_orders_unified&view=all" 
               class="flex-1 px-6 py-4 text-center font-semibold transition-colors <?= $current_view === 'all' ? 'text-white bg-white/5 border-b-2 border-blue-500' : 'text-gray-400 hover:text-white hover:bg-white/5' ?>">
                <i class="fas fa-history mr-2"></i>All Orders History
            </a>
        </div>

        <!-- Filters (show only in "All" view) -->
        <?php if ($current_view === 'all'): ?>
        <div class="p-6">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <input type="hidden" name="page" value="subscription_orders_unified">
                <input type="hidden" name="view" value="all">
                
                <div>
                    <label class="block text-white font-medium mb-2">Status</label>
                    <select name="status" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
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
                    <label class="block text-white font-medium mb-2">Service</label>
                    <select name="service" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="all" <?= $service_filter === 'all' ? 'selected' : '' ?>>All Services</option>
                        <?php while ($service = mysqli_fetch_assoc($services_result)): ?>
                            <option value="<?= htmlspecialchars($service['service_name']) ?>" <?= $service_filter === $service['service_name'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($service['service_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-white font-medium mb-2">Date From</label>
                    <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>" 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                
                <div>
                    <label class="block text-white font-medium mb-2">Date To</label>
                    <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>" 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                
                <div>
                    <label class="block text-white font-medium mb-2">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Order ref, name, phone..." 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                
                <div class="md:col-span-5 flex gap-4">
                    <button type="submit" class="bg-indigo-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-indigo-700 transition-colors">
                        <i class="fas fa-search mr-2"></i>Apply Filters
                    </button>
                    <a href="?page=subscription_orders_unified&view=all" class="bg-gray-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-gray-700 transition-colors">
                        <i class="fas fa-times mr-2"></i>Clear Filters
                    </a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <!-- Available Credentials Inventory (show only in Pending view) -->
    <?php if ($current_view === 'pending' && $total_credentials > 0): ?>
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl mb-8 overflow-hidden">
        <button onclick="toggleCredentialsInventory()" class="w-full p-6 flex items-center justify-between hover:bg-white/5 transition-colors">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-key text-blue-400"></i>
                </div>
                <div class="text-left">
                    <h3 class="text-xl font-semibold text-white">Available Credentials Inventory</h3>
                    <p class="text-gray-400 text-sm"><?= $total_credentials ?> unused credentials ready to assign</p>
                </div>
            </div>
            <i id="credentialsToggleIcon" class="fas fa-chevron-down text-white text-xl transition-transform"></i>
        </button>
        
        <div id="credentialsInventory" class="hidden p-6 pt-0">
            <?php if ($credentials_summary && mysqli_num_rows($credentials_summary) > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php while ($cred = mysqli_fetch_assoc($credentials_summary)): ?>
                        <div class="bg-white/5 border border-white/10 rounded-xl p-4 hover:bg-white/10 transition-all">
                            <div class="flex items-center mb-3">
                                <?php if (!empty($cred['service_icon'])): ?>
                                <div class="w-10 h-10 rounded-lg flex items-center justify-center mr-3" style="background: <?= $cred['service_color'] ?? '#3b82f6' ?>;">
                                    <i class="<?= $cred['service_icon'] ?> text-white"></i>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <div class="text-white font-semibold"><?= htmlspecialchars($cred['service_name']) ?></div>
                                    <div class="text-gray-400 text-sm"><?= htmlspecialchars($cred['package_name']) ?></div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-400 text-sm">Available:</span>
                                <span class="px-3 py-1 bg-green-500/20 text-green-400 rounded-full text-sm font-semibold">
                                    <?= $cred['available_count'] ?> <?= $cred['available_count'] == 1 ? 'credential' : 'credentials' ?>
                                </span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
                
                <div class="mt-4 p-4 bg-blue-500/10 border border-blue-500/30 rounded-lg">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-400 mt-1 mr-3"></i>
                        <div class="text-sm text-blue-300">
                            <strong>Tip:</strong> When sending credentials to a customer, matching credentials will be automatically marked as used. If no matching credentials are available, you can still enter credentials manually.
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-8 text-gray-400">
                    <i class="fas fa-inbox text-4xl mb-3 opacity-50"></i>
                    <p>No credentials available in inventory</p>
                    <p class="text-sm mt-2">Add credentials to the inventory to enable quick assignment</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php elseif ($current_view === 'pending'): ?>
    <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-xl p-4 mb-8">
        <div class="flex items-start">
            <i class="fas fa-exclamation-triangle text-yellow-400 mt-1 mr-3"></i>
            <div class="text-sm text-yellow-300">
                <strong>No Credentials in Inventory:</strong> You'll need to manually enter credentials for each order. Consider adding credentials to the inventory for faster processing.
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Orders Table -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-semibold text-white">
                <?= $current_view === 'pending' ? 'Orders Needing Action' : 'Complete Order History' ?>
            </h3>
            <div class="text-gray-400 text-sm">
                Showing <?= $offset + 1 ?>-<?= min($offset + $records_per_page, $total_records) ?> of <?= number_format($total_records) ?> orders
            </div>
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
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = $orders_result->fetch_assoc()): ?>
                        <tr class="border-b border-white/5 hover:bg-white/5">
                            <td class="py-3 px-4 text-white font-mono text-sm"><?= htmlspecialchars($order['order_reference']) ?></td>
                            <td class="py-3 px-4">
                                <div class="text-white font-medium"><?= htmlspecialchars($order['customer_name']) ?></div>
                                <div class="text-gray-400 text-xs"><?= htmlspecialchars($order['customer_phone']) ?></div>
                                <?php if (!empty($order['customer_email'])): ?>
                                    <div class="text-gray-400 text-xs"><?= htmlspecialchars($order['customer_email']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center">
                                    <?php if (!empty($order['service_icon'])): ?>
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-2" style="background: <?= $order['service_color'] ?? '#3b82f6' ?>;">
                                        <i class="<?= $order['service_icon'] ?> text-white text-sm"></i>
                                    </div>
                                    <?php endif; ?>
                                    <span class="text-white text-sm"><?= htmlspecialchars($order['service_name']) ?></span>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-white text-sm"><?= htmlspecialchars($order['package_name']) ?></td>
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
                                        <button onclick="openSendCredentialsModal(<?= $order['id'] ?>, '<?= htmlspecialchars($order['order_reference']) ?>', '<?= htmlspecialchars($order['service_name']) ?>', '<?= htmlspecialchars($order['package_name']) ?>', '<?= htmlspecialchars($order['customer_name']) ?>', '<?= htmlspecialchars($order['customer_phone']) ?>', '<?= htmlspecialchars($order['customer_email']) ?>', '<?= $order['delivery_method'] ?>')" 
                                                class="px-3 py-1 bg-green-500/20 text-green-400 hover:bg-green-500/30 rounded-lg font-medium transition-colors text-sm">
                                            <i class="fas fa-paper-plane mr-1"></i>Send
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
                       class="px-4 py-2 rounded-lg transition-colors <?= $i === $current_page ? 'bg-indigo-600 text-white' : 'bg-white/10 text-white hover:bg-white/20' ?>">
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

<!-- Send Credentials Modal -->
<div id="sendCredentialsModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-slate-900 border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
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
                        <div id="modalContact" class="text-gray-300 text-sm"></div>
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
                    <input type="text" id="username" name="username" 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500"
                           placeholder="Enter username">
                </div>
                
                <div>
                    <label for="password" class="block text-white font-medium mb-2">Password</label>
                    <input type="text" id="password" name="password" 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500"
                           placeholder="Enter password">
                </div>
                
                <div>
                    <label for="email" class="block text-white font-medium mb-2">Email</label>
                    <input type="email" id="email" name="email" 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500"
                           placeholder="Enter email">
                </div>
                
                <div>
                    <label for="additional_info" class="block text-white font-medium mb-2">Additional Information</label>
                    <textarea id="additional_info" name="additional_info" rows="3"
                              class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500"
                              placeholder="Any additional information for the customer..."></textarea>
                </div>
                
                <div>
                    <label for="delivery_method" class="block text-white font-medium mb-2">Delivery Method</label>
                    <select id="delivery_method" name="delivery_method" required
                            class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="sms">SMS Only</option>
                        <option value="email">Email Only</option>
                        <option value="both">Both SMS & Email</option>
                    </select>
                </div>
                
                <div>
                    <label for="admin_notes" class="block text-white font-medium mb-2">Admin Notes (Optional)</label>
                    <textarea id="admin_notes" name="admin_notes" rows="3"
                              class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500"
                              placeholder="Add any notes about this order..."></textarea>
                </div>
                
                <button type="submit" class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white py-3 px-6 rounded-xl font-semibold hover:from-green-600 hover:to-green-700 transition-all">
                    <i class="fas fa-paper-plane mr-2"></i>Send Credentials to Customer
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// View order details
function viewOrderDetails(orderId) {
    fetch(`ajax/get_subscription_order_details.php?id=${orderId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showOrderModal(data.html);
            } else {
                alert('Error loading order details: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading order details');
        });
}

// Show order details modal
function showOrderModal(htmlContent) {
    const modalHTML = `
        <div id="orderModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4" onclick="closeOrderModal(event)">
            <div class="bg-slate-900 border border-white/20 rounded-2xl p-8 max-w-4xl w-full max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-2xl font-bold text-white">Order Details</h3>
                    <button onclick="closeOrderModal()" class="text-gray-400 hover:text-white text-2xl">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="text-white">${htmlContent}</div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    document.body.style.overflow = 'hidden';
}

// Close order modal
function closeOrderModal(event) {
    if (!event || event.target.id === 'orderModal') {
        const modal = document.getElementById('orderModal');
        if (modal) {
            modal.remove();
            document.body.style.overflow = '';
        }
    }
}

// Open send credentials modal
function openSendCredentialsModal(orderId, orderRef, serviceName, packageName, customerName, customerPhone, customerEmail, deliveryMethod) {
    document.getElementById('modalOrderId').value = orderId;
    document.getElementById('modalOrderRef').textContent = 'Send Credentials - ' + orderRef;
    document.getElementById('modalCustomer').textContent = customerName;
    document.getElementById('modalContact').textContent = customerPhone + (customerEmail ? ' / ' + customerEmail : '');
    document.getElementById('modalService').textContent = serviceName;
    document.getElementById('modalPackage').textContent = packageName;
    document.getElementById('delivery_method').value = deliveryMethod || 'both';
    
    document.getElementById('sendCredentialsModal').classList.remove('hidden');
}

// Close send credentials modal
function closeSendCredentialsModal() {
    document.getElementById('sendCredentialsModal').classList.add('hidden');
    document.getElementById('sendCredentialsForm').reset();
}

// Toggle credentials inventory
function toggleCredentialsInventory() {
    const inventory = document.getElementById('credentialsInventory');
    const icon = document.getElementById('credentialsToggleIcon');
    
    if (inventory.classList.contains('hidden')) {
        inventory.classList.remove('hidden');
        icon.style.transform = 'rotate(180deg)';
    } else {
        inventory.classList.add('hidden');
        icon.style.transform = 'rotate(0deg)';
    }
}
</script>

