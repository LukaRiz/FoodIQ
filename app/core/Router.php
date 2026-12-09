<?php

namespace Core;

use Exception;
use InvalidArgumentException;

class Router {
    private $routes = [];

    public function add($route, $controller): void {
        $route = "#^" . $route . "$#";
        $this->routes[] = ["route" => $route, "controller" => $controller];
    }

    public function dispatch($url): void {
        foreach ($this->routes as $route) {
            if (preg_match($route["route"], $url, $matches)) {
                $controllerParts = explode("@", $route["controller"]);
                $controllerName = $controllerParts[0];
                $methodName = $controllerParts[1] ?? "index";

                $controllerObject = new $controllerName();

                array_shift($matches);

                if (method_exists($controllerObject, $methodName)) {
                    $controllerObject->$methodName(...$matches);
                } else {
                    throw new Exception("Method $methodName not found in $controllerName.");
                }
                return;
            }
        }

        throw new InvalidArgumentException("No route found for \"$url\"");
    }
}
