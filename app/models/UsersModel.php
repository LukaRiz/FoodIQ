<?php

namespace App\Models;

use App\Database\Repositories\UserDB;

class UsersModel {
    public static function getAllUsers(): array {
        return UserDB::getAllUsers();
    }

    public static function getUsersByOrganization(string $org): array {
    return UserDB::getUsersByOrganization($org);
}

    public static function getUserById($id): array {
        return UserDB::getUserById($id);
    }

    public static function getRoles(): array {
        return UserDB::getRoles();
    }

    public static function deleteUser($id): void {
        UserDB::deleteUser($id);
    }

    public static function activateUser($id): void {
        UserDB::activateUser($id);
    }

    public static function deactivateUser($id): void {
        UserDB::deactivateUser($id);
    }
    public static function getOrganizationById(string $org): ?array {
        return UserDB::getOrganizationById($org);
    }
}
