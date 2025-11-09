<?php
// Registration Fees Management Page for Admin
$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_fees') {
            // Update fees for all roles
            $agent_fee = floatval($_POST['agent_fee'] ?? 0);
            $customer_fee = floatval($_POST['customer_fee'] ?? 0);
            $super_agent_fee = floatval($_POST['super_agent_fee'] ?? 0);
            $is_enabled = isset($_POST['registration_fees_enabled']) ? 1 : 0;
            
            // Update or insert fees
            $roles = [
                'agent' => $agent_fee,
                'customer' => $customer_fee,
                'super_agent' => $super_agent_fee
            ];
            
            foreach ($roles as $role => $fee) {
                $stmt = $conn->prepare("INSERT INTO registration_fees (role, fee_amount, is_active) VALUES (?, ?, ?) 
                                       ON DUPLICATE KEY UPDATE fee_amount = ?, is_active = ?");
                $stmt->bind_param("sddsd", $role, $fee, $is_enabled, $fee, $is_enabled);
                $stmt->execute();
                $stmt->close();
            }
            
            $success_message = "Registration fees updated successfully!";
        }
    }
}

// Get current registration fees
$fees_query = "SELECT * FROM registration_fees ORDER BY role";
$fees_result = mysqli_query($conn, $fees_query);
$fees = [];
while ($row = mysqli_fetch_assoc($fees_result)) {
    $fees[$row['role']] = $row;
}

// Check if fees are enabled (check if any fee is active)
$fees_enabled = false;
if (!empty($fees)) {
    foreach ($fees as $fee) {
        if ($fee['is_active'] == 1 && $fee['fee_amount'] > 0) {
            $fees_enabled = true;
            break;
        }
    }
}

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_pending,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_registrations,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_registrations,
    SUM(fee_amount) as total_revenue
    FROM registration_orders 
    WHERE status IN ('paid', 'completed')";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<style>
    label {
        color: #ffffff !important;
    }
</style>

<div class="max-w-7xl mx-auto p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">
            <i class="fas fa-money-bill-wave mr-2 text-green-400"></i>Registration Fees Management
        </h1>
        <p class="text-gray-400">Configure registration fees for different user roles</p>
    </div>

    <!-- Success/Error Messages -->
    <?php if (!empty($success_message)): ?>
        <div class="bg-green-500/10 border border-green-500/30 text-green-300 px-4 py-3 rounded-xl mb-6">
            <i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-300 px-4 py-3 rounded-xl mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-user-clock text-blue-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['total_pending'] ?? 0) ?></div>
                    <div class="text-gray-400 text-sm">Pending Payments</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-check-circle text-green-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['paid_registrations'] ?? 0) ?></div>
                    <div class="text-gray-400 text-sm">Paid Registrations</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-purple-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-users text-purple-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['completed_registrations'] ?? 0) ?></div>
                    <div class="text-gray-400 text-sm">Completed</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-yellow-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-money-bill-wave text-yellow-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white">GHC <?= number_format($stats['total_revenue'] ?? 0, 2) ?></div>
                    <div class="text-gray-400 text-sm">Total Revenue</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Registration Fees Configuration -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6 mb-8">
        <h3 class="text-xl font-semibold text-white mb-6">Registration Fees Configuration</h3>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="update_fees">
            
            <!-- Enable/Disable Registration Fees -->
            <div class="bg-white/5 border border-white/10 rounded-xl p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <label class="text-white font-medium text-lg">Enable Registration Fees</label>
                        <p class="text-gray-400 text-sm mt-1">When disabled, registration is free for all roles</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="registration_fees_enabled" value="1" 
                               <?= $fees_enabled ? 'checked' : '' ?>
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-purple-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                    </label>
                </div>
            </div>

            <!-- Role Fees -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Agent Fee -->
                <div class="bg-white/5 border border-white/10 rounded-xl p-4">
                    <label class="block text-white font-medium mb-2">
                        <i class="fas fa-user mr-2 text-blue-400"></i>Agent Registration Fee
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400">GHC</span>
                        <input type="number" 
                               name="agent_fee" 
                               step="0.01" 
                               min="0" 
                               value="<?= number_format($fees['agent']['fee_amount'] ?? 0, 2, '.', '') ?>"
                               placeholder="0.00"
                               class="w-full bg-white/10 border border-white/20 rounded-lg p-3 pl-12 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                    <p class="text-gray-400 text-xs mt-2">Fee for Agent role registration</p>
                </div>

                <!-- Customer Fee -->
                <div class="bg-white/5 border border-white/10 rounded-xl p-4">
                    <label class="block text-white font-medium mb-2">
                        <i class="fas fa-user-tie mr-2 text-green-400"></i>Customer Registration Fee
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400">GHC</span>
                        <input type="number" 
                               name="customer_fee" 
                               step="0.01" 
                               min="0" 
                               value="<?= number_format($fees['customer']['fee_amount'] ?? 0, 2, '.', '') ?>"
                               placeholder="0.00"
                               class="w-full bg-white/10 border border-white/20 rounded-lg p-3 pl-12 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                    <p class="text-gray-400 text-xs mt-2">Fee for Customer role registration</p>
                </div>

                <!-- Super Agent Fee -->
                <div class="bg-white/5 border border-white/10 rounded-xl p-4">
                    <label class="block text-white font-medium mb-2">
                        <i class="fas fa-crown mr-2 text-yellow-400"></i>Super Agent Registration Fee
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400">GHC</span>
                        <input type="number" 
                               name="super_agent_fee" 
                               step="0.01" 
                               min="0" 
                               value="<?= number_format($fees['super_agent']['fee_amount'] ?? 0, 2, '.', '') ?>"
                               placeholder="0.00"
                               class="w-full bg-white/10 border border-white/20 rounded-lg p-3 pl-12 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                    <p class="text-gray-400 text-xs mt-2">Fee for Super Agent role (admin-assigned only)</p>
                </div>
            </div>

            <!-- Info Box -->
            <div class="bg-blue-500/10 border border-blue-500/30 rounded-xl p-4">
                <div class="flex items-start">
                    <i class="fas fa-info-circle text-blue-400 text-xl mr-3 mt-1"></i>
                    <div class="text-sm text-gray-300">
                        <p class="font-medium text-white mb-1">How Registration Fees Work:</p>
                        <ul class="list-disc list-inside space-y-1 text-gray-400">
                            <li>When <strong>enabled</strong> and fee > 0, users must pay before account creation</li>
                            <li>When <strong>disabled</strong> or fee = 0, registration is free</li>
                            <li>Users see the fee amount when selecting their role during registration</li>
                            <li>Payment is processed through the configured payment gateway (Paystack/Moolre)</li>
                            <li>Account is created automatically after successful payment</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end">
                <button type="submit" class="bg-purple-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-purple-700 transition-colors">
                    <i class="fas fa-save mr-2"></i>Save Configuration
                </button>
            </div>
        </form>
    </div>

    <!-- Current Fees Summary -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
        <h3 class="text-xl font-semibold text-white mb-4">Current Fee Settings</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php
            $roles_display = [
                'agent' => ['name' => 'Agent', 'icon' => 'fa-user', 'color' => 'blue'],
                'customer' => ['name' => 'Customer', 'icon' => 'fa-user-tie', 'color' => 'green'],
                'super_agent' => ['name' => 'Super Agent', 'icon' => 'fa-crown', 'color' => 'yellow']
            ];
            
            foreach ($roles_display as $role => $info):
                $fee = $fees[$role] ?? ['fee_amount' => 0, 'is_active' => 0];
                $is_free = $fee['fee_amount'] == 0 || $fee['is_active'] == 0;
            ?>
            <div class="bg-white/5 border border-white/10 rounded-xl p-4">
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center">
                        <i class="fas <?= $info['icon'] ?> text-<?= $info['color'] ?>-400 mr-2"></i>
                        <span class="text-white font-medium"><?= $info['name'] ?></span>
                    </div>
                    <span class="px-2 py-1 rounded-full text-xs font-medium <?= $is_free ? 'bg-gray-500/20 text-gray-400' : 'bg-green-500/20 text-green-400' ?>">
                        <?= $is_free ? 'Free' : 'Paid' ?>
                    </span>
                </div>
                <div class="text-2xl font-bold text-white">
                    GHC <?= number_format($fee['fee_amount'] ?? 0, 2) ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>









