<?php
/**
 * Migration Script: Add email column to public_afa_registrations table
 * This script adds the email field required for Paystack payments
 */

require_once 'config.php';

echo "<h2>Adding Email Column to public_afa_registrations Table...</h2>";
echo "<pre>";

// Check if column already exists
$check_query = "SHOW COLUMNS FROM `public_afa_registrations` LIKE 'email'";
$result = mysqli_query($conn, $check_query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "✓ Email column already exists in public_afa_registrations table\n";
} else {
    // Add email column
    $sql = "ALTER TABLE `public_afa_registrations` 
            ADD COLUMN `email` VARCHAR(255) NULL AFTER `phone_number`";
    
    if (mysqli_query($conn, $sql)) {
        echo "✓ Email column added successfully to public_afa_registrations table\n";
    } else {
        echo "✗ Error adding email column: " . mysqli_error($conn) . "\n";
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "Migration completed!\n";
echo str_repeat("=", 60) . "\n";

echo "</pre>";
mysqli_close($conn);
?>

