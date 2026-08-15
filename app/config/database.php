<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    public static function connect(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = trim((string) envValue('DB_HOST', ''));
        $port = trim((string) envValue('DB_PORT', '3306'));
        $database = trim((string) envValue('DB_DATABASE', ''));
        $username = (string) envValue('DB_USERNAME', '');
        $password = (string) envValue('DB_PASSWORD', '');
        $charset = trim((string) envValue('DB_CHARSET', 'utf8mb4'));
        $collation = trim((string) envValue('DB_COLLATION', 'utf8mb4_unicode_ci'));
        $dbTimezone = trim((string) envValue('DB_TIMEZONE', '-03:00'));
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $charset)) {
            $charset = 'utf8mb4';
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $collation)) {
            $collation = 'utf8mb4_unicode_ci';
        }
        if (!preg_match('/^[+-](?:0\d|1\d|2[0-3]):[0-5]\d$/', $dbTimezone)) {
            $dbTimezone = '-03:00';
        }

        if ($host === '' || $database === '' || $username === '') {
            throw new RuntimeException('Configuração do MySQL incompleta. Preencha DB_HOST, DB_DATABASE e DB_USERNAME.');
        }

        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('A extensão PHP pdo_mysql não está instalada/ativada no servidor.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $host,
            $port !== '' ? $port : '3306',
            $database,
            $charset !== '' ? $charset : 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];

        self::$connection = new PDO($dsn, $username, $password, $options);

        self::$connection->exec("SET NAMES {$charset} COLLATE {$collation}");
        self::$connection->exec('SET time_zone = ' . self::$connection->quote($dbTimezone));

        return self::$connection;
    }
}
