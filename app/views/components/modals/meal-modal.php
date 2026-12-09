<?php
/**
 * Meal Modal Component
 *
 * Reusable modal component for creating, editing, and viewing menu meals
 * Used on: ejedilnik.php (e-Jedilnik page)
 *
 * @param array $modalConfig Configuration options:
 *   - modalId (string) - Unique modal ID (default: 'createMenuModal')
 *   - formData (array) - Menu options, meal periods, cantinas
 *   - savedRecipes (array) - Recipe list for dish selectors
 *   - showNutritionCalculator (bool) - Show nutrition calculator (default: true)
 *   - calculatorId (string) - Nutrition calculator ID (default: 'menu-nutrition-display')
 *   - calculatorTitle (string) - Nutrition calculator title (default: 'Hranilna vrednost')
 *   - calculatorSubtitle (string) - Nutrition calculator subtitle (default: 'Izračunano na podlagi receptov')
 *   - formAction (string) - Form submission action URL (default: BASE_URL . 'e-jedilnik')
 *
 * Usage:
 *   include __DIR__ . '/../../components/modals/meal-modal.php';
 *   renderMealModal([
 *       'modalId' => 'createMenuModal',
 *       'formData' => $formData,
 *       'savedRecipes' => $savedRecipes,
 *       'showNutritionCalculator' => true
 *   ]);
 *
 * Required CSS:
 *   The modal skin is centralized in /app/public/assets/css/style.css.
 *
 * Required JavaScript:
 *   <script src="/app/public/assets/js/modals/meal-modal.js"></script>
 */

function prepareRecipes(array $savedRecipes, int $num): array {
    return array_values(array_filter($savedRecipes, static function ($recipe) use ($num) {
        return (int)($recipe['category_id'] ?? 0) === $num;
    }));
}

function recipeMealPeriodIds(array $recipe): array {
    if (!empty($recipe['meal_period_ids']) && is_array($recipe['meal_period_ids'])) {
        return array_values(array_map('intval', $recipe['meal_period_ids']));
    }

    $legacy = (int)($recipe['meal_period_id'] ?? 0);

    return $legacy > 0 ? [$legacy] : [];
}

function prepareRecipesByMealPeriod(array $savedRecipes, int $mealPeriodId): array {
    return array_values(array_filter($savedRecipes, static function ($recipe) use ($mealPeriodId) {
        return \App\Database\Repositories\ErecipesDB::recipeMatchesMenuMealPeriod(
            recipeMealPeriodIds($recipe),
            $mealPeriodId
        );
    }));
}

function renderRecipeOptionAttributes(array $recipe): string {
    $mealPeriodIds = recipeMealPeriodIds($recipe);
    $primaryMealPeriodId = $mealPeriodIds[0] ?? '';

    return sprintf(
        'data-category-id="%s" data-meal-period-id="%s" data-meal-period-ids=\'%s\' data-allergens=\'%s\'',
        htmlspecialchars((string)($recipe['category_id'] ?? '')),
        htmlspecialchars((string)$primaryMealPeriodId),
        htmlspecialchars(json_encode($mealPeriodIds, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'),
        htmlspecialchars(json_encode($recipe['allergens'] ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8')
    );
}

function renderMealModal($modalConfig = []) {
    // Extract configuration with defaults
    $modalId = $modalConfig['modalId'] ?? 'createMenuModal';
    $formData = $modalConfig['formData'] ?? [];
    $savedRecipes = $modalConfig['savedRecipes'] ?? [];
    $showNutritionCalculator = $modalConfig['showNutritionCalculator'] ?? true;
    $calculatorId = $modalConfig['calculatorId'] ?? 'menu-nutrition-display';
    $calculatorTitle = $modalConfig['calculatorTitle'] ?? 'Hranilna vrednost';
    $calculatorSubtitle = $modalConfig['calculatorSubtitle'] ?? 'Izračunano na podlagi receptov';
    $formAction = $modalConfig['formAction'] ?? (defined('BASE_URL') ? BASE_URL . 'e-jedilnik' : '/e-jedilnik');
    $variant = $modalConfig['variant'] ?? 'modal';

    if ($variant === 'inline') {
        $mealPeriods = $formData['meal_periods'] ?? [];
        $mealPeriodStepOrder = [
            'malica' => 0,
            'kosilo' => 1,
            'popoldanska malica' => 2,
        ];
        $sortMealPeriods = static function (array $periods) use ($mealPeriodStepOrder): array {
            usort($periods, static function ($a, $b) use ($mealPeriodStepOrder) {
                $aName = mb_strtolower(trim((string)($a['name'] ?? '')));
                $bName = mb_strtolower(trim((string)($b['name'] ?? '')));

                return ($mealPeriodStepOrder[$aName] ?? PHP_INT_MAX) <=> ($mealPeriodStepOrder[$bName] ?? PHP_INT_MAX);
            });

            return $periods;
        };
        $orderedMealPeriods = $sortMealPeriods($mealPeriods);
        $wizardMealPeriods = array_values(array_filter($orderedMealPeriods, static function ($period) {
            $periodName = mb_strtolower(trim((string)($period['name'] ?? '')));
            return in_array($periodName, ['malica', 'kosilo', 'popoldanska malica'], true);
        }));
        ?>

        <section id="<?= htmlspecialchars($modalId) ?>" class="ejedilnik-entry-view" data-inline-meal-form="true" style="display:none;">
            <form method="POST" action="<?= htmlspecialchars($formAction) ?>" id="menuForm" class="ejedilnik-entry-form">
                <input type="hidden" name="menu_id" id="menuIdField" value="">
                <input type="hidden" name="view" value="<?= htmlspecialchars($viewType ?? ($_GET['view'] ?? 'week')) ?>">
                <input type="hidden" name="calendar_date" value="<?= htmlspecialchars($currentDate ?? ($_GET['date'] ?? date('Y-m-d'))) ?>">
                <input type="hidden" name="selected_cantina" value="<?= htmlspecialchars((string)($selectedCantina ?? ($_GET['cantina'] ?? ''))) ?>">

                <div class="layout-vnos-ejedilnik">
                    <div class="card ejedilnik-entry-card">
                        <div class="card-header">
                            <div class="card-title meal-entry-title">Dodaj nov jedilnik</div>
                            <i class="fa-solid fa-ellipsis dot-menu" aria-hidden="true"></i>
                        </div>

                        <div class="card-body ejedilnik-entry-body">
                            <div class="form-row-4col ejedilnik-entry-top-row">
                                <div class="form-group">
                                    <label class="form-label" for="modalDate">Datum</label>
                                    <div class="input-icon-left">
                                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                        <input type="date" name="date" class="form-control" id="modalDate" required>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="modalMealType">Tip obroka</label>
                                    <select name="meal_period" class="form-control custom-select" id="modalMealType" required>
                                        <option value="">Izberi tip obroka</option>
                                        <?php foreach ($orderedMealPeriods as $period): ?>
                                            <option value="<?= htmlspecialchars($period['id']) ?>">
                                                <?= htmlspecialchars($period['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="menuOptionSelect">Izberi meni</label>
                                    <select name="menu_option" class="form-control custom-select" id="menuOptionSelect" required>
                                        <option value="">Izberi tip menija</option>
                                        <?php if (isset($formData['menu_options'])): ?>
                                            <?php foreach ($formData['menu_options'] as $type): ?>
                                                <option value="<?= htmlspecialchars($type['id']) ?>"><?= htmlspecialchars($type['name']) ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="cantinaSelect">Izberi delilnico</label>
                                    <select name="cantina" class="form-control custom-select" id="cantinaSelect" required>
                                        <option value="">Izberi delilnico</option>
                                        <?php if (isset($formData['cantinas'])): ?>
                                            <?php foreach ($formData['cantinas'] as $cantina): ?>
                                                <option value="<?= htmlspecialchars($cantina['id']) ?>" <?= !empty($cantina['is_selected']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($cantina['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="ejedilnik-dish-fields">
                                <div class="meal-dishes-header">
                                    <h3 class="modal-section-title">Vpiši jedi</h3>
                                </div>

                                <?php if (!empty($wizardMealPeriods)): ?>
                                    <div class="stepper meal-period-stepper" style="display:none;">
                                        <?php foreach ($wizardMealPeriods as $index => $period): ?>
                                            <?php $periodName = $period['name'] ?? ''; ?>
                                            <?php if ($index > 0): ?>
                                                <div class="step-line" aria-hidden="true"></div>
                                            <?php endif; ?>
                                            <div class="step" data-meal-step-id="<?= htmlspecialchars($period['id']) ?>">
                                                <div class="step-num"><?= $index + 1 ?></div>
                                                <span><?= htmlspecialchars($periodName) ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="snack-dish-fields" id="snackDishFields" style="display:none;"></div>

                                <div class="add-btn-wrapper snack-add-btn-wrapper" id="snackAddBtnWrapper" style="display:none;">
                                    <button type="button" class="btn-outline btn-add-snack-dish" id="addSnackDishBtn">
                                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                        Dodaj jed
                                    </button>
                                </div>

                                <div class="form-group form-group-sm">
                                    <label class="form-label" for="glavnaJedSelect">Glavna jed</label>
                                    <select name="glavna_jed" class="form-control custom-select" id="glavnaJedSelect">
                                        <option value="">Izberi...</option>
                                        <?php foreach (prepareRecipes($savedRecipes, 2) as $recipe): ?>
                                            <option value="<?= htmlspecialchars($recipe['id']) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                <?= htmlspecialchars($recipe['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group form-group-sm">
                                    <label class="form-label" for="prilogaSelect">Priloga</label>
                                    <select name="priloga" class="form-control custom-select" id="prilogaSelect">
                                        <option value="">Izberi...</option>
                                        <?php foreach (prepareRecipes($savedRecipes, 3) as $recipe): ?>
                                            <option value="<?= htmlspecialchars($recipe['id']) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                <?= htmlspecialchars($recipe['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group form-group-sm">
                                    <label class="form-label" for="solataSelect">Solata</label>
                                    <select name="solata" class="form-control custom-select" id="solataSelect">
                                        <option value="">Izberi...</option>
                                        <?php foreach (prepareRecipes($savedRecipes, 4) as $recipe): ?>
                                            <option value="<?= htmlspecialchars($recipe['id']) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                <?= htmlspecialchars($recipe['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group form-group-sm">
                                    <label class="form-label" for="predjedSelect">Predjed</label>
                                    <select name="predjed" class="form-control custom-select" id="predjedSelect">
                                        <option value="">Izberi...</option>
                                        <?php foreach (prepareRecipes($savedRecipes, 1) as $recipe): ?>
                                            <option value="<?= htmlspecialchars($recipe['id']) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                <?= htmlspecialchars($recipe['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group form-group-sm">
                                    <label class="form-label" for="sladicaSelect">Sladica</label>
                                    <select name="sladica" class="form-control custom-select" id="sladicaSelect">
                                        <option value="">Izberi...</option>
                                        <?php foreach (prepareRecipes($savedRecipes, 5) as $recipe): ?>
                                            <option value="<?= htmlspecialchars($recipe['id']) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                <?= htmlspecialchars($recipe['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <template id="snackDishRowTemplate">
                                <div class="snack-dish-row">
                                    <select name="snack_recipes[]" class="form-control custom-select snack-recipe-select">
                                        <option value="">Izberi jed...</option>
                                        <?php
                                        $snackRecipesListed = [];
                                        foreach ($formData['meal_periods'] ?? [] as $period):
                                            foreach (prepareRecipesByMealPeriod($savedRecipes, (int)$period['id']) as $recipe):
                                                $recipeId = (int)($recipe['id'] ?? 0);
                                                if ($recipeId <= 0 || isset($snackRecipesListed[$recipeId])) {
                                                    continue;
                                                }
                                                $snackRecipesListed[$recipeId] = true;
                                        ?>
                                                <option value="<?= htmlspecialchars((string)$recipeId) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                    <?= htmlspecialchars($recipe['name']) ?>
                                                </option>
                                        <?php
                                            endforeach;
                                        endforeach;
                                        ?>
                                    </select>
                                    <button type="button" class="btn-remove-snack-dish" aria-label="Odstrani jed">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </template>

                            <div class="ejedilnik-entry-actions" id="formActionsCreate">
                                <button class="btn-outline" type="button" id="cancelMenuModal">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    Prekliči
                                </button>

                                <div class="ejedilnik-entry-actions-right">
                                    <button class="btn-outline icon-only" type="button" id="previousWizardStepBtn" aria-label="Prejšnji korak" style="display:none;">
                                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                    </button>
                                    <button class="btn-primary" type="submit" id="menuSubmitBtn">
                                        <span data-menu-submit-label>Shrani jedilnik</span>
                                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="ejedilnik-entry-actions form-actions-view" id="formActionsView" style="display:none;">
                                <button type="button" class="btn-outline" id="deleteMenuBtn">
                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                    Izbriši
                                </button>
                                <div class="ejedilnik-entry-actions-right">
                                    <button type="button" class="btn-outline" id="closeMenuModal">
                                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                        Nazaj
                                    </button>
                                    <button type="button" class="btn-primary" id="editMenuBtn">
                                        Uredi
                                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($showNutritionCalculator): ?>
                        <div class="card info-panel ejedilnik-entry-side" style="margin-bottom: 0;">
                            <div class="info-panel-title"><?= htmlspecialchars($calculatorTitle) ?></div>
                            <div class="info-panel-subtitle"><?= htmlspecialchars($calculatorSubtitle) ?></div>

                            <div class="nutrient-list" id="<?= htmlspecialchars($calculatorId) ?>">
                                <div class="nutrient-item">
                                    <div class="n-header">
                                        <span class="n-label">Energija</span>
                                        <span class="n-val" data-nutrition-field="energy">0 kcal / 0 kJ</span>
                                    </div>
                                    <div class="n-bar-bg">
                                        <div class="n-bar-fill" data-nutrition-bar="energy"></div>
                                    </div>
                                </div>

                                <div class="nutrient-item">
                                    <div class="n-header">
                                        <span class="n-label">Maščobe</span>
                                        <span class="n-val" data-nutrition-field="fat">0.0 g</span>
                                    </div>
                                    <div class="n-bar-bg">
                                        <div class="n-bar-fill" data-nutrition-bar="fat"></div>
                                    </div>
                                </div>

                                <div class="nutrient-item">
                                    <div class="n-header">
                                        <span class="n-label">Ogljikovi hidrati</span>
                                        <span class="n-val" data-nutrition-field="carbs">0.0 g</span>
                                    </div>
                                    <div class="n-bar-bg">
                                        <div class="n-bar-fill" data-nutrition-bar="carbs"></div>
                                    </div>
                                </div>

                                <div class="nutrient-item">
                                    <div class="n-header">
                                        <span class="n-label">Beljakovine</span>
                                        <span class="n-val" data-nutrition-field="protein">0.0 g</span>
                                    </div>
                                    <div class="n-bar-bg">
                                        <div class="n-bar-fill" data-nutrition-bar="protein"></div>
                                    </div>
                                </div>

                                <div class="nutrient-item">
                                    <div class="n-header">
                                        <span class="n-label">Vlaknine</span>
                                        <span class="n-val" data-nutrition-field="fiber">0.0 g</span>
                                    </div>
                                    <div class="n-bar-bg">
                                        <div class="n-bar-fill" data-nutrition-bar="fiber"></div>
                                    </div>
                                </div>

                                <div class="nutrient-item">
                                    <div class="n-header">
                                        <span class="n-label">Sladkor</span>
                                        <span class="n-val" data-nutrition-field="sugar">0.0 g</span>
                                    </div>
                                    <div class="n-bar-bg">
                                        <div class="n-bar-fill" data-nutrition-bar="sugar"></div>
                                    </div>
                                </div>

                                <div class="nutrient-item">
                                    <div class="n-header">
                                        <span class="n-label">Sol</span>
                                        <span class="n-val" data-nutrition-field="salt">0.0 mg</span>
                                    </div>
                                    <div class="n-bar-bg">
                                        <div class="n-bar-fill" data-nutrition-bar="salt"></div>
                                    </div>
                                </div>

                                <div id="menuEnergyWarning" class="nutrient-item meal-status-item warning-loading">
                                    <div class="n-header">
                                        <span class="n-label" id="menuEnergyWarningTitle">Energijska vrednost</span>
                                        <span class="n-val" id="menuEnergyWarningContent">Izberi jedi</span>
                                    </div>
                                    <div class="n-bar-bg">
                                        <div id="menuEnergyProgressBar" class="n-bar-fill"></div>
                                    </div>
                                </div>

                                <div id="menuGuidelinesWarning" class="nutrient-item meal-status-item warning-loading">
                                    <div class="n-header">
                                        <span class="n-label">Sledenje smernicam</span>
                                        <span class="n-val" id="menuGuidelinesContent">V pripravi</span>
                                    </div>
                                    <div class="n-bar-bg">
                                        <div id="menuGuidelinesProgressBar" class="n-bar-fill"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="ejedilnik-entry-allergens">
                                <div class="panel-icon-header">
                                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                                    <h4>Alergeni v meniju</h4>
                                </div>
                                <div id="menuAllergenIcons" class="allergen-display-grid">
                                    <p class="panel-text" style="margin: 0;">Izberite jedi za prikaz alergenov</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <?php
        return;
    }
    ?>

    <!-- Meal Modal -->
    <div id="<?= htmlspecialchars($modalId) ?>" class="modal-overlay" style="display:none;">
        <div class="modal-container">
            <div class="modal-header">
                <h2>Dodaj nov jedilnik</h2>
                <button class="btn-close-modal" id="closeMenuModal" type="button" aria-label="Zapri">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal-body">
                    <div class="modal-form-section">
                        <form method="POST" action="<?= htmlspecialchars($formAction) ?>" id="menuForm">
                            <input type="hidden" name="menu_id" id="menuIdField" value="">
                            <input type="hidden" name="view" value="<?= htmlspecialchars($viewType ?? ($_GET['view'] ?? 'week')) ?>">
                            <input type="hidden" name="calendar_date" value="<?= htmlspecialchars($currentDate ?? ($_GET['date'] ?? date('Y-m-d'))) ?>">
                            <input type="hidden" name="selected_cantina" value="<?= htmlspecialchars((string)($selectedCantina ?? ($_GET['cantina'] ?? ''))) ?>">

                            <div class="form-row form-row-4col">
                                <div class="form-group">
                                    <label class="form-label" for="modalDate">Datum</label>
                                    <input type="date" name="date" class="form-control" id="modalDate" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="modalMealType">Tip obroka</label>
                                    <select name="meal_period" class="form-control custom-select" id="modalMealType" required>
                                        <option value="">Izberi tip obroka</option>
                                        <?php if (isset($formData['meal_periods'])): ?>
                                            <?php foreach ($formData['meal_periods'] as $period): ?>
                                                <option value="<?= htmlspecialchars($period['id']) ?>">
                                                    <?= htmlspecialchars($period['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Izberi meni</label>
                                    <select name="menu_option" class="form-control custom-select" required>
                                        <option value="">Izberi tip menija</option>
                                        <?php if (isset($formData['menu_options'])): ?>
                                            <?php foreach ($formData['menu_options'] as $type): ?>
                                                <option value="<?= htmlspecialchars($type['id']) ?>"><?= htmlspecialchars($type['name']) ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Izberi delilnico</label>
                                    <select name="cantina" class="form-control custom-select" required>
                                        <option value="">Izberi delilnico</option>
                                        <?php if (isset($formData['cantinas'])): ?>
                                            <?php foreach ($formData['cantinas'] as $cantina): ?>
                                                <option value="<?= htmlspecialchars($cantina['id']) ?>" <?= !empty($cantina['is_selected']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($cantina['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <h3 class="modal-section-title">Vpiši jedi</h3>

                                <div class="form-row" style="margin-bottom: 0;">
                                    <div class="form-group">
                                        <label class="form-label">Predjed</label>
                                        <select name="predjed" class="form-control custom-select">
                                            <option value="">Izberi...</option>
                                            <?php foreach (prepareRecipes($savedRecipes, 1) as $recipe): ?>
                                                <option value="<?= htmlspecialchars($recipe['id']) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                    <?= htmlspecialchars($recipe['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Glavna jed</label>
                                        <select name="glavna_jed" class="form-control custom-select">
                                            <option value="">Izberi...</option>
                                            <?php foreach (prepareRecipes($savedRecipes, 2) as $recipe): ?>
                                                <option value="<?= htmlspecialchars($recipe['id']) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                    <?= htmlspecialchars($recipe['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Solata</label>
                                        <select name="solata" class="form-control custom-select">
                                            <option value="">Izberi...</option>
                                            <?php foreach (prepareRecipes($savedRecipes, 4) as $recipe): ?>
                                                <option value="<?= htmlspecialchars($recipe['id']) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                    <?= htmlspecialchars($recipe['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Priloga</label>
                                        <select name="priloga" class="form-control custom-select">
                                            <option value="">Izberi...</option>
                                            <?php foreach (prepareRecipes($savedRecipes, 3) as $recipe): ?>
                                                <option value="<?= htmlspecialchars($recipe['id']) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                    <?= htmlspecialchars($recipe['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Sladica</label>
                                        <select name="sladica" class="form-control custom-select">
                                            <option value="">Izberi...</option>
                                            <?php foreach (prepareRecipes($savedRecipes, 5) as $recipe): ?>
                                                <option value="<?= htmlspecialchars($recipe['id']) ?>" <?= renderRecipeOptionAttributes($recipe) ?>>
                                                    <?= htmlspecialchars($recipe['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="modal-actions form-actions" id="formActionsCreate">
                                <button type="button" class="btn-cancel" id="cancelMenuModal">Zavrži</button>
                                <button type="submit" class="btn-primary">Potrdi spremembo</button>
                            </div>

                            <div class="modal-actions form-actions-view" id="formActionsView" style="display:none;">
                                <button type="button" class="btn-cancel" id="deleteMenuBtn">Izbriši</button>
                                <button type="button" class="btn-primary" id="editMenuBtn">Uredi</button>
                            </div>
                        </form>
                    </div>

                    <?php if ($showNutritionCalculator): ?>
                        <div class="modal-side-panels">
                            <div class="info-panel">
                                <h4 class="info-panel-title"><?= htmlspecialchars($calculatorTitle) ?></h4>
                                <p class="info-panel-subtitle"><?= htmlspecialchars($calculatorSubtitle) ?></p>

                                <div class="nutrient-list" id="<?= htmlspecialchars($calculatorId) ?>">
                                    <div class="nutrient-item">
                                        <div class="n-header">
                                            <span class="n-label">Energija</span>
                                            <span class="n-val" data-nutrition-field="energy">0 kcal / 0 kJ</span>
                                        </div>
                                        <div class="n-bar-bg">
                                            <div class="n-bar-fill" data-nutrition-bar="energy"></div>
                                        </div>
                                    </div>

                                    <div class="nutrient-item">
                                        <div class="n-header">
                                            <span class="n-label">Beljakovine</span>
                                            <span class="n-val" data-nutrition-field="protein">0.0 g</span>
                                        </div>
                                        <div class="n-bar-bg">
                                            <div class="n-bar-fill" data-nutrition-bar="protein"></div>
                                        </div>
                                    </div>

                                    <div class="nutrient-item">
                                        <div class="n-header">
                                            <span class="n-label">Ogljikovi hidrati</span>
                                            <span class="n-val" data-nutrition-field="carbs">0.0 g</span>
                                        </div>
                                        <div class="n-bar-bg">
                                            <div class="n-bar-fill" data-nutrition-bar="carbs"></div>
                                        </div>
                                    </div>

                                    <div class="nutrient-item">
                                        <div class="n-header">
                                            <span class="n-label">Maščobe</span>
                                            <span class="n-val" data-nutrition-field="fat">0.0 g</span>
                                        </div>
                                        <div class="n-bar-bg">
                                            <div class="n-bar-fill" data-nutrition-bar="fat"></div>
                                        </div>
                                    </div>

                                    <div class="nutrient-item">
                                        <div class="n-header">
                                            <span class="n-label">Vlaknine</span>
                                            <span class="n-val" data-nutrition-field="fiber">0.0 g</span>
                                        </div>
                                        <div class="n-bar-bg">
                                            <div class="n-bar-fill" data-nutrition-bar="fiber"></div>
                                        </div>
                                    </div>

                                    <div class="nutrient-item">
                                        <div class="n-header">
                                            <span class="n-label">Sladkor</span>
                                            <span class="n-val" data-nutrition-field="sugar">0.0 g</span>
                                        </div>
                                        <div class="n-bar-bg">
                                            <div class="n-bar-fill" data-nutrition-bar="sugar"></div>
                                        </div>
                                    </div>

                                    <div class="nutrient-item">
                                        <div class="n-header">
                                            <span class="n-label">Sol</span>
                                            <span class="n-val" data-nutrition-field="salt">0.0 mg</span>
                                        </div>
                                        <div class="n-bar-bg">
                                            <div class="n-bar-fill" data-nutrition-bar="salt"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="menuEnergyWarning" class="info-panel panel-blue" style="display: none;">
                                <div class="panel-icon-header">
                                    <i class="fa-solid fa-bolt"></i>
                                    <h4 id="menuEnergyWarningTitle">Energijska vrednost</h4>
                                </div>
                                <div id="menuEnergyWarningContent" class="panel-text">
                                    <p>Izberi jedi za preverjanje energijskih vrednosti...</p>
                                </div>
                                <div class="n-bar-bg" style="margin-top: 12px;">
                                    <div id="menuEnergyProgressBar" class="n-bar-fill" style="width: 0%"></div>
                                </div>
                            </div>

                            <div class="info-panel panel-warning">
                                <div class="panel-icon-header">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                    <h4>Alergeni v meniju</h4>
                                </div>
                                <div id="menuAllergenIcons">
                                    <p class="panel-text" style="margin: 0;">Izberite jedi za prikaz alergenov</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
            </div>
        </div>
    </div>

    <?php
}

// Auto-render if $modalConfig is set (for backwards compatibility)
if (isset($modalConfig)) {
    renderMealModal($modalConfig);
}
?>
