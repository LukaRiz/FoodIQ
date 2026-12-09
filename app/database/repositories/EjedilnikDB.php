<?php

namespace App\Database\Repositories;

use App\Models\Abstracts\AbstractDB;
use Exception;

class EjedilnikDB extends AbstractDB {
    public static function getMenusForRange(array $params): array {
        $sql = "SELECT m.id, m.menu_date AS date, mp.name AS meal, mo.name AS menu_type, m.cantina_id AS cantina,
                    MAX(CASE WHEN c.name = 'Glavna Jed' THEN r.id END) AS glavna_jed,
                    MAX(CASE WHEN c.name = 'Priloga' THEN r.id END) AS priloga,
                    MAX(CASE WHEN c.name = 'Solata' THEN r.id END) AS solata,
                    MAX(CASE WHEN c.name = 'Predjed' THEN r.id END) AS predjed,
                    MAX(CASE WHEN c.name = 'Sladica' THEN r.id END) AS sladica,
                    MAX(CASE WHEN c.name = 'Glavna Jed' THEN r.name END) AS glavna_jed_name,
                    MAX(CASE WHEN c.name = 'Priloga' THEN r.name END) AS priloga_name,
                    MAX(CASE WHEN c.name = 'Solata' THEN r.name END) AS solata_name,
                    MAX(CASE WHEN c.name = 'Predjed' THEN r.name END) AS predjed_name,
                    MAX(CASE WHEN c.name = 'Sladica' THEN r.name END) AS sladica_name,
                    GROUP_CONCAT(r.id ORDER BY r.name SEPARATOR ',') AS recipe_ids,
                    GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') AS recipe_names,
                    'menu' AS source,
                    m.created_at
                FROM menu m
                JOIN meal_period mp ON m.meal_period_id = mp.id
                JOIN menu_option mo ON m.menu_option_id = mo.id
                LEFT JOIN menu_recipe mr ON m.id = mr.menu_id
                LEFT JOIN recipe r ON mr.recipe_id = r.id
                LEFT JOIN category c ON r.category_id = c.id
                WHERE m.menu_date BETWEEN :from AND :to
                AND m.cantina_id IN (SELECT id FROM cantina WHERE organization_id = :oid)";

        if (isset($params["cid"]) && $params["cid"] !== null) {
            $sql .= " AND m.cantina_id = :cid";
        }

        $sql .= " GROUP BY m.id, m.menu_date, mp.name, mo.name, m.created_at";

        try {
            return parent::query($sql, $params);
        } catch (Exception $e) {
            error_log("Error in getMenusForRange: " . $e->getMessage());
            return [];
        }
    }

    public static function getMealPeriods(): array {
        $sql = "SELECT * FROM meal_period";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getMealPeriods: " . $e->getMessage());
            return [];
        }
    }

    public static function getMenuOptions(string $name): array {
        $sql = "SELECT * FROM menu_option WHERE LOWER(name) = :name LIMIT 1";

        try {
            return parent::query($sql, [ "name" => $name ]);
        } catch (Exception $e) {
            error_log("Error in getMenuOptions: " . $e->getMessage());
            return [];
        }
    }

    public static function getRecipeNameById(int $recipeId): string {
        $sql = "SELECT name FROM recipe WHERE id = :id LIMIT 1";

        try {
            $result = parent::query($sql, ["id" => $recipeId]);
            return $result[0]["name"] ?? "";
        } catch (Exception $e) {
            error_log("Error in getrecipeNameById: " . $e->getMessage());
            return "";
        }
    }

    public static function getRecipeBasic(int $id): ?array {
        $sql = "SELECT r.id, r.name, r.preparation_time, r.cooking_time, r.servings,
                    r.category_id, r.author_id
                FROM recipe r WHERE r.id = :id LIMIT 1";

        try {
            $rows = self::query($sql, ['id' => $id]) ?? [];
            return $rows[0] ?? null;
        } catch (Exception $e) {
            error_log("Error in getRecipeBasic: " . $e->getMessage());
            return null;
        }
    }

    public static function getRecipeNutrition(int $recipeId): array {
        $sql = "SELECT ri.quantity, ri.unit,
                COALESCE(n.calories_kcal, 0) AS kcal_100,
                COALESCE(n.protein_g,     0) AS protein_100,
                COALESCE(n.carbs_g,       0) AS carbs_100,
                COALESCE(n.sugar_g,       0) AS sugar_100,
                COALESCE(n.fat_g,         0) AS fat_100
            FROM recipe_ingredient ri
            JOIN ingredient i ON ri.ingredient_id = i.id
            LEFT JOIN ingredient_nutrition n ON n.ingredient_id = i.id
            WHERE ri.recipe_id = :rid
        ";

        try {
            return parent::query($sql, ['rid' => $recipeId]) ?? [];
        } catch (Exception $e) {
            error_log("Error in getRecipeNutrition: " . $e->getMessage());
            return [];
        }
    }
}
