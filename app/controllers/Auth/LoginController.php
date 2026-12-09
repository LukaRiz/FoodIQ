<?php

namespace App\Controllers\Auth;

use App\Models\Auth\LoginModel;
use App\Helpers\ViewHelper;
use App\Helpers\Session;

class LoginController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function login(): void {
        if ($this->isPostRequest()) {
            $this->handleLogin();
        } else {
            $this->showLoginForm();
        }
    }

    public function logout(): void {
        $this->session->destroy();
    }

    public function orgLogin(): void {
        $this->showOrgLoginForm();
    }

    private function showLoginForm(string $errorMessage = "", string $email = ""): void {
        $registered = isset($_GET["registered"]) && $_GET["registered"] == "1";
        $registrationMessage = $registered ? "Registracija uspešna! Prosimo, preverite e-pošto za aktivacijsko kodo." : "";

        echo ViewHelper::render(
            __DIR__ . "/../../views/pages/Auth/login.php",
            [
                "errorMessage" => $errorMessage,
                "email" => $email,
                "registrationMessage" => $registrationMessage
            ]
        );
    }

    private function handleLogin(): void {
        $errorMessage = "";
        $email = filter_var(trim($_POST["email"] ?? ""), FILTER_SANITIZE_EMAIL);
        $password = $_POST["passwd"] ?? "";

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = "Neveljaven e-naslov.";
        } elseif (empty($password)) {
            $errorMessage = "Geslo je obvezno.";
        } elseif (!LoginModel::checkAccount($email)) {
            $errorMessage = "Ta e-naslov ne obstaja.";
        } elseif (!LoginModel::checkStatus($email)) {
            $errorMessage = "Ta e-naslov je deaktiviran.";
        } elseif (!LoginModel::isEmailVerified($email)) {
            $errorMessage = "Vaš račun še ni aktiviran. Prosimo, preverite e-pošto in aktivirajte račun z aktivacijsko kodo.";
        } elseif (!LoginModel::checkPassword($email, $password)) {
            $errorMessage = "Geslo je napačno.";
        } else {
            $userData = LoginModel::getUserData($email);
            $this->session->set("login", true);
            $this->session->set("fullName", $userData["name"] . " " . $userData["surname"]);
            $this->session->set("role", $userData["role_id"]);
            $this->session->set("user", $userData["id"]);
            $this->session->set("org", $userData["organization_id"]);
            $this->session->set("email", $userData["email"]);
            $this->session->set("profile_image", $userData["profile_image"]);

            LoginModel::logUserLogin($userData["id"]);

            header("Location: " . BASE_URL . "e-recipes");
            exit();
        }

        $this->showLoginForm($errorMessage, $email);
    }

    private function showOrgLoginForm(): void {
        echo ViewHelper::render(__DIR__ . "/../../views/pages/Auth/org-login.php");
    }

    private function isPostRequest(): bool {
        return $_SERVER["REQUEST_METHOD"] === "POST";
    }
}
