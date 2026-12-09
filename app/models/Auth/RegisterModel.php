<?php

namespace App\Models\Auth;

use App\Database\Repositories\UserDB;

class RegisterModel {
    public static function checkAccount(string $email): bool {
        return UserDB::checkEmail($email);
    }

    public static function checkOrganization(string $org): ?array {
        return UserDB::checkOrganization($org);
    }

    public static function registerUser(
        string $org,
        string $name,
        string $surname,
        string $phone,
        string $email,
        string $password,
        string $profile_image

    ): ?string {
        $activationCode = sprintf("%06d", random_int(100000, 999999));

        $userData = [
            "org" => $org,
            "name" => $name,
            "surname" => $surname,
            "phone" => $phone,
            "email" => $email,
            "password" => $password,
            "profile_image" => $profile_image,
            "activation_code" => $activationCode
        ];

        $success = self::insertUser($userData);
        return $success ? $activationCode : null;
    }

    private static function insertUser(array $data): bool {
        return UserDB::insertUser($data);
    }
}
