<?php
// Setup DSTV Packages Table
require_once '../config.php';

echo "<h1>Setting up DSTV Packages Table</h1>";

// Create dstv_packages table
$create_table = "CREATE TABLE IF NOT EXISTS `dstv_packages` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `package_name` VARCHAR(255) NOT NULL,
    `package_description` TEXT DEFAULT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    `sort_order` INT(11) DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `package_name` (`package_name`),
    KEY `is_active` (`is_active`),
    KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (mysqli_query($conn, $create_table)) {
    echo "✅ DSTV packages table created successfully<br>";
} else {
    echo "❌ Error creating table: " . mysqli_error($conn) . "<br>";
}

// Insert default DSTV packages
$default_packages = [
    ['DSTV Premium', 'Premium entertainment with all channels', 299.00, 1],
    ['DSTV Compact Plus', 'Great variety of channels', 149.00, 2],
    ['DSTV Compact', 'Popular choice for families', 99.00, 3],
    ['DSTV Confam', 'Family entertainment package', 79.00, 4],
    ['DSTV Family', 'Family package', 69.00, 5],
    ['DSTV Yanga', 'Sports and entertainment', 49.00, 6],
    ['DSTV Access', 'Basic entertainment package', 39.00, 7],
    ['DSTV Padi', 'Basic entertainment package', 29.00, 8]
];

foreach ($default_packages as $package) {
    $insert = "INSERT INTO dstv_packages (package_name, package_description, price, sort_order, is_active) 
               VALUES (?, ?, ?, ?, 1) 
               ON DUPLICATE KEY UPDATE 
               package_description = VALUES(package_description), 
               price = VALUES(price), 
               sort_order = VALUES(sort_order)";
    
    $stmt = $conn->prepare($insert);
    $stmt->bind_param("ssdi", $package[0], $package[1], $package[2], $package[3]);
    
    if ($stmt->execute()) {
        echo "✅ Package '{$package[0]}' inserted/updated successfully<br>";
    } else {
        echo "❌ Error inserting package '{$package[0]}': " . $stmt->error . "<br>";
    }
    $stmt->close();
}

echo "<h2>DSTV Packages Table Setup Complete!</h2>";
echo "<p>You can now manage DSTV packages from the admin panel.</p>";

mysqli_close($conn);
?>







