<?php

namespace App\Models\Food;

use App\Database\Repositories\FoodDB;
use App\Database\Repositories\CantinasDB;

class InsertModel {
    public static function getMenuOptions(): array {
        return FoodDB::getMenuOptions();
    }

    public static function getMealPeriods(): array {
        return FoodDB::getMealPeriods();
    }

    public static function insertMenu(array $data): int {
        return FoodDB::insertMenu($data);
    }

    public static function getMenuData(string $cantina, string $date, int $menuType, int $mealType): array {
        $menuData = FoodDB::getMenuData($cantina, $date, $menuType, $mealType);

        if (!$menuData) return [];

        $formatted_results = [
            "created_at" => strtok($menuData[0]["created_at"], " "),
            "menu_date" => $menuData[0]["menu_date"],
            "menu_type" => $menuData[0]["menu"],
            "meal_type" => $menuData[0]["meal"],
            "registered" => $menuData[0]["registered"],
            "scanned" => $menuData[0]["scanned"],
        ];

        foreach ($menuData as $item) {
            $formatted_results[$item["cname"]] = [
                "name" => $item["fname"],
                "cooked" => $item["cooked_portions"],
                "unserved" => $item["unserved_portions"]
            ];
        }

        return $formatted_results;
    }

    public static function updateMenu(array $data): void {
        FoodDB::updateMenu($data);
    }

    public static function getCantinas(string $org): array {
        return CantinasDB::getAllCantinas($org);
    }
}
