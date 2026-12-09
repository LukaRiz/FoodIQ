<?php

namespace App\Controllers\Auth;

use App\Models\Auth\RegisterModel;
use App\Helpers\ViewHelper;
use App\Services\MailerService;

class RegisterController {
    public function index(): void {
        if ($this->isPostRequest()) {
            if (isset($_POST["action"]) && $_POST["action"] === "checkOrg") {
                $this->checkOrganization();
            } else {
                $this->handleRegister();
            }
        } else {
            $this->showRegisterForm();
        }
    }

    private function checkOrganization(): void {
        $org = trim($_POST["org"] ?? "");
        $organization = RegisterModel::checkOrganization($org);

        $formData = $this->getFormData();
        if ($organization) {
            $formData["orgName"] = $organization["name"];
            $this->showRegisterForm("", $formData);
        } else {
            $this->showRegisterForm("Organizacija ne obstaja.", $formData);
        }
    }

    private function handleRegister(): void {
        $formData = $this->getFormData();
        $errorMessage = $this->validateRegistration($formData);

        if (!$errorMessage) {
            $activationCode = RegisterModel::registerUser(
                $formData["org"],
                $formData["name"],
                $formData["surname"],
                $formData["phone"],
                $formData["email"],
                $formData["password"],
                $formData["profile_image"]
            );

            if ($activationCode) {
                $mailer = MailerService::get();
                $emailSent = $mailer->sendActivationEmail(
                    $formData["email"],
                    $formData["name"],
                    $activationCode
                );

                if ($emailSent) {
                    header("Location: " . BASE_URL . "login?registered=1");
                    exit();
                } else {
                    $errorMessage = "Uporabnik je bil ustvarjen, vendar e-pošta z aktivacijsko kodo ni bila poslana. Prosimo, kontaktirajte podporo.";
                }
            } else {
                $errorMessage = "Uporabnik ni bil ustvarjen, prišlo je do napake.";
            }
        }

        $this->showRegisterForm($errorMessage, $formData);
    }

    private function validateRegistration(array $data): ?string {
        if (empty($data["org"]) || !RegisterModel::checkOrganization($data["org"])) {
            return "ID organizacije ne obstaja. Prosimo, preverite vnešeni ID.";
        }
        if (strlen($data["name"]) < 2) {
            return "Ime mora biti dolgo vsaj 2 znaka.";
        }
        if (strlen($data["surname"]) < 2) {
            return "Priimek mora biti dolg vsaj 2 znaka.";
        }
        if (!filter_var($data["email"], FILTER_VALIDATE_EMAIL)) {
            return "Neveljaven e-naslov.";
        }
        if (RegisterModel::checkAccount($data["email"])) {
            return "Ta e-naslov že obstaja.";
        }
        if (strlen($data["password"]) < 8) {
            return "Geslo mora biti dolgo vsaj 8 znakov.";
        }
        if (!preg_match("/[A-Z]/", $data["password"])) {
            return "Geslo mora vsebovati vsaj eno veliko črko.";
        }
        if (!preg_match("/\d/", $data["password"])) {
            return "Geslo mora vsebovati vsaj eno številko.";
        }
        if ($data["password"] !== $data["confirmPassword"]) {
            return "Gesli se ne ujemata.";
        }
        $allowedImages = ['pfp1.png', 'pfp2.png', 'pfp3.png', 'pfp4.png', 'pfp5.png', 'pfp6.png'];
        if (!in_array($data["profile_image"], $allowedImages)) {
            $data["profile_image"] = "pfp5.png";
        }
        return null;
    }

    private function getFormData(): array {
        return [
            "org" => htmlspecialchars(trim($_POST["org"] ?? "")),
            "name" => htmlspecialchars(trim($_POST["name"] ?? "")),
            "surname" => htmlspecialchars(trim($_POST["surname"] ?? "")),
            "phone" => htmlspecialchars(trim($_POST["phone"] ?? "")),
            "email" => filter_var(trim($_POST["email"] ?? ""), FILTER_SANITIZE_EMAIL),
            "password" => $_POST["passwd"] ?? "",
            "confirmPassword" => $_POST["confirmPasswd"] ?? "",
            "profile_image" => htmlspecialchars(trim($_POST["profile_image"] ?? ""))
        ];
    }

    private function showRegisterForm(string $message = "", array $formData = []): void {
        echo ViewHelper::render(
            __DIR__ . "/../../views/pages/Auth/org-register.php",
            array_merge(["errorMessage" => $message], $formData)
        );
    }

    private function isPostRequest(): bool {
        return $_SERVER["REQUEST_METHOD"] === "POST";
    }
}
