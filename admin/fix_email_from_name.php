<?php
/**
 * Fix Email From Name - Update Megabytehub/MegabyteHub to Escostores
 * Run this script once to update the email configuration in the database
 */

require_once '../config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Email From Name</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 10px; border-radius: 4px; margin: 10px 0; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Fix Email From Name Configuration</h1>
        <p>This script will update the email "From Name" configuration from "Megabytehub" or "MegabyteHub" to "Escostores" in the database.</p>
        
        <?php
        try {
            // Check if notification_config table exists
            $checkTable = mysqli_query($conn, "SHOW TABLES LIKE 'notification_config'");
            if (mysqli_num_rows($checkTable) == 0) {
                echo '<div class="error">❌ Error: notification_config table does not exist. Please run setup_database.php first.</div>';
                exit;
            }
            
            // Get current email configuration
            $result = mysqli_query($conn, "SELECT * FROM notification_config WHERE type = 'email'");
            
            if (!$result) {
                echo '<div class="error">❌ Error querying database: ' . mysqli_error($conn) . '</div>';
                exit;
            }
            
            if (mysqli_num_rows($result) == 0) {
                echo '<div class="info">ℹ️ No email configuration found. Creating default configuration with Escostores...</div>';
                
                // Create default email config
                $defaultConfig = json_encode([
                    'enabled' => false,
                    'smtp_host' => '',
                    'smtp_port' => 587,
                    'smtp_username' => '',
                    'smtp_password' => '',
                    'from_email' => '',
                    'from_name' => 'Escostores'
                ]);
                
                $stmt = mysqli_prepare($conn, "INSERT INTO notification_config (type, config_data) VALUES ('email', ?)");
                mysqli_stmt_bind_param($stmt, "s", $defaultConfig);
                
                if (mysqli_stmt_execute($stmt)) {
                    echo '<div class="success">✅ Default email configuration created successfully with From Name: Escostores</div>';
                } else {
                    echo '<div class="error">❌ Failed to create default configuration: ' . mysqli_error($conn) . '</div>';
                }
                mysqli_stmt_close($stmt);
            } else {
                $row = mysqli_fetch_assoc($result);
                $configData = json_decode($row['config_data'], true);
                
                if (!$configData) {
                    echo '<div class="error">❌ Error: Invalid JSON in config_data</div>';
                    exit;
                }
                
                $oldFromName = $configData['from_name'] ?? 'Not set';
                
                echo '<div class="info">📋 Current configuration:</div>';
                echo '<pre>' . print_r($configData, true) . '</pre>';
                
                // Check if from_name contains Megabytehub (case-insensitive)
                $needsUpdate = false;
                if (isset($configData['from_name'])) {
                    $fromNameLower = strtolower($configData['from_name']);
                    if (strpos($fromNameLower, 'megabytehub') !== false || 
                        strpos($fromNameLower, 'megabyte hub') !== false ||
                        strpos($fromNameLower, 'smartdatalink') !== false) {
                        $needsUpdate = true;
                    }
                }
                
                if ($needsUpdate || empty($configData['from_name'])) {
                    // Update from_name to Escostores
                    $configData['from_name'] = 'Escostores';
                    
                    $updatedConfig = json_encode($configData);
                    $stmt = mysqli_prepare($conn, "UPDATE notification_config SET config_data = ? WHERE type = 'email'");
                    mysqli_stmt_bind_param($stmt, "s", $updatedConfig);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        echo '<div class="success">✅ Email configuration updated successfully!</div>';
                        echo '<div class="info">📝 Changed From Name: "' . htmlspecialchars($oldFromName) . '" → "Escostores"</div>';
                        
                        // Verify the update
                        $verifyResult = mysqli_query($conn, "SELECT config_data FROM notification_config WHERE type = 'email'");
                        $verifyRow = mysqli_fetch_assoc($verifyResult);
                        $verifyConfig = json_decode($verifyRow['config_data'], true);
                        echo '<div class="info">✅ Verification - New From Name: ' . htmlspecialchars($verifyConfig['from_name']) . '</div>';
                    } else {
                        echo '<div class="error">❌ Failed to update configuration: ' . mysqli_error($conn) . '</div>';
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    echo '<div class="success">✅ From Name is already set to: "' . htmlspecialchars($configData['from_name']) . '"</div>';
                    echo '<div class="info">ℹ️ No changes needed.</div>';
                }
            }
            
            echo '<div class="info" style="margin-top: 20px;">';
            echo '<strong>Next Steps:</strong><br>';
            echo '1. Go to Admin Dashboard → Notification Management<br>';
            echo '2. Verify the Email Configuration shows "Escostores" as From Name<br>';
            echo '3. Test sending an email to confirm the header is correct<br>';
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
