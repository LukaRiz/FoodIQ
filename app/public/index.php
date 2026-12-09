<?php

require_once __DIR__ . "/../config/setup.php";

require_once __DIR__ . "/../../vendor/autoload.php";

use App\Helpers\ViewHelper;

$router = new Core\Router();

$router->add("home", "App\Controllers\HomeController");
$router->add("login", "App\Controllers\Auth\LoginController@login");
$router->add("logout", "App\Controllers\Auth\LoginController@logout");
$router->add("register", "App\Controllers\Auth\RegisterController");
$router->add("activate", "App\Controllers\Auth\ActivationController");
$router->add("kitchen", "App\Controllers\Food\InsertController@kitchen");
$router->add("menu", "App\Controllers\Food\InsertController@menu");
$router->add("history", "App\Controllers\HistoryController");
$router->add("users", "App\Controllers\UsersController");
$router->add("dashboard", "App\Controllers\DashboardController");
$router->add("profile(/.*)?", "App\Controllers\ProfileController");
$router->add("activate-user(/.*)", "App\Controllers\ProfileController@activate");
$router->add("delete-user(/.*)", "App\Controllers\ProfileController@delete");
$router->add("deactivate-user(/.*)", "App\Controllers\ProfileController@deactivate");
$router->add("analysis", "App\Controllers\AnalysisController");
$router->add("statistika-porabe", "App\Controllers\AnalyticsPagesController@statistics");
$router->add("predictabite", "App\Controllers\AnalyticsPagesController@predictabite");
$router->add("served-food-detail", "App\Controllers\ServedFoodDetailController");
$router->add("wasted-food-detail", "App\Controllers\WastedFoodDetailController");
$router->add("average-waste-detail", "App\Controllers\AverageWasteDetailController");
$router->add("cantinas", "App\Controllers\CantinasController");
$router->add("scale", "App\Controllers\Scale\ScaleController");
$router->add("spajza/print", "App\Controllers\SpajzaController@printOrderPlan");
$router->add("spajza", "App\Controllers\SpajzaController");

$router->add("receipt", "App\Controllers\Food\ReceiptController@index");
$router->add("api/food/suggestions/?", "App\Controllers\Api\FoodApiController@getFoodSuggestions");
$router->add("api/food/add/?", "App\Controllers\Api\FoodApiController@addNewFood");
$router->add("api/food/last-used/?", "App\Controllers\Api\FoodApiController@getLastUsedFoods");
$router->add("api/food/saved-recipes-suggestions/?", "App\Controllers\Api\FoodApiController@getSavedRecipesSuggestions");
$router->add("api/food/saved-recipes-last-used/?", "App\Controllers\Api\FoodApiController@getSavedRecipesLastUsed");
$router->add("api/recipe/([0-9]+)/allergens/?", "App\Controllers\Api\RecipeApiController@getAllergens");
$router->add("api/recipes/([0-9]+)/nutrition/?", "App\Controllers\Api\RecipeApiController@getNutrition");

$router->add("e-recipes/toggleLike", "App\\Controllers\\Recipes\\ErecipesController@toggleLike");
$router->add("e-recipes/add", "App\\Controllers\\Recipes\\ErecipesController@add");
$router->add("e-recipes/edit", "App\\Controllers\\Recipes\\ErecipesController@edit");
$router->add("e-recipes/print", "App\\Controllers\\Recipes\\ErecipesController@printRecipe");
$router->add("e-recipes/steps", "App\\Controllers\\Recipes\\ErecipesController@steps");
$router->add("e-recipes/update", "App\\Controllers\\Recipes\\ErecipesController@update");
$router->add("e-recipes/update-steps", "App\\Controllers\\Recipes\\ErecipesController@updateSteps");
$router->add("e-recipes/upload", "App\\Controllers\\Recipes\\ErecipesController@upload");
$router->add("e-recipes/delete", "App\\Controllers\\Recipes\\ErecipesController@delete");
$router->add("e-recipes/saved", "App\\Controllers\\Recipes\\ErecipesController@showSaved");
$router->add("e-recipes/owned", "App\\Controllers\\Recipes\\ErecipesController@showOwned");
$router->add("e-recipes/save-draft", "App\\Controllers\\Recipes\\ErecipesController@saveDraft");
$router->add("e-recipes/discard-draft", "App\\Controllers\\Recipes\\ErecipesController@discardDraft");
$router->add("e-recipes", "App\\Controllers\\Recipes\\ErecipesController");

$router->add("e-jedilnik/export", "App\Controllers\EjedilnikController@exportWeekly");
$router->add("e-jedilnik", "App\Controllers\EjedilnikController");
$router->add("api/e-jedilnik/check-guidelines", "App\Controllers\EjedilnikController@apiCheckGuidelines");

$router->add("delete-user/:id", "App\Controllers\UsersController::delete");
$router->add("activate-user/:id", "App\Controllers\UsersController::activate");
$router->add("deactivate-user/:id", "App\Controllers\UsersController::deactivate");

$router->add("forgot-password", "App\Controllers\Auth\ResetPasswordController@request");
$router->add("password/reset", "App\Controllers\Auth\ResetPasswordController@reset");

// $router->add("register", "App\Controllers\Auth\RegisterController");
// $router->add("history/remove(/.*)", "App\Controllers\HistoryController@delete");
// $router->add("org-login", "App\Controllers\Auth\LoginController@orgLogin");
// $router->add("org-register", "App\Controllers\Auth\RegisterController@organization");
$router->add("test-route", "App\Controllers\TestController@index"); // ADD THIS LINE - test route

$basePath = "/" . explode("/", trim($_SERVER["SCRIPT_NAME"], "/"))[0];
$requestUri = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
$path = trim(preg_replace("#^" . preg_quote($basePath, "#") . "#", "", $requestUri), "/") ?: "home";

try {
    $router->dispatch($path);
} catch (InvalidArgumentException $e) {
    if ($config["environment"] == "development") {
        var_dump($e->getMessage());
    } else {
        echo ViewHelper::error404();
    }
} catch (Exception $e) {
    if ($config["environment"] == "development") {
        echo "An error occurred: <pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
        var_dump($e);
    } else {
        echo "An error occurred. Please try again later.";
        error_log("Error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    }
}
