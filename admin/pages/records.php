<?php 
require_once '../config.php';
require_once '../app/classes/AdminAuth.php';

$adminAuth = new AdminAuth($conn);

// Check if admin is authenticated
$adminAuth->requireAuth('admin_login.php');

// Get the selected date or default to today's date
date_default_timezone_set('GMT');
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Build query to fetch only agent deposits (credits to agent balance)
$whereConditions = ["bh.reason = 'payment'"];
$params = [];
$paramTypes = '';

// Add date filter
if ($date) {
    $whereConditions[] = "DATE(bh.created_at) = ?";
    $params[] = $date;
    $paramTypes .= 's';
}

$whereClause = "WHERE " . implode(" AND ", $whereConditions);

// Query to fetch agent deposits (only positive balance changes with reason 'payment')
$query = "
    SELECT 
        bh.id,
        bh.agent_id,
        bh.change_amount,
        bh.balance_after,
        (bh.balance_after - bh.change_amount) as balance_before,
        bh.created_at,
        a.username,
        a.role
    FROM balance_history bh
    LEFT JOIN agents a ON bh.agent_id = a.id
    $whereClause
    ORDER BY bh.created_at DESC
";

// Execute query with prepared statement
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = mysqli_query($conn, $query);
}

// Get total deposits for the selected date
$totalQuery = "
    SELECT 
        COUNT(*) as total_deposits,
        COALESCE(SUM(bh.change_amount), 0) as total_amount
    FROM balance_history bh
    $whereClause
";

if (!empty($params)) {
    $totalStmt = $conn->prepare($totalQuery);
    $totalStmt->bind_param($paramTypes, ...$params);
    $totalStmt->execute();
    $totalResult = $totalStmt->get_result();
} else {
    $totalResult = mysqli_query($conn, $totalQuery);
}

$totalStats = mysqli_fetch_assoc($totalResult);

// Set page variables for header
$page_title = 'Agent Deposits';
$page_description = 'View and manage agent balance deposits and credits';
?>

<div class="max-w-7xl mx-auto">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">Agent Deposits</h1>
        <p class="text-slate-300">Monitor and track agent balance deposits and credits</p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <div class="bg-slate-800 rounded-lg shadow p-6 border border-slate-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-600 text-blue-100">
                    <i class="fas fa-list text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-slate-300">Total Deposits</p>
                    <p class="text-2xl font-semibold text-white"><?= number_format($totalStats['total_deposits']) ?></p>
                </div>
            </div>
        </div>

        <div class="bg-slate-800 rounded-lg shadow p-6 border border-slate-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-600 text-green-100">
                    <i class="fas fa-money-bill-wave text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-slate-300">Total Amount</p>
                    <p class="text-2xl font-semibold text-white">GHC <?= number_format($totalStats['total_amount'] ?? 0, 2) ?></p>
                </div>
            </div>
        </div>
    </div>
            
    <!-- Date Filter -->
    <div class="bg-slate-800 rounded-lg shadow p-6 mb-6 border border-slate-700">
        <h3 class="text-lg font-semibold text-white mb-4">Filter by Date</h3>
        <form method="GET" action="index.php" class="flex space-x-4 items-end">
            <input type="hidden" name="page" value="deposits">
            <div class="flex-1">
                <label for="date" class="block text-sm font-medium text-slate-300 mb-2">
                    Select Date
                </label>
                <input 
                    type="date" 
                    id="date" 
                    name="date" 
                    class="w-full px-4 py-2 bg-slate-700 border border-slate-600 rounded-md text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                    value="<?= htmlspecialchars($date) ?>"
                >
            </div>
            <div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition-colors">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Deposits Table -->
    <div class="bg-slate-800 rounded-lg shadow overflow-hidden border border-slate-700">
        <div class="px-6 py-4 border-b border-slate-700">
            <h3 class="text-lg font-semibold text-white">Agent Deposits</h3>
            <p class="text-slate-300 text-sm mt-1">
                Deposits for <?= date('F j, Y', strtotime($date)) ?>
            </p>
        </div>

        <div class="overflow-x-auto">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <table class="min-w-full divide-y divide-slate-700">
                    <thead class="bg-slate-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Agent</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Agent ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Deposit Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Balance Before</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Balance After</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">Date & Time</th>
                        </tr>
                    </thead>
                    <tbody class="bg-slate-800 divide-y divide-slate-700">
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr class="hover:bg-slate-700">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center">
                                            <i class="fas fa-user text-white text-sm"></i>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-semibold text-white"><?= htmlspecialchars($row['username']) ?></div>
                                            <div class="text-sm text-slate-400"><?= ucfirst($row['role']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-600 text-blue-100">
                                        #<?= htmlspecialchars($row['agent_id']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-600 text-green-100">
                                        <i class="fas fa-plus mr-1"></i>GHC <?= number_format($row['change_amount'] ?? 0, 2) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white">
                                    GHC <?= number_format($row['balance_before'] ?? 0, 2) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-white">
                                    GHC <?= number_format($row['balance_after'] ?? 0, 2) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-300">
                                    <?= date('M j, Y g:i A', strtotime($row['created_at'])) ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="text-center py-12">
                    <i class="fas fa-inbox text-4xl text-gray-400 mb-4"></i>
                    <p class="text-gray-500">No deposits found</p>
                    <p class="text-slate-400 text-sm mt-2">No agent deposits found for <?= date('F j, Y', strtotime($date)) ?></p>
                    <div class="mt-6">
                        <a href="index.php?page=deposits&date=<?= date('Y-m-d') ?>" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-md transition-colors">
                            <i class="fas fa-calendar-day mr-2"></i>View Today's Deposits
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
