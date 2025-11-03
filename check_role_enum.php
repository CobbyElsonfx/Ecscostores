<?php
// Script to check the role enum values in the agents table
require_once 'config.php';

echo "<h2>Database Role Enum Check</h2>";

try {
    // Query to get the column definition for the role field
    $query = "SHOW COLUMNS FROM agents WHERE Field = 'role'";
    $result = mysqli_query($conn, $query);
    
    if ($result && $row = mysqli_fetch_assoc($result)) {
        echo "<h3>Current Role Column Definition:</h3>";
        echo "<pre>";
        print_r($row);
        echo "</pre>";
        
        // Extract enum values
        $type = $row['Type'];
        if (preg_match("/enum\('(.+)'\)/", $type, $matches)) {
            $enum_values = explode("','", $matches[1]);
            echo "<h3>Enum Values:</h3>";
            echo "<ul>";
            foreach ($enum_values as $value) {
                echo "<li>" . htmlspecialchars($value) . "</li>";
            }
            echo "</ul>";
        }
    } else {
        echo "<p>Could not fetch column information.</p>";
    }
    
    // Test insert with 'customer' role
    echo "<h3>Testing Signup Simulation:</h3>";
    $test_username = 'test_customer_' . time();
    $test_email = 'test_customer_' . time() . '@test.com';
    $test_password_hash = password_hash('test123', PASSWORD_BCRYPT);
    $test_role = 'customer';
    $test_balance = 0.00;
    
    echo "<p>Attempting to insert test user with role: <strong>$test_role</strong></p>";
    
    $stmt = $conn->prepare("INSERT INTO agents (username, email, password_hash, balance, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    if ($stmt) {
        $stmt->bind_param("sssds", $test_username, $test_email, $test_password_hash, $test_balance, $test_role);
        
        if ($stmt->execute()) {
            $insert_id = $stmt->insert_id;
            echo "<p style='color: green;'>✅ SUCCESS! Test customer account created with ID: $insert_id</p>";
            
            // Verify the insert
            $verify_stmt = $conn->prepare("SELECT id, username, email, role FROM agents WHERE id = ?");
            $verify_stmt->bind_param("i", $insert_id);
            $verify_stmt->execute();
            $verify_result = $verify_stmt->get_result();
            $user = $verify_result->fetch_assoc();
            
            echo "<h4>Inserted User Details:</h4>";
            echo "<pre>";
            print_r($user);
            echo "</pre>";
            
            // Clean up test user
            $delete_stmt = $conn->prepare("DELETE FROM agents WHERE id = ?");
            $delete_stmt->bind_param("i", $insert_id);
            $delete_stmt->execute();
            echo "<p style='color: blue;'>ℹ️ Test user deleted.</p>";
            
            $verify_stmt->close();
            $delete_stmt->close();
        } else {
            echo "<p style='color: red;'>❌ ERROR: " . $stmt->error . "</p>";
            echo "<p>Error Code: " . $stmt->errno . "</p>";
        }
        $stmt->close();
    } else {
        echo "<p style='color: red;'>❌ Error preparing statement: " . mysqli_error($conn) . "</p>";
    }
    
    // Also test with 'agent' role for comparison
    echo "<hr><h3>Testing with 'agent' role for comparison:</h3>";
    $test_username2 = 'test_agent_' . time();
    $test_email2 = 'test_agent_' . time() . '@test.com';
    $test_role2 = 'agent';
    
    $stmt2 = $conn->prepare("INSERT INTO agents (username, email, password_hash, balance, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    if ($stmt2) {
        $stmt2->bind_param("sssds", $test_username2, $test_email2, $test_password_hash, $test_balance, $test_role2);
        
        if ($stmt2->execute()) {
            $insert_id2 = $stmt2->insert_id;
            echo "<p style='color: green;'>✅ SUCCESS! Test agent account created with ID: $insert_id2</p>";
            
            // Clean up
            $delete_stmt2 = $conn->prepare("DELETE FROM agents WHERE id = ?");
            $delete_stmt2->bind_param("i", $insert_id2);
            $delete_stmt2->execute();
            echo "<p style='color: blue;'>ℹ️ Test agent user deleted.</p>";
            $delete_stmt2->close();
        } else {
            echo "<p style='color: red;'>❌ ERROR with agent role: " . $stmt2->error . "</p>";
        }
        $stmt2->close();
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
}

mysqli_close($conn);
?>


