<?php

namespace App\Models;

use App\Database\Repositories\CantinasDB;

class CantinasModel {
    public static function getAllCantinas(string $org): array {
        return CantinasDB::getAllCantinas($org);
    }

    public static function insertCantina(array $data, string $org): int {
        return CantinasDB::insertCantina($data, $org);
    }

    public static function updateCantina(int $id, string $title, string $org): void {
        CantinasDB::updateCantina($id, $title, $org);
    }

    public static function deleteCantina(int $id, string $org): void {
        CantinasDB::deleteCantina($id, $org);
    }
    public static function getByOrg(string $org): array {
    return self::getAllCantinas($org);
}
}
