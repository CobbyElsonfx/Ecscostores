<?php
/**
 * Payment Gateway Setup Script
 * Sets up database configuration for payment gateway switching
 * Run this once to initialize the payment gateway configuration
 */

require_once '../config.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['admin_id'])) {
    die('Access denied. Admin authentication required.');
}

$success = [];
$errors = [];

try {
    // Ensure payment_config table exists
    $createTableSQL = "
    CREATE TABLE IF NOT EXISTS `payment_config` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `config_key` varchar(100) NOT NULL,
        `config_value` text,
        `description` text,
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `config_key` (`config_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    if ($conn->query($createTableSQL)) {
        $success[] = "Payment configuration table ensured";
    }
    
    // Default configuration values
    $defaultConfigs = [
        'active_gateway' => [
            'value' => 'paystack',
            'description' => 'Active payment gateway (paystack or moolre)'
        ],
        'paystack_public_key' => [
            'value' => '',
            'description' => 'Paystack public API key'
        ],
        'paystack_secret_key' => [
            'value' => '',
            'description' => 'Paystack secret API key'
        ],
        'paystack_base_url' => [
            'value' => 'https://api.paystack.co',
            'description' => 'Paystack API base URL'
        ],
        'moolre_username' => [
            'value' => '',
            'description' => 'Moolre account username'
        ],
        'moolre_public_key' => [
            'value' => '',
            'description' => 'Moolre public API key'
        ],
        'moolre_private_key' => [
            'value' => '',
            'description' => 'Moolre private API key'
        ],
        'moolre_account_number' => [
            'value' => '',
            'description' => 'Moolre wallet account number'
        ],
        'moolre_base_url' => [
            'value' => 'https://api.moolre.com',
            'description' => 'Moolre API base URL'
        ],
        'moolre_webhook_secret' => [
            'value' => bin2hex(random_bytes(16)),
            'description' => 'Secret for verifying Moolre webhook authenticity'
        ]
    ];
    
    // Insert or update default configurations
    $stmt = $conn->prepare("INSERT INTO payment_config (config_key, config_value, description) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE description = ?");
    
    foreach ($defaultConfigs as $key => $config) {
        $stmt->bind_param("ssss", $key, $config['value'], $config['description'], $config['description']);
        if ($stmt->execute()) {
            $success[] = "Configuration key '$key' initialized";
        } else {
            $errors[] = "Failed to initialize '$key': " . $stmt->error;
        }
    }
    $stmt->close();
    
    // Add moolre_transaction_id column to afa_registrations if it doesn't exist
    $checkColumn = $conn->query("SHOW COLUMNS FROM afa_registrations LIKE 'moolre_transaction_id'");
    if ($checkColumn->num_rows == 0) {
        $alterSQL = "ALTER TABLE afa_registrations ADD COLUMN moolre_transaction_id VARCHAR(100) DEFAULT NULL AFTER payment_reference";
        if ($conn->query($alterSQL)) {
            $success[] = "Added moolre_transaction_id column to afa_registrations";
        } else {
            $errors[] = "Failed to add moolre_transaction_id column: " . $conn->error;
        }
    }
    
    // Add payment_reference column to orders_payments if it doesn't exist
    $checkColumn = $conn->query("SHOW COLUMNS FROM orders_payments LIKE 'payment_reference'");
    if ($checkColumn->num_rows == 0) {
        $alterSQL = "ALTER TABLE orders_payments ADD COLUMN payment_reference VARCHAR(100) DEFAULT NULL";
        if ($conn->query($alterSQL)) {
            $success[] = "Added payment_reference column to orders_payments";
        } else {
            $errors[] = "Failed to add payment_reference column: " . $conn->error;
        }
    }
    
    $conn->close();
    
} catch (Exception $e) {
    $errors[] = "Setup error: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full">
        <div class="bg-gray-800 rounded-2xl shadow-2xl p-8 border border-gray-700">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 rounded-full mb-4">
                    <i class="fas fa-credit-card text-3xl"></i>
                </div>
                <h1 class="text-3xl font-bold mb-2">Payment Gateway Setup</h1>
                <p class="text-gray-400">Database configuration for payment gateway switching</p>
            </div>

            <!-- Success Messages -->
            <?php if (!empty($success)): ?>
            <div class="bg-green-900 bg-opacity-50 border border-green-700 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-green-300 mb-2 flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    Setup Successful
                </h3>
                <ul class="text-sm text-green-200 space-y-1">
                    <?php foreach ($success as $msg): ?>
                    <li>✓ <?= htmlspecialchars($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
            <div class="bg-red-900 bg-opacity-50 border border-red-700 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-red-300 mb-2 flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    Setup Errors
                </h3>
                <ul class="text-sm text-red-200 space-y-1">
                    <?php foreach ($errors as $error): ?>
                    <li>✗ <?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Next Steps -->
            <div class="bg-blue-900 bg-opacity-30 border border-blue-700 rounded-lg p-6 mb-6">
                <h3 class="font-semibold text-blue-300 mb-3 flex items-center">
                    <i class="fas fa-lightbulb mr-2"></i>
                    Next Steps
                </h3>
                <ol class="text-sm text-blue-200 space-y-2 list-decimal list-inside">
                    <li>Go to <strong>Payment Settings</strong> in the admin panel</li>
                    <li>Configure your Paystack credentials (if using Paystack)</li>
                    <li>Configure your Moolre credentials (if using Moolre)</li>
                    <li>Select the active payment gateway</li>
                    <li>Save configuration and test with a small payment</li>
                </ol>
            </div>

            <!-- Webhook Information -->
            <div class="bg-purple-900 bg-opacity-30 border border-purple-700 rounded-lg p-6 mb-6">
                <h3 class="font-semibold text-purple-300 mb-3 flex items-center">
                    <i class="fas fa-link mr-2"></i>
                    Webhook URLs
                </h3>
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-purple-200 font-semibold">Moolre Webhook:</p>
                        <code class="block bg-gray-900 px-3 py-2 rounded mt-1 text-green-400 break-all">
                            <?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . '/api/webhook/moolre_payment.php' ?>
                        </code>
                    </div>
                    <div>
                        <p class="text-purple-200 font-semibold">Paystack Webhook:</p>
                        <code class="block bg-gray-900 px-3 py-2 rounded mt-1 text-green-400 break-all">
                            <?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . '/api/webhook/paystack.php' ?>
                        </code>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="space-y-3">
                <a href="index.php?page=payment_config" 
                   class="block w-full bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-center text-white font-semibold py-4 px-6 rounded-xl transition-all duration-200 shadow-lg hover:shadow-xl">
                    <i class="fas fa-cog mr-2"></i>Go to Payment Settings
                </a>
                <a href="index.php" 
                   class="block w-full bg-gray-700 hover:bg-gray-600 text-center text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200">
                    <i class="fas fa-home mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Documentation Link -->
        <div class="mt-6 text-center">
            <p class="text-gray-400 text-sm">
                <i class="fas fa-book mr-2"></i>
                Need help? Read the <a href="../PAYMENT_GATEWAY_GUIDE.md" target="_blank" class="text-blue-400 hover:text-blue-300 underline">Payment Gateway Guide</a>
            </p>
        </div>
    </div>
</body>
</html>

