<?php
/**
 * Diagnostic Script: Check service_orders table status column definition
 * This script will help identify what status values are valid for the service_orders table
 */

require_once '../config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Service Orders Status Column Check</title>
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
        <h1>Service Orders Status Column Diagnostic</h1>
        <p>This script checks the status column definition for service_orders and subscription_orders tables.</p>
        
        <?php
        try {
            // Check if service_orders table exists
            $tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'service_orders'");
            if (mysqli_num_rows($tableCheck) == 0) {
                echo '<div class="error">❌ Error: service_orders table does not exist.</div>';
                exit;
            }
            
            // Get column definition for service_orders
            echo '<h2>service_orders Table</h2>';
            $result = mysqli_query($conn, "SHOW COLUMNS FROM service_orders WHERE Field = 'status'");
            if ($result && mysqli_num_rows($result) > 0) {
                $column = mysqli_fetch_assoc($result);
                echo '<div class="info">';
                echo '<strong>Status Column Definition:</strong><br>';
                echo '<pre>' . print_r($column, true) . '</pre>';
                
                // Extract ENUM values if it's an ENUM type
                if (stripos($column['Type'], 'enum') !== false) {
                    preg_match("/enum\((.+)\)/i", $column['Type'], $matches);
                    if (isset($matches[1])) {
                        $enumValues = explode(',', $matches[1]);
                        $enumValues = array_map(function($val) {
                            return trim($val, "'\"");
                        }, $enumValues);
                        
                        echo '<h3>Valid ENUM Values (' . count($enumValues) . ' values):</h3>';
                        echo '<div style="margin: 10px 0;">';
                        foreach ($enumValues as $val) {
                            echo '<span style="display: inline-block; padding: 5px 10px; margin: 3px; background: #d4edda; color: #155724; border-radius: 4px; font-family: monospace;">' . htmlspecialchars($val) . '</span>';
                        }
                        echo '</div>';
                        
                        // Test which values work
                        echo '<h3>Status Value Compatibility Test:</h3>';
                        $testValues = ['paid', 'completed', 'processing', 'delivered', 'pending', 'failed'];
                        echo '<table>';
                        echo '<tr><th>Status Value</th><th>In ENUM?</th><th>Case Match?</th><th>Compatible?</th></tr>';
                        
                        foreach ($testValues as $testVal) {
                            $exactMatch = in_array($testVal, $enumValues);
                            $caseInsensitiveMatch = in_array(strtolower($testVal), array_map('strtolower', $enumValues));
                            $isCompatible = $exactMatch || $caseInsensitiveMatch;
                            
                            echo '<tr>';
                            echo '<td><code>' . htmlspecialchars($testVal) . '</code></td>';
                            echo '<td>' . ($exactMatch ? '<span style="color: green; font-weight: bold;">✓ Exact Match</span>' : '<span style="color: orange;">⚠ Case-insensitive</span>') . '</td>';
                            echo '<td>' . ($caseInsensitiveMatch ? 'Yes' : 'No') . '</td>';
                            echo '<td>' . ($isCompatible ? '<span style="color: green; font-weight: bold;">✓ Compatible</span>' : '<span style="color: red; font-weight: bold;">✗ Will Fail</span>') . '</td>';
                            echo '</tr>';
                        }
                        echo '</table>';
                        
                        // Show raw SQL for reference
                        echo '<h3>Raw ENUM Definition:</h3>';
                        echo '<pre style="background: #f8f9fa; padding: 10px; border-radius: 4px;">' . htmlspecialchars($column['Type']) . '</pre>';
                    }
                } else {
                    echo '<div class="warning">⚠️ Status column is NOT an ENUM type. It is: <code>' . htmlspecialchars($column['Type']) . '</code></div>';
                    echo '<p>This means any string value can be stored, but there might be application-level constraints.</p>';
                }
                echo '</div>';
            } else {
                echo '<div class="error">❌ Could not find status column in service_orders table.</div>';
            }
            
            // Check subscription_orders table
            echo '<h2>subscription_orders Table</h2>';
            $subCheck = mysqli_query($conn, "SHOW COLUMNS FROM subscription_orders WHERE Field = 'status'");
            if ($subCheck && mysqli_num_rows($subCheck) > 0) {
                $subColumn = mysqli_fetch_assoc($subCheck);
                echo '<div class="info">';
                echo '<strong>Status Column Definition:</strong><br>';
                echo '<pre>' . print_r($subColumn, true) . '</pre>';
                
                if (stripos($subColumn['Type'], 'enum') !== false) {
                    preg_match("/enum\((.+)\)/i", $subColumn['Type'], $matches);
                    if (isset($matches[1])) {
                        $enumValues = explode(',', $matches[1]);
                        $enumValues = array_map(function($val) {
                            return trim($val, "'\"");
                        }, $enumValues);
                        
                        echo '<h3>Valid ENUM Values (' . count($enumValues) . ' values):</h3>';
                        echo '<div style="margin: 10px 0;">';
                        foreach ($enumValues as $val) {
                            echo '<span style="display: inline-block; padding: 5px 10px; margin: 3px; background: #d4edda; color: #155724; border-radius: 4px; font-family: monospace;">' . htmlspecialchars($val) . '</span>';
                        }
                        echo '</div>';
                        
                        // Test which values work
                        echo '<h3>Status Value Compatibility Test:</h3>';
                        $testValues = ['paid', 'completed', 'processing', 'delivered', 'pending', 'failed'];
                        echo '<table>';
                        echo '<tr><th>Status Value</th><th>In ENUM?</th><th>Case Match?</th><th>Compatible?</th></tr>';
                        
                        foreach ($testValues as $testVal) {
                            $exactMatch = in_array($testVal, $enumValues);
                            $caseInsensitiveMatch = in_array(strtolower($testVal), array_map('strtolower', $enumValues));
                            $isCompatible = $exactMatch || $caseInsensitiveMatch;
                            
                            echo '<tr>';
                            echo '<td><code>' . htmlspecialchars($testVal) . '</code></td>';
                            echo '<td>' . ($exactMatch ? '<span style="color: green; font-weight: bold;">✓ Exact Match</span>' : '<span style="color: orange;">⚠ Case-insensitive</span>') . '</td>';
                            echo '<td>' . ($caseInsensitiveMatch ? 'Yes' : 'No') . '</td>';
                            echo '<td>' . ($isCompatible ? '<span style="color: green; font-weight: bold;">✓ Compatible</span>' : '<span style="color: red; font-weight: bold;">✗ Will Fail</span>') . '</td>';
                            echo '</tr>';
                        }
                        echo '</table>';
                        
                        // Show raw SQL for reference
                        echo '<h3>Raw ENUM Definition:</h3>';
                        echo '<pre style="background: #f8f9fa; padding: 10px; border-radius: 4px;">' . htmlspecialchars($subColumn['Type']) . '</pre>';
                    }
                } else {
                    echo '<div class="warning">⚠️ Status column is NOT an ENUM type. It is: <code>' . htmlspecialchars($subColumn['Type']) . '</code></div>';
                }
                echo '</div>';
            }
            
            // Check current status values in use
            echo '<h2>Current Status Values in Database</h2>';
            
            // service_orders
            $statusCounts = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM service_orders GROUP BY status ORDER BY count DESC");
            if ($statusCounts && mysqli_num_rows($statusCounts) > 0) {
                echo '<h3>service_orders Table:</h3>';
                echo '<table>';
                echo '<tr><th>Status Value</th><th>Count</th></tr>';
                while ($row = mysqli_fetch_assoc($statusCounts)) {
                    echo '<tr><td><code>' . htmlspecialchars($row['status']) . '</code></td><td>' . $row['count'] . '</td></tr>';
                }
                echo '</table>';
            } else {
                echo '<div class="info">No orders found in service_orders table.</div>';
            }
            
            // subscription_orders
            $subStatusCounts = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM subscription_orders GROUP BY status ORDER BY count DESC");
            if ($subStatusCounts && mysqli_num_rows($subStatusCounts) > 0) {
                echo '<h3>subscription_orders Table:</h3>';
                echo '<table>';
                echo '<tr><th>Status Value</th><th>Count</th></tr>';
                while ($row = mysqli_fetch_assoc($subStatusCounts)) {
                    echo '<tr><td><code>' . htmlspecialchars($row['status']) . '</code></td><td>' . $row['count'] . '</td></tr>';
                }
                echo '</table>';
            } else {
                echo '<div class="info">No orders found in subscription_orders table.</div>';
            }
            
            // SQL to fix ENUM if needed
            echo '<h2>SQL Fix (If Needed)</h2>';
            echo '<div class="warning">';
            echo '<p><strong>If you need to add \'paid\' and \'completed\' to the ENUM, run these SQL commands:</strong></p>';
            echo '<pre style="background: #f8f9fa; padding: 10px; border-radius: 4px;">';
            echo "-- For service_orders table:\n";
            echo "ALTER TABLE service_orders MODIFY COLUMN status ENUM('pending', 'processing', 'delivered', 'failed', 'paid', 'completed') NOT NULL DEFAULT 'pending';\n\n";
            echo "-- For subscription_orders table:\n";
            echo "ALTER TABLE subscription_orders MODIFY COLUMN status ENUM('pending', 'processing', 'delivered', 'failed', 'paid', 'completed') NOT NULL DEFAULT 'pending';\n";
            echo '</pre>';
            echo '<p><strong>⚠️ Warning:</strong> Always backup your database before running ALTER TABLE commands!</p>';
            echo '</div>';
            
            // Recommendations
            echo '<h2>Recommendations</h2>';
            echo '<div class="info">';
            echo '<strong>Based on the analysis above:</strong><br>';
            echo '<ol>';
            echo '<li>If the status column is an ENUM, ensure it includes at least one of: paid, completed, processing, or delivered</li>';
            echo '<li>The code now tries multiple status values in order: paid → completed → processing → delivered</li>';
            echo '<li>If all fail, check the error logs for the specific error message</li>';
            echo '<li>Consider updating the ENUM definition to include all needed status values</li>';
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

