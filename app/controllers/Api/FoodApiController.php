<?php

namespace App\Controllers\Api;

use App\Database\Repositories\FoodDB;
use App\Helpers\Session;
use Exception;

class FoodApiController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function getFoodSuggestions(): void {
        header("Content-Type: application/json");

        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data["category"]) || !isset($data["query"])) {
            echo json_encode(["error" => "Missing parameters"]);
            return;
        }

        $categoryId = (int)$data["category"];
        $query = strtolower($data["query"]);

        $foods = FoodDB::getFoodByCategory($categoryId);

        $suggestions = array_filter($foods, function($food) use ($query) {
            return str_contains(strtolower($food["name"]), $query);
        });

        echo json_encode(array_values($suggestions));
    }

    public function addNewFood(): void {
        header("Content-Type: application/json");

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            echo json_encode(["error" => "Invalid request method"]);
            return;
        }

        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data["name"]) || !isset($data["categoryId"])) {
            echo json_encode(["error" => "Missing parameters"]);
            return;
        }

        $name = trim($data["name"]);
        $categoryId = (int)$data["categoryId"];

        if (empty($name) || $categoryId < 1) {
            echo json_encode(["error" => "Invalid parameters"]);
            return;
        }

        $result = FoodDB::addNewFood($name, $categoryId);

        if ($result) {
            echo json_encode(["success" => true, "id" => $result]);
        } else {
            echo json_encode(["error" => "Failed to add new food"]);
        }
    }
    public function getLastUsedFoods(): void {
        header("Content-Type: application/json");

        try {
            $data = json_decode(file_get_contents("php://input"), true);

            if (!isset($data["category"])) {
                echo json_encode(["error" => "Missing category parameter"]);
                return;
            }

            $categoryId = (int)$data["category"];
            $foods = FoodDB::getLastUsedFoods($categoryId);

            error_log("Last used foods for category $categoryId: " . json_encode($foods));
            echo json_encode($foods);
        } catch (Exception $e) {
            error_log("Error in getLastUsedFoods: " . $e->getMessage());
            echo json_encode(["error" => "Internal server error"]);
        }
    }

    public function getSavedRecipesSuggestions(): void {
        header("Content-Type: application/json");

        try {
            // Check if user is logged in
            if (!isset($_SESSION['user'])) {
                echo json_encode(["error" => "User not logged in"]);
                return;
            }

            $userId = (int)$_SESSION['user'];
            $data = json_decode(file_get_contents("php://input"), true);
            $query = strtolower($data["query"] ?? "");

            // Get saved recipes for the user
            $savedRecipes = \App\Models\ErecipesModel::getSavedRecipes($userId);

            // Get additional data for recipes (ingredients, steps, etc.)
            $recipeIds = array_column($savedRecipes, 'id');
            $stepsMap = \App\Models\ErecipesModel::getStepsGroupedByRecipe($recipeIds);
            $ingredientsMap = \App\Models\ErecipesModel::getIngredientsGroupedByRecipe($recipeIds);

            // Enrich recipes with additional data
            foreach ($savedRecipes as &$recipe) {
                $id = $recipe['id'];
                $recipe['steps'] = $stepsMap[$id] ?? [];
                $recipe['ingredients'] = $ingredientsMap[$id] ?? [];
                $recipe['portion'] = $recipe['servings'] ?? 0;
                $recipe['meal_type'] = $recipe['meal_type'] ?? 'Neznano';
                $recipe['dish_type'] = $recipe['dish_type'] ?? 'Neznano';
            }

            // Filter recipes based on search query
            if (!empty($query)) {
                $savedRecipes = array_filter($savedRecipes, function($recipe) use ($query) {
                    return str_contains(strtolower($recipe["name"]), $query) ||
                           str_contains(strtolower($recipe["meal_type"]), $query) ||
                           str_contains(strtolower($recipe["dish_type"]), $query);
                });
            }

            // Format recipes for menu suggestions (similar to food items)
            $suggestions = array_map(function($recipe) {
                return [
                    "name" => $recipe["name"],
                    "id" => $recipe["id"],
                    "meal_type" => $recipe["meal_type"],
                    "dish_type" => $recipe["dish_type"],
                    "preparation_time" => $recipe["preparation_time"],
                    "cooking_time" => $recipe["cooking_time"],
                    "servings" => $recipe["servings"],
                    "ingredients" => $recipe["ingredients"],
                    "steps" => $recipe["steps"]
                ];
            }, $savedRecipes);

            echo json_encode(array_values($suggestions));
        } catch (Exception $e) {
            error_log("Error in getSavedRecipesSuggestions: " . $e->getMessage());
            echo json_encode(["error" => "Internal server error"]);
        }
    }

    public function getSavedRecipesLastUsed(): void {
        header("Content-Type: application/json");

        try {
            // Check if user is logged in
            if (!isset($_SESSION['user'])) {
                echo json_encode(["error" => "User not logged in"]);
                return;
            }

            $userId = (int)$_SESSION['user'];

            // Get saved recipes for the user (limit to 4 for "last used" effect)
            $savedRecipes = \App\Models\ErecipesModel::getSavedRecipes($userId);

            // Get additional data for recipes
            $recipeIds = array_column($savedRecipes, 'id');
            $stepsMap = \App\Models\ErecipesModel::getStepsGroupedByRecipe($recipeIds);
            $ingredientsMap = \App\Models\ErecipesModel::getIngredientsGroupedByRecipe($recipeIds);

            // Enrich recipes with additional data and limit to 4
            $enrichedRecipes = [];
            foreach (array_slice($savedRecipes, 0, 4) as $recipe) {
                $id = $recipe['id'];
                $recipe['steps'] = $stepsMap[$id] ?? [];
                $recipe['ingredients'] = $ingredientsMap[$id] ?? [];
                $recipe['portion'] = $recipe['servings'] ?? 0;
                $recipe['meal_type'] = $recipe['meal_type'] ?? 'Neznano';
                $recipe['dish_type'] = $recipe['dish_type'] ?? 'Neznano';
                $enrichedRecipes[] = $recipe;
            }

            // Format recipes for menu suggestions
            $suggestions = array_map(function($recipe) {
                return [
                    "name" => $recipe["name"],
                    "id" => $recipe["id"],
                    "meal_type" => $recipe["meal_type"],
                    "dish_type" => $recipe["dish_type"],
                    "preparation_time" => $recipe["preparation_time"],
                    "cooking_time" => $recipe["cooking_time"],
                    "servings" => $recipe["servings"],
                    "ingredients" => $recipe["ingredients"],
                    "steps" => $recipe["steps"]
                ];
            }, $enrichedRecipes);

            echo json_encode($suggestions);
        } catch (Exception $e) {
            error_log("Error in getSavedRecipesLastUsed: " . $e->getMessage());
            echo json_encode(["error" => "Internal server error"]);
        }
    }
}