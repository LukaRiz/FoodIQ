<?php

namespace App\Models;

use App\Database\Repositories\UserDB;

class ProfileModel {
    public static function getRoles(): array {
        return self::getRolesArray();
    }

    public static function getOrgs(): array {
        return UserDB::getOrgs();
    }

    public static function getUserDataById(int $id): ?array {
        return UserDB::getUserDataById($id);
    }

    public static function updateUserData(
        int $id,
        string $name,
        string $surname,
        string $phone,
    ): void {
        $userData = [
            "name" => $name,
            "surname" => $surname,
            "phone" => $phone,
            "id" => $id
        ];

        UserDB::updateUserDetails($userData);
    }

    public static function deactivateUser(int $id, string $org): void {
        UserDB::updateUserStatus("deactivate", $id, $org);
    }

    public static function activateUser(int $id, string $org): void {
        UserDB::updateUserStatus("activate", $id, $org);
    }

    public static function deleteUser(int $id, string $org): void {
        UserDB::deleteUser($id, $org);
    }

    public static function updateUserProfileImage(int $id, string $imageName): void {
        UserDB::updateUserProfileImage($id, $imageName);
    }

    public static function updateUserPassword(int $id, string $password): void {
        UserDB::updateUserPassword([
            "id" => $id,
            "password" => $password
        ]);
    }

    public static function getUserProfileImage(int $id): string {
        return UserDB::getUserProfileImage($id);
    }

    private static function getRolesArray(): array {
        $rawRoles = UserDB::getRoles();
        $roles = [];

        foreach ($rawRoles as $r) {
            $roles[$r["id"]] = $r["name"];
        }

        return $roles;
    }
}