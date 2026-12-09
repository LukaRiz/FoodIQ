<?php

namespace App\Database\Repositories;

use App\Enums\Roles;
use App\Models\Abstracts\AbstractDB;
use InvalidArgumentException;
use Exception;

class UserDB extends AbstractDB {
    public static function getUserDataByEmail(string $email): ?array {
        $sql = "SELECT id, name, surname, email, role_id, profile_image, organization_id
                FROM user WHERE email = :email LIMIT 1";

        try {
            $result = parent::query($sql, ["email" => $email]);
            return !empty($result) ? $result[0] : null;
        } catch (Exception $e) {
            error_log("Error in getUserDataByEmail: " . $e->getMessage());
            return null;
        }
    }

    public static function getUserDataById(int $id): ?array {
        $sql = "SELECT u.id, u.name, u.surname, u.email, u.phone, u.role_id, u.profile_image, o.name as org_name
                FROM user u INNER JOIN organization o ON u.organization_id = o.id
                WHERE u.id = :id LIMIT 1";

        try {
            $result = parent::query($sql, ["id" => $id]);
            return !empty($result) ? $result[0] : null;
        } catch (Exception $e) {
            error_log("Error in getUserDataById: " . $e->getMessage());
            return null;
        }
    }

    public static function getOrgs(): array {
        $sql = "SELECT * FROM organization";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getOrgs: " . $e->getMessage());
            return [];
        }
    }

    public static function getUserPasswordByEmail(string $email): ?string {
        $sql = "SELECT password FROM user WHERE email = :email LIMIT 1";

        try {
            $passwdObj = parent::query($sql, ["email" => $email]);
            return !empty($passwdObj) ? $passwdObj[0]["password"] : null;
        } catch (Exception $e) {
            error_log("Error in getUserPasswordByEmail: " . $e->getMessage());
            return null;
        }
    }

    public static function getUserPasswordById(int $id): ?string {
        $sql = "SELECT password FROM user WHERE id = :id LIMIT 1";

        try {
            $passwdObj = parent::query($sql, ["id" => $id]);
            return !empty($passwdObj) ? $passwdObj[0]["password"] : null;
        } catch (Exception $e) {
            error_log("Error in getUserPasswordById: " . $e->getMessage());
            return null;
        }
    }

    public static function checkEmail(string $email): bool {
        $sql = "SELECT email FROM user WHERE email = :email LIMIT 1";

        try {
            $result = parent::query($sql, ["email" => $email]);
            return !empty($result);
        } catch (Exception $e) {
            error_log("Error in checkEmail: " . $e->getMessage());
            return false;
        }
    }

    public static function checkStatus(string $email): bool {
        $sql = "SELECT active FROM user WHERE email = :email LIMIT 1";

        try {
            $result = parent::query($sql, ["email" => $email]);
            return !empty($result) && $result[0]["active"] == 1;
        } catch (Exception $e) {
            error_log("Error in checkStatus: " . $e->getMessage());
            return false;
        }
    }

    public static function deleteUser(int $id, string $org): bool {
        $adminRole = Roles::ADMIN;
        $sql = "DELETE FROM user WHERE id = :id AND role_id != $adminRole AND organization_id = :org";

        try {
            return parent::updateOrDelete($sql, ["id" => $id, "org" => $org]);
        } catch (Exception $e) {
            error_log("Error in deleteUser: " . $e->getMessage());
            return false;
        }
    }

    public static function updateUserStatus(string $action, int $id, string $org): void {
        $isActive = $action == "activate" ? 1 : 0;
        $adminRole = Roles::ADMIN;
        $sql = "UPDATE user SET active = :isActive WHERE id = :id AND role_id != $adminRole AND organization_id = :org";

        try {
            if (!in_array($action, ["activate", "deactivate"])) {
                throw new InvalidArgumentException("Invalid action provided for user status update.");
            }
            parent::updateOrDelete($sql, ["isActive" => $isActive, "id" => $id, "org" => $org]);
        } catch (Exception $e) {
            error_log("Error in updateUserStatu: " . $e->getMessage());
        }
    }

    public static function insertUser(array $params): bool {
        try {
            self::getConnection()->beginTransaction();

            if (!self::checkOrganization($params["org"])) {
                throw new Exception("Organization does not exist.");
            }

            $sql = "SELECT COUNT(*) AS user_count FROM user WHERE organization_id = :org";
            $result = parent::query($sql, ["org" => $params["org"]]);
            $userCount = $result[0]["user_count"] ?? 0;

            $params["role"] = ($userCount > 0) ? 4 : 3;
            $params["password"] = password_hash($params["password"], PASSWORD_DEFAULT);

            if (!isset($params["activation_code"])) {
                $params["activation_code"] = sprintf("%06d", random_int(100000, 999999));
            }

            $sql = "INSERT INTO user (name, surname, phone, email, password, profile_image, organization_id, role_id, activation_code)
                    VALUES (:name, :surname,:phone, :email, :password, :profile_image, :org, :role, :activation_code)";
            $insertId = parent::insertAndGetId($sql, $params);

            if ($insertId > 0) {
                self::getConnection()->commit();
                return true;
            } else {
                self::getConnection()->rollBack();
                return false;
            }
        } catch (Exception $e) {
            self::getConnection()->rollBack();
            error_log("Error in insertUser: " . $e->getMessage());
            return false;
        }
    }

    public static function checkOrganization(string $org): ?array {
        $sql = "SELECT * FROM organization WHERE id = :org";

        try {
            $orgResult = parent::query($sql, ["org" => $org]);
            return $orgResult[0] ?? null;
        } catch (Exception $e) {
            error_log("Error in checkOrganization" . $e->getMessage());
            return null;
        }
    }

    public static function getRoles(): array {
        $sql = "SELECT * FROM role";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getRoles: " . $e->getMessage());
            return [];
        }
    }

    public static function updateUserDetails(array $params): int {
        $sql = "UPDATE user SET name = :name, surname = :surname, phone = :phone WHERE id = :id";

        try {
            return parent::updateOrDelete($sql, $params);
        } catch (Exception $e) {
            error_log("Error in updateUserDetails: " . $e->getMessage());
            return 0;
        }
    }

    public static function updateUserPassword(array $params): int {
        $params["password"] = password_hash($params["password"], PASSWORD_DEFAULT);
        $sql = "UPDATE user SET password = :password WHERE id = :id";

        try {
            return parent::updateOrDelete($sql, $params);
        } catch (Exception $e) {
            error_log("Error in updateUserPassword: " . $e->getMessage());
            return 0;
        }
    }

    public static function getAllUsers(string $org): array {
        $sql = "SELECT id, name, surname, email, role_id, created_at, phone, active
                FROM user WHERE organization_id = :org";

        try {
            return parent::query($sql, ["org" => $org]) ?: [];
        } catch (Exception $e) {
            error_log("Error in getAllUsers: " . $e->getMessage());
            return [];
        }
    }

    public static function updateUserProfileImage(int $id, string $imageName): void {
        $sql = "UPDATE user SET profile_image = :imageName WHERE id = :id";

        try {
            parent::updateOrDelete($sql, ["imageName" => $imageName, "id" => $id]);
        } catch (Exception $e) {
            error_log("Error in updateUserProfileImag for user $id: " . $e->getMessage());
        }
    }

    public static function logUserLogin(int $user): void {
        $sql = "INSERT INTO user_events (user_id, event_type, details)
                VALUES (:user, 'login', 'User successfully logged in')";

        try {
            parent::insertAndGetId($sql, ["user" => $user]);
        } catch (Exception $e) {
            error_log("Error in logUserLogin: " . $e->getMessage());
        }
    }

    public static function getUserProfileImage(int $id): string {
        $sql = "SELECT profile_image FROM user WHERE id = :id";

        try {
            $result = parent::query($sql, ["id" => $id]);
            return $result[0]["profile_image"];
        } catch (Exception $e) {
            error_log("Error in getUserProfileImag for user $id: " . $e->getMessage());
            return "default.png";
        }
    }

    public static function getUsersByOrganization(string $org): array {
        $sql = "SELECT id, name, surname, email, role_id, created_at, phone, active, organization_id
            FROM user WHERE organization_id = :org";

        try {
            return parent::query($sql, ["org" => $org]) ?: [];
        } catch (Exception $e) {
            error_log("Error in getUsersByOrganizatio: " . $e->getMessage());
            return [];
        }
    }

    public static function getUserById($id): ?array {
        $sql = "SELECT * FROM user WHERE id = :id";

        try {
            $result = parent::query($sql, ["id" => $id]);
            return !empty($result) ? $result[0] : null;
        } catch (Exception $e) {
            error_log("Error in getUserById: " . $e->getMessage());
            return null;
        }
    }

    public static function getOrganizationById(string $org): ?array {
        $sql = "SELECT * FROM organization WHERE id = :org";

        try {
            $result = parent::query($sql, ["org" => $org]);
            return !empty($result) ? $result[0] : null;
        } catch (Exception $e) {
            error_log("Error in getOrganizationById: " . $e->getMessage());
            return null;
        }
    }

    public static function getAuthorsByIds(array $ids): array {
        if (empty($ids)) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT u.id, u.name, u.profile_image, o.name AS organization_name
            FROM user u
            LEFT JOIN organization o ON u.organization_id = o.id
            WHERE u.id IN ($placeholders)";

        try {
            return parent::query($sql, $ids);
        } catch (Exception $e) {
            error_log("Error in getAuthorsByIds: " . $e->getMessage());
            return [];
        }
    }

    public static function getActivationCodeByEmail(string $email): ?string {
        $sql = "SELECT activation_code FROM user WHERE email = :email LIMIT 1";

        try {
            $result = parent::query($sql, ["email" => $email]);
            return !empty($result) ? $result[0]["activation_code"] : null;
        } catch (Exception $e) {
            error_log("Error in getActivationCodeByEmail: " . $e->getMessage());
            return null;
        }
    }

    public static function activateUser(string $email, string $activationCode): bool {
        $sql = "UPDATE user
                SET email_verified_at = NOW(), activation_code = NULL
                WHERE email = :email AND activation_code = :activation_code";

        try {
            $result = parent::updateOrDelete($sql, ["email" => $email, "activation_code" => $activationCode]);
            return $result > 0;
        } catch (Exception $e) {
            error_log("Error in activateUser: " . $e->getMessage());
            return false;
        }
    }

    public static function isEmailVerified(string $email): bool {
        $sql = "SELECT email_verified_at FROM user WHERE email = :email LIMIT 1";

        try {
            $result = parent::query($sql, ["email" => $email]);
            return !empty($result) && $result[0]["email_verified_at"] !== null;
        } catch (Exception $e) {
            error_log("Error in isEmailVerified: " . $e->getMessage());
            return false;
        }
    }
}
