<?php
// Complaints Management Page Content

// Set page variables for header
$page_title = 'Complaints Management';
$page_description = 'Manage and respond to customer complaints';

$message = '';
$messageType = '';

// Handle form submission for updating complaint status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $complaint_id = intval($_POST['complaint_id']);
        $status = trim($_POST['status']);
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        
        $stmt = $conn->prepare("UPDATE complaints SET status = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("ssi", $status, $admin_notes, $complaint_id);
            if ($stmt->execute()) {
                $message = "Complaint status updated successfully.";
                $messageType = 'success';
            } else {
                $message = "Failed to update complaint status.";
                $messageType = 'error';
            }
            $stmt->close();
        } else {
            $message = "Database error occurred.";
            $messageType = 'error';
        }
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
$whereConditions = [];
$params = [];
$paramTypes = '';

if ($status_filter) {
    $whereConditions[] = "status = ?";
    $params[] = $status_filter;
    $paramTypes .= 's';
}

if ($search) {
    $whereConditions[] = "(account_name LIKE ? OR complaint_text LIKE ? OR contact LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $paramTypes .= 'sss';
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get complaints
$complaints_query = "SELECT * FROM complaints $whereClause ORDER BY created_at DESC";
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $complaints_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $paramTypes, ...$params);
        mysqli_stmt_execute($stmt);
        $complaints_result = mysqli_stmt_get_result($stmt);
    } else {
        $complaints_result = false;
    }
} else {
    $complaints_result = mysqli_query($conn, $complaints_query);
}

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_complaints,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_complaints,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_complaints,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_complaints
    FROM complaints";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-7xl mx-auto">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold dark-text-primary mb-2">
                <i class="fas fa-exclamation-triangle text-red-500 mr-3"></i>Complaints Management
            </h1>
            <p class="dark-text-muted">Manage and respond to customer complaints</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($message): ?>
        <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200' ?>">
            <div class="flex items-center">
                <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-2"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="dark-card rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-list text-blue-500 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium dark-text-muted">Total Complaints</p>
                        <p class="text-2xl font-bold dark-text-primary"><?= $stats['total_complaints'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="dark-card rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-clock text-yellow-500 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium dark-text-muted">Pending</p>
                        <p class="text-2xl font-bold text-yellow-600"><?= $stats['pending_complaints'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="dark-card rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-spinner text-blue-500 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium dark-text-muted">In Progress</p>
                        <p class="text-2xl font-bold text-blue-600"><?= $stats['in_progress_complaints'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="dark-card rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium dark-text-muted">Resolved</p>
                        <p class="text-2xl font-bold text-green-600"><?= $stats['resolved_complaints'] ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="dark-card rounded-lg shadow-md mb-8">
            <div class="px-6 py-4 border-b dark-border">
                <h2 class="text-lg font-semibold dark-text-primary">
                    <i class="fas fa-filter mr-2"></i>Filters
                </h2>
            </div>
            <div class="p-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="status" class="block text-sm font-medium dark-text-primary mb-2">Status</label>
                        <select id="status" name="status" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">All Status</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="in_progress" <?= $status_filter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="resolved" <?= $status_filter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                            <option value="closed" <?= $status_filter === 'closed' ? 'selected' : '' ?>>Closed</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="search" class="block text-sm font-medium dark-text-primary mb-2">Search</label>
                        <input type="text" id="search" name="search" value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Search by account name, complaint, or contact" 
                               class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="flex items-end space-x-2">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md font-medium">
                            <i class="fas fa-search mr-2"></i>Filter
                        </button>
                        <a href="?page=complaints" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md font-medium">
                            <i class="fas fa-times mr-2"></i>Clear
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Complaints Table -->
        <div class="dark-card rounded-lg shadow-md">
            <div class="px-6 py-4 border-b dark-border">
                <h2 class="text-lg font-semibold dark-text-primary">
                    <i class="fas fa-list mr-2"></i>Complaints List
                </h2>
            </div>
            <div class="p-6">
                <?php if (mysqli_num_rows($complaints_result) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y dark-border">
                        <thead class="bg-dark-primary">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium dark-text-muted uppercase tracking-wider">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium dark-text-muted uppercase tracking-wider">Account Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium dark-text-muted uppercase tracking-wider">Contact</th>
                                <th class="px-6 py-3 text-left text-xs font-medium dark-text-muted uppercase tracking-wider">Network</th>
                                <th class="px-6 py-3 text-left text-xs font-medium dark-text-muted uppercase tracking-wider">Complaint</th>
                                <th class="px-6 py-3 text-left text-xs font-medium dark-text-muted uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium dark-text-muted uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium dark-text-muted uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-dark-secondary divide-y dark-border">
                            <?php while ($complaint = mysqli_fetch_assoc($complaints_result)): ?>
                            <tr class="hover:bg-dark-tertiary">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium dark-text-primary">
                                    #<?= $complaint['id'] ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm dark-text-primary">
                                    <?= htmlspecialchars($complaint['account_name']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm dark-text-muted">
                                    <?= htmlspecialchars($complaint['contact']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm dark-text-muted">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full
                                        <?php 
                                        switch($complaint['network']) {
                                            case 'MTN': echo 'bg-yellow-100 text-yellow-800'; break;
                                            case 'Telecel': echo 'bg-red-100 text-red-800'; break;
                                            case 'AirtelTigo': echo 'bg-orange-100 text-orange-800'; break;
                                            default: echo 'bg-gray-100 text-gray-800';
                                        }
                                        ?>">
                                        <?= htmlspecialchars($complaint['network']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm dark-text-muted max-w-xs">
                                    <div class="truncate" title="<?= htmlspecialchars($complaint['complaint_text']) ?>">
                                        <?= htmlspecialchars(substr($complaint['complaint_text'], 0, 50)) ?><?= strlen($complaint['complaint_text']) > 50 ? '...' : '' ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        <?php 
                                        switch($complaint['status']) {
                                            case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                            case 'in_progress': echo 'bg-blue-100 text-blue-800'; break;
                                            case 'resolved': echo 'bg-green-100 text-green-800'; break;
                                            case 'closed': echo 'bg-gray-100 text-gray-800'; break;
                                            default: echo 'bg-gray-100 text-gray-800';
                                        }
                                        ?>">
                                        <?= ucfirst(str_replace('_', ' ', $complaint['status'])) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm dark-text-muted">
                                    <?= date('M j, Y', strtotime($complaint['created_at'])) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="openComplaintModal(<?= htmlspecialchars(json_encode($complaint)) ?>)" 
                                            class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-8">
                    <i class="fas fa-inbox dark-text-muted text-4xl mb-4"></i>
                    <p class="dark-text-muted">No complaints found</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Complaint Modal -->
<div id="complaintModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900">Complaint Details</h3>
                    <button onclick="closeComplaintModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <div class="px-6 py-4">
                <div id="complaintDetails"></div>
                
                <!-- Update Status Form -->
                <form method="POST" class="mt-6 border-t border-gray-200 pt-6">
                    <input type="hidden" id="modal_complaint_id" name="complaint_id">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="modal_status" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select id="modal_status" name="status" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="pending">Pending</option>
                                <option value="in_progress">In Progress</option>
                                <option value="resolved">Resolved</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="modal_admin_notes" class="block text-sm font-medium text-gray-700 mb-2">Admin Notes</label>
                            <textarea id="modal_admin_notes" name="admin_notes" rows="3" 
                                      class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                      placeholder="Add notes about this complaint..."></textarea>
                        </div>
                    </div>
                    
                    <div class="mt-4 flex justify-end space-x-3">
                        <button type="button" onclick="closeComplaintModal()" 
                                class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-md font-medium">
                            Cancel
                        </button>
                        <button type="submit" name="update_status" 
                                class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md font-medium">
                            <i class="fas fa-save mr-2"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openComplaintModal(complaint) {
    const modal = document.getElementById('complaintModal');
    const details = document.getElementById('complaintDetails');
    
    details.innerHTML = `
        <div class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Account Name</label>
                    <p class="text-sm text-gray-900">${complaint.account_name}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Contact</label>
                    <p class="text-sm text-gray-900">${complaint.contact}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Network</label>
                    <p class="text-sm text-gray-900">${complaint.network}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Data Volume</label>
                    <p class="text-sm text-gray-900">${complaint.data_volume}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Time</label>
                    <p class="text-sm text-gray-900">${complaint.time}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Date</label>
                    <p class="text-sm text-gray-900">${complaint.date}</p>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Complaint Details</label>
                <p class="text-sm text-gray-900 bg-gray-50 p-3 rounded-md">${complaint.complaint_text}</p>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Current Status</label>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                    ${complaint.status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                      complaint.status === 'in_progress' ? 'bg-blue-100 text-blue-800' :
                      complaint.status === 'resolved' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">
                    ${complaint.status.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())}
                </span>
            </div>
            
            ${complaint.admin_notes ? `
            <div>
                <label class="block text-sm font-medium text-gray-700">Admin Notes</label>
                <p class="text-sm text-gray-900 bg-blue-50 p-3 rounded-md">${complaint.admin_notes}</p>
            </div>
            ` : ''}
        </div>
    `;
    
    // Set form values
    document.getElementById('modal_complaint_id').value = complaint.id;
    document.getElementById('modal_status').value = complaint.status;
    document.getElementById('modal_admin_notes').value = complaint.admin_notes || '';
    
    modal.classList.remove('hidden');
}

function closeComplaintModal() {
    document.getElementById('complaintModal').classList.add('hidden');
}
</script>
