<?php

namespace App\Models;

use App\Database\Repositories\ErecipesDB;
use App\Database\Repositories\FoodDB;
use App\Models\Abstracts\AbstractDB;

class ErecipesModel extends AbstractDB {
    public static function getMenuOptions(): array {
        return FoodDB::getMenuOptions();
    }

    public static function getMealPeriods(): array {
        return ErecipesDB::getMealPeriods();
    }

    public static function recipeMatchesMenuMealPeriod(array $recipe, int $selectedMealPeriodId): bool {
        $ids = $recipe['meal_period_ids'] ?? null;
        if (!is_array($ids) || $ids === []) {
            $legacy = (int)($recipe['meal_period_id'] ?? 0);
            $ids = $legacy > 0 ? [$legacy] : [];
        }

        return ErecipesDB::recipeMatchesMenuMealPeriod($ids, $selectedMealPeriodId);
    }

    public static function saveRecipe(array $data): int {
        return ErecipesDB::saveRecipe($data);
    }

    public static function getDishes(): array {
        return ErecipesDB::getDishes();
    }

    public static function getLatestRecipes(int $limit = 10, string $sortBy = 'newest', string $order = 'desc'): array {
        return ErecipesDB::getLatestRecipes($limit, $sortBy, $order);
    }

    public static function searchRecipes(string $search, int $limit, string $sortBy, string $order): array {
        return ErecipesDB::searchRecipes($search, $limit, $sortBy, $order);
    }

    public static function getRecipesByTimeRange(string $timeRange, int $limit = 10): array {
        return ErecipesDB::getRecipesByTimeRange($timeRange, $limit);
    }

    public static function getAllRecipeTypes(): array {
        return ErecipesDB::getAllRecipeTypes();
    }

    public static function getDistinctMealTypes(): array {
        return ErecipesDB::getDistinctMealTypes();
    }

    public static function getDistinctDishTypes(): array {
        return ErecipesDB::getDistinctDishTypes();
    }

    public static function getStepsGroupedByRecipe(array $recipeIds): array {
        $rows = ErecipesDB::getStepsForRecipes($recipeIds);
        $grouped = [];

        foreach ($rows as $row) {
            $grouped[$row['recipe_id']][] = $row['description'];
        }

        return $grouped;
    }

    public static function getIngredientsGroupedByRecipe(array $recipeIds): array {
        $rows = ErecipesDB::getIngredientsForRecipes($recipeIds);
        $grouped = [];

        foreach ($rows as $row) {
            $grouped[$row['recipe_id']][] = [
                'name' => $row['name'],
                'quantity' => $row['quantity'],
                'unit' => $row['unit']
            ];
        }

        return $grouped;
    }

    public static function getOwnedRecipes(int $userId, string $sortBy = 'newest', string $order = 'desc'): array {
        return ErecipesDB::getOwned($userId, $sortBy, $order);
    }

    public static function deleteRecipe(int $recipeId, int $userId): bool {
        return ErecipesDB::deleteRecipe($recipeId, $userId);
    }

    public static function getAllAllergens(): array {
        return ErecipesDB::getAllAllergens();
    }

    public static function getSavedRecipes(int $userId, string $sortBy = 'newest', string $order = 'desc'): array {
        return ErecipesDB::getSavedRecipes($userId, $sortBy, $order);
    }

    public static function getRecipeById(int $recipeId): array {
        return ErecipesDB::getRecipeById($recipeId);
    }

    public static function addLike($recipeId, $userId): void {
        ErecipesDB::addLike($recipeId, $userId);
    }

    public static function removeLike($recipeId, $userId): void {
        ErecipesDB::removeLike($recipeId, $userId);
    }

    public static function getAllIngredientsWithNutrition(): array {
        return ErecipesDB::getAllIngredientsWithNutrition();
    }

    public static function updateRecipe(int $recipeId, int $userId, array $fields): bool {
        return ErecipesDB::updateRecipe($recipeId, $userId, $fields);
    }


    public static function updateRecipeSteps(int $recipeId, int $userId, array $steps): bool {
        return ErecipesDB::updateRecipeSteps($recipeId, $userId, $steps);
    }

    public static function updateRecipeIngredients(int $recipeId, int $userId, array $ingredients): bool {
        return ErecipesDB::updateRecipeIngredients($recipeId, $userId, $ingredients);
    }

    public static function replaceRecipeFromWizard(
        int $recipeId,
        int $userId,
        array $data,
        array $allergenExceptions = []
    ): bool {
        return ErecipesDB::replaceRecipeFromWizard($recipeId, $userId, $data, $allergenExceptions);
    }

    public static function getCategories(): array {
        return ErecipesDB::getCategories();
    }

    public static function getAllergensFromIngredients(array $ingredients): array {
        if (empty($ingredients)) return [];

        $names = array_map(function($i) { return trim($i["name"] ?? ""); }, $ingredients);

        $names = array_filter($names, fn($n) => $n !== "");
        if (empty($names)) return [];

        return ErecipesDB::getAllergensByNames($names);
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
        return ErecipesDB::getAllergensForRecipe($recipeId);
    }

    public static function getRecipeDisplayTypeLabels(int $recipeId): array {
        return ErecipesDB::getRecipeDisplayTypeLabels($recipeId);
    }

    /**
     * @param array<int> $selectedAllergenIds
     */
    public static function syncRecipeAllergenOverrides(
        int $recipeId,
        int $userId,
        array $ingredients,
        array $selectedAllergenIds
    ): bool {
        $byIng = self::getAllergensFromIngredients($ingredients);
        $auto = [];
        foreach ($byIng as $list) {
            foreach ($list as $a) {
                $auto[] = (int)$a['id'];
            }
        }
        $auto = array_values(array_unique($auto));
        $selected = array_values(array_unique(array_map('intval', $selectedAllergenIds)));

        $exceptions = [
            'added' => array_values(array_diff($selected, $auto)),
            'removed' => array_values(array_diff($auto, $selected)),
        ];

        return ErecipesDB::replaceAllergenOverrides($recipeId, $userId, $exceptions);
    }
}
