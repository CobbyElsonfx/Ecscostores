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

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_fees'])) {
    $public_fee = floatval($_POST['public_fee']);
    $agent_fee = floatval($_POST['agent_fee']);
    $super_agent_fee = floatval($_POST['super_agent_fee']);
    
    $errors = [];
    if ($public_fee <= 0) $errors[] = "Public fee must be greater than 0";
    if ($agent_fee <= 0) $errors[] = "Agent fee must be greater than 0";
    if ($super_agent_fee <= 0) $errors[] = "Super Agent fee must be greater than 0";
    
    if (empty($errors)) {
        $success_count = 0;
        
        // Update public fee
        $stmt = $conn->prepare("INSERT INTO afa_settings (setting_key, setting_value) VALUES ('afa_registration_fee_public', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param("dd", $public_fee, $public_fee);
        if ($stmt->execute()) $success_count++;
        $stmt->close();
        
        // Update agent fee
        $stmt = $conn->prepare("INSERT INTO afa_settings (setting_key, setting_value) VALUES ('afa_registration_fee_agent', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param("dd", $agent_fee, $agent_fee);
        if ($stmt->execute()) $success_count++;
        $stmt->close();
        
        // Update super agent fee
        $stmt = $conn->prepare("INSERT INTO afa_settings (setting_key, setting_value) VALUES ('afa_registration_fee_super_agent', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param("dd", $super_agent_fee, $super_agent_fee);
        if ($stmt->execute()) $success_count++;
        $stmt->close();
        
        if ($success_count === 3) {
            $success_message = "All AFA registration fees updated successfully!";
        } else {
            $error_message = "Some fees were not updated. Please try again.";
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// Get current fees
$current_fees = [
    'public' => 0,
    'agent' => 0,
    'super_agent' => 0
];

$fee_keys = [
    'public' => 'afa_registration_fee_public',
    'agent' => 'afa_registration_fee_agent',
    'super_agent' => 'afa_registration_fee_super_agent'
];

foreach ($fee_keys as $role => $key) {
    $result = mysqli_query($conn, "SELECT setting_value FROM afa_settings WHERE setting_key = '$key'");
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $current_fees[$role] = floatval($row['setting_value']);
    }
}

// Get AFA statistics
$stats = [];
$stats['total_registrations'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM afa_registrations"))['total'];
$stats['pending_payments'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM afa_registrations WHERE payment_status = 'pending'"))['total'];
$stats['paid_registrations'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM afa_registrations WHERE payment_status = 'paid'"))['total'];
$stats['total_revenue'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(fee_amount) as total FROM afa_registrations WHERE payment_status = 'paid'"))['total'] ?? 0;

// Set page variables for header
// Note: Header is included by admin/index.php, so we don't include it here
$page_title = 'AFA Settings';
$page_description = 'Manage AFA registration settings';
$include_datatables = false;

// Include header
// include 'includes/header.php'; // Commented out - header is included by admin/index.php
?>

<div class="max-w-4xl mx-auto">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">AFA Settings</h1>
        <p class="text-slate-300">Manage AFA registration fee and view statistics</p>
    </div>

    <!-- Messages -->
    <?php if ($success_message): ?>
        <div class="bg-green-900/30 border border-green-500 text-green-300 px-4 py-3 rounded mb-6">
            <i class="fas fa-check-circle mr-2"></i><?php echo $success_message; ?>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="bg-red-900/30 border border-red-500 text-red-300 px-4 py-3 rounded mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Fee Settings -->
        <div class="bg-slate-800 rounded-lg shadow-md p-6 border border-slate-700">
            <h2 class="text-xl font-semibold text-white mb-6">
                <i class="fas fa-cog mr-2 text-blue-400"></i>Registration Fee Settings
            </h2>
            
            <form method="POST" class="space-y-6">
                <!-- Public Fee -->
                <div>
                    <label for="public_fee" class="block text-sm font-medium text-slate-300 mb-2">Public Users Fee (GHS)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <span class="text-slate-400 sm:text-sm">¢</span>
                        </div>
                        <input type="number" id="public_fee" name="public_fee" step="0.01" min="0" required
                               class="w-full pl-8 pr-3 py-2 bg-slate-700 border border-slate-600 text-white rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               value="<?php echo $current_fees['public']; ?>">
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Fee for public/non-agent users</p>
                </div>
                
                <!-- Agent Fee -->
                <div>
                    <label for="agent_fee" class="block text-sm font-medium text-slate-300 mb-2">Agent Fee (GHS)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <span class="text-slate-400 sm:text-sm">¢</span>
                        </div>
                        <input type="number" id="agent_fee" name="agent_fee" step="0.01" min="0" required
                               class="w-full pl-8 pr-3 py-2 bg-slate-700 border border-slate-600 text-white rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               value="<?php echo $current_fees['agent']; ?>">
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Fee for registered agents (Bronze)</p>
                </div>
                
                <!-- Super Agent Fee -->
                <div>
                    <label for="super_agent_fee" class="block text-sm font-medium text-slate-300 mb-2">Super Agent Fee (GHS)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <span class="text-slate-400 sm:text-sm">¢</span>
                        </div>
                        <input type="number" id="super_agent_fee" name="super_agent_fee" step="0.01" min="0" required
                               class="w-full pl-8 pr-3 py-2 bg-slate-700 border border-slate-600 text-white rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               value="<?php echo $current_fees['super_agent']; ?>">
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Fee for super agents (Silver)</p>
                </div>
                
                <button type="submit" name="update_fees" 
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 rounded-md transition-colors">
                    <i class="fas fa-save mr-2"></i>Update All Fees
                </button>
            </form>
        </div>

        <!-- Statistics -->
        <div class="bg-slate-800 rounded-lg shadow-md p-6 border border-slate-700">
            <h2 class="text-xl font-semibold text-white mb-6">
                <i class="fas fa-chart-bar mr-2 text-green-400"></i>AFA Statistics
            </h2>
            
            <div class="space-y-4">
                <div class="flex items-center justify-between p-4 bg-slate-700 rounded-lg">
                    <div>
                        <p class="text-sm font-medium text-slate-300">Total Registrations</p>
                        <p class="text-2xl font-bold text-white"><?php echo $stats['total_registrations']; ?></p>
                    </div>
                    <div class="p-3 bg-blue-600 rounded-full">
                        <i class="fas fa-users text-blue-100 text-xl"></i>
                    </div>
                </div>
                
                <div class="flex items-center justify-between p-4 bg-slate-700 rounded-lg">
                    <div>
                        <p class="text-sm font-medium text-slate-300">Pending Payments</p>
                        <p class="text-2xl font-bold text-yellow-400"><?php echo $stats['pending_payments']; ?></p>
                    </div>
                    <div class="p-3 bg-yellow-600 rounded-full">
                        <i class="fas fa-clock text-yellow-100 text-xl"></i>
                    </div>
                </div>
                
                <div class="flex items-center justify-between p-4 bg-slate-700 rounded-lg">
                    <div>
                        <p class="text-sm font-medium text-slate-300">Paid Registrations</p>
                        <p class="text-2xl font-bold text-green-400"><?php echo $stats['paid_registrations']; ?></p>
                    </div>
                    <div class="p-3 bg-green-600 rounded-full">
                        <i class="fas fa-check-circle text-green-100 text-xl"></i>
                    </div>
                </div>
                
                <div class="flex items-center justify-between p-4 bg-slate-700 rounded-lg">
                    <div>
                        <p class="text-sm font-medium text-slate-300">Total Revenue</p>
                        <p class="text-2xl font-bold text-green-400">¢<?php echo number_format($stats['total_revenue'], 2); ?></p>
                    </div>
                    <div class="p-3 bg-green-600 rounded-full">
                        <i class="fas fa-money-bill-wave text-green-100 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="mt-8 bg-slate-800 rounded-lg shadow-md p-6 border border-slate-700">
        <h2 class="text-xl font-semibold text-white mb-6">
            <i class="fas fa-bolt mr-2 text-purple-400"></i>Quick Actions
        </h2>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="index.php?page=afa_management" 
               class="flex items-center p-4 bg-blue-900/30 hover:bg-blue-900/50 rounded-lg transition-colors border border-blue-700/50">
                <div class="p-3 bg-blue-600 rounded-full mr-4">
                    <i class="fas fa-clipboard-check text-blue-100 text-xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-white">Manage Registrations</h3>
                    <p class="text-sm text-slate-300">View and approve AFA registrations</p>
                </div>
            </a>
            
            <a href="index.php?page=afa_management&export=csv" 
               class="flex items-center p-4 bg-green-900/30 hover:bg-green-900/50 rounded-lg transition-colors border border-green-700/50">
                <div class="p-3 bg-green-600 rounded-full mr-4">
                    <i class="fas fa-download text-green-100 text-xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-white">Export Data</h3>
                    <p class="text-sm text-slate-300">Download registration data as CSV</p>
                </div>
            </a>
            
            <a href="index.php?page=afa_management&status=pending" 
               class="flex items-center p-4 bg-yellow-900/30 hover:bg-yellow-900/50 rounded-lg transition-colors border border-yellow-700/50">
                <div class="p-3 bg-yellow-600 rounded-full mr-4">
                    <i class="fas fa-eye text-yellow-100 text-xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-white">Pending Reviews</h3>
                    <p class="text-sm text-slate-300">View registrations awaiting approval</p>
                </div>
            </a>
        </div>
    </div>
</div>

<?php 
// Footer is included by admin/index.php, so we don't include it here
// include 'includes/footer.php'; 
?>
