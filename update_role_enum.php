<?php
// Script to update the role enum in the agents table
require_once 'config.php';

echo "<h2>Update Role Enum in Database</h2>";

try {
    // First, check current enum values
    echo "<h3>1. Checking current enum values...</h3>";
    $check_query = "SHOW COLUMNS FROM agents WHERE Field = 'role'";
    $check_result = mysqli_query($conn, $check_query);
    
    if ($check_result && $row = mysqli_fetch_assoc($check_result)) {
        echo "<p>Current type: <strong>" . htmlspecialchars($row['Type']) . "</strong></p>";
    }
    
    // Update the enum to: agent, super_agent, customer
    echo "<h3>2. Updating enum to: agent, super_agent, customer...</h3>";
    
    // We need to use MODIFY COLUMN to change the enum
    $alter_query = "ALTER TABLE agents MODIFY COLUMN role ENUM('agent', 'super_agent', 'customer') DEFAULT 'agent'";
    
    if (mysqli_query($conn, $alter_query)) {
        echo "<p style='color: green;'>✅ SUCCESS! Role enum updated successfully.</p>";
        
        // Verify the change
        $verify_query = "SHOW COLUMNS FROM agents WHERE Field = 'role'";
        $verify_result = mysqli_query($conn, $verify_query);
        
        if ($verify_result && $verify_row = mysqli_fetch_assoc($verify_result)) {
            echo "<h3>3. Verification:</h3>";
            echo "<p>New type: <strong>" . htmlspecialchars($verify_row['Type']) . "</strong></p>";
            
            // Extract enum values
            if (preg_match("/enum\('(.+)'\)/", $verify_row['Type'], $matches)) {
                $enum_values = explode("','", $matches[1]);
                echo "<h4>Valid enum values:</h4>";
                echo "<ul>";
                foreach ($enum_values as $value) {
                    echo "<li>" . htmlspecialchars($value) . "</li>";
                }
                echo "</ul>";
            }
        }
        
        echo "<hr>";
        echo "<h3>✅ Database Update Complete!</h3>";
        echo "<p>You can now use 'agent', 'super_agent', and 'customer' as roles.</p>";
        echo "<p><a href='register.php'>Go to Registration Page</a></p>";
        
    } else {
        echo "<p style='color: red;'>❌ ERROR: " . mysqli_error($conn) . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
}

mysqli_close($conn);
?>

