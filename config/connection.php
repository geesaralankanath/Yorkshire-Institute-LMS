<?php

if (!defined('PASSWORD_RESET_SECRET')) {
    define('PASSWORD_RESET_SECRET', getenv('PASSWORD_RESET_SECRET') ?: 'Yorkshire-Institute-Password-Reset-2026');
}

class Database
{

    private static $connection;

    public static function getConnection()
    {
        if (!isset(self::$connection)) {
            self::$connection = new mysqli("localhost", "root", "Bima_2006", "yorkshire-institute_db", 3306);

            if (self::$connection->connect_error) {
                error_log('Database connection failed: ' . self::$connection->connect_error);
                throw new RuntimeException('Database connection failed.');
            }
        }
        return self::$connection;
    }

    public static function iud($query, $types, $params)
    {

        $conn = self::getConnection();
        $statement = $conn->prepare($query);
        $statement->bind_param($types, ...$params);
        $result = $statement->execute();
        $statement->close();
        return $result;
    }

    public static function search($query, $types = null, $params = [])
    {
        $conn = self::getConnection();
        $statement = $conn->prepare($query);

        if ($types != null && !empty($params)) {
            $statement->bind_param($types, ...$params);
        }

        $result = $statement->execute();
        $result = $statement->get_result();
        $statement->close();
        return $result;
    }

}
?>