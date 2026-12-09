<?php

namespace App\Database;

require_once __DIR__ . "/../../vendor/autoload.php";

use App\Helpers\EnvLoader;
use PDOException;
use PDO;

class DBInit {
    private static $instance = null;

    public static function getInstance(): PDO {
        if (!self::$instance) {
            EnvLoader::load();

            $host = $_ENV["DB_HOST"];
            $user = $_ENV["DB_USER"];
            $password = $_ENV["DB_PASSWORD"];
            $schema = $_ENV["DB_NAME"];
            $dsn = "mysql:host=$host;dbname=$schema;charset=utf8";

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_PERSISTENT => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
            ];

            try {
                self::$instance = new PDO($dsn, $user, $password, $options);
            } catch (PDOException $e) {
                error_log("Database connection failed: " . $e->getMessage());
                die("Database connection failed. Please try again later.");
            }
        }

        return self::$instance;
    }
}
