<?php
// WAEC Management Page for Admin
// Note: Header is included by admin/index.php, so we don't include it here
// require_once '../includes/header.php';
// require_once '../../config.php';

// Handle form submissions
$success_message = '';
$error_message = '';

// Update pricing
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'update_pricing') {
    $bece_price = floatval($_POST['bece_price']);
    $wassce_price = floatval($_POST['wassce_price']);
    
    if ($bece_price > 0 && $wassce_price > 0) {
        // Update BECE pricing
        $stmt = $conn->prepare("UPDATE waec_pricing SET price = ? WHERE exam_type = 'BECE'");
        $stmt->bind_param("d", $bece_price);
        $stmt->execute();
        $stmt->close();
        
        // Update WASSCE pricing
        $stmt = $conn->prepare("UPDATE waec_pricing SET price = ? WHERE exam_type = 'WASSCE'");
        $stmt->bind_param("d", $wassce_price);
        $stmt->execute();
        $stmt->close();
        
        $success_message = "Pricing updated successfully!";
    } else {
        $error_message = "Please enter valid prices.";
    }
}

// Add pins to inventory
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'add_pins') {
    $exam_type = trim($_POST['exam_type']);
    $pins_text = trim($_POST['pins']);
    
    if (empty($exam_type) || ($exam_type !== 'BECE' && $exam_type !== 'WASSCE')) {
        $error_message = "Please select a valid exam type.";
    } elseif (empty($pins_text)) {
        $error_message = "Please enter pin codes.";
    } else {
        // Parse pins (format: SERIAL|PIN or SERIAL PIN or just PIN)
        $pins_array = preg_split('/[\n,\r]+/', $pins_text);
        $pins_array = array_map('trim', $pins_array);
        $pins_array = array_filter($pins_array); // Remove empty entries
        
        if (empty($pins_array)) {
            $error_message = "No valid pin codes found.";
        } else {
            $added_count = 0;
            $duplicate_count = 0;
            $failed_count = 0;
            
            foreach ($pins_array as $pin_entry) {
                $pin_entry = trim($pin_entry);
                if (empty($pin_entry)) continue;
                
                // Parse format: SERIAL|PIN, SERIAL PIN, or just PIN
                $serial_number = '';
                $pin_code = '';
                
                if (preg_match('/^(.+?)[\s\|]+(.+)$/', $pin_entry, $matches)) {
                    // Format: SERIAL|PIN or SERIAL PIN
                    $serial_number = trim($matches[1]);
                    $pin_code = trim($matches[2]);
                } else {
                    // Just PIN (12 digits)
                    $pin_code = $pin_entry;
                }
                
                // Validate PIN is 12 digits
                if (!preg_match('/^\d{12}$/', $pin_code)) {
                    $failed_count++;
                    continue;
                }
                
                // Check if pin already exists (by pin_code)
                $check_stmt = $conn->prepare("SELECT id FROM waec_pins WHERE pin_code = ?");
                $check_stmt->bind_param("s", $pin_code);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows > 0) {
                    $duplicate_count++;
                    $check_stmt->close();
                    continue;
                }
                $check_stmt->close();
                
                // Insert new pin
                $insert_stmt = $conn->prepare("INSERT INTO waec_pins (serial_number, pin_code, exam_type, is_used, created_at) VALUES (?, ?, ?, 0, NOW())");
                $insert_stmt->bind_param("sss", $serial_number, $pin_code, $exam_type);
                
                if ($insert_stmt->execute()) {
                    $added_count++;
                } else {
                    $failed_count++;
                }
                $insert_stmt->close();
            }
            
            if ($added_count > 0) {
                $success_message = "Successfully added $added_count pin(s) for $exam_type!";
                if ($duplicate_count > 0) {
                    $success_message .= " ($duplicate_count duplicate(s) skipped)";
                }
                if ($failed_count > 0) {
                    $success_message .= " ($failed_count failed)";
                }
            } else {
                $error_message = "No pins were added. All pins may already exist or there was an error.";
            }
        }
    }
}

// Send pins
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'send_pins') {
    $order_id = intval($_POST['order_id']);
    $pins = trim($_POST['pins']);
    $admin_notes = trim($_POST['admin_notes']);
    
    if (!empty($pins)) {
        // Get order details for notification
        $order_stmt = $conn->prepare("SELECT * FROM waec_orders WHERE id = ?");
        $order_stmt->bind_param("i", $order_id);
        $order_stmt->execute();
        $order_result = $order_stmt->get_result();
        $order_details = $order_result->fetch_assoc();
        $order_stmt->close();
        
        // Update order with pins and mark as completed
        $stmt = $conn->prepare("UPDATE waec_orders SET pins_delivered = ?, admin_notes = ?, status = 'completed', delivery_status = 'sent', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssi", $pins, $admin_notes, $order_id);
        
        if ($stmt->execute()) {
            // Mark pins as used - extract PIN codes from the pins string
            // Format can be: SERIAL|PIN, SERIAL PIN, or just PIN
            $pin_lines = preg_split('/[\n,\r]+/', $pins);
            foreach ($pin_lines as $pin_entry) {
                $pin_entry = trim($pin_entry);
                if (empty($pin_entry)) continue;
                
                // Extract PIN code (12 digits)
                $pin_code = '';
                if (preg_match('/[\s\|]+(\d{12})$/', $pin_entry, $matches)) {
                    // Format: SERIAL|PIN or SERIAL PIN
                    $pin_code = $matches[1];
                } elseif (preg_match('/^(\d{12})$/', $pin_entry)) {
                    // Just PIN
                    $pin_code = $pin_entry;
                }
                
                if (!empty($pin_code)) {
                    $pin_stmt = $conn->prepare("UPDATE waec_pins SET is_used = 1, order_id = ?, used_at = NOW() WHERE pin_code = ? AND is_used = 0");
                    $pin_stmt->bind_param("is", $order_id, $pin_code);
                    $pin_stmt->execute();
                    $pin_stmt->close();
                }
            }
            
            // Send notifications
            require_once '../app/classes/WAECNotificationManager.php';
            $notificationManager = new WAECNotificationManager($conn);
            
            $notification_sent = $notificationManager->sendPinsToCustomer(
                $order_id, 
                $pins, 
                $order_details['delivery_method']
            );
            
            if ($notification_sent) {
                $success_message = "Pins sent successfully and customer notified!";
            } else {
                $success_message = "Pins sent successfully, but notification failed. Please contact customer manually.";
            }
            
        } else {
            $error_message = "Error sending pins: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Please enter pin codes.";
    }
}

// Get current pricing
$pricing_query = "SELECT exam_type, price FROM waec_pricing WHERE is_active = 1";
$pricing_result = mysqli_query($conn, $pricing_query);
$current_pricing = [];
while ($row = mysqli_fetch_assoc($pricing_result)) {
    $current_pricing[$row['exam_type']] = $row['price'];
}

// Get pending orders
$orders_query = "SELECT * FROM waec_orders WHERE status IN ('paid', 'processing') ORDER BY created_at DESC";
$orders_result = mysqli_query($conn, $orders_query);

// Update pin
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'update_pin') {
    $pin_id = intval($_POST['pin_id']);
    $serial_number = trim($_POST['serial_number']);
    $pin_code = trim($_POST['pin_code']);
    $exam_type = trim($_POST['exam_type']);
    
    if (empty($pin_code)) {
        $error_message = "PIN code cannot be empty.";
    } elseif (!preg_match('/^\d{12}$/', $pin_code)) {
        $error_message = "PIN code must be exactly 12 digits.";
    } elseif ($exam_type !== 'BECE' && $exam_type !== 'WASSCE') {
        $error_message = "Invalid exam type.";
    } else {
        // Check if pin code already exists (excluding current pin)
        $check_stmt = $conn->prepare("SELECT id FROM waec_pins WHERE pin_code = ? AND id != ?");
        $check_stmt->bind_param("si", $pin_code, $pin_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error_message = "PIN code already exists.";
        } else {
            $update_stmt = $conn->prepare("UPDATE waec_pins SET serial_number = ?, pin_code = ?, exam_type = ? WHERE id = ?");
            $update_stmt->bind_param("sssi", $serial_number, $pin_code, $exam_type, $pin_id);
            
            if ($update_stmt->execute()) {
                $success_message = "Pin updated successfully!";
            } else {
                $error_message = "Failed to update pin: " . $update_stmt->error;
            }
            $update_stmt->close();
        }
        $check_stmt->close();
    }
}

// Toggle pin used status
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'toggle_pin_used') {
    $pin_id = intval($_POST['pin_id']);
    $is_used = intval($_POST['is_used']);
    
    if ($is_used == 1) {
        // Mark as used
        $update_stmt = $conn->prepare("UPDATE waec_pins SET is_used = 1 WHERE id = ?");
        $update_stmt->bind_param("i", $pin_id);
        
        if ($update_stmt->execute()) {
            $success_message = "Pin marked as used successfully!";
        } else {
            $error_message = "Failed to update pin: " . $update_stmt->error;
        }
        $update_stmt->close();
    } else {
        // Mark as available - only if not assigned to an order
        $check_stmt = $conn->prepare("SELECT order_id FROM waec_pins WHERE id = ?");
        $check_stmt->bind_param("i", $pin_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $pin_data = $check_result->fetch_assoc();
        $check_stmt->close();
        
        if ($pin_data['order_id'] && $pin_data['order_id'] > 0) {
            $error_message = "Cannot mark as available: This pin is assigned to an order. Remove the order assignment first.";
        } else {
            $update_stmt = $conn->prepare("UPDATE waec_pins SET is_used = 0, order_id = NULL, used_at = NULL WHERE id = ?");
            $update_stmt->bind_param("i", $pin_id);
            
            if ($update_stmt->execute()) {
                $success_message = "Pin marked as available successfully!";
            } else {
                $error_message = "Failed to update pin: " . $update_stmt->error;
            }
            $update_stmt->close();
        }
    }
}

// Get available pins
$pins_query = "SELECT exam_type, COUNT(*) as available FROM waec_pins WHERE is_used = 0 GROUP BY exam_type";
$pins_result = mysqli_query($conn, $pins_query);
$available_pins = [];
while ($row = mysqli_fetch_assoc($pins_result)) {
    $available_pins[$row['exam_type']] = $row['available'];
}

// Get pins list for management (with pagination)
$pins_filter = $_GET['pins_filter'] ?? 'all';
$pins_filter_type = $_GET['pins_filter_type'] ?? 'all';

$pins_list_where = "1=1";
if ($pins_filter === 'available') {
    $pins_list_where .= " AND is_used = 0";
} elseif ($pins_filter === 'used') {
    $pins_list_where .= " AND is_used = 1";
}

if ($pins_filter_type !== 'all') {
    $pins_list_where .= " AND exam_type = '" . mysqli_real_escape_string($conn, $pins_filter_type) . "'";
}

$pins_list_query = "SELECT wp.*, wo.order_reference, wo.customer_name 
                    FROM waec_pins wp 
                    LEFT JOIN waec_orders wo ON wp.order_id = wo.id 
                    WHERE $pins_list_where 
                    ORDER BY wp.created_at DESC 
                    LIMIT 100";
$pins_list_result = mysqli_query($conn, $pins_list_query);

// Get order statistics
$stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
    SUM(amount) as total_revenue
    FROM waec_orders";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<div class="max-w-7xl mx-auto p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">WAEC Pins Management</h1>
        <p class="text-gray-400">Manage WAEC result checker orders and pin delivery</p>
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
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-shopping-cart text-blue-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= $stats['total_orders'] ?? 0 ?></div>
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
                    <div class="text-2xl font-bold text-white"><?= $stats['completed_orders'] ?? 0 ?></div>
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
                    <div class="text-2xl font-bold text-white"><?= $stats['paid_orders'] ?? 0 ?></div>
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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Pricing Management -->
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
            <div class="flex items-center mb-6">
                <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-dollar-sign text-green-400"></i>
                </div>
                <h3 class="text-xl font-semibold text-white">Pricing Management</h3>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="update_pricing">
                
                <div>
                    <label for="bece_price" class="block text-white font-medium mb-2">BECE Price (GHC)</label>
                    <input type="number" 
                           id="bece_price" 
                           name="bece_price" 
                           step="0.01" 
                           min="0"
                           value="<?= $current_pricing['BECE'] ?? 5.00 ?>"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                           required>
                </div>
                
                <div>
                    <label for="wassce_price" class="block text-white font-medium mb-2">WASSCE Price (GHC)</label>
                    <input type="number" 
                           id="wassce_price" 
                           name="wassce_price" 
                           step="0.01" 
                           min="0"
                           value="<?= $current_pricing['WASSCE'] ?? 7.00 ?>"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                           required>
                </div>
                
                <button type="submit" class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white py-3 px-6 rounded-xl font-semibold hover:from-green-600 hover:to-green-700 transition-all transform hover:scale-105">
                    <i class="fas fa-save mr-2"></i>Update Pricing
                </button>
            </form>
        </div>

        <!-- Pin Inventory -->
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-key text-blue-400"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-white">Pin Inventory</h3>
                </div>
                <button onclick="openAddPinsModal()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors text-sm">
                    <i class="fas fa-plus mr-2"></i>Add Pins
                </button>
            </div>
            
            <div class="space-y-4">
                <div class="flex justify-between items-center p-4 bg-white/5 border border-white/10 rounded-lg">
                    <div>
                        <div class="text-white font-semibold">BECE Pins</div>
                        <div class="text-gray-400 text-sm">Available for delivery</div>
                    </div>
                    <div class="text-2xl font-bold text-blue-400"><?= $available_pins['BECE'] ?? 0 ?></div>
                </div>
                
                <div class="flex justify-between items-center p-4 bg-white/5 border border-white/10 rounded-lg">
                    <div>
                        <div class="text-white font-semibold">WASSCE Pins</div>
                        <div class="text-gray-400 text-sm">Available for delivery</div>
                    </div>
                    <div class="text-2xl font-bold text-purple-400"><?= $available_pins['WASSCE'] ?? 0 ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pins Management Section -->
    <div class="mt-8 bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-purple-500/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-list text-purple-400"></i>
                </div>
                <h3 class="text-xl font-semibold text-white">Manage Pins</h3>
            </div>
            
            <form method="GET" class="flex items-center gap-2">
                <select name="pins_filter" class="px-3 py-2 bg-white/10 border border-white/20 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="all" <?= $pins_filter === 'all' ? 'selected' : '' ?>>All Pins</option>
                    <option value="available" <?= $pins_filter === 'available' ? 'selected' : '' ?>>Available Only</option>
                    <option value="used" <?= $pins_filter === 'used' ? 'selected' : '' ?>>Used Only</option>
                </select>
                <select name="pins_filter_type" class="px-3 py-2 bg-white/10 border border-white/20 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="all" <?= $pins_filter_type === 'all' ? 'selected' : '' ?>>All Types</option>
                    <option value="BECE" <?= $pins_filter_type === 'BECE' ? 'selected' : '' ?>>BECE</option>
                    <option value="WASSCE" <?= $pins_filter_type === 'WASSCE' ? 'selected' : '' ?>>WASSCE</option>
                </select>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors text-sm">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
            </form>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                        <tr class="border-b border-white/10">
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Serial Number</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">PIN (12-digit)</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Exam Type</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Order</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Actions</th>
                        </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($pins_list_result) > 0): ?>
                        <?php while ($pin = mysqli_fetch_assoc($pins_list_result)): ?>
                            <tr class="border-b border-white/5">
                                <td class="py-3 px-4">
                                    <?php if (!empty($pin['serial_number'])): ?>
                                        <div class="flex items-center">
                                            <span class="text-white font-mono text-sm" id="serial-<?= $pin['id'] ?>"><?= htmlspecialchars($pin['serial_number']) ?></span>
                                            <button onclick="copyText('<?= htmlspecialchars($pin['serial_number'], ENT_QUOTES) ?>', 'serial-<?= $pin['id'] ?>')" class="ml-2 text-gray-500 hover:text-blue-400 transition-colors" title="Copy serial number">
                                                <i class="fas fa-copy text-xs"></i>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-gray-500 text-sm">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center">
                                        <span class="text-white font-mono text-sm" id="pin-<?= $pin['id'] ?>"><?= htmlspecialchars($pin['pin_code']) ?></span>
                                        <button onclick="copyText('<?= htmlspecialchars($pin['pin_code'], ENT_QUOTES) ?>', 'pin-<?= $pin['id'] ?>')" class="ml-2 text-gray-500 hover:text-blue-400 transition-colors" title="Copy PIN">
                                            <i class="fas fa-copy text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?= $pin['exam_type'] === 'BECE' ? 'bg-blue-500/20 text-blue-400' : 'bg-purple-500/20 text-purple-400' ?>">
                                        <?= htmlspecialchars($pin['exam_type']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <?php if ($pin['is_used'] == 0): ?>
                                        <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-500/20 text-green-400">Available</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 rounded-full text-xs font-medium bg-orange-500/20 text-orange-400">Used</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-gray-300 text-sm">
                                    <?php if ($pin['order_reference']): ?>
                                        <div><?= htmlspecialchars($pin['order_reference']) ?></div>
                                        <?php if ($pin['customer_name']): ?>
                                            <div class="text-xs text-gray-500"><?= htmlspecialchars($pin['customer_name']) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-gray-500">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center space-x-2">
                                        <?php if ($pin['is_used'] == 0): ?>
                                            <button onclick="openEditPinModal(<?= htmlspecialchars(json_encode($pin)) ?>)" 
                                                    class="text-blue-400 hover:text-blue-300 transition-colors" title="Edit">
                                                <i class="fas fa-edit text-sm"></i>
                                            </button>
                                            <button onclick="togglePinUsedStatus(<?= $pin['id'] ?>, 1)" 
                                                    class="text-orange-400 hover:text-orange-300 transition-colors" title="Mark as Used">
                                                <i class="fas fa-times-circle text-sm"></i>
                                            </button>
                                        <?php else: ?>
                                            <button onclick="togglePinUsedStatus(<?= $pin['id'] ?>, 0)" 
                                                    class="text-green-400 hover:text-green-300 transition-colors" title="Mark as Available">
                                                <i class="fas fa-check-circle text-sm"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="py-8 text-center text-gray-400">
                                <i class="fas fa-key text-4xl mb-4 block"></i>
                                <p>No pins found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pending Orders -->
    <div class="mt-8 bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
        <div class="flex items-center mb-6">
            <div class="w-10 h-10 bg-orange-500/20 rounded-lg flex items-center justify-center mr-3">
                <i class="fas fa-list text-orange-400"></i>
            </div>
            <h3 class="text-xl font-semibold text-white">Pending Orders</h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-white/10">
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Order Ref</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Customer</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Exam Type</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Quantity</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Amount</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Date</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                        <tr class="border-b border-white/5">
                            <td class="py-3 px-4 text-white font-mono"><?= htmlspecialchars($order['order_reference']) ?></td>
                            <td class="py-3 px-4">
                                <div class="text-white"><?= htmlspecialchars($order['customer_name']) ?></div>
                                <div class="text-gray-400 text-sm"><?= htmlspecialchars($order['customer_phone']) ?></div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= $order['exam_type'] === 'BECE' ? 'bg-blue-500/20 text-blue-400' : 'bg-purple-500/20 text-purple-400' ?>">
                                    <?= $order['exam_type'] ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-white"><?= $order['quantity'] ?></td>
                            <td class="py-3 px-4 text-green-400 font-semibold">GHC <?= number_format($order['amount'], 2) ?></td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= $order['status'] === 'paid' ? 'bg-green-500/20 text-green-400' : 'bg-yellow-500/20 text-yellow-400' ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-300"><?= date('M j, Y H:i', strtotime($order['created_at'])) ?></td>
                            <td class="py-3 px-4">
                                <button onclick="openSendPinsModal(<?= $order['id'] ?>, '<?= htmlspecialchars($order['order_reference']) ?>', '<?= $order['exam_type'] ?>', <?= $order['quantity'] ?>, '<?= htmlspecialchars($order['customer_name']) ?>', '<?= htmlspecialchars($order['customer_phone']) ?>', '<?= htmlspecialchars($order['customer_email']) ?>')" 
                                        class="px-3 py-1 bg-green-500/20 text-green-400 hover:bg-green-500/30 rounded-lg font-medium transition-all">
                                    <i class="fas fa-paper-plane mr-1"></i>Send Pins
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Pin Modal -->
<div id="editPinModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white/10 backdrop-blur-lg border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-white">Edit WAEC Pin</h3>
                <button onclick="closeEditPinModal()" class="text-gray-400 hover:text-white text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="update_pin">
                <input type="hidden" name="pin_id" id="edit_pin_id">
                
                <div>
                    <label for="edit_serial_number" class="block text-white font-medium mb-2">Serial Number (Optional)</label>
                    <input type="text" name="serial_number" id="edit_serial_number" 
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono"
                           placeholder="Enter serial number">
                </div>
                
                <div>
                    <label for="edit_pin_code" class="block text-white font-medium mb-2">PIN Code (12 digits) *</label>
                    <input type="text" name="pin_code" id="edit_pin_code" required maxlength="12"
                           pattern="[0-9]{12}"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono"
                           placeholder="123456789012">
                    <p class="text-gray-400 text-sm mt-1">PIN must be exactly 12 digits</p>
                </div>
                
                <div>
                    <label for="edit_pin_exam_type" class="block text-white font-medium mb-2">Exam Type *</label>
                    <select name="exam_type" id="edit_pin_exam_type" required 
                            class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Exam Type</option>
                        <option value="BECE">BECE</option>
                        <option value="WASSCE">WASSCE</option>
                    </select>
                </div>
                
                <div class="flex gap-4">
                    <button type="submit" class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white py-3 px-6 rounded-xl font-semibold hover:from-blue-600 hover:to-blue-700 transition-all transform hover:scale-105">
                        <i class="fas fa-save mr-2"></i>Update Pin
                    </button>
                    <button type="button" onclick="closeEditPinModal()" class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-xl font-semibold hover:bg-gray-700 transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toggle Pin Used Status Form -->
<form id="togglePinUsedForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="toggle_pin_used">
    <input type="hidden" name="pin_id" id="toggle_pin_id">
    <input type="hidden" name="is_used" id="toggle_pin_is_used">
</form>

<!-- Add Pins Modal -->
<div id="addPinsModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white/10 backdrop-blur-lg border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-white">Add WAEC Pins to Inventory</h3>
                <button onclick="closeAddPinsModal()" class="text-gray-400 hover:text-white text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="add_pins">
                
                <div class="bg-blue-500/10 border border-blue-500/30 rounded-xl p-4 mb-4">
                    <h4 class="text-blue-300 font-semibold mb-2"><i class="fas fa-info-circle mr-2"></i>Format Instructions</h4>
                    <p class="text-sm text-blue-200 mb-2">Enter pins with serial number and 12-digit PIN:</p>
                    <ul class="text-xs text-blue-200 space-y-1 ml-4 list-disc">
                        <li>Format: SERIAL|PIN or SERIAL PIN (separated by pipe or space)</li>
                        <li>Or just PIN (12 digits) - serial number will be optional</li>
                        <li>One pin per line</li>
                        <li>PIN must be exactly 12 digits</li>
                    </ul>
                    <p class="text-xs text-blue-200 mt-2">Examples:<br>
                    <code>SERIAL123|123456789012<br>SERIAL456 123456789013<br>123456789014</code></p>
                </div>
                
                <div>
                    <label for="add_exam_type" class="block text-white font-medium mb-2">Exam Type *</label>
                    <select name="exam_type" id="add_exam_type" required 
                            class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Exam Type</option>
                        <option value="BECE">BECE</option>
                        <option value="WASSCE">WASSCE</option>
                    </select>
                </div>
                
                <div>
                    <label for="add_pins_text" class="block text-white font-medium mb-2">Pins (Serial Number | PIN) *</label>
                    <div class="flex items-center gap-2">
                        <textarea name="pins" id="add_pins_text" rows="10" required 
                                  class="flex-1 w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm"
                                  placeholder="Enter pins with serial number and 12-digit PIN:&#10;SERIAL123|123456789012&#10;SERIAL456 123456789013&#10;123456789014"></textarea>
                        <button type="button" onclick="copyTextareaContent('add_pins_text')" class="px-3 py-2 bg-blue-500/20 text-blue-400 hover:bg-blue-500/30 rounded-lg transition-colors" title="Copy pins">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <p class="text-gray-400 text-sm mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        PIN must be exactly 12 digits. Duplicate pins will be automatically skipped.
                    </p>
                </div>
                
                <div class="flex gap-4">
                    <button type="submit" class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white py-3 px-6 rounded-xl font-semibold hover:from-blue-600 hover:to-blue-700 transition-all transform hover:scale-105">
                        <i class="fas fa-plus mr-2"></i>Add Pins to Inventory
                    </button>
                    <button type="button" onclick="closeAddPinsModal()" class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-xl font-semibold hover:bg-gray-700 transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Send Pins Modal -->
<div id="sendPinsModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white/10 backdrop-blur-lg border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 id="modalOrderRef" class="text-2xl font-bold text-white"></h3>
                <button onclick="closeSendPinsModal()" class="text-gray-400 hover:text-white text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="sendPinsForm" method="POST" class="space-y-6">
                <input type="hidden" name="action" value="send_pins">
                <input type="hidden" id="modalOrderId" name="order_id">
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-white font-medium mb-2">Customer</label>
                        <div id="modalCustomer" class="text-gray-300"></div>
                    </div>
                    <div>
                        <label class="block text-white font-medium mb-2">Contact</label>
                        <div id="modalContact" class="text-gray-300"></div>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-white font-medium mb-2">Exam Type</label>
                        <div id="modalExamType" class="text-gray-300"></div>
                    </div>
                    <div>
                        <label class="block text-white font-medium mb-2">Quantity</label>
                        <div id="modalQuantity" class="text-gray-300"></div>
                    </div>
                </div>
                
                <div>
                    <label for="pins" class="block text-white font-medium mb-2">Pin Codes (Serial Number | PIN)</label>
                    <div class="flex items-center gap-2">
                        <textarea id="pins" 
                                  name="pins" 
                                  rows="6"
                                  class="flex-1 w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all font-mono text-sm"
                                  placeholder="Enter pins with serial number and 12-digit PIN (one per line):&#10;&#10;Format Options:&#10;SERIAL123|123456789012&#10;SERIAL456 123456789013&#10;123456789014&#10;&#10;Example:&#10;ABC123|123456789012&#10;XYZ789|987654321098"
                                  required></textarea>
                        <button type="button" onclick="copyTextareaContent('pins')" class="px-3 py-2 bg-blue-500/20 text-blue-400 hover:bg-blue-500/30 rounded-lg transition-colors" title="Copy pins">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <div class="bg-blue-500/10 border border-blue-500/30 rounded-lg p-3 mt-2">
                        <p class="text-blue-200 text-sm font-semibold mb-2">
                            <i class="fas fa-info-circle mr-1"></i>How to Enter Pins:
                        </p>
                        <ul class="text-blue-200 text-xs space-y-1 ml-4 list-disc">
                            <li><strong>With Serial Number:</strong> Enter as <code class="bg-blue-900/50 px-1 rounded">SERIAL|PIN</code> or <code class="bg-blue-900/50 px-1 rounded">SERIAL PIN</code> (separated by pipe | or space)</li>
                            <li><strong>PIN Only:</strong> Just enter the 12-digit PIN</li>
                            <li><strong>One pin per line</strong> - each pin on its own line</li>
                            <li><strong>PIN must be exactly 12 digits</strong></li>
                        </ul>
                        <p class="text-blue-200 text-xs mt-2 font-semibold">Example:</p>
                        <pre class="text-blue-200 text-xs mt-1 bg-blue-900/30 p-2 rounded font-mono">ABC123|123456789012
XYZ789|987654321098
123456789014</pre>
                    </div>
                </div>
                
                <div>
                    <label for="admin_notes" class="block text-white font-medium mb-2">Admin Notes (Optional)</label>
                    <textarea id="admin_notes" 
                              name="admin_notes" 
                              rows="3"
                              class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                              placeholder="Add any notes about this order..."></textarea>
                </div>
                
                <button type="submit" class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white py-3 px-6 rounded-xl font-semibold hover:from-green-600 hover:to-green-700 transition-all transform hover:scale-105">
                    <i class="fas fa-paper-plane mr-2"></i>Send Pins to Customer
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function openSendPinsModal(orderId, orderRef, examType, quantity, customerName, customerPhone, customerEmail) {
    document.getElementById('modalOrderId').value = orderId;
    document.getElementById('modalOrderRef').textContent = 'Send Pins - ' + orderRef;
    document.getElementById('modalCustomer').textContent = customerName;
    document.getElementById('modalContact').textContent = customerPhone + ' / ' + customerEmail;
    document.getElementById('modalExamType').textContent = examType;
    document.getElementById('modalQuantity').textContent = quantity + ' pin(s)';
    
    document.getElementById('sendPinsModal').classList.remove('hidden');
}

function closeSendPinsModal() {
    document.getElementById('sendPinsModal').classList.add('hidden');
    document.getElementById('sendPinsForm').reset();
}

function copyTextareaContent(textareaId) {
    const textarea = document.getElementById(textareaId);
    if (textarea) {
        const text = textarea.value.trim();
        if (!text) {
            showCopyNotification('No content to copy', 'error');
            return;
        }
        
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(() => {
                showCopyNotification('Pins copied to clipboard!');
            }).catch(err => {
                console.error('Failed to copy:', err);
                showCopyNotification('Failed to copy', 'error');
            });
        } else {
            textarea.select();
            try {
                document.execCommand('copy');
                showCopyNotification('Pins copied to clipboard!');
            } catch (err) {
                console.error('Failed to copy:', err);
                showCopyNotification('Failed to copy', 'error');
            }
        }
    }
}

function showCopyNotification(message, type = 'success') {
    const existing = document.getElementById('copy-notification');
    if (existing) {
        existing.remove();
    }
    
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

function openAddPinsModal() {
    document.getElementById('addPinsModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeAddPinsModal() {
    document.getElementById('addPinsModal').classList.add('hidden');
    document.body.style.overflow = '';
    document.getElementById('add_pins_text').value = '';
    document.getElementById('add_exam_type').value = '';
}

function copyText(text, elementId) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
            showCopyNotification('Copied to clipboard!');
            if (elementId) {
                const element = document.getElementById(elementId);
                if (element) {
                    const originalColor = element.style.color;
                    element.style.color = '#10b981';
                    setTimeout(() => {
                        element.style.color = originalColor;
                    }, 500);
                }
            }
        }).catch(err => {
            console.error('Failed to copy:', err);
            showCopyNotification('Failed to copy', 'error');
        });
    } else {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.select();
        
        try {
            document.execCommand('copy');
            showCopyNotification('Copied to clipboard!');
            if (elementId) {
                const element = document.getElementById(elementId);
                if (element) {
                    const originalColor = element.style.color;
                    element.style.color = '#10b981';
                    setTimeout(() => {
                        element.style.color = originalColor;
                    }, 500);
                }
            }
        } catch (err) {
            console.error('Failed to copy:', err);
            showCopyNotification('Failed to copy', 'error');
        } finally {
            document.body.removeChild(textarea);
        }
    }
}

function openEditPinModal(pin) {
    document.getElementById('edit_pin_id').value = pin.id;
    document.getElementById('edit_serial_number').value = pin.serial_number || '';
    document.getElementById('edit_pin_code').value = pin.pin_code || '';
    document.getElementById('edit_pin_exam_type').value = pin.exam_type || '';
    document.getElementById('editPinModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeEditPinModal() {
    document.getElementById('editPinModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function togglePinUsedStatus(id, isUsed) {
    const action = isUsed == 1 ? 'mark as used' : 'mark as available';
    if (confirm(`Are you sure you want to ${action} this pin?`)) {
        document.getElementById('toggle_pin_id').value = id;
        document.getElementById('toggle_pin_is_used').value = isUsed;
        document.getElementById('togglePinUsedForm').submit();
    }
}

// Close modal when clicking outside
window.addEventListener('click', function(event) {
    const addModal = document.getElementById('addPinsModal');
    const editModal = document.getElementById('editPinModal');
    if (event.target === addModal) {
        closeAddPinsModal();
    }
    if (event.target === editModal) {
        closeEditPinModal();
    }
});
</script>

<?php 
// Note: Footer is included by admin/index.php, so we don't include it here
// require_once '../includes/footer.php'; 
?>
