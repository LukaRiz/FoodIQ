<?php

namespace App\Controllers;

use App\Enums\Roles;
use App\Helpers\ViewHelper;
use App\Models\UsersModel;
use App\Helpers\Session;

class UsersController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    private function isAdmin(): bool {
        return $this->session->get("role") == Roles::ADMIN;
    }

    private function isModerator(): bool {
        return $this->session->get("role") == Roles::MODERATOR;
    }

    private function isSameOrg(string $targetOrgId): bool {
        return $this->session->get("org") == $targetOrgId;
    }

    public function index(): void {
        $orgName = null;

        if (!$this->isModerator()) {
            $orgData = UsersModel::getOrganizationById($this->session->get("org"));
            $orgName = $orgData['name'] ?? null;
        }

        echo ViewHelper::render(
            __DIR__ . "/../views/pages/users.php",
            [
                "users" => $this->getAllUsers(),
                "roles" => $this->getRolesArray(),
                "orgName" => $orgName
            ]
        );
    }

    private function getRolesArray(): array {
        $rawRoles = $this->getRoles();
        $roles = [];

        foreach ($rawRoles as $r) {
            $roles[$r["id"]] = $r["name"];
        }

        return $roles;
    }

    private function getAllUsers(): array {
        if ($this->isModerator()) {
            return UsersModel::getAllUsers();
        }

        $orgId = $this->session->get("org");

        if ($orgId === null) {
            return [];
        }

        return UsersModel::getUsersByOrganization($orgId);
    }

    private function getRoles(): array {
        return UsersModel::getRoles();
    }

    public function delete($id): void {
        $user = UsersModel::getUserById($id);

        if (!$this->isModerator() && (!$this->isAdmin() || !$this->isSameOrg($user["organization"]))) {
            http_response_code(403);
            echo "Dostop zavrnjen.";
            return;
        }

        UsersModel::deleteUser($id);
        header("Location: " . BASE_URL . "users");
        exit;
    }

    public function activate($id): void {
        $user = UsersModel::getUserById($id);

        if (!$this->isModerator() && (!$this->isAdmin() || !$this->isSameOrg($user["organization"]))) {
            http_response_code(403);
            echo "Dostop zavrnjen.";
            return;
        }

        UsersModel::activateUser($id);
        header("Location: " . BASE_URL . "users");
        exit;
    }

    public function deactivate($id): void {
        $user = UsersModel::getUserById($id);

        if (!$this->isModerator() && (!$this->isAdmin() || !$this->isSameOrg($user["organization"]))) {
            http_response_code(403);
            echo "Dostop zavrnjen.";
            return;
        }

        UsersModel::deactivateUser($id);
        header("Location: " . BASE_URL . "users");
        exit;
    }
}
