<?php
/**
 * Add service_type column to services table
 * This allows admin to dynamically mark services as subscriptions vs one-time services
 */

require_once '../config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Service Type Column</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .warning { background: #fff3cd; border: 1px solid #ffeeba; color: #856404; padding: 10px; border-radius: 4px; margin: 10px 0; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 10px; text-align: left; border: 1px solid #ddd; }
        th { background: #f8f9fa; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Add Service Type Column to Services Table</h1>
        <p>This script adds a <code>service_type</code> column to track whether a service is a subscription or one-time service.</p>
        
        <?php
        try {
            // Check if column already exists
            $check = mysqli_query($conn, "SHOW COLUMNS FROM services LIKE 'service_type'");
            
            if (mysqli_num_rows($check) > 0) {
                echo '<div class="info">✓ Column <code>service_type</code> already exists in services table.</div>';
                
                // Show current values
                $result = mysqli_query($conn, "SELECT id, service_name, service_type FROM services ORDER BY id");
                echo '<h3>Current Service Types:</h3>';
                echo '<table>';
                echo '<tr><th>ID</th><th>Service Name</th><th>Type</th></tr>';
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>';
                    echo '<td>' . $row['id'] . '</td>';
                    echo '<td>' . htmlspecialchars($row['service_name']) . '</td>';
                    echo '<td><code>' . htmlspecialchars($row['service_type']) . '</code></td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<div class="info">Adding <code>service_type</code> column...</div>';
                
                // Add the column
                $sql = "ALTER TABLE services ADD COLUMN service_type ENUM('subscription', 'service') NOT NULL DEFAULT 'service' AFTER service_description";
                
                if (mysqli_query($conn, $sql)) {
                    echo '<div class="success">✅ Column added successfully!</div>';
                    
                    // Update existing services based on their names
                    $subscriptionServices = ['Netflix UHD Premium', 'Apple Music', 'iCloud Storage', 'Canva Pro', 'Snapchat Premium', 'ChatGPT Plus', 'YouTube Premium', 'Spotify Premium', 'Amazon Prime'];
                    
                    echo '<div class="info">Updating existing services...</div>';
                    
                    foreach ($subscriptionServices as $serviceName) {
                        $stmt = $conn->prepare("UPDATE services SET service_type = 'subscription' WHERE service_name = ?");
                        $stmt->bind_param("s", $serviceName);
                        $stmt->execute();
                        
                        if ($stmt->affected_rows > 0) {
                            echo '<div class="success">✓ Updated: ' . htmlspecialchars($serviceName) . ' → subscription</div>';
                        }
                        $stmt->close();
                    }
                    
                    // Show results
                    $result = mysqli_query($conn, "SELECT id, service_name, service_type FROM services ORDER BY id");
                    echo '<h3>Updated Service Types:</h3>';
                    echo '<table>';
                    echo '<tr><th>ID</th><th>Service Name</th><th>Type</th></tr>';
                    while ($row = mysqli_fetch_assoc($result)) {
                        $typeClass = $row['service_type'] === 'subscription' ? 'success' : 'info';
                        echo '<tr>';
                        echo '<td>' . $row['id'] . '</td>';
                        echo '<td>' . htmlspecialchars($row['service_name']) . '</td>';
                        echo '<td><span class="' . $typeClass . '" style="padding: 2px 8px; border-radius: 4px;"><code>' . htmlspecialchars($row['service_type']) . '</code></span></td>';
                        echo '</tr>';
                    }
                    echo '</table>';
                    
                    echo '<div class="success">';
                    echo '<h3>✅ Migration Complete!</h3>';
                    echo '<p>The services table now has a <code>service_type</code> column. Services can now be dynamically marked as subscriptions.</p>';
                    echo '</div>';
                    
                } else {
                    echo '<div class="error">❌ Error adding column: ' . mysqli_error($conn) . '</div>';
                }
            }
            
            echo '<div class="warning">';
            echo '<h3>Next Steps:</h3>';
            echo '<ol>';
            echo '<li>Update services.php to use <code>service_type</code> column instead of hardcoded names</li>';
            echo '<li>Add service_type field to admin service creation/edit forms</li>';
            echo '<li>Test creating new orders to ensure they go to the correct table</li>';
            echo '</ol>';
            echo '</div>';
            
        } catch (Exception $e) {
            echo '<div class="error">❌ Exception: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        ?>
        
        <div style="margin-top: 20px;">
            <a href="index.php" style="display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px;">← Back to Admin Dashboard</a>
        </div>
    </div>
</body>
</html>









