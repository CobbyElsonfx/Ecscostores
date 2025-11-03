<?php
// Insert Digital Service Packages
require_once 'config.php';

echo "<h1>Inserting Digital Service Packages</h1>";

// Insert default packages
$insert_packages = "INSERT INTO digital_service_packages (service_id, package_name, package_code, price, duration, description) VALUES 
    (1, 'Netflix Basic', 'NF_BASIC', 15.00, '1 month', 'Netflix Basic plan - 1 screen'),
    (1, 'Netflix Standard', 'NF_STD', 25.00, '1 month', 'Netflix Standard plan - 2 screens'),
    (1, 'Netflix Premium', 'NF_PREM', 35.00, '1 month', 'Netflix Premium plan - 4 screens'),
    (2, 'Apple Music Individual', 'AM_IND', 12.00, '1 month', 'Apple Music Individual plan'),
    (2, 'Apple Music Family', 'AM_FAM', 20.00, '1 month', 'Apple Music Family plan'),
    (3, 'Spotify Free', 'SPOT_FREE', 0.00, '1 month', 'Spotify Free plan'),
    (3, 'Spotify Premium', 'SPOT_PREM', 15.00, '1 month', 'Spotify Premium plan'),
    (4, 'YouTube Premium Individual', 'YT_IND', 18.00, '1 month', 'YouTube Premium Individual plan'),
    (4, 'YouTube Premium Family', 'YT_FAM', 30.00, '1 month', 'YouTube Premium Family plan'),
    (5, 'Amazon Prime Video', 'APV', 22.00, '1 month', 'Amazon Prime Video plan')
    ON DUPLICATE KEY UPDATE price = VALUES(price)";

if (mysqli_query($conn, $insert_packages)) {
    echo "✅ Digital service packages inserted successfully<br>";
} else {
    echo "❌ Error inserting packages: " . mysqli_error($conn) . "<br>";
}

echo "<h2>Digital Service Packages Inserted!</h2>";
echo "<p>All digital service packages have been added to the database.</p>";

mysqli_close($conn);
?>






