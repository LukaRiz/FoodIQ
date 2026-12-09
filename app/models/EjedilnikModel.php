<?php

namespace App\Models;

use App\Database\Repositories\CantinasDB;
use App\Database\Repositories\EjedilnikDB;
use App\Database\Repositories\ErecipesDB;
use App\Database\Repositories\FoodDB;
use App\Models\Abstracts\AbstractDB;
use App\Models\ErecipesModel;
use Exception;
use RuntimeException;

class EjedilnikModel extends AbstractDB {

    public static function getMenuData(array $calendarData, string $viewType): array {
        // Placeholder - for now return empty structure
        // Later this will fetch actual menu data from database
        $menuData = [];

        if ($viewType === 'month') {
            // Handle month view - calendarData is array of weeks
            foreach ($calendarData as $week) {
                foreach ($week as $day) {
                    $menuData[$day['date']] = [
                        'malica' => null,
                        'kosilo' => null,
                        'popoldanska_malica' => null
                    ];
                }
            }
        } else {
            // Handle week view - calendarData is array of days
            foreach ($calendarData as $day) {
                $menuData[$day['date']] = [
                    'malica' => null,
                    'kosilo' => null,
                    'popoldanska_malica' => null
                ];
            }
        }

        return $menuData;
    }

    public static function modify(string $sql, array $params = []): bool {
        if (preg_match("/^\s*INSERT\s+/i", $sql)) {
            return parent::insertWithoutId($sql, $params);
        } elseif (preg_match("/^\s*(UPDATE|DELETE)\s+/i", $sql)) {
            return parent::updateOrDelete($sql, $params);
        } else {
            $result = parent::query($sql, $params);
            return !empty($result);
        }
    }

    public static function getFormData($userId): array {
        $allRecipes = ErecipesDB::getLatestRecipes(1000);
        $categorized = self::categorizeRecipes($allRecipes);

        return [
            "menu_options" => FoodDB::getMenuOptions(),
            "meal_periods" => FoodDB::getMealPeriods(),
            "glavne_jedi" => $categorized["2"],
            "priloge" => $categorized["3"],
            "solata" => $categorized["4"],
            "sladica" => $categorized["5"],
            "predjedi" => $categorized["1"],
            "cantinas" => CantinasDB::getAllCantinasWithUserOrgSelected($userId)
        ];
    }

    public static function getRecipePayloadForModal(int $id): ?array {
        $base = EjedilnikDB::getRecipeBasic($id);
        if (!$base) return null;

        $ingredients = ErecipesModel::getIngredientsGroupedByRecipe([$id])[$id] ?? [];
        $steps = self::getRecipeSteps($id);
        $servings = isset($base['servings']) ? (int)$base['servings'] : 1;

        return [
            'id'         => (int)$base['id'],
            'name'       => (string)($base['name'] ?? ''),
            'category'  => $base['category'] ?? null,
            'portion'    => $servings,
            'prep'       => (int)($base['preparation_time'] ?? 0),
            'cook'       => (int)($base['cooking_time'] ?? 0),
            'author'     => $base['author_username'] ?? $base['author'] ?? null,
            'org'        => $base['author_org'] ?? null,
            'ingredients' => $ingredients,
            'steps'      => $steps,
            'nutrition'  => self::getRecipeNutrition($id, $servings)
        ];
    }

    public static function getCantinas(): array {
        return CantinasDB::getAllCantinas('1'); // zamenjaj '1' z realnim ID-jem organizacije iz baze
    }

    public static function getMealTypesFromDb(): array {
        // Get actual meal types from database (malica, kosilo, popoldanska_malica)
        return FoodDB::getMealPeriods();
    }

    public static function categorizeRecipes(array $allRecipes): array {
        $categories = [ "1" => [], "2" => [], "3" => [], "4" => [], "5" => [] ];

        foreach ($allRecipes as $recipe) {
            $categories[$recipe["category_id"]][] = [
                "id" => $recipe["id"],
                "name" => $recipe["name"]
            ];
        }

        return $categories;
    }

    public static function getRecipesByMealType(string $mealType): array {
        // Get recipes filtered by meal type (malica, kosilo, popoldanska_malica)
        $allRecipes = ErecipesDB::getLatestRecipes(1000);
        $filteredRecipes = [];

        foreach ($allRecipes as $recipe) {
            $recipeMealType = strtolower(trim($recipe['meal_type']));
            if ($recipeMealType === $mealType) {
                $filteredRecipes[] = [
                    'id' => $recipe['id'],
                    'name' => $recipe['name'],
                    'dish_type' => $recipe['dish_type']
                ];
            }
        }

        return $filteredRecipes;
    }

    /**
     * Calculate nutritional information for a complete menu
     * @param array $menuData Array containing recipe IDs for each course
     * @return array Nutritional values with proper units
     */
    public static function getMenuNutritionalInfo(array $menuData): array {
        $totalNutrition = [
            'energy_kcal' => 0.0,
            'protein' => 0.0,
            'carbs' => 0.0,
            'fat' => 0.0,
            'fiber' => 0.0,
            'sugar' => 0.0,
            'salt' => 0.0
        ];

        // Course fields in menu
        $courses = ['glavna_jed', 'priloga', 'solata', 'predjed', 'sladica'];

        foreach ($courses as $course) {
            $recipeId = $menuData[$course] ?? null;
            if ($recipeId && is_numeric($recipeId)) {
                $recipeNutrition = self::getRecipeNutrition((int)$recipeId);

                foreach ($totalNutrition as $key => $value) {
                    $totalNutrition[$key] += $recipeNutrition[$key] ?? 0.0;
                }
            }
        }

        // Format for display (matching erecipes format)
        return [
            'energija' => [
                'vrednost' => round($totalNutrition['energy_kcal']),
                'enota' => 'kcal',
                'kj' => round($totalNutrition['energy_kcal'] * 4.184)
            ],
            'beljakovine' => ['vrednost' => round($totalNutrition['protein'], 1), 'enota' => 'g'],
            'ogljikovi_hidrati' => ['vrednost' => round($totalNutrition['carbs'], 1), 'enota' => 'g'],
            'od_tega_sladkorji' => ['vrednost' => round($totalNutrition['sugar'], 1), 'enota' => 'g'],
            'mascobe' => ['vrednost' => round($totalNutrition['fat'], 1), 'enota' => 'g'],
            'vlaknine' => ['vrednost' => round($totalNutrition['fiber'], 1), 'enota' => 'g'],
            'sol' => ['vrednost' => round($totalNutrition['salt'] * 1000, 1), 'enota' => 'mg']
        ];
    }

    /**
     * Legacy method for backwards compatibility - returns default values
     */
    public static function getNutritionalInfo(): array {
        return self::getMenuNutritionalInfo([]);
    }
    /** Convert a (quantity, unit) pair into grams. Best-effort; unknown units return null. */
    private static function unitToGrams(?float $qty, ?string $unit): ?float {
        if ($qty === null) return null;
        $u = strtolower(trim((string)$unit));

        // Common synonyms
        if (in_array($u, ['g', 'gram', 'grams', 'gr'])) return $qty;
        if ($u === 'kg')  return $qty * 1000;
        if (in_array($u, ['mg'])) return $qty / 1000.0;
        if (in_array($u, ['dag', 'dkg'])) return $qty * 10;

        // Liquids – assume density ~1 g/ml if you don't store densities
        if (in_array($u, ['ml'])) return $qty * 1.0;
        if ($u === 'l')           return $qty * 1000.0;
        if (in_array($u, ['dl'])) return $qty * 100.0;

        // Pieces etc. (no default weight known) → ignore in per-100g calc
        if (in_array($u, ['kos', 'pcs', 'piece', 'kosov', 'kosovi'])) return null;

        // Empty / unknown unit: treat as grams if numeric
        if ($u === '' || $u === null) return $qty;

        return null;
    }

    public static function getRecipeNutrition(int $recipeId, int $servings = 1): array {
        $rows = EjedilnikDB::getRecipeNutrition($recipeId);

        $sum = [
            'energy_kcal' => 0.0,
            'protein'     => 0.0,
            'carbs'       => 0.0,
            'fat'         => 0.0,
            'fiber'       => 0.0, // not available in your schema → 0
            'sugar'       => 0.0,
            'salt'        => 0.0, // not available in your schema → 0
        ];

        // Calculate total nutrition for entire recipe
        foreach ($rows as $r) {
            $q   = isset($r['quantity']) ? (float)$r['quantity'] : null;
            $u   = $r['unit'] ?? null;
            $g   = self::unitToGrams($q, $u);
            if ($g === null || $g <= 0) continue;

            $scale = $g / 100.0;
            $sum['energy_kcal'] += ((float)$r['kcal_100'])    * $scale;
            $sum['protein']     += ((float)$r['protein_100']) * $scale;
            $sum['carbs']       += ((float)$r['carbs_100'])   * $scale;
            $sum['sugar']       += ((float)$r['sugar_100'])   * $scale;
            $sum['fat']         += ((float)$r['fat_100'])     * $scale;
        }

        // Divide by servings to get per-serving nutrition
        if ($servings > 0) {
            foreach ($sum as $k => $v) {
                // Round energy_kcal to whole number, others to 1 decimal
                $decimals = ($k === 'energy_kcal') ? 0 : 1;
                $sum[$k] = round($v / $servings, $decimals);
            }
        } else {
            foreach ($sum as $k => $v) $sum[$k] = 0.0;
        }

        return $sum;
    }

    public static function getWeekMenuData(array $weekDays): array {
        // Deprecated - use getMenuData instead
        return self::getMenuData($weekDays, 'week');
    }

    public static function saveMenuForDay(string $date, string $mealType, array $menuData): bool {
        // Placeholder for saving menu data
        // Later this will save to database
        return true;
    }

    public static function getMealPeriods(): array {
        return [
            'malica' => 'Malica',
            'kosilo' => 'Kosilo',
            'popoldanska_malica' => 'Popoldanska malica'
        ];
    }

    // Legacy methods for backward compatibility
    public static function getDelilnice(): array {
        return [
            ['id' => 1, 'name' => 'OŠ Matija Čopa'],
            ['id' => 2, 'name' => 'OŠ Janka Modra'],
            ['id' => 3, 'name' => 'OŠ Prežihov Voranc'],
            ['id' => 4, 'name' => 'OŠ France Prešeren']
        ];
    }

    public static function getGlavneJedi(): array {
        return self::getRecipesByCategory('glavna_jed');
    }

    public static function getPriloge(): array {
        return self::getRecipesByCategory('priloga');
    }

    public static function getSolata(): array {
        return self::getRecipesByCategory('solata');
    }

    public static function getPredjedi(): array {
        return self::getRecipesByCategory('predjed');
    }

    public static function saveMenu(array $data): int {
        return FoodDB::insertMenu($data);
    }

    public static function updateMenu(array $data): bool {
        try {
            $menuId = $data['menu_id'] ?? null;
            if (!$menuId) {
                return false;
            }

            self::getConnection()->beginTransaction();

            // First, delete existing menu_recipe entries for this menu
            $deleteSql = "DELETE FROM menu_recipe WHERE menu_id = :menu_id";
            parent::updateOrDelete($deleteSql, ['menu_id' => $menuId]);

            // Insert new menu_recipe entries
            $insertSql = "INSERT INTO menu_recipe (recipe_id, menu_id, cooked_portions, unserved_portions)
                         VALUES (:recipe_id, :menu_id, :cooked, :unserved)";

            $menuRecipeData = [
                "menu_id"   => $menuId,
                "cooked"    => 0,
                "unserved"  => 0
            ];

            foreach (["glavna_jed", "priloga", "solata", "predjed", "sladica"] as $key) {
                if (!empty($data[$key])) {
                    $menuRecipeData["recipe_id"] = (int)$data[$key];
                    $ok = parent::insertWithoutId($insertSql, $menuRecipeData);
                    if (!$ok) {
                        self::getConnection()->rollBack();
                        error_log("Error updating menu. Failed to insert recipe_id {$data[$key]} for menu_id {$menuId}");
                        return false;
                    }
                }
            }

            foreach ((array)($data['snack_recipes'] ?? []) as $recipeId) {
                if (!empty($recipeId)) {
                    $menuRecipeData["recipe_id"] = (int)$recipeId;
                    $ok = parent::insertWithoutId($insertSql, $menuRecipeData);
                    if (!$ok) {
                        self::getConnection()->rollBack();
                        error_log("Error updating menu. Failed to insert snack recipe_id {$recipeId} for menu_id {$menuId}");
                        return false;
                    }
                }
            }

            // Update menu table if needed (date, menu_option, meal_period, cantina)
            $updateMenuSql = "UPDATE menu
                             SET menu_date = :menu_date,
                                 menu_option_id = :menu_option,
                                 meal_period_id = :meal_period,
                                 cantina_id = :cantina_id
                             WHERE id = :menu_id";

            $updateParams = [
                'menu_id' => $menuId,
                'menu_date' => $data['date'],
                'menu_option' => $data['menu_option'],
                'meal_period' => $data['meal_period'],
                'cantina_id' => $data['cantina_id']
            ];

            parent::updateOrDelete($updateMenuSql, $updateParams);

            self::getConnection()->commit();
            return true;
        } catch (Exception $e) {
            if (self::getConnection()->inTransaction()) {
                self::getConnection()->rollBack();
            }
            error_log("Error in updateMenu: " . $e->getMessage());
            return false;
        }
    }

    public static function deleteMenu(int $menuId, string $date, string $mealType, string $cantinaId): bool {
        try {
            self::getConnection()->beginTransaction();

            // Delete from presence table first (foreign key constraint)
            $deleteSql = "DELETE FROM presence WHERE menu_id = :menu_id";
            parent::updateOrDelete($deleteSql, ['menu_id' => $menuId]);

            // Delete from menu_recipe table
            $deleteSql = "DELETE FROM menu_recipe WHERE menu_id = :menu_id";
            parent::updateOrDelete($deleteSql, ['menu_id' => $menuId]);

            // Delete from menu table
            $deleteSql = "DELETE FROM menu WHERE id = :menu_id";
            $result = parent::updateOrDelete($deleteSql, ['menu_id' => $menuId]);

            self::getConnection()->commit();
            return $result;
        } catch (Exception $e) {
            if (self::getConnection()->inTransaction()) {
                self::getConnection()->rollBack();
            }
            error_log("Error in deleteMenu: " . $e->getMessage());
            return false;
        }
    }

    public static function getMenusForRange(string $fromDate, string $toDate, string $orgId, ?int $cantinaId = null): array {
        $params = ["from" => $fromDate, "to" => $toDate, "oid" => $orgId];
        if ($cantinaId !== null) {
            $params["cid"] = $cantinaId;
        }
        $rows = EjedilnikDB::getMenusForRange($params);

        foreach ($rows as &$row) {
            $row["meal"] = strtolower(str_replace(" ", "_", $row["meal"]));
        }

        $out = [];
        foreach ($rows as $r) {
            $date = $r["date"];
            $meal = $r["meal"];
            $type = trim($r["menu_type"]);

            if (!isset($out[$date][$meal]["list"])) {
                $out[$date][$meal]["list"] = [];
                $out[$date][$meal]["typeCount"] = [];
            }

            if (!isset($out[$date][$meal]["typeCount"][$type])) {
                $out[$date][$meal]["typeCount"][$type] = 1;
            } else {
                $out[$date][$meal]["typeCount"][$type]++;
            }

            $typeLabel = $type . " " . $out[$date][$meal]["typeCount"][$type];
            $r["label"] = $typeLabel;

            $out[$date][$meal]["list"][] = $r;
        }

        return $out;
    }

    public static function getRecipeSteps(int $id): ?array {
        $map  = ErecipesModel::getStepsGroupedByRecipe([$id]) ?? [];
        $rows = $map[$id] ?? [];
        $out  = [];
        $i    = 0;
        foreach ($rows as $row) {
            if (is_array($row)) {
                $out[] = [
                    'step_number' => (int)($row['step_number'] ?? $row['number'] ?? ++$i),
                    'description' => $row['description'] ?? $row['text'] ?? '',
                ];
            } else {
                $out[] = ['step_number' => ++$i, 'description' => (string)$row];
            }
        }
        return $out;
    }

    /**
     * Copy menus from source locations to target locations
     *
     * @param array $sources Array of source menu data [{date, mealType, menuData}, ...]
     * @param array $targets Array of target locations [{date, mealType}, ...]
     * @param string $selectionType 'menu' | 'slot' | 'day'
     * @param string|null $orgId Organization ID for cantina lookup
     * @return int Number of menus successfully copied
     */
    public static function copyMenus(array $sources, array $targets, string $selectionType, ?string $orgId): array {
        $copied = 0;
        $alreadyExists = 0;
        $failed = 0;
        $processed = 0;

        try {
            // Group sources by meal type for easier matching
            $sourcesByMealType = [];
            foreach ($sources as $source) {
                $mealType = $source['mealType'] ?? null;
                if ($mealType) {
                    if (!isset($sourcesByMealType[$mealType])) {
                        $sourcesByMealType[$mealType] = [];
                    }
                    $sourcesByMealType[$mealType][] = $source;
                }
            }

            // Process each target
            foreach ($targets as $target) {
                $targetDate = $target['date'] ?? null;
                $targetMealType = $target['mealType'] ?? null;

                if (!$targetDate || !$targetMealType) {
                    error_log("[copyMenus] Skipping target - missing date or mealType");
                    continue;
                }

                // Find matching sources for this target
                $matchingSources = [];

                if (isset($sourcesByMealType[$targetMealType])) {
                    $matchingSources = $sourcesByMealType[$targetMealType];
                }

                // Copy each matching source to the target
                foreach ($matchingSources as $source) {
                    $menuData = $source['menuData'] ?? null;
                    $processed++;

                    if (!$menuData || !is_array($menuData)) {
                        error_log("[copyMenus] Skipping - no menuData or not an array");
                        $failed++;
                        continue;
                    }

                    // Get the cantina from source or find default for org
                    $cantinaId = $menuData['cantina'] ?? $menuData['cantina_id'] ?? null;
                    if (!$cantinaId && $orgId) {
                        $cantinas = CantinasDB::getAllCantinas($orgId);
                        if (!empty($cantinas)) {
                            $cantinaId = $cantinas[0]['id'];
                        }
                    }

                    if (!$cantinaId) {
                        error_log("[copyMenus] Skipping - no cantina found");
                        $failed++;
                        continue;
                    }

                    // Get meal period ID from slug
                    $mealPeriodId = self::getMealPeriodIdFromSlug($targetMealType);
                    if (!$mealPeriodId) {
                        error_log("[copyMenus] Skipping - could not get meal period ID for {$targetMealType}");
                        $failed++;
                        continue;
                    }

                    // Get menu option ID - try multiple sources
                    $menuOptionId = null;

                    // First try numeric ID from menuData
                    if (isset($menuData['menu_type']) && is_numeric($menuData['menu_type'])) {
                        $menuOptionId = (int)$menuData['menu_type'];
                    } elseif (isset($menuData['menu_option']) && is_numeric($menuData['menu_option'])) {
                        $menuOptionId = (int)$menuData['menu_option'];
                    } elseif (isset($menuData['menu_type']) && is_string($menuData['menu_type'])) {
                        // It's a name string, try to find the ID
                        $menuTypeName = trim($menuData['menu_type']);
                        $menuOption = EjedilnikDB::getMenuOptions(strtolower($menuTypeName));
                        $menuOptionId = $menuOption[0]['id'] ?? null;
                    }

                    // If still no valid ID, get the first menu option
                    if (!$menuOptionId) {
                        $allMenuOptions = FoodDB::getMenuOptions();
                        $menuOptionId = $allMenuOptions[0]['id'] ?? 1;
                    }

                    // Prepare menu data for insertion
                    $newMenuData = [
                        'date' => $targetDate,
                        'menu_option' => $menuOptionId,
                        'meal_period' => $mealPeriodId,
                        'cantina_id' => $cantinaId,
                        'glavna_jed' => $menuData['glavna_jed'] ?? null,
                        'priloga' => $menuData['priloga'] ?? null,
                        'solata' => $menuData['solata'] ?? null,
                        'predjed' => $menuData['predjed'] ?? null,
                        'sladica' => $menuData['sladica'] ?? null
                    ];

                    // Insert the new menu (FoodDB::insertMenu handles its own transaction)
                    $result = FoodDB::insertMenu($newMenuData);

                    if ($result === 1 || $result === '1') {
                        $copied++;
                    } elseif ($result === 2 || $result === '2') {
                        $alreadyExists++;
                        error_log("[copyMenus] Menu already exists at target, skipping");
                    } else {
                        $failed++;
                        error_log("[copyMenus] Failed to insert menu (result: " . var_export($result, true) . ")");
                    }
                }
            }

            return [
                'copied' => $copied,
                'already_exists' => $alreadyExists,
                'failed' => $failed,
                'processed' => $processed
            ];

        } catch (Exception $e) {
            error_log("[copyMenus] Exception: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get meal period ID from slug (malica, kosilo, popoldanska_malica)
     */
    private static function getMealPeriodIdFromSlug(string $slug): ?int {
        $mealPeriods = FoodDB::getMealPeriods();

        foreach ($mealPeriods as $period) {
            $name = $period['name'] ?? '';
            $normalizedName = strtolower(str_replace(' ', '_', $name));
            $normalizedName = strtr($normalizedName, ['č'=>'c','š'=>'s','ž'=>'z','ć'=>'c','đ'=>'dj']);

            if ($normalizedName === $slug || strtolower($name) === str_replace('_', ' ', $slug)) {
                return (int)$period['id'];
            }
        }

        return null;
    }
}
