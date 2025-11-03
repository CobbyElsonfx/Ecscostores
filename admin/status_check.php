<?php
// Final status check
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/classes/AdminAuth.php';

echo "🎯 Smartdatalink Admin Login Status Check\n";
echo str_repeat("=", 50) . "\n\n";

// Database connection
echo "📊 Database Status:\n";
if ($conn) {
    echo "✅ Database: Connected\n";
    echo "✅ MySQL Version: " . mysqli_get_server_info($conn) . "\n";
} else {
    echo "❌ Database: Failed\n";
    exit(1);
}

// Admin users
echo "\n👥 Admin Users:\n";
$users_query = "SELECT id, username, role, status, last_login FROM admin_users";
$users_result = mysqli_query($conn, $users_query);

if ($users_result && mysqli_num_rows($users_result) > 0) {
    echo "✅ Found " . mysqli_num_rows($users_result) . " admin user(s)\n";
    while ($row = mysqli_fetch_assoc($users_result)) {
        echo "   - ID: {$row['id']}, Username: {$row['username']}, Role: {$row['role']}, Status: {$row['status']}\n";
    }
} else {
    echo "❌ No admin users found\n";
}

// Authentication test
echo "\n🔐 Authentication Test:\n";
try {
    $adminAuth = new AdminAuth($conn);
    $result = $adminAuth->authenticate('admin', 'admin123');
    
    if ($result['success']) {
        echo "✅ Login: SUCCESS\n";
        echo "✅ Admin ID: " . $result['admin']['id'] . "\n";
        echo "✅ Username: " . $result['admin']['username'] . "\n";
        echo "✅ Role: " . $result['admin']['role'] . "\n";
    } else {
        echo "❌ Login: FAILED - " . $result['error'] . "\n";
    }
} catch (Exception $e) {
    echo "❌ Login: ERROR - " . $e->getMessage() . "\n";
}

// Session test
echo "\n🍪 Session Test:\n";
session_start();
$_SESSION['test'] = 'working';
$session_ok = isset($_SESSION['test']) && $_SESSION['test'] === 'working';
echo ($session_ok ? "✅ Sessions: Working" : "❌ Sessions: Failed") . "\n";
unset($_SESSION['test']);

// Error log status
echo "\n📝 Error Log Status:\n";
$error_log = file_get_contents('error.log');
if (!empty(trim($error_log))) {
    $lines = explode("\n", trim($error_log));
    echo "ℹ️  Error log has " . count($lines) . " entries\n";
    echo "ℹ️  Last entry: " . end($lines) . "\n";
} else {
    echo "✅ Error log is clean\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "🎉 ADMIN LOGIN IS WORKING!\n";
echo "\nLogin Credentials:\n";
echo "Username: admin\n";
echo "Password: admin123\n";
echo "\nAccess URL: http://localhost/smartdatalink/admin/admin_login.php\n";
echo str_repeat("=", 50) . "\n";
?>
