<?php
// Balance History Admin Page Content
require_once '../config.php';

// Set page variables for header
$page_title = 'Balance History';
$page_description = 'View and manage agent balance history and transactions';

date_default_timezone_set('GMT');

// Get filter parameters
$filterAgentId = isset($_GET['agent_id']) ? (int)$_GET['agent_id'] : '';
$filterStartDate = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$filterEndDate = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$filterReason = isset($_GET['reason']) ? $_GET['reason'] : '';

// Build WHERE clause
$whereConditions = [];
$params = [];
$paramTypes = '';

if ($filterAgentId) {
    $whereConditions[] = "bh.agent_id = ?";
    $params[] = $filterAgentId;
    $paramTypes .= 'i';
}

if ($filterStartDate && $filterEndDate) {
    $whereConditions[] = "DATE(bh.created_at) BETWEEN ? AND ?";
    $params[] = $filterStartDate;
    $params[] = $filterEndDate;
    $paramTypes .= 'ss';
} elseif ($filterStartDate) {
    $whereConditions[] = "DATE(bh.created_at) >= ?";
    $params[] = $filterStartDate;
    $paramTypes .= 's';
} elseif ($filterEndDate) {
    $whereConditions[] = "DATE(bh.created_at) <= ?";
    $params[] = $filterEndDate;
    $paramTypes .= 's';
}

if ($filterReason) {
    $whereConditions[] = "bh.reason = ?";
    $params[] = $filterReason;
    $paramTypes .= 's';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Add 3-day limit to WHERE clause if no specific date filters are provided
if ($filterStartDate === '' && $filterEndDate === '') {
    $whereConditions[] = "bh.created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)";
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Prepare and execute query
    $query = "
    SELECT 
        bh.id,
        bh.agent_id,
        bh.change_amount,
        bh.balance_after,
        (bh.balance_after - bh.change_amount) as balance_before,
        bh.reason,
        bh.ref_id,
        bh.beneficiary_number,
        bh.created_at,
        a.username,
        a.role
    FROM balance_history bh
    LEFT JOIN agents a ON bh.agent_id = a.id
    $whereClause
    ORDER BY bh.created_at DESC
";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($paramTypes, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get all agents for dropdown
$agentsQuery = "SELECT id, username, role FROM agents ORDER BY username";
$agentsResult = mysqli_query($conn, $agentsQuery);
$agents = [];
while ($agent = mysqli_fetch_assoc($agentsResult)) {
    $agents[] = $agent;
}
?>

<!-- Balance History Content -->
<div class="space-y-6">

        <!-- Filters -->
        <div class="bg-gray-800 rounded-lg shadow-lg border border-gray-700 p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4 text-gray-100">Filters</h2>
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
                <div class="flex items-center">
                    <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                    <p class="text-blue-800 text-sm">
                        <strong>Note:</strong> Only balance history records from the last 3 days are displayed by default. Use date filters to view older records if needed.
                    </p>
                </div>
            </div>
            <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <input type="hidden" name="page" value="balance_history_admin">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Agent</label>
                    <select name="agent_id" class="w-full bg-gray-700 border border-gray-600 text-gray-100 rounded-md px-3 py-2 focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                        <option value="">All Agents</option>
                        <?php foreach ($agents as $agent): ?>
                            <option value="<?= $agent['id'] ?>" <?= $filterAgentId == $agent['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($agent['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Start Date</label>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($filterStartDate) ?>" 
                           class="w-full bg-gray-700 border border-gray-600 text-gray-100 rounded-md px-3 py-2 focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">End Date</label>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($filterEndDate) ?>" 
                           class="w-full bg-gray-700 border border-gray-600 text-gray-100 rounded-md px-3 py-2 focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">Reason</label>
                    <select name="reason" class="w-full bg-gray-700 border border-gray-600 text-gray-100 rounded-md px-3 py-2 focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                        <option value="">All Reasons</option>
                        <option value="order" <?= $filterReason === 'order' ? 'selected' : '' ?>>Order</option>
                        <option value="payment" <?= $filterReason === 'payment' ? 'selected' : '' ?>>Payment</option>
                        <option value="manual_adjustment" <?= $filterReason === 'manual_adjustment' ? 'selected' : '' ?>>Manual Adjustment</option>
                    </select>
                </div>
                
                <div class="flex items-end">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded mr-2 transition-colors">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="?page=balance_history_admin" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded transition-colors">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                </div>
            </form>

            <!-- Quick Date Range Buttons -->
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-300 mb-2">Quick Date Ranges:</label>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="setDateRange('today')" class="bg-green-600 hover:bg-green-700 text-white text-sm px-3 py-1 rounded transition-colors">Today</button>
                    <button type="button" onclick="setDateRange('yesterday')" class="bg-green-600 hover:bg-green-700 text-white text-sm px-3 py-1 rounded transition-colors">Yesterday</button>
                    <button type="button" onclick="setDateRange('last7days')" class="bg-green-600 hover:bg-green-700 text-white text-sm px-3 py-1 rounded transition-colors">Last 7 Days</button>
                    <button type="button" onclick="setDateRange('last30days')" class="bg-green-600 hover:bg-green-700 text-white text-sm px-3 py-1 rounded transition-colors">Last 30 Days</button>
                    <button type="button" onclick="setDateRange('thisMonth')" class="bg-green-600 hover:bg-green-700 text-white text-sm px-3 py-1 rounded transition-colors">This Month</button>
                    <button type="button" onclick="setDateRange('lastMonth')" class="bg-green-600 hover:bg-green-700 text-white text-sm px-3 py-1 rounded transition-colors">Last Month</button>
                </div>
            </div>
        </div>

        <!-- Export Button -->
        <div class="mb-4">
            <button onclick="exportToCSV()" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition-colors">
                <i class="fas fa-download mr-2"></i>Export to CSV
            </button>
        </div>

        <!-- Balance History Table -->
        <div class="bg-gray-800 rounded-lg shadow-lg border border-gray-700 overflow-hidden">
            <div class="p-4">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-100">Balance History Records</h3>
                    <div class="flex items-center space-x-2">
                        <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-medium">
                            Showing: <?= $result->num_rows ?> (Last 3 days)
                        </span>
                        <button onclick="exportBalanceHistory()" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded text-sm">
                            <i class="fas fa-download mr-2"></i>Export CSV
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="overflow-x-auto p-4 table-container">
                <table id="balanceHistoryTable" class="min-w-full divide-y divide-gray-700 bg-gray-800 text-gray-100 display" style="width:100%">
                    <thead class="bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Agent</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Change Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Balance Before</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Balance After</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Reason</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Beneficiary Number</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-gray-800 divide-y divide-gray-700">
                        <?php 
                        // Reset result pointer to beginning
                        $result->data_seek(0);
                        while ($row = $result->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-700 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-100"><?= $row['id'] ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-100"><?= htmlspecialchars($row['username']) ?></div>
                                    <div class="text-sm text-gray-400">(<?= ucfirst($row['role']) ?>)</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="<?= $row['change_amount'] >= 0 ? 'text-green-400' : 'text-red-400' ?> font-medium">
                                        <?= $row['change_amount'] >= 0 ? '+' : '' ?><?= number_format($row['change_amount'], 2) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-100 font-medium">
                                    <?= number_format($row['balance_before'], 2) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-100 font-medium">
                                    <?= number_format($row['balance_after'], 2) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                        <?= $row['reason'] === 'order' ? 'bg-red-900/50 text-red-300 border border-red-700' : 
                                            ($row['reason'] === 'payment' ? 'bg-green-900/50 text-green-300 border border-green-700' : 'bg-yellow-900/50 text-yellow-300 border border-yellow-700') ?>">
                                        <?= ucfirst(str_replace('_', ' ', $row['reason'])) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-100">
                                    <?= $row['beneficiary_number'] ? htmlspecialchars($row['beneficiary_number']) : '-' ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-100" data-sort="<?= strtotime($row['created_at']) ?>">
                                    <?php 
                                    $date = new DateTime($row['created_at']);
                                    echo $date->format('M j, Y g:i A');
                                    ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- DataTables CSS - Additional styles for this page -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">

    <style>
    /* DataTables Dark Theme Overrides */
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_processing,
    .dataTables_wrapper .dataTables_paginate {
        color: #f9fafb !important;
    }
    
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        background-color: #374151 !important;
        border-color: #4b5563 !important;
        color: #f9fafb !important;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        color: #f9fafb !important;
        background-color: #374151 !important;
        border-color: #4b5563 !important;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
        background-color: #4b5563 !important;
        color: #f9fafb !important;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background-color: #3b82f6 !important;
        color: white !important;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
        color: #6b7280 !important;
    }
    </style>

    <!-- DataTables JS - Additional scripts for this page -->
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>

    <script>
        function showToast(msg, type = 'success') {
            alert(msg);
        }


        $(document).ready(function() {
            console.log('Initializing Balance History DataTable...');
            
            // Check if jQuery and DataTables are available
            if (typeof $ === 'undefined') {
                console.error('jQuery is not loaded');
                alert('jQuery is not loaded - DataTables cannot initialize');
                return;
            }
            
            if (typeof $.fn.DataTable === 'undefined') {
                console.error('DataTables is not loaded');
                alert('DataTables is not loaded - Please check script includes');
                return;
            }

            // Initialize DataTable with comprehensive features
            try {
                $('#balanceHistoryTable').DataTable({
                    responsive: true,
                    pageLength: 25,
                    order: [[7, 'desc']], // Sort by date descending (column 7)
                    dom: 'Bfrtip',
                    language: {
                        search: "Search:",
                        lengthMenu: "Show _MENU_ entries",
                        info: "Showing _START_ to _END_ of _TOTAL_ entries",
                        paginate: {
                            first: "First",
                            last: "Last",
                            next: "Next",
                            previous: "Previous"
                        }
                    },
                    buttons: [
                        {
                            extend: 'excel',
                            text: 'Export Excel',
                            className: 'btn btn-success',
                            title: 'Balance History Export'
                        },
                        {
                            extend: 'pdf',
                            text: 'Export PDF',
                            className: 'btn btn-danger',
                            title: 'Balance History Export'
                        },
                        {
                            extend: 'csv',
                            text: 'Export CSV',
                            className: 'btn btn-info',
                            title: 'Balance History Export'
                        }
                    ],
                    columnDefs: [
                        {
                            targets: [7], // Date column
                            type: 'date'
                        }
                    ],
                    drawCallback: function() {
                        console.log('DataTable redrawn');
                    }
                });
                
                console.log('Balance History DataTable initialized successfully');
                
                // Add visual indicator that DataTables is working
                $('#balanceHistoryTable').closest('.table-container').prepend('<div class="bg-green-100 text-green-800 p-2 mb-2 rounded">✓ DataTables Active - 25 rows per page</div>');
                
            } catch (error) {
                console.error('Error initializing DataTable:', error);
                $('#balanceHistoryTable').closest('.table-container').prepend('<div class="bg-red-100 text-red-800 p-2 mb-2 rounded">✗ DataTables Failed: ' + error.message + '</div>');
            }
        });

        function setDateRange(range) {
            const today = new Date();
            let startDate = '';
            let endDate = '';

            switch(range) {
                case 'today':
                    startDate = endDate = today.toISOString().split('T')[0];
                    break;
                case 'yesterday':
                    const yesterday = new Date(today);
                    yesterday.setDate(yesterday.getDate() - 1);
                    startDate = endDate = yesterday.toISOString().split('T')[0];
                    break;
                case 'last7days':
                    const last7 = new Date(today);
                    last7.setDate(last7.getDate() - 7);
                    startDate = last7.toISOString().split('T')[0];
                    endDate = today.toISOString().split('T')[0];
                    break;
                case 'last30days':
                    const last30 = new Date(today);
                    last30.setDate(last30.getDate() - 30);
                    startDate = last30.toISOString().split('T')[0];
                    endDate = today.toISOString().split('T')[0];
                    break;
                case 'thisMonth':
                    startDate = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
                    endDate = today.toISOString().split('T')[0];
                    break;
                case 'lastMonth':
                    const lastMonth = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                    startDate = lastMonth.toISOString().split('T')[0];
                    endDate = new Date(today.getFullYear(), today.getMonth(), 0).toISOString().split('T')[0];
                    break;
            }

            document.querySelector('input[name="start_date"]').value = startDate;
            document.querySelector('input[name="end_date"]').value = endDate;
            document.querySelector('form').submit();
        }

        function exportBalanceHistory() {
            // Use DataTables built-in export functionality
            const table = $('#balanceHistoryTable').DataTable();
            
            // Show loading state
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Exporting...';
            button.disabled = true;
            
            try {
                // Trigger CSV export using DataTables buttons
                table.button('.buttons-csv').trigger();
                showToast('Balance history exported successfully', 'success');
            } catch (error) {
                console.error('Export error:', error);
                showToast('Export failed. Please try again.', 'error');
            } finally {
                // Restore button state
                button.innerHTML = originalText;
                button.disabled = false;
            }
        }

        function exportToCSV() {
            // Fallback export function for compatibility
            const table = document.getElementById('balanceHistoryTable');
            const rows = table.querySelectorAll('tbody tr');
            let csv = 'ID,Agent,Agent ID,Role,Change Amount,Balance Before,Balance After,Reason,Beneficiary Number,Date\n';

            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                const id = cells[0].textContent.trim();
                const agentName = cells[1].querySelector('.text-sm.font-medium').textContent.trim();
                const agentId = cells[1].querySelector('.text-sm.text-gray-400').textContent.split(' ')[0].trim();
                const role = cells[1].querySelector('.text-sm.text-gray-400').textContent.match(/\((.*?)\)/)[1];
                const changeAmount = cells[2].textContent.trim();
                const balanceBefore = cells[3].textContent.trim();
                const balanceAfter = cells[4].textContent.trim();
                const reason = cells[5].textContent.trim();
                const beneficiaryNumber = cells[6].textContent.trim();
                const date = cells[7].textContent.trim();

                csv += `"${id}","${agentName}","${agentId}","${role}","${changeAmount}","${balanceBefore}","${balanceAfter}","${reason}","${beneficiaryNumber}","${date}"\n`;
            });

            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'balance_history_' + new Date().toISOString().split('T')[0] + '.csv';
            a.click();
            window.URL.revokeObjectURL(url);
        }
    </script>
</div>
