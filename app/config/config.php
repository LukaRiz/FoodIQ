<?php

require_once __DIR__ . "/../../vendor/autoload.php";
App\Helpers\EnvLoader::load();

$environment = $_ENV["APP_ENV"] ?: "production";

$displayErrors = $_ENV["APP_DISPLAY_ERRORS"] !== false
    ? filter_var($_ENV["APP_DISPLAY_ERRORS"], FILTER_VALIDATE_BOOLEAN)
    : ($environment === "development");

$logErrors = $_ENV["APP_LOG_ERRORS"] !== false
    ? filter_var($_ENV["APP_LOG_ERRORS"], FILTER_VALIDATE_BOOLEAN)
    : true;

$logFile = __DIR__ . "/../../logs/{$environment}.log";

if (!is_dir(dirname($logFile))) {
    mkdir(dirname($logFile), 0775, true);
}

return [
    "environment" => $environment,
    "display_errors" => $displayErrors,
    "log_errors" => $logErrors,
    "error_log" => $logFile,
];
