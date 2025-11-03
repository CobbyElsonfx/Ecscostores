<?php

namespace App\classes;

/**
 * Database Configuration Class
 * Handles secure database configuration with environment-based settings
 */
class DatabaseConfig
{
    private static $instance = null;
    private $config = [];
    
    private function __construct()
    {
        $this->loadConfiguration();
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Load database configuration based on environment
     */
    private function loadConfiguration(): void
    {
        // Check if we're in production environment
        $isProduction = $this->isProductionEnvironment();
        
        if ($isProduction) {
            // Production configuration - should use environment variables
            $this->config = [
                'host' => $_ENV['DB_HOST'] ?? 'localhost',
                'username' => $_ENV['DB_USERNAME'] ?? 'root',
                'password' => $_ENV['DB_PASSWORD'] ?? '',
                'database' => $_ENV['DB_DATABASE'] ?? 'esco',
                'charset' => 'utf8mb4',
                'port' => (int)($_ENV['DB_PORT'] ?? 3306),
                'timeout' => 30,
                'ssl' => [
                    'enabled' => filter_var($_ENV['DB_SSL'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'ca' => $_ENV['DB_SSL_CA'] ?? null,
                    'cert' => $_ENV['DB_SSL_CERT'] ?? null,
                    'key' => $_ENV['DB_SSL_KEY'] ?? null,
                ],
                'debug_mode' => false,
                'log_errors' => true,
            ];
        } else {
            // Development configuration
            $this->config = [
                'host' => 'localhost',
                'username' => 'root',
                'password' => '',
                'database' => 'dataceic_esco',
                'charset' => 'utf8mb4',
                'port' => 3306,
                'timeout' => 30,
                'ssl' => [
                    'enabled' => false,
                    'ca' => null,
                    'cert' => null,
                    'key' => null,
                ],
                'debug_mode' => true,
                'log_errors' => true,
            ];
        }
    }
    
    /**
     * Check if we're in production environment
     */
    private function isProductionEnvironment(): bool
    {
        // Check multiple indicators for production environment
        return (
            (isset($_SERVER['SERVER_NAME']) && !in_array($_SERVER['SERVER_NAME'], ['localhost', '127.0.0.1'])) ||
            (isset($_ENV['APP_ENV']) && $_ENV['APP_ENV'] === 'production') ||
            (defined('APP_ENV') && APP_ENV === 'production')
        );
    }
    
    /**
     * Get configuration value
     */
    public function get(string $key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }
    
    /**
     * Get all configuration
     */
    public function getAll(): array
    {
        return $this->config;
    }
    
    /**
     * Get database connection parameters
     */
    public function getConnectionParams(): array
    {
        return [
            'host' => $this->config['host'],
            'username' => $this->config['username'],
            'password' => $this->config['password'],
            'database' => $this->config['database'],
            'port' => $this->config['port'],
            'charset' => $this->config['charset'],
            'timeout' => $this->config['timeout'],
        ];
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization
     */
    public function __wakeup()
    {
        throw new \Exception("Cannot unserialize singleton");
    }
}
