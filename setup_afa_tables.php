<?php
/**
 * AFA Registration Tables Setup Script
 * 
 * This script creates all necessary database tables for the AFA registration system.
 * Run this file once to set up the database structure.
 * 
 * Tables created:
 * 1. afa_settings - Configuration settings
 * 2. afa_registrations - Registrations from logged-in users
 * 3. public_afa_registrations - Registrations from public users
 */

require_once 'config.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// HTML Header
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AFA Tables Setup</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            width: 100%;
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
        }
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .status {
            padding: 15px;
            margin: 15px 0;
            border-radius: 8px;
            font-size: 14px;
            line-height: 1.6;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        .icon {
            margin-right: 8px;
        }
        .table-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .table-info h3 {
            color: #495057;
            margin-bottom: 15px;
            font-size: 18px;
        }
        .table-list {
            list-style: none;
            padding: 0;
        }
        .table-list li {
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
            color: #495057;
        }
        .table-list li:last-child {
            border-bottom: none;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 20px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #5568d3;
        }
        pre {
            background: #f4f4f4;
            padding: 15px;
            border-radius: 6px;
            overflow-x: auto;
            font-size: 12px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 AFA Registration Tables Setup</h1>
        <p class="subtitle">Setting up database tables for the AFA registration system...</p>

<?php

$tables_created = [];
$errors = [];
$warnings = [];

// Check database connection
if (!$conn) {
    echo '<div class="status error">';
    echo '<span class="icon">❌</span>';
    echo '<strong>Database Connection Failed!</strong><br>';
    echo 'Error: ' . htmlspecialchars(mysqli_connect_error());
    echo '</div>';
    exit();
}

echo '<div class="status info">';
echo '<span class="icon">✓</span> Database connection established successfully';
echo '</div>';

// Read SQL file
$sql_file = __DIR__ . '/setup_afa_tables.sql';
if (!file_exists($sql_file)) {
    echo '<div class="status error">';
    echo '<span class="icon">❌</span>';
    echo '<strong>SQL file not found!</strong><br>';
    echo 'Expected location: ' . htmlspecialchars($sql_file);
    echo '</div>';
    exit();
}

$sql_content = file_get_contents($sql_file);

// Split SQL into individual statements
$statements = array_filter(
    array_map('trim', explode(';', $sql_content)),
    function($statement) {
        // Filter out comments and empty statements
        $statement = trim($statement);
        return !empty($statement) && 
               !preg_match('/^--/', $statement) && 
               !preg_match('/^\/\*/', $statement);
    }
);

echo '<div class="table-info">';
echo '<h3>📋 Tables to be created:</h3>';
echo '<ul class="table-list">';
echo '<li>✓ afa_settings - Configuration settings for AFA registration fees</li>';
echo '<li>✓ afa_registrations - Registrations from logged-in users (agents)</li>';
echo '<li>✓ public_afa_registrations - Registrations from public users</li>';
echo '</ul>';
echo '</div>';

// Execute each statement
foreach ($statements as $statement) {
    $statement = trim($statement);
    if (empty($statement)) continue;
    
    // Execute the statement
    if (mysqli_query($conn, $statement)) {
        // Detect what was created/modified
        if (stripos($statement, 'CREATE TABLE') !== false) {
            preg_match('/CREATE TABLE.*?`([^`]+)`/i', $statement, $matches);
            if (isset($matches[1])) {
                $tables_created[] = $matches[1];
            }
        } elseif (stripos($statement, 'INSERT INTO') !== false) {
            preg_match('/INSERT INTO.*?`([^`]+)`/i', $statement, $matches);
            if (isset($matches[1])) {
                echo '<div class="status success">';
                echo '<span class="icon">✓</span> Default settings inserted into ' . htmlspecialchars($matches[1]);
                echo '</div>';
            }
        }
    } else {
        $error = mysqli_error($conn);
        // Check if error is about table already existing
        if (stripos($error, 'already exists') !== false) {
            preg_match('/Table \'([^\']+)\'/i', $error, $matches);
            $table_name = isset($matches[1]) ? $matches[1] : 'unknown';
            $warnings[] = "Table '$table_name' already exists (skipped)";
        } else {
            $errors[] = "SQL Error: " . $error;
        }
    }
}

// Display results
if (!empty($tables_created)) {
    echo '<div class="status success">';
    echo '<span class="icon">✓</span>';
    echo '<strong>Success!</strong> The following tables were created:<br>';
    foreach ($tables_created as $table) {
        echo '&nbsp;&nbsp;• ' . htmlspecialchars($table) . '<br>';
    }
    echo '</div>';
}

if (!empty($warnings)) {
    echo '<div class="status warning">';
    echo '<span class="icon">⚠️</span>';
    echo '<strong>Warnings:</strong><br>';
    foreach ($warnings as $warning) {
        echo '&nbsp;&nbsp;• ' . htmlspecialchars($warning) . '<br>';
    }
    echo '</div>';
}

if (!empty($errors)) {
    echo '<div class="status error">';
    echo '<span class="icon">❌</span>';
    echo '<strong>Errors occurred:</strong><br>';
    foreach ($errors as $error) {
        echo '&nbsp;&nbsp;• ' . htmlspecialchars($error) . '<br>';
    }
    echo '</div>';
}

// Verify tables exist
echo '<div class="table-info">';
echo '<h3>🔍 Verifying table structure:</h3>';
echo '<ul class="table-list">';

$required_tables = ['afa_settings', 'afa_registrations', 'public_afa_registrations'];
foreach ($required_tables as $table) {
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    if ($result && mysqli_num_rows($result) > 0) {
        // Get column count
        $columns = mysqli_query($conn, "SHOW COLUMNS FROM `$table`");
        $col_count = mysqli_num_rows($columns);
        echo '<li>✓ ' . htmlspecialchars($table) . ' (' . $col_count . ' columns)</li>';
    } else {
        echo '<li>❌ ' . htmlspecialchars($table) . ' - NOT FOUND!</li>';
    }
}
echo '</ul>';
echo '</div>';

// Check default settings
echo '<div class="table-info">';
echo '<h3>⚙️ Default AFA Registration Fees:</h3>';
echo '<ul class="table-list">';

$settings_result = mysqli_query($conn, "SELECT setting_key, setting_value FROM afa_settings WHERE setting_key LIKE 'afa_registration_fee_%'");
if ($settings_result && mysqli_num_rows($settings_result) > 0) {
    while ($row = mysqli_fetch_assoc($settings_result)) {
        $key_display = str_replace('afa_registration_fee_', '', $row['setting_key']);
        $key_display = ucwords(str_replace('_', ' ', $key_display));
        echo '<li>' . htmlspecialchars($key_display) . ': GHS ' . htmlspecialchars($row['setting_value']) . '</li>';
    }
} else {
    echo '<li>⚠️ No default settings found. Please configure fees in the admin panel.</li>';
}
echo '</ul>';
echo '</div>';

// Final status
if (empty($errors)) {
    echo '<div class="status success">';
    echo '<span class="icon">🎉</span>';
    echo '<strong>Setup Complete!</strong><br>';
    echo 'All AFA registration tables have been created successfully. You can now use the AFA registration system.';
    echo '</div>';
    
    echo '<div style="margin-top: 30px;">';
    echo '<a href="public_afa_registration.php" class="btn">Go to Public Registration</a>';
    echo '<a href="admin/pages/afa_settings.php" class="btn" style="margin-left: 10px;">Configure Settings</a>';
    echo '<a href="admin/pages/afa_management.php" class="btn" style="margin-left: 10px;">Manage Registrations</a>';
    echo '</div>';
} else {
    echo '<div class="status error">';
    echo '<span class="icon">❌</span>';
    echo '<strong>Setup Failed!</strong><br>';
    echo 'Some errors occurred during setup. Please check the errors above and try again.';
    echo '</div>';
}

mysqli_close($conn);
?>

    </div>
</body>
</html>



