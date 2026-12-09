<?php

namespace App\Controllers\Recipes;

use App\Database\Repositories\ErecipesDB;
use App\Models\ErecipesModel;
use App\Helpers\ViewHelper;
use App\Helpers\Session;

class ErecipesController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
        $this->showList();
    }

    public function add(): void {
        if ($this->isPostRequest()) {
            $this->handleAdd();
        } else {
            $this->showAdd();
        }
    }

    public function upload(): void {
        if ($this->isPostRequest()) {
            $this->handleUpload();
        } else {
            $this->showUpload();
        }
    }

    public function edit(): void {
        $recipeId = (int)($_GET["id"] ?? 0);
        $startEdit = ($_GET["start"] ?? "") === "1";

        if ($recipeId <= 0) {
            header("Location: " . BASE_URL . "e-recipes");
            exit();
        }

        $recipe = $this->loadRecipeForWizard($recipeId);
        if (empty($recipe)) {
            header("Location: " . BASE_URL . "e-recipes");
            exit();
        }

        $canEdit = (int)($recipe["author_id"] ?? 0) === (int)$this->session->get("user");

        if (!$startEdit) {
            $this->renderRecipePreviewPage($recipe, $this->getRecipeEntryPreviewFlow($recipeId, $canEdit));
            return;
        }

        if (!$canEdit) {
            $this->renderRecipePreviewPage($recipe, $this->getRecipeEntryPreviewFlow($recipeId, false));
            return;
        }

        $this->initializeEditSession($recipe);

        header("Location: " . BASE_URL . "e-recipes/upload");
        exit();
    }

    public function printRecipe(): void {
        $recipeId = (int)($_GET["id"] ?? 0);

        if ($recipeId <= 0) {
            header("Location: " . BASE_URL . "e-recipes");
            exit();
        }

        $recipe = $this->loadRecipeForWizard($recipeId);
        if (empty($recipe)) {
            header("Location: " . BASE_URL . "e-recipes");
            exit();
        }

        $this->renderRecipePrintPage($recipe);
    }

    public function steps(): void {
        if ($this->isPostRequest()) {
            $this->handleSteps();
        } else {
            $this->showSteps();
        }
    }

    private function showAdd(array $data = []): void {
        if (empty($data)) {
            $data = $this->session->get("erecipe_draft_add") ?? $this->session->get("erecipe_form_data") ?? [];
        }

        $data["recipeFlow"] = $this->getRecipeFlow();
        $data["foodItems"] = ErecipesModel::getAllIngredientsWithNutrition();
        $data["categories"] = ErecipesModel::getCategories();
        $data["mealPeriods"] = ErecipesModel::getMealPeriods();
        $data["allergensData"] = ErecipesModel::getAllAllergens();
        echo ViewHelper::render("pages/erecipes/add.php", $data);
    }

    private function handleAdd(): void {
        $errors = $this->checkAddErrors();
        $formData = $this->getAddFormData();

        if (!empty($errors)) {
            $formData["errorMessages"] = $errors;
            $this->showAdd($formData);
            return;
        }

        $existing = $this->session->get("erecipe_form_data") ?? [];

        foreach (['dish_name','category','meal_period','meal_periods','portion'] as $key) {
            if (array_key_exists($key, $formData)) {
                $existing[$key] = $formData[$key];
            }
        }
        $existing["ingredients"] = $formData["ingredients"];

        $selectedAllergens = json_decode($_POST["selected_allergens"] ?? "[]", true);
        $existing["selected_allergens"] = $selectedAllergens;

        $autoAllergensByIngredient = ErecipesModel::getAllergensFromIngredients($formData["ingredients"]);
        $autoAllergens = [];

        foreach ($autoAllergensByIngredient as $ingredientAllergens) {
            foreach ($ingredientAllergens as $a) {
                $autoAllergens[] = (int)$a["id"];
            }
        }

        $autoAllergens = array_unique($autoAllergens);

        $this->session->set("erecipe_allergen_exceptions", [
            "added" => array_values(array_diff($selectedAllergens, $autoAllergens)),
            "removed" => array_values(array_diff($autoAllergens, $selectedAllergens))
        ]);

        $this->session->set("erecipe_form_data", $existing);
        $this->session->remove("erecipe_draft_add");

        header("Location: " . BASE_URL . "e-recipes/steps");
        exit();
    }

    private function handleSteps(): void {
        $prepTime = $_POST["preparation-time"] ?? "";
        $cookTime = $_POST["cooking-time"] ?? "";
        $stepsJson = $_POST["steps"] ?? "[]";

        $errors = $this->validateStepsData($prepTime, $cookTime, $stepsJson);
        $stepsArray = $this->decodeSteps($stepsJson);

        if (!empty($errors)) {
            $this->showSteps([
                "preparation_time" => $prepTime,
                "cooking_time" => $cookTime,
                "steps" => $stepsArray,
                "selected_allergens" => $this->getSelectedAllergenIdsFromPost(),
                "errorMessages" => $errors
            ]);
            return;
        }

        $this->storeStepsInSession($prepTime, $cookTime, $stepsArray);
        $this->storeStepAllergensFromPost();
        $this->session->remove("erecipe_draft_steps");

        header("Location: " . BASE_URL . "e-recipes/upload");
        exit();
    }

    private function showList(): void {
        $sortBy = $_GET['sort'] ?? 'newest';
        $order = $_GET['order'] ?? 'desc';
        $timeRange = $_GET['time'] ?? '';
        $type = $_GET['type'] ?? '';
        $search = trim((string)($_GET['search'] ?? ''));
        $limit = 50;

        $allowedSortFields = ['newest', 'name', 'time', 'dish', 'author', 'organization', 'popularity', 'category'];
        if (!in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'newest';
        }

        if ($search !== '') {
            $recipes = ErecipesModel::searchRecipes($search, $limit, $sortBy, $order);
        } elseif (!empty($timeRange)) {
            $recipes = ErecipesModel::getRecipesByTimeRange($timeRange, $limit);
        } else {
            $recipes = ErecipesModel::getLatestRecipes($limit, $sortBy, $order);
        }

        $recipeIds = array_column($recipes, 'id');

        $stepsMap = ErecipesModel::getStepsGroupedByRecipe($recipeIds);
        $ingredientsMap = ErecipesModel::getIngredientsGroupedByRecipe($recipeIds);

        foreach ($recipes as &$recipe) {
            $id = $recipe['id'];
            $ingredients = $ingredientsMap[$id] ?? [];

            $recipe['steps'] = $stepsMap[$id] ?? [];
            $recipe['ingredients'] = $ingredients;
            $recipe['portion'] = $recipe['servings'] ?? 0;
            $recipe['author_username'] = $recipe['author_username'] ?? 'Neznano';
            $recipe['author_org'] = $recipe['author_org'] ?? 'Neznana organizacija';
            $recipe['author_image'] = $recipe['author_image'] ?? 'default.png';

            // Fetch allergens for this recipe
            $allergens = ErecipesModel::getAllergensForRecipe((int)$id);
            $recipe['allergens'] = $allergens;

            // Calculate nutrition using your existing method
            $recipe['energy_kcal'] = 0;
            $recipe['energy_kj'] = 0;
            $recipe['protein'] = 0;
            $recipe['carbs'] = 0;
            $recipe['fat'] = 0;
            $recipe['fiber'] = 0;
            $recipe['sugar'] = 0;
            $recipe['salt'] = 0;

            if (!empty($ingredients)) {
                $servings = (int)($recipe['servings'] ?? 1);
                $nutritionalValues = $this->calculateNutritionalValues($ingredients, $servings);
                $recipe = array_merge($recipe, $nutritionalValues);
            }
        }

        $userId = $_SESSION['user'] ?? null;
        $savedRecipes = $userId ? ErecipesModel::getSavedRecipes($userId) : [];
        $savedRecipeIds = array_column($savedRecipes, 'id');

        $draftAdd   = $this->session->get("erecipe_draft_add");
        $draftSteps = $this->session->get("erecipe_draft_steps");
        $formData   = $this->session->get("erecipe_form_data");

        $hasDraft  = false;
        $draftStep = null;
        $draftName = '';

        if (!empty($draftAdd['dish_name'])) {
            $hasDraft  = true;
            $draftStep = 'add';
            $draftName = $draftAdd['dish_name'];
        } elseif (!empty($draftSteps) && !empty($formData)) {
            $hasDraft  = true;
            $draftStep = 'steps';
            $draftName = $formData['dish_name'] ?? '';
        }

        echo ViewHelper::render(__DIR__ . "/../../views/pages/erecipes/list.php", [
            "recipes" => $recipes,
            "currentSort" => $sortBy,
            "currentOrder" => $order,
            "currentTimeRange" => $timeRange,
            "currentType" => $type,
            "currentSearch" => $search,
            "savedRecipes" => $savedRecipes,
            "userId" => $userId,
            "savedRecipeIds" => $savedRecipeIds,
            "hasDraft" => $hasDraft,
            "draftStep" => $draftStep,
            "draftName" => $draftName,
        ]);
    }

    private function showSteps(array $data = []): void {
        $baseFormData = $this->session->get("erecipe_form_data") ?? [];
        $formData = $baseFormData;

        if (empty($data)) {
            $draftSteps = $this->session->get("erecipe_draft_steps") ?? [];
            $formData = array_merge($baseFormData, $draftSteps);
            if (empty($draftSteps["allergens_touched"])) {
                $formData["selected_allergens"] = $baseFormData["selected_allergens"] ?? [];
            }

            if ($formData) {
                $data["preparation_time"] = $formData["preparation_time"] ?? 0;
                $data["cooking_time"] = $formData["cooking_time"] ?? 0;
                $data["steps"] = $formData["steps"] ?? [];
            }
        } else {
            $formData = $baseFormData;
        }

        $selectedAllergens = $formData["selected_allergens"] ?? [];
        $selectedAllergens = array_map('intval', is_array($selectedAllergens) ? $selectedAllergens : []);
        $allergensTouched = !empty($formData["allergens_touched"]);
        if (empty($selectedAllergens) && !$allergensTouched) {
            $selectedAllergens = $this->getAutoAllergenIdsFromIngredients($formData["ingredients"] ?? []);
        }
        $allergenDetails = [];

        $allergensData = ErecipesModel::getAllAllergens();

        if (!empty($selectedAllergens)) {
            foreach ($allergensData as $allergen) {
                if (in_array((int)$allergen['id'], $selectedAllergens, true)) {
                    $allergenDetails[] = $allergen;
                }
            }
        }

        $data["selected_allergens"] = $data["selected_allergens"] ?? $allergenDetails;
        $data["allergensData"] = $data["allergensData"] ?? $allergensData;
        $data["allergens_touched"] = $data["allergens_touched"] ?? $allergensTouched;
        $data["ingredients"] = $data["ingredients"] ?? ($formData["ingredients"] ?? []);
        $data["recipeFlow"] = $this->getRecipeFlow();

        echo ViewHelper::render(__DIR__ . "/../../views/pages/erecipes/steps.php", $data);
    }

    private function showUpload(): void {
        $formData = $this->session->get("erecipe_form_data") ?? [];
        $this->renderRecipePreviewPage($formData, $this->getRecipeFlow());
    }

    private function handleUpload(): void {
        $formData = $this->session->get("erecipe_form_data");
        $editContext = $this->session->get("erecipe_edit_context") ?? [];

        if (!$formData) {
            header("Location: " . BASE_URL . "e-recipes/add");
            exit();
        }

        if (!empty($editContext["recipe_id"])) {
            if (empty($editContext["can_edit"])) {
                header("Location: " . BASE_URL . "e-recipes");
                exit();
            }

            $ok = ErecipesModel::replaceRecipeFromWizard(
                (int)$editContext["recipe_id"],
                (int)$this->session->get("user"),
                $formData,
                $this->session->get("erecipe_allergen_exceptions") ?? ["added" => [], "removed" => []]
            );

            if (!$ok) {
                $this->showUploadWithError([
                    ...$formData,
                    "errorMessages" => ["Recepta ni bilo mogoče posodobiti. Poskusite znova."],
                ]);
                return;
            }

            $this->clearRecipeWizardSession();

            header("Location: " . BASE_URL . "e-recipes");
            exit();
        }

        $formData["user"] = $this->session->get("user");

        $formData["allergen_exceptions"] = $this->session->get("erecipe_allergen_exceptions") ?? [
            "added" => [],
            "removed" => []
        ];

        ErecipesModel::saveRecipe($formData);
        $this->clearRecipeWizardSession();

        header("Location: " . BASE_URL . "e-recipes");
        exit();
    }

    private function isPostRequest(): bool {
        return $_SERVER["REQUEST_METHOD"] == "POST";
    }

    private function checkAddErrors(): array {
        $errors = [];

        if (empty($_POST["dish-name"])) $errors[] = "Ime jedi je obvezno.";

        $intFields = [ "portion" => "Število porcij mora biti celo število." ];

        foreach ($intFields as $field => $message) {
            if (!isset($_POST[$field]) || !ctype_digit(strval($_POST[$field]))) {
                $errors[] = $message;
            }
        }

        $ingredientNames = $_POST["ingredient_name"] ?? [];
        $ingredientQuantities = $_POST["ingredient_quantity"] ?? [];
        $ingredientUnits = $_POST["ingredient_unit"] ?? [];

        $validUnits = ["g", "kg", "ml", "l", "kos"];
        $seenIngredients = [];

        $allFoods = ErecipesModel::getAllIngredientsWithNutrition();
        $validFoodSet = [];
        foreach ($allFoods as $row) {
            if (!isset($row['ime'])) continue;
            $key = mb_strtolower(trim($row['ime']));
            $validFoodSet[$key] = true;
        }

        foreach ($ingredientNames as $i => $name) {
            $line = $i + 1;
            $trimmed = mb_strtolower(trim($name));

            if ($trimmed === "") {
                $errors[] = "Ime sestavine $line je obvezno.";
            } else {
                if (in_array($trimmed, $seenIngredients, true)) {
                    $errors[] = "Sestavina '$name' (vrstica $line) je že bila dodana.";
                } else {
                    $seenIngredients[] = $trimmed;
                }

                if (!isset($validFoodSet[$trimmed])) {
                    $errors[] = "Sestavina '$name' (vrstica $line) ne obstaja v bazi sestavin.";
                }
            }

            $quantity = $ingredientQuantities[$i] ?? null;
            if ($quantity !== null && !is_numeric($quantity)) {
                $errors[] = "Količina sestavine $line mora biti število.";
            }

            $unit = $ingredientUnits[$i] ?? null;
            if ($unit === null || !in_array($unit, $validUnits, true)) {
                $errors[] = "Enota mere sestavine $line mora biti ena izmed: " . implode(", ", $validUnits) . ".";
            }
        }

        return $errors;
    }

    private function getAddFormData(): array {
        $mealPeriods = ErecipesDB::normalizeMealPeriodIds($_POST["meal-period"] ?? null);

        $formData = [
            "dish_name" => $_POST["dish-name"] ?? "",
            "category" => $_POST["category"] ?? "",
            "meal_periods" => $mealPeriods,
            "meal_period" => $mealPeriods[0] ?? "",
            "portion" => $_POST["portion"] ?? "",
            "ingredients" => []
        ];

        $names = $_POST["ingredient_name"] ?? [];
        $quantities = $_POST["ingredient_quantity"] ?? [];
        $units = $_POST["ingredient_unit"] ?? [];

        foreach ($names as $i => $name) {
            if (trim($name) === "") {
                continue;
            }

            $formData["ingredients"][] = [
                "name" => $name,
                "quantity" => $quantities[$i] ?? "",
                "unit" => $units[$i] ?? "",
            ];
        }

        return $formData;
    }

    private function validateStepsData($prepTime, $cookTime, $stepsJson): array {
        $errors = [];

        if (!ctype_digit(strval($prepTime))) {
            $errors[] = "Čas priprave mora biti celo število.";
        }

        if (!ctype_digit(strval($cookTime))) {
            $errors[] = "Čas kuhanja mora biti celo število.";
        }

        $steps = json_decode($stepsJson, true);
        if (!is_array($steps) || empty($steps)) {
            $errors[] = "Vsaj en korak priprave je potreben.";
        } else {
            foreach ($steps as $index => $step) {
                if (trim($step) === "") {
                    $errors[] = "Korak " . ($index + 1) . " ne sme biti prazen.";
                }
            }
        }

        return $errors;
    }

    private function decodeSteps(string $stepsJson): array {
        $steps = json_decode($stepsJson, true);
        return is_array($steps) ? $steps : [];
    }

    private function storeStepsInSession(string $prepTime, string $cookTime, array $steps): void {
        $formData = $this->session->get("erecipe_form_data") ?? [];

        $formData["preparation_time"] = $prepTime;
        $formData["cooking_time"] = $cookTime;
        $formData["steps"] = $steps;
        // Don't overwrite selected_allergens - they come from step 1

        $this->session->set("erecipe_form_data", $formData);
    }

    private function storeStepAllergensFromPost(): void {
        if (!array_key_exists("selected_allergens", $_POST)) {
            return;
        }

        $selectedAllergens = $this->getSelectedAllergenIdsFromPost();
        $formData = $this->session->get("erecipe_form_data") ?? [];
        $formData["selected_allergens"] = $selectedAllergens;
        $formData["allergens_touched"] = true;

        $autoAllergens = $this->getAutoAllergenIdsFromIngredients($formData["ingredients"] ?? []);

        $this->session->set("erecipe_allergen_exceptions", [
            "added" => array_values(array_diff($selectedAllergens, $autoAllergens)),
            "removed" => array_values(array_diff($autoAllergens, $selectedAllergens))
        ]);

        $this->session->set("erecipe_form_data", $formData);
    }

    private function getSelectedAllergenIdsFromPost(): array {
        $selectedAllergens = json_decode($_POST["selected_allergens"] ?? "[]", true);

        if (!is_array($selectedAllergens)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $selectedAllergens))));
    }

    private function getAutoAllergenIdsFromIngredients(array $ingredients): array {
        $autoAllergensByIngredient = ErecipesModel::getAllergensFromIngredients($ingredients);
        $autoAllergens = [];

        foreach ($autoAllergensByIngredient as $ingredientAllergens) {
            foreach ($ingredientAllergens as $allergen) {
                $autoAllergens[] = (int)$allergen["id"];
            }
        }

        return array_values(array_unique(array_filter($autoAllergens)));
    }

    private function calculateNutritionalValues(array $ingredients, int $servings = 1): array {
        // Calculate nutritional values from database
        $totalKcal = 0;
        $totalProtein = 0;
        $totalCarbs = 0;
        $totalFat = 0;
        $totalFiber = 0;
        $totalSugar = 0;
        $totalSalt = 0;

        // Get all ingredients with nutrition data
        $allIngredientsData = ErecipesModel::getAllIngredientsWithNutrition();

        // Create a map for quick lookup
        $nutritionMap = [];
        foreach ($allIngredientsData as $item) {
            $nutritionMap[strtolower(trim($item['ime']))] = [
                'kcal' => (float)($item['energetska_vrednost_kcal'] ?? 0),
                'protein' => (float)($item['beljakovine_g'] ?? 0),
                'carbs' => (float)($item['ogljikovi_hidrati_g'] ?? 0),
                'sugar' => (float)($item['sladkor_g'] ?? 0),
                'fat' => (float)($item['mascobe_g'] ?? 0),
                'fiber' => (float)($item['vlaknine_g'] ?? 0),
                'salt' => (float)($item['sol_g'] ?? 0)
            ];
        }

        foreach ($ingredients as $ingredient) {
            $quantity = (float) ($ingredient['quantity'] ?? 0);
            $unit = $ingredient['unit'] ?? 'g';
            $name = strtolower(trim($ingredient['name']));

            // Convert to grams if needed
            $quantityInGrams = $quantity;
            if ($unit === 'kg') {
                $quantityInGrams = $quantity * 1000;
            } elseif ($unit === 'l') {
                $quantityInGrams = $quantity * 1000; // Assume 1L = 1000g for liquids
            } elseif ($unit === 'ml') {
                $quantityInGrams = $quantity; // Assume 1ml = 1g for liquids
            }

            // Look up nutrition data
            $nutritionData = $nutritionMap[$name] ?? null;

            if ($nutritionData) {
                // All nutrition data in database is per 100g
                $factor = $quantityInGrams / 100;

                $totalKcal += $nutritionData['kcal'] * $factor;
                $totalProtein += $nutritionData['protein'] * $factor;
                $totalCarbs += $nutritionData['carbs'] * $factor;
                $totalFat += $nutritionData['fat'] * $factor;
                $totalFiber += $nutritionData['fiber'] * $factor;
                $totalSugar += $nutritionData['sugar'] * $factor;
                $totalSalt += $nutritionData['salt'] * $factor;
            }
        }

        // Calculate per portion values (divide total by number of servings)
        $perPortion = 1;
        if ($servings > 0) {
            $perPortion = 1 / $servings;
        }

        return [
            'energy_kcal' => round($totalKcal * $perPortion, 1),
            'energy_kj' => round($totalKcal * $perPortion * 4.184, 1), // Convert kcal to kJ
            'protein' => round($totalProtein * $perPortion, 1),
            'carbs' => round($totalCarbs * $perPortion, 1),
            'fat' => round($totalFat * $perPortion, 1),
            'fiber' => round($totalFiber * $perPortion, 1),
            'sugar' => round($totalSugar * $perPortion, 1),
            'salt' => round($totalSalt * $perPortion, 1),
        ];
    }

    public static function toggleLike() {
        header('Content-Type: application/json');

        // Check if user is logged in
        $userId = $_SESSION["user"] ?? null;

        if (!$userId) {
            echo json_encode(["success" => false, "message" => "Uporabnik ni prijavljen."]);
            return;
        }

        $data = json_decode(file_get_contents("php://input"), true);
        $recipeId = $data["recipeId"] ?? null;
        $action = $data["action"] ?? null;

        if (!$recipeId || !in_array($action, ["like", "unlike"])) {
            echo json_encode(["success" => false, "message" => "Neveljavni podatki."]);
            return;
        }

        try {
            if ($action === "like") {
                ErecipesModel::addLike($recipeId, $userId);
            } else {
                ErecipesModel::removeLike($recipeId, $userId);
            }

            echo json_encode(["success" => true]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Napaka na strežniku."]);
        }
    }

    public static function showSaved(): void {
        $userId = $_SESSION["user"];
        $sortBy = $_GET['sort'] ?? 'newest';
        $order = $_GET['order'] ?? 'desc';

        // Get saved recipes with enriched author/org data
        $savedRecipes = ErecipesModel::getSavedRecipes($userId, $sortBy, $order);

        // Get supporting data
        $recipeIds = array_column($savedRecipes, 'id');
        $stepsMap = ErecipesModel::getStepsGroupedByRecipe($recipeIds);
        $ingredientsMap = ErecipesModel::getIngredientsGroupedByRecipe($recipeIds);

        foreach ($savedRecipes as &$recipe) {
            $id = $recipe['id'];

            // Enrich with steps and ingredients
            $recipe['steps'] = $stepsMap[$id] ?? [];
            $recipe['ingredients'] = $ingredientsMap[$id] ?? [];

            // Fallback values
            $recipe['portion'] = $recipe['servings'] ?? 0;
            $recipe['author_username'] = $recipe['author_username'] ?? 'Neznano';
            $recipe['author_org'] = $recipe['author_org'] ?? 'Neznana organizacija';
            $recipe['author_image'] = $recipe['author_image'] ?? 'default.png';

            // Fetch allergens for this recipe
            $recipe['allergens'] = ErecipesModel::getAllergensForRecipe((int)$id);
        }
        foreach ($savedRecipes as &$recipe) {
            $recipe['energy_kcal'] = 0;
            $recipe['energy_kj'] = 0;
            $recipe['protein'] = 0;
            $recipe['carbs'] = 0;
            $recipe['fat'] = 0;
            $recipe['fiber'] = 0;
            $recipe['sugar'] = 0;
            $recipe['salt'] = 0;

            if (!empty($recipe['ingredients'])) {
                // Manually instantiate controller to access non-static method
                $controller = new \App\Controllers\Recipes\ErecipesController();
                $servings = (int)($recipe['servings'] ?? 1);
                $nutritionalValues = $controller->calculateNutritionalValues($recipe['ingredients'], $servings);
                $recipe = array_merge($recipe, $nutritionalValues);
            }
        }

        echo ViewHelper::render(__DIR__ . "/../../views/pages/erecipes/saved.php", [
            "savedRecipes" => $savedRecipes,
            "currentSort" => $sortBy,
            "currentOrder" => $order
        ]);
    }

    public static function showOwned(): void {
        $userId = $_SESSION["user"];
        $sortBy = $_GET['sort'] ?? 'newest';
        $order = $_GET['order'] ?? 'desc';

        $ownedRecipes = ErecipesModel::getOwnedRecipes($userId, $sortBy, $order);

        $recipeIds = array_column($ownedRecipes, 'id');
        $stepsMap = ErecipesModel::getStepsGroupedByRecipe($recipeIds);
        $ingredientsMap = ErecipesModel::getIngredientsGroupedByRecipe($recipeIds);

        foreach ($ownedRecipes as &$recipe) {
            $id = $recipe['id'];

            $recipe['steps'] = $stepsMap[$id] ?? [];
            $recipe['ingredients'] = $ingredientsMap[$id] ?? [];

            $recipe['portion'] = $recipe['servings'] ?? 0;
            $recipe['author_username'] = $recipe['author_username'] ?? 'Vi';
            $recipe['author_org'] = $recipe['author_org'] ?? 'Vaša organizacija';
            $recipe['author_image'] = $recipe['author_image'] ?? 'default.png';

            // Fetch allergens for this recipe
            $recipe['allergens'] = ErecipesModel::getAllergensForRecipe((int)$id);
        }

        foreach ($ownedRecipes as &$recipe) {
            $recipe['energy_kcal'] = 0;
            $recipe['energy_kj'] = 0;
            $recipe['protein'] = 0;
            $recipe['carbs'] = 0;
            $recipe['fat'] = 0;
            $recipe['fiber'] = 0;
            $recipe['sugar'] = 0;
            $recipe['salt'] = 0;

            if (!empty($recipe['ingredients'])) {
                $controller = new \App\Controllers\Recipes\ErecipesController();
                $servings = (int)($recipe['servings'] ?? 1);
                $nutritionalValues = $controller->calculateNutritionalValues($recipe['ingredients'], $servings);
                $recipe = array_merge($recipe, $nutritionalValues);
            }
        }

        echo ViewHelper::render(__DIR__ . "/../../views/pages/erecipes/owned.php", [
            "ownedRecipes" => $ownedRecipes,
            "currentSort" => $sortBy,
            "currentOrder" => $order,
        ]);
    }

    public static function delete(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo "Method Not Allowed";
            return;
        }

        if (!isset($_SESSION['user'])) {
            http_response_code(401);
            echo "Unauthorized";
            return;
        }

        $data = json_decode(file_get_contents("php://input"), true);
        $recipeId = (int)($data['recipeId'] ?? 0);
        $userId = (int)$_SESSION['user'];

        if (!$recipeId) {
            http_response_code(400);
            echo "Missing recipe ID";
            return;
        }

        if (ErecipesModel::deleteRecipe($recipeId, $userId)) {
            http_response_code(200);
            echo "Deleted";
        } else {
            http_response_code(403);
            echo "Unauthorized or delete failed";
        }
    }

    /**
     * POST JSON: update basic fields for owned recipe
     */
    public static function update(): void {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(["success" => false, "message" => "Method Not Allowed"]);
            return;
        }

        $userId = $_SESSION['user'] ?? null;
        if (!$userId) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Ni prijave."]);
            return;
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? [];

        error_log("Update request data: " . print_r($data, true));
        error_log("User ID: " . $userId);

        $recipeId = isset($data['id']) ? (int)$data['id'] : 0;
        if ($recipeId <= 0) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Manjka ID recepta."]);
            return;
        }

        // First, verify ownership
        error_log("Checking ownership: recipeId=$recipeId, userId=$userId");
        $ownershipCheck = ErecipesModel::getOwnedRecipes($userId);
        error_log("User owns " . count($ownershipCheck) . " recipes");
        $ownsRecipe = false;
        foreach ($ownershipCheck as $recipe) {
            error_log("Checking recipe: " . $recipe['id'] . " vs $recipeId");
            if ($recipe['id'] == $recipeId) {
                $ownsRecipe = true;
                error_log("Match found! User owns recipe $recipeId");
                break;
            }
        }

        if (!$ownsRecipe) {
            http_response_code(403);
            error_log("Ownership check FAILED: Recipe $recipeId not owned by user $userId");
            echo json_encode(["success" => false, "message" => "Nimate dovoljenja za urejanje tega recepta."]);
            return;
        }

        error_log("Ownership verified successfully");

        $fields = [];
        if (isset($data['name'])) {
            $fields['name'] = trim((string)$data['name']);
            error_log("Setting name: " . $fields['name']);
        }
        if (isset($data['preparation_time'])) {
            $fields['preparation_time'] = (int)$data['preparation_time'];
            error_log("Setting preparation_time: " . $fields['preparation_time']);
        }
        if (isset($data['cooking_time'])) {
            $fields['cooking_time'] = (int)$data['cooking_time'];
            error_log("Setting cooking_time: " . $fields['cooking_time']);
        }
        if (isset($data['servings'])) {
            $fields['servings'] = (int)$data['servings'];
            error_log("Setting servings: " . $fields['servings']);
        }

        error_log("Fields to update: " . print_r($fields, true));

        if (array_key_exists('meal_period_id', $data) && $data['meal_period_id'] !== '' && $data['meal_period_id'] !== null) {
            $fields['meal_period_id'] = (int)$data['meal_period_id'];
        } elseif (isset($data['meal_type']) && $data['meal_type'] !== '') {
            $meal = $data['meal_type'];
            if (is_numeric($meal)) {
                $fields['meal_period_id'] = (int)$meal;
            } else {
                foreach (ErecipesModel::getMealPeriods() as $row) {
                    if (mb_strtolower($row['name']) === mb_strtolower((string)$meal)) {
                        $fields['meal_period_id'] = (int)$row['id'];
                        break;
                    }
                }
            }
        }

        if (array_key_exists('category_id', $data) && $data['category_id'] !== '' && $data['category_id'] !== null) {
            $fields['category_id'] = (int)$data['category_id'];
        } elseif (isset($data['dish_type']) && $data['dish_type'] !== '') {
            $dish = $data['dish_type'];
            if (is_numeric($dish)) {
                $fields['category_id'] = (int)$dish;
            } else {
                foreach (ErecipesModel::getCategories() as $row) {
                    if (mb_strtolower($row['name']) === mb_strtolower((string)$dish)) {
                        $fields['category_id'] = (int)$row['id'];
                        break;
                    }
                }
            }
        }

        // Update basic fields if they exist
        if (!empty($fields)) {
            error_log("Attempting to update basic fields for recipe $recipeId");
            $ok = ErecipesModel::updateRecipe($recipeId, (int)$userId, $fields);
            error_log("Basic fields update result: " . ($ok ? 'success' : 'FAILED'));
            if (!$ok) {
                http_response_code(403);
                error_log("ERROR: Basic fields update failed - returning 403");
                echo json_encode(["success" => false, "message" => "Nimate dovoljenja ali posodobitev osnovnih polj ni uspela."]);
                return;
            }
            error_log("Basic fields updated successfully");
        } else {
            error_log("No basic fields to update, skipping");
        }

        // Update ingredients if provided
        if (isset($data['ingredients']) && is_array($data['ingredients'])) {
            error_log("Updating ingredients for recipe $recipeId, user $userId");
            $ingredientsOk = ErecipesModel::updateRecipeIngredients($recipeId, (int)$userId, $data['ingredients']);
            if (!$ingredientsOk) {
                error_log("Failed to update ingredients for recipe $recipeId");
                http_response_code(500);
                echo json_encode(["success" => false, "message" => "Napaka pri posodabljanju sestavin."]);
                return;
            }
        }

        // Update steps if provided
        if (isset($data['steps']) && is_array($data['steps'])) {
            error_log("Updating steps for recipe $recipeId, user $userId");
            $stepsOk = ErecipesModel::updateRecipeSteps($recipeId, (int)$userId, $data['steps']);
            if (!$stepsOk) {
                error_log("Failed to update steps for recipe $recipeId");
                http_response_code(500);
                echo json_encode(["success" => false, "message" => "Napaka pri posodabljanju korakov."]);
                return;
            }
        }

        if (array_key_exists('allergen_ids', $data) && is_array($data['allergen_ids'])) {
            $ingForAllergens = $data['ingredients'] ?? null;
            if (!is_array($ingForAllergens)) {
                $ingMap = ErecipesModel::getIngredientsGroupedByRecipe([$recipeId]);
                $ingForAllergens = $ingMap[$recipeId] ?? [];
            }
            $syncOk = ErecipesModel::syncRecipeAllergenOverrides(
                $recipeId,
                (int)$userId,
                $ingForAllergens,
                $data['allergen_ids']
            );
            if (!$syncOk) {
                http_response_code(500);
                echo json_encode(["success" => false, "message" => "Napaka pri posodabljanju alergenov."]);
                return;
            }
        }

        // Calculate and return updated nutritional values
        $nutritionalValues = ['energy_kcal' => 0, 'energy_kj' => 0, 'protein' => 0, 'carbs' => 0, 'fat' => 0, 'fiber' => 0, 'sugar' => 0, 'salt' => 0];
        if (isset($data['ingredients']) && is_array($data['ingredients']) && !empty($data['ingredients'])) {
            // Get servings from data or fetch from database
            $servings = (int)($data['servings'] ?? $fields['servings'] ?? 1);
            if ($servings <= 0) {
                // Fetch from database if not in request
                $recipeData = ErecipesModel::getOwnedRecipes($userId);
                foreach ($recipeData as $r) {
                    if ($r['id'] == $recipeId) {
                        $servings = (int)($r['servings'] ?? 1);
                        break;
                    }
                }
            }

            // Create instance to access non-static method
            $controller = new self();
            $nutritionalValues = $controller->calculateNutritionalValues($data['ingredients'], $servings);
        }

        $labels = ErecipesModel::getRecipeDisplayTypeLabels($recipeId);

        echo json_encode([
            "success" => true,
            "id" => $recipeId,
            "nutrition" => $nutritionalValues,
            "ingredients" => $data['ingredients'] ?? [],
            "steps" => $data['steps'] ?? [],
            "allergens" => ErecipesModel::getAllergensForRecipe($recipeId),
            "category_name" => $labels['category_name'] ?? '',
            "meal_period_name" => $labels['meal_period_name'] ?? '',
        ]);
    }


    /**
     * POST JSON: update/replace steps for owned recipe
     */
    public static function updateSteps(): void {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(["success" => false, "message" => "Method Not Allowed"]);
            return;
        }

        $userId = $_SESSION['user'] ?? null;
        if (!$userId) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Ni prijave."]);
            return;
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? [];
        $recipeId = isset($data['id']) ? (int)$data['id'] : 0;
        $steps = $data['steps'] ?? null;

        if ($recipeId <= 0 || !is_array($steps)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Manjka ID ali koraki."]);
            return;
        }

        $ok = ErecipesModel::updateRecipeSteps($recipeId, (int)$userId, $steps);
        if (!$ok) {
            http_response_code(403);
            echo json_encode(["success" => false, "message" => "Nimate dovoljenja ali posodobitev ni uspela."]);
            return;
        }

        echo json_encode(["success" => true, "id" => $recipeId]);
    }

    public function saveDraft(): void
    {
        header("Content-Type: application/json; charset=utf-8");

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            echo json_encode(["success" => false]);
            return;
        }

        $data = json_decode(file_get_contents("php://input"), true);
        if (!is_array($data) || empty($data["_step"])) {
            http_response_code(400);
            echo json_encode(["success" => false]);
            return;
        }

        switch ($data["_step"]) {
            case "add":
                $this->session->set("erecipe_draft_add", $data);
                break;

            case "steps":
                $this->session->set("erecipe_draft_steps", $data);
                break;
        }

        echo json_encode(["success" => true]);
    }

    public function discardDraft(): void
    {
        header("Content-Type: application/json; charset=utf-8");

        $this->clearRecipeWizardSession();

        echo json_encode(["success" => true]);
    }

    private function showUploadWithError(array $formData): void {
        $this->renderRecipePreviewPage($formData, $this->getRecipeFlow(), [
            "errorMessages" => $formData["errorMessages"] ?? [],
        ]);
    }

    private function loadRecipeForWizard(int $recipeId): array {
        $recipe = ErecipesModel::getRecipeById($recipeId);
        if (empty($recipe)) {
            return [];
        }

        $stepsMap = ErecipesModel::getStepsGroupedByRecipe([$recipeId]);
        $ingredientsMap = ErecipesModel::getIngredientsGroupedByRecipe([$recipeId]);

        $recipe["steps"] = $stepsMap[$recipeId] ?? [];
        $recipe["ingredients"] = $ingredientsMap[$recipeId] ?? [];
        $recipe["allergens"] = ErecipesModel::getAllergensForRecipe($recipeId);

        return $recipe;
    }

    private function initializeEditSession(array $recipe): void {
        $userId = (int)$this->session->get("user");
        $recipeId = (int)($recipe["id"] ?? 0);
        $canEdit = (int)($recipe["author_id"] ?? 0) === $userId;
        $selectedAllergenIds = array_values(array_unique(array_map(
            static fn(array $allergen): int => (int)($allergen["id"] ?? 0),
            $recipe["allergens"] ?? []
        )));

        $mealPeriodIds = $recipe["meal_period_ids"] ?? [];
        if (!is_array($mealPeriodIds) || $mealPeriodIds === []) {
            $legacy = (int)($recipe["meal_period_id"] ?? 0);
            $mealPeriodIds = $legacy > 0 ? [$legacy] : [];
        }

        $formData = [
            "dish_name" => $recipe["name"] ?? "",
            "category" => $recipe["category_id"] ?? "",
            "meal_periods" => $mealPeriodIds,
            "meal_period" => $mealPeriodIds[0] ?? "",
            "portion" => $recipe["servings"] ?? "",
            "ingredients" => $recipe["ingredients"] ?? [],
            "preparation_time" => $recipe["preparation_time"] ?? 0,
            "cooking_time" => $recipe["cooking_time"] ?? 0,
            "steps" => $recipe["steps"] ?? [],
            "selected_allergens" => $selectedAllergenIds,
        ];

        $autoAllergensByIngredient = ErecipesModel::getAllergensFromIngredients($formData["ingredients"]);
        $autoAllergens = [];

        foreach ($autoAllergensByIngredient as $ingredientAllergens) {
            foreach ($ingredientAllergens as $allergen) {
                $autoAllergens[] = (int)$allergen["id"];
            }
        }

        $autoAllergens = array_values(array_unique($autoAllergens));

        $this->session->remove("erecipe_draft_add");
        $this->session->remove("erecipe_draft_steps");
        $this->session->set("erecipe_form_data", $formData);
        $this->session->set("erecipe_allergen_exceptions", [
            "added" => array_values(array_diff($selectedAllergenIds, $autoAllergens)),
            "removed" => array_values(array_diff($autoAllergens, $selectedAllergenIds)),
        ]);
        $this->session->set("erecipe_edit_context", [
            "recipe_id" => $recipeId,
            "can_edit" => $canEdit,
        ]);
    }

    private function getRecipeFlow(): array {
        $editContext = $this->session->get("erecipe_edit_context") ?? [];
        $isEditMode = !empty($editContext["recipe_id"]);
        $canEdit = $isEditMode && !empty($editContext["can_edit"]);
        $isReadOnly = $isEditMode && !$canEdit;

        return [
            "isEditMode" => $isEditMode,
            "canEdit" => $canEdit,
            "isReadOnly" => $isReadOnly,
            "showStepper" => true,
            "cardTitle" => $isEditMode ? "Uredi recept" : "Dodaj nov recept",
            "previewCardTitle" => "Predogled recepta",
            "previewButtonLabel" => $isEditMode ? "Shrani recept" : "Ustvari recept",
            "previewBackUrl" => $isReadOnly ? BASE_URL . "e-recipes" : BASE_URL . "e-recipes/steps",
            "previewBackLabel" => "Nazaj",
            "showPreviewSubmit" => !$isReadOnly,
            "showSecondaryAction" => true,
            "secondaryActionLabel" => $isEditMode ? "Prekliči" : "Izbriši",
        ];
    }

    private function getRecipeEntryPreviewFlow(int $recipeId, bool $canEdit): array {
        return [
            "isEditMode" => false,
            "canEdit" => $canEdit,
            "isReadOnly" => true,
            "showStepper" => false,
            "cardTitle" => "Predogled recepta",
            "previewCardTitle" => "Predogled recepta",
            "previewButtonLabel" => "Uredi recept",
            "previewBackUrl" => BASE_URL . "e-recipes",
            "previewBackLabel" => "Nazaj na recepte",
            "showPreviewSubmit" => $canEdit,
            "previewActionUrl" => BASE_URL . "e-recipes/edit?id=" . $recipeId . "&start=1",
            "previewActionMethod" => "get",
            "printActionUrl" => BASE_URL . "e-recipes/print?id=" . $recipeId,
            "showSecondaryAction" => false,
            "secondaryActionLabel" => "",
        ];
    }

    private function buildRecipeDisplayData(array $formData): array {
        $ingredients = $formData["ingredients"] ?? [];
        $preparationTime = (int)($formData["preparation_time"] ?? 0);
        $cookingTime = (int)($formData["cooking_time"] ?? 0);
        $title = trim((string)($formData["dish_name"] ?? $formData["name"] ?? ""));
        $categoryId = $formData["category"] ?? $formData["category_id"] ?? "";
        $mealPeriodIds = ErecipesDB::normalizeMealPeriodIds(
            $formData["meal_periods"] ?? $formData["meal_period"] ?? $formData["meal_period_id"] ?? null
        );
        $servings = (int)($formData["portion"] ?? $formData["servings"] ?? 1);
        $selectedAllergens = $formData["selected_allergens"] ?? [];

        if (!is_array($selectedAllergens)) {
            $selectedAllergens = [];
        }

        $selectedAllergenIds = array_values(array_filter(array_map(
            static fn($allergen): int => is_array($allergen) ? (int)($allergen["id"] ?? 0) : (int)$allergen,
            $selectedAllergens ?: array_column($formData["allergens"] ?? [], "id")
        )));
        $allergenDetails = [];

        if (!empty($selectedAllergenIds)) {
            foreach (ErecipesModel::getAllAllergens() as $allergen) {
                if (in_array((int)$allergen["id"], $selectedAllergenIds, true)) {
                    $allergenDetails[] = $allergen;
                }
            }
        }

        $categoryName = "";
        foreach (ErecipesModel::getCategories() as $category) {
            if ((string)($category["id"] ?? "") === (string)$categoryId) {
                $categoryName = $category["name"] ?? "";
                break;
            }
        }

        if ($categoryName === "" && !empty($formData["category_name"])) {
            $categoryName = (string)$formData["category_name"];
        }

        $mealPeriodNames = [];
        foreach (ErecipesModel::getMealPeriods() as $mealPeriod) {
            if (in_array((int)($mealPeriod["id"] ?? 0), $mealPeriodIds, true)) {
                $mealPeriodNames[] = (string)($mealPeriod["name"] ?? "");
            }
        }
        $mealPeriodName = implode(", ", array_filter($mealPeriodNames));

        if ($mealPeriodName === "" && !empty($formData["meal_period_name"])) {
            $mealPeriodName = (string)$formData["meal_period_name"];
        }

        $nutritionalValues = $this->calculateNutritionalValues($ingredients, $servings);

        return [
            "title" => $title !== "" ? $title : "Neimenovan recept",
            "preparation_time" => $preparationTime,
            "cooking_time" => $cookingTime,
            "total_time" => $preparationTime + $cookingTime,
            "portion" => $servings,
            "ingredients" => $ingredients,
            "steps" => $formData["steps"] ?? [],
            "selected_allergens" => $allergenDetails,
            "energy_kcal" => $nutritionalValues["energy_kcal"],
            "energy_kj" => $nutritionalValues["energy_kj"],
            "protein" => $nutritionalValues["protein"],
            "carbs" => $nutritionalValues["carbs"],
            "fat" => $nutritionalValues["fat"],
            "fiber" => $nutritionalValues["fiber"],
            "sugar" => $nutritionalValues["sugar"],
            "salt" => $nutritionalValues["salt"],
            "category" => $categoryName,
            "meal_period" => $mealPeriodName,
        ];
    }

    private function renderRecipePreviewPage(array $formData, array $recipeFlow, array $overrides = []): void {
        echo ViewHelper::render(__DIR__ . "/../../views/pages/erecipes/upload.php", array_merge(
            $this->buildRecipeDisplayData($formData),
            [
            "recipeFlow" => $recipeFlow,
            ],
            $overrides
        ));
    }

    private function renderRecipePrintPage(array $formData): void {
        echo ViewHelper::render(__DIR__ . "/../../views/pages/erecipes/print.php", $this->buildRecipeDisplayData($formData));
    }

    private function clearRecipeWizardSession(): void {
        $this->session->remove("erecipe_draft_add");
        $this->session->remove("erecipe_draft_steps");
        $this->session->remove("erecipe_form_data");
        $this->session->remove("erecipe_allergen_exceptions");
        $this->session->remove("erecipe_edit_context");
    }
}
