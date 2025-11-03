<?php
// Quick database structure verification
require_once '../config.php';

echo "<h2>Database Structure Verification</h2>";

// Check if tables exist
$tables_to_check = [
    'admin_users' => [
        'id', 'username', 'password_hash', 'email', 'full_name', 'phone', 
        'role', 'status', 'last_login', 'created_at', 'updated_at'
    ],
    'admin_login_logs' => [
        'id', 'admin_id', 'username', 'ip_address', 'user_agent', 
        'login_status', 'failure_reason', 'created_at'
    ],
    'notification_config' => [
        'id', 'type', 'config_data', 'created_at', 'updated_at'
    ]
];

foreach ($tables_to_check as $table_name => $expected_columns) {
    echo "<h3>Table: $table_name</h3>";
    
    // Check if table exists
    $table_check = "SHOW TABLES LIKE '$table_name'";
    $table_result = mysqli_query($conn, $table_check);
    
    if (mysqli_num_rows($table_result) > 0) {
        echo "✅ Table exists<br>";
        
        // Check columns
        $columns_query = "SHOW COLUMNS FROM $table_name";
        $columns_result = mysqli_query($conn, $columns_query);
        $existing_columns = [];
        
        while ($row = mysqli_fetch_assoc($columns_result)) {
            $existing_columns[] = $row['Field'];
        }
        
        echo "Columns found: " . implode(', ', $existing_columns) . "<br>";
        
        // Check for missing columns
        $missing_columns = array_diff($expected_columns, $existing_columns);
        if (empty($missing_columns)) {
            echo "✅ All required columns present<br>";
        } else {
            echo "❌ Missing columns: " . implode(', ', $missing_columns) . "<br>";
        }
        
        // Check for extra columns
        $extra_columns = array_diff($existing_columns, $expected_columns);
        if (!empty($extra_columns)) {
            echo "ℹ️ Extra columns: " . implode(', ', $extra_columns) . "<br>";
        }
        
    } else {
        echo "❌ Table does not exist<br>";
    }
    
    echo "<hr>";
}

// Check for admin users
echo "<h3>Admin Users Check</h3>";
$admin_check = "SELECT COUNT(*) as count FROM admin_users";
$admin_result = mysqli_query($conn, $admin_check);

if ($admin_result) {
    $count = mysqli_fetch_assoc($admin_result)['count'];
    echo "Admin users count: $count<br>";
    
    if ($count > 0) {
        $users_query = "SELECT username, role, status FROM admin_users";
        $users_result = mysqli_query($conn, $users_query);
        
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Username</th><th>Role</th><th>Status</th></tr>";
        while ($row = mysqli_fetch_assoc($users_result)) {
            echo "<tr>";
            echo "<td>" . $row['username'] . "</td>";
            echo "<td>" . $row['role'] . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "❌ No admin users found<br>";
    }
} else {
    echo "❌ Error checking admin users: " . mysqli_error($conn) . "<br>";
}

echo "<p><a href='check_login_issues.php'>Run Full Diagnostic</a> | <a href='setup_database.php'>Setup Database</a> | <a href='admin_login.php'>Test Login</a></p>";
?>
