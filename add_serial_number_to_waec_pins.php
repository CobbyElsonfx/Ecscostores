<?php
/**
 * Migration Script: Add serial_number column to waec_pins table
 * WAEC pins have both serial number and 12-digit PIN
 */

require_once 'config.php';

echo "<h2>Adding Serial Number Column to waec_pins Table...</h2>";
echo "<pre>";

// Check if column already exists
$check_query = "SHOW COLUMNS FROM `waec_pins` LIKE 'serial_number'";
$result = mysqli_query($conn, $check_query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "✓ Serial number column already exists in waec_pins table\n";
} else {
    // Add serial_number column
    $sql = "ALTER TABLE `waec_pins` 
            ADD COLUMN `serial_number` VARCHAR(50) NULL AFTER `pin_code`";
    
    if (mysqli_query($conn, $sql)) {
        echo "✓ Serial number column added successfully to waec_pins table\n";
    } else {
        echo "✗ Error adding serial_number column: " . mysqli_error($conn) . "\n";
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "Migration completed!\n";
echo str_repeat("=", 60) . "\n";

echo "</pre>";
mysqli_close($conn);
?>



