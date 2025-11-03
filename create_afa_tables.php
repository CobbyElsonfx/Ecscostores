<?php
/**
 * Simple AFA Tables Creation Script
 * Run this file to create all missing AFA registration tables
 */

require_once 'config.php';

echo "<h2>Creating AFA Registration Tables...</h2>";
echo "<pre>";

$success = true;

// Table 1: afa_settings
echo "\n1. Creating 'afa_settings' table...\n";
$sql1 = "CREATE TABLE IF NOT EXISTS `afa_settings` (
  `setting_key` VARCHAR(100) NOT NULL PRIMARY KEY,
  `setting_value` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

if (mysqli_query($conn, $sql1)) {
    echo "✓ Table 'afa_settings' created successfully\n";
} else {
    echo "✗ Error creating 'afa_settings': " . mysqli_error($conn) . "\n";
    $success = false;
}

// Table 2: afa_registrations
echo "\n2. Creating 'afa_registrations' table...\n";
$sql2 = "CREATE TABLE IF NOT EXISTS `afa_registrations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT(11) NOT NULL,
  `fullname` VARCHAR(255) NOT NULL,
  `phone_number` VARCHAR(50) NOT NULL,
  `residence` VARCHAR(255) NOT NULL,
  `region` VARCHAR(100) NOT NULL,
  `occupation` VARCHAR(255) NOT NULL,
  `id_number` VARCHAR(100) NOT NULL,
  `id_type` VARCHAR(50) NOT NULL,
  `fee_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `payment_reference` VARCHAR(100) NOT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_by` INT(11) DEFAULT NULL,
  `approved_at` DATETIME DEFAULT NULL,
  `rejection_reason` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_payment_status` (`payment_status`),
  INDEX `idx_status` (`status`),
  INDEX `idx_payment_reference` (`payment_reference`),
  INDEX `idx_approved_by` (`approved_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

if (mysqli_query($conn, $sql2)) {
    echo "✓ Table 'afa_registrations' created successfully\n";
} else {
    echo "✗ Error creating 'afa_registrations': " . mysqli_error($conn) . "\n";
    $success = false;
}

// Table 3: public_afa_registrations
echo "\n3. Creating 'public_afa_registrations' table...\n";
$sql3 = "CREATE TABLE IF NOT EXISTS `public_afa_registrations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `fullname` VARCHAR(255) NOT NULL,
  `phone_number` VARCHAR(50) NOT NULL,
  `residence` VARCHAR(255) NOT NULL,
  `region` VARCHAR(100) NOT NULL,
  `occupation` VARCHAR(255) NOT NULL,
  `id_number` VARCHAR(100) NOT NULL,
  `id_type` VARCHAR(50) NOT NULL,
  `fee_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `payment_reference` VARCHAR(100) NOT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_by` INT(11) DEFAULT NULL,
  `approved_at` DATETIME DEFAULT NULL,
  `rejection_reason` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_payment_status` (`payment_status`),
  INDEX `idx_status` (`status`),
  INDEX `idx_payment_reference` (`payment_reference`),
  INDEX `idx_approved_by` (`approved_by`),
  INDEX `idx_phone_number` (`phone_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

if (mysqli_query($conn, $sql3)) {
    echo "✓ Table 'public_afa_registrations' created successfully\n";
} else {
    echo "✗ Error creating 'public_afa_registrations': " . mysqli_error($conn) . "\n";
    $success = false;
}

// Insert default settings
echo "\n4. Inserting default AFA settings...\n";
$settings = [
    ['afa_registration_fee_public', '100.00'],
    ['afa_registration_fee_agent', '80.00'],
    ['afa_registration_fee_super_agent', '60.00']
];

foreach ($settings as $setting) {
    $key = $setting[0];
    $value = $setting[1];
    
    $sql = "INSERT INTO `afa_settings` (`setting_key`, `setting_value`) 
            VALUES ('$key', '$value') 
            ON DUPLICATE KEY UPDATE `setting_value` = '$value'";
    
    if (mysqli_query($conn, $sql)) {
        echo "✓ Setting '$key' = GHS $value\n";
    } else {
        echo "✗ Error inserting setting '$key': " . mysqli_error($conn) . "\n";
    }
}

// Verify tables
echo "\n5. Verifying tables...\n";
$tables = ['afa_settings', 'afa_registrations', 'public_afa_registrations'];
foreach ($tables as $table) {
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    if ($result && mysqli_num_rows($result) > 0) {
        echo "✓ Table '$table' exists\n";
    } else {
        echo "✗ Table '$table' NOT FOUND!\n";
        $success = false;
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
if ($success) {
    echo "✓✓✓ SUCCESS! All AFA tables created successfully! ✓✓✓\n";
    echo "\nYou can now:\n";
    echo "- Visit public_afa_registration.php for public registrations\n";
    echo "- Visit admin/pages/afa_settings.php to configure fees\n";
    echo "- Visit admin/pages/afa_management.php to manage registrations\n";
} else {
    echo "✗✗✗ ERRORS OCCURRED! Check messages above. ✗✗✗\n";
}
echo str_repeat("=", 60) . "\n";

echo "</pre>";

mysqli_close($conn);
?>



