<?php
/**
 * CafeSign - Database Connection (PDO Singleton)
 *
 * Enforces UTF-8 (utf8mb4), prepared statements, and exception error handling.
 */

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $instance = null;

    /**
     * Get the PDO connection singleton
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../../config/config.php';
            $db = $config['db'];

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $db['host'],
                $db['port'] ?? 3306,
                $db['dbname'],
                $db['charset'] ?? 'utf8mb4'
            );

            $options = $db['options'] ?? [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $db['user'], $db['password'], $options);
            } catch (PDOException $e) {
                // If in development mode, include helpful message; otherwise suppress details
                $isDebug = $config['app']['debug'] ?? false;
                $msg = $isDebug
                    ? sprintf("Database Connection Failed [Host: %s, DB: %s, User: %s]: %s", $db['host'] ?? 'unknown', $db['dbname'] ?? 'unknown', $db['user'] ?? 'unknown', $e->getMessage())
                    : 'A database connection error occurred. Please contact the administrator.';
                throw new RuntimeException($msg, (int)$e->getCode(), $e);
            }
        }

        return self::$instance;
    }

    /**
     * Reset connection instance (useful for unit testing)
     */
    public static function resetConnection(): void
    {
        self::$instance = null;
    }
}
