<?php
// Services Management Page for Admin - Enhanced Version
// Note: Header is included by admin/index.php, so we don't include it here

// Handle form submissions
$success_message = '';
$error_message = '';

// Add new service
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'add_service') {
    $service_name = trim($_POST['service_name']);
    $service_description = trim($_POST['service_description']);
    $service_type = isset($_POST['service_type']) ? trim($_POST['service_type']) : 'service';
    $service_icon = trim($_POST['service_icon']);
    $service_color = trim($_POST['service_color']);
    $sort_order = intval($_POST['sort_order']);
    
    if (!empty($service_name)) {
        $stmt = $conn->prepare("INSERT INTO services (service_name, service_description, service_type, service_icon, service_color, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("sssssi", $service_name, $service_description, $service_type, $service_icon, $service_color, $sort_order);
        
        if ($stmt->execute()) {
            $success_message = "Service '{$service_name}' added successfully!";
        } else {
            $error_message = "Error adding service: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Service name is required.";
    }
}

// Edit service
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'edit_service') {
    $service_id = intval($_POST['service_id']);
    $service_name = trim($_POST['service_name']);
    $service_description = trim($_POST['service_description']);
    $service_type = isset($_POST['service_type']) ? trim($_POST['service_type']) : 'service';
    $service_icon = trim($_POST['service_icon']);
    $service_color = trim($_POST['service_color']);
    $sort_order = intval($_POST['sort_order']);
    
    if (!empty($service_name)) {
        $stmt = $conn->prepare("UPDATE services SET service_name = ?, service_description = ?, service_type = ?, service_icon = ?, service_color = ?, sort_order = ? WHERE id = ?");
        $stmt->bind_param("sssssii", $service_name, $service_description, $service_type, $service_icon, $service_color, $sort_order, $service_id);
        
        if ($stmt->execute()) {
            $success_message = "Service updated successfully!";
        } else {
            $error_message = "Error updating service: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Service name is required.";
    }
}

// Delete service
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'delete_service') {
    $service_id = intval($_POST['service_id']);
    
    // Check if service has packages
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM service_packages WHERE service_id = ?");
    $check_stmt->bind_param("i", $service_id);
    $check_stmt->execute();
    $count = $check_stmt->get_result()->fetch_assoc()['count'];
    $check_stmt->close();
    
    if ($count > 0) {
        $error_message = "Cannot delete service with existing packages. Please delete all packages first.";
    } else {
        $stmt = $conn->prepare("DELETE FROM services WHERE id = ?");
        $stmt->bind_param("i", $service_id);
        
        if ($stmt->execute()) {
            $success_message = "Service deleted successfully!";
        } else {
            $error_message = "Error deleting service: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Add new package
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'add_package') {
    $service_id = intval($_POST['service_id']);
    $package_name = trim($_POST['package_name']);
    $package_description = trim($_POST['package_description']);
    $price = floatval($_POST['price']);
    $duration = trim($_POST['duration']);
    $requirements = trim($_POST['requirements']);
    $sort_order = intval($_POST['package_sort_order']);
    
    if (!empty($service_id) && !empty($package_name) && $price > 0) {
        $stmt = $conn->prepare("INSERT INTO service_packages (service_id, package_name, package_description, price, duration, requirements, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("issdssi", $service_id, $package_name, $package_description, $price, $duration, $requirements, $sort_order);
        
        if ($stmt->execute()) {
            $success_message = "Package '{$package_name}' added successfully!";
        } else {
            $error_message = "Error adding package: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Service, package name, and valid price are required.";
    }
}

// Edit package
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'edit_package') {
    $package_id = intval($_POST['package_id']);
    $service_id = intval($_POST['service_id']);
    $package_name = trim($_POST['package_name']);
    $package_description = trim($_POST['package_description']);
    $price = floatval($_POST['price']);
    $duration = trim($_POST['duration']);
    $requirements = trim($_POST['requirements']);
    $sort_order = intval($_POST['package_sort_order']);
    
    if (!empty($package_name) && $price > 0) {
        $stmt = $conn->prepare("UPDATE service_packages SET service_id = ?, package_name = ?, package_description = ?, price = ?, duration = ?, requirements = ?, sort_order = ? WHERE id = ?");
		$stmt->bind_param("issdssii", $service_id, $package_name, $package_description, $price, $duration, $requirements, $sort_order, $package_id);
        
        if ($stmt->execute()) {
            $success_message = "Package updated successfully!";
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
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM subscription_orders WHERE package_id = ?");
    $check_stmt->bind_param("i", $package_id);
    $check_stmt->execute();
    $count = $check_stmt->get_result()->fetch_assoc()['count'];
    $check_stmt->close();
    
    if ($count > 0) {
        $error_message = "Cannot delete package with existing orders. You can deactivate it instead.";
    } else {
        $stmt = $conn->prepare("DELETE FROM service_packages WHERE id = ?");
        $stmt->bind_param("i", $package_id);
        
        if ($stmt->execute()) {
            $success_message = "Package deleted successfully!";
        } else {
            $error_message = "Error deleting package: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Toggle service status
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'toggle_service') {
    $service_id = intval($_POST['service_id']);
    $is_active = intval($_POST['is_active']);
    
    $stmt = $conn->prepare("UPDATE services SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $is_active, $service_id);
    
    if ($stmt->execute()) {
        $success_message = "Service status updated successfully!";
    } else {
        $error_message = "Error updating service status: " . $stmt->error;
    }
    $stmt->close();
}

// Toggle package status
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'toggle_package') {
    $package_id = intval($_POST['package_id']);
    $is_active = intval($_POST['is_active']);
    
    $stmt = $conn->prepare("UPDATE service_packages SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $is_active, $package_id);
    
    if ($stmt->execute()) {
        $success_message = "Package status updated successfully!";
    } else {
        $error_message = "Error updating package status: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch all services with their packages
$services_query = "SELECT s.*, 
    (SELECT COUNT(*) FROM service_packages sp WHERE sp.service_id = s.id) as package_count,
    (SELECT COUNT(*) FROM service_packages sp WHERE sp.service_id = s.id AND sp.is_active = 1) as active_package_count
    FROM services s 
    ORDER BY s.sort_order, s.service_name";
$services_result = mysqli_query($conn, $services_query);
?>

<style>
    /* Force all labels to be white - override tech.css */
    label {
        color: #ffffff !important;
    }
    
    .rotate-180 {
        transform: rotate(180deg);
        transition: transform 0.3s ease;
    }
    
    .transition-transform {
        transition: transform 0.3s ease;
    }
</style>

<div class="max-w-7xl mx-auto p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">
            <i class="fas fa-cogs mr-3"></i>Services & Packages Management
        </h1>
        <p class="text-gray-400">Complete management system for your digital services and subscription packages</p>
    </div>

    <!-- Messages -->
    <?php if (!empty($success_message)): ?>
        <div class="bg-green-500/10 border border-green-500/30 text-green-300 px-4 py-3 rounded-xl mb-6 flex items-center animate-pulse">
            <i class="fas fa-check-circle mr-3 text-lg"></i>
            <span><?= htmlspecialchars($success_message) ?></span>
            <button onclick="this.parentElement.remove()" class="ml-auto text-green-400 hover:text-green-300 text-xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-300 px-4 py-3 rounded-xl mb-6 flex items-center animate-pulse">
            <i class="fas fa-exclamation-circle mr-3 text-lg"></i>
            <span><?= htmlspecialchars($error_message) ?></span>
            <button onclick="this.parentElement.remove()" class="ml-auto text-red-400 hover:text-red-300 text-xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <button onclick="showAddServiceModal()" class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white p-6 rounded-2xl transition-all transform hover:scale-105 flex items-center justify-center">
            <i class="fas fa-plus-circle mr-3 text-2xl"></i>
            <div class="text-left">
                <div class="font-bold text-lg">Add New Service</div>
                <div class="text-sm opacity-90">Create a new service</div>
            </div>
                </button>
        
        <button onclick="showAddPackageModal()" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white p-6 rounded-2xl transition-all transform hover:scale-105 flex items-center justify-center">
            <i class="fas fa-box-open mr-3 text-2xl"></i>
            <div class="text-left">
                <div class="font-bold text-lg">Add New Package</div>
                <div class="text-sm opacity-90">Create a new package</div>
            </div>
        </button>
        
        <button onclick="window.location.href='../services.php'" class="bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 text-white p-6 rounded-2xl transition-all transform hover:scale-105 flex items-center justify-center">
            <i class="fas fa-eye mr-3 text-2xl"></i>
            <div class="text-left">
                <div class="font-bold text-lg">Preview Frontend</div>
                <div class="text-sm opacity-90">View services page</div>
                </div>
                </button>
        </div>

        <!-- Quick Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <?php
            $total_services = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM services"))['count'];
            $active_services = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM services WHERE is_active = 1"))['count'];
            $total_packages = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM service_packages"))['count'];
            $active_packages = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM service_packages WHERE is_active = 1"))['count'];
            ?>
            
        <div class="bg-gradient-to-br from-blue-500/10 to-blue-600/10 border border-blue-500/30 rounded-xl p-6 text-center">
            <div class="text-4xl font-bold text-blue-400 mb-2"><?= $total_services ?></div>
            <div class="text-gray-300 font-medium">Total Services</div>
                </div>
        <div class="bg-gradient-to-br from-green-500/10 to-green-600/10 border border-green-500/30 rounded-xl p-6 text-center">
            <div class="text-4xl font-bold text-green-400 mb-2"><?= $active_services ?></div>
            <div class="text-gray-300 font-medium">Active Services</div>
                </div>
        <div class="bg-gradient-to-br from-purple-500/10 to-purple-600/10 border border-purple-500/30 rounded-xl p-6 text-center">
            <div class="text-4xl font-bold text-purple-400 mb-2"><?= $total_packages ?></div>
            <div class="text-gray-300 font-medium">Total Packages</div>
                </div>
        <div class="bg-gradient-to-br from-yellow-500/10 to-yellow-600/10 border border-yellow-500/30 rounded-xl p-6 text-center">
            <div class="text-4xl font-bold text-yellow-400 mb-2"><?= $active_packages ?></div>
            <div class="text-gray-300 font-medium">Active Packages</div>
        </div>
    </div>

    <!-- Services List -->
    <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center">
            <div class="w-10 h-10 bg-orange-500/20 rounded-lg flex items-center justify-center mr-3">
                <i class="fas fa-list text-orange-400"></i>
            </div>
            <h3 class="text-xl font-semibold text-white">All Services & Packages</h3>
            </div>
            <div class="text-gray-400 text-sm">
                <?= mysqli_num_rows($services_result) ?> services
            </div>
        </div>
        
        <div class="space-y-4">
            <?php if (mysqli_num_rows($services_result) == 0): ?>
                <div class="text-center py-12">
                    <i class="fas fa-inbox text-gray-600 text-6xl mb-4"></i>
                    <p class="text-gray-400 text-lg">No services found. Click "Add New Service" to get started!</p>
                </div>
            <?php else: ?>
            <?php while ($service = mysqli_fetch_assoc($services_result)): ?>
                    <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden hover:border-white/20 transition-all">
                    <!-- Service Header -->
                    <div class="p-4 border-b border-white/10">
                            <div class="flex items-center justify-between flex-wrap gap-4">
                                <div class="flex items-center flex-1">
                                    <div class="w-14 h-14 rounded-lg flex items-center justify-center mr-4" style="background: linear-gradient(135deg, <?= htmlspecialchars($service['service_color']) ?>, <?= htmlspecialchars($service['service_color']) ?>cc);">
                                        <i class="<?= htmlspecialchars($service['service_icon']) ?> text-white text-xl"></i>
                                </div>
                                <div>
                                        <h4 class="text-lg font-semibold text-white"><?= htmlspecialchars($service['service_name']) ?></h4>
                                        <p class="text-gray-400 text-sm">
                                            <?= $service['active_package_count'] ?> active / <?= $service['package_count'] ?> total packages
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                <span class="px-3 py-1 rounded-full text-xs font-medium <?= $service['is_active'] ? 'bg-green-500/20 text-green-400' : 'bg-gray-500/20 text-gray-400' ?>">
                                    <?= $service['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                                    <button onclick="editService(<?= $service['id'] ?>)" class="px-3 py-2 bg-blue-500/20 text-blue-400 rounded-lg hover:bg-blue-500/30 transition-colors" title="Edit Service">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to <?= $service['is_active'] ? 'deactivate' : 'activate' ?> this service?')">
                                        <input type="hidden" name="action" value="toggle_service">
                                        <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                                        <input type="hidden" name="is_active" value="<?= $service['is_active'] ? 0 : 1 ?>">
                                        <button type="submit" class="px-3 py-2 rounded-lg transition-colors <?= $service['is_active'] ? 'bg-yellow-500/20 text-yellow-400 hover:bg-yellow-500/30' : 'bg-green-500/20 text-green-400 hover:bg-green-500/30' ?>" title="<?= $service['is_active'] ? 'Deactivate' : 'Activate' ?> Service">
                                            <i class="fas fa-<?= $service['is_active'] ? 'pause' : 'play' ?>"></i>
                                        </button>
                                    </form>
                                    <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this service? This cannot be undone!')">
                                        <input type="hidden" name="action" value="delete_service">
                                        <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                                        <button type="submit" class="px-3 py-2 bg-red-500/20 text-red-400 rounded-lg hover:bg-red-500/30 transition-colors" title="Delete Service">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    <button onclick="toggleServiceDetails(<?= $service['id'] ?>)" class="px-3 py-2 text-gray-400 hover:text-white transition-all">
                                        <i class="fas fa-chevron-down transition-transform" id="chevron-<?= $service['id'] ?>"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Service Details (Collapsible) -->
                    <div id="service-details-<?= $service['id'] ?>" class="hidden">
                            <?php if (!empty($service['service_description'])): ?>
                                <div class="p-4 border-b border-white/10 bg-white/5">
                                    <p class="text-gray-300"><?= nl2br(htmlspecialchars($service['service_description'])) ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Packages -->
                            <div class="p-4">
                                <div class="flex items-center justify-between mb-4">
                                    <h5 class="text-white font-semibold">Packages</h5>
                                    <button onclick="showAddPackageModal(<?= $service['id'] ?>)" class="px-4 py-2 bg-green-500/20 text-green-400 rounded-lg hover:bg-green-500/30 transition-colors text-sm font-medium">
                                        <i class="fas fa-plus mr-2"></i>Add Package
                                </button>
                        </div>
                        
                                <?php
                                $packages_query = "SELECT * FROM service_packages WHERE service_id = ? ORDER BY sort_order, package_name";
                                $packages_stmt = $conn->prepare($packages_query);
                                $packages_stmt->bind_param("i", $service['id']);
                                $packages_stmt->execute();
                                $packages_result = $packages_stmt->get_result();
                                
                                if (mysqli_num_rows($packages_result) == 0):
                                ?>
                                    <div class="text-center py-8 bg-white/5 rounded-lg">
                                        <i class="fas fa-box text-gray-600 text-3xl mb-2"></i>
                                        <p class="text-gray-400">No packages yet. Add one to get started!</p>
                                    </div>
                                <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead>
                                        <tr class="border-b border-white/10">
                                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Package Name</th>
                                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Price</th>
                                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Duration</th>
                                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Requirements</th>
                                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                                                    <th class="text-left py-3 px-4 text-gray-400 font-medium">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                                <?php while ($package = mysqli_fetch_assoc($packages_result)): ?>
                                                    <tr class="border-b border-white/5 hover:bg-white/5">
                                                        <td class="py-3 px-4">
                                                            <div class="text-white font-medium"><?= htmlspecialchars($package['package_name']) ?></div>
                                                            <?php if (!empty($package['package_description'])): ?>
                                                                <div class="text-gray-400 text-xs"><?= htmlspecialchars($package['package_description']) ?></div>
                                                            <?php endif; ?>
                                                        </td>
                                                <td class="py-3 px-4 text-green-400 font-semibold">GHC <?= number_format($package['price'], 2) ?></td>
                                                        <td class="py-3 px-4 text-gray-300"><?= htmlspecialchars($package['duration'] ?: 'N/A') ?></td>
                                                        <td class="py-3 px-4 text-gray-300 text-sm"><?= htmlspecialchars($package['requirements'] ?: 'None') ?></td>
                                                <td class="py-3 px-4">
                                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?= $package['is_active'] ? 'bg-green-500/20 text-green-400' : 'bg-gray-500/20 text-gray-400' ?>">
                                                        <?= $package['is_active'] ? 'Active' : 'Inactive' ?>
                                                    </span>
                                                </td>
                                                <td class="py-3 px-4">
                                                            <div class="flex space-x-1">
                                                                <button onclick="editPackage(<?= $package['id'] ?>)" class="px-2 py-1 bg-blue-500/20 text-blue-400 rounded hover:bg-blue-500/30 transition-colors" title="Edit Package">
                                                                    <i class="fas fa-edit text-sm"></i>
                                                                </button>
                                                                <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to <?= $package['is_active'] ? 'deactivate' : 'activate' ?> this package?')">
                                                        <input type="hidden" name="action" value="toggle_package">
                                                        <input type="hidden" name="package_id" value="<?= $package['id'] ?>">
                                                        <input type="hidden" name="is_active" value="<?= $package['is_active'] ? 0 : 1 ?>">
                                                                    <button type="submit" class="px-2 py-1 rounded transition-colors <?= $package['is_active'] ? 'bg-yellow-500/20 text-yellow-400 hover:bg-yellow-500/30' : 'bg-green-500/20 text-green-400 hover:bg-green-500/30' ?>" title="<?= $package['is_active'] ? 'Deactivate' : 'Activate' ?> Package">
                                                                        <i class="fas fa-<?= $package['is_active'] ? 'pause' : 'play' ?> text-sm"></i>
                                                                    </button>
                                                                </form>
                                                                <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this package? This cannot be undone!')">
                                                                    <input type="hidden" name="action" value="delete_package">
                                                                    <input type="hidden" name="package_id" value="<?= $package['id'] ?>">
                                                                    <button type="submit" class="px-2 py-1 bg-red-500/20 text-red-400 rounded hover:bg-red-500/30 transition-colors" title="Delete Package">
                                                                        <i class="fas fa-trash text-sm"></i>
                                                        </button>
                                                    </form>
                                                            </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                                <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Service Modal Placeholder -->
<div id="modalContainer"></div>

<script>
function toggleServiceDetails(serviceId) {
    const details = document.getElementById('service-details-' + serviceId);
    const chevron = document.getElementById('chevron-' + serviceId);
    
    if (details.classList.contains('hidden')) {
        details.classList.remove('hidden');
        chevron.classList.add('rotate-180');
    } else {
        details.classList.add('hidden');
        chevron.classList.remove('rotate-180');
    }
}

function showAddServiceModal() {
    const modal = `
        <div id="serviceModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4" onclick="closeModal(event)">
            <div class="bg-slate-900 border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-2xl font-bold text-white">
                        <i class="fas fa-plus-circle mr-2 text-blue-400"></i>Add New Service
                    </h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-white text-2xl">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add_service">
                    
                    <div>
                        <label class="block text-white font-medium mb-2">Service Name *</label>
                        <input type="text" name="service_name" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="e.g., Netflix, Spotify, etc." required>
                    </div>
                    
                    <div>
                        <label class="block text-white font-medium mb-2">Description</label>
                        <textarea name="service_description" rows="3" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Enter a brief description of the service"></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-white font-medium mb-2">Service Type *</label>
                        <select name="service_type" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                            <option value="service">One-Time Service</option>
                            <option value="subscription">Subscription (Recurring)</option>
                        </select>
                        <p class="text-gray-400 text-xs mt-1">Subscriptions go to subscription_orders table, one-time services go to service_orders table</p>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-white font-medium mb-2">Icon Class *</label>
                            <input type="text" name="service_icon" id="iconInput" value="fas fa-star" onkeyup="updateIconPreview()" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="e.g., fas fa-music">
                            <p class="text-gray-400 text-xs mt-1">
                                <a href="https://fontawesome.com/icons" target="_blank" class="text-blue-400 hover:underline">Browse FontAwesome icons</a>
                            </p>
                        </div>
                        
                        <div>
                            <label class="block text-white font-medium mb-2">Preview</label>
                            <div class="w-full h-12 bg-white/10 border border-white/20 rounded-lg flex items-center justify-center">
                                <i id="iconPreview" class="fas fa-star text-white text-2xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-white font-medium mb-2">Color *</label>
                            <input type="color" name="service_color" value="#3b82f6" class="w-full h-12 bg-white/10 border border-white/20 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-white font-medium mb-2">Sort Order</label>
                            <input type="number" name="sort_order" value="0" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="text-gray-400 text-xs mt-1">Lower numbers appear first</p>
                        </div>
                    </div>
                    
                    <div class="flex gap-4 pt-4">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white py-3 px-6 rounded-lg font-semibold hover:from-blue-600 hover:to-blue-700 transition-all">
                            <i class="fas fa-save mr-2"></i>Add Service
                        </button>
                        <button type="button" onclick="closeModal()" class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-700 transition-all">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    `;
    document.getElementById('modalContainer').innerHTML = modal;
    document.body.style.overflow = 'hidden';
}

function showAddPackageModal(preselectedServiceId = null) {
    const modal = `
        <div id="packageModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4" onclick="closeModal(event)">
            <div class="bg-slate-900 border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-2xl font-bold text-white">
                        <i class="fas fa-box-open mr-2 text-green-400"></i>Add New Package
                    </h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-white text-2xl">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add_package">
                    
                    <div>
                        <label class="block text-white font-medium mb-2">Service *</label>
                        <select name="service_id" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-green-500" required>
                            <option value="">Select Service</option>
<?php 
                            $services_for_select = mysqli_query($conn, "SELECT * FROM services ORDER BY service_name");
                            while ($service = mysqli_fetch_assoc($services_for_select)):
                            ?>
                                <option value="<?= $service['id'] ?>" ${preselectedServiceId == <?= $service['id'] ?> ? 'selected' : ''}><?= htmlspecialchars($service['service_name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-white font-medium mb-2">Package Name *</label>
                        <input type="text" name="package_name" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="e.g., Premium Plan, Basic Plan" required>
                    </div>
                    
                    <div>
                        <label class="block text-white font-medium mb-2">Description</label>
                        <textarea name="package_description" rows="2" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Brief package description"></textarea>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-white font-medium mb-2">Price (GHC) *</label>
                            <input type="number" name="price" step="0.01" min="0" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="0.00" required>
                        </div>
                        
                        <div>
                            <label class="block text-white font-medium mb-2">Duration</label>
                            <input type="text" name="duration" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="e.g., 1 Month, 1 Year">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-white font-medium mb-2">Requirements</label>
                        <input type="text" name="requirements" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="e.g., Email address, Phone number">
                        <p class="text-gray-400 text-xs mt-1">What information is needed from the customer?</p>
                    </div>
                    
                    <div>
                        <label class="block text-white font-medium mb-2">Sort Order</label>
                        <input type="number" name="package_sort_order" value="0" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        <p class="text-gray-400 text-xs mt-1">Lower numbers appear first</p>
                    </div>
                    
                    <div class="flex gap-4 pt-4">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-green-500 to-green-600 text-white py-3 px-6 rounded-lg font-semibold hover:from-green-600 hover:to-green-700 transition-all">
                            <i class="fas fa-save mr-2"></i>Add Package
                        </button>
                        <button type="button" onclick="closeModal()" class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-700 transition-all">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    `;
    document.getElementById('modalContainer').innerHTML = modal;
    document.body.style.overflow = 'hidden';
}

function editService(serviceId) {
    // Fetch service data via AJAX
    fetch(`ajax/get_service_details.php?id=${serviceId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const service = data.service;
                const modal = `
                    <div id="serviceModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4" onclick="closeModal(event)">
                        <div class="bg-slate-900 border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
                            <div class="flex items-center justify-between mb-6">
                                <h3 class="text-2xl font-bold text-white">
                                    <i class="fas fa-edit mr-2 text-blue-400"></i>Edit Service
                                </h3>
                                <button onclick="closeModal()" class="text-gray-400 hover:text-white text-2xl">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            
                            <form method="POST" class="space-y-4">
                                <input type="hidden" name="action" value="edit_service">
                                <input type="hidden" name="service_id" value="${service.id}">
                                
                                <div>
                                    <label class="block text-white font-medium mb-2">Service Name *</label>
                                    <input type="text" name="service_name" value="${service.service_name || ''}" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                </div>
                                
                                <div>
                                    <label class="block text-white font-medium mb-2">Description</label>
                                    <textarea name="service_description" rows="3" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">${service.service_description || ''}</textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-white font-medium mb-2">Service Type *</label>
                                    <select name="service_type" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                        <option value="service" ${service.service_type === 'service' ? 'selected' : ''}>One-Time Service</option>
                                        <option value="subscription" ${service.service_type === 'subscription' ? 'selected' : ''}>Subscription (Recurring)</option>
                                    </select>
                                    <p class="text-gray-400 text-xs mt-1">Subscriptions go to subscription_orders table, one-time services go to service_orders table</p>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-white font-medium mb-2">Icon Class *</label>
                                        <input type="text" name="service_icon" id="iconInput" value="${service.service_icon || 'fas fa-star'}" onkeyup="updateIconPreview()" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-white font-medium mb-2">Preview</label>
                                        <div class="w-full h-12 bg-white/10 border border-white/20 rounded-lg flex items-center justify-center">
                                            <i id="iconPreview" class="${service.service_icon || 'fas fa-star'} text-white text-2xl"></i>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-white font-medium mb-2">Color *</label>
                                        <input type="color" name="service_color" value="${service.service_color || '#3b82f6'}" class="w-full h-12 bg-white/10 border border-white/20 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-white font-medium mb-2">Sort Order</label>
                                        <input type="number" name="sort_order" value="${service.sort_order || 0}" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                </div>
                                
                                <div class="flex gap-4 pt-4">
                                    <button type="submit" class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white py-3 px-6 rounded-lg font-semibold hover:from-blue-600 hover:to-blue-700 transition-all">
                                        <i class="fas fa-save mr-2"></i>Update Service
                                    </button>
                                    <button type="button" onclick="closeModal()" class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-700 transition-all">
                                        <i class="fas fa-times mr-2"></i>Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                `;
                document.getElementById('modalContainer').innerHTML = modal;
                document.body.style.overflow = 'hidden';
            } else {
                alert('Error loading service details');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading service details');
        });
}

function editPackage(packageId) {
    // Fetch package data via AJAX
    fetch(`ajax/get_package_details.php?id=${packageId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const pkg = data.package;
                const modal = `
                    <div id="packageModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4" onclick="closeModal(event)">
                        <div class="bg-slate-900 border border-white/20 rounded-2xl p-8 max-w-2xl w-full max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
                            <div class="flex items-center justify-between mb-6">
                                <h3 class="text-2xl font-bold text-white">
                                    <i class="fas fa-edit mr-2 text-green-400"></i>Edit Package
                                </h3>
                                <button onclick="closeModal()" class="text-gray-400 hover:text-white text-2xl">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            
                            <form method="POST" class="space-y-4">
                                <input type="hidden" name="action" value="edit_package">
                                <input type="hidden" name="package_id" value="${pkg.id}">
                                
                                <div>
                                    <label class="block text-white font-medium mb-2">Service *</label>
                                    <select name="service_id" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-green-500" required>
                                        ${data.services.map(s => `<option value="${s.id}" ${s.id == pkg.service_id ? 'selected' : ''}>${s.service_name}</option>`).join('')}
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-white font-medium mb-2">Package Name *</label>
                                    <input type="text" name="package_name" value="${pkg.package_name || ''}" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500" required>
                                </div>
                                
                                <div>
                                    <label class="block text-white font-medium mb-2">Description</label>
                                    <textarea name="package_description" rows="2" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500">${pkg.package_description || ''}</textarea>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-white font-medium mb-2">Price (GHC) *</label>
                                        <input type="number" name="price" step="0.01" min="0" value="${pkg.price || 0}" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500" required>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-white font-medium mb-2">Duration</label>
                                        <input type="text" name="duration" value="${pkg.duration || ''}" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500">
                                    </div>
                                </div>
                                
                                <div>
                                    <label class="block text-white font-medium mb-2">Requirements</label>
                                    <input type="text" name="requirements" value="${pkg.requirements || ''}" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500">
                                </div>
                                
                                <div>
                                    <label class="block text-white font-medium mb-2">Sort Order</label>
                                    <input type="number" name="package_sort_order" value="${pkg.sort_order || 0}" class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                                </div>
                                
                                <div class="flex gap-4 pt-4">
                                    <button type="submit" class="flex-1 bg-gradient-to-r from-green-500 to-green-600 text-white py-3 px-6 rounded-lg font-semibold hover:from-green-600 hover:to-green-700 transition-all">
                                        <i class="fas fa-save mr-2"></i>Update Package
                                    </button>
                                    <button type="button" onclick="closeModal()" class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-700 transition-all">
                                        <i class="fas fa-times mr-2"></i>Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                `;
                document.getElementById('modalContainer').innerHTML = modal;
                document.body.style.overflow = 'hidden';
            } else {
                alert('Error loading package details');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading package details');
        });
}

function closeModal(event) {
    if (!event || event.target.id === 'serviceModal' || event.target.id === 'packageModal') {
        document.getElementById('modalContainer').innerHTML = '';
        document.body.style.overflow = '';
    }
}

function updateIconPreview() {
    const iconClass = document.getElementById('iconInput').value;
    document.getElementById('iconPreview').className = iconClass + ' text-white text-2xl';
}
</script>
