<?php
declare(strict_types=1);

namespace DinePOS;

/**
 * PDO connection factory. Credentials come from environment variables only —
 * never commit real credentials. All queries in this codebase use prepared
 * statements; string interpolation into SQL is not allowed.
 */
final class Database
{
    private static ?\PDO $pdo = null;

    public static function pdo(): \PDO
    {
        if (self::$pdo instanceof \PDO) {
            return self::$pdo;
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $name = getenv('DB_NAME') ?: 'dinepos';
        $user = getenv('DB_USER') ?: 'dinepos';
        $pass = getenv('DB_PASS') ?: '';

        self::$pdo = new \PDO(
            "mysql:host={$host};dbname={$name};charset=utf8mb4",
            $user,
            $pass,
            [
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );

        return self::$pdo;
    }
}
