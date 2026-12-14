<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $localConfig = self::loadLocalConfig();
        $username = getenv('DB_USER');
        $password = getenv('DB_PASSWORD');
        if ($username === false) {
            $username = $localConfig['username'] ?? false;
        }
        if ($password === false) {
            $password = $localConfig['password'] ?? false;
        }
        if (!is_string($username) || $username === '' || !is_string($password)) {
            throw new RuntimeException('Database credentials must be configured with DB_USER and DB_PASSWORD.');
        }

        $host = getenv('DB_HOST');
        if ($host === false || $host === '') {
            $host = $localConfig['host'] ?? 'localhost';
        }
        $database = getenv('DB_NAME');
        if ($database === false || $database === '') {
            $database = $localConfig['database'] ?? 'yorkshire-institute_db';
        }
        $portValue = getenv('DB_PORT');
        if ($portValue === false || $portValue === '') {
            $portValue = $localConfig['port'] ?? '3306';
        }
        $port = filter_var($portValue, FILTER_VALIDATE_INT);

        if (!is_string($host) || $host === '' || !is_string($database) || $database === '' || $port === false || $port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Database host, name, or port configuration is invalid.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        self::$connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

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
