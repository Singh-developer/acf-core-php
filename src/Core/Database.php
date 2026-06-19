<?php

namespace ACF\Core;

use PDO;
use PDOException;
use ACF\Exceptions\ACFException;

/**
 * Database
 *
 * Thin singleton wrapper around PDO. Keeps its own connection so it
 * never conflicts with whatever database layer your host application
 * already uses — just configure it once at boot time.
 */
class Database
{
    /** @var PDO|null */
    private static $connection = null;

    /** @var array */
    private static $config = [];

    /**
     * Configure connection details. Call this once during app bootstrap,
     * before any other ACF call.
     *
     * @param array $config ['host','dbname','username','password','port','charset']
     */
    public static function configure(array $config): void
    {
        self::$config = array_merge([
            'host'     => '127.0.0.1',
            'port'     => 3306,
            'dbname'   => '',
            'username' => 'root',
            'password' => '',
            'charset'  => 'utf8mb4',
        ], $config);

        // Force a fresh connection if reconfigured.
        self::$connection = null;
    }

    /**
     * Allow injecting an existing PDO instance (e.g. one your app
     * already created) instead of letting ACF open its own.
     */
    public static function useConnection(PDO $pdo): void
    {
        self::$connection = $pdo;
    }

    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        if (empty(self::$config)) {
            throw new ACFException(
                'ACF Database is not configured. Call Database::configure() or Database::useConnection() before using the plugin.'
            );
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            self::$config['host'],
            self::$config['port'],
            self::$config['dbname'],
            self::$config['charset']
        );

        try {
            self::$connection = new PDO($dsn, self::$config['username'], self::$config['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            throw new ACFException('ACF could not connect to the database: ' . $e->getMessage(), 0, $e);
        }

        return self::$connection;
    }
}
