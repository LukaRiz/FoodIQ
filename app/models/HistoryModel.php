<?php

namespace App\Models;

use App\Database\Repositories\FoodDB;

class HistoryModel {
    public static function getAllMenus(string $org): array {
        return FoodDB::getAllMenus($org);
    }

    public static function getSimpleMenuList(int $limit, string $org): array {
        return FoodDB::getMenusBasicInfo($limit, $org);
    }

    public static function removeFood(int $menuId, int $orgId): bool {
        return FoodDB::removeMenu(["id" => $menuId, "org" => $orgId]);
    }
}
