<?php
// DSTV Packages Management Page for Admin
// Note: Header is included by admin/index.php, so we don't include it here

// Handle form submissions
$success_message = '';
$error_message = '';

// Add new package
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'add_package') {
    $package_name = trim($_POST['package_name']);
    $package_description = trim($_POST['package_description'] ?? '');
    $price = floatval($_POST['price']);
    $sort_order = intval($_POST['sort_order'] ?? 0);
    
    if (!empty($package_name) && $price > 0) {
        $stmt = $conn->prepare("INSERT INTO dstv_packages (package_name, package_description, price, sort_order, is_active) VALUES (?, ?, ?, ?, 1)");
        $stmt->bind_param("ssdi", $package_name, $package_description, $price, $sort_order);
        
        if ($stmt->execute()) {
            $success_message = "DSTV Package '{$package_name}' added successfully!";
        } else {
            $error_message = "Error adding package: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Package name and valid price are required.";
    }
}

// Edit package
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'edit_package') {
    $package_id = intval($_POST['package_id']);
    $package_name = trim($_POST['package_name']);
    $package_description = trim($_POST['package_description'] ?? '');
    $price = floatval($_POST['price']);
    $sort_order = intval($_POST['sort_order'] ?? 0);
    
    if (!empty($package_name) && $price > 0) {
        $stmt = $conn->prepare("UPDATE dstv_packages SET package_name = ?, package_description = ?, price = ?, sort_order = ? WHERE id = ?");
        $stmt->bind_param("ssdii", $package_name, $package_description, $price, $sort_order, $package_id);
        
        if ($stmt->execute()) {
            $success_message = "DSTV Package updated successfully!";
        } else {
            $error_message = "Error updating package: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Package name and valid price are required.";
    }
}

// Delete package
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'delete_package') {
    $package_id = intval($_POST['package_id']);
    
    // Check if package has orders
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM dstv_orders WHERE dstv_package = (SELECT package_name FROM dstv_packages WHERE id = ?)");
    $check_stmt->bind_param("i", $package_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $check_stmt->close();
    
    if ($count > 0) {
        $error_message = "Cannot delete package with existing orders (" . $count . " orders). You can deactivate it instead.";
    } else {
        $stmt = $conn->prepare("DELETE FROM dstv_packages WHERE id = ?");
        $stmt->bind_param("i", $package_id);
        
        if ($stmt->execute()) {
            $success_message = "DSTV Package deleted successfully!";
        } else {
            $error_message = "Error deleting package: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Toggle package status
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'toggle_package') {
    $package_id = intval($_POST['package_id']);
    $is_active = intval($_POST['is_active']);
    
    $stmt = $conn->prepare("UPDATE dstv_packages SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $is_active, $package_id);
    
    if ($stmt->execute()) {
        $success_message = "Package status updated successfully!";
    } else {
        $error_message = "Error updating package status: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch all DSTV packages
$packages_query = "SELECT dp.*, 
    (SELECT COUNT(*) FROM dstv_orders WHERE dstv_package = dp.package_name) as order_count
    FROM dstv_packages dp 
    ORDER BY dp.sort_order, dp.package_name";
$packages_result = mysqli_query($conn, $packages_query);

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_packages,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_packages,
    SUM(price) as total_value,
    AVG(price) as average_price
    FROM dstv_packages";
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
            <i class="fas fa-tv mr-2 text-red-400"></i>DSTV Packages Management
        </h1>
        <p class="text-gray-400">Manage DSTV subscription packages and pricing</p>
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
                <div class="w-12 h-12 bg-red-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-tv text-red-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['total_packages'] ?? 0) ?></div>
                    <div class="text-gray-400 text-sm">Total Packages</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-check-circle text-green-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= number_format($stats['active_packages'] ?? 0) ?></div>
                    <div class="text-gray-400 text-sm">Active Packages</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-purple-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-money-bill-wave text-purple-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white">GHC <?= number_format($stats['average_price'] ?? 0, 2) ?></div>
                    <div class="text-gray-400 text-sm">Average Price</div>
                </div>
            </div>
        </div>

        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center mr-4">
                    <i class="fas fa-shopping-cart text-blue-400"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-white"><?= number_format(mysqli_num_rows(mysqli_query($conn, "SELECT COUNT(*) FROM dstv_orders"))) ?></div>
                    <div class="text-gray-400 text-sm">Total Orders</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Package Button -->
    <div class="mb-6">
        <button onclick="showAddPackageModal()" class="bg-red-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-red-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>Add New DSTV Package
        </button>
    </div>

    <!-- Packages Table -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
        <h3 class="text-xl font-semibold text-white mb-6">DSTV Packages</h3>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-white/10">
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Package Name</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Description</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Price</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Sort Order</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Orders</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($packages_result) > 0): ?>
                        <?php while ($package = mysqli_fetch_assoc($packages_result)): ?>
                            <tr class="border-b border-white/5 hover:bg-white/5">
                                <td class="py-3 px-4">
                                    <div class="text-white font-medium"><?= htmlspecialchars($package['package_name']) ?></div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="text-gray-300 text-sm"><?= htmlspecialchars($package['package_description'] ?: 'N/A') ?></div>
                                </td>
                                <td class="py-3 px-4 text-green-400 font-semibold">GHC <?= number_format($package['price'], 2) ?></td>
                                <td class="py-3 px-4 text-gray-300"><?= htmlspecialchars($package['sort_order']) ?></td>
                                <td class="py-3 px-4 text-gray-300"><?= number_format($package['order_count'] ?? 0) ?></td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?= $package['is_active'] ? 'bg-green-500/20 text-green-400' : 'bg-gray-500/20 text-gray-400' ?>">
                                        <?= $package['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex gap-2">
                                        <button onclick="showEditPackageModal(<?= $package['id'] ?>, '<?= htmlspecialchars(addslashes($package['package_name'])) ?>', '<?= htmlspecialchars(addslashes($package['package_description'] ?? '')) ?>', <?= $package['price'] ?>, <?= $package['sort_order'] ?>)" 
                                                class="px-3 py-1 bg-blue-500/20 text-blue-400 hover:bg-blue-500/30 rounded-lg font-medium transition-colors text-sm">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </button>
                                        <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to <?= $package['is_active'] ? 'deactivate' : 'activate' ?> this package?');">
                                            <input type="hidden" name="action" value="toggle_package">
                                            <input type="hidden" name="package_id" value="<?= $package['id'] ?>">
                                            <input type="hidden" name="is_active" value="<?= $package['is_active'] ? 0 : 1 ?>">
                                            <button type="submit" class="px-3 py-1 <?= $package['is_active'] ? 'bg-yellow-500/20 text-yellow-400 hover:bg-yellow-500/30' : 'bg-green-500/20 text-green-400 hover:bg-green-500/30' ?> rounded-lg font-medium transition-colors text-sm">
                                                <i class="fas fa-<?= $package['is_active'] ? 'eye-slash' : 'eye' ?> mr-1"></i><?= $package['is_active'] ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                        <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this package? This action cannot be undone.');">
                                            <input type="hidden" name="action" value="delete_package">
                                            <input type="hidden" name="package_id" value="<?= $package['id'] ?>">
                                            <button type="submit" class="px-3 py-1 bg-red-500/20 text-red-400 hover:bg-red-500/30 rounded-lg font-medium transition-colors text-sm">
                                                <i class="fas fa-trash mr-1"></i>Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="py-8 text-center text-gray-400">
                                <i class="fas fa-tv text-4xl mb-4 block"></i>
                                <p>No DSTV packages found. Add your first package to get started.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Package Modal -->
<div id="addPackageModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-bold text-white">
                <i class="fas fa-plus mr-2 text-red-400"></i>Add New DSTV Package
            </h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-white text-2xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="add_package">
            
            <div>
                <label class="block text-white font-medium mb-2">Package Name *</label>
                <input type="text" name="package_name" required
                       placeholder="e.g., DSTV Premium"
                       class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>
            
            <div>
                <label class="block text-white font-medium mb-2">Description</label>
                <textarea name="package_description" rows="3"
                          placeholder="Package description (optional)"
                          class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500"></textarea>
            </div>
            
            <div>
                <label class="block text-white font-medium mb-2">Price (GHC) *</label>
                <input type="number" name="price" step="0.01" min="0" required
                       placeholder="0.00"
                       class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>
            
            <div>
                <label class="block text-white font-medium mb-2">Sort Order</label>
                <input type="number" name="sort_order" min="0" value="0"
                       placeholder="0"
                       class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500">
                <p class="text-gray-400 text-xs mt-1">Lower numbers appear first</p>
            </div>
            
            <div class="flex gap-4 pt-4">
                <button type="submit" class="flex-1 bg-red-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-red-700 transition-colors">
                    <i class="fas fa-save mr-2"></i>Add Package
                </button>
                <button type="button" onclick="closeModal()" class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-700 transition-colors">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Package Modal -->
<div id="editPackageModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-bold text-white">
                <i class="fas fa-edit mr-2 text-blue-400"></i>Edit DSTV Package
            </h3>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-white text-2xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="edit_package">
            <input type="hidden" name="package_id" id="edit_package_id">
            
            <div>
                <label class="block text-white font-medium mb-2">Package Name *</label>
                <input type="text" name="package_name" id="edit_package_name" required
                       class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>
            
            <div>
                <label class="block text-white font-medium mb-2">Description</label>
                <textarea name="package_description" id="edit_package_description" rows="3"
                          class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500"></textarea>
            </div>
            
            <div>
                <label class="block text-white font-medium mb-2">Price (GHC) *</label>
                <input type="number" name="price" id="edit_package_price" step="0.01" min="0" required
                       class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>
            
            <div>
                <label class="block text-white font-medium mb-2">Sort Order</label>
                <input type="number" name="sort_order" id="edit_package_sort_order" min="0"
                       class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>
            
            <div class="flex gap-4 pt-4">
                <button type="submit" class="flex-1 bg-blue-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                    <i class="fas fa-save mr-2"></i>Update Package
                </button>
                <button type="button" onclick="closeEditModal()" class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-700 transition-colors">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function showAddPackageModal() {
    document.getElementById('addPackageModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('addPackageModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function showEditPackageModal(id, name, description, price, sortOrder) {
    document.getElementById('edit_package_id').value = id;
    document.getElementById('edit_package_name').value = name;
    document.getElementById('edit_package_description').value = description || '';
    document.getElementById('edit_package_price').value = price;
    document.getElementById('edit_package_sort_order').value = sortOrder || 0;
    document.getElementById('editPackageModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeEditModal() {
    document.getElementById('editPackageModal').classList.add('hidden');
    document.body.style.overflow = '';
}

// Close modal when clicking outside
window.addEventListener('click', function(event) {
    const addModal = document.getElementById('addPackageModal');
    const editModal = document.getElementById('editPackageModal');
    if (event.target === addModal) {
        closeModal();
    }
    if (event.target === editModal) {
        closeEditModal();
    }
});
</script>


