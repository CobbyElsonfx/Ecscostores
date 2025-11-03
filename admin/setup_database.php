<?php
// Database setup script for admin system
require_once '../config.php';

echo "<h2>Admin Database Setup</h2>";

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

// Create notification_config table if it doesn't exist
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

try {
    // Create admin_users table
    echo "<h3>1. Creating admin_users table...</h3>";
    if (mysqli_query($conn, $admin_users_sql)) {
        echo "✅ admin_users table created successfully<br>";
    } else {
        echo "❌ Error creating admin_users table: " . mysqli_error($conn) . "<br>";
    }
    
    // Create admin_login_logs table
    echo "<h3>2. Creating admin_login_logs table...</h3>";
    if (mysqli_query($conn, $admin_login_logs_sql)) {
        echo "✅ admin_login_logs table created successfully<br>";
    } else {
        echo "❌ Error creating admin_login_logs table: " . mysqli_error($conn) . "<br>";
    }
    
    // Create notification_config table
    echo "<h3>3. Creating notification_config table...</h3>";
    if (mysqli_query($conn, $notification_config_sql)) {
        echo "✅ notification_config table created successfully<br>";
    } else {
        echo "❌ Error creating notification_config table: " . mysqli_error($conn) . "<br>";
    }
    
    // Insert default notification configs
    echo "<h3>4. Setting up notification configurations...</h3>";
    
    // SMS config
    $sms_config = json_encode([
        'enabled' => false,
        'provider' => 'generic',
        'api_url' => '',
        'api_key' => '',
        'sender_id' => '',
        'username' => '',
        'password' => '',
        'phone_number' => ''
    ]);
    
    $sms_query = "INSERT IGNORE INTO notification_config (type, config_data) VALUES ('sms', ?)";
    $stmt = mysqli_prepare($conn, $sms_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $sms_config);
        mysqli_stmt_execute($stmt);
        echo "✅ SMS notification config created<br>";
    }
    
    // Email config
    $email_config = json_encode([
        'enabled' => false,
        'smtp_host' => '',
        'smtp_port' => 587,
        'smtp_username' => '',
        'smtp_password' => '',
        'from_email' => '',
        'from_name' => 'Smartdatalink Admin'
    ]);
    
    $email_query = "INSERT IGNORE INTO notification_config (type, config_data) VALUES ('email', ?)";
    $stmt = mysqli_prepare($conn, $email_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $email_config);
        mysqli_stmt_execute($stmt);
        echo "✅ Email notification config created<br>";
    }
    
    // Create default admin user
    echo "<h3>5. Creating default admin user...</h3>";
    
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
                echo "✅ Default admin user created successfully<br>";
                echo "<strong>Login Credentials:</strong><br>";
                echo "Username: admin<br>";
                echo "Password: admin123<br>";
                echo "<p style='color: red;'><strong>Important:</strong> Please change the default password after first login!</p>";
            } else {
                echo "❌ Error creating admin user: " . mysqli_stmt_error($stmt) . "<br>";
            }
            mysqli_stmt_close($stmt);
        } else {
            echo "❌ Error preparing statement: " . mysqli_error($conn) . "<br>";
        }
    } else {
        echo "ℹ️ Admin user already exists<br>";
    }
    
    echo "<hr>";
    echo "<h3>Setup Complete!</h3>";
    echo "<p>You can now <a href='admin_login.php' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>go to the login page</a> and test the admin login.</p>";
    
} catch (Exception $e) {
    echo "❌ Error during setup: " . $e->getMessage() . "<br>";
}
?>
