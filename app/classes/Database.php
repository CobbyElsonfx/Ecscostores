<?php

namespace App\classes;

use mysqli;

/**
 * Database Class - Legacy wrapper for backward compatibility
 * @deprecated Use DatabaseConnection::getInstance()->getConnection() instead
 */
class Database
{
    private static $connection = null;
    
    /**
     * Get database connection (legacy method)
     * @deprecated Use DatabaseConnection::getInstance()->getConnection() instead
     * @return mysqli
     */
    public static function db(): mysqli
    {
        if (self::$connection === null) {
            $dbConnection = DatabaseConnection::getInstance();
            self::$connection = $dbConnection->getConnection();
        }
        return self::$connection;
    }
    
    /**
     * Execute a query with proper error handling
     * @param string $query SQL query to execute
     * @return array Result array with success, data, and error information
     */
    public static function query(string $query): array
    {
        $dbConnection = DatabaseConnection::getInstance();
        return $dbConnection->executeQuery($query);
    }
    
    /**
     * Execute a prepared statement
     * @param string $query SQL query with placeholders
     * @param array $params Parameters to bind
     * @param string $types Parameter types (s=string, i=integer, d=double, b=blob)
     * @return array Result array with success, data, and error information
     */
    public static function preparedQuery(string $query, array $params = [], string $types = ''): array
    {
        $dbConnection = DatabaseConnection::getInstance();
        return $dbConnection->executePreparedStatement($query, $params, $types);
    }
    
    /**
     * Escape string for safe database queries
     * @param string $string String to escape
     * @return string Escaped string
     */
    public static function escape(string $string): string
    {
        $dbConnection = DatabaseConnection::getInstance();
        return $dbConnection->escapeString($string);
    }
    
    /**
     * Begin a database transaction
     * @return bool True on success, false on failure
     */
    public static function beginTransaction(): bool
    {
        $dbConnection = DatabaseConnection::getInstance();
        return $dbConnection->beginTransaction();
    }
    
    /**
     * Commit a database transaction
     * @return bool True on success, false on failure
     */
    public static function commit(): bool
    {
        $dbConnection = DatabaseConnection::getInstance();
        return $dbConnection->commit();
    }
    
    /**
     * Rollback a database transaction
     * @return bool True on success, false on failure
     */
    public static function rollback(): bool
    {
        $dbConnection = DatabaseConnection::getInstance();
        return $dbConnection->rollback();
    }
    
    /**
     * Check if database is connected
     * @return bool True if connected, false otherwise
     */
    public static function isConnected(): bool
    {
        $dbConnection = DatabaseConnection::getInstance();
        return $dbConnection->isConnected();
    }
    
    /**
     * Get connection information
     * @return array Connection information
     */
    public static function getConnectionInfo(): array
    {
        $dbConnection = DatabaseConnection::getInstance();
        return $dbConnection->getConnectionInfo();
    }
}

