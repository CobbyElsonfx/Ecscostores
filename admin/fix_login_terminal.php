<?php
// Terminal-based admin login fix script
// Run with: php admin/fix_login_terminal.php

echo "🔧 Smartdatalink Admin Login Fix Script\n";
echo "=====================================\n\n";

// Load configuration
require_once 'config.php';

// Function to print colored output
function printStatus($message, $type = 'info') {
    $colors = [
        'success' => "\033[32m",  // Green
        'error' => "\033[31m",    // Red
        'warning' => "\033[33m",  // Yellow
        'info' => "\033[36m",     // Cyan
        'reset' => "\033[0m"      // Reset
    ];
    
    $color = $colors[$type] ?? $colors['info'];
    echo $color . $message . $colors['reset'] . "\n";
}

// Step 1: Check database connection
printStatus("Step 1: Checking database connection...", 'info');
if ($conn) {
    printStatus("✅ Database connection successful", 'success');
    echo "MySQL Version: " . mysqli_get_server_info($conn) . "\n";
} else {
    printStatus("❌ Database connection failed: " . mysqli_connect_error(), 'error');
    exit(1);
}

// Step 2: Check if admin_users table exists
printStatus("\nStep 2: Checking admin_users table...", 'info');
$table_check = "SHOW TABLES LIKE 'admin_users'";
$table_result = mysqli_query($conn, $table_check);

if (mysqli_num_rows($table_result) > 0) {
    printStatus("✅ admin_users table exists", 'success');
    
    // Check table structure
    $structure_query = "DESCRIBE admin_users";
    $structure_result = mysqli_query($conn, $structure_query);
    $columns = [];
    while ($row = mysqli_fetch_assoc($structure_result)) {
        $columns[] = $row['Field'];
    }
    echo "Columns: " . implode(', ', $columns) . "\n";
    
    // Check if there are any users
    $count_query = "SELECT COUNT(*) as count FROM admin_users";
    $count_result = mysqli_query($conn, $count_query);
    $count = mysqli_fetch_assoc($count_result)['count'];
    
    echo "Admin users count: $count\n";
    
    if ($count > 0) {
        printStatus("✅ Found $count admin user(s)", 'success');
        
        // Show users
        $users_query = "SELECT id, username, role, status FROM admin_users";
        $users_result = mysqli_query($conn, $users_query);
        
        echo "\nAdmin Users:\n";
        echo "ID | Username | Role | Status\n";
        echo "---|----------|------|-------\n";
        while ($row = mysqli_fetch_assoc($users_result)) {
            echo sprintf("%-2d | %-8s | %-4s | %s\n", 
                $row['id'], $row['username'], $row['role'], $row['status']);
        }
    } else {
        printStatus("❌ No admin users found", 'error');
        $create_admin = true;
    }
} else {
    printStatus("❌ admin_users table does not exist", 'error');
    $create_tables = true;
}

// Step 3: Create tables if needed
if (isset($create_tables)) {
    printStatus("\nStep 3: Creating database tables...", 'info');
    
    // Create admin_users table
    $admin_users_sql = "
    CREATE TABLE IF NOT EXISTS `admin_users` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `username` varchar(50) NOT NULL UNIQUE,
      `password_hash` varchar(255) NOT NULL,
      `email` varchar(100) DEFAULT NULL,
      `full_name` varchar(100) DEFAULT NULL,
      `phone` varchar(20) DEFAULT NULL,
      `role` enum('admin','super_admin') DEFAULT 'admin',
      `status` enum('active','inactive','suspended') DEFAULT 'active',
      `last_login` datetime DEFAULT NULL,
      `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
      `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `username` (`username`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    if (mysqli_query($conn, $admin_users_sql)) {
        printStatus("✅ admin_users table created", 'success');
    } else {
        printStatus("❌ Error creating admin_users table: " . mysqli_error($conn), 'error');
    }
    
    // Create admin_login_logs table
    $admin_login_logs_sql = "
    CREATE TABLE IF NOT EXISTS `admin_login_logs` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `admin_id` int(11) DEFAULT NULL,
      `username` varchar(50) NOT NULL,
      `ip_address` varchar(45) NOT NULL,
      `user_agent` text,
      `login_status` enum('success','failed','logout','password_changed') NOT NULL,
      `failure_reason` varchar(255) DEFAULT NULL,
      `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `admin_id` (`admin_id`),
      KEY `username` (`username`),
      KEY `login_status` (`login_status`),
      KEY `created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    if (mysqli_query($conn, $admin_login_logs_sql)) {
        printStatus("✅ admin_login_logs table created", 'success');
    } else {
        printStatus("❌ Error creating admin_login_logs table: " . mysqli_error($conn), 'error');
    }
    
    // Create notification_config table
    $notification_config_sql = "
    CREATE TABLE IF NOT EXISTS `notification_config` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `type` varchar(20) NOT NULL,
      `config_data` text,
      `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
      `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `type` (`type`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    if (mysqli_query($conn, $notification_config_sql)) {
        printStatus("✅ notification_config table created", 'success');
    } else {
        printStatus("❌ Error creating notification_config table: " . mysqli_error($conn), 'error');
    }
}

// Step 4: Create admin user if needed
if (isset($create_admin) || isset($create_tables)) {
    printStatus("\nStep 4: Creating default admin user...", 'info');
    
    // Check if admin user already exists
    $check_query = "SELECT id FROM admin_users WHERE username = 'admin'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) == 0) {
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $insert_query = "INSERT INTO admin_users (username, password_hash, email, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insert_query);
        
        if ($stmt) {
            $username = 'admin';
            $email = 'admin@smartdatalink.com';
            $full_name = 'System Administrator';
            $role = 'super_admin';
            $status = 'active';
            
            mysqli_stmt_bind_param($stmt, "ssssss", $username, $password_hash, $email, $full_name, $role, $status);
            
            if (mysqli_stmt_execute($stmt)) {
                printStatus("✅ Default admin user created successfully", 'success');
                echo "Username: admin\n";
                echo "Password: admin123\n";
                printStatus("⚠️  IMPORTANT: Change the default password after first login!", 'warning');
            } else {
                printStatus("❌ Error creating admin user: " . mysqli_stmt_error($stmt), 'error');
            }
            mysqli_stmt_close($stmt);
        } else {
            printStatus("❌ Error preparing statement: " . mysqli_error($conn), 'error');
        }
    } else {
        printStatus("ℹ️  Admin user already exists", 'info');
    }
}

// Step 5: Test password hashing
printStatus("\nStep 5: Testing password hashing...", 'info');
$test_password = 'test123';
$hashed_password = password_hash($test_password, PASSWORD_DEFAULT);
$verify_result = password_verify($test_password, $hashed_password);

echo "password_hash() available: " . (function_exists('password_hash') ? "✅ Yes" : "❌ No") . "\n";
echo "password_verify() available: " . (function_exists('password_verify') ? "✅ Yes" : "❌ No") . "\n";
echo "Password hashing test: " . ($verify_result ? "✅ Working" : "❌ Failed") . "\n";

// Step 6: Test AdminAuth class
printStatus("\nStep 6: Testing AdminAuth class...", 'info');
try {
    require_once 'app/classes/AdminAuth.php';
    $adminAuth = new AdminAuth($conn);
    printStatus("✅ AdminAuth class loaded successfully", 'success');
    
    // Test authentication
    $auth_result = $adminAuth->authenticate('admin', 'admin123');
    echo "Authentication test (admin/admin123): " . ($auth_result['success'] ? "✅ Success" : "❌ Failed") . "\n";
    
    if (!$auth_result['success']) {
        echo "Error: " . $auth_result['error'] . "\n";
    }
    
} catch (Exception $e) {
    printStatus("❌ Error loading AdminAuth class: " . $e->getMessage(), 'error');
}

// Step 7: Test session functionality
printStatus("\nStep 7: Testing session functionality...", 'info');
session_start();
$_SESSION['test_session'] = 'test_value';
$session_test = isset($_SESSION['test_session']) && $_SESSION['test_session'] === 'test_value';
echo "Session functionality: " . ($session_test ? "✅ Working" : "❌ Failed") . "\n";
unset($_SESSION['test_session']);

// Step 8: Check error logs
printStatus("\nStep 8: Checking error logs...", 'info');
$error_log_path = 'error.log';
if (file_exists($error_log_path)) {
    $error_content = file_get_contents($error_log_path);
    if (!empty(trim($error_content))) {
        printStatus("⚠️  Error log contains entries:", 'warning');
        echo $error_content . "\n";
    } else {
        printStatus("✅ Error log is clean", 'success');
    }
} else {
    printStatus("ℹ️  Error log file not found", 'info');
}

// Step 9: Final verification
printStatus("\nStep 9: Final verification...", 'info');

// Check if we can authenticate
try {
    $adminAuth = new AdminAuth($conn);
    $final_test = $adminAuth->authenticate('admin', 'admin123');
    
    if ($final_test['success']) {
        printStatus("🎉 SUCCESS: Admin login is now working!", 'success');
        echo "\nLogin Credentials:\n";
        echo "Username: admin\n";
        echo "Password: admin123\n";
        echo "\nYou can now access the admin panel at: http://localhost/smartdatalink/admin/admin_login.php\n";
    } else {
        printStatus("❌ FAILED: Admin login still not working", 'error');
        echo "Error: " . $final_test['error'] . "\n";
    }
} catch (Exception $e) {
    printStatus("❌ FAILED: Exception during final test: " . $e->getMessage(), 'error');
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "Fix script completed at: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";
?>
