<?php
// Session is started by admin/index.php when accessed through routing
// Note: This file is included by admin/index.php, so session is already active
require_once '../config.php';
require_once '../app/classes/AdminAuth.php';

$adminAuth = new AdminAuth($conn);

// Check if admin is authenticated
$adminAuth->requireAuth('admin_login.php');

// Get admin info
$admin_id = $_SESSION['admin_id'];
$admin_username = $_SESSION['admin_username'];

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $registration_id = intval($_POST['registration_id']);
        $new_status = $_POST['new_status'];
        $rejection_reason = isset($_POST['rejection_reason']) ? trim($_POST['rejection_reason']) : null;
        
        // Debug logging
        error_log("AFA Status Update - ID: $registration_id, Status: $new_status, Admin: $admin_id");
        error_log("POST data: " . print_r($_POST, true));
        
        if (in_array($new_status, ['approved', 'rejected'])) {
            // Get registration type from form
            $registration_type = isset($_POST['registration_type']) ? $_POST['registration_type'] : '';
            
            if ($registration_type === 'public') {
                // Update public registration
                $stmt = $conn->prepare("UPDATE public_afa_registrations SET status = ?, approved_by = ?, approved_at = NOW(), rejection_reason = ? WHERE id = ?");
                $stmt->bind_param("sisi", $new_status, $admin_id, $rejection_reason, $registration_id);
            } else {
                // Update agent registration (default)
                $stmt = $conn->prepare("UPDATE afa_registrations SET status = ?, approved_by = ?, approved_at = NOW(), rejection_reason = ? WHERE id = ?");
                $stmt->bind_param("sisi", $new_status, $admin_id, $rejection_reason, $registration_id);
            }
            
            if ($stmt->execute()) {
                $success_message = "Status updated successfully! Registration ID: " . $registration_id;
            } else {
                $error_message = "Error updating status: " . $conn->error . " (Registration ID: " . $registration_id . ")";
            }
            $stmt->close();
        } else {
            $error_message = "Invalid status: " . $new_status;
        }
    }
    
    if (isset($_POST['bulk_update'])) {
        $selected_ids = isset($_POST['selected_registrations']) ? $_POST['selected_registrations'] : [];
        $bulk_status = $_POST['bulk_status'];
        
        if (!empty($selected_ids) && in_array($bulk_status, ['approved', 'rejected'])) {
            $updated_count = 0;
            
            // Update agent registrations
            $agent_ids = [];
            $public_ids = [];
            
            // Determine which IDs belong to which table by checking the displayed data
            foreach ($selected_ids as $id) {
                // Find the registration in our displayed data to get the type
                $found_type = 'agent'; // default
                foreach ($registrations as $reg) {
                    if ($reg['id'] == $id) {
                        $found_type = $reg['registration_type'] ?? 'agent';
                        break;
                    }
                }
                
                if ($found_type === 'public') {
                    $public_ids[] = $id;
                } else {
                    $agent_ids[] = $id;
                }
            }
            
            // Update agent registrations
            if (!empty($agent_ids)) {
                $placeholders = str_repeat('?,', count($agent_ids) - 1) . '?';
                $stmt = $conn->prepare("UPDATE afa_registrations SET status = ?, approved_by = ?, approved_at = NOW() WHERE id IN ($placeholders)");
                $types = 'si' . str_repeat('i', count($agent_ids));
                $stmt->bind_param($types, $bulk_status, $admin_id, ...$agent_ids);
                if ($stmt->execute()) {
                    $updated_count += $stmt->affected_rows;
                }
                $stmt->close();
            }
            
            // Update public registrations
            if (!empty($public_ids)) {
                $placeholders = str_repeat('?,', count($public_ids) - 1) . '?';
                $stmt = $conn->prepare("UPDATE public_afa_registrations SET status = ?, approved_by = ?, approved_at = NOW() WHERE id IN ($placeholders)");
                $types = 'si' . str_repeat('i', count($public_ids));
                $stmt->bind_param($types, $bulk_status, $admin_id, ...$public_ids);
                if ($stmt->execute()) {
                    $updated_count += $stmt->affected_rows;
                }
                $stmt->close();
            }
            
            if ($updated_count > 0) {
                $success_message = "Bulk update completed successfully! Updated $updated_count registrations.";
            } else {
                $error_message = "No registrations were updated.";
            }
        }
    }
}

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    $status_filter = isset($_GET['status']) ? $_GET['status'] : '';
    
    $sql = "SELECT ar.id, ar.fullname, ar.phone_number, ar.residence, ar.region, ar.occupation, ar.id_number, ar.id_type, 
                   ar.fee_amount, ar.payment_status, ar.payment_reference, ar.status, ar.created_at, ar.updated_at,
                   ar.approved_by, ar.approved_at, ar.rejection_reason, a.username as agent_username, 
                   au.username as approved_by_username, 'agent' as registration_type
            FROM afa_registrations ar 
            LEFT JOIN agents a ON ar.user_id = a.id 
            LEFT JOIN admin_users au ON ar.approved_by = au.id";
    
    if ($status_filter) {
        $sql .= " WHERE ar.status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
    }
    
    $sql .= " 
            UNION ALL
            
            SELECT par.id, par.fullname, par.phone_number, par.residence, par.region, par.occupation, par.id_number, par.id_type,
                   par.fee_amount, par.payment_status, par.payment_reference, par.status, par.created_at, par.updated_at,
                   par.approved_by, par.approved_at, par.rejection_reason, 'Public Registration' as agent_username, 
                   au.username as approved_by_username, 'public' as registration_type
            FROM public_afa_registrations par 
            LEFT JOIN admin_users au ON par.approved_by = au.id";
    
    if ($status_filter) {
        $sql .= " WHERE par.status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $result = mysqli_query($conn, $sql);
    
    if ($result) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="afa_registrations_' . date('Y-m-d_H-i-s') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // CSV headers
        fputcsv($output, [
            'ID', 'Registration Type', 'Agent Username', 'Full Name', 'Phone Number', 'Residence', 'Region', 'Occupation',
            'ID Number', 'ID Type', 'Fee Amount', 'Payment Status', 'Payment Reference', 'Status',
            'Created At', 'Approved By', 'Approved At', 'Rejection Reason'
        ]);
        
        while ($row = mysqli_fetch_assoc($result)) {
            fputcsv($output, [
                $row['id'],
                $row['registration_type'] ?? 'agent',
                $row['agent_username'] ?? '',
                $row['fullname'] ?? '',
                $row['phone_number'] ?? '',
                $row['residence'] ?? '',
                $row['region'] ?? '',
                $row['occupation'] ?? '',
                $row['id_number'] ?? '',
                $row['id_type'] ?? '',
                $row['fee_amount'] ?? 0,
                $row['payment_status'] ?? '',
                $row['payment_reference'] ?? '',
                $row['status'] ?? '',
                $row['created_at'] ?? '',
                $row['approved_by_username'] ?? '',
                $row['approved_at'] ?? '',
                $row['rejection_reason'] ?? ''
            ]);
        }
        
        fclose($output);
        exit();
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query with filters
$where_conditions = [];
$params = [];
$param_types = '';

if ($status_filter) {
    $where_conditions[] = "ar.status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if ($search_term) {
    $where_conditions[] = "(ar.fullname LIKE ? OR ar.phone_number LIKE ? OR a.username LIKE ?)";
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
    $param_types .= 'sss';
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get AFA registrations from both tables (agent and public)
$sql = "SELECT ar.id, ar.fullname, ar.phone_number, ar.residence, ar.region, ar.occupation, ar.id_number, ar.id_type, 
               ar.fee_amount, ar.payment_status, ar.payment_reference, ar.status, ar.created_at, ar.updated_at,
               ar.approved_by, ar.approved_at, ar.rejection_reason, a.username as agent_username, 
               au.username as approved_by_username, 'agent' as registration_type
        FROM afa_registrations ar 
        LEFT JOIN agents a ON ar.user_id = a.id 
        LEFT JOIN admin_users au ON ar.approved_by = au.id 
        $where_clause 
        
        UNION ALL
        
        SELECT par.id, par.fullname, par.phone_number, par.residence, par.region, par.occupation, par.id_number, par.id_type,
               par.fee_amount, par.payment_status, par.payment_reference, par.status, par.created_at, par.updated_at,
               par.approved_by, par.approved_at, par.rejection_reason, 'Public Registration' as agent_username, 
               au.username as approved_by_username, 'public' as registration_type
        FROM public_afa_registrations par 
        LEFT JOIN admin_users au ON par.approved_by = au.id 
        $where_clause 
        
        ORDER BY created_at DESC";

$registrations = [];
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = mysqli_query($conn, $sql);
}

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $registrations[] = $row;
    }
}

// Get statistics from both tables
$stats = [];

// Total registrations
$total_agent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM afa_registrations"))['total'];
$total_public = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM public_afa_registrations"))['total'];
$stats['total'] = $total_agent + $total_public;

// Pending status
$pending_agent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM afa_registrations WHERE status = 'pending'"))['total'];
$pending_public = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM public_afa_registrations WHERE status = 'pending'"))['total'];
$stats['pending'] = $pending_agent + $pending_public;

// Approved status
$approved_agent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM afa_registrations WHERE status = 'approved'"))['total'];
$approved_public = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM public_afa_registrations WHERE status = 'approved'"))['total'];
$stats['approved'] = $approved_agent + $approved_public;

// Rejected status
$rejected_agent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM afa_registrations WHERE status = 'rejected'"))['total'];
$rejected_public = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM public_afa_registrations WHERE status = 'rejected'"))['total'];
$stats['rejected'] = $rejected_agent + $rejected_public;

// Payment status
$pending_payment_agent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM afa_registrations WHERE payment_status = 'pending'"))['total'];
$pending_payment_public = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM public_afa_registrations WHERE payment_status = 'pending'"))['total'];
$stats['pending_payment'] = $pending_payment_agent + $pending_payment_public;

$paid_agent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM afa_registrations WHERE payment_status = 'paid'"))['total'];
$paid_public = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM public_afa_registrations WHERE payment_status = 'paid'"))['total'];
$stats['paid'] = $paid_agent + $paid_public;

$failed_payment_agent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM afa_registrations WHERE payment_status = 'failed'"))['total'];
$failed_payment_public = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM public_afa_registrations WHERE payment_status = 'failed'"))['total'];
$stats['failed_payment'] = $failed_payment_agent + $failed_payment_public;

// Total revenue
$revenue_agent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(fee_amount) as total FROM afa_registrations WHERE payment_status = 'paid'"))['total'] ?? 0;
$revenue_public = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(fee_amount) as total FROM public_afa_registrations WHERE payment_status = 'paid'"))['total'] ?? 0;
$stats['total_revenue'] = $revenue_agent + $revenue_public;

// Set page variables for header
// Note: Header is included by admin/index.php, so we don't include it here
$page_title = 'AFA Management';
$page_description = 'Manage AFA registrations';
$include_datatables = true;

// Include header
// include 'includes/header.php'; // Commented out - header is included by admin/index.php
?>

<div class="max-w-7xl mx-auto">
    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-slate-800 rounded-lg shadow p-6 border border-slate-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-600 text-blue-100">
                    <i class="fas fa-list-alt text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-slate-300">Total Registrations</p>
                    <p class="text-2xl font-semibold text-white"><?php echo $stats['total']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-slate-800 rounded-lg shadow p-6 border border-slate-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-600 text-yellow-100">
                    <i class="fas fa-credit-card text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-slate-300">Pending Payment</p>
                    <p class="text-2xl font-semibold text-white"><?php echo $stats['pending_payment']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-slate-800 rounded-lg shadow p-6 border border-slate-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-600 text-green-100">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-slate-300">Paid</p>
                    <p class="text-2xl font-semibold text-white"><?php echo $stats['paid']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-slate-800 rounded-lg shadow p-6 border border-slate-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-600 text-purple-100">
                    <i class="fas fa-money-bill-wave text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-slate-300">Total Revenue</p>
                    <p class="text-2xl font-semibold text-white">¢<?php echo number_format($stats['total_revenue'], 2); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Status Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-slate-800 rounded-lg shadow p-6 border border-slate-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-600 text-yellow-100">
                    <i class="fas fa-clock text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-slate-300">Pending Approval</p>
                    <p class="text-2xl font-semibold text-white"><?php echo $stats['pending']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-slate-800 rounded-lg shadow p-6 border border-slate-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-600 text-green-100">
                    <i class="fas fa-check text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-slate-300">Approved</p>
                    <p class="text-2xl font-semibold text-white"><?php echo $stats['approved']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-slate-800 rounded-lg shadow p-6 border border-slate-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-600 text-red-100">
                    <i class="fas fa-times text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-slate-300">Rejected</p>
                    <p class="text-2xl font-semibold text-white"><?php echo $stats['rejected']; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Messages -->
    <?php if (isset($success_message)): ?>
        <div class="bg-green-900/30 border border-green-500 text-green-300 px-4 py-3 rounded mb-6">
            <i class="fas fa-check-circle mr-2"></i><?php echo $success_message; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="bg-red-900/30 border border-red-500 text-red-300 px-4 py-3 rounded mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <!-- Filters and Actions -->
    <div class="bg-slate-800 rounded-lg shadow p-6 mb-6 border border-slate-700">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Filters -->
            <div>
                <h3 class="text-lg font-semibold text-white mb-4">Filters</h3>
                <form method="GET" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Status</label>
                            <select name="status" class="w-full p-2 bg-slate-700 border border-slate-600 text-white rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">All Statuses</option>
                                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Search</label>
                            <input type="text" name="search" placeholder="Search by name, phone, or agent" 
                                   value="<?php echo htmlspecialchars($search_term); ?>"
                                   class="w-full p-2 bg-slate-700 border border-slate-600 text-white rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-gray-400">
                        </div>
                    </div>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition-colors">
                        <i class="fas fa-search mr-2"></i>Apply Filters
                    </button>
                </form>
            </div>

            <!-- Actions -->
            <div>
                <h3 class="text-lg font-semibold text-white mb-4">Actions</h3>
                <div class="space-y-4">
                    <!-- Export CSV -->
                    <div>
                        <a href="?export=csv<?php echo $status_filter ? '&status=' . urlencode($status_filter) : ''; ?>" 
                           class="inline-flex items-center bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md transition-colors">
                            <i class="fas fa-download mr-2"></i>Export CSV
                        </a>
                    </div>
                    
                    <!-- Bulk Actions -->
                    <form method="POST" id="bulkForm" onsubmit="return confirmBulkAction()">
                        <div class="flex space-x-3">
                            <select name="bulk_status" required class="flex-1 p-2 bg-slate-700 border border-slate-600 text-white rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select Action</option>
                                <option value="approved">Approve Selected</option>
                                <option value="rejected">Reject Selected</option>
                            </select>
                            <button type="submit" name="bulk_update" class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-md transition-colors">
                                <i class="fas fa-check-double mr-2"></i>Bulk Update
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Registrations Table -->
    <div class="bg-slate-800 rounded-lg shadow overflow-hidden border border-slate-700">
        <div class="px-6 py-4 border-b border-slate-700">
            <h3 class="text-lg font-semibold text-white">AFA Registrations</h3>
        </div>
        
        <?php if (empty($registrations)): ?>
            <div class="text-center py-12">
                <i class="fas fa-inbox text-4xl text-gray-400 mb-4"></i>
                <p class="text-gray-500">No registrations found</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Agent</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Full Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Phone</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Residence</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Region</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Occupation</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Fee</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Payment</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">ID Info</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Created</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-slate-800 divide-y divide-slate-700">
                        <?php foreach ($registrations as $reg): ?>
                            <tr class="hover:bg-slate-700">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <input type="checkbox" name="selected_registrations[]" value="<?php echo $reg['id']; ?>" class="registration-checkbox">
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white"><?php echo $reg['id']; ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?php echo ($reg['registration_type'] ?? 'agent') === 'public' ? 'bg-blue-600 text-blue-100' : 'bg-green-600 text-green-100'; ?>">
                                        <?php echo ($reg['registration_type'] ?? 'agent') === 'public' ? 'Public' : 'Agent'; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white"><?php echo htmlspecialchars($reg['agent_username'] ?? ''); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white"><?php echo htmlspecialchars($reg['fullname'] ?? ''); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white"><?php echo htmlspecialchars($reg['phone_number'] ?? ''); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white"><?php echo htmlspecialchars($reg['residence'] ?? ''); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white"><?php echo htmlspecialchars($reg['region'] ?? ''); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white"><?php echo htmlspecialchars($reg['occupation'] ?? ''); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white">
                                    ¢<?php echo number_format($reg['fee_amount'] ?? 0, 2); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?php 
                                        switch($reg['payment_status']) {
                                            case 'pending': echo 'bg-yellow-600 text-yellow-100'; break;
                                            case 'paid': echo 'bg-green-600 text-green-100'; break;
                                            case 'failed': echo 'bg-red-600 text-red-100'; break;
                                        }
                                        ?>">
                                        <?php echo ucfirst($reg['payment_status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white">
                                    <?php echo htmlspecialchars(($reg['id_type'] ?? '') . ' - ' . ($reg['id_number'] ?? '')); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?php 
                                        switch($reg['status']) {
                                            case 'pending': echo 'bg-yellow-600 text-yellow-100'; break;
                                            case 'approved': echo 'bg-green-600 text-green-100'; break;
                                            case 'rejected': echo 'bg-red-600 text-red-100'; break;
                                        }
                                        ?>">
                                        <?php echo ucfirst($reg['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white">
                                    <?php echo date('M j, Y g:i A', strtotime($reg['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <?php if ($reg['status'] == 'pending'): ?>
                                        <button onclick="openStatusModal(<?php echo $reg['id']; ?>, 'approved', '<?php echo $reg['registration_type']; ?>')" 
                                                class="text-green-400 hover:text-green-300 mr-2">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button onclick="openStatusModal(<?php echo $reg['id']; ?>, 'rejected', '<?php echo $reg['registration_type']; ?>')" 
                                                class="text-red-400 hover:text-red-300">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-slate-400">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Status Update Modal -->
<div id="statusModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-slate-800 rounded-lg shadow-xl max-w-md w-full border border-slate-700">
            <div class="px-6 py-4 border-b border-slate-700">
                <h3 class="text-lg font-semibold text-white">Update Status</h3>
            </div>
            <form method="POST" id="statusForm" onsubmit="console.log('Form submitting with data:', new FormData(this))">
                <div class="px-6 py-4">
                    <input type="hidden" name="registration_id" id="modal_registration_id">
                    <input type="hidden" name="new_status" id="modal_new_status">
                    <input type="hidden" name="registration_type" id="modal_registration_type">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-300 mb-2">New Status</label>
                        <p id="modal_status_display" class="text-lg font-semibold"></p>
                    </div>
                    
                    <div id="rejection_reason_div" class="mb-4 hidden">
                        <label for="rejection_reason" class="block text-sm font-medium text-slate-300 mb-2">Rejection Reason</label>
                        <textarea name="rejection_reason" id="rejection_reason" rows="3" 
                                  class="w-full px-3 py-2 bg-slate-700 border border-slate-600 text-white rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-gray-400"
                                  placeholder="Enter reason for rejection..."></textarea>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-700 flex justify-end space-x-3">
                    <button type="button" onclick="closeStatusModal()" 
                            class="px-4 py-2 text-slate-300 hover:text-white transition-colors">
                        Cancel
                    </button>
                    <button type="submit" name="update_status" 
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md transition-colors">
                        Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.registration-checkbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll.checked;
    });
}

function openStatusModal(registrationId, newStatus, registrationType) {
    console.log('Opening status modal for ID:', registrationId, 'Status:', newStatus, 'Type:', registrationType);
    document.getElementById('modal_registration_id').value = registrationId;
    document.getElementById('modal_new_status').value = newStatus;
    document.getElementById('modal_registration_type').value = registrationType;
    
    const statusDisplay = document.getElementById('modal_status_display');
    const rejectionDiv = document.getElementById('rejection_reason_div');
    
    if (newStatus === 'approved') {
        statusDisplay.textContent = 'Approve Registration';
        statusDisplay.className = 'text-lg font-semibold text-green-400';
        rejectionDiv.classList.add('hidden');
    } else {
        statusDisplay.textContent = 'Reject Registration';
        statusDisplay.className = 'text-lg font-semibold text-red-400';
        rejectionDiv.classList.remove('hidden');
    }
    
    document.getElementById('statusModal').classList.remove('hidden');
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.add('hidden');
    document.getElementById('rejection_reason').value = '';
}

function confirmBulkAction() {
    const selected = document.querySelectorAll('.registration-checkbox:checked');
    if (selected.length === 0) {
        alert('Please select at least one registration');
        return false;
    }
    
    const action = document.querySelector('select[name="bulk_status"]').value;
    if (!action) {
        alert('Please select an action');
        return false;
    }
    
    return confirm(`Are you sure you want to ${action} ${selected.length} registration(s)?`);
}

// Close modal when clicking outside
document.getElementById('statusModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeStatusModal();
    }
});
</script>

<?php 
// Footer is included by admin/index.php, so we don't include it here
// include 'includes/footer.php'; 
?>
