<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (!isset(self::$connection)) {
            self::$connection = new mysqli("localhost", "root", "2913", "yorkshire-institute_db", 3306);

            if (self::$connection->connect_error) {
                die("Connection failed: " . self::$connection->connect_error);
            }
        }
        return self::$connection;
    }

    private static function loadLocalConfig(): array
    {
        $environment = getenv('APP_ENV');
        if ($environment !== false && strtolower($environment) !== 'local') {
            return [];
        }

        $httpHost = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
        $host = strtolower(trim((string) parse_url('http://' . $httpHost, PHP_URL_HOST), '[]'));
        $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        $isXamppCli = PHP_SAPI === 'cli'
            && PHP_OS_FAMILY === 'Windows'
            && is_dir('C:\\xampp\\mysql');

        if (!$isLocalHost && !$isXamppCli) {
            return [];
        }

        $localConfigPath = __DIR__ . '/database.local.php';
        if (!is_file($localConfigPath)) {
            return [];
        }

        $localConfig = require $localConfigPath;
        if (!is_array($localConfig)) {
            throw new RuntimeException('The local database configuration must return an array.');
        }

        return $localConfig;
    }

    public static function iud(string $query, array $params = []): bool
    {
        $statement = self::getConnection()->prepare($query);
        return $statement->execute($params);
    }

    public static function search(string $query, array $params = []): PDOStatement
    {
        $statement = self::getConnection()->prepare($query);
        $statement->execute($params);
        return $statement;
    }
}
