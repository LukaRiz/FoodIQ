<?php

namespace App\Models\Auth;

use App\Database\Repositories\UserDB;

class LoginModel {
    public static function checkAccount(string $email): bool {
        return UserDB::checkEmail($email);
    }

    public static function checkStatus(string $email): bool {
        return UserDB::checkStatus($email);
    }

    public static function checkPassword(string $email, string $password): bool {
        $storedPassword = UserDB::getUserPasswordByEmail($email);

        if (!$storedPassword) {
            return false;
        }

        return password_verify($password, $storedPassword);
    }

    public static function getUserData(string $email): array {
        return UserDB::getUserDataByEmail($email);
    }

    public static function logUserLogin(int $id): void {
        UserDB::logUserLogin($id);
    }

    public static function isEmailVerified(string $email): bool {
        return UserDB::isEmailVerified($email);
    }
}
