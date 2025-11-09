<?php
/**
 * Migration: Add payment_reference column to orders_payments table
 * This column stores the payment reference used by payment gateways (Paystack, Moolre)
 */

require_once 'config.php';

echo "<h2>Adding payment_reference Column to orders_payments Table...</h2><pre>";

// Check if column already exists
$checkColumn = $conn->query("SHOW COLUMNS FROM orders_payments LIKE 'payment_reference'");

if ($checkColumn && $checkColumn->num_rows > 0) {
    echo "✓ payment_reference column already exists in orders_payments table (skipped)\n";
} else {
    // Add payment_reference column
    $sql = "ALTER TABLE `orders_payments` 
            ADD COLUMN `payment_reference` VARCHAR(255) NULL AFTER `payment_method`,
            ADD INDEX `idx_payment_reference` (`payment_reference`)";
    
    if (mysqli_query($conn, $sql)) {
        echo "✓ payment_reference column added successfully to orders_payments table\n";
        echo "✓ Index created on payment_reference column\n";
    } else {
        echo "✗ Error adding payment_reference column: " . mysqli_error($conn) . "\n";
        
        // Try without index if that fails
        $sql2 = "ALTER TABLE `orders_payments` 
                 ADD COLUMN `payment_reference` VARCHAR(255) NULL AFTER `payment_method`";
        
        if (mysqli_query($conn, $sql2)) {
            echo "✓ payment_reference column added successfully (without index)\n";
            
            // Try to add index separately
            $indexSql = "ALTER TABLE `orders_payments` ADD INDEX `idx_payment_reference` (`payment_reference`)";
            if (mysqli_query($conn, $indexSql)) {
                echo "✓ Index created on payment_reference column\n";
            } else {
                echo "⚠ Index creation failed (non-critical): " . mysqli_error($conn) . "\n";
            }
        } else {
            echo "✗ Error adding payment_reference column (second attempt): " . mysqli_error($conn) . "\n";
        }
    }
}

echo "\n============================================================\n";
echo "Migration completed!\n";
echo "============================================================\n";
echo "</pre>";

mysqli_close($conn);
?>

