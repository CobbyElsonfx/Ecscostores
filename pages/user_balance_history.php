<?php
// Get filter parameters
$filterStartDate = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$filterEndDate = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$filterReason = isset($_GET['reason']) ? $_GET['reason'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20; // Records per page

// Validate limit to prevent integer overflow
if ($limit < 1) {
    $limit = 1;
} elseif ($limit > 1000) { // Reasonable upper limit
    $limit = 1000;
}

// Validate and sanitize page number to prevent integer overflow
if ($page < 1) {
    $page = 1;
} elseif ($page > 10000) { // Reasonable upper limit
    $page = 10000;
}

$offset = ($page - 1) * $limit;

// Additional safety check for offset to prevent integer overflow
if ($offset < 0) {
    $offset = 0;
} elseif ($offset > 200000) { // Reasonable upper limit (10000 pages * 20 records)
    $offset = 200000;
}

// Build WHERE clause - ensure user only sees their own balance history
$whereConditions = ["bh.agent_id = ?"];
$params = [$user_id];
$paramTypes = 'i';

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

$whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

// Get total count for pagination with error handling
$countQuery = "SELECT COUNT(*) as total FROM balance_history bh $whereClause";
$countStmt = $conn->prepare($countQuery);
if (!$countStmt) {
    error_log("Count query prepare error in user_balance_history.php: " . $conn->error);
    $totalRecords = 0;
    $totalPages = 0;
} else {
    $countStmt->bind_param($paramTypes, ...$params);
    if (!$countStmt->execute()) {
        error_log("Count query execute error in user_balance_history.php: " . $countStmt->error);
        $totalRecords = 0;
        $totalPages = 0;
    } else {
        $countResult = $countStmt->get_result();
        $totalRecords = $countResult->fetch_assoc()['total'];
        $totalPages = ceil($totalRecords / $limit);
    }
    $countStmt->close();
}

// Get balance history records - SECURITY: Always filtered by user's own agent_id
$query = "
    SELECT 
        bh.id,
        bh.change_amount,
        bh.balance_after,
        (bh.balance_after - bh.change_amount) as balance_before,
        bh.reason,
        bh.ref_id,
        bh.beneficiary_number,
        bh.created_at
    FROM balance_history bh
    $whereClause
    ORDER BY bh.created_at DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($query);
if (!$stmt) {
    error_log("Main query prepare error in user_balance_history.php: " . $conn->error);
    $balanceHistory = [];
} else {
    $mainParams = $params;
    $mainParams[] = $limit;
    $mainParams[] = $offset;
    $mainParamTypes = $paramTypes . 'ii';
    $stmt->bind_param($mainParamTypes, ...$mainParams);
    if (!$stmt->execute()) {
        error_log("Main query execute error in user_balance_history.php: " . $stmt->error);
        $balanceHistory = [];
    } else {
        $result = $stmt->get_result();
        $balanceHistory = $result->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
}

// Get summary statistics - SECURITY: Always filtered by user's own agent_id
$summaryQuery = "
    SELECT 
        COUNT(*) as total_transactions,
        SUM(CASE WHEN change_amount > 0 THEN change_amount ELSE 0 END) as total_credits,
        SUM(CASE WHEN change_amount < 0 THEN ABS(change_amount) ELSE 0 END) as total_debits,
        MIN(created_at) as first_transaction,
        MAX(created_at) as last_transaction
    FROM balance_history bh
    $whereClause
";
$summaryStmt = $conn->prepare($summaryQuery);
if (!$summaryStmt) {
    error_log("Summary query prepare error in user_balance_history.php: " . $conn->error);
    $summary = [
        'total_transactions' => 0,
        'total_credits' => 0,
        'total_debits' => 0,
        'first_transaction' => null,
        'last_transaction' => null
    ];
} else {
    $summaryStmt->bind_param($paramTypes, ...$params);
    if (!$summaryStmt->execute()) {
        error_log("Summary query execute error in user_balance_history.php: " . $summaryStmt->error);
        $summary = [
            'total_transactions' => 0,
            'total_credits' => 0,
            'total_debits' => 0,
            'first_transaction' => null,
            'last_transaction' => null
        ];
    } else {
        $summaryResult = $summaryStmt->get_result();
        $summary = $summaryResult->fetch_assoc();
    }
    $summaryStmt->close();
}
?>

<!-- Compact Balance History Header -->
<div class="mb-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <!-- Welcome Section -->
        <div class="flex items-center space-x-3">
            <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl flex items-center justify-center shadow-lg">
                <i class="fas fa-chart-line text-white text-xl"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-white">Balance History</h1>
                <p class="text-sm text-gray-400">Track your account transactions</p>
            </div>
        </div>
        
        <!-- Back Button -->
        <a href="?page=dashboard" class="flex items-center px-4 py-2 bg-gray-700 text-gray-300 rounded-lg hover:bg-gray-600 transition-colors text-sm">
            <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
        </a>
    </div>
</div>

<!-- Compact Security Notice -->
<div class="mb-4">
    <div class="bg-gradient-to-r from-blue-500/20 to-indigo-500/20 border border-blue-500/30 rounded-xl p-3">
        <div class="flex items-center space-x-3">
            <div class="w-8 h-8 bg-blue-500/20 rounded-lg flex items-center justify-center">
                <i class="fas fa-shield-alt text-blue-400 text-sm"></i>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-blue-300">Personal Balance History</h3>
                <p class="text-xs text-blue-200">Your private and secure transaction data</p>
            </div>
        </div>
    </div>
</div>

<!-- Compact Summary Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
    <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-xl p-3 shadow-lg border border-gray-700">
        <div class="flex items-center space-x-2">
            <div class="w-8 h-8 bg-gradient-to-r from-green-500 to-emerald-600 rounded-lg flex items-center justify-center">
                <i class="fas fa-wallet text-white text-sm"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-medium text-gray-400">Balance</p>
                <p class="text-sm font-bold text-white truncate">GHS <?= number_format($balance, 2) ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-xl p-3 shadow-lg border border-gray-700">
        <div class="flex items-center space-x-2">
            <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center">
                <i class="fas fa-plus text-white text-sm"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-medium text-gray-400">Credits</p>
                <p class="text-sm font-bold text-white truncate">GHS <?= number_format($summary['total_credits'] ?? 0, 2) ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-xl p-3 shadow-lg border border-gray-700">
        <div class="flex items-center space-x-2">
            <div class="w-8 h-8 bg-gradient-to-r from-red-500 to-pink-600 rounded-lg flex items-center justify-center">
                <i class="fas fa-minus text-white text-sm"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-medium text-gray-400">Debits</p>
                <p class="text-sm font-bold text-white truncate">GHS <?= number_format($summary['total_debits'] ?? 0, 2) ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-xl p-3 shadow-lg border border-gray-700">
        <div class="flex items-center space-x-2">
            <div class="w-8 h-8 bg-gradient-to-r from-purple-500 to-violet-600 rounded-lg flex items-center justify-center">
                <i class="fas fa-list text-white text-sm"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-medium text-gray-400">Transactions</p>
                <p class="text-sm font-bold text-white truncate"><?= number_format($summary['total_transactions'] ?? 0) ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Ultra-Compact Filters -->
<div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-xl p-3 sm:p-4 shadow-lg border border-gray-700 mb-4">
    <div class="mb-3">
        <h2 class="text-lg font-bold text-white mb-1">Filter Transactions</h2>
        <p class="text-xs text-gray-400">Search and filter your balance history</p>
    </div>
    
    <form method="GET" class="space-y-3">
        <input type="hidden" name="page" value="balance_history">
        
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="space-y-1">
                <label class="block text-xs font-medium text-white mb-1">
                    <i class="fas fa-calendar-alt mr-1 text-blue-400 text-xs"></i>Start Date
                </label>
                <input type="date" name="start_date" value="<?= htmlspecialchars($filterStartDate) ?>" 
                       class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-2 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
            </div>
            
            <div class="space-y-1">
                <label class="block text-xs font-medium text-white mb-1">
                    <i class="fas fa-calendar-alt mr-1 text-green-400 text-xs"></i>End Date
                </label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($filterEndDate) ?>" 
                       class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-2 py-2 text-xs focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all">
            </div>
            
            <div class="space-y-1">
                <label class="block text-xs font-medium text-white mb-1">
                    <i class="fas fa-filter mr-1 text-purple-400 text-xs"></i>Type
                </label>
                <select name="reason" class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-2 py-2 text-xs focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                    <option value="">All Types</option>
                    <option value="order" <?= $filterReason === 'order' ? 'selected' : '' ?>>Orders</option>
                    <option value="payment" <?= $filterReason === 'payment' ? 'selected' : '' ?>>Payments</option>
                    <option value="manual_adjustment" <?= $filterReason === 'manual_adjustment' ? 'selected' : '' ?>>Adjustments</option>
                </select>
            </div>
            
            <div class="flex flex-col sm:flex-row gap-2">
                <button type="submit" class="flex-1 bg-gradient-to-r from-blue-500 to-indigo-600 text-white py-2 px-3 rounded-lg font-semibold hover:from-blue-600 hover:to-indigo-700 transition-all shadow-lg text-xs">
                    <i class="fas fa-search mr-1"></i>Filter
                </button>
                <a href="?page=balance_history" class="flex-1 bg-gradient-to-r from-gray-600 to-gray-700 text-white py-2 px-3 rounded-lg font-semibold hover:from-gray-700 hover:to-gray-800 transition-all shadow-lg text-center text-xs">
                    <i class="fas fa-times mr-1"></i>Clear
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Ultra-Compact Balance History Table -->
<div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-xl shadow-lg border border-gray-700">
    <div class="p-3 sm:p-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-3 gap-2">
            <div>
                <h2 class="text-lg font-bold text-white mb-1">Transaction History</h2>
                <p class="text-xs text-gray-400">Your balance transactions</p>
            </div>
            <div class="text-xs text-gray-400">
                <?= count($balanceHistory) ?> of <?= number_format($totalRecords) ?> transactions
            </div>
        </div>
            
        <?php if (empty($balanceHistory)): ?>
            <div class="text-center py-8">
                <div class="w-12 h-12 bg-gray-700 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-chart-line text-gray-400 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">No Transactions Found</h3>
                <p class="text-sm text-gray-400 mb-3">No balance transactions match your filters</p>
                <?php if ($filterStartDate || $filterEndDate || $filterReason): ?>
                    <p class="text-xs text-gray-400">Try adjusting your filters or date range</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="bg-gray-700/50 border-b border-gray-600">
                        <th class="text-left py-2 px-2 sm:px-3 font-semibold text-white">Date</th>
                        <th class="text-left py-2 px-2 sm:px-3 font-semibold text-white">Type</th>
                        <th class="text-left py-2 px-2 sm:px-3 font-semibold text-white">Change</th>
                        <th class="text-left py-2 px-2 sm:px-3 font-semibold text-white">Balance</th>
                        <th class="text-left py-2 px-2 sm:px-3 font-semibold text-white">Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($balanceHistory as $transaction): ?>
                        <tr class="border-b border-gray-600 hover:bg-gray-700/30 transition-all">
                            <td class="py-1 px-2 sm:px-3 text-gray-300">
                                <div class="text-xs font-medium"><?= date('M d', strtotime($transaction['created_at'])) ?></div>
                                <div class="text-xs text-gray-400"><?= date('H:i', strtotime($transaction['created_at'])) ?></div>
                            </td>
                            <td class="py-1 px-2 sm:px-3">
                                <?php
                                $reasonLabels = [
                                    'order' => 'Order',
                                    'payment' => 'Payment',
                                    'manual_adjustment' => 'Adjustment'
                                ];
                                $reasonLabel = $reasonLabels[$transaction['reason']] ?? ucfirst($transaction['reason']);
                                ?>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium
                                    <?php
                                    switch($transaction['reason']) {
                                        case 'order':
                                            echo 'bg-red-500/20 text-red-300 border border-red-500/30';
                                            break;
                                        case 'payment':
                                            echo 'bg-green-500/20 text-green-300 border border-green-500/30';
                                            break;
                                        case 'manual_adjustment':
                                            echo 'bg-blue-500/20 text-blue-300 border border-blue-500/30';
                                            break;
                                        default:
                                            echo 'bg-gray-500/20 text-gray-300 border border-gray-500/30';
                                    }
                                    ?>">
                                    <?= $reasonLabel ?>
                                </span>
                            </td>
                            <td class="py-1 px-2 sm:px-3 font-bold text-xs
                                <?= $transaction['change_amount'] >= 0 ? 'text-green-400' : 'text-red-400' ?>">
                                <?= $transaction['change_amount'] >= 0 ? '+' : '' ?>GHS <?= number_format($transaction['change_amount'], 2) ?>
                            </td>
                            <td class="py-1 px-2 sm:px-3 text-gray-300 text-xs">
                                GHS <?= number_format($transaction['balance_after'], 2) ?>
                            </td>
                            <td class="py-1 px-2 sm:px-3 text-gray-300">
                                <?php if ($transaction['beneficiary_number']): ?>
                                    <div class="flex items-center text-xs">
                                        <i class="fas fa-phone mr-1 text-blue-400 text-xs"></i>
                                        <span class="truncate"><?= htmlspecialchars($transaction['beneficiary_number']) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($transaction['ref_id']): ?>
                                    <div class="text-xs text-gray-400 mt-1 font-mono bg-gray-700 px-1 py-0.5 rounded truncate">
                                        <?= $transaction['ref_id'] ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="flex justify-center items-center gap-2 mt-6">
                        <?php if ($page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" 
                               class="px-3 py-2 border border-gray-600 rounded-lg text-gray-300 hover:bg-gray-700 transition-colors">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        for ($i = $startPage; $i <= $endPage; $i++):
                        ?>
                            <?php if ($i == $page): ?>
                                <span class="px-3 py-2 bg-blue-500 text-white rounded-lg"><?= $i ?></span>
                            <?php else: ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                                   class="px-3 py-2 border border-gray-600 rounded-lg text-gray-300 hover:bg-gray-700 transition-colors"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" 
                               class="px-3 py-2 border border-gray-600 rounded-lg text-gray-300 hover:bg-gray-700 transition-colors">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Export Options -->
<?php if (!empty($balanceHistory)): ?>
<div class="bg-gray-800 rounded-2xl p-6 shadow-lg border border-gray-600">
    <h3 class="text-lg font-bold text-white mb-4">
        <i class="fas fa-download mr-2"></i>Export Data
    </h3>
    
    <div class="flex flex-wrap gap-3">
        <button onclick="exportBalanceHistoryToCSV()" class="bg-green-500 text-white px-4 py-2 rounded-lg font-medium hover:bg-green-600 transition-colors">
            <i class="fas fa-file-csv mr-2"></i>Export as CSV
        </button>
        <button onclick="printBalanceHistory()" class="bg-blue-500 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-600 transition-colors">
            <i class="fas fa-print mr-2"></i>Print History
        </button>
    </div>
</div>
<?php endif; ?>

<script>
    function exportBalanceHistoryToCSV() {
        const transactions = <?php echo json_encode($balanceHistory); ?>;
        const headers = ['Date', 'Time', 'Type', 'Balance Before', 'Change Amount', 'Balance After', 'Phone Number', 'Reference ID'];
        
        let csvContent = headers.join(',') + '\n';
        
        transactions.forEach(transaction => {
            const row = [
                new Date(transaction.created_at).toLocaleDateString(),
                new Date(transaction.created_at).toLocaleTimeString(),
                transaction.reason,
                transaction.balance_before,
                transaction.change_amount,
                transaction.balance_after,
                transaction.beneficiary_number || '',
                transaction.ref_id || ''
            ];
            csvContent += row.join(',') + '\n';
        });
        
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'balance_history_<?php echo date('Y-m-d'); ?>.csv';
        a.click();
        window.URL.revokeObjectURL(url);
    }
    
    function printBalanceHistory() {
        window.print();
    }
</script>