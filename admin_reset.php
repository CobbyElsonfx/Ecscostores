<?php
/**
 * Admin Password Reset Script
 * This script helps you access the admin dashboard by checking existing admin users
 * and optionally resetting the password
 */

require_once 'config.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Admin Password Reset - Smartdatalink</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #10B981; background: #D1FAE5; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #EF4444; background: #FEE2E2; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: #3B82F6; background: #DBEAFE; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .warning { color: #F59E0B; background: #FEF3C7; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .credentials { background: #F3F4F6; padding: 15px; border-radius: 5px; margin: 10px 0; font-family: monospace; }
        button { background: #3B82F6; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        button:hover { background: #2563EB; }
        .danger { background: #EF4444; }
        .danger:hover { background: #DC2626; }
        input { padding: 8px; margin: 5px; border: 1px solid #D1D5DB; border-radius: 4px; }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🔐 Smartdatalink Admin Password Reset</h1>";

// Check if admin_users table exists
$tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'admin_users'");
if (mysqli_num_rows($tableCheck) == 0) {
    echo "<div class='error'>❌ admin_users table does not exist. Please run the setup script first.</div>";
    echo "<p><a href='admin/pages/create_admin_users_table.php'>Run Admin Setup</a></p>";
    exit;
}

// Get current admin users
echo "<h2>📊 Current Admin Users</h2>";
$result = mysqli_query($conn, "SELECT id, username, email, role, status, created_at, last_login FROM admin_users ORDER BY created_at DESC");

if (mysqli_num_rows($result) > 0) {
    echo "<table border='1' cellpadding='10' cellspacing='0' style='width: 100%; border-collapse: collapse;'>";
    echo "<tr style='background: #F3F4F6;'><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Last Login</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        $statusColor = $row['status'] == 'active' ? '#10B981' : '#EF4444';
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td><strong>{$row['username']}</strong></td>";
        echo "<td>{$row['email']}</td>";
        echo "<td>{$row['role']}</td>";
        echo "<td style='color: $statusColor;'>{$row['status']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "<td>" . ($row['last_login'] ? $row['last_login'] : 'Never') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<div class='warning'>⚠️ No admin users found in the database.</div>";
}

// Handle password reset
if ($_POST['action'] == 'reset_password') {
    $username = trim($_POST['username']);
    $new_password = trim($_POST['new_password']);
    
    if (empty($username) || empty($new_password)) {
        echo "<div class='error'>❌ Username and password are required.</div>";
    } else {
        // Check if user exists
        $checkStmt = mysqli_prepare($conn, "SELECT id, username FROM admin_users WHERE username = ?");
        mysqli_stmt_bind_param($checkStmt, "s", $username);
        mysqli_stmt_execute($checkStmt);
        $result = mysqli_stmt_get_result($checkStmt);
        
        if (mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            
            // Hash the new password
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password
            $updateStmt = mysqli_prepare($conn, "UPDATE admin_users SET password_hash = ?, updated_at = NOW() WHERE username = ?");
            mysqli_stmt_bind_param($updateStmt, "ss", $password_hash, $username);
            
            if (mysqli_stmt_execute($updateStmt)) {
                echo "<div class='success'>✅ Password updated successfully for user: <strong>$username</strong></div>";
                echo "<div class='credentials'>";
                echo "<strong>New Login Credentials:</strong><br>";
                echo "Username: <code>$username</code><br>";
                echo "Password: <code>$new_password</code>";
                echo "</div>";
            } else {
                echo "<div class='error'>❌ Failed to update password: " . mysqli_error($conn) . "</div>";
            }
            mysqli_stmt_close($updateStmt);
        } else {
            echo "<div class='error'>❌ User '$username' not found.</div>";
        }
        mysqli_stmt_close($checkStmt);
    }
}

// Handle creating new admin user
if ($_POST['action'] == 'create_admin') {
    $username = trim($_POST['new_username']);
    $password = trim($_POST['new_password']);
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    
    if (empty($username) || empty($password)) {
        echo "<div class='error'>❌ Username and password are required.</div>";
    } else {
        // Check if username already exists
        $checkStmt = mysqli_prepare($conn, "SELECT id FROM admin_users WHERE username = ?");
        mysqli_stmt_bind_param($checkStmt, "s", $username);
        mysqli_stmt_execute($checkStmt);
        $result = mysqli_stmt_get_result($checkStmt);
        
        if (mysqli_num_rows($result) > 0) {
            echo "<div class='error'>❌ Username '$username' already exists.</div>";
        } else {
            // Create new admin user
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = mysqli_prepare($conn, "INSERT INTO admin_users (username, password_hash, email, full_name, role, status) VALUES (?, ?, ?, ?, 'admin', 'active')");
            mysqli_stmt_bind_param($insertStmt, "ssss", $username, $password_hash, $email, $full_name);
            
            if (mysqli_stmt_execute($insertStmt)) {
                echo "<div class='success'>✅ New admin user created successfully!</div>";
                echo "<div class='credentials'>";
                echo "<strong>New Login Credentials:</strong><br>";
                echo "Username: <code>$username</code><br>";
                echo "Password: <code>$password</code>";
                echo "</div>";
            } else {
                echo "<div class='error'>❌ Failed to create admin user: " . mysqli_error($conn) . "</div>";
            }
            mysqli_stmt_close($insertStmt);
        }
        mysqli_stmt_close($checkStmt);
    }
}

// Default credentials from setup script
echo "<div class='info'>";
echo "<h3>🔑 Default Admin Credentials (from setup script)</h3>";
echo "<div class='credentials'>";
echo "Username: <code>admin</code><br>";
echo "Password: <code>admin123</code>";
echo "</div>";
echo "<p><strong>Try these credentials first!</strong></p>";
echo "</div>";

// Password Reset Form
echo "<h2>🔄 Reset Admin Password</h2>";
echo "<form method='POST'>";
echo "<input type='hidden' name='action' value='reset_password'>";
echo "<p><label>Username: <input type='text' name='username' placeholder='admin' required></label></p>";
echo "<p><label>New Password: <input type='password' name='new_password' placeholder='newpassword123' required></label></p>";
echo "<button type='submit'>Reset Password</button>";
echo "</form>";

// Create New Admin Form
echo "<h2>➕ Create New Admin User</h2>";
echo "<form method='POST'>";
echo "<input type='hidden' name='action' value='create_admin'>";
echo "<p><label>Username: <input type='text' name='new_username' placeholder='newadmin' required></label></p>";
echo "<p><label>Password: <input type='password' name='new_password' placeholder='password123' required></label></p>";
echo "<p><label>Email: <input type='email' name='email' placeholder='admin@smartdatalink.com'></label></p>";
echo "<p><label>Full Name: <input type='text' name='full_name' placeholder='Admin User'></label></p>";
echo "<button type='submit'>Create Admin</button>";
echo "</form>";

// Quick Access Links
echo "<h2>🚀 Quick Access</h2>";
echo "<p><a href='admin/admin_login.php' style='background: #10B981; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block;'>Go to Admin Login</a></p>";
echo "<p><a href='admin/pages/create_admin_users_table.php' style='background: #3B82F6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block;'>Run Admin Setup</a></p>";

echo "</div></body></html>";
?>





