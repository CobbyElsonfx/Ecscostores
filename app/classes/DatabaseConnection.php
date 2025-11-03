<?php

namespace App\classes;

use mysqli;
use Exception;

/**
 * Secure Singleton Database Connection Class
 * Provides a single, secure database connection throughout the application
 */
class DatabaseConnection
{
    private static $instance = null;
    private $connection = null;
    private $config = null;
    private $isConnected = false;
    
    private function __construct()
    {
        $this->config = DatabaseConfig::getInstance();
        $this->connect();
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
     * Get database connection
     */
    public function getConnection(): mysqli
    {
        if (!$this->isConnected || !$this->connection) {
            $this->reconnect();
        }
        return $this->connection;
    }
    
    /**
     * Establish database connection
     */
    private function connect(): void
    {
        try {
            $params = $this->config->getConnectionParams();
            
            // Create connection with error reporting disabled
            $this->connection = @new mysqli(
                $params['host'],
                $params['username'],
                $params['password'],
                $params['database'],
                $params['port']
            );
            
            // Check connection
            if ($this->connection->connect_error) {
                $this->logError("Database connection failed: " . $this->connection->connect_error);
                throw new Exception("Database connection failed");
            }
            
            // Set charset
            if (!$this->connection->set_charset($params['charset'])) {
                $this->logError("Error setting charset: " . $this->connection->error);
                throw new Exception("Failed to set database charset");
            }
            
            // Set timezone
            $this->setTimezone();
            
            // Set SQL mode for better security
            $this->setSecureSQLMode();
            
            $this->isConnected = true;
            
        } catch (Exception $e) {
            $this->logError("Database connection error: " . $e->getMessage());
            $this->isConnected = false;
            throw $e;
        }
    }
    
    /**
     * Reconnect to database
     */
    public function reconnect(): void
    {
        if ($this->connection) {
            $this->connection->close();
        }
        $this->isConnected = false;
        $this->connect();
    }
    
    /**
     * Set timezone for database connection
     */
    private function setTimezone(): void
    {
        $timezone = $this->config->get('timezone', '+00:00');
        $query = "SET time_zone = ?";
        
        if ($stmt = $this->connection->prepare($query)) {
            $stmt->bind_param("s", $timezone);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    /**
     * Set secure SQL mode
     */
    private function setSecureSQLMode(): void
    {
        $secureMode = "STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION";
        $query = "SET sql_mode = ?";
        
        if ($stmt = $this->connection->prepare($query)) {
            $stmt->bind_param("s", $secureMode);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    /**
     * Execute prepared statement safely
     */
    public function executePreparedStatement(string $query, array $params = [], string $types = ''): array
    {
        $result = ['success' => false, 'data' => null, 'error' => null];
        
        try {
            if (!$this->isConnected) {
                $this->reconnect();
            }
            
            $stmt = $this->connection->prepare($query);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->connection->error);
            }
            
            if (!empty($params)) {
                if (empty($types)) {
                    $types = str_repeat('s', count($params)); // Default to string types
                }
                $stmt->bind_param($types, ...$params);
            }
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $resultSet = $stmt->get_result();
            if ($resultSet) {
                $data = [];
                while ($row = $resultSet->fetch_assoc()) {
                    $data[] = $row;
                }
                $result['data'] = $data;
            }
            
            $result['success'] = true;
            $stmt->close();
            
        } catch (Exception $e) {
            $result['error'] = $e->getMessage();
            $this->logError("Prepared statement error: " . $e->getMessage());
        }
        
        return $result;
    }
    
    /**
     * Execute query with error handling
     */
    public function executeQuery(string $query): array
    {
        $result = ['success' => false, 'data' => null, 'error' => null];
        
        try {
            if (!$this->isConnected) {
                $this->reconnect();
            }
            
            $queryResult = $this->connection->query($query);
            
            if ($queryResult === false) {
                throw new Exception("Query failed: " . $this->connection->error);
            }
            
            // Handle different types of queries
            if ($queryResult === true) {
                // INSERT, UPDATE, DELETE queries
                $result['success'] = true;
                $result['affected_rows'] = $this->connection->affected_rows;
                $result['insert_id'] = $this->connection->insert_id;
            } else {
                // SELECT queries
                $data = [];
                while ($row = $queryResult->fetch_assoc()) {
                    $data[] = $row;
                }
                $result['data'] = $data;
                $result['success'] = true;
                $queryResult->free();
            }
            
        } catch (Exception $e) {
            $result['error'] = $e->getMessage();
            $this->logError("Query execution error: " . $e->getMessage());
        }
        
        return $result;
    }
    
    /**
     * Escape string for safe database queries
     */
    public function escapeString(string $string): string
    {
        if (!$this->isConnected) {
            $this->reconnect();
        }
        return $this->connection->real_escape_string($string);
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction(): bool
    {
        if (!$this->isConnected) {
            $this->reconnect();
        }
        return $this->connection->begin_transaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit(): bool
    {
        if (!$this->isConnected) {
            return false;
        }
        return $this->connection->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback(): bool
    {
        if (!$this->isConnected) {
            return false;
        }
        return $this->connection->rollback();
    }
    
    /**
     * Check if connected
     */
    public function isConnected(): bool
    {
        return $this->isConnected && $this->connection && !$this->connection->connect_error;
    }
    
    /**
     * Get connection info
     */
    public function getConnectionInfo(): array
    {
        if (!$this->isConnected) {
            return ['connected' => false];
        }
        
        return [
            'connected' => true,
            'host' => $this->connection->host_info,
            'server_version' => $this->connection->server_info,
            'client_version' => $this->connection->client_info,
            'charset' => $this->connection->character_set_name(),
        ];
    }
    
    /**
     * Log errors
     */
    private function logError(string $message): void
    {
        if ($this->config->get('log_errors', true)) {
            $logMessage = "[" . date('Y-m-d H:i:s') . "] " . $message . PHP_EOL;
            error_log($logMessage, 3, __DIR__ . '/../../logs/database.log');
        }
        
        if ($this->config->get('debug_mode', false)) {
            error_log($message);
        }
    }
    
    /**
     * Close connection
     */
    public function close(): void
    {
        if ($this->connection) {
            $this->connection->close();
            $this->connection = null;
            $this->isConnected = false;
        }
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
        throw new Exception("Cannot unserialize singleton");
    }
    
    /**
     * Destructor - close connection
     */
    public function __destruct()
    {
        $this->close();
    }
}
