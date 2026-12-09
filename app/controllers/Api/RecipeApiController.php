<?php

namespace App\Controllers\Api;

use App\Models\ErecipesModel;
use App\Helpers\Session;
use Exception;

class RecipeApiController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    /**
     * Get allergens for a specific recipe
     * GET /api/recipe/{id}/allergens
     */
    public function getAllergens($recipeId = null): void {
        header("Content-Type: application/json");

        // Extract recipe ID from URL path if not provided
        if ($recipeId === null) {
            $uri = $_SERVER['REQUEST_URI'];
            if (preg_match('#/api/recipe/(\d+)/allergens#', $uri, $matches)) {
                $recipeId = (int)$matches[1];
            }
        }

        if (!$recipeId || !is_numeric($recipeId)) {
            http_response_code(400);
            echo json_encode([
                "error" => "Invalid recipe ID",
                "allergens" => []
            ]);
            return;
        }

        try {
            $allergens = ErecipesModel::getAllergensForRecipe((int)$recipeId);

            error_log("[RecipeAPI] Recipe {$recipeId} - Fetched " . count($allergens) . " allergens");
            error_log("[RecipeAPI] Recipe {$recipeId} - Allergens data: " . json_encode($allergens));

            echo json_encode([
                "success" => true,
                "recipe_id" => (int)$recipeId,
                "allergens" => $allergens
            ]);
        } catch (Exception $e) {
            error_log("Error fetching allergens for recipe {$recipeId}: " . $e->getMessage());

            http_response_code(500);
            echo json_encode([
                "success" => false,
                "error" => "Failed to fetch allergens",
                "allergens" => []
            ]);
        }
    }

    /**
     * Get nutrition data for a specific recipe
     * GET /api/recipes/{id}/nutrition
     *
     * Returns total nutrition values for one serving of the recipe
     */
    public function getNutrition($recipeId = null): void {
        header("Content-Type: application/json");

        // Extract recipe ID from URL path if not provided
        if ($recipeId === null) {
            $uri = $_SERVER['REQUEST_URI'];
            if (preg_match('#/api/recipes/(\d+)/nutrition#', $uri, $matches)) {
                $recipeId = (int)$matches[1];
            }
        }

        if (!$recipeId || !is_numeric($recipeId)) {
            http_response_code(400);
            echo json_encode([
                "error" => "Invalid recipe ID"
            ]);
            return;
        }

        try {
            // Get recipe nutrition using the model
            $nutrition = ErecipesModel::calculateRecipeNutrition((int)$recipeId);

            if (!$nutrition) {
                http_response_code(404);
                echo json_encode([
                    "error" => "Recipe not found or has no ingredients"
                ]);
                return;
            }

            error_log("[RecipeAPI] Recipe {$recipeId} - Nutrition: " . json_encode($nutrition));

            echo json_encode([
                "success" => true,
                "recipe_id" => (int)$recipeId,
                "energy_kcal" => $nutrition['energy_kcal'] ?? 0,
                "energy_kj" => $nutrition['energy_kj'] ?? 0,
                "protein" => $nutrition['protein'] ?? 0,
                "carbs" => $nutrition['carbs'] ?? 0,
                "fat" => $nutrition['fat'] ?? 0,
                "fiber" => $nutrition['fiber'] ?? 0,
                "sugar" => $nutrition['sugar'] ?? 0,
                "salt" => $nutrition['salt'] ?? 0
            ]);
        } catch (Exception $e) {
            error_log("Error fetching nutrition for recipe {$recipeId}: " . $e->getMessage());

            http_response_code(500);
            echo json_encode([
                "success" => false,
                "error" => "Failed to fetch nutrition data"
            ]);
        }
    }
}
