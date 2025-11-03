<?php
// Final diagnostic - check everything
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/classes/AdminAuth.php';

echo "🎯 FINAL ADMIN LOGIN DIAGNOSTIC\n";
echo str_repeat("=", 60) . "\n\n";

// 1. Database connection
echo "1️⃣ DATABASE CONNECTION:\n";
if ($conn) {
    echo "   ✅ Database: Connected\n";
    echo "   ✅ MySQL Version: " . mysqli_get_server_info($conn) . "\n";
} else {
    echo "   ❌ Database: Failed\n";
    exit(1);
}

// 2. Admin users check
echo "\n2️⃣ ADMIN USERS:\n";
$users_query = "SELECT id, username, role, status FROM admin_users";
$users_result = mysqli_query($conn, $users_query);

if ($users_result && mysqli_num_rows($users_result) > 0) {
    echo "   ✅ Found " . mysqli_num_rows($users_result) . " admin user(s)\n";
    while ($row = mysqli_fetch_assoc($users_result)) {
        echo "   - ID: {$row['id']}, Username: {$row['username']}, Role: {$row['role']}, Status: {$row['status']}\n";
    }
} else {
    echo "   ❌ No admin users found\n";
}

// 3. Authentication test
echo "\n3️⃣ AUTHENTICATION TEST:\n";
try {
    $adminAuth = new AdminAuth($conn);
    $result = $adminAuth->authenticate('admin', 'admin123');
    
    if ($result['success']) {
        echo "   ✅ Login: SUCCESS\n";
        echo "   ✅ Admin ID: " . $result['admin']['id'] . "\n";
        echo "   ✅ Username: " . $result['admin']['username'] . "\n";
        echo "   ✅ Role: " . $result['admin']['role'] . "\n";
    } else {
        echo "   ❌ Login: FAILED - " . $result['error'] . "\n";
    }
} catch (Exception $e) {
    echo "   ❌ Login: ERROR - " . $e->getMessage() . "\n";
}

// 4. Session test
echo "\n4️⃣ SESSION TEST:\n";
session_start();
$_SESSION['test'] = 'working';
$session_ok = isset($_SESSION['test']) && $_SESSION['test'] === 'working';
echo ($session_ok ? "   ✅ Sessions: Working" : "   ❌ Sessions: Failed") . "\n";
unset($_SESSION['test']);

// 5. File permissions
echo "\n5️⃣ FILE PERMISSIONS:\n";
$files_to_check = [
    'admin_login.php',
    'index.php',
    '../config.php',
    '../app/classes/AdminAuth.php'
];

foreach ($files_to_check as $file) {
    $full_path = __DIR__ . '/' . $file;
    if (file_exists($full_path)) {
        echo "   ✅ $file: Exists\n";
    } else {
        echo "   ❌ $file: Missing\n";
    }
}

// 6. Error log status
echo "\n6️⃣ ERROR LOG STATUS:\n";
$error_log_path = __DIR__ . '/../error.log';
if (file_exists($error_log_path)) {
    $error_log = file_get_contents($error_log_path);
    $lines = explode("\n", trim($error_log));
    echo "   ℹ️  Error log has " . count($lines) . " entries\n";
    echo "   ℹ️  Last 3 entries:\n";
    $last_entries = array_slice($lines, -3);
    foreach ($last_entries as $entry) {
        echo "      " . $entry . "\n";
    }
} else {
    echo "   ❌ Error log file not found\n";
}

// 7. PHP Configuration
echo "\n7️⃣ PHP CONFIGURATION:\n";
echo "   PHP Version: " . PHP_VERSION . "\n";
echo "   Session Support: " . (function_exists('session_start') ? 'Yes' : 'No') . "\n";
echo "   Output Buffering: " . (ob_get_level() > 0 ? 'Active' : 'Inactive') . "\n";
echo "   Headers Sent: " . (headers_sent() ? 'Yes' : 'No') . "\n";

// 8. Browser test URLs
echo "\n8️⃣ TEST URLs:\n";
echo "   🔗 Original Login: http://localhost/smartdatalink/admin/admin_login.php\n";
echo "   🔗 Debug Login: http://localhost/smartdatalink/admin/debug_login.php\n";
echo "   🔗 Simple Login: http://localhost/smartdatalink/admin/simple_login_test.php\n";
echo "   🔗 Admin Dashboard: http://localhost/smartdatalink/admin/index.php\n";

echo "\n" . str_repeat("=", 60) . "\n";
echo "🎉 DIAGNOSTIC COMPLETE!\n";
echo "\n📋 NEXT STEPS:\n";
echo "1. Try the debug login: http://localhost/smartdatalink/admin/debug_login.php\n";
echo "2. Check browser console for JavaScript errors\n";
echo "3. Clear browser cache and try again\n";
echo "4. Check if you see any error messages in the browser\n";
echo str_repeat("=", 60) . "\n";
?>
