<?php

/**
 * SupportCare MVC - Database Connection
 *
 * Centralizes the PDO database connection.
 * Database credentials are loaded from environment variables.
 */

class Database
{
    private static ?PDO $connection = null;

    /**
     * Return the shared PDO database connection.
     */
    public static function connect(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = getenv('DB_HOST');
        $database = getenv('DB_NAME');
        $username = getenv('DB_USER');
        $password = getenv('DB_PASS');

        if (
            $host === false || $host === '' ||
            $database === false || $database === '' ||
            $username === false || $username === '' ||
            $password === false
        ) {
            error_log('SupportCare: Database configuration is incomplete.');

            throw new RuntimeException(
                'Database configuration is incomplete.'
            );
        }

        $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            self::$connection = new PDO(
                $dsn,
                $username,
                $password,
                $options
            );

            return self::$connection;

        } catch (PDOException $exception) {
            error_log(
                'SupportCare database connection failed: ' .
                $exception->getMessage()
            );

            throw new RuntimeException(
                'A database connection error occurred.',
                0,
                $exception
            );
        }
    }
}
