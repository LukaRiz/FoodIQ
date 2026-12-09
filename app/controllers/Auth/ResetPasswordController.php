<?php

namespace App\Controllers\Auth;

use App\Models\Auth\PasswordResetModel;
use App\Database\Repositories\UserDB;
use App\Services\MailerService;
use App\Helpers\ViewHelper;
use App\Helpers\Session;
use RuntimeException;
use Throwable;

class ResetPasswordController {
    private $session;

    public function __construct() {
        $this->session = new Session();
    }

    public function request(): void {
        if ($this->isPostRequest()) {
            $email = filter_var(trim($_POST["email"] ?? ""), FILTER_SANITIZE_EMAIL);
            $flash = "Če račun obstaja, smo poslali navodila za ponastavitev gesla.";

            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $user = UserDB::getUserDataByEmail($email);

                if ($user) {
                    try {
                        $rawToken = PasswordResetModel::createTokenForUser((int)$user["id"]);
                        $this->sendResetEmail($user["email"], $user["name"], $rawToken);
                    } catch (RuntimeException) {
                        $flash = "Too many requests (cooldown)";
                    }
                }
            }

            echo ViewHelper::render(__DIR__ . "/../../views/pages/Auth/forgot-password.php", ["flash" => $flash]);
            return;
        }

        echo ViewHelper::render(__DIR__ . "/../../views/pages/Auth/forgot-password.php");
    }

    public function reset(): void {
        if ($this->isPostRequest()) {
            $token = trim($_POST["token"] ?? "");
            $password = $_POST["password"] ?? "";
            $password2 = $_POST["password_confirm"] ?? "";

            $error = "";

            if (!$token) {
                $error = "Neveljavna ali manjkajoča zahteva.";
            } elseif (strlen($password) < 8) {
                $error = "Geslo mora imeti najmanj 8 znakov.";
            } elseif (!preg_match("/[A-Z]/", $password)) {
                $error = "Geslo mora vsebovati vsaj eno veliko črko.";
            } elseif (!preg_match("/\d/", $password)) {
                $error = "Geslo mora vsebovati vsaj eno številko.";
            } elseif ($password !== $password2) {
                $error = "Gesli se ne ujemata.";
            }

            if ($error) {
                echo ViewHelper::render(__DIR__ . "/../../views/pages/Auth/reset-password.php", [
                    "errorMessage" => $error,
                    "token" => htmlspecialchars($token, ENT_QUOTES)
                ]);
                return;
            }

            $userId = PasswordResetModel::consumeValidToken($token);
            if (!$userId) {
                echo ViewHelper::render(__DIR__ . "/../../views/pages/Auth/reset-password.php", [
                    "errorMessage" => "Povezava je neveljavna ali je potekla.",
                    "token" => ""
                ]);
                return;
            }

            $affected = UserDB::updateUserPassword(["id" => $userId, "password" => $password]);

            if ($affected > 0) {
                $this->session->destroy();
                exit();
            }

            echo ViewHelper::render(__DIR__ . "/../../views/pages/Auth/reset-password.php", [
                "errorMessage" => "Napaka pri posodobitvi gesla. Poskusi znova.",
                "token" => ""
            ]);
            return;
        }

        $token = trim($_GET["token"] ?? "");
        if (!$token || !PasswordResetModel::isTokenPreviewValid($token)) {
            echo ViewHelper::render(__DIR__ . "/../../views/pages/Auth/reset-password-invalid.php");
            return;
        }

        echo ViewHelper::render(__DIR__ . "/../../views/pages/Auth/reset-password.php", [
            "errorMessage" => "",
            "token" => htmlspecialchars($token, ENT_QUOTES)
        ]);
    }

    private function sendResetEmail(string $email, string $firstName, string $rawToken): void
    {
        try {
            MailerService::get()->sendPasswordResetEmail($email, $firstName, $rawToken);
        } catch (Throwable $e) {
            error_log("sendResetEmail failed: " . $e->getMessage());
        }
    }

    private function isPostRequest(): bool {
        return $_SERVER["REQUEST_METHOD"] === "POST";
    }
}
