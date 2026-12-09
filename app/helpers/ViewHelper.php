<?php

namespace App\Helpers;

class ViewHelper
{
    public static function render(string $path, array $data = []): string
{
    require_once __DIR__ . "/../config/setup.php";
    $constants = get_defined_constants(true)['user'];
    extract(array_merge($data, $constants));

    if (!str_starts_with($path, "/") && !str_contains($path, ":")) {
        $path = __DIR__ . "/../views/" . ltrim($path, "/");
    }

    ob_start();
    include $path;
    $html = ob_get_contents();
    ob_end_clean();
    return $html;
}


    public static function error404(): string
    {

        require_once __DIR__ . "/../config/setup.php";
        $constants = get_defined_constants(true)['user'];

        extract($constants);

        return ViewHelper::render(__DIR__ . "/../views/pages/error/404.php");
    }
}
