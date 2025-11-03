<?php
require_once '../config.php';
require_once '../app/classes/AdminAuth.php';

$adminAuth = new AdminAuth($conn);
if (!$adminAuth->isAuthenticated()) {
    header('Location: admin_login.php');
    exit;
}

// Page metadata (used by header include via router)
$page_title = 'Agent Pricing Rules';
$page_description = 'Manage custom package pricing for agents and super agents';
?>

<div class="cute-card mb-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h3 class="text-xl font-bold text-dark-primary">Custom Pricing Management</h3>
            <p class="text-dark-secondary">Manage custom package pricing for agents and super agents</p>
        </div>
        <div class="flex space-x-2">
            <button onclick="openAddCustomPricingModal()" class="bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition-colors">
                <i class="fas fa-tag mr-2"></i>Add Custom Price
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table id="agentPricingTable" class="min-w-full divide-y divide-dark-primary bg-dark-secondary text-dark-primary">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left text-dark-secondary">Type</th>
                    <th class="px-4 py-2 text-left text-dark-secondary">Role</th>
                    <th class="px-4 py-2 text-left text-dark-secondary">Network</th>
                    <th class="px-4 py-2 text-left text-dark-secondary">Package Size</th>
                    <th class="px-4 py-2 text-left text-dark-secondary">Price (GHS)</th>
                    <th class="px-4 py-2 text-left text-dark-secondary">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-dark-primary">
                <?php 
                $custom_pricing_query = "SELECT * FROM custom_pricing ORDER BY network_type, user_role, package_size_gb";
                $custom_pricing_result = mysqli_query($conn, $custom_pricing_query);
                if ($custom_pricing_result && mysqli_num_rows($custom_pricing_result) > 0):
                    while ($custom_row = mysqli_fetch_assoc($custom_pricing_result)): ?>
                <tr>
                    <td class="px-4 py-2">
                        <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <i class="fas fa-tag mr-1"></i>Custom
                        </span>
                    </td>
                    <td class="px-4 py-2">
                        <span class="px-2 py-1 rounded-full text-xs font-medium
                            <?php 
                            $role = $custom_row['user_role'];
                            // Handle role values (agent, super_agent, customer)
                            if ($role === 'agent') {
                                echo 'bg-blue-100 text-blue-800';
                            } elseif ($role === 'super_agent') {
                                echo 'bg-purple-100 text-purple-800';
                            } elseif ($role === 'customer') {
                                echo 'bg-green-100 text-green-800';
                            } else {
                                echo 'bg-gray-100 text-gray-800';
                            }
                            ?>">
                            <?php 
                            $role = $custom_row['user_role'];
                            // Handle role values (agent, super_agent, customer)
                            if ($role === 'agent') {
                                echo 'Agent';
                            } elseif ($role === 'super_agent') {
                                echo 'Super Agent';
                            } elseif ($role === 'customer') {
                                echo 'Customer';
                            } else {
                                echo ucfirst(str_replace('_', ' ', $role));
                            }
                            ?>
                        </span>
                    </td>
                    <td class="px-4 py-2">
                        <span class="px-2 py-1 rounded-full text-xs font-medium
                            <?php 
                            switch($custom_row['network_type']) {
                                case 'mtn': echo 'bg-yellow-100 text-yellow-800'; break;
                                case 'telecel': echo 'bg-red-100 text-red-800'; break;
                                case 'airtel_tigo': echo 'bg-orange-100 text-orange-800'; break;
                                case 'all': echo 'bg-gray-100 text-gray-800'; break;
                                default: echo 'bg-gray-100 text-gray-100';
                            }
                            ?>">
                            <?= $custom_row['network_type'] === 'all' ? 'All Networks' : strtoupper($custom_row['network_type']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-2"><?= $custom_row['package_size'] ?></td>
                    <td class="px-4 py-2"><?= number_format($custom_row['cost'], 2) ?></td>
                    <td class="px-4 py-2">
                        <button onclick="editCustomPricing(<?= $custom_row['id'] ?>)" class="px-3 py-1 bg-blue-100 text-blue-800 rounded-lg text-sm hover:bg-blue-200 transition-all mr-2">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </button>
                        <button onclick="deleteCustomPricing(<?= $custom_row['id'] ?>)" class="px-3 py-1 bg-red-100 text-red-800 rounded-lg text-sm hover:bg-red-200 transition-all">
                            <i class="fas fa-trash mr-1"></i>Delete
                        </button>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Custom Pricing Modal Functions (ported from dashboard)
function openAddCustomPricingModal() {
    const existingModal = document.getElementById('addCustomPricingModal');
    if (existingModal) existingModal.remove();
    const modalHTML = `
        <div id="addCustomPricingModal" class="fixed inset-0 bg-black bg-opacity-50 z-50">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="bg-dark-secondary rounded-2xl p-6 w-full max-w-md border border-dark-primary">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-dark-primary">Add Custom Pricing</h3>
                        <button onclick="closeAddCustomPricingModal()" class="text-dark-secondary hover:text-dark-primary">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    <form id="addCustomPricingForm" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-2 text-dark-secondary">Package Size</label>
                            <input type="text" id="custom_package_size" class="w-full rounded-xl p-3 bg-dark-tertiary border border-dark-primary text-dark-primary placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500" placeholder="e.g., 1GB, 2GB, 5GB" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2 text-dark-secondary">Price (GHS)</label>
                            <input type="number" step="0.01" id="custom_cost" class="w-full rounded-xl p-3 bg-dark-tertiary border border-dark-primary text-dark-primary placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2 text-dark-secondary">Network</label>
                            <select id="custom_network_type" class="w-full rounded-xl p-3 bg-dark-tertiary border border-dark-primary text-dark-primary focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                <option value="all">All Networks</option>
                                <option value="mtn">MTN</option>
                                <option value="telecel">Telecel</option>
                                <option value="airtel_tigo">AirtelTigo</option>
                                <option value="big_time">Big-Time</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2 text-dark-secondary">Role</label>
                            <select id="custom_user_role" class="w-full rounded-xl p-3 bg-dark-tertiary border border-dark-primary text-dark-primary focus:border-blue-500 focus:ring-1 focus:ring-blue-500" required>
                                <option value="">Select Role</option>
                                <option value="agent">Agent</option>
                                <option value="super_agent">Super Agent</option>
                                <option value="customer">Customer</option>
                            </select>
                        </div>
                        <div class="flex space-x-3">
                            <button type="button" onclick="closeAddCustomPricingModal()" class="flex-1 bg-gray-600 text-white py-3 rounded-xl hover:bg-gray-700 transition-colors">
                                <i class="fas fa-times mr-2"></i>Cancel
                            </button>
                            <button type="button" onclick="addCustomPricing()" class="flex-1 bg-green-600 text-white py-3 rounded-xl hover:bg-green-700 transition-colors">
                                <i class="fas fa-plus mr-2"></i>Add Custom Price
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>`;
    document.body.insertAdjacentHTML('beforeend', modalHTML);
}
function closeAddCustomPricingModal() {
    const modal = document.getElementById('addCustomPricingModal');
    if (modal) modal.remove();
}
function addCustomPricing() {
    const formData = new FormData();
    formData.append('action', 'add_pricing');
    formData.append('package_size', document.getElementById('custom_package_size').value);
    formData.append('cost', document.getElementById('custom_cost').value);
    formData.append('network_type', document.getElementById('custom_network_type').value);
    formData.append('user_role', document.getElementById('custom_user_role').value);
    fetch('pages/custom_pricing_management.php', { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            closeAddCustomPricingModal();
            setTimeout(() => location.reload(), 1000);
        } else {
            showMessage(data.message || 'Failed to add custom pricing', 'error');
        }
    })
    .catch(error => {
        console.error('Error adding custom pricing:', error);
        showMessage('Error adding custom pricing', 'error');
    });
}
function editCustomPricing(id) {
    fetch(`pages/get_custom_pricing_details.php?id=${id}`)
        .then(async response => {
            const text = await response.text();
            console.log('Raw response:', text); // Debug log
            let data;
            try { 
                data = JSON.parse(text); 
            } catch (e) {
                console.error('JSON parse error:', e);
                console.error('Response text:', text);
                throw new Error(`Invalid JSON response: ${text.substring(0, 100)}...`);
            }
            if (!response.ok) {
                throw new Error(`HTTP ${response.status} ${response.statusText}`);
            }
            if (!data.success) {
                throw new Error(data.message || 'Failed to fetch pricing details');
            }
            return data;
        })
        .then(data => {
            openEditCustomPricingModal(data.pricing);
        })
        .catch(error => {
            console.error('Error fetching pricing details:', error);
            showMessage(`Error fetching pricing details: ${error.message}`, 'error');
        });
}
function openEditCustomPricingModal(pricing) {
    const existingModal = document.getElementById('editCustomPricingModal');
    if (existingModal) existingModal.remove();
    const modalHTML = `
        <div id="editCustomPricingModal" class="fixed inset-0 bg-black bg-opacity-50 z-50">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="bg-dark-secondary rounded-2xl p-6 w-full max-w-md border border-dark-primary">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-dark-primary">Edit Custom Pricing</h3>
                        <button onclick="closeEditCustomPricingModal()" class="text-dark-secondary hover:text-dark-primary">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    <form id="editCustomPricingForm" class="space-y-4">
                        <input type="hidden" id="edit_pricing_id" value="${pricing.id}">
                        <div>
                            <label class="block text-sm font-medium mb-2 text-dark-secondary">Package Size</label>
                            <input type="text" id="edit_package_size" class="w-full rounded-xl p-3 bg-dark-tertiary border border-dark-primary text-dark-primary placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500" value="${pricing.package_size}" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2 text-dark-secondary">Price (GHS)</label>
                            <input type="number" step="0.01" id="edit_cost" class="w-full rounded-xl p-3 bg-dark-tertiary border border-dark-primary text-dark-primary placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500" value="${pricing.cost}" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2 text-dark-secondary">Network</label>
                            <select id="edit_network_type" class="w-full rounded-xl p-3 bg-dark-tertiary border border-dark-primary text-dark-primary focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                <option value="all" ${pricing.network_type === 'all' ? 'selected' : ''}>All Networks</option>
                                <option value="mtn" ${pricing.network_type === 'mtn' ? 'selected' : ''}>MTN</option>
                                <option value="telecel" ${pricing.network_type === 'telecel' ? 'selected' : ''}>Telecel</option>
                                <option value="airtel_tigo" ${pricing.network_type === 'airtel_tigo' ? 'selected' : ''}>AirtelTigo</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2 text-dark-secondary">Role</label>
                            <select id="edit_user_role" class="w-full rounded-xl p-3 bg-dark-tertiary border border-dark-primary text-dark-primary focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                <option value="agent" ${pricing.user_role === 'agent' ? 'selected' : ''}>Agent</option>
                                <option value="super_agent" ${pricing.user_role === 'super_agent' ? 'selected' : ''}>Super Agent</option>
                                <option value="customer" ${pricing.user_role === 'customer' ? 'selected' : ''}>Customer</option>
                            </select>
                        </div>
                        <div class="flex space-x-3">
                            <button type="button" onclick="closeEditCustomPricingModal()" class="flex-1 bg-gray-600 text-white py-3 rounded-xl hover:bg-gray-700 transition-colors">
                                <i class="fas fa-times mr-2"></i>Cancel
                            </button>
                            <button type="button" onclick="updateCustomPricing()" class="flex-1 bg-blue-600 text-white py-3 rounded-xl hover:bg-blue-700 transition-colors">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>`;
    document.body.insertAdjacentHTML('beforeend', modalHTML);
}
function closeEditCustomPricingModal() { const m = document.getElementById('editCustomPricingModal'); if (m) m.remove(); }
function updateCustomPricing() {
    const formData = new FormData();
    formData.append('action', 'update_pricing');
    formData.append('pricing_id', document.getElementById('edit_pricing_id').value);
    formData.append('package_size', document.getElementById('edit_package_size').value);
    formData.append('cost', document.getElementById('edit_cost').value);
    formData.append('network_type', document.getElementById('edit_network_type').value);
    formData.append('user_role', document.getElementById('edit_user_role').value);
    fetch('pages/custom_pricing_management.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => { 
            if (data.success) { 
                showMessage(data.message, 'success'); 
                closeEditCustomPricingModal(); 
                setTimeout(() => location.reload(), 1000);
            } else { 
                showMessage(data.message || 'Failed to update custom pricing', 'error'); 
            } 
        })
        .catch(error => {
            console.error('Error updating custom pricing:', error);
            showMessage('Error updating custom pricing', 'error');
        });
}
function deleteCustomPricing(id) {
    if(!confirm('Are you sure you want to delete this custom pricing? This action cannot be undone.')) return;
    const formData = new FormData();
    formData.append('action', 'delete_pricing');
    formData.append('pricing_id', id);
    fetch('pages/custom_pricing_management.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => { 
            if (data.success) { 
                showMessage(data.message, 'success'); 
                setTimeout(() => location.reload(), 1000);
            } else { 
                showMessage(data.message || 'Failed to delete custom pricing', 'error'); 
            } 
        })
        .catch(error => {
            console.error('Error deleting custom pricing:', error);
            showMessage('Error deleting custom pricing', 'error');
        });
}

// Message display function (matching admin dashboard style)
function showMessage(message, type) {
    const messageDiv = document.createElement('div');
    messageDiv.className = `fixed top-20 left-1/2 transform -translate-x-1/2 z-50 max-w-md w-full mx-4`;
    messageDiv.innerHTML = `
        <div class="bg-${type === 'success' ? 'green' : 'red'}-50 border border-${type === 'success' ? 'green' : 'red'}-200 text-${type === 'success' ? 'green' : 'red'}-700 px-4 py-3 rounded-xl shadow-lg flex items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} mr-3"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(messageDiv);
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        messageDiv.style.opacity = '0';
        messageDiv.style.transform = 'translate(-50%, -100%)';
        setTimeout(() => messageDiv.remove(), 300);
    }, 5000);
}
</script>

