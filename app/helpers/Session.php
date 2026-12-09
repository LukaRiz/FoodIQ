<?php

namespace App\Helpers;

class Session {
    public function __construct() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function set(string $key, $val): void {
        $_SESSION[$key] = $val;
    }

    public function get(string $key): mixed {
        return array_key_exists($key, $_SESSION) ? $_SESSION[$key] : null;
    }

    public function destroy(): void {
        session_unset();
        session_destroy();
        $this->redirect("login");
    }

    public function remove(string $key): void {
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }

    public function checkSession(): void {
        $routePath = $this->getRoutePath();

        if ($routePath == "login" && $this->get("login")) {
            $this->redirect("e-recipes");
        }

        $allowed_supages = ["login", "login?registered=1"];

        if (!$this->get("login") && !in_array($routePath, $allowed_supages)) {
            $this->redirect("home");
        }
    }

    public function hasOrganization(): bool {
        return !empty($this->get("org"));
    }

    private function redirect(string $url): void {
        header("Location: " . BASE_URL . ltrim($url, "/"));
        exit();
    }

    private function getRoutePath(): string {
        $basePath = "/" . explode("/", trim($_SERVER["SCRIPT_NAME"], "/"))[0];
        return trim(preg_replace("#^" . preg_quote($basePath, "#") . "#", "", $_SERVER["REQUEST_URI"]), "/") ?: "home";
    }
}
