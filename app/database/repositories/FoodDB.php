<?php

namespace App\Database\Repositories;

use App\Models\Abstracts\AbstractDB;
use PDOException;
use InvalidArgumentException;
use Exception;

class FoodDB extends AbstractDB {
    private static function hasValidRecipeAssignments(array $data): bool {
        $expectedCategories = [
            'predjed' => 1,
            'glavna_jed' => 2,
            'priloga' => 3,
            'solata' => 4,
            'sladica' => 5,
        ];

        foreach ($expectedCategories as $field => $expectedCategoryId) {
            $recipeId = (int)($data[$field] ?? 0);
            if ($recipeId <= 0) {
                continue;
            }

            $rows = parent::query(
                "SELECT id, name, category_id FROM recipe WHERE id = :id AND deleted_at IS NULL LIMIT 1",
                ["id" => $recipeId]
            );
            $recipe = $rows[0] ?? null;

            if (!$recipe) {
                error_log("Invalid menu recipe assignment. Recipe {$recipeId} for {$field} does not exist.");
                return false;
            }

            if ((int)$recipe['category_id'] !== $expectedCategoryId) {
                error_log(
                    "Invalid menu recipe assignment. Recipe {$recipeId} ({$recipe['name']}) has category {$recipe['category_id']} but field {$field} expects {$expectedCategoryId}."
                );
                return false;
            }
        }

        foreach ((array)($data['snack_recipes'] ?? []) as $recipeId) {
            $recipeId = (int)$recipeId;
            if ($recipeId <= 0) {
                continue;
            }

            $rows = parent::query(
                "SELECT id, name, meal_period_id FROM recipe WHERE id = :id AND deleted_at IS NULL LIMIT 1",
                ["id" => $recipeId]
            );
            $recipe = $rows[0] ?? null;

            if (!$recipe) {
                error_log("Invalid snack menu recipe assignment. Recipe {$recipeId} does not exist.");
                return false;
            }

            $recipe['meal_period_ids'] = ErecipesDB::getMealPeriodIdsForRecipe($recipeId);

            if (!empty($data['meal_period']) && !ErecipesDB::recipeMatchesMenuMealPeriod(
                $recipe['meal_period_ids'],
                (int)$data['meal_period']
            )) {
                error_log(
                    "Invalid snack menu recipe assignment. Recipe {$recipeId} ({$recipe['name']}) meal periods "
                    . implode(',', $recipe['meal_period_ids'])
                    . " do not match menu meal period {$data['meal_period']}."
                );
                return false;
            }
        }

        return true;
    }

    public static function getMenuOptions(): array {
        $sql = "SELECT * FROM menu_option";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getMenuOptions: " . $e->getMessage());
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

    public static function insertMenu(array $data): int {
        try {
            if (!self::hasValidRecipeAssignments($data)) {
                return 0;
            }

            self::getConnection()->beginTransaction();

            $sql = "SELECT id FROM menu
                    WHERE menu_date = :menu_date
                    AND menu_option_id = :menu_option
                    AND meal_period_id = :meal_period
                    AND cantina_id = :cantina_id";

            $existingMenu = parent::query($sql, [
                "menu_date"   => $data["date"],
                "menu_option" => $data["menu_option"],
                "meal_period" => $data["meal_period"],
                "cantina_id"  => $data["cantina_id"]
            ]);

            if ($existingMenu) {
                self::getConnection()->commit();
                error_log("Error in insertEmptyMenu. Menu already exists.");
                return 2;
            }

            $sql = "INSERT INTO menu (menu_date, menu_option_id, meal_period_id, notes, cantina_id)
                    VALUES (:menu_date, :menu_option, :meal_period, :notes, :cantina_id)";
            $menuId = parent::insertAndGetId($sql, [
                "menu_date"   => $data["date"],
                "menu_option" => $data["menu_option"],
                "meal_period" => $data["meal_period"],
                "notes"       => $data["notes"] ?? "",
                "cantina_id"  => $data["cantina_id"],
            ]);

            if (!$menuId) {
                self::getConnection()->rollBack();
                error_log("Error in insertEmptyMenu. Menu has not been created.");
                return 0;
            }

            $sql = "INSERT INTO menu_recipe (recipe_id, menu_id, cooked_portions, unserved_portions)
                    VALUES (:recipe_id, :menu_id, :cooked, :unserved)";

            $menuRecipeData = [
                "menu_id"   => $menuId,
                "cooked"    => 0,
                "unserved"  => 0
            ];

            foreach (["glavna_jed", "priloga", "solata", "predjed", "sladica"] as $key) {
                if (!empty($data[$key])) {
                    $menuRecipeData["recipe_id"] = (int)$data[$key];
                    $ok = parent::insertWithoutId($sql, $menuRecipeData);
                    if (!$ok) {
                        self::getConnection()->rollBack();
                        error_log("Error in insertEmptyMenu. Failed to insert recipe_id {$data[$key]} for menu_id {$menuId}");
                        return 0;
                    }
                }
            }

            foreach ((array)($data['snack_recipes'] ?? []) as $recipeId) {
                if (!empty($recipeId)) {
                    $menuRecipeData["recipe_id"] = (int)$recipeId;
                    $ok = parent::insertWithoutId($sql, $menuRecipeData);
                    if (!$ok) {
                        self::getConnection()->rollBack();
                        error_log("Error in insertEmptyMenu. Failed to insert snack recipe_id {$recipeId} for menu_id {$menuId}");
                        return 0;
                    }
                }
            }

            $sql = "INSERT INTO presence (menu_id, registered, scanned, notes)
                    VALUES (:menu_id, :registered, :scanned, :notes)";
            $presence = parent::insertWithoutId($sql, [
                "menu_id"    => $menuId,
                "registered" => 0,
                "scanned"    => 0,
                "notes"      => ""
            ]);

            if (!$presence) {
                self::getConnection()->rollBack();
                error_log("Error: failed to insert presence for menu_id {$menuId}, cantina_id {$data['cantina']}");
                return 0;
            }

            self::getConnection()->commit();
            return 1;
        } catch (PDOException $e) {
            self::getConnection()->rollBack();
            error_log("Error in insertEmptyMenu: " . $e->getMessage());
            return 0;
        }
    }

    public static function addNewFood(string $name, int $categoryId): int {
        try {
            $sql = "INSERT INTO Food (name, category) VALUES (:name, :category_id)";
            return parent::insertAndGetId($sql, [
                "name" => $name,
                "category_id" => $categoryId
            ]);
        } catch (PDOException $e) {
            error_log("Error adding new food: " . $e->getMessage());
            return 0;
        }
    }

    public static function getMenuData(string $cantina, string $date, int $menuType, int $mealType): array {
        $sql = "SELECT m.created_at, mo.id as menu, mp.id as meal, c.name as cname, r.name as fname,
                mr.cooked_portions, mr.unserved_portions, p.registered, p.scanned, m.menu_date
                FROM menu m
                INNER JOIN menu_option mo ON m.menu_option_id = mo.id
                INNER JOIN meal_period mp ON m.meal_period_id = mp.id
                INNER JOIN menu_recipe mr ON mr.menu_id = m.id
                INNER JOIN recipe r ON mr.recipe_id = r.id
                INNER JOIN presence p ON p.menu_id = m.id
                INNER JOIN category c ON c.id = r.category_id
                WHERE m.cantina_id = :cantina AND DATE(m.menu_date) = :date AND
                m.menu_option_id = :menu_option_id AND m.meal_period_id = :meal_period_id";

        try {
            return parent::query($sql, [
                "cantina" => $cantina,
                "date" => $date,
                "menu_option_id" => $menuType,
                "meal_period_id" => $mealType
            ]);
        } catch (Exception $e) {
            error_log("Error in getMenuData: " . $e->getMessage());
            return [];
        }
    }

    public static function getMenusBasicInfo(int $limit, string $org): array {
        $sql = "SELECT m.created_at, c.name, mo.name AS type, c.id AS cantina_id, mo.id AS menu_option_id
                FROM menu m
                INNER JOIN cantina c ON m.cantina_id = c.id
                INNER JOIN menu_option mo ON m.menu_option_id = mo.id
                WHERE c.organization_id = :org ORDER BY m.created_at DESC LIMIT " . intval($limit);
        return parent::query($sql, ["org" => $org]) ?? [];
    }

    public static function updateMenu(array $data): int {
        self::getConnection()->beginTransaction();

        try {
            $requiredKeys = [ "menu-type", "meal-type", "date", "cantina",
                "scanned", "registered", "cooked", "unserved" ];

            foreach ($requiredKeys as $key) {
                if (!isset($data[$key])) {
                    throw new InvalidArgumentException("Missing required key: $key");
                }
            }

            $sql = "SELECT id FROM menu
                    WHERE menu_option_id = :menu_type
                    AND meal_period_id = :meal_type
                    AND menu_date = :menu_date
                    AND cantina_id = :cantina";

            $params = [
                "menu_type" => $data["menu-type"],
                "meal_type" => $data["meal-type"],
                "menu_date" => $data["date"],
                "cantina" => $data["cantina"]
            ];

            $menu = parent::query($sql, $params);

            if (!$menu) {
                self::getConnection()->rollBack();
                error_log("[updateMenu][ERROR] No menu found for params: " . json_encode($params));
                return 0;
            }

            $menuId = $menu[0]["id"];

            $sql = "UPDATE presence
                SET scanned = :scanned, registered = :registered
                WHERE menu_id = :menu";

            $presenceParams = [
                "scanned" => $data["scanned"],
                "registered" => $data["registered"],
                "menu" => $menuId
            ];

            parent::updateOrDelete($sql, $presenceParams);

            $updateFoodSql = "UPDATE menu_recipe mr
                JOIN recipe r ON mr.recipe_id = r.id
                SET mr.cooked_portions = :cooked, mr.unserved_portions = :unserved
                WHERE mr.menu_id = :menu_id AND r.category_id = 2";

            $params = [
                "cooked" => $data["cooked"],
                "unserved" => $data["unserved"],
                "menu_id" => $menuId
            ];

            parent::updateOrDelete($updateFoodSql, $params);

            self::getConnection()->commit();
            return 1;
        } catch (PDOException | Exception $e) {
            self::getConnection()->rollBack();
            error_log("[updateMenu][ERROR] Exception: " . $e->getMessage());
            error_log("[updateMenu][DEBUG] Data snapshot: " . json_encode($data));
            return 0;
        }
    }

    // public static function updateMenu(array $data): int {
    //     self::getConnection()->beginTransaction();

    //     try {
    //         $requiredKeys = [
    //             "menu-type", "meal-type", "date", "cantina", "starter", "main-dish", "side-dish",
    //             "salad", "dessert", "scanned", "registered", "starter-cooked", "starter-unused",
    //             "main-dish-cooked", "main-dish-unused", "side-dish-cooked", "side-dish-unused",
    //             "salad-cooked", "salad-unused", "dessert-cooked", "dessert-unused"
    //         ];

    //         foreach ($requiredKeys as $key) {
    //             if (!isset($data[$key])) {
    //                 throw new InvalidArgumentException("Missing required key: $key");
    //             }
    //         }

    //         $sql = "SELECT id FROM menu
    //                 WHERE menu_option_id = :menu_type
    //                 AND meal_period_id = :meal_type
    //                 AND menu_date = :menu_date
    //                 AND cantina_id = :cantina";

    //         $params = [
    //             "menu_type"   => $data["menu-type"],
    //             "meal_type"   => $data["meal-type"],
    //             "menu_date"   => $data["date"],
    //             "cantina"     => $data["cantina"]
    //         ];

    //         $menu = parent::query($sql, $params);

    //         if (!$menu) {
    //             self::getConnection()->rollBack();
    //             error_log("[updateMenu][ERROR] No menu found for params: " . json_encode($params));
    //             return 0;
    //         }

    //         $menuId = $menu[0]["id"];

    //         $sql = "UPDATE presence
    //             SET scanned = :scanned, registered = :registered
    //             WHERE menu_id = :menu";

    //         $presenceParams = [
    //             "scanned"    => $data["scanned"],
    //             "registered" => $data["registered"],
    //             "menu"       => $menuId
    //         ];

    //         parent::updateOrDelete($sql, $presenceParams);

    //         $dishes = [
    //             ["key" => "starter",    "category" => 1],
    //             ["key" => "main-dish",  "category" => 2],
    //             ["key" => "side-dish",  "category" => 3],
    //             ["key" => "salad",      "category" => 4],
    //             ["key" => "dessert",    "category" => 5],
    //         ];

    //         $updateFoodSql = "UPDATE menu_recipe mr
    //                       JOIN recipe r ON mr.recipe_id = r.id
    //                       SET mr.cooked_portions = :cooked, mr.unserved_portions = :unserved
    //                       WHERE mr.menu_id = :menu_id AND r.category_id = :category_id";

    //         foreach ($dishes as $dish) {
    //             $key = $dish["key"];
    //             $params = [
    //                 "cooked"      => $data["{$key}-cooked"],
    //                 "unserved"    => $data["{$key}-unused"],
    //                 "category_id" => $dish["category"],
    //                 "menu_id"     => $menuId
    //             ];

    //             parent::updateOrDelete($updateFoodSql, $params);
    //         }

    //         self::getConnection()->commit();
    //         return 1;
    //     } catch (PDOException | Exception $e) {
    //         self::getConnection()->rollBack();
    //         error_log("[updateMenu][ERROR] Exception: " . $e->getMessage());
    //         error_log("[updateMenu][DEBUG] Data snapshot: " . json_encode($data));
    //         return 0;
    //     }
    // }

    public static function getAllMenus(string $id_org): array {
        $sql = "SELECT m.id, m.menu_date, mo.id AS menu_option_id, m.meal_period_id,
                mo.name AS type, c.id AS cantina_id, c.name,
                GROUP_CONCAT(DISTINCT m.created_at ORDER BY m.created_at DESC SEPARATOR ', ') AS created_at,
                GROUP_CONCAT(DISTINCT p.registered ORDER BY p.registered DESC SEPARATOR ', ') AS registered,
                GROUP_CONCAT(DISTINCT p.scanned ORDER BY p.scanned DESC SEPARATOR ', ') AS scanned,
                GROUP_CONCAT(mr.cooked_portions ORDER BY mr.cooked_portions DESC SEPARATOR ', ') AS cooked,
                GROUP_CONCAT(mr.unserved_portions ORDER BY mr.unserved_portions DESC SEPARATOR ', ') AS unserved,
                MAX(CASE WHEN r.category_id = 1 THEN r.id END) AS predjed,
                MAX(CASE WHEN r.category_id = 2 THEN r.id END) AS glavna_jed,
                MAX(CASE WHEN r.category_id = 3 THEN r.id END) AS priloga,
                MAX(CASE WHEN r.category_id = 4 THEN r.id END) AS solata,
                MAX(CASE WHEN r.category_id = 5 THEN r.id END) AS sladica,
                GROUP_CONCAT(r.id ORDER BY r.name SEPARATOR ',') AS recipe_ids,
                GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') AS recipe_names,
                GROUP_CONCAT(DISTINCT CASE WHEN r.category_id = 1 THEN r.name END SEPARATOR ', ') AS starter,
                GROUP_CONCAT(DISTINCT CASE WHEN r.category_id = 2 THEN r.name END SEPARATOR ', ') AS main_dish,
                GROUP_CONCAT(DISTINCT CASE WHEN r.category_id = 3 THEN r.name END SEPARATOR ', ') AS side_dish,
                GROUP_CONCAT(DISTINCT CASE WHEN r.category_id = 4 THEN r.name END SEPARATOR ', ') AS salad,
                GROUP_CONCAT(DISTINCT CASE WHEN r.category_id = 5 THEN r.name END SEPARATOR ', ') AS dessert
                FROM menu m
                INNER JOIN presence p ON p.menu_id = m.id
                INNER JOIN menu_option mo ON mo.id = m.menu_option_id
                INNER JOIN menu_recipe mr ON mr.menu_id = m.id
                INNER JOIN recipe r ON r.id = mr.recipe_id
                INNER JOIN cantina c ON c.id = m.cantina_id
                WHERE c.organization_id = :id_org GROUP BY m.id, mo.name
                ORDER BY m.created_at DESC";
        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function removeMenu(array $params): int {
        self::getConnection()->beginTransaction();

        try {
            $deletedFoods = self::deleteFoodByMenu($params);

            if (!$deletedFoods) {
                self::getConnection()->rollBack();
                return 0;
            }

            $deletedMenu = self::deleteMenu($params);

            if (!$deletedMenu) {
                self::getConnection()->rollBack();
                return 0;
            }

            self::getConnection()->commit();
            return 1;
        } catch (PDOException $e) {
            self::getConnection()->rollBack();
            error_log("Error in removing food: " . $e->getMessage());
            return 0;
        }
    }

    public static function getFoodStatisticsByOrg(string $id_org): array {
        $sql = "SELECT
                    SUM(Menu_Food.cooked - Menu_Food.unserved) AS total_served,
                    SUM(Menu_Food.unserved) AS total_wasted,
                    COUNT(DISTINCT DATE(Menu.created_at)) AS num_days
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org AND
                Menu.created_at >= CURDATE() - INTERVAL 1 MONTH";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getTotalUsedFoodByMonths(string $id_org): array {
        $sql = "SELECT
                    DATE_FORMAT(Menu.created_at, '%Y-%m') AS month,
                    SUM(Menu_Food.cooked) AS total_food_used
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Cantina.id = Menu.cantina
                WHERE Cantina.organization = :id_org GROUP BY DATE_FORMAT(Menu.created_at, '%Y-%m')
                ORDER BY month ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getMonthlyFoodConsumption(): array { //fuckija za chart2
        $sql = "SELECT
                    DATE_FORMAT(Menu.created_at, '%Y-%m') AS month,
                    SUM(Menu_Food.cooked) AS total_monthly_consumption
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                GROUP BY DATE_FORMAT(Menu.created_at, '%Y-%m')
                ORDER BY month ASC";

        return parent::query($sql);
    }

    public static function getMonthlyServedFood(): array { // funkcija chart1
        $sql = "SELECT
                    DATE_FORMAT(Menu.created_at, '%Y-%m') AS month,
                    SUM(Menu_Food.cooked) - SUM(Menu_Food.unserved) AS total_monthly_served
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                GROUP BY DATE_FORMAT(Menu.created_at, '%Y-%m')
                ORDER BY month ASC";

        return parent::query($sql);
    }

    private static function deleteMenu(array $params): bool {
        $sql = "DELETE FROM Menu WHERE id = :id AND id_org = :id_org";
        return parent::updateOrDelete($sql, $params);
    }

    public static function getPreparedServedFoodLast14Days(): array {
        $sql = "SELECT
                    DATE(Menu.created_at) AS date,
                    SUM(Menu_Food.cooked) AS total_prepared,
                    SUM(Menu_Food.cooked) - SUM(Menu_Food.unserved) AS total_served
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                WHERE Menu.created_at >= CURDATE() - INTERVAL 14 DAY
                GROUP BY DATE(Menu.created_at)
                ORDER BY DATE(Menu.created_at) ASC";

        return parent::query($sql);
    }

    // New methods for served food detail page
    public static function getMonthlyServedFoodByOrg(string $id_org): array {
        $sql = "SELECT
                    DATE_FORMAT(Menu.created_at, '%Y-%m') AS month,
                    SUM(Menu_Food.cooked - Menu_Food.unserved) AS total_served
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                GROUP BY DATE_FORMAT(Menu.created_at, '%Y-%m')
                ORDER BY month ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getServedFoodLastWeek(string $id_org): array {
        $sql = "SELECT
                    DATE(Menu.created_at) AS date,
                    SUM(Menu_Food.cooked - Menu_Food.unserved) AS total_served
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                AND Menu.created_at >= CURDATE() - INTERVAL 7 DAY
                GROUP BY DATE(Menu.created_at)
                ORDER BY DATE(Menu.created_at) ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getServedFoodByYear(string $id_org): array {
        $sql = "SELECT
                    YEAR(Menu.created_at) AS year,
                    SUM(Menu_Food.cooked - Menu_Food.unserved) AS total_served
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                GROUP BY YEAR(Menu.created_at)
                ORDER BY year ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getTotalServedByOrg(string $id_org): array {
        $sql = "SELECT
                    SUM(Menu_Food.cooked - Menu_Food.unserved) AS total_served
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getAverageDailyServed(string $id_org): array {
        $sql = "SELECT
                    AVG(daily_served) AS average_daily
                FROM (
                    SELECT
                        DATE(Menu.created_at) AS date,
                        SUM(Menu_Food.cooked - Menu_Food.unserved) AS daily_served
                    FROM Menu
                    INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                    INNER JOIN Cantina ON Menu.cantina = Cantina.id
                    WHERE Cantina.organization = :id_org
                    GROUP BY DATE(Menu.created_at)
                ) AS daily_totals";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getBestMonthServed(string $id_org): array {
        $sql = "SELECT
                    DATE_FORMAT(Menu.created_at, '%Y-%m') AS month,
                    SUM(Menu_Food.cooked - Menu_Food.unserved) AS total_served
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                GROUP BY DATE_FORMAT(Menu.created_at, '%Y-%m')
                ORDER BY total_served DESC
                LIMIT 1";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    // New methods for wasted food detail page
    public static function getMonthlyWastedFoodByOrg(string $id_org): array {
        $sql = "SELECT
                    DATE_FORMAT(Menu.created_at, '%Y-%m') AS month,
                    SUM(Menu_Food.unserved) AS total_wasted
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                GROUP BY DATE_FORMAT(Menu.created_at, '%Y-%m')
                ORDER BY month ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getWastedFoodLastWeek(string $id_org): array {
        $sql = "SELECT
                    DATE(Menu.created_at) AS date,
                    SUM(Menu_Food.unserved) AS total_wasted
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                AND Menu.created_at >= CURDATE() - INTERVAL 7 DAY
                GROUP BY DATE(Menu.created_at)
                ORDER BY DATE(Menu.created_at) ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getWastedFoodByYear(string $id_org): array {
        $sql = "SELECT
                    YEAR(Menu.created_at) AS year,
                    SUM(Menu_Food.unserved) AS total_wasted
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                GROUP BY YEAR(Menu.created_at)
                ORDER BY year ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getTotalWastedByOrg(string $id_org): array {
        $sql = "SELECT
                    SUM(Menu_Food.unserved) AS total_wasted
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getAverageDailyWasted(string $id_org): array {
        $sql = "SELECT
                    AVG(daily_wasted) AS average_daily
                FROM (
                    SELECT
                        DATE(Menu.created_at) AS date,
                        SUM(Menu_Food.unserved) AS daily_wasted
                    FROM Menu
                    INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                    INNER JOIN Cantina ON Menu.cantina = Cantina.id
                    WHERE Cantina.organization = :id_org
                    GROUP BY DATE(Menu.created_at)
                ) AS daily_totals";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getWorstMonthWasted(string $id_org): array {
        $sql = "SELECT
                    DATE_FORMAT(Menu.created_at, '%Y-%m') AS month,
                    SUM(Menu_Food.unserved) AS total_wasted
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                GROUP BY DATE_FORMAT(Menu.created_at, '%Y-%m')
                ORDER BY total_wasted DESC
                LIMIT 1";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    // New methods for average waste detail page
    public static function getMonthlyAverageWasteByOrg(string $id_org): array {
        $sql = "SELECT
                    DATE_FORMAT(Menu.created_at, '%Y-%m') AS month,
                    AVG(Menu_Food.unserved) AS average_waste
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                GROUP BY DATE_FORMAT(Menu.created_at, '%Y-%m')
                ORDER BY month ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getAverageWasteLastWeek(string $id_org): array {
        $sql = "SELECT
                    DATE(Menu.created_at) AS date,
                    AVG(Menu_Food.unserved) AS average_waste
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                AND Menu.created_at >= CURDATE() - INTERVAL 7 DAY
                GROUP BY DATE(Menu.created_at)
                ORDER BY DATE(Menu.created_at) ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getAverageWasteByYear(string $id_org): array {
        $sql = "SELECT
                    YEAR(Menu.created_at) AS year,
                    AVG(Menu_Food.unserved) AS average_waste
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                GROUP BY YEAR(Menu.created_at)
                ORDER BY year ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getWasteTrendLast30Days(string $id_org): array {
        $sql = "SELECT
                    DATE(Menu.created_at) AS date,
                    AVG(Menu_Food.unserved) AS daily_average
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                AND Menu.created_at >= CURDATE() - INTERVAL 30 DAY
                GROUP BY DATE(Menu.created_at)
                ORDER BY DATE(Menu.created_at) ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getEfficiencyByMonth(string $id_org): array {
        $sql = "SELECT
                    DATE_FORMAT(Menu.created_at, '%Y-%m') AS month,
                    ROUND(100 - (SUM(Menu_Food.unserved) / SUM(Menu_Food.cooked) * 100), 2) AS efficiency_percentage
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                AND Menu_Food.cooked > 0
                GROUP BY DATE_FORMAT(Menu.created_at, '%Y-%m')
                ORDER BY month ASC";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getOverallAverageWaste(string $id_org): array {
        $sql = "SELECT
                    AVG(Menu_Food.unserved) AS overall_average
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getBestWasteDay(string $id_org): array {
        $sql = "SELECT
                    DATE(Menu.created_at) AS date,
                    AVG(Menu_Food.unserved) AS daily_average
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                GROUP BY DATE(Menu.created_at)
                ORDER BY daily_average ASC
                LIMIT 1";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getWorstWasteDay(string $id_org): array {
        $sql = "SELECT
                    DATE(Menu.created_at) AS date,
                    AVG(Menu_Food.unserved) AS daily_average
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                GROUP BY DATE(Menu.created_at)
                ORDER BY daily_average DESC
                LIMIT 1";

        return parent::query($sql, ["id_org" => $id_org]);
    }

    public static function getImprovementTrend(string $id_org): array {
        $sql = "SELECT
                    ROUND(
                        ((recent.avg_waste - older.avg_waste) / older.avg_waste * 100), 2
                    ) AS trend_percentage
                FROM (
                    SELECT AVG(Menu_Food.unserved) AS avg_waste
                    FROM Menu
                    INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                    INNER JOIN Cantina ON Menu.cantina = Cantina.id
                    WHERE Cantina.organization = :id_org1
                    AND Menu.created_at >= CURDATE() - INTERVAL 15 DAY
                ) AS recent
                CROSS JOIN (
                    SELECT AVG(Menu_Food.unserved) AS avg_waste
                    FROM Menu
                    INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                    INNER JOIN Cantina ON Menu.cantina = Cantina.id
                    WHERE Cantina.organization = :id_org2
                    AND Menu.created_at >= CURDATE() - INTERVAL 30 DAY
                    AND Menu.created_at < CURDATE() - INTERVAL 15 DAY
                ) AS older
                WHERE older.avg_waste > 0";

        return parent::query($sql, ["id_org1" => $id_org, "id_org2" => $id_org]);
    }

    public static function getWastePercentage(string $id_org): array {
        $sql = "SELECT
                    ROUND((SUM(Menu_Food.unserved) / SUM(Menu_Food.cooked) * 100), 2) AS waste_percentage
                FROM Menu
                INNER JOIN menu_recipe ON Menu_Food.menu = Menu.id
                INNER JOIN Cantina ON Menu.cantina = Cantina.id
                WHERE Cantina.organization = :id_org
                AND Menu_Food.cooked > 0";

        return parent::query($sql, ["id_org" => $id_org]);
    }
}
