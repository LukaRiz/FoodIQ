<?php

namespace App\Controllers\Auth;

use App\Database\Repositories\UserDB;
use App\Helpers\ViewHelper;

class ActivationController {
    public function index(): void {
        $email = filter_var(trim($_GET["email"] ?? ""), FILTER_SANITIZE_EMAIL);
        $code = trim($_GET["code"] ?? "");
        $errorMessage = "";
        $successMessage = "";

        if ($email && $code) {
            $activated = UserDB::activateUser($email, $code);
            if ($activated) {
                $successMessage = "Email successfully verified";
            } else {
                $errorMessage = "Error: not found";
            }
        } else {
            $errorMessage = "Error: not found";
        }

        $this->showActivationResult($errorMessage, $successMessage);
    }

    private function showActivationResult(string $errorMessage = "", string $successMessage = ""): void {
        echo ViewHelper::render(
            __DIR__ . "/../../views/pages/Auth/activate.php",
            [
                "errorMessage" => $errorMessage,
                "successMessage" => $successMessage
            ]
        );
    }
}
