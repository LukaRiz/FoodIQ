<?php

namespace App\Controllers;

use App\Models\EjedilnikModel;
use App\Models\ErecipesModel;
use App\Helpers\ViewHelper;
use App\Helpers\Session;
use App\Helpers\Pogoji;
use App\Database\Repositories\GuidelinesDB;
use DateTime;
use Exception;

class EjedilnikController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'recipe') {
            $this->apiRecipe();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'delete_menu') {
            $this->handleDeleteMenu();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'check_guidelines') {
            $this->apiCheckGuidelines();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'check_daily_energy') {
            $this->apiCheckDailyEnergy();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'copy_menus') {
            $this->handleCopyMenus();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'save_menu') {
            $this->apiSaveMenu();
            return;
        }

        if ($this->isPostRequest()) {
            // Check if this is an edit (update) or create
            if (!empty($_POST['menu_id'])) {
                $this->handleUpdateMenu();
            } else {
                $this->handleCreateMenu();
            }
            return;
        }

        $this->showCalendar();
    }

    public function exportWeekly(): void {
        if (($_GET['view'] ?? 'week') === 'month') {
            $this->exportMonthly();
            return;
        }

        $userId = $_SESSION['user'];
        $date = $_GET['date'] ?? date('Y-m-d');
        $calendarData = $this->getWeekCalendarData($date);
        $rangeStart = $calendarData[0]['date'] ?? date('Y-m-d');
        $rangeEnd = end($calendarData)['date'] ?? $rangeStart;
        reset($calendarData);

        $selectedCantina = isset($_GET['cantina']) && $_GET['cantina'] !== '' ? (int)$_GET['cantina'] : null;
        $menusByDate = EjedilnikModel::getMenusForRange($rangeStart, $rangeEnd, $_SESSION["org"], $selectedCantina);
        $formData = EjedilnikModel::getFormData($userId);
        $selectedCantinaName = $this->getSelectedCantinaName($formData['cantinas'] ?? [], $selectedCantina);
        $recipeAllergens = $this->buildRecipeAllergenMap($menusByDate);

        echo ViewHelper::render(__DIR__ . "/../views/pages/ejedilnik-weekly-print.php", [
            "days" => $calendarData,
            "menusByDate" => $menusByDate,
            "periodLabel" => $this->formatWeeklyPeriodLabel($rangeStart, $rangeEnd),
            "selectedCantinaName" => $selectedCantinaName,
            "recipeAllergens" => $recipeAllergens,
            "allergenLegend" => ErecipesModel::getAllAllergens(),
        ]);
    }

    private function exportMonthly(): void {
        $userId = $_SESSION['user'];
        $date = $_GET['date'] ?? date('Y-m-d');
        $timestamp = strtotime($date) ?: time();
        $rangeStart = date('Y-m-01', $timestamp);
        $rangeEnd = date('Y-m-t', $timestamp);
        $days = $this->getMonthPrintDays($date);

        $selectedCantina = isset($_GET['cantina']) && $_GET['cantina'] !== '' ? (int)$_GET['cantina'] : null;
        $menusByDate = EjedilnikModel::getMenusForRange($rangeStart, $rangeEnd, $_SESSION["org"], $selectedCantina);
        $formData = EjedilnikModel::getFormData($userId);
        $selectedCantinaName = $this->getSelectedCantinaName($formData['cantinas'] ?? [], $selectedCantina);
        $recipeAllergens = $this->buildRecipeAllergenMap($menusByDate);

        echo ViewHelper::render(__DIR__ . "/../views/pages/ejedilnik-monthly-print.php", [
            "days" => $days,
            "menusByDate" => $menusByDate,
            "periodLabel" => $this->getMonthTitle($date),
            "selectedCantinaName" => $selectedCantinaName,
            "recipeAllergens" => $recipeAllergens,
            "allergenLegend" => ErecipesModel::getAllAllergens(),
        ]);
    }

    private function showCalendar(): void {
        $userId = $_SESSION['user'];
        $viewType = $_GET['view'] ?? 'week';
        $date = $_GET['date'] ?? date('Y-m-d');
        $today = new DateTime();
        $startOfWeek = (clone $today)->modify('monday this week')->format('Y-m-d');
        $endOfWeek = (clone $today)->modify('sunday this week')->format('Y-m-d');

        $calendarData = ($viewType === 'month') ? $this->getMonthCalendarData($date) : $this->getWeekCalendarData($date);

        if ($viewType === 'month') {
            $viewTitle = $this->getMonthTitle($date);
        } else {
            $weekStart = (new DateTime($date))->modify('monday this week');
            $weekEnd   = (clone $weekStart)->modify('+4 days'); // Friday
            $isCurrentWeek = $weekStart->format('Y-m-d') === $startOfWeek;
            $viewTitle = $isCurrentWeek
                ? 'Tekoči teden'
                : $weekStart->format('j.n.') . ' - ' . $weekEnd->format('j.n.');
        }
        $menuData = EjedilnikModel::getMenuData($calendarData, $viewType);
        $formData = EjedilnikModel::getFormData($userId);

        $errorMessages = [];
        if (isset($_GET['errors'])) {
            $errorMessages = explode('|', htmlspecialchars(urldecode($_GET['errors'])));
        }

        // Determine fetch range (entire visible month or the single week)
        if ($viewType === 'month') {
            // calendarData is an array of weeks, each week is an array of days
            $minDate = null;
            $maxDate = null;
            foreach ($calendarData as $week) {
                foreach ($week as $day) {
                    if (!is_array($day) || empty($day['date'])) continue;
                    $d = $day['date'];
                    if ($minDate === null || $d < $minDate) $minDate = $d;
                    if ($maxDate === null || $d > $maxDate) $maxDate = $d;
                }
            }
            $rangeStart = $minDate ?: $startOfWeek;
            $rangeEnd   = $maxDate ?: $endOfWeek;
        } else {
            // week view: calendarData is a flat list of days
            $rangeStart = $calendarData[0]['date'] ?? $startOfWeek;
            $rangeEnd   = end($calendarData)['date'] ?? $endOfWeek;
            reset($calendarData); // undo end()
        }

        $selectedCantina = isset($_GET['cantina']) && !empty($_GET['cantina']) ? (int)$_GET['cantina'] : null;
        $menusByDate = EjedilnikModel::getMenusForRange($rangeStart, $rangeEnd, $_SESSION["org"], $selectedCantina);
        $savedRecipes = $this->getSavedRecipes($userId);

        echo ViewHelper::render(__DIR__ . "/../views/pages/ejedilnik.php", [
            "calendarData" => $calendarData,
            "menuData" => $menuData,
            "viewType" => $viewType,
            "viewTitle" => $viewTitle,
            "currentDate" => $date,
            "formData" => $formData,
            "errorMessages" => $errorMessages,
            'menusByDate' => $menusByDate,
            'savedRecipes' => $savedRecipes,
            'selectedCantina' => $selectedCantina
        ]);
    }

    private function getSelectedCantinaName(array $cantinas, ?int $selectedCantina): string {
        if ($selectedCantina === null) {
            return 'Vse delilnice';
        }

        foreach ($cantinas as $cantina) {
            if ((int)($cantina['id'] ?? 0) === $selectedCantina) {
                return (string)($cantina['name'] ?? 'Izbrana delilnica');
            }
        }

        return 'Izbrana delilnica';
    }

    private function formatWeeklyPeriodLabel(string $rangeStart, string $rangeEnd): string {
        $start = strtotime($rangeStart) ?: time();
        $end = strtotime($rangeEnd) ?: $start;

        return date('j. n.', $start) . ' - ' . date('j. n. Y', $end);
    }

    private function buildRecipeAllergenMap(array $menusByDate): array {
        $recipeIds = [];

        foreach ($menusByDate as $dayMeals) {
            foreach ($dayMeals as $mealData) {
                foreach (($mealData['list'] ?? []) as $menuEntry) {
                    foreach (explode(',', (string)($menuEntry['recipe_ids'] ?? '')) as $recipeId) {
                        $recipeId = (int)trim($recipeId);
                        if ($recipeId > 0) {
                            $recipeIds[$recipeId] = true;
                        }
                    }
                }
            }
        }

        $allergenMap = [];
        foreach (array_keys($recipeIds) as $recipeId) {
            $allergenMap[$recipeId] = array_values(array_unique(array_filter(array_map(
                static fn(array $allergen): int => (int)($allergen['id'] ?? 0),
                ErecipesModel::getAllergensForRecipe((int)$recipeId)
            ))));
        }

        return $allergenMap;
    }

    public function getSavedRecipes(int $userId): array {
        $recipes = ErecipesModel::getSavedRecipes($userId);

        // Add allergens to each recipe
        foreach ($recipes as &$recipe) {
            $recipe['allergens'] = ErecipesModel::getAllergensForRecipe((int)$recipe['id']);
        }

        return $recipes;
    }

    private function handleCreateMenu(): void {
        $formData = $this->getCreateFormData();
        $errors = $this->validateCreateForm($formData);

        if (!empty($errors)) {
            $errorString = urlencode(implode('|', $errors));
            header("Location: " . BASE_URL . "e-jedilnik?errors=" . $errorString);
            exit();
        }

        $formData['user_id'] = $_SESSION['user'] ?? null;
        $success = EjedilnikModel::saveMenu($formData);

        $redirect = $this->buildMenuRedirectUrl();

        if ($success == 1) {
            header("Location: {$redirect}&success=1");
        } else if ($success == 2) {
            header("Location: {$redirect}&errors=" . urlencode("Meni ze obstaja"));
        } else {
            header("Location: {$redirect}&errors=" . urlencode("Napaka pri shranjevanju jedilnika."));
        }

        exit();
    }

    private function handleUpdateMenu(): void {
        $menuId = $_POST['menu_id'] ?? null;
        if (!$menuId) {
            header("Location: " . BASE_URL . "e-jedilnik?errors=" . urlencode("Menu ID je obvezen."));
            exit();
        }

        $formData = $this->getCreateFormData();
        $formData['menu_id'] = $menuId;
        $errors = $this->validateCreateForm($formData);

        if (!empty($errors)) {
            $errorString = urlencode(implode('|', $errors));
            header("Location: " . BASE_URL . "e-jedilnik?errors=" . $errorString);
            exit();
        }

        $success = EjedilnikModel::updateMenu($formData);

        $redirect = $this->buildMenuRedirectUrl();

        if ($success) {
            header("Location: {$redirect}&success=1");
        } else {
            header("Location: {$redirect}&errors=" . urlencode("Napaka pri posodabljanju jedilnika."));
        }

        exit();
    }

    private function apiSaveMenu(): void {
        header('Content-Type: application/json; charset=utf-8');

        $formData = $this->getCreateFormData();
        $errors = $this->validateCreateForm($formData);

        if (!empty($errors)) {
            echo json_encode([
                'success' => false,
                'message' => implode(' ', $errors),
                'errors' => $errors
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if (!empty($_POST['menu_id'])) {
            $formData['menu_id'] = $_POST['menu_id'];
            $success = EjedilnikModel::updateMenu($formData);

            echo json_encode([
                'success' => (bool)$success,
                'message' => $success ? 'Meni je bil uspešno posodobljen.' : 'Napaka pri posodabljanju jedilnika.'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $formData['user_id'] = $_SESSION['user'] ?? null;
        $success = EjedilnikModel::saveMenu($formData);

        if ($success === 1) {
            echo json_encode([
                'success' => true,
                'message' => 'Meni je bil uspešno shranjen.'
            ], JSON_UNESCAPED_UNICODE);
        } elseif ($success === 2) {
            echo json_encode([
                'success' => false,
                'code' => 'already_exists',
                'message' => 'Meni že obstaja.'
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Napaka pri shranjevanju jedilnika.'
            ], JSON_UNESCAPED_UNICODE);
        }

        exit();
    }

    private function handleDeleteMenu(): void {
        header('Content-Type: application/json');

        $menuId = $_POST['menu_id'] ?? null;
        $date = $_POST['date'] ?? null;
        $mealType = $_POST['meal_type'] ?? null;
        $cantinaId = $_POST['cantina_id'] ?? null;

        if (!$menuId || !$date || !$mealType || !$cantinaId) {
            echo json_encode(['success' => false, 'message' => 'Manjkajo obvezni podatki.']);
            exit();
        }

        $success = EjedilnikModel::deleteMenu($menuId, $date, $mealType, $cantinaId);

        if ($success) {
            echo json_encode(['success' => true, 'message' => 'Meni je bil uspešno izbrisan.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Napaka pri brisanju menija.']);
        }
        exit();
    }

    private function handleCopyMenus(): void {
        if (ob_get_level()) ob_clean();

        header('Content-Type: application/json; charset=utf-8');

        try {
            $dataJson = $_POST['data'] ?? null;

            if (!$dataJson) {
                echo json_encode(['success' => false, 'message' => 'Manjkajo podatki za kopiranje.']);
                exit();
            }

            $data = json_decode($dataJson, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("[handleCopyMenus] JSON decode error: " . json_last_error_msg());
                echo json_encode(['success' => false, 'message' => 'Napaka pri branju podatkov: ' . json_last_error_msg()]);
                exit();
            }

            if (!$data || !isset($data['sources']) || !isset($data['targets'])) {
                error_log("[handleCopyMenus] Invalid data structure: " . print_r($data, true));
                echo json_encode(['success' => false, 'message' => 'Neveljavni podatki za kopiranje.']);
                exit();
            }

            $sources = $data['sources'];
            $targets = $data['targets'];
            $selectionType = $data['selectionType'] ?? 'menu';

            if (empty($sources)) {
                echo json_encode(['success' => false, 'message' => 'Izberi jedilnike za kopiranje.']);
                exit();
            }

            if (empty($targets)) {
                echo json_encode(['success' => false, 'message' => 'Izberi cilje za kopiranje.']);
                exit();
            }

            $orgId = $_SESSION['org'] ?? null;
            $result = EjedilnikModel::copyMenus($sources, $targets, $selectionType, $orgId);

            $copied = $result['copied'] ?? 0;
            $alreadyExists = $result['already_exists'] ?? 0;
            $failed = $result['failed'] ?? 0;
            $processed = $result['processed'] ?? 0;

            if ($copied > 0 || ($alreadyExists > 0 && $failed === 0)) {
                $message = '';
                if ($copied > 0 && $alreadyExists > 0) {
                    $message = "Uspešno kopirano {$copied} jedilnikov. {$alreadyExists} jedilnikov že obstaja na izbranem mestu.";
                } elseif ($copied > 0) {
                    $message = "Uspešno kopirano {$copied} jedilnikov.";
                } elseif ($alreadyExists > 0) {
                    $message = "Vsi jedilniki že obstajajo na izbranem mestu.";
                }

                echo json_encode([
                    'success' => true,
                    'message' => $message,
                    'copied' => $copied,
                    'already_exists' => $alreadyExists,
                    'failed' => $failed
                ]);
            } else {
                $message = 'Ni bilo mogoče kopirati jedilnikov.';
                if ($alreadyExists > 0) {
                    $message .= " Nekateri jedilniki že obstajajo.";
                }
                if ($failed > 0) {
                    $message .= " Nekateri jedilniki niso bili kopirani zaradi napake.";
                }

                echo json_encode([
                    'success' => false,
                    'message' => $message,
                    'copied' => $copied,
                    'already_exists' => $alreadyExists,
                    'failed' => $failed
                ]);
            }
        } catch (Exception $e) {
            error_log("[handleCopyMenus] Exception: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            echo json_encode(['success' => false, 'message' => 'Napaka pri kopiranju: ' . $e->getMessage()]);
        }
        exit();
    }

    private function getCreateFormData(): array {
        return [
            "date" => $_POST["date"] ?? "",
            "menu_option" => $_POST["menu_option"] ?? "",
            "meal_period" => $_POST["meal_period"] ?? "",
            "cantina_id" => $_POST["cantina"] ?? "",
            "glavna_jed" => $_POST["glavna_jed"] ?? "",
            "priloga" => $_POST["priloga"] ?? "",
            "solata" => $_POST["solata"] ?? "",
            "predjed" => $_POST["predjed"] ?? "",
            "sladica" => $_POST["sladica"] ?? "",
            "snack_recipes" => array_values(array_filter(array_map('trim', (array)($_POST["snack_recipes"] ?? []))))
        ];
    }

    private function validateCreateForm(array $data): array {
        $errors = [];
        $isSnackMeal = $this->isSnackMealPeriod((string)($data['meal_period'] ?? ''));

        if (empty($data['date'])) {
            $errors[] = "Datum je obvezen.";
        }
        if (empty($data['menu_option'])) {
            $errors[] = "Tip menija je obvezen.";
        }
        if (empty($data['meal_period'])) {
            $errors[] = "Tip obroka je obvezen.";
        }

        if ($isSnackMeal && empty($data['snack_recipes'])) {
            $errors[] = "Za malico dodaj vsaj eno jed.";
        }

        if (!$isSnackMeal && empty($data['glavna_jed'])) {
            $errors[] = "Glavna jed je obvezna.";
        }

        if ($isSnackMeal) {
            $seenSnackRecipes = [];
            foreach ($data['snack_recipes'] as $recipeId) {
                if (!ctype_digit((string)$recipeId)) {
                    $errors[] = "Izbrana jed za malico ni veljavna.";
                    continue;
                }

                if (isset($seenSnackRecipes[$recipeId])) {
                    $errors[] = "Ista jed je pri malici izbrana večkrat.";
                    break;
                }
                $seenSnackRecipes[$recipeId] = true;

                $recipe = ErecipesModel::getRecipeById((int)$recipeId);
                if (empty($recipe)) {
                    $errors[] = "Izbrana jed za malico ne obstaja več.";
                    continue;
                }

                if (!ErecipesModel::recipeMatchesMenuMealPeriod($recipe, (int)$data['meal_period'])) {
                    $errors[] = sprintf('Recept "%s" ne spada v izbran tip obroka.', $recipe['name'] ?? ('ID ' . $recipeId));
                    break;
                }
            }

            return $errors;
        }

        $dishLabels = [
            'predjed' => 'Predjed',
            'glavna_jed' => 'Glavna jed',
            'priloga' => 'Priloga',
            'solata' => 'Solata',
            'sladica' => 'Sladica'
        ];
        $seenRecipes = [];

        foreach ($dishLabels as $field => $label) {
            $recipeId = trim((string)($data[$field] ?? ''));
            if ($recipeId === '') {
                continue;
            }

            if (!isset($seenRecipes[$recipeId])) {
                $seenRecipes[$recipeId] = $label;
                continue;
            }

            $errors[] = sprintf(
                'Isti recept je izbran večkrat (%s in %s). Za vsako polje izberi drug recept.',
                $seenRecipes[$recipeId],
                $label
            );
            break;
        }

        $categoryErrors = $this->validateSelectedRecipeCategories($data);
        if (!empty($categoryErrors)) {
            $errors = array_merge($errors, $categoryErrors);
        }

        return $errors;
    }

    private function isSnackMealPeriod(string $mealPeriodId): bool {
        if ($mealPeriodId === '' || !ctype_digit((string)$mealPeriodId)) {
            return false;
        }

        foreach (EjedilnikModel::getMealTypesFromDb() as $period) {
            if ((int)($period['id'] ?? 0) !== (int)$mealPeriodId) {
                continue;
            }

            $name = mb_strtolower(trim((string)($period['name'] ?? '')), 'UTF-8');
            return in_array($name, ['malica', 'popoldanska malica'], true);
        }

        return false;
    }

    private function validateSelectedRecipeCategories(array $data): array {
        $errors = [];
        $expectedCategories = [
            'predjed' => 1,
            'glavna_jed' => 2,
            'priloga' => 3,
            'solata' => 4,
            'sladica' => 5,
        ];
        $fieldLabels = [
            'predjed' => 'Predjed',
            'glavna_jed' => 'Glavna jed',
            'priloga' => 'Priloga',
            'solata' => 'Solata',
            'sladica' => 'Sladica',
        ];

        foreach ($expectedCategories as $field => $expectedCategoryId) {
            $recipeId = (int)($data[$field] ?? 0);
            if ($recipeId <= 0) {
                continue;
            }

            $recipe = ErecipesModel::getRecipeById($recipeId);
            if (empty($recipe)) {
                $errors[] = sprintf('Izbran recept za polje "%s" ne obstaja več.', $fieldLabels[$field]);
                continue;
            }

            $actualCategoryId = (int)($recipe['category_id'] ?? 0);
            if ($actualCategoryId !== $expectedCategoryId) {
                $errors[] = sprintf(
                    'Recept "%s" ne spada v polje "%s".',
                    $recipe['name'] ?? ('ID ' . $recipeId),
                    $fieldLabels[$field]
                );
            }
        }

        return $errors;
    }

    private function getWeekCalendarData(string $date): array {
        $currentWeek = [];
        $timestamp = strtotime($date);
        $monday = strtotime('monday this week', $timestamp);

        for ($i = 0; $i < 5; $i++) {
            $day = strtotime("+$i day", $monday);
            $currentWeek[] = [
                'date' => date('Y-m-d', $day),
                'day_name' => $this->getSlovenianDayName(date('N', $day)),
                'day_short' => $this->getSlovenianDayShort(date('N', $day)),
                'day_number' => date('j', $day),
                'month' => $this->getSlovenianMonth(date('n', $day)),
                'is_today' => date('Y-m-d', $day) === date('Y-m-d')
            ];
        }

        return $currentWeek;
    }

    private function getMonthCalendarData(string $date): array {
        $timestamp = strtotime($date) ?: time();
        $year = date('Y', $timestamp);
        $month = date('n', $timestamp);
        $firstDay = strtotime("$year-$month-01");
        $lastDay = strtotime(date('Y-m-t', $timestamp));
        $firstMonday = (date('N', $firstDay) == 1)
            ? $firstDay
            : strtotime('monday this week', $firstDay);
        $lastSunday = (date('N', $lastDay) == 7)
            ? $lastDay
            : strtotime('sunday this week', $lastDay);

        $monthData = [];
        for ($weekStart = $firstMonday; $weekStart <= $lastSunday; $weekStart = strtotime('+1 week', $weekStart)) {
            $weekData = [];
            for ($day = 0; $day < 5; $day++) {
                $currentDay = strtotime("+$day day", $weekStart);
                $dayMonth = date('n', $currentDay);

                $weekData[] = [
                    'date' => date('Y-m-d', $currentDay),
                    'day_name' => $this->getSlovenianDayName(date('N', $currentDay)),
                    'day_short' => $this->getSlovenianDayShort(date('N', $currentDay)),
                    'day_number' => date('j', $currentDay),
                    'month' => $this->getSlovenianMonth($dayMonth),
                    'is_today' => date('Y-m-d', $currentDay) === date('Y-m-d'),
                    'is_current_month' => $dayMonth == $month,
                    'is_other_month' => $dayMonth != $month
                ];
            }
            $monthData[] = $weekData;
        }

        return $monthData;
    }

    private function getMonthPrintDays(string $date): array {
        $timestamp = strtotime($date) ?: time();
        $monthStart = strtotime(date('Y-m-01', $timestamp));
        $monthEnd = strtotime(date('Y-m-t', $timestamp));
        $days = [];

        for ($day = $monthStart; $day <= $monthEnd; $day = strtotime('+1 day', $day)) {
            if ((int)date('N', $day) > 5) {
                continue;
            }

            $days[] = [
                'date' => date('Y-m-d', $day),
                'day_name' => $this->getSlovenianDayName(date('N', $day)),
                'day_short' => $this->getSlovenianDayShort(date('N', $day)),
                'day_number' => date('j', $day),
                'month' => $this->getSlovenianMonth(date('n', $day)),
                'is_today' => date('Y-m-d', $day) === date('Y-m-d'),
            ];
        }

        return $days;
    }

    private function getMonthTitle(string $date): string {
        $timestamp = strtotime($date);
        $month = $this->getSlovenianMonth(date('n', $timestamp));
        $year = date('Y', $timestamp);
        return ucfirst($month) . " " . $year;
    }

    private function isPostRequest(): bool {
        return $_SERVER["REQUEST_METHOD"] === "POST";
    }

    private function getSlovenianDayName($dayNumber): string {
        return [
            1 => 'Ponedeljek',
            2 => 'Torek',
            3 => 'Sreda',
            4 => 'Četrtek',
            5 => 'Petek'
        ][$dayNumber] ?? '';
    }

    private function getSlovenianDayShort($dayNumber): string {
        return [
            1 => 'PON',
            2 => 'TOR',
            3 => 'SRE',
            4 => 'ČET',
            5 => 'PET'
        ][$dayNumber] ?? '';
    }

    private function getSlovenianMonth($monthNumber): string {
        return [
            1 => 'januar',
            2 => 'februar',
            3 => 'marec',
            4 => 'april',
            5 => 'maj',
            6 => 'junij',
            7 => 'julij',
            8 => 'avgust',
            9 => 'september',
            10 => 'oktober',
            11 => 'november',
            12 => 'december'
        ][$monthNumber] ?? '';
    }

    public function apiRecipe(): void {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $id = isset($_REQUEST['id']) && ctype_digit((string)$_REQUEST['id'])
                ? (int)$_REQUEST['id'] : 0;

            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'BAD_ID']);
                return;
            }

            $payload = EjedilnikModel::getRecipePayloadForModal($id);
            if (!$payload) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'RECIPE_NOT_FOUND']);
                return;
            }

            echo json_encode(['success' => true, 'data' => $payload], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'EXCEPTION', 'message' => $e->getMessage()]);
        }
    }

    public function getRecipePayload(int $recipeId): ?array {
        return EjedilnikModel::getRecipePayloadForModal($recipeId);
    }

    /**
     * API endpoint: Check menu guidelines for a specific month
     *
     * Expected POST parameters:
     * - year: int (e.g., 2025)
     * - month: int (1-12)
     * - ajax: string ('check_guidelines')
     *
     * Returns JSON with:
     * - is_valid: bool
     * - warnings: array of warning messages
     * - energy_violations: array of days with energy issues
     * - kosilo_frequency: array of lunch food group checks
     * - ostalo_frequency: array of other meals food group checks
     * - summary_message: string
     */
    public function apiCheckGuidelines(): void {
        // Suppress any warnings/notices for clean JSON output
        error_reporting(E_ERROR | E_PARSE);

        // Clear any output buffer and suppress warnings to ensure clean JSON
        if (ob_get_level()) ob_clean();

        header('Content-Type: application/json; charset=utf-8');

        try {
            // Validate input
            $view = $_POST['view'] ?? 'month';
            $year = isset($_POST['year']) && is_numeric($_POST['year']) ? (int)$_POST['year'] : null;
            $month = isset($_POST['month']) && is_numeric($_POST['month']) ? (int)$_POST['month'] : null;

            if (!$year || !$month || $month < 1 || $month > 12) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'BAD_REQUEST',
                    'message' => 'Nedeljaven parameter leto ali mesec.'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            // For week view, get date range
            $startDate = null;
            $endDate = null;
            if ($view === 'week') {
                $startDate = $_POST['start_date'] ?? null;
                $endDate = $_POST['end_date'] ?? null;

                if (!$startDate || !$endDate) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'error' => 'BAD_REQUEST',
                        'message' => 'Za tedenski prikaz sta potrebna start_date in end_date.'
                    ], JSON_UNESCAPED_UNICODE);
                    return;
                }
            }

            // Get organization ID from session
            $organizationId = $_SESSION['org'] ?? null;
            if (!$organizationId) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'error' => 'NO_ORGANIZATION',
                    'message' => 'Organizacija ni najdena v seji.'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            // Keep organization ID as string (it's a hash like '6d038898cf93eebe3749f2c36ab28f8f')
            // Do NOT cast to int - that would make it 0!

            // Fetch menus based on view type
            if ($view === 'week') {
                // For week view, use custom date range
                $allMenus = GuidelinesDB::getMenusWithFoodGroups($startDate, $endDate, $organizationId);
            } else {
                // For month view, use full month
                $allMenus = GuidelinesDB::getMonthMenusWithFoodGroups($year, $month, $organizationId);
            }

            if (empty($allMenus)) {
                $periodName = $view === 'week' ? 'teden' : 'mesec';
                echo json_encode([
                    'success' => true,
                    'is_valid' => false,
                    'view' => $view,
                    'warnings' => [[
                        'type' => 'no_data',
                        'message' => "Za izbran $periodName ni najdenih jedilnikov."
                    ]],
                    'summary_message' => 'Ni podatkov za preverjanje smernic.'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            // Check completeness based on view type
            // BUT DON'T stop validation - just track completeness info
            if ($view === 'month') {
                // For month view, check if all weekdays have meals
                // But continue with validation regardless (same as weekly view)
                $completenessCheck = $this->checkMonthCompleteness($allMenus, $year, $month);
                // Store completeness info but continue with validation
            } else {
                // For week view, check if all weekdays (Mon-Fri) in the week have meals
                // But DON'T stop validation - still validate whatever menus exist
                $completenessCheck = $this->checkWeekCompleteness($allMenus, $startDate, $endDate);
                // Store completeness info but continue with validation
            }

            // For WEEKLY view: Only check energy limits (not food group frequencies)
            // For MONTHLY view: Check both energy AND food group frequencies

            $validationResults = null;
            $allWarnings = [];

            if ($view === 'month') {
                // MONTH VIEW: Run food group frequency validation ONLY if month is complete
                // If incomplete, add a polite warning instead
                if ($completenessCheck['is_complete']) {
                    // Month is complete - run full frequency validation
                    $monthMenuData = $this->prepareMonthDataForValidation($allMenus);
                    $validationResults = Pogoji::checkMonthGuidelines($monthMenuData);
                    $allWarnings = $validationResults['warnings'];
                } else {
                    // Month is incomplete - add polite warning about missing meals
                    $allWarnings[] = [
                        'type' => 'incomplete_month_info',
                        'message' => 'Nekateri dnevi še nimajo vpisanih obrokov. Preverjanje frekvence skupin živil bo na voljo, ko bodo vsi delovni dnevi izpolnjeni.',
                        'missing_days' => $completenessCheck['missing_days'],
                        'severity' => 'info'
                    ];
                    // Initialize empty validation results
                    $validationResults = [
                        'is_valid' => false, // Not valid because incomplete
                        'warnings' => [],
                        'kosilo_frequency' => [],
                        'ostalo_frequency' => [],
                        'energy_violations' => []
                    ];
                }
            }

            // Run per-day and per-menu energy validation (for both views)
            // Get date range for energy calculation
            if ($view === 'week') {
                $energyStartDate = $startDate;
                $energyEndDate = $endDate;
            } else {
                $energyStartDate = sprintf('%04d-%02d-01', $year, $month);
                $energyEndDate = date('Y-m-t', strtotime($energyStartDate));
            }

            // Get daily menus with nutrition data (grouped by date)
            $menusByDate = GuidelinesDB::getDailyMenusWithNutrition($energyStartDate, $energyEndDate, $organizationId);

            // Validate using hierarchical method (day > menus)
            $dailyEnergyValidation = Pogoji::validateDailyMenusHierarchical($menusByDate);

            // Add per-day energy violations to warnings
            $energyViolationsByDay = [];
            if (isset($dailyEnergyValidation['has_violations']) && $dailyEnergyValidation['has_violations']) {
                foreach ($dailyEnergyValidation['days'] as $date => $dayData) {
                    if (!$dayData['is_valid']) {
                        // Add each violation as a warning
                        foreach ($dayData['violations'] as $violation) {
                            $allWarnings[] = $violation;
                        }

                        // Track which days have violations
                        $energyViolationsByDay[$date] = $dayData['violations'];
                    }
                }
            }

            // Overall validity
            $hasEnergyViolations = isset($dailyEnergyValidation['has_violations']) && $dailyEnergyValidation['has_violations'];

            if ($view === 'week') {
                // For weekly view: only energy matters
                $isValid = !$hasEnergyViolations;
            } else {
                // For monthly view: both frequency AND energy must be valid
                $isValid = $validationResults['is_valid'] && !$hasEnergyViolations;
            }

            // Calculate menu compliance stats for simple summary
            $totalMenus = 0;
            $validMenus = 0;
            foreach ($dailyEnergyValidation['days'] as $dayData) {
                if (isset($dayData['menus'])) {
                    foreach ($dayData['menus'] as $menu) {
                        $totalMenus++;
                        if ($menu['is_valid']) {
                            $validMenus++;
                        }
                    }
                }
            }

            // Return results
            echo json_encode([
                'success' => true,
                'view' => $view,
                'is_valid' => $isValid,
                'warnings' => $allWarnings,
                'energy_violations' => $validationResults['energy_violations'] ?? [],
                'energy_violations_by_day' => $energyViolationsByDay,
                'daily_energy_data' => $dailyEnergyValidation['days'] ?? null,
                'kosilo_frequency' => $validationResults['kosilo_frequency'] ?? [],
                'ostalo_frequency' => $validationResults['ostalo_frequency'] ?? [],
                'menu_compliance' => [
                    'valid_menus' => $validMenus,
                    'total_menus' => $totalMenus,
                    'percentage' => $totalMenus > 0 ? round(($validMenus / $totalMenus) * 100, 1) : 0
                ],
                'summary_message' => $isValid
                    ? ($view === 'week' ? 'Teden je skladen z energijskimi smernicami' : 'Jedilnik je skladen s vsemi smernicami')
                    : ($view === 'week' ? 'Teden ni skladen z energijskimi smernicami' : 'Jedilnik ni v celoti skladen s smernicami'),
                'debug' => [
                    'total_menus' => count($allMenus),
                    'year' => $year,
                    'month' => $month,
                    'view' => $view,
                    'start_date' => $startDate ?? null,
                    'end_date' => $endDate ?? null,
                    'energy_start_date' => $energyStartDate,
                    'energy_end_date' => $energyEndDate
                ]
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            http_response_code(500);
            error_log("Error in apiCheckGuidelines: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'error' => 'EXCEPTION',
                'message' => 'Prišlo je do napake pri preverjanju smernic.',
                'details' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * API endpoint to check daily energy for current week
     * POST /e-jedilnik?ajax=check_daily_energy
     *
     * Returns per-day energy validation with meal averages
     */
    public function apiCheckDailyEnergy(): void {
        // Clear any output buffer to ensure clean JSON
        if (ob_get_level()) ob_clean();

        header('Content-Type: application/json; charset=utf-8');

        try {
            // Get current week date range
            $view = $_POST['view'] ?? 'week';
            $year = (int)($_POST['year'] ?? date('Y'));
            $month = (int)($_POST['month'] ?? date('n'));

            // Calculate date range based on view
            if ($view === 'week') {
                $startDate = $_POST['start_date'] ?? null;
                $endDate = $_POST['end_date'] ?? null;

                if (!$startDate || !$endDate) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'error' => 'MISSING_DATES',
                        'message' => 'start_date and end_date are required for week view'
                    ], JSON_UNESCAPED_UNICODE);
                    return;
                }
            } else {
                // Month view
                $startDate = sprintf('%04d-%02d-01', $year, $month);
                $endDate = date('Y-m-t', strtotime($startDate));
            }

            // Get organization ID
            $organizationId = $_SESSION['org'] ?? null;

            if (!$organizationId) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'NO_ORGANIZATION',
                    'message' => 'Organizacija ni bila najdena v seji.'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            // Fetch menus for date range with nutrition data
            $menusByDate = GuidelinesDB::getDailyMenusWithNutrition($startDate, $endDate, $organizationId);

            // Validate each day
            $dailyValidations = [];

            foreach ($menusByDate as $date => $dayMenus) {
                $validation = Pogoji::validateDailyEnergy($dayMenus);
                $validation['date'] = $date;
                $dailyValidations[$date] = $validation;
            }

            // Return results
            echo json_encode([
                'success' => true,
                'view' => $view,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'daily_validations' => $dailyValidations,
                'debug' => [
                    'total_days' => count($dailyValidations),
                    'total_menus' => array_sum(array_map('count', $menusByDate))
                ]
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            http_response_code(500);
            error_log("Error in apiCheckDailyEnergy: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'error' => 'EXCEPTION',
                'message' => 'Prišlo je do napake pri preverjanju dnevne energije.',
                'details' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Check if all weekdays in the month have at least one meal
     *
     * @param array $allMenus All menus for the month
     * @param int $year Year
     * @param int $month Month
     * @return array ['is_complete' => bool, 'missing_days' => array]
     */
    private function checkMonthCompleteness(array $allMenus, int $year, int $month): array {
        // Get all weekdays in the month
        $weekdays = [];
        $firstDay = new DateTime("$year-$month-01");
        $lastDay = new DateTime($firstDay->format('Y-m-t'));

        $current = clone $firstDay;
        while ($current <= $lastDay) {
            $dayOfWeek = (int)$current->format('N'); // 1 (Monday) to 7 (Sunday)
            if ($dayOfWeek >= 1 && $dayOfWeek <= 5) { // Monday to Friday
                $weekdays[] = $current->format('Y-m-d');
            }
            $current->modify('+1 day');
        }

        // Get days that have menus
        $daysWithMenus = array_unique(array_column($allMenus, 'date'));

        // Find missing days
        $missingDays = array_diff($weekdays, $daysWithMenus);

        return [
            'is_complete' => empty($missingDays),
            'missing_days' => array_values($missingDays),
            'total_weekdays' => count($weekdays),
            'days_with_menus' => count($daysWithMenus)
        ];
    }

    /**
     * Check if all weekdays in a week have at least one meal
     *
     * @param array $allMenus All menus for the week
     * @param string $startDate Week start date (YYYY-MM-DD)
     * @param string $endDate Week end date (YYYY-MM-DD)
     * @return array ['is_complete' => bool, 'missing_days' => array]
     */
    private function checkWeekCompleteness(array $allMenus, string $startDate, string $endDate): array {
        // Get all weekdays in the week range
        $weekdays = [];
        $current = new DateTime($startDate);
        $end = new DateTime($endDate);

        while ($current <= $end) {
            $dayOfWeek = (int)$current->format('N'); // 1 (Monday) to 7 (Sunday)
            if ($dayOfWeek >= 1 && $dayOfWeek <= 5) { // Monday to Friday
                $weekdays[] = $current->format('Y-m-d');
            }
            $current->modify('+1 day');
        }

        // Get days that have menus
        $daysWithMenus = array_unique(array_column($allMenus, 'date'));

        // Find missing days
        $missingDays = array_diff($weekdays, $daysWithMenus);

        return [
            'is_complete' => empty($missingDays),
            'missing_days' => array_values($missingDays),
            'total_weekdays' => count($weekdays),
            'days_with_menus' => count($daysWithMenus)
        ];
    }

    /**
     * Prepare month data in format expected by Pogoji::checkMonthGuidelines()
     *
     * @param array $allMenus Raw menu data from GuidelinesDB
     * @return array Formatted data grouped by date with nutritional info
     */
    private function prepareMonthDataForValidation(array $allMenus): array {
        $monthData = [];

        foreach ($allMenus as $menu) {
            $date = $menu['date'];
            $mealPeriod = $menu['meal_period'];

            if (!isset($monthData[$date])) {
                $monthData[$date] = [
                    'date' => $date,
                    'meals' => [],
                    'total_energy_kcal' => 0
                ];
            }

            // Add meal to the date
            if (!isset($monthData[$date]['meals'][$mealPeriod])) {
                $monthData[$date]['meals'][$mealPeriod] = [];
            }

            // Calculate energy for this menu
            $recipeIds = !empty($menu['recipe_ids']) ? explode(',', $menu['recipe_ids']) : [];
            $menuEnergy = 0;

            foreach ($recipeIds as $recipeId) {
                if (!empty($recipeId)) {
                    $nutrition = EjedilnikModel::getRecipeNutrition((int)$recipeId);
                    $menuEnergy += $nutrition['energy_kcal'] ?? 0;
                }
            }

            // Add to meal data
            $monthData[$date]['meals'][$mealPeriod][] = [
                'menu_id' => $menu['menu_id'],
                'energy_kcal' => $menuEnergy,
                'food_groups' => !empty($menu['food_group_slugs']) ? explode(',', $menu['food_group_slugs']) : [],
                'food_subgroups' => !empty($menu['food_subgroup_slugs']) ? explode(',', $menu['food_subgroup_slugs']) : []
            ];

            // Add to total daily energy
            $monthData[$date]['total_energy_kcal'] += $menuEnergy;
        }

        return $monthData;
    }

    private function buildMenuRedirectUrl(): string {
        $params = [
            'view' => $_POST['view'] ?? $_GET['view'] ?? 'week',
            'date' => $_POST['calendar_date'] ?? $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d'),
        ];

        $cantina = $_POST['selected_cantina'] ?? $_GET['cantina'] ?? '';
        if ($cantina !== '') {
            $params['cantina'] = $cantina;
        }

        return BASE_URL . "e-jedilnik?" . http_build_query($params);
    }
}
