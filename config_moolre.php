<?php
/**
 * Moolre Payment Gateway Configuration
 * Dynamically loads configuration from database
 * Documentation: https://docs.moolre.com
 */

// Function to get Moolre configuration from database
function getMoolreConfig($force_reload = false) {
    global $conn;
    
    static $config = null;
    
    // Cache the config to avoid multiple database queries
    if ($config === null || $force_reload) {
        $config = [
            'username' => getenv('MOOLRE_USERNAME') ?: '',
            'public_key' => getenv('MOOLRE_PUBLIC_KEY') ?: '',
            'private_key' => getenv('MOOLRE_PRIVATE_KEY') ?: '',
            'account_number' => getenv('MOOLRE_ACCOUNT_NUMBER') ?: '',
            'base_url' => 'https://api.moolre.com'
        ];
        
        // Load from database if not in environment variables
        if (empty($config['username']) || empty($config['public_key']) || empty($config['account_number'])) {
            try {
                $stmt = $conn->prepare("SELECT config_key, config_value FROM payment_config WHERE config_key IN ('moolre_username', 'moolre_public_key', 'moolre_private_key', 'moolre_account_number', 'moolre_base_url')");
                $stmt->execute();
                $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    switch ($row['config_key']) {
                        case 'moolre_username':
                            $config['username'] = $row['config_value'];
                            break;
                        case 'moolre_public_key':
                            $config['public_key'] = $row['config_value'];
                            break;
                        case 'moolre_private_key':
                            $config['private_key'] = $row['config_value'];
                            break;
                        case 'moolre_account_number':
                            $config['account_number'] = $row['config_value'];
                            break;
                        case 'moolre_base_url':
                            $config['base_url'] = $row['config_value'];
                            break;
                    }
                }
                $stmt->close();
            } catch (Exception $e) {
                error_log('Error loading Moolre config from database: ' . $e->getMessage());
            }
        }
    }
    
    return $config;
}

// Function to clear Moolre configuration cache
function clearMoolreConfigCache() {
    // This will force the next call to getMoolreConfig() to reload from database
    getMoolreConfig(true);
}

// Function to get active payment gateway
function getActivePaymentGateway() {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT config_value FROM payment_config WHERE config_key = 'active_gateway'");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        return $row ? $row['config_value'] : 'paystack'; // Default to Paystack
    } catch (Exception $e) {
        error_log('Error getting active payment gateway: ' . $e->getMessage());
        return 'paystack';
    }
}

// Get current configuration
$moolreConfig = getMoolreConfig();

// Set global variables for backward compatibility
$MOOLRE_USERNAME = $moolreConfig['username'];
$MOOLRE_PUBLIC_KEY = $moolreConfig['public_key'];
$MOOLRE_PRIVATE_KEY = $moolreConfig['private_key'];
$MOOLRE_ACCOUNT_NUMBER = $moolreConfig['account_number'];
$MOOLRE_BASE_URL = $moolreConfig['base_url'];

