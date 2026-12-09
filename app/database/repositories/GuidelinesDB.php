<?php

namespace App\Database\Repositories;

use App\Models\Abstracts\AbstractDB;
use Exception;

/**
 * GuidelinesDB Repository
 *
 * Handles database queries for menu guideline validation:
 * - Food groups and subgroups
 * - Recipe-to-food-group mappings
 * - Monthly menu data with food group information
 *
 * Used by: pogoji.php helper for guideline checking
 */
class GuidelinesDB extends AbstractDB {

    /**
     * Get all food groups with their frequency limits
     *
     * @return array List of food groups with id, name, slug, and limits
     */
    public static function getAllFoodGroups(): array {
        $sql = "SELECT id, name, slug, description,
                    min_kosilo, max_kosilo,
                    min_ostalo, max_ostalo, min_ostalo_percent
                FROM food_group
                ORDER BY id ASC";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getAllFoodGroups: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get food groups that have kosilo (lunch) limits defined
     *
     * @return array Food groups with lunch frequency requirements
     */
    public static function getFoodGroupsWithKosiloLimits(): array {
        $sql = "SELECT id, name, slug, description,
                    min_kosilo, max_kosilo
                FROM food_group
                WHERE min_kosilo IS NOT NULL OR max_kosilo IS NOT NULL
                ORDER BY id ASC";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getFoodGroupsWithKosiloLimits: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get food groups that have ostalo (other meals) limits defined
     *
     * @return array Food groups with other meals frequency requirements
     */
    public static function getFoodGroupsWithOstaloLimits(): array {
        $sql = "SELECT id, name, slug, description,
                    min_ostalo, max_ostalo, min_ostalo_percent
                FROM food_group
                WHERE min_ostalo IS NOT NULL
                   OR max_ostalo IS NOT NULL
                   OR min_ostalo_percent IS NOT NULL
                ORDER BY id ASC";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getFoodGroupsWithOstaloLimits: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all food subgroups with their parent groups
     *
     * @return array List of subgroups with parent group information
     */
    public static function getAllFoodSubgroups(): array {
        $sql = "SELECT fs.id, fs.name, fs.slug, fs.description,
                    fs.group_id, fg.name as group_name, fg.slug as group_slug,
                    fs.min_kosilo, fs.max_kosilo,
                    fs.min_ostalo, fs.max_ostalo
                FROM food_subgroup fs
                JOIN food_group fg ON fs.group_id = fg.id
                ORDER BY fs.id ASC";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getAllFoodSubgroups: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get food subgroups that have kosilo (lunch) limits defined
     *
     * @return array Subgroups with lunch frequency requirements
     */
    public static function getFoodSubgroupsWithKosiloLimits(): array {
        $sql = "SELECT fs.id, fs.name, fs.slug,
                    fs.min_kosilo, fs.max_kosilo,
                    fg.name as group_name
                FROM food_subgroup fs
                JOIN food_group fg ON fs.group_id = fg.id
                WHERE fs.min_kosilo IS NOT NULL OR fs.max_kosilo IS NOT NULL
                ORDER BY fs.id ASC";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getFoodSubgroupsWithKosiloLimits: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get food subgroups that have ostalo (other meals) limits defined
     *
     * @return array Subgroups with other meals frequency requirements
     */
    public static function getFoodSubgroupsWithOstaloLimits(): array {
        $sql = "SELECT fs.id, fs.name, fs.slug,
                    fs.min_ostalo, fs.max_ostalo,
                    fg.name as group_name
                FROM food_subgroup fs
                JOIN food_group fg ON fs.group_id = fg.id
                WHERE fs.min_ostalo IS NOT NULL OR fs.max_ostalo IS NOT NULL
                ORDER BY fs.id ASC";

        try {
            return parent::query($sql);
        } catch (Exception $e) {
            error_log("Error in getFoodSubgroupsWithOstaloLimits: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get food groups for a specific recipe
     *
     * @param int $recipeId Recipe ID
     * @return array Food groups this recipe belongs to
     */
    public static function getRecipeFoodGroups(int $recipeId): array {
        $sql = "SELECT fg.id, fg.name, fg.slug
                FROM food_group fg
                JOIN recipe_food_group rfg ON fg.id = rfg.food_group_id
                WHERE rfg.recipe_id = :recipe_id
                ORDER BY fg.id ASC";

        try {
            return parent::query($sql, ['recipe_id' => $recipeId]);
        } catch (Exception $e) {
            error_log("Error in getRecipeFoodGroups: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get food subgroups for a specific recipe
     *
     * @param int $recipeId Recipe ID
     * @return array Food subgroups this recipe belongs to
     */
    public static function getRecipeFoodSubgroups(int $recipeId): array {
        $sql = "SELECT fs.id, fs.name, fs.slug, fs.group_id
                FROM food_subgroup fs
                JOIN recipe_food_subgroup rfs ON fs.id = rfs.food_subgroup_id
                WHERE rfs.recipe_id = :recipe_id
                ORDER BY fs.id ASC";

        try {
            return parent::query($sql, ['recipe_id' => $recipeId]);
        } catch (Exception $e) {
            error_log("Error in getRecipeFoodSubgroups: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Assign food groups to a recipe
     *
     * @param int $recipeId Recipe ID
     * @param array $foodGroupIds Array of food group IDs
     * @return bool Success status
     */
    public static function assignFoodGroupsToRecipe(int $recipeId, array $foodGroupIds): bool {
        try {
            // First, remove existing assignments
            $deleteSql = "DELETE FROM recipe_food_group WHERE recipe_id = :recipe_id";
            parent::updateOrDelete($deleteSql, ['recipe_id' => $recipeId]);

            // Then insert new assignments
            if (!empty($foodGroupIds)) {
                $insertSql = "INSERT INTO recipe_food_group (recipe_id, food_group_id) VALUES (:recipe_id, :food_group_id)";
                foreach ($foodGroupIds as $groupId) {
                    parent::insertWithoutId($insertSql, [
                        'recipe_id' => $recipeId,
                        'food_group_id' => $groupId
                    ]);
                }
            }

            return true;
        } catch (Exception $e) {
            error_log("Error in assignFoodGroupsToRecipe: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Assign food subgroups to a recipe
     *
     * @param int $recipeId Recipe ID
     * @param array $foodSubgroupIds Array of food subgroup IDs
     * @return bool Success status
     */
    public static function assignFoodSubgroupsToRecipe(int $recipeId, array $foodSubgroupIds): bool {
        try {
            // First, remove existing assignments
            $deleteSql = "DELETE FROM recipe_food_subgroup WHERE recipe_id = :recipe_id";
            parent::updateOrDelete($deleteSql, ['recipe_id' => $recipeId]);

            // Then insert new assignments
            if (!empty($foodSubgroupIds)) {
                $insertSql = "INSERT INTO recipe_food_subgroup (recipe_id, food_subgroup_id) VALUES (:recipe_id, :food_subgroup_id)";
                foreach ($foodSubgroupIds as $subgroupId) {
                    parent::insertWithoutId($insertSql, [
                        'recipe_id' => $recipeId,
                        'food_subgroup_id' => $subgroupId
                    ]);
                }
            }

            return true;
        } catch (Exception $e) {
            error_log("Error in assignFoodSubgroupsToRecipe: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all menus for a date range with nutrition data
     * Used for daily energy validation
     *
     * @param string $startDate Start date (YYYY-MM-DD)
     * @param string $endDate End date (YYYY-MM-DD)
     * @param string $organizationId Organization ID (hash string)
     * @return array Menus grouped by date with nutrition data
     */
    public static function getDailyMenusWithNutrition(string $startDate, string $endDate, string $organizationId): array {
        $sql = "SELECT
                    m.id as menu_id,
                    m.menu_date as date,
                    mp.name as meal_period,
                    mp.id as meal_period_id,
                    mo.name as menu_type,
                    c.name as cantina_name,
                    GROUP_CONCAT(DISTINCT r.id ORDER BY r.id) as recipe_ids,
                    GROUP_CONCAT(DISTINCT r.name ORDER BY r.id SEPARATOR '||') as recipe_names,

                    -- Calculate total nutrition by summing per-serving nutrition of all recipes
                    COALESCE(SUM(recipe_nutrition.energy_per_serving), 0) as energy_kcal,
                    COALESCE(SUM(recipe_nutrition.protein_per_serving), 0) as protein,
                    COALESCE(SUM(recipe_nutrition.carbs_per_serving), 0) as carbs,
                    COALESCE(SUM(recipe_nutrition.fat_per_serving), 0) as fat

                FROM menu m
                JOIN meal_period mp ON m.meal_period_id = mp.id
                JOIN menu_option mo ON m.menu_option_id = mo.id
                JOIN cantina c ON m.cantina_id = c.id
                LEFT JOIN menu_recipe mr ON m.id = mr.menu_id
                LEFT JOIN recipe r ON mr.recipe_id = r.id
                LEFT JOIN (
                    -- Subquery: Calculate nutrition per serving for each recipe
                    -- Convert all quantities to grams before calculation
                    SELECT
                        r.id as recipe_id,
                        SUM((
                            -- Convert quantity to grams based on unit
                            CASE LOWER(TRIM(COALESCE(ri.unit, 'g')))
                                WHEN 'kg' THEN ri.quantity * 1000
                                WHEN 'dag' THEN ri.quantity * 10
                                WHEN 'dkg' THEN ri.quantity * 10
                                WHEN 'mg' THEN ri.quantity / 1000
                                WHEN 'l' THEN ri.quantity * 1000
                                WHEN 'dl' THEN ri.quantity * 100
                                WHEN 'ml' THEN ri.quantity * 1.0
                                WHEN 'g' THEN ri.quantity
                                WHEN 'gram' THEN ri.quantity
                                WHEN 'grams' THEN ri.quantity
                                WHEN 'gr' THEN ri.quantity
                                WHEN '' THEN ri.quantity
                                -- For pieces/unknown units, skip (multiply by 0)
                                ELSE 0
                            END / 100
                        ) * COALESCE(ina.calories_kcal, 0)) / r.servings as energy_per_serving,
                        SUM((
                            CASE LOWER(TRIM(COALESCE(ri.unit, 'g')))
                                WHEN 'kg' THEN ri.quantity * 1000
                                WHEN 'dag' THEN ri.quantity * 10
                                WHEN 'dkg' THEN ri.quantity * 10
                                WHEN 'mg' THEN ri.quantity / 1000
                                WHEN 'l' THEN ri.quantity * 1000
                                WHEN 'dl' THEN ri.quantity * 100
                                WHEN 'ml' THEN ri.quantity * 1.0
                                WHEN 'g' THEN ri.quantity
                                WHEN 'gram' THEN ri.quantity
                                WHEN 'grams' THEN ri.quantity
                                WHEN 'gr' THEN ri.quantity
                                WHEN '' THEN ri.quantity
                                ELSE 0
                            END / 100
                        ) * COALESCE(ina.protein_g, 0)) / r.servings as protein_per_serving,
                        SUM((
                            CASE LOWER(TRIM(COALESCE(ri.unit, 'g')))
                                WHEN 'kg' THEN ri.quantity * 1000
                                WHEN 'dag' THEN ri.quantity * 10
                                WHEN 'dkg' THEN ri.quantity * 10
                                WHEN 'mg' THEN ri.quantity / 1000
                                WHEN 'l' THEN ri.quantity * 1000
                                WHEN 'dl' THEN ri.quantity * 100
                                WHEN 'ml' THEN ri.quantity * 1.0
                                WHEN 'g' THEN ri.quantity
                                WHEN 'gram' THEN ri.quantity
                                WHEN 'grams' THEN ri.quantity
                                WHEN 'gr' THEN ri.quantity
                                WHEN '' THEN ri.quantity
                                ELSE 0
                            END / 100
                        ) * COALESCE(ina.carbs_g, 0)) / r.servings as carbs_per_serving,
                        SUM((
                            CASE LOWER(TRIM(COALESCE(ri.unit, 'g')))
                                WHEN 'kg' THEN ri.quantity * 1000
                                WHEN 'dag' THEN ri.quantity * 10
                                WHEN 'dkg' THEN ri.quantity * 10
                                WHEN 'mg' THEN ri.quantity / 1000
                                WHEN 'l' THEN ri.quantity * 1000
                                WHEN 'dl' THEN ri.quantity * 100
                                WHEN 'ml' THEN ri.quantity * 1.0
                                WHEN 'g' THEN ri.quantity
                                WHEN 'gram' THEN ri.quantity
                                WHEN 'grams' THEN ri.quantity
                                WHEN 'gr' THEN ri.quantity
                                WHEN '' THEN ri.quantity
                                ELSE 0
                            END / 100
                        ) * COALESCE(ina.fat_g, 0)) / r.servings as fat_per_serving
                    FROM recipe r
                    JOIN recipe_ingredient ri ON r.id = ri.recipe_id
                    JOIN ingredient_nutrition ina ON ri.ingredient_id = ina.ingredient_id
                    GROUP BY r.id, r.servings
                ) recipe_nutrition ON r.id = recipe_nutrition.recipe_id

                WHERE m.menu_date BETWEEN :start_date AND :end_date
                  AND c.organization_id = :org_id

                GROUP BY m.id, m.menu_date, mp.name, mp.id, mo.name, c.name
                ORDER BY m.menu_date ASC, mp.id ASC";

        $menus = parent::query($sql, [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'org_id' => $organizationId
        ]);

        // Group by date
        $menusByDate = [];
        foreach ($menus as $menu) {
            $date = $menu['date'];
            if (!isset($menusByDate[$date])) {
                $menusByDate[$date] = [];
            }
            $menusByDate[$date][] = $menu;
        }

        return $menusByDate;
    }

    /**
     * Get all menus for a month with food group information
     * This is the main query used for guideline validation
     *
     * IMPORTANT: Returns meals, not ingredients. One meal can have multiple food groups,
     * but it still counts as ONE occurrence of each group.
     *
     * @param int $year Year (e.g., 2025)
     * @param int $month Month (1-12)
     * @param string $organizationId Organization ID (hash string like '6d038898cf93eebe3749f2c36ab28f8f')
     * @return array Menus with date, meal_period, recipes, and food_groups
     */
    public static function getMonthMenusWithFoodGroups(int $year, int $month, string $organizationId): array {
        // Build date range
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate)); // Last day of month

        $sql = "SELECT
                    m.id as menu_id,
                    m.menu_date as date,
                    mp.name as meal_period,
                    mp.id as meal_period_id,
                    mo.name as menu_type,
                    c.name as cantina_name,

                    -- Get all recipes in this menu with their food groups
                    GROUP_CONCAT(DISTINCT r.id ORDER BY r.id) as recipe_ids,
                    GROUP_CONCAT(DISTINCT r.name ORDER BY r.id SEPARATOR '||') as recipe_names,
                    GROUP_CONCAT(DISTINCT fg.id ORDER BY fg.id) as food_group_ids,
                    GROUP_CONCAT(DISTINCT fg.slug ORDER BY fg.slug SEPARATOR ',') as food_group_slugs,
                    GROUP_CONCAT(DISTINCT fs.id ORDER BY fs.id) as food_subgroup_ids,
                    GROUP_CONCAT(DISTINCT fs.slug ORDER BY fs.slug SEPARATOR ',') as food_subgroup_slugs

                FROM menu m
                JOIN meal_period mp ON m.meal_period_id = mp.id
                JOIN menu_option mo ON m.menu_option_id = mo.id
                JOIN cantina c ON m.cantina_id = c.id
                LEFT JOIN menu_recipe mr ON m.id = mr.menu_id
                LEFT JOIN recipe r ON mr.recipe_id = r.id
                -- Get food groups via recipe_food_group pivot table
                LEFT JOIN recipe_food_group rfg ON r.id = rfg.recipe_id
                LEFT JOIN food_group fg ON rfg.food_group_id = fg.id
                -- Get food subgroups via recipe_food_subgroup pivot table
                LEFT JOIN recipe_food_subgroup rfsg ON r.id = rfsg.recipe_id
                LEFT JOIN food_subgroup fs ON rfsg.food_subgroup_id = fs.id

                WHERE m.menu_date BETWEEN :start_date AND :end_date
                  AND c.organization_id = :org_id

                GROUP BY m.id, m.menu_date, mp.name, mp.id, mo.name, c.name
                ORDER BY m.menu_date ASC, mp.id ASC";

        try {
            return parent::query($sql, [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'org_id' => $organizationId
            ]);
        } catch (Exception $e) {
            error_log("Error in getMonthMenusWithFoodGroups: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get menus for a custom date range with food group information
     * More flexible version that works for any date range (week, month, custom period)
     *
     * @param string $startDate Start date (YYYY-MM-DD)
     * @param string $endDate End date (YYYY-MM-DD)
     * @param string $organizationId Organization ID (hash string like '6d038898cf93eebe3749f2c36ab28f8f')
     * @return array Menus with date, meal_period, recipes, and food_groups
     */
    public static function getMenusWithFoodGroups(string $startDate, string $endDate, string $organizationId): array {
        $sql = "SELECT
                    m.id as menu_id,
                    m.menu_date as date,
                    mp.name as meal_period,
                    mp.id as meal_period_id,
                    mo.name as menu_type,
                    c.name as cantina_name,

                    -- Get all recipes in this menu with their food groups
                    GROUP_CONCAT(DISTINCT r.id ORDER BY r.id) as recipe_ids,
                    GROUP_CONCAT(DISTINCT r.name ORDER BY r.id SEPARATOR '||') as recipe_names,
                    GROUP_CONCAT(DISTINCT fg.id ORDER BY fg.id) as food_group_ids,
                    GROUP_CONCAT(DISTINCT fg.slug ORDER BY fg.slug SEPARATOR ',') as food_group_slugs,
                    GROUP_CONCAT(DISTINCT fs.id ORDER BY fs.id) as food_subgroup_ids,
                    GROUP_CONCAT(DISTINCT fs.slug ORDER BY fs.slug SEPARATOR ',') as food_subgroup_slugs

                FROM menu m
                JOIN meal_period mp ON m.meal_period_id = mp.id
                JOIN menu_option mo ON m.menu_option_id = mo.id
                JOIN cantina c ON m.cantina_id = c.id
                LEFT JOIN menu_recipe mr ON m.id = mr.menu_id
                LEFT JOIN recipe r ON mr.recipe_id = r.id
                -- Get food groups via recipe_food_group pivot table
                LEFT JOIN recipe_food_group rfg ON r.id = rfg.recipe_id
                LEFT JOIN food_group fg ON rfg.food_group_id = fg.id
                -- Get food subgroups via recipe_food_subgroup pivot table
                LEFT JOIN recipe_food_subgroup rfsg ON r.id = rfsg.recipe_id
                LEFT JOIN food_subgroup fs ON rfsg.food_subgroup_id = fs.id

                WHERE m.menu_date BETWEEN :start_date AND :end_date
                  AND c.organization_id = :org_id

                GROUP BY m.id, m.menu_date, mp.name, mp.id, mo.name, c.name
                ORDER BY m.menu_date ASC, mp.id ASC";

        try {
            return parent::query($sql, [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'org_id' => $organizationId
            ]);
        } catch (Exception $e) {
            error_log("Error in getMenusWithFoodGroups: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Count how many times a food group appears in meals (NOT ingredients)
     *
     * @param array $meals Array of menu data from getMonthMenusWithFoodGroups()
     * @param string $groupSlug Food group slug (e.g., 'zelenjava')
     * @return int Number of meals containing this food group
     */
    public static function countFoodGroupOccurrences(array $meals, string $groupSlug): int {
        $count = 0;

        foreach ($meals as $meal) {
            // Check if this meal contains the food group
            $foodGroupSlugs = isset($meal['food_group_slugs']) ? explode(',', $meal['food_group_slugs']) : [];

            if (in_array($groupSlug, $foodGroupSlugs)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Count how many times a food subgroup appears in meals
     *
     * @param array $meals Array of menu data from getMonthMenusWithFoodGroups()
     * @param string $subgroupSlug Food subgroup slug (e.g., 'belo_meso')
     * @return int Number of meals containing this food subgroup
     */
    public static function countFoodSubgroupOccurrences(array $meals, string $subgroupSlug): int {
        $count = 0;

        foreach ($meals as $meal) {
            // Check if this meal contains the food subgroup
            $foodSubgroupSlugs = isset($meal['food_subgroup_slugs']) ? explode(',', $meal['food_subgroup_slugs']) : [];

            if (in_array($subgroupSlug, $foodSubgroupSlugs)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Get food group by slug
     *
     * @param string $slug Food group slug
     * @return array|null Food group data or null if not found
     */
    public static function getFoodGroupBySlug(string $slug): ?array {
        $sql = "SELECT * FROM food_group WHERE slug = :slug LIMIT 1";

        try {
            $results = parent::query($sql, ['slug' => $slug]);
            return $results[0] ?? null;
        } catch (Exception $e) {
            error_log("Error in getFoodGroupBySlug: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get food subgroup by slug
     *
     * @param string $slug Food subgroup slug
     * @return array|null Food subgroup data or null if not found
     */
    public static function getFoodSubgroupBySlug(string $slug): ?array {
        $sql = "SELECT fs.*, fg.name as group_name
                FROM food_subgroup fs
                JOIN food_group fg ON fs.group_id = fg.id
                WHERE fs.slug = :slug
                LIMIT 1";

        try {
            $results = parent::query($sql, ['slug' => $slug]);
            return $results[0] ?? null;
        } catch (Exception $e) {
            error_log("Error in getFoodSubgroupBySlug: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get daily energy totals for a specific date range grouped by date and meal period
     *
     * Calculates the total energy (kcal) for each day by summing up all recipes in all menus.
     * This is used for per-day energy validation according to guidelines.
     *
     * @param string $startDate Start date (YYYY-MM-DD)
     * @param string $endDate End date (YYYY-MM-DD)
     * @param string $organizationId Organization ID (hash string)
     * @return array Array of days with energy totals per meal period
     *
     * Returns structure:
     * [
     *   '2026-01-08' => [
     *     'date' => '2026-01-08',
     *     'meals' => [
     *       'Zajtrk' => ['energy_kcal' => 300.5, 'meal_period_id' => 1],
     *       'Kosilo' => ['energy_kcal' => 650.0, 'meal_period_id' => 3]
     *     ],
     *     'total_energy' => 950.5
     *   ]
     * ]
     */
    public static function getDailyEnergyTotals(string $startDate, string $endDate, string $organizationId): array {
        $sql = "SELECT
                    m.menu_date as date,
                    mp.name as meal_period,
                    mp.id as meal_period_id,
                    m.id as menu_id,

                    -- Calculate total energy for this meal by summing per-serving energy of all recipes
                    SUM(recipe_energy.energy_per_serving) as meal_energy_kcal

                FROM menu m
                JOIN meal_period mp ON m.meal_period_id = mp.id
                JOIN cantina c ON m.cantina_id = c.id
                JOIN menu_recipe mr ON m.id = mr.menu_id
                JOIN (
                    -- Subquery: Calculate energy per serving for each recipe
                    -- Convert all quantities to grams before calculation
                    SELECT
                        r.id as recipe_id,
                        SUM((
                            -- Convert quantity to grams based on unit
                            CASE LOWER(TRIM(COALESCE(ri.unit, 'g')))
                                WHEN 'kg' THEN ri.quantity * 1000
                                WHEN 'dag' THEN ri.quantity * 10
                                WHEN 'dkg' THEN ri.quantity * 10
                                WHEN 'mg' THEN ri.quantity / 1000
                                WHEN 'l' THEN ri.quantity * 1000
                                WHEN 'dl' THEN ri.quantity * 100
                                WHEN 'ml' THEN ri.quantity * 1.0
                                WHEN 'g' THEN ri.quantity
                                WHEN 'gram' THEN ri.quantity
                                WHEN 'grams' THEN ri.quantity
                                WHEN 'gr' THEN ri.quantity
                                WHEN '' THEN ri.quantity
                                -- For pieces/unknown units, skip (multiply by 0)
                                ELSE 0
                            END / 100
                        ) * inu.calories_kcal) / r.servings as energy_per_serving
                    FROM recipe r
                    JOIN recipe_ingredient ri ON r.id = ri.recipe_id
                    JOIN ingredient i ON ri.ingredient_id = i.id
                    JOIN ingredient_nutrition inu ON i.id = inu.ingredient_id
                    GROUP BY r.id, r.servings
                ) recipe_energy ON mr.recipe_id = recipe_energy.recipe_id

                WHERE m.menu_date BETWEEN :start_date AND :end_date
                  AND c.organization_id = :org_id

                GROUP BY m.menu_date, m.id, mp.name, mp.id
                ORDER BY m.menu_date ASC, mp.id ASC";

        try {
            $results = parent::query($sql, [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'org_id' => $organizationId
            ]);

            // Group by date and meal period
            $dailyData = [];

            foreach ($results as $row) {
                $date = $row['date'];
                $mealPeriod = $row['meal_period'];
                $energy = (float)$row['meal_energy_kcal'];

                // Initialize date entry if not exists
                if (!isset($dailyData[$date])) {
                    $dailyData[$date] = [
                        'date' => $date,
                        'meals' => [],
                        'total_energy' => 0
                    ];
                }

                // Sum energy for this meal period (a day can have multiple menus of same meal type)
                if (!isset($dailyData[$date]['meals'][$mealPeriod])) {
                    $dailyData[$date]['meals'][$mealPeriod] = [
                        'energy_kcal' => 0,
                        'meal_period_id' => (int)$row['meal_period_id']
                    ];
                }

                $dailyData[$date]['meals'][$mealPeriod]['energy_kcal'] += $energy;
                $dailyData[$date]['total_energy'] += $energy;
            }

            return $dailyData;

        } catch (Exception $e) {
            error_log("Error in getDailyEnergyTotals: " . $e->getMessage());
            return [];
        }
    }
}
