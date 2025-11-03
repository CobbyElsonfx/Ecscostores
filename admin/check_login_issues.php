<?php
// Comprehensive admin login diagnostic script
session_start();
require_once '../config.php';
require_once '../app/classes/AdminAuth.php';

echo "<h2>🔍 Admin Login Diagnostic Report</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    .success { color: #28a745; font-weight: bold; }
    .error { color: #dc3545; font-weight: bold; }
    .warning { color: #ffc107; font-weight: bold; }
    .info { color: #17a2b8; font-weight: bold; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
    .code { background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; }
    .section { background: white; padding: 20px; margin: 10px 0; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
</style>";

// 1. Database Connection Test
echo "<div class='section'>";
echo "<h3>1. 🗄️ Database Connection</h3>";
if ($conn) {
    echo "<span class='success'>✅ Database connection successful</span><br>";
    echo "MySQL Version: " . mysqli_get_server_info($conn) . "<br>";
    echo "Database: " . mysqli_get_server_info($conn) . "<br>";
} else {
    echo "<span class='error'>❌ Database connection failed: " . mysqli_connect_error() . "</span><br>";
    exit;
}
echo "</div>";

// 2. Check Database Tables
echo "<div class='section'>";
echo "<h3>2. 📋 Database Tables Check</h3>";

$required_tables = ['admin_users', 'admin_login_logs', 'notification_config'];
$existing_tables = [];

foreach ($required_tables as $table) {
    $check_query = "SHOW TABLES LIKE '$table'";
    $result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($result) > 0) {
        echo "<span class='success'>✅ $table table exists</span><br>";
        $existing_tables[] = $table;
    } else {
        echo "<span class='error'>❌ $table table missing</span><br>";
    }
}

// Show table structures
foreach ($existing_tables as $table) {
    echo "<h4>Structure of $table:</h4>";
    $structure_query = "DESCRIBE $table";
    $structure_result = mysqli_query($conn, $structure_query);
    
    if ($structure_result) {
        echo "<table>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = mysqli_fetch_assoc($structure_result)) {
            echo "<tr>";
            echo "<td>" . $row['Field'] . "</td>";
            echo "<td>" . $row['Type'] . "</td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "<td>" . $row['Default'] . "</td>";
            echo "<td>" . $row['Extra'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}
echo "</div>";

// 3. Check Admin Users
echo "<div class='section'>";
echo "<h3>3. 👥 Admin Users Check</h3>";

if (in_array('admin_users', $existing_tables)) {
    $users_query = "SELECT id, username, email, role, status, created_at, last_login FROM admin_users";
    $users_result = mysqli_query($conn, $users_query);
    
    if ($users_result && mysqli_num_rows($users_result) > 0) {
        echo "<span class='success'>✅ Found " . mysqli_num_rows($users_result) . " admin user(s)</span><br><br>";
        
        echo "<table>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Last Login</th></tr>";
        while ($row = mysqli_fetch_assoc($users_result)) {
            $status_color = $row['status'] === 'active' ? 'success' : 'warning';
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['username'] . "</td>";
            echo "<td>" . $row['email'] . "</td>";
            echo "<td>" . $row['role'] . "</td>";
            echo "<td><span class='$status_color'>" . $row['status'] . "</span></td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "<td>" . ($row['last_login'] ?: 'Never') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<span class='error'>❌ No admin users found</span><br>";
        echo "<p><strong>Solution:</strong> <a href='setup_database.php'>Run database setup</a> to create default admin user.</p>";
    }
} else {
    echo "<span class='error'>❌ admin_users table does not exist</span><br>";
}
echo "</div>";

// 4. Password Hashing Test
echo "<div class='section'>";
echo "<h3>4. 🔐 Password Hashing Test</h3>";

// Test password_hash function
$test_password = 'test123';
$hashed_password = password_hash($test_password, PASSWORD_DEFAULT);
$verify_result = password_verify($test_password, $hashed_password);

echo "PHP password_hash() available: " . (function_exists('password_hash') ? "<span class='success'>✅ Yes</span>" : "<span class='error'>❌ No</span>") . "<br>";
echo "PHP password_verify() available: " . (function_exists('password_verify') ? "<span class='success'>✅ Yes</span>" : "<span class='error'>❌ No</span>") . "<br>";
echo "Password hashing test: " . ($verify_result ? "<span class='success'>✅ Working</span>" : "<span class='error'>❌ Failed</span>") . "<br>";

// Test with actual admin user password
if (in_array('admin_users', $existing_tables)) {
    $test_user_query = "SELECT username, password_hash FROM admin_users WHERE username = 'admin' LIMIT 1";
    $test_user_result = mysqli_query($conn, $test_user_query);
    
    if ($test_user_result && mysqli_num_rows($test_user_result) > 0) {
        $admin_user = mysqli_fetch_assoc($test_user_result);
        $test_verify = password_verify('admin123', $admin_user['password_hash']);
        
        echo "Admin password verification: " . ($test_verify ? "<span class='success'>✅ Correct</span>" : "<span class='error'>❌ Incorrect</span>") . "<br>";
        
        if (!$test_verify) {
            echo "<p class='warning'>⚠️ Password hash mismatch detected. The stored hash may be corrupted.</p>";
            echo "<p><strong>Solution:</strong> Reset the admin password using the form below.</p>";
        }
    }
}
echo "</div>";

// 5. Session Configuration
echo "<div class='section'>";
echo "<h3>5. 🍪 Session Configuration</h3>";

echo "Session ID: " . session_id() . "<br>";
echo "Session Status: " . session_status() . " (" . (session_status() === PHP_SESSION_ACTIVE ? "Active" : "Inactive") . ")<br>";
echo "Session Save Path: " . session_save_path() . "<br>";
echo "Session Name: " . session_name() . "<br>";
echo "Session Cookie Lifetime: " . ini_get('session.cookie_lifetime') . " seconds<br>";
echo "Session GC Max Lifetime: " . ini_get('session.gc_maxlifetime') . " seconds<br>";

// Test session functionality
$_SESSION['test_session'] = 'test_value';
$session_test = isset($_SESSION['test_session']) && $_SESSION['test_session'] === 'test_value';
echo "Session functionality: " . ($session_test ? "<span class='success'>✅ Working</span>" : "<span class='error'>❌ Failed</span>") . "<br>";
unset($_SESSION['test_session']);
echo "</div>";

// 6. AdminAuth Class Test
echo "<div class='section'>";
echo "<h3>6. 🔧 AdminAuth Class Test</h3>";

try {
    $adminAuth = new AdminAuth($conn);
    echo "<span class='success'>✅ AdminAuth class loaded successfully</span><br>";
    
    // Test authentication with admin credentials
    if (in_array('admin_users', $existing_tables)) {
        echo "<h4>Testing Authentication:</h4>";
        
        // Test with correct credentials
        $auth_result = $adminAuth->authenticate('admin', 'admin123');
        echo "Authentication test (admin/admin123): " . ($auth_result['success'] ? "<span class='success'>✅ Success</span>" : "<span class='error'>❌ Failed</span>") . "<br>";
        
        if (!$auth_result['success']) {
            echo "Error: " . $auth_result['error'] . "<br>";
        }
        
        // Test with wrong credentials
        $wrong_auth = $adminAuth->authenticate('admin', 'wrongpassword');
        echo "Wrong password test: " . ($wrong_auth['success'] ? "<span class='error'>❌ Should fail</span>" : "<span class='success'>✅ Correctly failed</span>") . "<br>";
        
        if (!$wrong_auth['success']) {
            echo "Expected error: " . $wrong_auth['error'] . "<br>";
        }
    }
    
} catch (Exception $e) {
    echo "<span class='error'>❌ Error loading AdminAuth class: " . $e->getMessage() . "</span><br>";
}
echo "</div>";

// 7. Error Logs Check
echo "<div class='section'>";
echo "<h3>7. 📝 Error Logs Check</h3>";

$error_log_path = '../error.log';
if (file_exists($error_log_path)) {
    $error_log_content = file_get_contents($error_log_path);
    if (!empty(trim($error_log_content))) {
        echo "<span class='warning'>⚠️ Error log contains entries:</span><br>";
        echo "<div class='code'>" . htmlspecialchars($error_log_content) . "</div>";
    } else {
        echo "<span class='success'>✅ Error log is clean</span><br>";
    }
} else {
    echo "<span class='info'>ℹ️ Error log file not found at: $error_log_path</span><br>";
}

// Check PHP error log
$php_error_log = ini_get('error_log');
if ($php_error_log && file_exists($php_error_log)) {
    $php_log_content = file_get_contents($php_error_log);
    if (!empty(trim($php_log_content))) {
        echo "<span class='warning'>⚠️ PHP error log contains entries:</span><br>";
        echo "<div class='code'>" . htmlspecialchars(substr($php_log_content, -2000)) . "</div>";
    }
}
echo "</div>";

// 8. Login Logs Check
echo "<div class='section'>";
echo "<h3>8. 📊 Login Logs Check</h3>";

if (in_array('admin_login_logs', $existing_tables)) {
    $logs_query = "SELECT * FROM admin_login_logs ORDER BY created_at DESC LIMIT 10";
    $logs_result = mysqli_query($conn, $logs_query);
    
    if ($logs_result && mysqli_num_rows($logs_result) > 0) {
        echo "<span class='info'>ℹ️ Recent login attempts:</span><br>";
        echo "<table>";
        echo "<tr><th>Username</th><th>Status</th><th>IP Address</th><th>Date</th><th>Reason</th></tr>";
        while ($row = mysqli_fetch_assoc($logs_result)) {
            $status_color = $row['login_status'] === 'success' ? 'success' : 'error';
            echo "<tr>";
            echo "<td>" . $row['username'] . "</td>";
            echo "<td><span class='$status_color'>" . $row['login_status'] . "</span></td>";
            echo "<td>" . $row['ip_address'] . "</td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "<td>" . ($row['failure_reason'] ?: '-') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<span class='info'>ℹ️ No login attempts recorded</span><br>";
    }
} else {
    echo "<span class='error'>❌ admin_login_logs table does not exist</span><br>";
}
echo "</div>";

// 9. Quick Fixes
echo "<div class='section'>";
echo "<h3>9. 🛠️ Quick Fixes</h3>";

if (!in_array('admin_users', $existing_tables)) {
    echo "<p><strong>Missing Tables:</strong> <a href='setup_database.php' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Create Database Tables</a></p>";
}

if (in_array('admin_users', $existing_tables)) {
    $user_count_query = "SELECT COUNT(*) as count FROM admin_users";
    $user_count_result = mysqli_query($conn, $user_count_query);
    $user_count = mysqli_fetch_assoc($user_count_result)['count'];
    
    if ($user_count == 0) {
        echo "<p><strong>No Admin Users:</strong> <a href='setup_database.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Create Default Admin</a></p>";
    }
}

echo "<p><strong>Test Login:</strong> <a href='admin_login.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";

// Password reset form
if (in_array('admin_users', $existing_tables)) {
    echo "<h4>Reset Admin Password:</h4>";
    echo "<form method='POST' style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
    echo "<input type='hidden' name='reset_password' value='1'>";
    echo "<label>New Password: <input type='password' name='new_password' required></label><br><br>";
    echo "<button type='submit' style='background: #dc3545; color: white; padding: 8px 16px; border: none; border-radius: 4px;'>Reset Password</button>";
    echo "</form>";
    
    if (isset($_POST['reset_password']) && isset($_POST['new_password'])) {
        $new_password = $_POST['new_password'];
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $update_query = "UPDATE admin_users SET password_hash = ? WHERE username = 'admin'";
        $stmt = mysqli_prepare($conn, $update_query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $hashed_password);
            if (mysqli_stmt_execute($stmt)) {
                echo "<p class='success'>✅ Admin password updated successfully!</p>";
            } else {
                echo "<p class='error'>❌ Failed to update password: " . mysqli_stmt_error($stmt) . "</p>";
            }
            mysqli_stmt_close($stmt);
        } else {
            echo "<p class='error'>❌ Failed to prepare statement: " . mysqli_error($conn) . "</p>";
        }
    }
}
echo "</div>";

echo "<hr>";
echo "<p><strong>Diagnostic completed at:</strong> " . date('Y-m-d H:i:s') . "</p>";
?>
