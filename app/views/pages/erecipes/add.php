<?php

$recipeFlow = $recipeFlow ?? [];
$pageTitle = !empty($recipeFlow['isEditMode']) ? "Uredi recept - Sestavine" : "Dodaj nov recept - Dashboard";
include_once __DIR__ . "/../../components/head.php";
include_once __DIR__ . "/../../components/allergens.php";

$ingredients = $ingredients ?? [];
$rowsToShow = max(1, count($ingredients));
$selectedAllergens = $selected_allergens ?? [];
?>

<link rel="stylesheet" href="<?= CSS_URL ?>allergens.css">
<script>
    window.IMAGES_URL = <?= json_encode(IMAGES_URL) ?>;
    const foodData = <?= json_encode($foodItems ?? []) ?>;
    const allergensData = <?= json_encode($allergensData ?? []) ?>;
    const initialSelectedAllergens = <?= json_encode(array_map('strval', $selectedAllergens)) ?>;
    const DRAFT_SAVE_URL = <?= json_encode(BASE_URL . "e-recipes/save-draft") ?>;
    const DRAFT_DISCARD_URL = <?= json_encode(BASE_URL . "e-recipes/discard-draft") ?>;
    const RECIPES_URL = <?= json_encode(BASE_URL . "e-recipes") ?>;
</script>
<script src="<?= SCRIPT_URL ?>nutrition-calculator.js"></script>
<script src="<?= SCRIPT_URL ?>allergens.js"></script>

<body class="page-dodaj-recept">
    <?php require_once __DIR__ . "/../../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('recipes', 'owned'); ?>

        <div class="card add-recipe-card">
            <div class="card-header">
                <div class="card-title"><?= htmlspecialchars($recipeFlow['cardTitle'] ?? 'Dodaj nov recept') ?></div>
                <i class="fa-solid fa-ellipsis dot-menu" aria-hidden="true"></i>
            </div>

            <form method="POST" class="add-recipe-form" autocomplete="off">
                <input type="hidden" name="_step" value="add">

                <div class="card-body">
                    <div class="stepper">
                        <div class="step active">
                            <div class="step-num">1</div>
                            <span>Sestavine</span>
                        </div>
                        <div class="step-line active"></div>
                        <div class="step">
                            <div class="step-num">2</div>
                            <span>Postopek</span>
                        </div>
                        <div class="step-line"></div>
                        <div class="step">
                            <div class="step-num">3</div>
                            <span>Pregled</span>
                        </div>
                    </div>

                    <?php if (!empty($errorMessages)) : ?>
                        <div class="form-alert" role="alert">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            <div>
                                <?php foreach ($errorMessages as $msg): ?>
                                    <div><?= htmlspecialchars($msg) ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="form-row basic-info-row">
                        <div class="form-group">
                            <label class="form-label" for="dish-name">Ime jedi</label>
                            <input
                                id="dish-name"
                                name="dish-name"
                                value="<?= htmlspecialchars($dish_name ?? "") ?>"
                                type="text"
                                class="form-control"
                                placeholder="Vnesite ime jedi"
                                required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="category">Tip jedi</label>
                            <select id="category" class="form-control custom-select" name="category" required>
                                <option value="">Izberi tip</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= htmlspecialchars($c["id"]) ?>" <?= (isset($category) && $category == $c["id"]) ? "selected" : "" ?>>
                                        <?= htmlspecialchars($c["name"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group meal-period-group">
                            <?php
                            $selectedMealPeriods = $meal_periods ?? [];
                            if (!is_array($selectedMealPeriods)) {
                                $selectedMealPeriods = [];
                            }
                            if ($selectedMealPeriods === [] && isset($meal_period) && $meal_period !== '' && $meal_period !== null) {
                                $selectedMealPeriods = [(int)$meal_period];
                            }
                            $selectedMealPeriods = array_map('intval', $selectedMealPeriods);
                            ?>
                            <span class="form-label">Tip obroka</span>
                            <div class="meal-period-checkboxes" role="group" aria-label="Tip obroka">
                                <?php foreach ($mealPeriods as $mp):
                                    $mpId = (int)($mp["id"] ?? 0);
                                    $isChecked = in_array($mpId, $selectedMealPeriods, true);
                                ?>
                                    <label class="meal-period-checkbox">
                                        <input
                                            type="checkbox"
                                            name="meal-period[]"
                                            value="<?= htmlspecialchars((string)$mpId) ?>"
                                            <?= $isChecked ? 'checked' : '' ?>>
                                        <span><?= htmlspecialchars($mp["name"]) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="portion">Porcije</label>
                            <div class="input-with-icon">
                                <input
                                    type="number"
                                    id="portion"
                                    class="form-control"
                                    name="portion"
                                    value="<?= htmlspecialchars($portion ?? "100") ?>"
                                    min="1"
                                    required>
                                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>

                    <hr class="divider">

                    <div class="ingredients-grid-header">
                        <div></div>
                        <div class="form-label">Sestavina</div>
                        <div class="form-label">Količina</div>
                        <div class="form-label">Tip obdelave</div>
                        <div class="form-label">Čas obdelave</div>
                    </div>

                    <input type="text" name="ingredient_autofill_decoy" id="ingredient-autofill-decoy" tabindex="-1" autocomplete="off" aria-hidden="true" class="autofill-decoy">

                    <div class="ingredients-list" id="ingredients-list">
                        <?php for ($i = 0; $i < $rowsToShow; $i++):
                            $name = $ingredients[$i]['name'] ?? '';
                            $quantity = $ingredients[$i]['quantity'] ?? '';
                            $unit = $ingredients[$i]['unit'] ?? 'g';
                        ?>
                            <div class="ingredient-row">
                                <button type="button" class="icon-btn-remove" onclick="removeIngredientRow(this)" title="Odstrani sestavino" aria-label="Odstrani sestavino">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </button>

                                <input
                                    type="text"
                                    class="form-control ingredient-name"
                                    name="ingredient_name[]"
                                    value="<?= htmlspecialchars($name) ?>"
                                    placeholder="Začni tipkati ime sestavine..."
                                    autocomplete="one-time-code"
                                    readonly
                                    data-lpignore="true"
                                    data-form-type="other"
                                    data-no-autofill>

                                <div class="input-group">
                                    <input
                                        type="number"
                                        class="ingredient-quantity"
                                        name="ingredient_quantity[]"
                                        value="<?= $quantity ? number_format((float)$quantity, 2, '.', '') : '' ?>"
                                        placeholder="0"
                                        step="0.01"
                                        min="0"
                                        autocomplete="off">
                                    <select class="custom-select" name="ingredient_unit[]">
                                        <?php foreach (['g', 'kg', 'ml', 'l', 'kos'] as $u): ?>
                                            <option value="<?= $u ?>" <?= $u === $unit ? 'selected' : '' ?>><?= $u ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <select class="form-control custom-select processing-type" aria-label="Tip obdelave">
                                    <option value="">Brez obdelave</option>
                                    <option value="kuhanje">Kuhanje</option>
                                    <option value="pecenje">Pečenje</option>
                                    <option value="cvrtje">Cvrtje</option>
                                    <option value="dusenje">Dušenje</option>
                                </select>

                                <div class="input-group">
                                    <input type="number" class="processing-time" value="" placeholder="0" min="0" aria-label="Čas obdelave">
                                    <select class="custom-select" aria-label="Enota časa">
                                        <option value="min">min</option>
                                    </select>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <div class="add-btn-wrapper">
                        <button type="button" class="btn-outline" onclick="addIngredientRow()">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            Dodaj sestavino
                        </button>
                    </div>

                    <div class="add-recipe-background-state" aria-hidden="true">
                        <div id="nutrition-display">
                            <span data-nutrition-field="energy"></span>
                            <span data-nutrition-field="protein"></span>
                            <span data-nutrition-field="carbs"></span>
                            <span data-nutrition-field="fat"></span>
                            <span data-nutrition-field="fiber"></span>
                            <span data-nutrition-field="sugar"></span>
                            <span data-nutrition-field="salt"></span>
                            <span data-nutrition-bar="energy"></span>
                            <span data-nutrition-bar="protein"></span>
                            <span data-nutrition-bar="carbs"></span>
                            <span data-nutrition-bar="fat"></span>
                            <span data-nutrition-bar="fiber"></span>
                            <span data-nutrition-bar="sugar"></span>
                            <span data-nutrition-bar="salt"></span>
                        </div>
                        <div id="allergen-list"></div>
                    </div>
                </div>

                <div class="card-footer">
                    <div class="footer-center">
                        <a href="<?= BASE_URL ?>e-recipes" class="btn-ghost">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            Nazaj
                        </a>
                        <button type="submit" class="btn-primary">
                            Naprej
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="footer-right">
                        <button type="button" class="btn-outline" onclick="discardRecipeDraft()">
                            <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                            <?= htmlspecialchars($recipeFlow['secondaryActionLabel'] ?? 'Izbriši') ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <script>
        let ingredientCounter = 0;
        let autocompleteResults = [];
        let autocompletePage = 0;
        const PAGE_SIZE = 20;
        let nutritionCalculator = null;
        let allergenSelector = null;
        let draftSaveTimer = null;

        function initializeCalculator() {
            if (typeof NutritionCalculator === 'undefined') {
                console.warn('NutritionCalculator class not available');
                return false;
            }

            nutritionCalculator = new NutritionCalculator('nutrition-display', {
                mode: 'perPortion',
                autoUpdate: true
            });

            return true;
        }

        function updateNutritionDisplay() {
            if (!nutritionCalculator && !initializeCalculator()) {
                return;
            }

            const portions = Math.max(1, parseFloat(document.querySelector('#portion')?.value) || 100);
            const ingredients = [];

            document.querySelectorAll('.ingredient-row').forEach(row => {
                const name = row.querySelector('.ingredient-name')?.value || '';

                if (!name.trim() || row.dataset.kcal === undefined) {
                    return;
                }

                ingredients.push({
                    quantity: parseFloat(row.querySelector('.ingredient-quantity')?.value) || 100,
                    unit: row.querySelector('select[name="ingredient_unit[]"]')?.value || 'g',
                    kcal: parseFloat(row.dataset.kcal) || 0,
                    protein: parseFloat(row.dataset.protein) || 0,
                    carbs: parseFloat(row.dataset.carbs) || 0,
                    fat: parseFloat(row.dataset.fat) || 0,
                    fiber: parseFloat(row.dataset.fiber) || 0,
                    sugar: parseFloat(row.dataset.sugar) || 0,
                    salt: parseFloat(row.dataset.salt) || 0
                });
            });

            if (ingredients.length > 0) {
                nutritionCalculator.calculateFromIngredients(ingredients, portions);
                return;
            }

            nutritionCalculator.updateDisplay(nutritionCalculator.getEmptyNutritionData());
        }

        function addIngredientRow() {
            const ingredientsList = document.getElementById('ingredients-list');
            const newRow = document.createElement('div');
            newRow.className = 'ingredient-row';

            newRow.innerHTML = `
                <button type="button" class="icon-btn-remove" onclick="removeIngredientRow(this)" title="Odstrani sestavino" aria-label="Odstrani sestavino">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
                <input type="text" class="form-control ingredient-name" name="ingredient_name[]" placeholder="Začni tipkati ime sestavine..." autocomplete="one-time-code" readonly data-lpignore="true" data-form-type="other" data-no-autofill>
                <div class="input-group">
                    <input type="number" class="ingredient-quantity" name="ingredient_quantity[]" placeholder="0" step="0.01" min="0" autocomplete="off">
                    <select class="custom-select" name="ingredient_unit[]">
                        <option value="g">g</option>
                        <option value="kg">kg</option>
                        <option value="ml">ml</option>
                        <option value="l">l</option>
                        <option value="kos">kos</option>
                    </select>
                </div>
                <select class="form-control custom-select processing-type" aria-label="Tip obdelave">
                    <option value="">Brez obdelave</option>
                    <option value="kuhanje">Kuhanje</option>
                    <option value="pecenje">Pečenje</option>
                    <option value="cvrtje">Cvrtje</option>
                    <option value="dusenje">Dušenje</option>
                </select>
                <div class="input-group">
                    <input type="number" class="processing-time" value="" placeholder="0" min="0" aria-label="Čas obdelave">
                    <select class="custom-select" aria-label="Enota časa">
                        <option value="min">min</option>
                    </select>
                </div>
            `;

            ingredientsList.appendChild(newRow);

            initializeAutocomplete(newRow.querySelector('.ingredient-name'));
            initializeNutritionTracking(newRow);
            scheduleDraftSave();

            setTimeout(() => {
                newRow.scrollIntoView({ behavior: 'smooth', block: 'end' });
            }, 50);
        }

        function showModalAlert(message) {
            let modal = document.getElementById('customModal');

            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'customModal';
                modal.innerHTML = `
                    <div class="modal-backdrop"></div>
                    <div class="modal-box">
                        <div class="modal-content" id="customModalMessage"></div>
                        <button type="button" class="modal-close">V redu</button>
                    </div>
                `;
                document.body.appendChild(modal);

                modal.querySelector('.modal-close').addEventListener('click', () => {
                    modal.style.display = 'none';
                });
                modal.querySelector('.modal-backdrop').addEventListener('click', () => {
                    modal.style.display = 'none';
                });
            }

            document.getElementById('customModalMessage').textContent = message;
            modal.style.display = 'flex';

            const box = modal.querySelector('.modal-box');
            box.classList.remove('animate');
            void box.offsetWidth;
            box.classList.add('animate');
        }

        function clearNutritionDataset(row) {
            ['kcal', 'protein', 'carbs', 'fat', 'fiber', 'sugar', 'salt', 'allergens'].forEach(key => {
                delete row.dataset[key];
            });
        }

        function applyFoodDataToRow(row, item) {
            row.dataset.kcal = item.energetska_vrednost_kcal || 0;
            row.dataset.protein = item.beljakovine_g || 0;
            row.dataset.carbs = item.ogljikovi_hidrati_g || 0;
            row.dataset.fat = item.mascobe_g || 0;
            row.dataset.fiber = item.vlaknine_g || 0;
            row.dataset.sugar = item.sladkor_g || 0;
            row.dataset.salt = item.sol_g || 0;
            row.dataset.allergens = item.allergens || "";
        }

        function initializeNutritionTracking(row) {
            const quantityInput = row.querySelector('.ingredient-quantity');
            const unitSelect = row.querySelector('select[name="ingredient_unit[]"]');
            const nameInput = row.querySelector('.ingredient-name');

            if (nameInput) {
                nameInput.addEventListener('input', () => {
                    clearNutritionDataset(row);
                    refreshAllergenSelection();
                    scheduleDraftSave();
                    updateNutritionDisplay();
                });
            }

            if (quantityInput) quantityInput.addEventListener('input', updateNutritionDisplay);
            if (unitSelect) unitSelect.addEventListener('change', updateNutritionDisplay);

            if (nameInput && nameInput.value && typeof foodData !== 'undefined') {
                const name = nameInput.value.trim().toLowerCase();
                const match = foodData.find(item => item.ime.trim().toLowerCase() === name);

                if (match) {
                    applyFoodDataToRow(row, match);
                } else {
                    clearNutritionDataset(row);
                }
            }

            updateNutritionDisplay();
        }

        function initializeAutocomplete(inputEl) {
            if (!inputEl) return;

            if (inputEl.hasAttribute('readonly') || inputEl.dataset.noAutofill) {
                const removeReadonlyOnce = function() {
                    inputEl.removeAttribute('readonly');
                    inputEl.removeAttribute('data-no-autofill');
                    inputEl.removeEventListener('focus', removeReadonlyOnce);
                    inputEl.removeEventListener('click', removeReadonlyOnce);
                };
                inputEl.addEventListener('focus', removeReadonlyOnce);
                inputEl.addEventListener('click', removeReadonlyOnce);
            }

            let suggestionsBox = document.querySelector('.autocomplete-suggestions');

            if (!suggestionsBox) {
                suggestionsBox = document.createElement('div');
                suggestionsBox.className = 'autocomplete-suggestions';
                suggestionsBox.style.display = 'none';
                document.body.appendChild(suggestionsBox);
            }

            if (!suggestionsBox.dataset.scrollAttached) {
                suggestionsBox.addEventListener('scroll', function() {
                    if (suggestionsBox.scrollTop + suggestionsBox.clientHeight >= suggestionsBox.scrollHeight - 10) {
                        renderAutocompletePage();
                    }
                });
                suggestionsBox.dataset.scrollAttached = "true";
            }

            inputEl.addEventListener('input', function() {
                const value = normalizeText(this.value.toLowerCase().trim());
                suggestionsBox.innerHTML = '';

                if (!value) {
                    suggestionsBox.style.display = 'none';
                    return;
                }

                const searchWords = value.split(/\s+/);

                autocompleteResults = foodData
                    .map(item => {
                        const text = normalizeText(item.ime.toLowerCase());
                        const isMatch = searchWords.every(word => text.includes(word));

                        if (!isMatch) return null;

                        return { item, score: scoreItem(text, value) };
                    })
                    .filter(Boolean)
                    .sort((a, b) => b.score - a.score)
                    .map(x => x.item);

                autocompletePage = 0;
                renderAutocompletePage();

                if (autocompleteResults.length === 0) {
                    suggestionsBox.style.display = 'none';
                    return;
                }

                function positionDropdown() {
                    const r = inputEl.getBoundingClientRect();
                    suggestionsBox.style.left = r.left + 'px';
                    suggestionsBox.style.top = (r.bottom + 2) + 'px';
                    suggestionsBox.style.width = r.width + 'px';
                }

                positionDropdown();
                suggestionsBox.style.display = 'block';
                suggestionsBox._positionDropdown = positionDropdown;
                suggestionsBox._activeInput = inputEl;

                window._autocompleteScrollHandler = window._autocompleteScrollHandler || function() {
                    const box = document.querySelector('.autocomplete-suggestions');
                    if (box && box.style.display === 'block' && box._positionDropdown) box._positionDropdown();
                };

                window.removeEventListener('scroll', window._autocompleteScrollHandler, true);
                window.addEventListener('scroll', window._autocompleteScrollHandler, true);
                inputEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });

            inputEl.addEventListener('blur', () => {
                setTimeout(() => {
                    suggestionsBox.style.display = 'none';
                    window.removeEventListener('scroll', window._autocompleteScrollHandler, true);
                }, 150);
            });

            inputEl.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && suggestionsBox.style.display === 'block') {
                    e.preventDefault();
                    const firstSuggestion = suggestionsBox.querySelector('.autocomplete-suggestion');
                    if (firstSuggestion) firstSuggestion.click();
                }
            });
        }

        function renderAutocompletePage() {
            const suggestionsBox = document.querySelector('.autocomplete-suggestions');
            if (!suggestionsBox) return;

            const start = autocompletePage * PAGE_SIZE;
            const pageItems = autocompleteResults.slice(start, start + PAGE_SIZE);

            pageItems.forEach(item => {
                const suggestion = document.createElement('div');
                suggestion.className = 'autocomplete-suggestion';

                const activeInput = suggestionsBox._activeInput;
                const searchValue = activeInput ? activeInput.value : "";

                suggestion.innerHTML = highlightMatches(item.ime, searchValue);
                suggestion.onclick = () => selectIngredient(activeInput, item);
                suggestionsBox.appendChild(suggestion);
            });

            autocompletePage++;
        }

        function scoreItem(itemText, searchValue) {
            const text = itemText.toLowerCase();
            const query = searchValue.toLowerCase().trim();

            if (!query) return 0;

            let score = 0;
            const words = text.split(/\s+/);

            if (text === query) return 1000;
            if (text.startsWith(query)) score += 500;
            let matchCount = 0;

            words.forEach((word, index) => {
                if (word.includes(query)) {
                    matchCount++;

                    if (matchCount === 1) {
                        score += index === 0 ? 300 : 150;
                    } else {
                        score += 10;
                    }
                }
            });

            score -= words.length * 10;

            const firstIndex = words.findIndex(w => w.includes(query));
            if (firstIndex > 0) {
                score -= firstIndex * 20;
            }

            return score;
        }

        function selectIngredient(inputEl, item) {
            if (!inputEl) return;

            inputEl.value = item.ime;
            const row = inputEl.closest('.ingredient-row');

            applyFoodDataToRow(row, item);
            refreshAllergenSelection();
            updateNutritionDisplay();
            scheduleDraftSave();

            const suggestionsBox = document.querySelector('.autocomplete-suggestions');
            if (suggestionsBox) suggestionsBox.style.display = 'none';
        }

        function initializeAllergenSelector() {
            if (!window.allergenManager || typeof window.allergenManager.initializeSelector !== "function") {
                console.warn("AllergenManager not ready yet");
                return;
            }

            allergenSelector = window.allergenManager.initializeSelector('allergen-list', allergensData, {
                enableDragScroll: true,
                enableSelection: true
            });
        }

        function refreshAllergenSelection() {
            if (!allergenSelector || typeof allergenSelector.refreshFromIngredients !== "function") {
                return;
            }

            allergenSelector.refreshFromIngredients(document.querySelectorAll('.ingredient-row'));
        }

        function selectAllergen(allergenId) {
            if (allergenSelector) allergenSelector.selectAllergen(allergenId);
        }

        function deselectAllergen(allergenId) {
            if (allergenSelector) allergenSelector.deselectAllergen(allergenId);
        }

        function removeIngredientRow(button) {
            const row = button.closest('.ingredient-row');
            const remainingRows = document.querySelectorAll('.ingredient-row').length;

            if (remainingRows <= 1) {
                showModalAlert('Potrebujete vsaj eno sestavino za recept.');
                return;
            }

            const allergens = row.dataset.allergens ? row.dataset.allergens.split(",") : [];
            row.remove();
            countExistingIngredients();
            updateNutritionDisplay();
            scheduleDraftSave();

            allergens.forEach(id => {
                const stillUsed = Array.from(document.querySelectorAll('.ingredient-row'))
                    .some(r => r.dataset.allergens && r.dataset.allergens.split(",").includes(id));

                if (!stillUsed) deselectAllergen(id);
            });
        }

        function countExistingIngredients() {
            ingredientCounter = document.querySelectorAll('.ingredient-row').length;
        }

        function escapeRegex(str) {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        function highlightMatches(text, searchValue) {
            const words = searchValue.toLowerCase().split(/\s+/).filter(Boolean).map(escapeRegex);
            if (!words.length) return text;

            const regex = new RegExp(`(${words.join("|")})`, "ig");
            return text.replace(regex, '<mark>$1</mark>');
        }

        function collectAllergensFromRows() {
            const allergenSet = new Set();

            document.querySelectorAll('.ingredient-row').forEach(row => {
                if (!row.dataset.allergens) return;

                row.dataset.allergens
                    .split(',')
                    .map(a => a.trim())
                    .filter(Boolean)
                    .forEach(id => allergenSet.add(Number(id)));
            });

            return Array.from(allergenSet);
        }

        function collectDraftData() {
            const ingredients = [];

            document.querySelectorAll(".ingredient-row").forEach(row => {
                const name = row.querySelector(".ingredient-name")?.value ?? "";
                const quantity = row.querySelector(".ingredient-quantity")?.value ?? "";
                const unit = row.querySelector("select[name='ingredient_unit[]']")?.value ?? "";

                if (name.trim()) ingredients.push({ name, quantity, unit });
            });

            const selectedAllergens = allergenSelector
                ? allergenSelector.getSelectedAllergens().map(Number)
                : collectAllergensFromRows();

            return {
                dish_name: document.querySelector("#dish-name")?.value ?? "",
                meal_periods: Array.from(document.querySelectorAll('input[name="meal-period[]"]:checked')).map(el => el.value),
                meal_period: Array.from(document.querySelectorAll('input[name="meal-period[]"]:checked')).map(el => el.value)[0] ?? "",
                category: document.querySelector("#category")?.value ?? "",
                portion: document.querySelector("#portion")?.value ?? "",
                ingredients,
                selected_allergens: selectedAllergens,
                _step: "add"
            };
        }

        function scheduleDraftSave() {
            clearTimeout(draftSaveTimer);

            draftSaveTimer = setTimeout(() => {
                fetch(DRAFT_SAVE_URL, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(collectDraftData())
                }).catch(() => {});
            }, 800);
        }

        function discardRecipeDraft() {
            fetch(DRAFT_DISCARD_URL, { method: "POST" })
                .finally(() => {
                    window.location.href = RECIPES_URL;
                });
        }

        document.addEventListener('DOMContentLoaded', function() {
            initializeCalculator();
            countExistingIngredients();

            document.querySelectorAll('.ingredient-name').forEach(input => initializeAutocomplete(input));
            document.querySelectorAll('.ingredient-row').forEach(row => initializeNutritionTracking(row));

            initializeAllergenSelector();
            refreshAllergenSelection();

            if (initialSelectedAllergens.length && allergenSelector) {
                initialSelectedAllergens.forEach(id => selectAllergen(String(id)));
            }

            const portionInput = document.querySelector('#portion');
            if (portionInput) {
                portionInput.addEventListener('input', updateNutritionDisplay);
                portionInput.addEventListener('change', updateNutritionDisplay);
            }

            const form = document.querySelector("form");
            if (form) {
                form.addEventListener("submit", () => {
                    const selectedAllergens = allergenSelector
                        ? allergenSelector.getSelectedAllergens()
                        : collectAllergensFromRows();

                    form.querySelector('input[name="selected_allergens"]')?.remove();

                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = "selected_allergens";
                    input.value = JSON.stringify(selectedAllergens);

                    form.appendChild(input);
                });
            }

            updateNutritionDisplay();
        });

        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                initializeCalculator();
                updateNutritionDisplay();
            }
        });

        document.addEventListener('visibilitychange', function() {
            if (!document.hidden && !nutritionCalculator) {
                initializeCalculator();
                updateNutritionDisplay();
            }
        });

        document.querySelectorAll('#dish-name, #category, #portion, input[name="meal-period[]"]').forEach(el => {
            el.addEventListener('input', scheduleDraftSave);
            el.addEventListener('change', scheduleDraftSave);
        });

        document.addEventListener('input', e => {
            if (
                e.target.classList.contains('ingredient-name') ||
                e.target.classList.contains('ingredient-quantity') ||
                e.target.name === 'ingredient_unit[]'
            ) {
                scheduleDraftSave();
            }
        });

        function normalizeText(str) {
            return str.normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/č/g, 'c')
                .replace(/š/g, 's')
                .replace(/ž/g, 'z')
                .replace(/Č/g, 'C')
                .replace(/Š/g, 'S')
                .replace(/Ž/g, 'Z');
        }
    </script>
</body>
</html>