<?php

namespace App\Database\Repositories;

use App\Models\Abstracts\AbstractDB;
use PDOException;
use Exception;

class ErecipesDB extends AbstractDB {
    private static function getSortOrderClause(string $sortBy, string $order): string {
        switch ($sortBy) {
            case 'oldest':
                return 'r.id ASC';
            case 'popularity':
                return ($order === 'asc') ? 'popularity ASC' : 'popularity DESC';
            case 'time_asc':
            case 'time':
                return ($order === 'asc') ? '(r.preparation_time + r.cooking_time) ASC' : '(r.preparation_time + r.cooking_time) DESC';
            case 'time_desc':
                return '(r.preparation_time + r.cooking_time) DESC';
            case 'name':
                return ($order === 'asc') ? 'r.name ASC' : 'r.name DESC';
            case 'meal_type':
                return ($order === 'asc') ? 'r.meal_type ASC' : 'r.meal_type DESC';
            case 'dish_type':
                return ($order === 'asc') ? 'r.dish_type ASC' : 'r.dish_type DESC';
            case 'author':
                return ($order === 'asc') ? 'u.name ASC' : 'u.name DESC';
            case 'organization':
                return ($order === 'asc') ? 'o.name ASC' : 'o.name DESC';
            case 'category':
                return ($order === 'asc') ? 'mp.name ASC' : 'mp.name DESC';
            case 'dish':
                return ($order === 'asc') ? 'c.name ASC' : 'c.name DESC';
            case 'newest':
            default:
                return 'r.id DESC';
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

    public static function normalizeMealPeriodIds($input): array {
        if ($input === null || $input === '' || $input === []) {
            return [];
        }

        $values = is_array($input) ? $input : [$input];
        $ids = [];

        foreach ($values as $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $id = (int)$value;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    public static function recipeMatchesMenuMealPeriod(array $recipeMealPeriodIds, int $selectedMealPeriodId): bool {
        if ($selectedMealPeriodId <= 0 || $recipeMealPeriodIds === []) {
            return false;
        }

        $recipeMealPeriodIds = array_map('intval', $recipeMealPeriodIds);

        return in_array($selectedMealPeriodId, $recipeMealPeriodIds, true);
    }

    public static function getMealPeriodIdsForRecipe(int $recipeId): array {
        if ($recipeId <= 0) {
            return [];
        }

        try {
            $rows = parent::query(
                "SELECT meal_period_id FROM recipe_meal_period WHERE recipe_id = :id ORDER BY meal_period_id",
                ["id" => $recipeId]
            );
            $ids = array_map(static fn(array $row): int => (int)$row["meal_period_id"], $rows);

            if ($ids !== []) {
                return $ids;
            }

            $legacy = parent::query(
                "SELECT meal_period_id FROM recipe WHERE id = :id AND deleted_at IS NULL LIMIT 1",
                ["id" => $recipeId]
            );

            $legacyId = (int)($legacy[0]["meal_period_id"] ?? 0);

            return $legacyId > 0 ? [$legacyId] : [];
        } catch (Exception $e) {
            error_log("Error in getMealPeriodIdsForRecipe: " . $e->getMessage());
            return [];
        }
    }

    public static function getMealPeriodIdsForRecipes(array $recipeIds): array {
        $recipeIds = array_values(array_unique(array_filter(array_map('intval', $recipeIds))));
        if ($recipeIds === []) {
            return [];
        }

        $in = implode(',', $recipeIds);
        $map = array_fill_keys($recipeIds, []);

        try {
            $rows = parent::query(
                "SELECT recipe_id, meal_period_id FROM recipe_meal_period WHERE recipe_id IN ($in) ORDER BY meal_period_id"
            );

            foreach ($rows as $row) {
                $rid = (int)$row["recipe_id"];
                $map[$rid][] = (int)$row["meal_period_id"];
            }

            foreach ($recipeIds as $recipeId) {
                if ($map[$recipeId] !== []) {
                    continue;
                }

                $legacy = parent::query(
                    "SELECT meal_period_id FROM recipe WHERE id = :id AND deleted_at IS NULL LIMIT 1",
                    ["id" => $recipeId]
                );
                $legacyId = (int)($legacy[0]["meal_period_id"] ?? 0);
                if ($legacyId > 0) {
                    $map[$recipeId] = [$legacyId];
                }
            }
        } catch (Exception $e) {
            error_log("Error in getMealPeriodIdsForRecipes: " . $e->getMessage());
        }

        return $map;
    }

    public static function syncRecipeMealPeriods(int $recipeId, array $mealPeriodIds): void {
        if ($recipeId <= 0) {
            return;
        }

        $mealPeriodIds = self::normalizeMealPeriodIds($mealPeriodIds);
        $pdo = self::getConnection();

        $delete = $pdo->prepare("DELETE FROM recipe_meal_period WHERE recipe_id = :recipe_id");
        $delete->execute(["recipe_id" => $recipeId]);

        if ($mealPeriodIds === []) {
            return;
        }

        $insert = $pdo->prepare(
            "INSERT INTO recipe_meal_period (recipe_id, meal_period_id) VALUES (:recipe_id, :meal_period_id)"
        );

        foreach ($mealPeriodIds as $mealPeriodId) {
            $insert->execute([
                "recipe_id" => $recipeId,
                "meal_period_id" => $mealPeriodId,
            ]);
        }
    }

    public static function attachMealPeriodIdsToRecipes(array &$recipes): void {
        if ($recipes === []) {
            return;
        }

        $recipeIds = array_map(static fn(array $recipe): int => (int)($recipe["id"] ?? 0), $recipes);
        $map = self::getMealPeriodIdsForRecipes($recipeIds);

        foreach ($recipes as &$recipe) {
            $recipeId = (int)($recipe["id"] ?? 0);
            $ids = $map[$recipeId] ?? [];
            $recipe["meal_period_ids"] = $ids;
            if ($ids !== []) {
                $recipe["meal_period_id"] = $ids[0];
            }
        }
        unset($recipe);
    }

    public static function getAllAllergens(): array {
        $sql = "SELECT * FROM allergen";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getAllAllergens: " . $e->getMessage());
            return [];
        }
    }

    public static function saveRecipe(array $data): int {
        $db = self::getConnection();
        $db->beginTransaction();

        try {
            $mealPeriodIds = self::normalizeMealPeriodIds(
                $data["meal_periods"] ?? $data["meal_period"] ?? null
            );
            $primaryMealPeriod = $mealPeriodIds[0] ?? null;

            $sql = "INSERT INTO recipe (name, category_id, meal_period_id, servings, author_id, preparation_time, cooking_time)
                VALUES (:name, :category, :meal_period, :portions, :id, :prep, :cook)";
            $recipeId = parent::insertAndGetId($sql, [
                "name" => $data["dish_name"],
                "category" => $data["category"],
                "meal_period" => $primaryMealPeriod,
                "portions" => $data["portion"],
                "id" => $data["user"],
                "prep" => $data["preparation_time"],
                "cook" => $data["cooking_time"]
            ]);

            if (!$recipeId) {
                $db->rollBack();
                error_log("Error in saveRecipe: failed to insert into recipe.");
                return 0;
            }

            self::syncRecipeMealPeriods((int)$recipeId, $mealPeriodIds);


            $sql = "INSERT INTO recipe_likes (user_id, recipe_id) VALUES (:uid, :rid)";
            if (!parent::insertWithoutId($sql, [ "uid" => $data["user"], "rid" => $recipeId])) {
                $db->rollBack();
                error_log("Error in saveRecipe: failed to saved the recipe for user.");
                return 0;
            }

            $insertIngredientLinkSQL = "INSERT INTO recipe_ingredient (recipe_id, ingredient_id, quantity, unit)
                VALUES (:recipe, :ingredient, :quantity, :unit)";

            $ingredients = $data['ingredients'] ?? [];

            foreach ($ingredients as $i => $ingredient) {
                $ingredientName = trim($ingredient['name'] ?? '');
                $quantity = $ingredient['quantity'] ?? null;
                $unit = $ingredient['unit'] ?? null;

                if ($ingredientName === '') {
                    continue;
                }

                $existingIngredient = parent::query("SELECT id FROM ingredient WHERE name = :name", [
                    "name" => $ingredientName
                ]);

                if ($existingIngredient && isset($existingIngredient[0]["id"])) {
                    $ingredientId = $existingIngredient[0]["id"];
                } else {
                    $ingredientId = parent::insertAndGetId("INSERT INTO ingredient (name) VALUES (:name)", [
                        "name" => $ingredientName
                    ]);

                    if (!$ingredientId) {
                        $db->rollBack();
                        error_log("Error in saveRecipe: inserting recipe_ingredient. Name: " . $ingredientName);
                        return 0;
                    }
                }

                parent::insertWithoutId($insertIngredientLinkSQL, [
                    "recipe" => $recipeId,
                    "ingredient" => $ingredientId,
                    "quantity" => $quantity,
                    "unit" => $unit
                ]);
            }

            if (!empty($data["steps"]) && is_array($data["steps"])) {
                $stepSql = "INSERT INTO recipe_step (recipe_id, step_number, description) VALUES (:rid, :step_no, :desc)";
                foreach ($data["steps"] as $i => $text) {
                    $ok = parent::insertWithoutId($stepSql, [
                        "rid" => $recipeId,
                        "step_no" => $i + 1,
                        "desc" => $text
                    ]);

                    if (!$ok) {
                        $db->rollBack();
                        error_log("Error in saveRecipe. Failed saving recipe. Step no. " . $i + 1);
                        return 0;
                    }
                }
            }

            if (!empty($data["allergen_exceptions"])) {
                $exc = $data["allergen_exceptions"];
                $insertOverride = "INSERT INTO food_allergen_overrides (recipe_id, allergen_id, override_type, created_by)
                    VALUES (:rid, :aid, :type, :uid)";

                foreach (($exc["added"] ?? []) as $allergenId) {
                    parent::insertWithoutId($insertOverride, [
                        "rid" => $recipeId,
                        "aid" => $allergenId,
                        "type" => "added",
                        "uid" => $data["user"]
                    ]);
                }

                foreach (($exc["removed"] ?? []) as $allergenId) {
                    parent::insertWithoutId($insertOverride, [
                        "rid" => $recipeId,
                        "aid" => $allergenId,
                        "type" => "removed",
                        "uid" => $data["user"]
                    ]);
                }
            }

            $db->commit();
            return 1;
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Error in saveRecipe: " . $e->getMessage());
            return 0;
        }
    }

    public static function getDishes(): array {
        $sql = "SELECT r.*, u.name AS author_name, u.surname AS author_surname, u.profile_image AS author_image,
                    u.organization AS author_org, CONCAT(u.name, ' ', u.surname) AS author_username
                FROM recipe r LEFT JOIN user u ON r.user_id = u.id";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getDisches: " . $e->getMessage());
            return [];
        }
    }

    public static function getLatestRecipes(int $limit = 10, string $sortBy = 'newest', string $order = 'desc'): array {
        $pdo = self::getConnection();
        $orderClause = self::getSortOrderClause($sortBy, $order);

        try {
            $stmt = $pdo->prepare("
                SELECT
                    r.*,
                    c.name AS category_name,
                    mp.name AS meal_period_name,
                    COALESCE(u.name, 'Neznano') AS author_username,
                    COALESCE(o.name, 'Neznana organizacija') AS author_org,
                    COALESCE(u.profile_image, 'default.png') AS author_image,
                    COALESCE(pop.popularity, 0) AS popularity
                FROM recipe r
                LEFT JOIN user u ON CAST(r.author_id AS UNSIGNED) = u.id
                LEFT JOIN organization o ON u.organization_id = o.id
                LEFT JOIN (SELECT mr.recipe_id, ROUND(AVG(
                    CASE
                        WHEN mr.cooked_portions <= 0 THEN NULL
                        WHEN mr.cooked_portions - mr.unserved_portions <= 0 THEN NULL
                        ELSE ((mr.cooked_portions - mr.unserved_portions) / mr.cooked_portions) * 100
                    END
                    )) AS popularity
                    FROM menu_recipe mr
                    GROUP BY mr.recipe_id
                ) pop ON pop.recipe_id = r.id
                INNER JOIN category c ON r.category_id = c.id
                LEFT JOIN meal_period mp ON r.meal_period_id = mp.id
                WHERE r.deleted_at IS NULL
                ORDER BY $orderClause
                LIMIT :limit
            ");
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error in getLatestRecipes: " . $e->getMessage());
            return [];
        }
    }

    public static function getRecipesByTimeRange(string $timeRange, int $limit = 10): array {
        try {
            $timeCondition = self::getTimeCondition($timeRange);
            $limit = (int) $limit;

            $sql = "SELECT r.id, r.name, r.preparation_time, r.cooking_time, r.servings,
                c.name AS category_name, COALESCE(pop.popularity, 0) AS popularity
                FROM recipe r INNER JOIN (SELECT mr.recipe_id, ROUND(AVG(
                    CASE
                        WHEN mr.cooked_portions <= 0 THEN NULL
                        WHEN mr.cooked_portions - mr.unserved_portions <= 0 THEN NULL
                        ELSE ((mr.cooked_portions - mr.unserved_portions) / mr.cooked_portions) * 100
                    END
                    )) AS popularity
                    FROM menu_recipe mr
                    GROUP BY mr.recipe_id
                ) pop ON pop.recipe_id = r.id
                INNER JOIN category c ON c.id = r.category_id
                WHERE {$timeCondition}
                AND r.deleted_at IS NULL
                ORDER BY r.created_at DESC
                LIMIT {$limit}";

            return parent::query($sql);
        } catch (Exception) {
            return self::getRecipesByTimeRangeSimple($timeRange, $limit);
        }
    }

    public static function getLatestRecipesSimple(int $limit = 10, string $sortBy = 'newest'): array {
        $orderClause = self::getSortClauseSimple($sortBy);
        $limit = (int) $limit;

        $sql = "SELECT r.id, r.name, r.preparation_time, r.cooking_time,
                       mt.name as meal_period, dt.name as menu_option, r.servings,
                       0 as popularity, 0 as total_views
                FROM recipe r
                JOIN meal_period mt ON r.meal_period = mt.id
                LEFT JOIN menu_option dt ON r.menu_option = dt.id
                {$orderClause}
                LIMIT {$limit}";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getLatestRecipesSimple: " . $e->getMessage());
            return [];
        }
    }

    public static function getRecipesByTimeRangeSimple(string $timeRange, int $limit = 10): array {
        $timeCondition = self::getTimeCondition($timeRange);
        $limit = (int) $limit;

        $sql = "SELECT r.id, r.name, r.preparation_time, r.cooking_time,
                       mt.name as meal_period, dt.name as menu_option, r.servings,
                       0 as popularity, 0 as total_views
                FROM recipe r
                JOIN meal_period mt ON r.meal_period = mt.id
                LEFT JOIN menu_option dt ON menu_option = dt.id
                WHERE {$timeCondition}
                ORDER BY r.id DESC
                LIMIT {$limit}";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getRecipesByTimeRangeSimple: " . $e->getMessage());
            return [];
        }
    }

    public static function getRecipesByTypeSimple(string $type, int $limit = 10): array {
        $limit = (int) $limit;

        $sql = "SELECT r.id, r.name, r.preparation_time, r.cooking_time,
                       mt.name as meal_period, dt.name as menu_option, r.servings,
                       0 as popularity, 0 as total_views
                FROM recipe r
                JOIN meal_period mt ON r.meal_period = mt.id
                LEFT JOIN menu_option dt ON menu_option = dt.id
                WHERE mt.name = :mealType OR dt.name = :dishType
                ORDER BY r.id DESC
                LIMIT {$limit}";

        try {
            return parent::query($sql, ["mealType" => $type, "dishType" => $type]);
        } catch (Exception $e) {
            error_log("Error in getRecipesByTypeSimple: " . $e->getMessage());
            return [];
        }
    }

    private static function getSortClauseSimple(string $sortBy): string {
        switch ($sortBy) {
            case 'popularity':
                return 'ORDER BY r.id DESC'; // Fallback to newest when no popularity data
            case 'newest':
                return 'ORDER BY r.id DESC';
            case 'oldest':
                return 'ORDER BY r.id ASC';
            case 'time_asc':
                return 'ORDER BY (r.preparation_time + r.cooking_time) ASC';
            case 'time_desc':
                return 'ORDER BY (r.preparation_time + r.cooking_time) DESC';
            default:
                return 'ORDER BY r.id DESC';
        }
    }

    private static function getTimeCondition(string $timeRange): string {
        switch ($timeRange) {
            case '15min':
                return '(r.preparation_time + r.cooking_time) <= 15';
            case '30min':
                return '(r.preparation_time + r.cooking_time) <= 30';
            case '45min':
                return '(r.preparation_time + r.cooking_time) <= 45';
            case '60min':
                return '(r.preparation_time + r.cooking_time) <= 60';
            default:
                return '1=1'; // No time restriction
        }
    }

    public static function getAllRecipeTypes(): array {
        $sql = "SELECT DISTINCT mt.name as meal_period FROM meal_period mt
                UNION
                SELECT DISTINCT dt.name as menu_option FROM menu_option dt
                ORDER BY meal_period";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getAllRecipeTypes: " . $e->getMessage());
            return [];
        }
    }

    public static function getDistinctMealTypes(): array {
        $sql = "SELECT DISTINCT mt.name as meal_period FROM meal_period mt ORDER BY mt.name";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getDistinctMealTypes: " . $e->getMessage());
            return [];
        }
    }

    public static function getDistinctDishTypes(): array {
        $sql = "SELECT DISTINCT dt.name as menu_option FROM menu_option dt ORDER BY dt.name";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getDistinctDishTypes: " . $e->getMessage());
            return [];
        }
    }

    public static function getStepsForRecipes(array $recipeIds): array {
        if (empty($recipeIds)) return [];

        $in = implode(',', array_map('intval', $recipeIds));

        $sql = "SELECT recipe_id, step_number, description
            FROM recipe_step
            WHERE recipe_id IN ($in)
            ORDER BY recipe_id, step_number";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getStepsForRecipes: " . $e->getMessage());
            return [];
        }
    }

    public static function getIngredientsForRecipes(array $recipeIds): array {
        if (empty($recipeIds)) return [];

        $in = implode(',', array_map('intval', $recipeIds));

        $sql = "SELECT ri.recipe_id, i.name, ri.quantity, ri.unit
            FROM recipe_ingredient ri
            JOIN ingredient i ON ri.ingredient_id = i.id
            WHERE ri.recipe_id IN ($in)
            ORDER BY ri.recipe_id";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getIngredientsForRecipes: " . $e->getMessage());
            return [];
        }
    }

    public static function getSavedRecipes(int $userId, string $sortBy = 'newest', string $order = 'desc'): array {
        $orderClause = self::getSortOrderClause($sortBy, $order);

        $sql = "SELECT r.*, c.name AS category_name, mp.name AS meal_period_name,
            COALESCE(u.name, 'Neznano') AS author_username,
            COALESCE(o.name, 'Neznana organizacija') AS author_org,
            COALESCE(u.profile_image, 'default.png') AS author_image,
            COALESCE(pop.popularity, 0) AS popularity
            FROM recipe_likes rl
            JOIN recipe r ON rl.recipe_id = r.id
            LEFT JOIN user u ON CAST(r.author_id AS UNSIGNED) = u.id
            LEFT JOIN organization o ON u.organization_id = o.id
            LEFT JOIN (SELECT mr.recipe_id, ROUND(AVG(
                CASE
                    WHEN mr.cooked_portions <= 0 THEN NULL
                    WHEN mr.cooked_portions - mr.unserved_portions <= 0 THEN NULL
                    ELSE ((mr.cooked_portions - mr.unserved_portions) / mr.cooked_portions) * 100
                END
            )) AS popularity
            FROM menu_recipe mr
            GROUP BY mr.recipe_id
            ) pop ON pop.recipe_id = r.id
            INNER JOIN category c ON c.id = r.category_id
            LEFT JOIN meal_period mp ON r.meal_period_id = mp.id
            WHERE rl.user_id = :userId AND r.deleted_at IS NULL
            ORDER BY $orderClause";

        try {
            $recipes = parent::query($sql, ["userId" => $userId]);
            self::attachMealPeriodIdsToRecipes($recipes);
            return $recipes;
        } catch (Exception $e) {
            error_log("Error in getSavedRecipes: " . $e->getMessage());
            return [];
        }
    }

    public static function getRecipeById(int $recipeId): array {
        $sql = "SELECT r.*, c.name AS category_name, mp.name AS meal_period_name,
            COALESCE(u.name, 'Neznano') AS author_username,
            COALESCE(o.name, 'Neznana organizacija') AS author_org,
            COALESCE(u.profile_image, 'default.png') AS author_image
            FROM recipe r
            LEFT JOIN user u ON CAST(r.author_id AS UNSIGNED) = u.id
            LEFT JOIN organization o ON u.organization_id = o.id
            INNER JOIN category c ON c.id = r.category_id
            LEFT JOIN meal_period mp ON r.meal_period_id = mp.id
            WHERE r.id = :recipeId AND r.deleted_at IS NULL
            LIMIT 1";

        try {
            $rows = parent::query($sql, ["recipeId" => $recipeId]);
            $recipe = $rows[0] ?? [];
            if ($recipe !== []) {
                $ids = self::getMealPeriodIdsForRecipe($recipeId);
                $recipe["meal_period_ids"] = $ids;
                if ($ids !== []) {
                    $recipe["meal_period_id"] = $ids[0];
                }
            }
            return $recipe;
        } catch (Exception $e) {
            error_log("Error in getRecipeById: " . $e->getMessage());
            return [];
        }
    }

    public static function addLike($recipeId, $userId): bool {
        $sql = "INSERT INTO recipe_likes (recipe_id, user_id) VALUES (:recipeId, :userId)";

        try {
            return parent::insertAndGetId($sql, [ "recipeId" => $recipeId, "userId" => $userId ]);
        } catch (Exception $e) {
            error_log("Error in addLike: " . $e->getMessage());
            return false;
        }
    }

    public static function removeLike($recipeId, $userId): bool {
        $sql = "DELETE FROM recipe_likes WHERE recipe_id = :recipeId AND user_id = :userId";

        try {
            return parent::updateOrDelete($sql, [ "recipeId" => $recipeId, "userId" => $userId ]);
        } catch (Exception $e) {
            error_log("Error in removeLike: " . $e->getMessage());
            return false;
        }
    }

    public static function getOwned(int $userId, string $sortBy = 'newest', string $order = 'desc'): array {
        $orderClause = self::getSortOrderClause($sortBy, $order);

        $sql = "SELECT r.*, c.name AS category_name, mp.name AS meal_period_name,
            CONCAT(u.name, ' ', u.surname) AS author_username, o.name AS author_org,
            u.profile_image AS author_image, COALESCE(pop.popularity, 0) AS popularity
            FROM recipe r
            LEFT JOIN user u ON r.author_id = u.id
            LEFT JOIN organization o ON u.organization_id = o.id
            LEFT JOIN (SELECT mr.recipe_id, ROUND(AVG(
                CASE
                    WHEN mr.cooked_portions <= 0 THEN NULL
                    WHEN mr.cooked_portions - mr.unserved_portions <= 0 THEN NULL
                    ELSE ((mr.cooked_portions - mr.unserved_portions) / mr.cooked_portions) * 100
                END
            )) AS popularity
            FROM menu_recipe mr
            GROUP BY mr.recipe_id
            ) pop ON pop.recipe_id = r.id
            INNER JOIN category c ON r.category_id = c.id
            LEFT JOIN meal_period mp ON r.meal_period_id = mp.id
            WHERE r.author_id = :userId AND r.deleted_at IS NULL
            ORDER BY $orderClause";

        try {
            $recipes = parent::query($sql, ["userId" => $userId]);
            self::attachMealPeriodIdsToRecipes($recipes);
            return $recipes;
        } catch (Exception $e) {
            error_log("Error in getOwned" . $e->getMessage());
            return [];
        }
    }

    public static function deleteRecipe(int $recipeId, int $userId): bool {
        try {
            $sql = "SELECT id FROM recipe WHERE id = :id AND author_id = :userId AND deleted_at IS NULL";
            $rows = parent::query($sql, ["id" => $recipeId, "userId" => $userId]);

            if (empty($rows)) {
                return false;
            }

            $sql = "UPDATE recipe SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL";
            $affected = parent::updateOrDelete($sql, ["id" => $recipeId]);

            return (bool)$affected;
        } catch (Exception $e) {
            error_log("Error in deleteRecie: " . $e->getMessage());
            return false;
        }
    }

    public static function getAllIngredientsWithNutrition(): array {
        $sql = "SELECT i.id, i.name AS ime, n.calories_kcal AS energetska_vrednost_kcal,
            n.protein_g AS beljakovine_g, n.carbs_g AS ogljikovi_hidrati_g, n.sugar_g AS sladkor_g,
            n.fat_g AS mascobe_g, 0 AS vlaknine_g, 0 AS sol_g, GROUP_CONCAT(ia.allergen_id) AS allergens
            FROM ingredient i
            LEFT JOIN ingredient_nutrition n ON i.id = n.ingredient_id
            LEFT JOIN ingredient_allergen ia ON i.id = ia.ingredient_id
            GROUP BY i.id ORDER BY i.name ASC";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getAllIngredientsWithNutrition: " . $e->getMessage());
            return [];
        }
    }

    public static function updateRecipe(int $recipeId, int $userId, array $fields): bool {
        $allowed = ['name', 'preparation_time', 'cooking_time', 'meal_period_id', 'category_id', 'servings'];
        $data = [];
        foreach ($allowed as $k) {
            if (array_key_exists($k, $fields) && $fields[$k] !== null) {
                $data[$k] = $fields[$k];
            }
        }

        error_log("updateRecipe - recipeId: $recipeId, userId: $userId");
        error_log("updateRecipe - fields received: " . print_r($fields, true));
        error_log("updateRecipe - data after filtering: " . print_r($data, true));

        if (empty($data)) {
            error_log("updateRecipe - No fields to update");
            return false;
        }

        $rows = parent::query("SELECT id FROM recipe WHERE id = :id AND author_id = :uid AND deleted_at IS NULL",
                              ["id" => $recipeId, "uid" => $userId]);

        error_log("updateRecipe - ownership check rows: " . print_r($rows, true));

        if (empty($rows)) {
            error_log("updateRecipe - Ownership check failed");
            return false;
        }

        $sets = [];
        $params = ["id" => $recipeId];
        foreach ($data as $col => $val) {
            $sets[] = "$col = :$col";
            $params[$col] = $val;
        }

        $sql = "UPDATE recipe SET " . implode(", ", $sets) . " WHERE id = :id";

        try {
            $affected = parent::updateOrDelete($sql, $params);
            error_log("updateRecipe - SQL executed successfully, affected rows: " . $affected);
            // Return true even if 0 rows affected (values unchanged is not an error)
            return true;
        } catch (Exception $e) {
            error_log("Error in updateRecipe: " . $e->getMessage());
            return false;
        }
    }

    public static function replaceAllergenOverrides(int $recipeId, int $userId, array $exceptions): bool {
        $rows = parent::query(
            "SELECT id FROM recipe WHERE id = :id AND author_id = :uid AND deleted_at IS NULL",
            ["id" => $recipeId, "uid" => $userId]
        );
        if (empty($rows)) {
            return false;
        }

        $pdo = parent::getConnection();
        try {
            $pdo->beginTransaction();

            $del = $pdo->prepare("DELETE FROM food_allergen_overrides WHERE recipe_id = :rid");
            $del->execute(["rid" => $recipeId]);

            $insertOverride = "INSERT INTO food_allergen_overrides (recipe_id, allergen_id, override_type, created_by)
                VALUES (:rid, :aid, :type, :uid)";

            foreach (($exceptions["added"] ?? []) as $allergenId) {
                parent::insertWithoutId($insertOverride, [
                    "rid" => $recipeId,
                    "aid" => (int)$allergenId,
                    "type" => "added",
                    "uid" => $userId,
                ]);
            }

            foreach (($exceptions["removed"] ?? []) as $allergenId) {
                parent::insertWithoutId($insertOverride, [
                    "rid" => $recipeId,
                    "aid" => (int)$allergenId,
                    "type" => "removed",
                    "uid" => $userId,
                ]);
            }

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("replaceAllergenOverrides: " . $e->getMessage());
            return false;
        }
    }

    public static function getRecipeDisplayTypeLabels(int $recipeId): array {
        $sql = "SELECT c.name AS category_name,
                GROUP_CONCAT(DISTINCT mp.name ORDER BY mp.id SEPARATOR ', ') AS meal_period_name
                FROM recipe r
                INNER JOIN category c ON c.id = r.category_id
                LEFT JOIN recipe_meal_period rmp ON rmp.recipe_id = r.id
                LEFT JOIN meal_period mp ON mp.id = rmp.meal_period_id
                WHERE r.id = :id AND r.deleted_at IS NULL
                GROUP BY c.name";

        try {
            $rows = parent::query($sql, ["id" => $recipeId]);
            $labels = $rows[0] ?? ["category_name" => "", "meal_period_name" => ""];
            if (trim((string)($labels["meal_period_name"] ?? "")) === "") {
                $fallback = parent::query(
                    "SELECT mp.name AS meal_period_name
                     FROM recipe r
                     LEFT JOIN meal_period mp ON mp.id = r.meal_period_id
                     WHERE r.id = :id AND r.deleted_at IS NULL",
                    ["id" => $recipeId]
                );
                $labels["meal_period_name"] = $fallback[0]["meal_period_name"] ?? "";
            }
            return $labels;
        } catch (Exception $e) {
            error_log("getRecipeDisplayTypeLabels: " . $e->getMessage());
            return ["category_name" => "", "meal_period_name" => ""];
        }
    }

    public static function updateRecipeIngredients(int $recipeId, int $userId, array $ingredients): bool {
        $rows = parent::query("SELECT id FROM recipe WHERE id = :id AND author_id = :uid AND deleted_at IS NULL",
                              ["id" => $recipeId, "uid" => $userId]);
        if (empty($rows)) {
            error_log("updateRecipeIngredients: Recipe $recipeId not found or not owned by user $userId");
            return false;
        }

        $pdo = parent::getConnection();
        try {
            $pdo->beginTransaction();

            // Delete existing ingredients
            $del = $pdo->prepare("DELETE FROM recipe_ingredient WHERE recipe_id = :rid");
            $del->execute(["rid" => $recipeId]);

            // Insert new ingredients
            if (!empty($ingredients)) {
                foreach ($ingredients as $ingredient) {
                    $ingredientName = trim($ingredient['name'] ?? '');
                    $quantity = $ingredient['quantity'] ?? null;
                    $unit = $ingredient['unit'] ?? 'g';

                    if ($ingredientName === '' || $quantity === null) {
                        continue;
                    }

                    // Check if ingredient exists in ingredient table
                    $existingIngredient = parent::query("SELECT id FROM ingredient WHERE name = :name", [
                        "name" => $ingredientName
                    ]);

                    if ($existingIngredient && isset($existingIngredient[0]["id"])) {
                        $ingredientId = $existingIngredient[0]["id"];
                    } else {
                        // Create new ingredient
                        $insIng = $pdo->prepare("INSERT INTO ingredient (name) VALUES (:name)");
                        $insIng->execute(["name" => $ingredientName]);
                        $ingredientId = $pdo->lastInsertId();
                    }

                    // Link ingredient to recipe
                    $insLink = $pdo->prepare("INSERT INTO recipe_ingredient (recipe_id, ingredient_id, quantity, unit) VALUES (:rid, :iid, :qty, :unit)");
                    $insLink->execute([
                        "rid" => $recipeId,
                        "iid" => $ingredientId,
                        "qty" => $quantity,
                        "unit" => $unit
                    ]);
                }
            }

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Error updating recipe ingredients: " . $e->getMessage());
            return false;
        }
    }

    public static function replaceRecipeFromWizard(
        int $recipeId,
        int $userId,
        array $data,
        array $allergenExceptions = []
    ): bool {
        $rows = parent::query(
            "SELECT id FROM recipe WHERE id = :id AND author_id = :uid AND deleted_at IS NULL",
            ["id" => $recipeId, "uid" => $userId]
        );

        if (empty($rows)) {
            return false;
        }

        $pdo = parent::getConnection();

        try {
            $pdo->beginTransaction();

            $updateRecipe = $pdo->prepare(
                "UPDATE recipe
                 SET name = :name,
                     category_id = :category_id,
                     meal_period_id = :meal_period_id,
                     servings = :servings,
                     preparation_time = :preparation_time,
                     cooking_time = :cooking_time
                 WHERE id = :recipe_id AND author_id = :user_id AND deleted_at IS NULL"
            );

            $mealPeriodIds = self::normalizeMealPeriodIds(
                $data["meal_periods"] ?? $data["meal_period"] ?? null
            );
            $primaryMealPeriod = $mealPeriodIds[0] ?? null;

            $updateRecipe->execute([
                "name" => $data["dish_name"] ?? "",
                "category_id" => (int)($data["category"] ?? 0),
                "meal_period_id" => $primaryMealPeriod,
                "servings" => (int)($data["portion"] ?? 0),
                "preparation_time" => (int)($data["preparation_time"] ?? 0),
                "cooking_time" => (int)($data["cooking_time"] ?? 0),
                "recipe_id" => $recipeId,
                "user_id" => $userId,
            ]);

            self::syncRecipeMealPeriods($recipeId, $mealPeriodIds);

            $deleteIngredients = $pdo->prepare("DELETE FROM recipe_ingredient WHERE recipe_id = :recipe_id");
            $deleteIngredients->execute(["recipe_id" => $recipeId]);

            $insertIngredientLink = $pdo->prepare(
                "INSERT INTO recipe_ingredient (recipe_id, ingredient_id, quantity, unit)
                 VALUES (:recipe_id, :ingredient_id, :quantity, :unit)"
            );

            foreach (($data["ingredients"] ?? []) as $ingredient) {
                $ingredientName = trim((string)($ingredient["name"] ?? ""));
                $quantity = $ingredient["quantity"] ?? null;
                $unit = $ingredient["unit"] ?? null;

                if ($ingredientName === "") {
                    continue;
                }

                $existingIngredient = parent::query(
                    "SELECT id FROM ingredient WHERE name = :name",
                    ["name" => $ingredientName]
                );

                if ($existingIngredient && isset($existingIngredient[0]["id"])) {
                    $ingredientId = (int)$existingIngredient[0]["id"];
                } else {
                    $insertIngredient = $pdo->prepare("INSERT INTO ingredient (name) VALUES (:name)");
                    $insertIngredient->execute(["name" => $ingredientName]);
                    $ingredientId = (int)$pdo->lastInsertId();
                }

                $insertIngredientLink->execute([
                    "recipe_id" => $recipeId,
                    "ingredient_id" => $ingredientId,
                    "quantity" => $quantity,
                    "unit" => $unit,
                ]);
            }

            $deleteSteps = $pdo->prepare("DELETE FROM recipe_step WHERE recipe_id = :recipe_id");
            $deleteSteps->execute(["recipe_id" => $recipeId]);

            $insertStep = $pdo->prepare(
                "INSERT INTO recipe_step (recipe_id, step_number, description)
                 VALUES (:recipe_id, :step_number, :description)"
            );

            $stepNumber = 1;
            foreach (($data["steps"] ?? []) as $step) {
                $description = trim((string)$step);
                if ($description === "") {
                    continue;
                }

                $insertStep->execute([
                    "recipe_id" => $recipeId,
                    "step_number" => $stepNumber++,
                    "description" => $description,
                ]);
            }

            $deleteOverrides = $pdo->prepare("DELETE FROM food_allergen_overrides WHERE recipe_id = :recipe_id");
            $deleteOverrides->execute(["recipe_id" => $recipeId]);

            if (!empty($allergenExceptions)) {
                $insertOverride = $pdo->prepare(
                    "INSERT INTO food_allergen_overrides (recipe_id, allergen_id, override_type, created_by)
                     VALUES (:recipe_id, :allergen_id, :override_type, :created_by)"
                );

                foreach (($allergenExceptions["added"] ?? []) as $allergenId) {
                    $insertOverride->execute([
                        "recipe_id" => $recipeId,
                        "allergen_id" => (int)$allergenId,
                        "override_type" => "added",
                        "created_by" => $userId,
                    ]);
                }

                foreach (($allergenExceptions["removed"] ?? []) as $allergenId) {
                    $insertOverride->execute([
                        "recipe_id" => $recipeId,
                        "allergen_id" => (int)$allergenId,
                        "override_type" => "removed",
                        "created_by" => $userId,
                    ]);
                }
            }

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("replaceRecipeFromWizard: " . $e->getMessage());
            return false;
        }
    }

    public static function updateRecipeSteps(int $recipeId, int $userId, array $steps): bool {
        $rows = parent::query("SELECT id FROM recipe WHERE id = :id AND author_id = :uid AND deleted_at IS NULL",
                              ["id" => $recipeId, "uid" => $userId]);
        if (empty($rows)) return false;

        $norm = [];
        $n = 1;
        foreach ($steps as $s) {
            if (is_array($s)) {
                $desc = trim((string)($s["description"] ?? ""));
            } else {
                $desc = trim((string)$s);
            }
            if ($desc !== "") {
                $norm[] = ["step_number" => $n++, "description" => $desc];
            }
        }

        $pdo = parent::getConnection();
        try {
            $pdo->beginTransaction();

            $del = $pdo->prepare("DELETE FROM recipe_step WHERE recipe_id = :rid");
            $del->execute(["rid" => $recipeId]);

            if (!empty($norm)) {
                $ins = $pdo->prepare("INSERT INTO recipe_step (recipe_id, step_number, description) VALUES (:rid, :num, :desc)");
                foreach ($norm as $row) {
                    $ins->execute([
                        "rid" => $recipeId,
                        "num" => $row["step_number"],
                        "desc" => $row["description"]
                    ]);
                }
            }

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Error in updateRecipeSteps: : " . $e->getMessage());
            return false;
        }
    }

    public static function getCategories(): array {
        $sql = "SELECT * FROM category";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getCategories: " . $e->getMessage());
            return [];
        }
    }

    public static function getAllergensByNames(array $names): array {
        if (empty($names)) return [];

        $placeholders = [];
        $params = [];
        foreach ($names as $i => $name) {
            $key = ":name{$i}";
            $placeholders[] = $key;
            $params[substr($key, 1)] = $name;
        }

        $placeholderString = implode(",", $placeholders);

        $sql = "SELECT i.name AS ingredient_name, a.id AS allergen_id,
                    a.name AS allergen_name, a.slug AS allergen_slug
                FROM ingredient i
                INNER JOIN ingredient_allergen ia ON i.id = ia.ingredient_id
                INNER JOIN allergen a ON a.id = ia.allergen_id
                WHERE i.name IN ($placeholderString)
                ORDER BY i.name, a.name";

        try {
            $rows = parent::query($sql, $params);

            $result = [];
            foreach ($rows as $r) {
                $ingredient = $r['ingredient_name'];
                if (!isset($result[$ingredient])) {
                    $result[$ingredient] = [];
                }

                $result[$ingredient][] = [
                    'id' => (int)$r['allergen_id'],
                    'name' => $r['allergen_name'],
                    'slug' => $r['allergen_slug']
                ];
            }

            return $result;
        } catch (Exception $e) {
            error_log('Error in getAllergensByNames: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all allergens for a specific recipe
     * This includes auto-detected allergens from ingredients
     * and applies manual overrides from food_allergen_overrides table
     *
     * @param int $recipeId Recipe ID
     * @return array Array of allergen objects with id, name, slug, description
     */
    public static function getAllergensForRecipe(int $recipeId): array {
        try {
            // Get allergens from recipe ingredients with overrides applied
            $sql = "SELECT DISTINCT
                        a.id,
                        a.name,
                        a.slug,
                        a.description
                    FROM allergen a
                    WHERE a.id IN (
                        -- Auto-detected allergens from ingredients
                        SELECT DISTINCT ia.allergen_id
                        FROM recipe_ingredient ri
                        INNER JOIN ingredient_allergen ia ON ri.ingredient_id = ia.ingredient_id
                        WHERE ri.recipe_id = :recipe_id1

                        UNION

                        -- Manually added allergens (overrides with override_type = 'added')
                        SELECT allergen_id
                        FROM food_allergen_overrides
                        WHERE recipe_id = :recipe_id2 AND override_type = 'added'
                    )
                    AND a.id NOT IN (
                        -- Exclude manually removed allergens (overrides with override_type = 'removed')
                        SELECT allergen_id
                        FROM food_allergen_overrides
                        WHERE recipe_id = :recipe_id3 AND override_type = 'removed'
                    )
                    ORDER BY a.name";

            $rows = parent::query($sql, [
                'recipe_id1' => $recipeId,
                'recipe_id2' => $recipeId,
                'recipe_id3' => $recipeId
            ]);

            return array_map(function($row) {
                return [
                    'id' => (int)$row['id'],
                    'name' => $row['name'],
                    'slug' => $row['slug'],
                    'description' => $row['description']
                ];
            }, $rows);

        } catch (Exception $e) {
            error_log('Error in getAllergensForRecipe: ' . $e->getMessage());
            return [];
        }
    }

    public static function searchRecipes(string $search, int $limit = 50, string $sortBy = 'newest', string $order = 'desc'): array {
        $orderClause = self::getSortOrderClause($sortBy, $order);
        $search = trim($search);

        if ($search === '') {
            return self::getLatestRecipes($limit, $sortBy, $order);
        }

        $sql = "
            SELECT DISTINCT
                r.*,
                c.name AS category_name,
                mp.name AS meal_period_name,
                COALESCE(u.name, 'Neznano') AS author_username,
                COALESCE(o.name, 'Neznana organizacija') AS author_org,
                COALESCE(u.profile_image, 'default.png') AS author_image,
                COALESCE(pop.popularity, 0) AS popularity
            FROM recipe r
            LEFT JOIN user u ON CAST(r.author_id AS UNSIGNED) = u.id
            LEFT JOIN organization o ON u.organization_id = o.id
            LEFT JOIN (
                SELECT mr.recipe_id, ROUND(AVG(
                    CASE
                        WHEN mr.cooked_portions <= 0 THEN NULL
                        WHEN mr.cooked_portions - mr.unserved_portions <= 0 THEN NULL
                        ELSE ((mr.cooked_portions - mr.unserved_portions) / mr.cooked_portions) * 100
                    END
                )) AS popularity
                FROM menu_recipe mr
                GROUP BY mr.recipe_id
            ) pop ON pop.recipe_id = r.id
            INNER JOIN category c ON r.category_id = c.id
            LEFT JOIN meal_period mp ON r.meal_period_id = mp.id
            LEFT JOIN recipe_ingredient ri ON ri.recipe_id = r.id
            LEFT JOIN ingredient i ON i.id = ri.ingredient_id
            LEFT JOIN ingredient_allergen ia ON ia.ingredient_id = i.id
            LEFT JOIN allergen a ON a.id = ia.allergen_id
            LEFT JOIN food_allergen_overrides fao ON fao.recipe_id = r.id
            LEFT JOIN allergen ao ON ao.id = fao.allergen_id
            WHERE r.deleted_at IS NULL
            AND (
                r.name LIKE :searchRecipe
                OR c.name LIKE :searchCategory
                OR mp.name LIKE :searchMealPeriod
                OR i.name LIKE :searchIngredient
                OR a.name LIKE :searchAllergenName
                OR a.slug LIKE :searchAllergenSlug
                OR ao.name LIKE :searchOverrideName
                OR ao.slug LIKE :searchOverrideSlug
                OR u.name LIKE :searchUserName
                OR u.surname LIKE :searchUserSurname
                OR o.name LIKE :searchOrg
            )
            ORDER BY $orderClause
            LIMIT $limit
        ";

        try {
            $searchParam = '%' . $search . '%';
            $recipes = parent::query($sql, [
                "searchRecipe" => $searchParam,
                "searchCategory" => $searchParam,
                "searchMealPeriod" => $searchParam,
                "searchIngredient" => $searchParam,
                "searchAllergenName" => $searchParam,
                "searchAllergenSlug" => $searchParam,
                "searchOverrideName" => $searchParam,
                "searchOverrideSlug" => $searchParam,
                "searchUserName" => $searchParam,
                "searchUserSurname" => $searchParam,
                "searchOrg" => $searchParam,
            ]);
            self::attachMealPeriodIdsToRecipes($recipes);
            return $recipes;
        } catch (Exception $e) {
            error_log("Error in searchRecipes: " . $e->getMessage());
            return [];
        }
    }
}
