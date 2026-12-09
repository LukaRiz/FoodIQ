<?php

namespace App\Helpers;

use Dotenv\Dotenv;

class EnvLoader {
    public static function load(): void {
        $envPath = __DIR__ . "/../../";
        if (!file_exists($envPath . ".env")) {
            die("Environment file (.env) is missing. Please set it up.");
        }

        $dotenv = Dotenv::createImmutable($envPath);
        $dotenv->load();

        $requiredVars = ["DB_HOST", "DB_USER", "DB_PASSWORD", "DB_NAME"];
        foreach ($requiredVars as $var) {
            if (!isset($_ENV[$var])) {
                die("Missing required environment variable: $var");
            }
        }
    }
}
