<?php

$config = include_once __DIR__ . "/config.php";

error_reporting($config["display_errors"] ? E_ALL : 0);
ini_set("display_errors", $config["display_errors"] ? "1" : "0");
ini_set("log_errors", $config["log_errors"] ? "1" : "0");

if (!empty($config["error_log"])) {
    ini_set("error_log", $config["error_log"]);
}

$baseUrl = rtrim(str_replace("/app/public", "", dirname($_SERVER["SCRIPT_NAME"])), "/") . "/";

define("BASE_URL", $baseUrl);
define("ASSETS_URL", $baseUrl . "assets/");
define("IMAGES_URL", ASSETS_URL . "images/");
define("ALLERGENS_URL", ASSETS_URL . "alergeni/");
define("GIFS_URL", ASSETS_URL . "gifs/");
define("CSS_URL", ASSETS_URL . "css/");
define("SCRIPT_URL", ASSETS_URL . "js/");
define("MODALS_URL", SCRIPT_URL . "modals/");
