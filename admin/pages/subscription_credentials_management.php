<?php
// Subscription Credentials Management Page
// Note: Header and authentication are handled by admin/index.php

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $service_id = intval($_POST['service_id']);
                $package_id = intval($_POST['package_id']);
                $username = mysqli_real_escape_string($conn, $_POST['username']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $password = mysqli_real_escape_string($conn, $_POST['password']);
                $additional_info = mysqli_real_escape_string($conn, $_POST['additional_info']);
                
                $insert = "INSERT INTO subscription_credentials (service_id, package_id, username, email, password, additional_info) 
                          VALUES ($service_id, $package_id, '$username', '$email', '$password', '$additional_info')";
                
                if (mysqli_query($conn, $insert)) {
                    $success_message = "Credential added successfully!";
                } else {
                    $error_message = "Failed to add credential: " . mysqli_error($conn);
                }
                break;
                
            case 'edit':
                $id = intval($_POST['credential_id']);
                $service_id = intval($_POST['service_id']);
                $package_id = intval($_POST['package_id']);
                $username = mysqli_real_escape_string($conn, $_POST['username']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $password = mysqli_real_escape_string($conn, $_POST['password']);
                $additional_info = mysqli_real_escape_string($conn, $_POST['additional_info']);
                
                // Allow editing even if used, but warn if assigned to order
                $check_stmt = $conn->prepare("SELECT is_used, order_id FROM subscription_credentials WHERE id = ?");
                $check_stmt->bind_param("i", $id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                $cred_data = $check_result->fetch_assoc();
                $check_stmt->close();
                
                $update = "UPDATE subscription_credentials SET 
                          service_id = $service_id,
                          package_id = $package_id,
                          username = '$username',
                          email = '$email',
                          password = '$password',
                          additional_info = '$additional_info'
                          WHERE id = $id";
                
                if (mysqli_query($conn, $update)) {
                    if ($cred_data['is_used'] == 1 && $cred_data['order_id']) {
                        $success_message = "Credential updated successfully! Note: This credential is assigned to an order.";
                    } else {
                        $success_message = "Credential updated successfully!";
                    }
                } else {
                    $error_message = "Failed to update credential: " . mysqli_error($conn);
                }
                break;
                
            case 'toggle_used':
                $id = intval($_POST['credential_id']);
                $is_used = intval($_POST['is_used']);
                
                // If marking as used, clear order_id; if marking as available, keep order_id if exists
                if ($is_used == 1) {
                    // Mark as used - keep order_id if it exists
                    $update = "UPDATE subscription_credentials SET is_used = 1 WHERE id = $id";
                } else {
                    // Mark as available - only clear if not actually assigned to an order
                    $check = mysqli_query($conn, "SELECT order_id FROM subscription_credentials WHERE id = $id");
                    $cred = mysqli_fetch_assoc($check);
                    
                    if ($cred['order_id'] && $cred['order_id'] > 0) {
                        $error_message = "Cannot mark as available: This credential is assigned to an order. Remove the order assignment first.";
                    } else {
                        $update = "UPDATE subscription_credentials SET is_used = 0, order_id = NULL, used_at = NULL WHERE id = $id";
                        
                        if (mysqli_query($conn, $update)) {
                            $success_message = "Credential marked as available successfully!";
                        } else {
                            $error_message = "Failed to update credential: " . mysqli_error($conn);
                        }
                    }
                }
                
                if (!isset($error_message) && isset($update)) {
                    if (mysqli_query($conn, $update)) {
                        $success_message = $is_used == 1 ? "Credential marked as used successfully!" : "Credential marked as available successfully!";
                    } else {
                        $error_message = "Failed to update credential: " . mysqli_error($conn);
                    }
                }
                break;
                
            case 'delete':
                $id = intval($_POST['credential_id']);
                
                // Check if credential is already used
                $check = mysqli_query($conn, "SELECT is_used FROM subscription_credentials WHERE id = $id");
                $cred = mysqli_fetch_assoc($check);
                
                if ($cred['is_used'] == 1) {
                    $error_message = "Cannot delete a credential that has already been assigned to an order!";
                } else {
                    if (mysqli_query($conn, "DELETE FROM subscription_credentials WHERE id = $id")) {
                        $success_message = "Credential deleted successfully!";
                    } else {
                        $error_message = "Failed to delete credential: " . mysqli_error($conn);
                    }
                }
                break;
                
            case 'bulk_add':
                $service_id = intval($_POST['bulk_service_id']);
                $package_id = intval($_POST['bulk_package_id']);
                $credentials_text = $_POST['bulk_credentials'];
                
                // Parse the bulk credentials (one per line, format: email|username|password|notes)
                $lines = explode("\n", trim($credentials_text));
                $added_count = 0;
                $failed_count = 0;
                
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line)) continue;
                    
                    // Support multiple formats
                    $parts = preg_split('/[|,\t]/', $line);
                    
                    if (count($parts) >= 3) {
                        $email = mysqli_real_escape_string($conn, trim($parts[0]));
                        $username = mysqli_real_escape_string($conn, trim($parts[1]));
                        $password = mysqli_real_escape_string($conn, trim($parts[2]));
                        $additional_info = isset($parts[3]) ? mysqli_real_escape_string($conn, trim($parts[3])) : '';
                        
                        $insert = "INSERT INTO subscription_credentials (service_id, package_id, username, email, password, additional_info) 
                                  VALUES ($service_id, $package_id, '$username', '$email', '$password', '$additional_info')";
                        
                        if (mysqli_query($conn, $insert)) {
                            $added_count++;
                        } else {
                            $failed_count++;
                        }
                    } else {
                        $failed_count++;
                    }
                }
                
                if ($added_count > 0) {
                    $success_message = "Successfully added $added_count credential(s)!";
                    if ($failed_count > 0) {
                        $success_message .= " ($failed_count failed)";
                    }
                } else {
                    $error_message = "Failed to add credentials. Please check the format.";
                }
                break;
        }
    }
}

// Get filter parameters
$filter_service = isset($_GET['service_id']) ? intval($_GET['service_id']) : 0;
$filter_package = isset($_GET['package_id']) ? intval($_GET['package_id']) : 0;
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query with filters
$query = "SELECT sc.*, s.service_name, s.service_icon, s.service_color, 
          sp.package_name, so.order_reference, so.customer_name
          FROM subscription_credentials sc
          JOIN services s ON sc.service_id = s.id
          JOIN service_packages sp ON sc.package_id = sp.id
          LEFT JOIN subscription_orders so ON sc.order_id = so.id
          WHERE 1=1";

if ($filter_service > 0) {
    $query .= " AND sc.service_id = $filter_service";
}
if ($filter_package > 0) {
    $query .= " AND sc.package_id = $filter_package";
}
if ($filter_status === 'available') {
    $query .= " AND sc.is_used = 0";
} elseif ($filter_status === 'used') {
    $query .= " AND sc.is_used = 1";
}

$query .= " ORDER BY s.service_name, sp.package_name, sc.is_used, sc.created_at DESC";
$credentials_result = mysqli_query($conn, $query);

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN is_used = 0 THEN 1 ELSE 0 END) as available,
    SUM(CASE WHEN is_used = 1 THEN 1 ELSE 0 END) as used
    FROM subscription_credentials";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get services for dropdowns
$services_query = "SELECT id, service_name, service_icon, service_color FROM services WHERE service_type = 'subscription' ORDER BY service_name";
$services_result = mysqli_query($conn, $services_query);

// Get all packages for filter
$packages_query = "SELECT id, package_name, service_id FROM service_packages ORDER BY package_name";
$packages_result = mysqli_query($conn, $packages_query);
?>

<style>
    label { color: #ffffff !important; }
    .credential-card:hover { transform: translateY(-2px); }
</style>

<div class="max-w-7xl mx-auto p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-white mb-2">Subscription Credentials Management</h1>
                <p class="text-gray-400">Manage login credentials for subscription services</p>
            </div>
            <button onclick="openAddModal()" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-6 py-3 rounded-xl font-semibold shadow-lg hover:shadow-xl transition-all duration-200 flex items-center">
                <i class="fas fa-plus mr-2"></i>
                Add Credential
            </button>
        </div>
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
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-key text-blue-400 text-xl"></i>
                </div>
                <div>
                    <div class="text-gray-400 text-sm">Total Credentials</div>
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['total']) ?></div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-check-circle text-green-400 text-xl"></i>
                </div>
                <div>
                    <div class="text-gray-400 text-sm">Available</div>
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['available']) ?></div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-orange-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-user-check text-orange-400 text-xl"></i>
                </div>
                <div>
                    <div class="text-gray-400 text-sm">Already Assigned</div>
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['used']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Bulk Add -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6 mb-8">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <h3 class="text-lg font-semibold text-white flex items-center">
                <i class="fas fa-filter mr-2 text-blue-400"></i>
                Filters
            </h3>
            <button onclick="openBulkAddModal()" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
                <i class="fas fa-file-import mr-2"></i>
                Bulk Add Credentials
            </button>
        </div>
        
        <form method="GET" action="index.php" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <input type="hidden" name="page" value="subscription_credentials_management">
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Service</label>
                <select name="service_id" class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
                    <option value="0">All Services</option>
                    <?php 
                    mysqli_data_seek($services_result, 0);
                    while ($service = mysqli_fetch_assoc($services_result)): 
                    ?>
                        <option value="<?= $service['id'] ?>" <?= $filter_service == $service['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($service['service_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Package</label>
                <select name="package_id" class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
                    <option value="0">All Packages</option>
                    <?php 
                    mysqli_data_seek($packages_result, 0);
                    while ($package = mysqli_fetch_assoc($packages_result)): 
                    ?>
                        <option value="<?= $package['id'] ?>" <?= $filter_package == $package['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($package['package_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Status</label>
                <select name="status" class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
                    <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All Status</option>
                    <option value="available" <?= $filter_status === 'available' ? 'selected' : '' ?>>Available Only</option>
                    <option value="used" <?= $filter_status === 'used' ? 'selected' : '' ?>>Assigned Only</option>
                </select>
            </div>
            
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-search mr-2"></i>Apply
                </button>
                <a href="index.php?page=subscription_credentials_management" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-redo"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Credentials List -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (mysqli_num_rows($credentials_result) > 0): ?>
                <table class="w-full">
                    <thead class="bg-white/5 border-b border-white/10">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Service</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Package</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Username</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Password</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        <?php while ($cred = mysqli_fetch_assoc($credentials_result)): ?>
                            <tr class="hover:bg-white/5 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3" style="background: <?= $cred['service_color'] ?? '#3b82f6' ?>;">
                                            <i class="<?= $cred['service_icon'] ?> text-white text-sm"></i>
                                        </div>
                                        <span class="text-white font-medium"><?= htmlspecialchars($cred['service_name']) ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-gray-300"><?= htmlspecialchars($cred['package_name']) ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <span class="text-gray-300 font-mono text-sm" id="email-<?= $cred['id'] ?>"><?= htmlspecialchars($cred['email']) ?></span>
                                        <button onclick="copyToClipboard('<?= htmlspecialchars($cred['email'], ENT_QUOTES) ?>', 'email-<?= $cred['id'] ?>')" class="ml-2 text-gray-500 hover:text-blue-400 transition-colors" title="Copy email">
                                            <i class="fas fa-copy text-sm"></i>
                                        </button>
                                    </div>
                                    <?php if (!empty($cred['additional_info'])): ?>
                                        <div class="text-xs text-gray-500 mt-1"><?= htmlspecialchars($cred['additional_info']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <span class="text-gray-300 font-mono text-sm" id="username-<?= $cred['id'] ?>"><?= htmlspecialchars($cred['username']) ?></span>
                                        <button onclick="copyToClipboard('<?= htmlspecialchars($cred['username'], ENT_QUOTES) ?>', 'username-<?= $cred['id'] ?>')" class="ml-2 text-gray-500 hover:text-blue-400 transition-colors" title="Copy username">
                                            <i class="fas fa-copy text-sm"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <span class="text-gray-300 font-mono text-sm password-hidden" id="pwd-<?= $cred['id'] ?>">••••••••</span>
                                        <button onclick="togglePassword(<?= $cred['id'] ?>, '<?= htmlspecialchars($cred['password'], ENT_QUOTES) ?>')" class="ml-2 text-gray-500 hover:text-gray-300" title="Show/Hide password">
                                            <i class="fas fa-eye text-sm"></i>
                                        </button>
                                        <button onclick="copyToClipboard('<?= htmlspecialchars($cred['password'], ENT_QUOTES) ?>', 'pwd-<?= $cred['id'] ?>')" class="ml-2 text-gray-500 hover:text-blue-400 transition-colors" title="Copy password">
                                            <i class="fas fa-copy text-sm"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($cred['is_used'] == 0): ?>
                                        <span class="px-3 py-1 bg-green-500/20 text-green-400 rounded-full text-xs font-semibold">Available</span>
                                    <?php else: ?>
                                        <div>
                                            <span class="px-3 py-1 bg-orange-500/20 text-orange-400 rounded-full text-xs font-semibold">Assigned</span>
                                            <?php if ($cred['order_reference']): ?>
                                                <div class="text-xs text-gray-500 mt-1">Order: <?= htmlspecialchars($cred['order_reference']) ?></div>
                                                <?php if ($cred['customer_name']): ?>
                                                    <div class="text-xs text-gray-500">To: <?= htmlspecialchars($cred['customer_name']) ?></div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-2">
                                        <button onclick="copyAllCredentials(<?= htmlspecialchars(json_encode($cred)) ?>)" 
                                                class="text-green-400 hover:text-green-300 transition-colors" title="Copy All Credentials">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                        <?php if ($cred['is_used'] == 0): ?>
                                            <button onclick="openEditModal(<?= htmlspecialchars(json_encode($cred)) ?>)" 
                                                    class="text-blue-400 hover:text-blue-300 transition-colors" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="toggleUsedStatus(<?= $cred['id'] ?>, 1)" 
                                                    class="text-orange-400 hover:text-orange-300 transition-colors" title="Mark as Used">
                                                <i class="fas fa-times-circle"></i>
                                            </button>
                                            <button onclick="deleteCredential(<?= $cred['id'] ?>)" 
                                                    class="text-red-400 hover:text-red-300 transition-colors" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <button onclick="openEditModal(<?= htmlspecialchars(json_encode($cred)) ?>)" 
                                                    class="text-blue-400 hover:text-blue-300 transition-colors" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="toggleUsedStatus(<?= $cred['id'] ?>, 0)" 
                                                    class="text-green-400 hover:text-green-300 transition-colors" title="Mark as Available">
                                                <i class="fas fa-check-circle"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="text-center py-12 text-gray-400">
                    <i class="fas fa-inbox text-5xl mb-4 opacity-50"></i>
                    <p class="text-lg">No credentials found</p>
                    <p class="text-sm mt-2">Add credentials to start managing your subscription inventory</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Credential Modal -->
<div id="addModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
    <div class="bg-gray-900 border border-white/10 rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-white/10 flex items-center justify-between sticky top-0 bg-gray-900">
            <h3 class="text-xl font-semibold text-white">Add New Credential</h3>
            <button onclick="closeAddModal()" class="text-gray-400 hover:text-white">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="add">
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Service *</label>
                <select name="service_id" id="add_service_id" required onchange="loadPackagesForService(this.value, 'add_package_id')" 
                        class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Service</option>
                    <?php 
                    mysqli_data_seek($services_result, 0);
                    while ($service = mysqli_fetch_assoc($services_result)): 
                    ?>
                        <option value="<?= $service['id'] ?>"><?= htmlspecialchars($service['service_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Package *</label>
                <select name="package_id" id="add_package_id" required 
                        class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Service First</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Email *</label>
                <input type="email" name="email" required 
                       class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500"
                       placeholder="account@example.com">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Username *</label>
                <input type="text" name="username" required 
                       class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500"
                       placeholder="username">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Password *</label>
                <input type="text" name="password" required 
                       class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500"
                       placeholder="password">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Additional Info</label>
                <textarea name="additional_info" rows="3" 
                          class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500"
                          placeholder="Account valid for 1 month, Pro features, etc."></textarea>
            </div>
            
            <div class="flex justify-end space-x-3 pt-4">
                <button type="button" onclick="closeAddModal()" 
                        class="px-6 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded-lg transition-colors">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add Credential
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Credential Modal -->
<div id="editModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
    <div class="bg-gray-900 border border-white/10 rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-white/10 flex items-center justify-between sticky top-0 bg-gray-900">
            <h3 class="text-xl font-semibold text-white">Edit Credential</h3>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-white">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="credential_id" id="edit_credential_id">
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Service *</label>
                <select name="service_id" id="edit_service_id" required onchange="loadPackagesForService(this.value, 'edit_package_id')" 
                        class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Service</option>
                    <?php 
                    mysqli_data_seek($services_result, 0);
                    while ($service = mysqli_fetch_assoc($services_result)): 
                    ?>
                        <option value="<?= $service['id'] ?>"><?= htmlspecialchars($service['service_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Package *</label>
                <select name="package_id" id="edit_package_id" required 
                        class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Service First</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Email *</label>
                <input type="email" name="email" id="edit_email" required 
                       class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Username *</label>
                <input type="text" name="username" id="edit_username" required 
                       class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Password *</label>
                <input type="text" name="password" id="edit_password" required 
                       class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Additional Info</label>
                <textarea name="additional_info" id="edit_additional_info" rows="3" 
                          class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            
            <div class="flex justify-end space-x-3 pt-4">
                <button type="button" onclick="closeEditModal()" 
                        class="px-6 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded-lg transition-colors">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-save mr-2"></i>Update Credential
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Add Modal -->
<div id="bulkAddModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
    <div class="bg-gray-900 border border-white/10 rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-white/10 flex items-center justify-between sticky top-0 bg-gray-900">
            <h3 class="text-xl font-semibold text-white">Bulk Add Credentials</h3>
            <button onclick="closeBulkAddModal()" class="text-gray-400 hover:text-white">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="bulk_add">
            
            <div class="bg-blue-500/10 border border-blue-500/30 rounded-xl p-4 mb-4">
                <h4 class="text-blue-300 font-semibold mb-2"><i class="fas fa-info-circle mr-2"></i>Format Instructions</h4>
                <p class="text-sm text-blue-200 mb-2">Enter one credential per line in any of these formats:</p>
                <ul class="text-xs text-blue-200 space-y-1 ml-4 list-disc">
                    <li><code>email|username|password|notes</code></li>
                    <li><code>email,username,password,notes</code></li>
                    <li><code>email	username	password	notes</code> (tab-separated)</li>
                </ul>
                <p class="text-xs text-blue-200 mt-2">Example: <code>user@example.com|user123|pass123|Valid for 1 month</code></p>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Service *</label>
                <select name="bulk_service_id" id="bulk_service_id" required onchange="loadPackagesForService(this.value, 'bulk_package_id')" 
                        class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Service</option>
                    <?php 
                    mysqli_data_seek($services_result, 0);
                    while ($service = mysqli_fetch_assoc($services_result)): 
                    ?>
                        <option value="<?= $service['id'] ?>"><?= htmlspecialchars($service['service_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Package *</label>
                <select name="bulk_package_id" id="bulk_package_id" required 
                        class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Service First</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-2">Credentials (one per line) *</label>
                <textarea name="bulk_credentials" rows="15" required 
                          class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white font-mono text-sm focus:ring-2 focus:ring-blue-500"
                          placeholder="email1@example.com|username1|password1|Account valid for 1 month
email2@example.com|username2|password2|Premium features"></textarea>
            </div>
            
            <div class="flex justify-end space-x-3 pt-4">
                <button type="button" onclick="closeBulkAddModal()" 
                        class="px-6 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded-lg transition-colors">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    <i class="fas fa-file-import mr-2"></i>Import Credentials
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Toggle Used Status Form -->
<form id="toggleUsedForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="toggle_used">
    <input type="hidden" name="credential_id" id="toggle_credential_id">
    <input type="hidden" name="is_used" id="toggle_is_used">
</form>

<!-- Delete Confirmation Form -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="credential_id" id="delete_credential_id">
</form>

<script>
// Store packages data for dynamic loading
const packagesData = <?php 
    mysqli_data_seek($packages_result, 0);
    $packages_array = [];
    while ($pkg = mysqli_fetch_assoc($packages_result)) {
        $packages_array[] = $pkg;
    }
    echo json_encode($packages_array);
?>;

function loadPackagesForService(serviceId, targetSelectId) {
    const select = document.getElementById(targetSelectId);
    select.innerHTML = '<option value="">Select Package</option>';
    
    const filteredPackages = packagesData.filter(pkg => pkg.service_id == serviceId);
    filteredPackages.forEach(pkg => {
        const option = document.createElement('option');
        option.value = pkg.id;
        option.textContent = pkg.package_name;
        select.appendChild(option);
    });
}

function openAddModal() {
    document.getElementById('addModal').classList.remove('hidden');
}

function closeAddModal() {
    document.getElementById('addModal').classList.add('hidden');
}

function openEditModal(credential) {
    document.getElementById('edit_credential_id').value = credential.id;
    document.getElementById('edit_service_id').value = credential.service_id;
    loadPackagesForService(credential.service_id, 'edit_package_id');
    setTimeout(() => {
        document.getElementById('edit_package_id').value = credential.package_id;
    }, 100);
    document.getElementById('edit_email').value = credential.email || '';
    document.getElementById('edit_username').value = credential.username || '';
    document.getElementById('edit_password').value = credential.password || '';
    document.getElementById('edit_additional_info').value = credential.additional_info || '';
    document.getElementById('editModal').classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
}

function openBulkAddModal() {
    document.getElementById('bulkAddModal').classList.remove('hidden');
}

function closeBulkAddModal() {
    document.getElementById('bulkAddModal').classList.add('hidden');
}

function togglePassword(id, password) {
    const element = document.getElementById('pwd-' + id);
    if (element.classList.contains('password-hidden')) {
        element.textContent = password;
        element.classList.remove('password-hidden');
    } else {
        element.textContent = '••••••••';
        element.classList.add('password-hidden');
    }
}

function deleteCredential(id) {
    if (confirm('Are you sure you want to delete this credential? This action cannot be undone.')) {
        document.getElementById('delete_credential_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function toggleUsedStatus(id, isUsed) {
    const action = isUsed == 1 ? 'mark as used' : 'mark as available';
    if (confirm(`Are you sure you want to ${action} this credential?`)) {
        document.getElementById('toggle_credential_id').value = id;
        document.getElementById('toggle_is_used').value = isUsed;
        document.getElementById('toggleUsedForm').submit();
    }
}

function copyToClipboard(text, elementId) {
    // Use modern Clipboard API if available, fallback to execCommand
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
            // Visual feedback
            const element = document.getElementById(elementId);
            if (element) {
                const originalColor = element.style.color;
                element.style.color = '#10b981'; // green
                setTimeout(() => {
                    element.style.color = originalColor;
                }, 500);
            }
            showCopyNotification('Copied to clipboard!');
        }).catch(err => {
            console.error('Failed to copy:', err);
            showCopyNotification('Failed to copy', 'error');
        });
    } else {
        // Fallback for older browsers
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.select();
        
        try {
            document.execCommand('copy');
            // Visual feedback
            const element = document.getElementById(elementId);
            if (element) {
                const originalColor = element.style.color;
                element.style.color = '#10b981'; // green
                setTimeout(() => {
                    element.style.color = originalColor;
                }, 500);
            }
            showCopyNotification('Copied to clipboard!');
        } catch (err) {
            console.error('Failed to copy:', err);
            showCopyNotification('Failed to copy', 'error');
        } finally {
            document.body.removeChild(textarea);
        }
    }
}

function copyAllCredentials(credential) {
    // Format: Email, Username, Password, Additional Info
    let text = `Email: ${credential.email}\n`;
    text += `Username: ${credential.username}\n`;
    text += `Password: ${credential.password}\n`;
    if (credential.additional_info) {
        text += `Additional Info: ${credential.additional_info}\n`;
    }
    
    // Use modern Clipboard API if available, fallback to execCommand
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
            showCopyNotification('All credentials copied to clipboard!');
        }).catch(err => {
            console.error('Failed to copy:', err);
            showCopyNotification('Failed to copy', 'error');
        });
    } else {
        // Fallback for older browsers
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.select();
        
        try {
            document.execCommand('copy');
            showCopyNotification('All credentials copied to clipboard!');
        } catch (err) {
            console.error('Failed to copy:', err);
            showCopyNotification('Failed to copy', 'error');
        } finally {
            document.body.removeChild(textarea);
        }
    }
}

function showCopyNotification(message, type = 'success') {
    // Remove existing notification if any
    const existing = document.getElementById('copy-notification');
    if (existing) {
        existing.remove();
    }
    
    // Create notification element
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
    
    // Auto remove after 3 seconds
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

// Close modals on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAddModal();
        closeEditModal();
        closeBulkAddModal();
    }
});
</script>

