<?php

namespace App\Database\Repositories;

use App\Models\Abstracts\AbstractDB;
use Exception;

class CantinasDB extends AbstractDB {
    public static function getAllCantinas(string $org): array {
        $sql = "SELECT id, name FROM cantina WHERE organization_id = :org";

        try {
            return parent::query($sql, ["org" => $org]);
        } catch (Exception $e) {
            error_log("Error in getAllCantinas: " . $e->getMessage());
            return [];
        }
    }

    public static function insertCantina(array $data, string $org): int {
        $sql = "INSERT INTO cantina (name, organization_id) VALUES (:name, :org)";

        try {
            return parent::insertAndGetId($sql, ["name" => $data["name"], "org" => $org]);
        } catch (Exception $e) {
            error_log("Error in insertCantina: " . $e->getMessage());
            return 0;
        }
    }

    public static function updateCantina(int $id, string $name, string $org): bool {
        $sql = "UPDATE cantina SET name = :name WHERE id = :id AND organization_id = :org";

        try {
            return parent::updateOrDelete($sql, [ "name" => $name, "id" => $id, "org" => $org ]);
        } catch (Exception $e) {
            error_log("Error in updateCantina: " . $e->getMessage());
            return false;
        }
    }

    public static function deleteCantina(int $id, string $org): bool {
        $sql = "DELETE FROM cantina WHERE id = :id AND organization_id = :org";

        try {
            return parent::updateOrDelete($sql, [ "id" => $id, "org" => $org ]);
        } catch (Exception $e) {
            error_log("Error in deleteCantina: " . $e->getMessage());
            return false;
        }
    }

    public static function getAllCantinasWithUserOrgSelected(int $userId): array {
        $sql = "SELECT c.id, c.name, CASE WHEN u.organization_id = c.organization_id THEN 1 ELSE 0 END AS is_selected
        FROM cantina c JOIN user u ON u.id = :userId WHERE c.organization_id = u.organization_id";

        try {
            return parent::query($sql, ["userId" => $userId]);
        } catch (Exception $e) {
            error_log("Error in getAllCantinasWithUserOrgSelected:" . $e->getMessage());
            return [];
        }
    }
}
