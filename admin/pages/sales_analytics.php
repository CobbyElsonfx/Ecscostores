<?php
// Sales Analytics Page Content

// Set page variables for header
$page_title = 'Sales Analytics';
$page_description = 'View detailed sales analytics and performance metrics';

$date = isset($_GET['date']) && $_GET['date'] !== '' ? $_GET['date'] : date('Y-m-d');
$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
?>


<?php

function getScalar($conn, $sql, $types = '', $params = []) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) { return 0; }
    if ($types !== '' && $params) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res) { return 0; }
    $row = $res->fetch_row();
    return $row ? (float)$row[0] : 0;
}

function detectDateColumn(mysqli $conn, string $table, array $candidates): string {
    foreach ($candidates as $col) {
        $q = $conn->query("SHOW COLUMNS FROM `$table` LIKE '" . $conn->real_escape_string($col) . "'");
        if ($q && $q->num_rows > 0) {
            $q->close();
            return $col;
        }
        if ($q) { $q->close(); }
    }
    // Fallback to first datetime-like column if any
    $q = $conn->query("SHOW COLUMNS FROM `$table`");
    if ($q) {
        while ($row = $q->fetch_assoc()) {
            if (stripos($row['Type'], 'datetime') !== false || stripos($row['Type'], 'timestamp') !== false || stripos($row['Field'], 'date') !== false) {
                $col = $row['Field'];
                $q->close();
                return $col;
            }
        }
        $q->close();
    }
    // Last resort: use 1=1 and ignore date filters
    return '';
}

// Detect timestamp columns
$ordersTs = detectDateColumn($conn, 'orders', ['created_at','order_date','created','date']);
$agentOrdersTs = detectDateColumn($conn, 'agent_orders', ['created_at','order_date','created','date']);
$paymentsTs = detectDateColumn($conn, 'orders_payments', ['created_at','created','date','paid_at','timestamp','added_at']);

// Daily sales: sum of delivered orders amount (orders and agent_orders) for date
$dailySales = 0;
if ($ordersTs !== '') {
    $salesSqlOrders = "SELECT COALESCE(SUM(amount),0) FROM orders WHERE status='delivered' AND DATE(`$ordersTs`)=?";
    $dailySales += getScalar($conn, $salesSqlOrders, 's', [$date]);
}
if ($agentOrdersTs !== '') {
    $salesSqlAgent = "SELECT COALESCE(SUM(amount),0) FROM agent_orders WHERE status='delivered' AND DATE(`$agentOrdersTs`)=?";
    $dailySales += getScalar($conn, $salesSqlAgent, 's', [$date]);
}

// Previous day sales for change
$prevSales = 0;
if (isset($salesSqlOrders)) { $prevSales += getScalar($conn, $salesSqlOrders, 's', [$prevDate]); }
if (isset($salesSqlAgent)) { $prevSales += getScalar($conn, $salesSqlAgent, 's', [$prevDate]); }
$revChange = $prevSales == 0 ? ($dailySales > 0 ? 100 : 0) : (($dailySales - $prevSales) / $prevSales) * 100;

// Total agent balances
$totalAgentBalances = getScalar($conn, "SELECT COALESCE(SUM(balance),0) FROM agents");

// Daily topups (payments table)
$dailyTopups = 0;
if ($paymentsTs !== '') {
    $dailyTopups = getScalar($conn, "SELECT COALESCE(SUM(total_amount),0) FROM orders_payments WHERE DATE(`$paymentsTs`)=?", 's', [$date]);
}

// Total agents
$totalAgents = (int)getScalar($conn, "SELECT COUNT(*) FROM agents");
?>

<!-- Professional Page Header -->
<div class="bg-gradient-to-r from-blue-600 via-purple-600 to-indigo-600 text-white p-8 rounded-2xl mb-8 shadow-2xl">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-4xl font-bold mb-2 flex items-center">
                <i class="fas fa-chart-line mr-4 text-blue-200"></i>
                Sales Analytics
            </h1>
            <p class="text-blue-100 text-lg">Comprehensive sales performance and revenue insights</p>
            <p class="text-blue-200 text-sm mt-2">
                <i class="fas fa-calendar-alt mr-2"></i>
                Last updated: <?= date('M j, Y \a\t g:i A') ?>
            </p>
        </div>
        <div class="text-right">
            <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                <p class="text-blue-100 text-sm">Total Revenue Today</p>
                <p class="text-3xl font-bold text-white">GHS <?= number_format($dailySales, 2) ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Date Filter -->
<div class="bg-gray-800/50 backdrop-blur-sm rounded-2xl p-6 mb-8 border border-gray-700/50 shadow-xl">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-xl font-semibold text-white flex items-center">
            <i class="fas fa-filter mr-3 text-blue-400"></i>
            Date Filter
        </h3>
        <div class="flex space-x-2">
            <button onclick="setDateFilter('today')" class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm transition-all">
                Today
            </button>
            <button onclick="setDateFilter('yesterday')" class="px-3 py-1 bg-gray-600 hover:bg-gray-700 text-white rounded-lg text-sm transition-all">
                Yesterday
            </button>
            <button onclick="setDateFilter('week')" class="px-3 py-1 bg-gray-600 hover:bg-gray-700 text-white rounded-lg text-sm transition-all">
                This Week
            </button>
        </div>
    </div>
    <form method="GET" action="index.php" class="flex items-center space-x-4">
        <input type="hidden" name="page" value="sales_analytics">
        <div class="flex-1">
            <label class="block text-sm font-medium text-gray-300 mb-2">Select Date</label>
            <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" 
                   class="w-full bg-gray-700 border-2 border-gray-600 rounded-xl p-3 text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all" />
        </div>
        <div class="flex items-end">
            <button type="submit" class="bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white px-6 py-3 rounded-xl font-semibold transition-all transform hover:scale-105 shadow-lg">
                <i class="fas fa-search mr-2"></i>
                Apply Filter
            </button>
        </div>
    </form>
</div>

<!-- Enhanced Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Daily Sales Card -->
    <div class="bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl p-6 text-white shadow-2xl transform hover:scale-105 transition-all duration-300">
        <div class="flex items-center justify-between mb-4">
            <div class="bg-white/20 backdrop-blur-sm rounded-xl p-3">
                <i class="fas fa-money-bill-wave text-2xl"></i>
            </div>
            <div class="text-right">
                <p class="text-green-100 text-sm font-medium">Daily Sales</p>
                <p class="text-3xl font-bold">GHS <?= number_format($dailySales, 2) ?></p>
            </div>
        </div>
        <div class="bg-white/10 backdrop-blur-sm rounded-lg p-3">
            <p class="text-green-100 text-xs">
                <i class="fas fa-calendar-day mr-1"></i>
                Delivered orders on <?= htmlspecialchars($date) ?>
            </p>
        </div>
    </div>

    <!-- Total Agent Balances Card -->
    <div class="bg-gradient-to-br from-blue-500 to-cyan-600 rounded-2xl p-6 text-white shadow-2xl transform hover:scale-105 transition-all duration-300">
        <div class="flex items-center justify-between mb-4">
            <div class="bg-white/20 backdrop-blur-sm rounded-xl p-3">
                <i class="fas fa-wallet text-2xl"></i>
            </div>
            <div class="text-right">
                <p class="text-blue-100 text-sm font-medium">Agent Balances</p>
                <p class="text-3xl font-bold">GHS <?= number_format($totalAgentBalances, 2) ?></p>
            </div>
        </div>
        <div class="bg-white/10 backdrop-blur-sm rounded-lg p-3">
            <p class="text-blue-100 text-xs">
                <i class="fas fa-users mr-1"></i>
                Sum of all agent account balances
            </p>
        </div>
    </div>

    <!-- Daily Topups Card -->
    <div class="bg-gradient-to-br from-purple-500 to-pink-600 rounded-2xl p-6 text-white shadow-2xl transform hover:scale-105 transition-all duration-300">
        <div class="flex items-center justify-between mb-4">
            <div class="bg-white/20 backdrop-blur-sm rounded-xl p-3">
                <i class="fas fa-credit-card text-2xl"></i>
            </div>
            <div class="text-right">
                <p class="text-purple-100 text-sm font-medium">Topups Today</p>
                <p class="text-3xl font-bold">GHS <?= number_format($dailyTopups, 2) ?></p>
            </div>
        </div>
        <div class="bg-white/10 backdrop-blur-sm rounded-lg p-3">
            <p class="text-purple-100 text-xs">
                <i class="fas fa-arrow-up mr-1"></i>
                Payments on <?= htmlspecialchars($date) ?>
            </p>
        </div>
    </div>

    <!-- Total Agents Card -->
    <div class="bg-gradient-to-br from-orange-500 to-red-600 rounded-2xl p-6 text-white shadow-2xl transform hover:scale-105 transition-all duration-300">
        <div class="flex items-center justify-between mb-4">
            <div class="bg-white/20 backdrop-blur-sm rounded-xl p-3">
                <i class="fas fa-user-friends text-2xl"></i>
            </div>
            <div class="text-right">
                <p class="text-orange-100 text-sm font-medium">Total Agents</p>
                <p class="text-3xl font-bold"><?= number_format($totalAgents) ?></p>
            </div>
        </div>
        <div class="bg-white/10 backdrop-blur-sm rounded-lg p-3">
            <p class="text-orange-100 text-xs">
                <i class="fas fa-check-circle mr-1"></i>
                Active agents in system
            </p>
        </div>
    </div>
</div>

<!-- Enhanced Revenue Change Section -->
<div class="bg-gray-800/50 backdrop-blur-sm rounded-2xl p-8 mb-8 border border-gray-700/50 shadow-xl">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-white flex items-center">
            <i class="fas fa-chart-line mr-3 text-blue-400"></i>
            Revenue Performance
        </h2>
        <div class="flex items-center space-x-4">
            <div class="text-right">
                <p class="text-gray-300 text-sm">Previous Day</p>
                <p class="text-white font-semibold"><?= htmlspecialchars($prevDate) ?></p>
            </div>
            <div class="text-right">
                <p class="text-gray-300 text-sm">Current Day</p>
                <p class="text-white font-semibold"><?= htmlspecialchars($date) ?></p>
            </div>
        </div>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Revenue Change Card -->
        <div class="bg-gradient-to-br <?= $revChange >= 0 ? 'from-green-500 to-emerald-600' : 'from-red-500 to-pink-600' ?> rounded-xl p-6 text-white">
            <div class="flex items-center justify-between mb-4">
                <div class="bg-white/20 backdrop-blur-sm rounded-lg p-3">
                    <i class="fas <?= $revChange >= 0 ? 'fa-arrow-up' : 'fa-arrow-down' ?> text-2xl"></i>
                </div>
                <div class="text-right">
                    <p class="text-white/80 text-sm font-medium">Revenue Change</p>
                    <p class="text-4xl font-bold">
                        <?= ($revChange >= 0 ? '+' : '') . number_format($revChange, 2) ?>%
                    </p>
                </div>
            </div>
            <p class="text-white/80 text-sm">
                Compared to previous day
            </p>
        </div>

        <!-- Previous Day Sales -->
        <div class="bg-gray-700/50 rounded-xl p-6 border border-gray-600">
            <div class="flex items-center justify-between mb-4">
                <div class="bg-gray-600/50 rounded-lg p-3">
                    <i class="fas fa-calendar-minus text-2xl text-gray-300"></i>
                </div>
                <div class="text-right">
                    <p class="text-gray-300 text-sm font-medium">Previous Day</p>
                    <p class="text-2xl font-bold text-white">GHS <?= number_format($prevSales, 2) ?></p>
                </div>
            </div>
            <p class="text-gray-400 text-sm">
                Sales on <?= htmlspecialchars($prevDate) ?>
            </p>
        </div>

        <!-- Current Day Sales -->
        <div class="bg-gray-700/50 rounded-xl p-6 border border-gray-600">
            <div class="flex items-center justify-between mb-4">
                <div class="bg-gray-600/50 rounded-lg p-3">
                    <i class="fas fa-calendar-day text-2xl text-gray-300"></i>
                </div>
                <div class="text-right">
                    <p class="text-gray-300 text-sm font-medium">Current Day</p>
                    <p class="text-2xl font-bold text-white">GHS <?= number_format($dailySales, 2) ?></p>
                </div>
            </div>
            <p class="text-gray-400 text-sm">
                Sales on <?= htmlspecialchars($date) ?>
            </p>
        </div>
    </div>
</div>

<!-- Additional Analytics Section -->
<div class="bg-gray-800/50 backdrop-blur-sm rounded-2xl p-8 border border-gray-700/50 shadow-xl">
    <h3 class="text-2xl font-bold text-white mb-6 flex items-center">
        <i class="fas fa-chart-bar mr-3 text-blue-400"></i>
        Performance Insights
    </h3>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Sales Efficiency -->
        <div class="bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h4 class="text-lg font-semibold">Sales Efficiency</h4>
                    <p class="text-indigo-100 text-sm">Revenue per agent</p>
                </div>
                <div class="bg-white/20 backdrop-blur-sm rounded-lg p-3">
                    <i class="fas fa-percentage text-2xl"></i>
                </div>
            </div>
            <p class="text-3xl font-bold">
                GHS <?= $totalAgents > 0 ? number_format($dailySales / $totalAgents, 2) : '0.00' ?>
            </p>
        </div>

        <!-- Topup Ratio -->
        <div class="bg-gradient-to-br from-teal-500 to-cyan-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h4 class="text-lg font-semibold">Topup Ratio</h4>
                    <p class="text-teal-100 text-sm">Topups vs Sales</p>
                </div>
                <div class="bg-white/20 backdrop-blur-sm rounded-lg p-3">
                    <i class="fas fa-balance-scale text-2xl"></i>
                </div>
            </div>
            <p class="text-3xl font-bold">
                <?= $dailySales > 0 ? number_format(($dailyTopups / $dailySales) * 100, 1) : '0.0' ?>%
            </p>
        </div>
    </div>
</div>

<script>
function setDateFilter(type) {
    const dateInput = document.querySelector('input[name="date"]');
    const today = new Date();
    let targetDate;
    
    switch(type) {
        case 'today':
            targetDate = today;
            break;
        case 'yesterday':
            targetDate = new Date(today);
            targetDate.setDate(today.getDate() - 1);
            break;
        case 'week':
            targetDate = new Date(today);
            targetDate.setDate(today.getDate() - 7);
            break;
    }
    
    dateInput.value = targetDate.toISOString().split('T')[0];
}
</script>

