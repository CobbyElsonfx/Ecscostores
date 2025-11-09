<?php
// Pending Registrations Management Page for Admin
$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'cancel_order') {
            // Cancel specific order
            $order_id = intval($_POST['order_id']);
            $stmt = $conn->prepare("UPDATE registration_orders SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND status = 'pending'");
            $stmt->bind_param("i", $order_id);
            
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $success_message = "Registration order cancelled successfully! User can now register again with that email.";
            } else {
                $error_message = "Failed to cancel order or order already processed.";
            }
            $stmt->close();
        }
        elseif ($_POST['action'] === 'cancel_expired') {
            // Cancel all orders older than specified hours
            $hours = intval($_POST['hours'] ?? 24);
            $stmt = $conn->prepare("UPDATE registration_orders SET status = 'cancelled', updated_at = NOW() WHERE status = 'pending' AND created_at < DATE_SUB(NOW(), INTERVAL ? HOUR)");
            $stmt->bind_param("i", $hours);
            
            if ($stmt->execute()) {
                $count = $stmt->affected_rows;
                $success_message = "Successfully cancelled $count expired pending registration orders (older than $hours hours).";
            } else {
                $error_message = "Failed to cancel expired orders.";
            }
            $stmt->close();
        }
        elseif ($_POST['action'] === 'delete_order') {
            // Permanently delete order
            $order_id = intval($_POST['order_id']);
            $stmt = $conn->prepare("DELETE FROM registration_orders WHERE id = ? AND status = 'pending'");
            $stmt->bind_param("i", $order_id);
            
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $success_message = "Registration order deleted permanently.";
            } else {
                $error_message = "Failed to delete order or order already processed.";
            }
            $stmt->close();
        }
        elseif ($_POST['action'] === 'complete_manually') {
            // Manually mark as paid and create account
            $order_id = intval($_POST['order_id']);
            
            $conn->begin_transaction();
            try {
                // Get order details
                $stmt = $conn->prepare("SELECT * FROM registration_orders WHERE id = ? AND status = 'pending' FOR UPDATE");
                $stmt->bind_param("i", $order_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $order = $result->fetch_assoc();
                $stmt->close();
                
                if ($order) {
                    // Update order to paid
                    $update_stmt = $conn->prepare("UPDATE registration_orders SET status = 'paid', updated_at = NOW() WHERE id = ?");
                    $update_stmt->bind_param("i", $order_id);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    // Create user account
                    $initial_balance = 0.00;
                    $create_stmt = $conn->prepare("INSERT INTO agents (username, email, password_hash, balance, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                    $create_stmt->bind_param("sssds", $order['username'], $order['email'], $order['password_hash'], $initial_balance, $order['role']);
                    
                    if ($create_stmt->execute()) {
                        // Mark as completed
                        $complete_stmt = $conn->prepare("UPDATE registration_orders SET status = 'completed', updated_at = NOW() WHERE id = ?");
                        $complete_stmt->bind_param("i", $order_id);
                        $complete_stmt->execute();
                        $complete_stmt->close();
                        
                        $conn->commit();
                        $success_message = "Registration completed manually! User account created for: " . htmlspecialchars($order['email']);
                    } else {
                        $conn->rollback();
                        $error_message = "Failed to create user account: " . $create_stmt->error;
                    }
                    $create_stmt->close();
                } else {
                    $conn->rollback();
                    $error_message = "Order not found or already processed.";
                }
            } catch (Exception $e) {
                $conn->rollback();
                $error_message = "Error: " . $e->getMessage();
            }
        }
    }
}

// Get pending registrations
$pending_query = "SELECT * FROM registration_orders WHERE status = 'pending' ORDER BY created_at DESC";
$pending_result = mysqli_query($conn, $pending_query);

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    COUNT(CASE WHEN created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 END) as expired_24h,
    COUNT(CASE WHEN created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN 1 END) as expired_1h,
    SUM(fee_amount) as total_amount
FROM registration_orders WHERE status = 'pending'";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get all orders summary
$summary_query = "SELECT status, COUNT(*) as count, SUM(fee_amount) as amount FROM registration_orders GROUP BY status";
$summary_result = mysqli_query($conn, $summary_query);
?>

<div class="container mx-auto px-4 py-6">
    <!-- Page Header -->
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-white mb-2">
            <i class="fas fa-hourglass-half text-yellow-500 mr-3"></i>Pending Registrations Management
        </h1>
        <p class="text-gray-400">Manage and clear stuck registration orders</p>
    </div>

    <!-- Success/Error Messages -->
    <?php if ($success_message): ?>
    <div class="mb-6 p-4 rounded-lg bg-green-500/20 border border-green-500/50 text-green-300">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-3 text-xl"></i>
            <div><?= htmlspecialchars($success_message) ?></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
    <div class="mb-6 p-4 rounded-lg bg-red-500/20 border border-red-500/50 text-red-300">
        <div class="flex items-center">
            <i class="fas fa-exclamation-triangle mr-3 text-xl"></i>
            <div><?= htmlspecialchars($error_message) ?></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-yellow-900/30 border border-yellow-700/50 rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-yellow-400 text-sm font-medium mb-1">Total Pending</p>
                    <p class="text-3xl font-bold text-white"><?= $stats['total'] ?></p>
                </div>
                <div class="w-12 h-12 bg-yellow-600/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-yellow-400 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-red-900/30 border border-red-700/50 rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-red-400 text-sm font-medium mb-1">Expired (>24h)</p>
                    <p class="text-3xl font-bold text-white"><?= $stats['expired_24h'] ?></p>
                </div>
                <div class="w-12 h-12 bg-red-600/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-400 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-orange-900/30 border border-orange-700/50 rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-orange-400 text-sm font-medium mb-1">Expired (>1h)</p>
                    <p class="text-3xl font-bold text-white"><?= $stats['expired_1h'] ?></p>
                </div>
                <div class="w-12 h-12 bg-orange-600/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-hourglass-end text-orange-400 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-green-900/30 border border-green-700/50 rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-400 text-sm font-medium mb-1">Pending Amount</p>
                    <p class="text-3xl font-bold text-white">GHS <?= number_format($stats['total_amount'], 2) ?></p>
                </div>
                <div class="w-12 h-12 bg-green-600/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-money-bill-wave text-green-400 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Bulk Actions -->
    <div class="bg-gray-800/60 border border-gray-700 rounded-xl p-6 mb-6">
        <h3 class="text-xl font-semibold text-white mb-4">
            <i class="fas fa-tools mr-2"></i>Bulk Actions
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Cancel Expired (24h) -->
            <form method="POST" onsubmit="return confirm('Cancel all orders older than 24 hours?');" class="bg-gray-700/50 rounded-lg p-4 border border-gray-600">
                <input type="hidden" name="action" value="cancel_expired">
                <input type="hidden" name="hours" value="24">
                <div class="mb-3">
                    <i class="fas fa-calendar-times text-red-400 text-2xl mb-2"></i>
                    <h4 class="font-semibold text-white">Cancel Expired (24h)</h4>
                    <p class="text-sm text-gray-400">Cancel orders older than 24 hours</p>
                </div>
                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                    <i class="fas fa-times-circle mr-2"></i>Cancel (<?= $stats['expired_24h'] ?> orders)
                </button>
            </form>

            <!-- Cancel Expired (1h) -->
            <form method="POST" onsubmit="return confirm('Cancel all orders older than 1 hour?');" class="bg-gray-700/50 rounded-lg p-4 border border-gray-600">
                <input type="hidden" name="action" value="cancel_expired">
                <input type="hidden" name="hours" value="1">
                <div class="mb-3">
                    <i class="fas fa-clock text-orange-400 text-2xl mb-2"></i>
                    <h4 class="font-semibold text-white">Cancel Expired (1h)</h4>
                    <p class="text-sm text-gray-400">Cancel orders older than 1 hour</p>
                </div>
                <button type="submit" class="w-full bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                    <i class="fas fa-times-circle mr-2"></i>Cancel (<?= $stats['expired_1h'] ?> orders)
                </button>
            </form>

            <!-- Custom Hours -->
            <form method="POST" onsubmit="return confirm('Cancel orders older than ' + document.getElementById('custom_hours').value + ' hours?');" class="bg-gray-700/50 rounded-lg p-4 border border-gray-600">
                <input type="hidden" name="action" value="cancel_expired">
                <div class="mb-3">
                    <i class="fas fa-hourglass-half text-blue-400 text-2xl mb-2"></i>
                    <h4 class="font-semibold text-white">Custom Time</h4>
                    <p class="text-sm text-gray-400">Specify hours</p>
                </div>
                <div class="mb-2">
                    <input type="number" id="custom_hours" name="hours" value="6" min="1" max="168" class="w-full bg-gray-600 border border-gray-500 rounded-lg px-3 py-2 text-white text-sm">
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                    <i class="fas fa-times-circle mr-2"></i>Cancel Older
                </button>
            </form>
        </div>
    </div>

    <!-- All Orders Summary -->
    <div class="bg-gray-800/60 border border-gray-700 rounded-xl p-6 mb-6">
        <h3 class="text-xl font-semibold text-white mb-4">
            <i class="fas fa-chart-pie mr-2"></i>All Registration Orders Summary
        </h3>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <?php while ($sum = mysqli_fetch_assoc($summary_result)): ?>
            <div class="text-center p-4 bg-gray-700/50 rounded-lg border border-gray-600">
                <p class="text-2xl font-bold text-white"><?= $sum['count'] ?></p>
                <p class="text-sm text-gray-400 capitalize"><?= htmlspecialchars($sum['status']) ?></p>
                <p class="text-xs text-gray-500">GHS <?= number_format($sum['amount'], 2) ?></p>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Pending Orders Table -->
    <div class="bg-gray-800/60 border border-gray-700 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-700">
            <h3 class="text-xl font-semibold text-white">
                <i class="fas fa-list mr-2"></i>Pending Registration Orders (<?= $stats['total'] ?>)
            </h3>
        </div>

        <?php if (mysqli_num_rows($pending_result) > 0): ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700">
                <thead class="bg-gray-700/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Order Details</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">User Info</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Role</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Age</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700">
                    <?php while ($order = mysqli_fetch_assoc($pending_result)): 
                        $hours_old = (time() - strtotime($order['created_at'])) / 3600;
                        $is_expired = $hours_old > 24;
                    ?>
                    <tr class="hover:bg-gray-700/30 <?= $is_expired ? 'bg-red-900/10' : '' ?>">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-white"><?= htmlspecialchars($order['order_reference']) ?></div>
                            <div class="text-xs text-gray-400"><?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-medium text-white"><?= htmlspecialchars($order['username']) ?></div>
                            <div class="text-xs text-gray-400"><?= htmlspecialchars($order['email']) ?></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $order['role'] === 'agent' ? 'bg-blue-900/50 text-blue-300' : ($order['role'] === 'customer' ? 'bg-green-900/50 text-green-300' : 'bg-yellow-900/50 text-yellow-300') ?>">
                                <?= htmlspecialchars(ucfirst($order['role'])) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-bold text-green-400">GHS <?= number_format($order['fee_amount'], 2) ?></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm <?= $is_expired ? 'text-red-400 font-semibold' : 'text-gray-300' ?>">
                                <?php if ($hours_old < 1): ?>
                                    <?= round($hours_old * 60) ?> min
                                <?php elseif ($hours_old < 24): ?>
                                    <?= round($hours_old, 1) ?> hours
                                <?php else: ?>
                                    <?= round($hours_old / 24, 1) ?> days
                                <?php endif; ?>
                            </div>
                            <?php if ($is_expired): ?>
                                <div class="text-xs text-red-400">Expired</div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <div class="flex space-x-2">
                                <!-- Cancel Order -->
                                <form method="POST" onsubmit="return confirm('Cancel this registration order? User can register again.');" class="inline">
                                    <input type="hidden" name="action" value="cancel_order">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-xs font-medium transition-colors" title="Cancel Order">
                                        <i class="fas fa-times mr-1"></i>Cancel
                                    </button>
                                </form>
                                
                                <!-- Complete Manually -->
                                <form method="POST" onsubmit="return confirm('Complete this registration manually? This will create the user account WITHOUT payment.');" class="inline">
                                    <input type="hidden" name="action" value="complete_manually">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs font-medium transition-colors" title="Complete & Create Account">
                                        <i class="fas fa-check mr-1"></i>Complete
                                    </button>
                                </form>
                                
                                <!-- Delete -->
                                <form method="POST" onsubmit="return confirm('PERMANENTLY delete this order? This cannot be undone!');" class="inline">
                                    <input type="hidden" name="action" value="delete_order">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-1 rounded text-xs font-medium transition-colors" title="Delete Permanently">
                                        <i class="fas fa-trash mr-1"></i>Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="p-12 text-center">
            <i class="fas fa-check-circle text-green-400 text-6xl mb-4"></i>
            <h3 class="text-xl font-semibold text-white mb-2">No Pending Orders</h3>
            <p class="text-gray-400">All registration orders have been completed or cancelled.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Help Info -->
    <div class="mt-6 bg-blue-900/20 border border-blue-700/50 rounded-xl p-6">
        <h3 class="text-lg font-semibold text-blue-300 mb-3">
            <i class="fas fa-info-circle mr-2"></i>About Pending Registrations
        </h3>
        <div class="text-sm text-gray-300 space-y-2">
            <p><strong>Why orders get stuck:</strong> Users start registration, get redirected to payment, but don't complete it (close browser, payment fails, etc.)</p>
            <p><strong>Cancel:</strong> Marks order as cancelled. User can register again with that email.</p>
            <p><strong>Complete:</strong> Creates user account without payment (use if user paid via other means).</p>
            <p><strong>Delete:</strong> Permanently removes order from database (use with caution).</p>
            <p class="text-yellow-300"><i class="fas fa-exclamation-triangle mr-1"></i><strong>Recommendation:</strong> Cancel orders older than 24 hours to prevent user frustration.</p>
        </div>
    </div>
</div>

<script>
// Auto-refresh every 60 seconds to show latest pending orders
setTimeout(function() {
    location.reload();
}, 60000);
</script>

