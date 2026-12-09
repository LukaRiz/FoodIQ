<?php

namespace App\Controllers;

use App\Enums\Roles;
use InvalidArgumentException;
use App\Models\ProfileModel;
use App\Helpers\ViewHelper;
use App\Helpers\Session;

class ProfileController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function deactivate(string $extraPath = ""): void {
        $id = self::checkID($extraPath);

        $roleId = $this->session->get("role_id");
        $userId = $this->session->get("user");
        $org = $this->session->get("org");

        if ($roleId != Roles::USER && $userId != $id) {
            ProfileModel::deactivateUser($id, $org);
        }

        header("Location: " . BASE_URL . "users");
        exit();
    }

    public function activate(string $extraPath = ""): void {
        $id = self::checkID($extraPath);

        $roleId = $this->session->get("role_id");
        $userId = $this->session->get("user");
        $org = $this->session->get("org");

        if ($roleId != Roles::USER && $userId != $id) {
            ProfileModel::activateUser($id, $org);
        }

        header("Location: " . BASE_URL . "users");
        exit();
    }

    public function delete(string $extraPath = ""): void {
        $id = self::checkID($extraPath);

        $roleId = $this->session->get("role_id");
        $userId = $this->session->get("user");
        $org = $this->session->get("org");

        if ($roleId != Roles::USER && $userId != $id) {
            ProfileModel::deleteUser($id, $org);
        }

        header("Location: " . BASE_URL . "users");
        exit();
    }

    public function index(string $extraPath = ""): void {
        $id = (int) ltrim($extraPath, "/");

        if (empty($id) || $id <= 0) {
            $id = $this->session->get("user");
        }

        if ($id <= 0) {
            throw new InvalidArgumentException("The provided ID is not valid.");
        }

        $currentUserId = $this->session->get("user");
        $currentRole = $this->session->get("role");
        $isOwnProfile = $currentUserId == $id;

        $editMode = ($isOwnProfile || $currentRole != Roles::USER)
            && isset($_GET["edit"]) && $_GET["edit"] == Roles::ADMIN;
        $allowPasswordEdit = $isOwnProfile || $editMode;

        if ($this->isPostRequest()) {
            if (!$editMode && !$allowPasswordEdit) {
                header("Location: " . BASE_URL . "users");
                exit();
            }
            $this->handleProfile($id, $editMode, $allowPasswordEdit);
        } else {
            $this->showProfileForm($id, $editMode, $allowPasswordEdit);
        }
    }

    private function checkID(string $path): int {
        $id = (int) ltrim($path, "/");

        if ($id <= 0) {
            throw new InvalidArgumentException("The provided ID is not valid.");
        }

        return $id;
    }

    private function handleProfile(int $id, bool $allowEdit, bool $allowPasswordEdit): void {
        if (!$allowEdit && !$allowPasswordEdit) {
            header("Location: " . BASE_URL . "users");
            exit();
        }

        $errorMessage = "";
        $userData = ProfileModel::getUserDataById($id);

        if (!$userData) {
            header("Location: " . BASE_URL . "users");
            exit();
        }

        $name = $allowEdit ? trim($_POST["name"] ?? "") : $userData["name"];
        $surname = $allowEdit ? trim($_POST["surname"] ?? "") : $userData["surname"];
        $phone = $allowEdit ? trim($_POST["phone"] ?? "") : ($userData["phone"] ?? "");
        $newPassword = trim($_POST["new_password"] ?? "");
        $confirmPassword = trim($_POST["confirm_password"] ?? "");

        if ($allowEdit && (empty($name) || strlen($name) < 2)) {
            $errorMessage = "Ime mora biti dolgo vsaj 2 znaka.";
        } elseif ($allowEdit && (empty($surname) || strlen($surname) < 2)) {
            $errorMessage = "Priimek mora biti dolgo vsaj 2 znaka.";
        } elseif ($allowEdit && !empty($phone) && !preg_match("/^\+?[0-9]{9,15}$/", $phone)) {
            $errorMessage = "Neveljavna telefonska številka.";
        } elseif (!$allowPasswordEdit && !empty($newPassword)) {
            $errorMessage = "Gesla ni mogoče spremeniti v tem načinu.";
        } elseif (!empty($newPassword) && $newPassword !== $confirmPassword) {
            $errorMessage = "Gesli se ne ujemata.";
        } elseif (!empty($newPassword) && strlen($newPassword) < 8) {
            $errorMessage = "Geslo mora biti dolgo vsaj 8 znakov.";
        }

        if ($allowEdit && !empty($_POST["profile_image"])) {
            $selected = $_POST["profile_image"];
            $currentImage = ProfileModel::getUserProfileImage($id);

            if ($selected !== $currentImage) {
                $allowedAvatars = ["pfp1.png", "pfp2.png", "pfp3.png", "pfp4.png", "pfp5.png", "pfp6.png"];

                if (in_array($selected, $allowedAvatars)) {
                    ProfileModel::updateUserProfileImage($id, $selected);
                } else {
                    $errorMessage = "Neveljavna izbira profilne slike.";
                }
            }
        }

        if (empty($errorMessage)) {
            if ($allowEdit) {
                ProfileModel::updateUserData($id, $name, $surname, $phone);
            }

            if ($allowPasswordEdit && !empty($newPassword)) {
                ProfileModel::updateUserPassword($id, $newPassword);
            }

            if ($this->session->get("user") == $id) {
                $userData = ProfileModel::getUserDataById($id);
                $this->session->set("fullName", $userData["name"] . " " . $userData["surname"]);
                $this->session->set("profile_image", $userData["profile_image"]);
            }

            header("Location: " . BASE_URL . ($allowEdit ? "users" : "profile"));
            exit();
        }

        $this->showProfileForm($id, $allowEdit, $allowPasswordEdit, $errorMessage);
    }

    private function showProfileForm(int $id, bool $allowEdit, bool $allowPasswordEdit, string $errorMessage = ""): void {
        if ($this->session->get("user") != $id && $this->session->get("role") == Roles::USER) {
            header("Location: " . BASE_URL . "users");
            exit();
        }

        $userData = ProfileModel::getUserDataById($id);

        if (!$userData) {
            header("Location: " . BASE_URL . "users");
            exit();
        }

        $data = [
            "roles" => ProfileModel::getRoles(),
            "name" => $userData["name"],
            "surname" => $userData["surname"],
            "email" => $userData["email"],
            "phone" => $userData["phone"] ?? "",
            "role" => $userData["role_id"],
            "profile_image" => $userData["profile_image"],
            "org_name" => $userData["org_name"],
            "allowEdit" => $allowEdit,
            "allowPasswordEdit" => $allowPasswordEdit,
            "allowEditRole" => $allowEdit && $this->session->get("user") !== $id,
            "errorMessage" => $errorMessage
        ];

        echo ViewHelper::render(__DIR__ . "/../views/pages/Profile/profile.php", $data);
    }

    private function isPostRequest(): bool {
        return $_SERVER["REQUEST_METHOD"] == "POST";
    }
}
