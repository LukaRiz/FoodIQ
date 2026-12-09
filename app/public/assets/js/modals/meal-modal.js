/**
 * Meal Modal Component JavaScript
 * Centralized modal logic for meal/menu creation, editing, and viewing
 * Used on: ejedilnik.php (e-Jedilnik page)
 *
 * Global Functions:
 *   - openMealModal(mode, data) - Open modal in 'create', 'edit', or 'view' mode
 *   - closeMealModal() - Close the meal modal
 *   - openCreateMenuModalWithData(menuData) - Legacy function for backwards compatibility
 *   - calculateMenuNutrition() - Update nutrition calculator display
 *
 * Usage:
 *   // Create new menu
 *   openMealModal('create', { date: '2025-12-11', mealType: 'kosilo' });
 *
 *   // View existing menu
 *   openMealModal('view', menuData);
 *
 *   // Edit existing menu
 *   openMealModal('edit', menuData);
 */

(function() {
    'use strict';

    // ===== Configuration =====
    const MODAL_ID = 'createMenuModal';
    const FORM_ID = 'menuForm';
    const NUTRITION_CACHE = new Map();
    const DEBOUNCE_DELAY = 300;
    const NUTRITION_CACHE_VERSION = '2.0'; // Increment this to invalidate old cached values

    // Energy limits per meal type (from Pogoji.php with 10% tolerance built-in)
    const ENERGY_LIMITS = {
        'Zajtrk': { min: 295, max: 327 },
        'Malica': { min: 295, max: 437 },
        'Kosilo': { min: 590, max: 764 },
        'Popoldanska malica': { min: 196, max: 218 }
    };
    const WIZARD_MEAL_SLUGS = ['malica', 'kosilo', 'popoldanska_malica'];
    const DISH_FIELDS = ['predjed', 'glavna_jed', 'priloga', 'solata', 'sladica'];
    const SNACK_MEAL_SLUGS = ['malica', 'popoldanska_malica'];
    const WIZARD_FORM_FIELDS = ['date', 'menu_option', 'meal_period', 'cantina', ...DISH_FIELDS];

    function parseMealPeriodIdsFromOption(option) {
        if (!option) return [];

        if (option.dataset.mealPeriodIds) {
            try {
                const parsed = JSON.parse(option.dataset.mealPeriodIds);
                if (Array.isArray(parsed)) {
                    return parsed.map(id => String(id)).filter(Boolean);
                }
            } catch (e) {
                console.warn('[MealModal] Failed to parse meal period ids:', e);
            }
        }

        const single = option.dataset.mealPeriodId;
        return single ? [String(single)] : [];
    }

    function recipeMatchesMealPeriod(option, selectedMealPeriodId) {
        if (!selectedMealPeriodId) return true;

        const ids = parseMealPeriodIdsFromOption(option);
        if (ids.length === 0) return false;

        return ids.includes(String(selectedMealPeriodId));
    }
    const EXPECTED_DISH_CATEGORIES = {
        predjed: 1,
        glavna_jed: 2,
        priloga: 3,
        solata: 4,
        sladica: 5
    };

    // ===== Modal State Management =====

    /**
     * Check if modal is currently open
     * @returns {boolean}
     */
    function isModalOpen() {
        const modal = document.getElementById(MODAL_ID);
        return modal && modal.style.display !== 'none' && modal.style.display !== '';
    }

    function isInlineMealForm(modal = document.getElementById(MODAL_ID)) {
        return !!modal?.dataset?.inlineMealForm;
    }

    function setMealFormVisible(visible) {
        const modal = document.getElementById(MODAL_ID);
        const calendar = document.getElementById('ejedilnikCalendarCard');
        if (!modal) return;

        modal.style.display = visible ? (isInlineMealForm(modal) ? 'block' : 'flex') : 'none';
        modal.setAttribute('aria-hidden', visible ? 'false' : 'true');

        if (isInlineMealForm(modal) && calendar) {
            calendar.style.display = visible ? 'none' : '';
        }

        setTopTabsMealEntryActive(visible && isInlineMealForm(modal));

        if (!visible && isInlineMealForm(modal)) {
            const url = new URL(window.location.href);
            if (url.searchParams.has('add')) {
                url.searchParams.delete('add');
                window.history.replaceState({}, '', url.toString());
            }
        }

        if (visible && isInlineMealForm(modal)) {
            modal.scrollIntoView({ block: 'start', behavior: 'smooth' });
        }
    }

    function setTopTabsMealEntryActive(active) {
        const addTab = Array.from(document.querySelectorAll('.top-tabs .tab'))
            .find(tab => tab.textContent.trim().toLowerCase() === 'dodaj obrok');
        if (!addTab) return;

        if (!addTab.dataset.previousActiveBound) {
            addTab.dataset.previousActiveBound = 'true';
        }

        document.querySelectorAll('.top-tabs .tab').forEach(tab => {
            if (active) {
                tab.classList.toggle('active', tab === addTab);
            } else {
                tab.classList.remove('active');
                const url = new URL(tab.href, window.location.origin);
                const currentView = typeof CURRENT_VIEW !== 'undefined' ? CURRENT_VIEW : 'week';
                const tabView = url.searchParams.get('view') || (url.pathname.endsWith('/e-jedilnik') ? 'week' : '');
                if ((currentView === 'month' && tabView === 'month') || (currentView !== 'month' && tabView === 'week')) {
                    tab.classList.add('active');
                }
            }
        });
    }

    function setMealFormTitle(text) {
        const modal = document.getElementById(MODAL_ID);
        const titleEl = modal?.querySelector('.modal-header h2, .meal-entry-title');
        if (titleEl) {
            titleEl.textContent = text;
        }
    }

    function setPresetFieldsLocked(locked) {
        const form = document.getElementById(FORM_ID);
        if (!form) return;

        const dateInput = form.querySelector('[name="date"]');
        const mealTypeSelect = form.querySelector('select[name="meal_period"]');

        form.dataset.presetFieldsLocked = locked ? 'true' : 'false';

        if (dateInput) {
            dateInput.readOnly = locked;
            dateInput.classList.toggle('is-locked-field', locked);
        }

        if (mealTypeSelect) {
            mealTypeSelect.disabled = locked;
            mealTypeSelect.classList.toggle('is-locked-field', locked);
        }
    }

    function unlockPresetFieldsForSubmit(form = document.getElementById(FORM_ID)) {
        if (!form || form.dataset.presetFieldsLocked !== 'true') return;

        const mealTypeSelect = form.querySelector('select[name="meal_period"]');
        if (mealTypeSelect) {
            mealTypeSelect.disabled = false;
        }
    }

    function getWizardMealIds() {
        const map = window.MEAL_PERIOD_BY_SLUG || {};
        return WIZARD_MEAL_SLUGS
            .map(slug => String(map[slug] || ''))
            .filter(Boolean);
    }

    function getCurrentWizardMealId() {
        const form = document.getElementById(FORM_ID);
        const mealIds = getWizardMealIds();
        const index = Number(form?.dataset.wizardStep || 0);
        return mealIds[index] || '';
    }

    function normalizeMealName(value) {
        return String(value || '')
            .trim()
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/\s+/g, '_');
    }

    function getMealSlugById(mealId) {
        const selectedId = String(mealId || '');
        const map = window.MEAL_PERIOD_BY_SLUG || {};
        const match = Object.entries(map).find(([, id]) => String(id) === selectedId);
        return match ? match[0] : '';
    }

    function getSelectedMealSlug(form = document.getElementById(FORM_ID)) {
        const select = form?.querySelector('select[name="meal_period"]');
        if (!select?.value) return '';

        const mappedSlug = getMealSlugById(select.value);
        if (mappedSlug) return mappedSlug;

        return normalizeMealName(select.selectedOptions?.[0]?.textContent);
    }

    function isSnackMeal(form = document.getElementById(FORM_ID)) {
        return SNACK_MEAL_SLUGS.includes(getSelectedMealSlug(form));
    }

    function getSnackRecipeValues(form = document.getElementById(FORM_ID)) {
        if (!form) return [];
        return Array.from(form.querySelectorAll('select[name="snack_recipes[]"]'))
            .map(select => select.value)
            .filter(Boolean);
    }

    function getCompletedWizardSteps() {
        const form = document.getElementById(FORM_ID);
        try {
            const parsed = JSON.parse(form?.dataset.completedSteps || '[]');
            return Array.isArray(parsed) ? parsed.map(String) : [];
        } catch (error) {
            return [];
        }
    }

    function setCompletedWizardSteps(steps) {
        const form = document.getElementById(FORM_ID);
        if (form) {
            form.dataset.completedSteps = JSON.stringify(Array.from(new Set(steps.map(String))));
        }
    }

    function getPendingWizardMenus() {
        const form = document.getElementById(FORM_ID);
        try {
            const parsed = JSON.parse(form?.dataset.pendingWizardMenus || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    }

    function setPendingWizardMenus(menus) {
        const form = document.getElementById(FORM_ID);
        if (form) {
            form.dataset.pendingWizardMenus = JSON.stringify(menus);
        }
    }

    function collectFormSnapshot() {
        const form = document.getElementById(FORM_ID);
        if (!form) return {};

        const snapshot = WIZARD_FORM_FIELDS.reduce((fields, field) => {
            fields[field] = form.querySelector(`[name="${field}"]`)?.value || '';
            return fields;
        }, {});
        snapshot.snack_recipes = getSnackRecipeValues(form);

        return snapshot;
    }

    function applyFormSnapshot(snapshot) {
        const form = document.getElementById(FORM_ID);
        if (!form || !snapshot) return;

        WIZARD_FORM_FIELDS.forEach(field => {
            const input = form.querySelector(`[name="${field}"]`);
            if (input) {
                input.value = snapshot[field] || '';
            }
        });

        setSnackRecipeRows(Array.isArray(snapshot.snack_recipes) ? snapshot.snack_recipes : []);
        updateMealLayout();
    }

    function storeCurrentWizardStep() {
        const form = document.getElementById(FORM_ID);
        if (!form) return [];

        const index = Number(form.dataset.wizardStep || 0);
        const menus = getPendingWizardMenus();
        menus[index] = collectFormSnapshot();
        setPendingWizardMenus(menus);
        return menus;
    }

    function updateWizardControls() {
        const form = document.getElementById(FORM_ID);
        const previousBtn = document.getElementById('previousWizardStepBtn');
        if (!form || !previousBtn) return;

        const index = Number(form.dataset.wizardStep || 0);
        previousBtn.style.display = form.dataset.entryMode === 'wizard' && index > 0 ? '' : 'none';
    }

    function resetDishFields() {
        const form = document.getElementById(FORM_ID);
        if (!form) return;

        DISH_FIELDS.forEach(field => {
            const select = form.querySelector(`[name="${field}"]`);
            if (select) select.value = '';
        });

        const menuIdField = document.getElementById('menuIdField');
        if (menuIdField) menuIdField.value = '';
        delete form.dataset.menuData;
        setSnackRecipeRows([]);
    }

    function createSnackDishRow(value = '') {
        const template = document.getElementById('snackDishRowTemplate');
        const container = document.getElementById('snackDishFields');
        const form = document.getElementById(FORM_ID);
        if (!template || !container || !form) return null;

        const fragment = template.content.cloneNode(true);
        const row = fragment.querySelector('.snack-dish-row');
        const select = fragment.querySelector('select[name="snack_recipes[]"]');
        const removeBtn = fragment.querySelector('.btn-remove-snack-dish');
        const mealPeriodId = form.querySelector('select[name="meal_period"]')?.value || '';

        if (select) {
            Array.from(select.options).forEach(option => {
                if (!option.value) return;
                if (!recipeMatchesMealPeriod(option, mealPeriodId)) {
                    option.remove();
                }
            });
            select.value = value;
            if (value && select.value !== value) {
                select.value = '';
            }
            select.addEventListener('change', () => {
                clearTimeout(select._nutritionTimeout);
                select._nutritionTimeout = setTimeout(calculateMenuNutrition, DEBOUNCE_DELAY);
            });
        }

        if (removeBtn) {
            removeBtn.addEventListener('click', () => {
                row?.remove();
                calculateMenuNutrition();
            });
        }

        container.appendChild(fragment);
        return row;
    }

    function setSnackRecipeRows(values = []) {
        const container = document.getElementById('snackDishFields');
        if (!container) return;

        container.innerHTML = '';
        values.filter(Boolean).forEach(value => createSnackDishRow(String(value)));
    }

    function clearLunchDishFields() {
        const form = document.getElementById(FORM_ID);
        if (!form) return;

        DISH_FIELDS.forEach(field => {
            const select = form.querySelector(`[name="${field}"]`);
            if (select) select.value = '';
        });
    }

    function hasEnteredDishes() {
        const form = document.getElementById(FORM_ID);
        if (!form) return false;

        return DISH_FIELDS.some(field => !!form.querySelector(`[name="${field}"]`)?.value)
            || getSnackRecipeValues(form).length > 0;
    }

    function filterSnackOptionsForMeal() {
        const form = document.getElementById(FORM_ID);
        const mealPeriodId = form?.querySelector('select[name="meal_period"]')?.value || '';
        form?.querySelectorAll('select[name="snack_recipes[]"]').forEach(select => {
            Array.from(select.options).forEach(option => {
                if (!option.value) return;
                option.hidden = !recipeMatchesMealPeriod(option, mealPeriodId);
            });

            const selectedOption = select.selectedOptions?.[0];
            if (selectedOption?.value && selectedOption.hidden) {
                select.value = '';
            }
        });
    }

    function filterLunchOptionsForMeal() {
        const form = document.getElementById(FORM_ID);
        const mealPeriodId = form?.querySelector('select[name="meal_period"]')?.value || '';

        DISH_FIELDS.forEach(field => {
            const select = form?.querySelector(`select[name="${field}"]`);
            if (!select) return;

            Array.from(select.options).forEach(option => {
                if (!option.value) return;
                option.hidden = !recipeMatchesMealPeriod(option, mealPeriodId);
            });

            const selectedOption = select.selectedOptions?.[0];
            if (selectedOption?.value && selectedOption.hidden) {
                select.value = '';
            }
        });
    }

    function updateMealLayout() {
        const form = document.getElementById(FORM_ID);
        const lunchFields = document.querySelectorAll('#' + MODAL_ID + ' .ejedilnik-dish-fields > .form-group');
        const snackFields = document.getElementById('snackDishFields');
        const addSnackBtn = document.getElementById('addSnackDishBtn');
        const snackAddBtnWrapper = document.getElementById('snackAddBtnWrapper');
        const snackMode = isSnackMeal(form);
        const readonlyMode = form?.dataset.currentMode === 'view';

        lunchFields.forEach(field => {
            field.style.display = snackMode ? 'none' : '';
        });

        if (snackFields) {
            snackFields.style.display = snackMode ? '' : 'none';
        }
        if (addSnackBtn) {
            addSnackBtn.style.display = snackMode && !readonlyMode ? 'inline-flex' : 'none';
        }
        if (snackAddBtnWrapper) {
            snackAddBtnWrapper.style.display = snackMode && !readonlyMode ? 'flex' : 'none';
        }

        if (snackMode) {
            clearLunchDishFields();
            filterSnackOptionsForMeal();
        } else {
            setSnackRecipeRows([]);
            filterLunchOptionsForMeal();
        }
    }

    function getDuplicateDishSelectionMessage(form) {
        if (!form) return '';

        if (isSnackMeal(form)) {
            const seenSnacks = new Set();
            for (const value of getSnackRecipeValues(form)) {
                if (seenSnacks.has(value)) {
                    return 'Ista jed je pri malici izbrana večkrat. Za vsak vnos izberi drugo jed.';
                }
                seenSnacks.add(value);
            }
            return '';
        }

        const dishLabels = {
            predjed: 'Predjed',
            glavna_jed: 'Glavna jed',
            priloga: 'Priloga',
            solata: 'Solata',
            sladica: 'Sladica'
        };
        const seenRecipes = new Map();

        for (const [fieldName, label] of Object.entries(dishLabels)) {
            const value = form.querySelector(`[name="${fieldName}"]`)?.value;
            if (!value) continue;

            if (!seenRecipes.has(value)) {
                seenRecipes.set(value, label);
                continue;
            }

            return `Isti recept je izbran večkrat (${seenRecipes.get(value)} in ${label}). Za vsako polje izberi drug recept.`;
        }

        return '';
    }

    function getInvalidDishCategoryMessage(form) {
        if (!form) return '';
        if (isSnackMeal(form)) return '';

        const dishLabels = {
            predjed: 'Predjed',
            glavna_jed: 'Glavna jed',
            priloga: 'Priloga',
            solata: 'Solata',
            sladica: 'Sladica'
        };

        for (const [fieldName, expectedCategoryId] of Object.entries(EXPECTED_DISH_CATEGORIES)) {
            const select = form.querySelector(`[name="${fieldName}"]`);
            const selectedOption = select?.selectedOptions?.[0];
            const value = select?.value;

            if (!value || !selectedOption) {
                continue;
            }

            const actualCategoryId = Number(selectedOption.dataset.categoryId || 0);
            if (actualCategoryId && actualCategoryId !== expectedCategoryId) {
                return `Recept "${selectedOption.textContent.trim()}" ne spada v polje "${dishLabels[fieldName]}". Osveži stran in izberi jed ponovno.`;
            }
        }

        return '';
    }

    function sanitizeDishSelectionsByCategory(form) {
        if (!form) return;

        for (const [fieldName, expectedCategoryId] of Object.entries(EXPECTED_DISH_CATEGORIES)) {
            const select = form.querySelector(`[name="${fieldName}"]`);
            const selectedOption = select?.selectedOptions?.[0];
            if (!select || !selectedOption || !select.value) {
                continue;
            }

            const actualCategoryId = Number(selectedOption.dataset.categoryId || 0);
            if (actualCategoryId && actualCategoryId !== expectedCategoryId) {
                select.value = '';
            }
        }
    }

    function configureEntryMode(data = {}) {
        const form = document.getElementById(FORM_ID);
        const modal = document.getElementById(MODAL_ID);
        const stepper = modal?.querySelector('.meal-period-stepper');
        const mealSelect = form?.querySelector('select[name="meal_period"]');

        if (!form) return;

        const mode = data.wizard ? 'wizard' : 'single';
        form.dataset.entryMode = mode;
        form.dataset.wizardStep = '0';
        form.dataset.completedSteps = '[]';
        form.dataset.pendingWizardMenus = '[]';
        modal?.classList.toggle('is-wizard-entry', mode === 'wizard');
        modal?.classList.toggle('is-single-entry', mode === 'single');

        if (stepper) {
            stepper.style.display = mode === 'wizard' ? 'flex' : 'none';
        }

        if (mode === 'wizard') {
            const firstMealId = getCurrentWizardMealId();
            if (mealSelect && firstMealId) {
                mealSelect.value = firstMealId;
            }
        }

        updateMealStepper();
        updateSubmitButton();
        updateWizardControls();
    }

    function updateSubmitButton() {
        const form = document.getElementById(FORM_ID);
        const submitLabel = document.querySelector('[data-menu-submit-label]');
        if (!form || !submitLabel) return;

        if (form.dataset.entryMode !== 'wizard') {
            submitLabel.textContent = 'Shrani jedilnik';
            return;
        }

        const mealIds = getWizardMealIds();
        const index = Number(form.dataset.wizardStep || 0);
        submitLabel.textContent = index >= mealIds.length - 1 ? 'Shrani jedilnik' : 'Naprej';
    }

    function updateMealStepper() {
        const form = document.getElementById(FORM_ID);
        const mealTypeSelect = form?.querySelector('select[name="meal_period"]');
        if (!mealTypeSelect) return;

        const steps = document.querySelectorAll('#' + MODAL_ID + ' .meal-period-stepper .step');
        const completed = getCompletedWizardSteps();

        steps.forEach(step => {
            const isActive = step.dataset.mealStepId === mealTypeSelect.value;
            const isCompleted = completed.includes(String(step.dataset.mealStepId));
            step.classList.toggle('active', isActive);
            step.classList.toggle('completed', isCompleted);

            const stepNum = step.querySelector('.step-num');
            if (stepNum) {
                if (isCompleted) {
                    stepNum.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i>';
                } else {
                    const index = Array.from(steps).indexOf(step) + 1;
                    stepNum.textContent = String(index);
                }
            }
        });

        document.querySelectorAll('#' + MODAL_ID + ' .meal-period-stepper .step-line').forEach(line => {
            const prevStep = line.previousElementSibling;
            line.classList.toggle('active', prevStep?.classList.contains('completed'));
        });

        updateSubmitButton();
        updateWizardControls();
    }

    /**
     * Open meal modal in specified mode
     * @param {string} mode - 'create', 'edit', or 'view'
     * @param {Object} data - Data to populate the form
     */
    window.openMealModal = async function(mode, data = {}) {
        const modal = document.getElementById(MODAL_ID);
        const form = document.getElementById(FORM_ID);

        if (!modal || !form) {
            console.error('[MealModal] Modal or form not found');
            return;
        }

        form.dataset.currentMode = mode;
        setMealFormVisible(true);

        // Set modal title based on mode
        setMealFormTitle(mode === 'create' ? 'Dodaj nov jedilnik' :
                         mode === 'edit' ? 'Uredi jedilnik' :
                         'Pregled jedilnika');

        // Show/hide action buttons based on mode
        const createActions = document.getElementById('formActionsCreate');
        const viewActions = document.getElementById('formActionsView');

        if (mode === 'view') {
            if (createActions) createActions.style.display = 'none';
            if (viewActions) viewActions.style.display = 'flex';
        } else {
            if (createActions) createActions.style.display = 'flex';
            if (viewActions) viewActions.style.display = 'none';
        }

        const editBtn = document.getElementById('editMenuBtn');
        if (editBtn) {
            editBtn.style.display = mode === 'view' && data.has_consumption ? 'none' : '';
        }

        // Enable/disable form fields based on mode
        const isReadonly = mode === 'view';
        form.querySelectorAll('input, select, button[type="submit"], .btn-add-snack-dish, .btn-remove-snack-dish').forEach(el => {
            el.disabled = isReadonly;
        });

        // Populate form with data
        if (mode === 'create') {
            form.reset();
            delete form.dataset.menuData;
            setPresetFieldsLocked(false);
            const menuIdField = document.getElementById('menuIdField');
            if (menuIdField) menuIdField.value = '';

            // Pre-fill date and meal type if provided
            if (data.date) {
                const dateInput = form.querySelector('[name="date"]');
                if (dateInput) dateInput.value = data.date;
            }
            if (data.mealType) {
                const mealSelect = form.querySelector('[name="meal_period"]');
                if (mealSelect) {
                    setSelectValueBySlug(mealSelect, data.mealType);
                }
            }
            if (data.cantina) {
                const cantinaSelect = form.querySelector('[name="cantina"]');
                if (cantinaSelect) {
                    cantinaSelect.value = String(data.cantina);
                }
            } else {
                const cantinaSelect = form.querySelector('[name="cantina"]');
                if (cantinaSelect) {
                    cantinaSelect.value = '';
                }
            }
            configureEntryMode(data);
            sanitizeDishSelectionsByCategory(form);
            updateMealLayout();
            setPresetFieldsLocked(Boolean(data.date && data.mealType && !data.wizard));
        } else {
            setPresetFieldsLocked(false);
            // Store menu data for later use (edit/delete)
            form.dataset.menuData = JSON.stringify(data);

            // Populate form fields
            await populateMealForm(data);
            configureEntryMode({ wizard: false });
            sanitizeDishSelectionsByCategory(form);
            updateMealLayout();
        }

        // Calculate nutrition
        updateMealStepper();
        const mealTypeSelect = form.querySelector('select[name="meal_period"]');
        if (mealTypeSelect) {
            mealTypeSelect.dataset.previousValue = mealTypeSelect.value || '';
        }
        if (isReadonly) {
            form.querySelectorAll('input, select, button[type="submit"], .btn-add-snack-dish, .btn-remove-snack-dish').forEach(el => {
                el.disabled = true;
            });
        }
        await calculateMenuNutrition();
    };

    /**
     * Close meal modal
     */
    window.closeMealModal = function() {
        setMealFormVisible(false);
    };

    /**
     * Legacy function for backwards compatibility
     * @param {Object} menuData - Menu data object
     */
    window.openCreateMenuModalWithData = async function(menuData) {
        await openMealModal('view', menuData);
    };

    // ===== Form Population =====

    /**
     * Populate form with menu data
     * @param {Object} menu - Menu data object
     */
    async function populateMealForm(menu) {
        const form = document.getElementById(FORM_ID);
        if (!form) return;

        // Set menu_id in hidden field
        const menuIdField = document.getElementById('menuIdField');
        if (menuIdField) {
            menuIdField.value = menu.id || menu.menu_id || '';
        }

        // Set date
        const dateInput = form.querySelector('[name="date"]');
        if (dateInput && menu.date) {
            dateInput.value = menu.date;
        }

        // Set meal period
        const mealPeriodSelect = form.querySelector('[name="meal_period"]');
        if (mealPeriodSelect && (menu.meal || menu.meal_type)) {
            setSelectValueByTextOrValue(mealPeriodSelect, menu.meal || menu.meal_type);
        }

        // Set cantina
        const cantinaSelect = form.querySelector('[name="cantina"]');
        if (cantinaSelect && (menu.cantina || menu.cantina_id)) {
            setSelectValueByTextOrValue(cantinaSelect, menu.cantina || menu.cantina_id);
        }

        // Set menu option
        const menuOptionSelect = form.querySelector('[name="menu_option"]');
        if (menuOptionSelect && (menu.menu_type || menu.menu_option)) {
            setSelectValueByTextOrValue(menuOptionSelect, menu.menu_type || menu.menu_option);
        }

        updateMealLayout();

        // Set dish fields
        const dishFields = ['predjed', 'glavna_jed', 'priloga', 'solata', 'sladica'];
        dishFields.forEach(field => {
            const select = form.querySelector(`[name="${field}"]`);
            if (!select) return;

            const recipeId = menu[field];
            if (recipeId) {
                select.value = recipeId;
            } else if (menu[field + '_name']) {
                // Try to match by recipe name
                const match = Array.from(select.options).find(
                    o => o.textContent.trim().toLowerCase() === menu[field + '_name'].trim().toLowerCase()
                );
                if (match) select.value = match.value;
            } else {
                select.value = '';
            }
        });

        if (isSnackMeal(form)) {
            const recipeIds = Array.isArray(menu.recipe_ids)
                ? menu.recipe_ids
                : String(menu.recipe_ids || '')
                    .split(',')
                    .map(value => value.trim())
                    .filter(Boolean);

            setSnackRecipeRows(recipeIds);
        }
    }

    /**
     * Set select value by matching text content or value
     * @param {HTMLSelectElement} select - Select element
     * @param {string} value - Value to set
     */
    function setSelectValueByTextOrValue(select, value) {
        if (!select || !value) return;

        // Try to set by value first
        select.value = value;

        // If that didn't work, try to match by text
        if (select.value !== value) {
            // Normalize: replace underscores with spaces for comparison
            const normalizedValue = String(value).trim().toLowerCase().replace(/_/g, ' ');

            const match = Array.from(select.options).find(
                opt => opt.textContent.trim().toLowerCase().replace(/_/g, ' ') === normalizedValue
            );
            if (match) select.value = match.value;
        }
    }

    /**
     * Set select value using meal period slug (e.g., 'malica' -> ID)
     * @param {HTMLSelectElement} select - Select element
     * @param {string} slug - Meal period slug
     */
    function setSelectValueBySlug(select, slug) {
        if (!select || !slug) return;

        const map = window.MEAL_PERIOD_BY_SLUG || {};
        const id = map[slug];

        if (id) {
            select.value = id;
        } else {
            // Fallback: try to match by text
            const wanted = slug.replace(/_/g, ' ');
            const opt = Array.from(select.options)
                .find(o => o.textContent.trim().toLowerCase() === wanted.toLowerCase());
            if (opt) select.value = opt.value;
        }
    }

    // ===== Nutrition Calculator =====

    /**
     * Get nutrition data for a recipe (with caching)
     * @param {string} recipeId - Recipe ID
     * @returns {Promise<Object|null>} Nutrition data or null
     */
    async function getRecipeNutrition(recipeId) {
        if (!recipeId || recipeId === '') return null;

        const cacheKey = `${NUTRITION_CACHE_VERSION}:${recipeId}`;
        if (NUTRITION_CACHE.has(cacheKey)) {
            return NUTRITION_CACHE.get(cacheKey);
        }

        try {
            const response = await fetch(window.location.href.split('#')[0], {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
                },
                body: new URLSearchParams({
                    ajax: 'recipe',
                    id: recipeId
                })
            });

            const result = await response.json();
            if (result.success && result.data && result.data.nutrition) {
                NUTRITION_CACHE.set(cacheKey, result.data.nutrition);
                return result.data.nutrition;
            }
        } catch (error) {
            console.error('Error fetching recipe nutrition:', error);
        }

        return null;
    }

    /**
     * Calculate total nutrition for selected recipes
     */
    window.calculateMenuNutrition = async function() {
        const form = document.getElementById(FORM_ID);
        if (!form) return;

        const courseSelects = {
            glavna_jed: form.querySelector('select[name="glavna_jed"]'),
            priloga: form.querySelector('select[name="priloga"]'),
            solata: form.querySelector('select[name="solata"]'),
            predjed: form.querySelector('select[name="predjed"]'),
            sladica: form.querySelector('select[name="sladica"]')
        };

        form.querySelectorAll('select[name="snack_recipes[]"]').forEach((select, index) => {
            courseSelects[`snack_${index}`] = select;
        });

        const totalNutrition = {
            energy_kcal: 0,
            protein: 0,
            carbs: 0,
            fat: 0,
            fiber: 0,
            sugar: 0,
            salt: 0
        };

        // Collect nutrition data for all selected recipes
        for (const [course, select] of Object.entries(courseSelects)) {
            if (select && select.value && select.value !== '') {
                const nutrition = await getRecipeNutrition(select.value);
                if (nutrition) {
                    totalNutrition.energy_kcal += Number(nutrition.energy_kcal) || 0;
                    totalNutrition.protein += Number(nutrition.protein) || 0;
                    totalNutrition.carbs += Number(nutrition.carbs) || 0;
                    totalNutrition.fat += Number(nutrition.fat) || 0;
                    totalNutrition.fiber += Number(nutrition.fiber) || 0;
                    totalNutrition.sugar += Number(nutrition.sugar) || 0;
                    totalNutrition.salt += Number(nutrition.salt) || 0;
                }
            }
        }

        // Use the NutritionCalculator class if available
        if (window.menuNutritionCalculator) {
            window.menuNutritionCalculator.updateDisplay(totalNutrition);
        }

        // Update energy warning display
        await updateEnergyWarning(totalNutrition.energy_kcal);

        // Update allergens display
        await updateMenuAllergens(courseSelects);
    };

    function setStatusBarState(item, bar, state, width) {
        if (item) {
            item.classList.remove('warning-none', 'warning-below', 'warning-above', 'warning-loading');
            item.classList.add(state);
        }

        if (bar) {
            bar.style.width = `${Math.max(0, Math.min(100, width))}%`;
            bar.style.backgroundColor = state === 'warning-none'
                ? 'var(--prog-green)'
                : state === 'warning-above'
                    ? 'var(--prog-red)'
                    : 'var(--prog-orange)';
        }
    }

    function updateGuidelinesBar(state, width, message) {
        const item = document.getElementById('menuGuidelinesWarning');
        const content = document.getElementById('menuGuidelinesContent');
        const bar = document.getElementById('menuGuidelinesProgressBar');

        if (content) {
            content.textContent = message;
        }

        setStatusBarState(item, bar, state, width);
    }

    /**
     * Update energy warning display based on current meal type and total energy
     */
    async function updateEnergyWarning(totalEnergyKcal) {
        const form = document.getElementById(FORM_ID);
        if (!form) return;

        const warningBox = document.getElementById('menuEnergyWarning');
        const warningTitle = document.getElementById('menuEnergyWarningTitle');
        const warningContent = document.getElementById('menuEnergyWarningContent');
        const progressBar = document.getElementById('menuEnergyProgressBar');

        if (!warningBox || !warningTitle || !warningContent || !progressBar) {
            console.warn('[MealModal] Energy warning elements not found');
            return;
        }

        // Get selected meal type
        const mealTypeSelect = form.querySelector('select[name="meal_period"]');
        if (!mealTypeSelect || !mealTypeSelect.value) {
            // No meal type selected yet
            warningBox.style.display = '';
            warningTitle.textContent = 'Energijska vrednost';
            warningContent.textContent = 'Izberi obrok';
            setStatusBarState(warningBox, progressBar, 'warning-loading', 0);
            updateGuidelinesBar('warning-loading', 0, 'Izberi obrok');
            return;
        }

        // Get the text of the selected option
        const selectedOption = mealTypeSelect.options[mealTypeSelect.selectedIndex];
        const mealTypeName = selectedOption ? selectedOption.text.trim() : '';

        // Check if we have limits for this meal type
        const limits = ENERGY_LIMITS[mealTypeName];
        if (!limits) {
            // No limits defined for this meal type (e.g., Zajtrk)
            warningBox.style.display = '';
            const energyText = totalEnergyKcal > 0 ? `${Math.round(totalEnergyKcal)} kcal` : 'Izberi jedi';
            warningTitle.textContent = 'Energijska vrednost';
            warningContent.textContent = energyText;
            setStatusBarState(warningBox, progressBar, totalEnergyKcal > 0 ? 'warning-none' : 'warning-loading', totalEnergyKcal > 0 ? 100 : 0);
            updateGuidelinesBar(totalEnergyKcal > 0 ? 'warning-none' : 'warning-loading', totalEnergyKcal > 0 ? 100 : 0, totalEnergyKcal > 0 ? 'Brez omejitve' : 'Izberi jedi');
            return;
        }

        // Show the warning box
        warningBox.style.display = '';

        // If no energy yet (no recipes selected)
        if (totalEnergyKcal === 0) {
            warningTitle.textContent = 'Energijska vrednost';
            warningContent.textContent = `${limits.min}-${limits.max} kcal`;
            setStatusBarState(warningBox, progressBar, 'warning-loading', 0);
            updateGuidelinesBar('warning-loading', 12, 'Izberi jedi');
            return;
        }

        // Calculate percentage relative to max limit
        const percentage = Math.min((totalEnergyKcal / limits.max) * 100, 100);

        // Determine warning state
        let warningClass = 'warning-none';
        let warningTitleText = 'Energijska vrednost';
        let warningMessage = `${Math.round(totalEnergyKcal)} kcal`;
        let guidelinesWidth = 100;
        let guidelinesMessage = 'Znotraj priporočil';

        if (totalEnergyKcal < limits.min) {
            // Below minimum
            warningClass = 'warning-below';
            warningTitleText = 'Premalo kalorij';
            warningMessage = `${Math.round(totalEnergyKcal)} / ${limits.min} kcal`;
            guidelinesWidth = Math.max(12, Math.min(95, (totalEnergyKcal / limits.min) * 100));
            guidelinesMessage = 'Pod priporočilom';
        } else if (totalEnergyKcal > limits.max) {
            // Above maximum
            warningClass = 'warning-above';
            warningTitleText = 'Preveč kalorij';
            warningMessage = `${Math.round(totalEnergyKcal)} / ${limits.max} kcal`;
            guidelinesWidth = 100;
            guidelinesMessage = 'Nad priporočilom';
        } else {
            // Within range
            warningClass = 'warning-none';
            warningTitleText = 'Znotraj priporočil';
        }

        // Apply warning state
        warningTitle.textContent = warningTitleText;
        warningContent.textContent = warningMessage;
        setStatusBarState(warningBox, progressBar, warningClass, percentage);
        updateGuidelinesBar(warningClass, guidelinesWidth, guidelinesMessage);
    }

    /**
     * Collect and display all unique allergens from selected recipes
     */
    async function updateMenuAllergens(courseSelects) {
        if (!window.allergenManager) return;

        // Collect allergens from all selected recipes
        const allergenSources = [];
        for (const [course, select] of Object.entries(courseSelects)) {
            if (select && select.value && select.value !== '') {
                const allergens = await getRecipeAllergens(select.value);
                if (allergens && Array.isArray(allergens)) {
                    allergenSources.push(allergens);
                }
            }
        }

        // Aggregate and render using AllergenManager
        const uniqueAllergens = window.allergenManager.aggregateAllergens(allergenSources);

        window.allergenManager.renderAllergenIcons('menuAllergenIcons', uniqueAllergens, {
            iconSize: 48,
            enableTooltips: true,
            emptyMessage: 'Brez označenih alergenov v meniju'
        });
    }

    /**
     * Fetch allergens for a specific recipe
     * Gets allergens from the recipe option's data attribute
     * @param {number} recipeId
     * @returns {Promise<Array>}
     */
    async function getRecipeAllergens(recipeId) {
        if (!recipeId) return [];

        // Check cache first
        const cacheKey = `allergens_${recipeId}`;
        if (NUTRITION_CACHE.has(cacheKey)) {
            const cached = NUTRITION_CACHE.get(cacheKey);
            return cached;
        }

        // Try to get allergens from the select option's data attribute
        const form = document.getElementById(FORM_ID);
        if (form) {
            const selects = form.querySelectorAll('select[name="predjed"], select[name="glavna_jed"], select[name="priloga"], select[name="solata"], select[name="sladica"], select[name="snack_recipes[]"]');
            for (const select of selects) {
                const option = select.querySelector(`option[value="${recipeId}"]`);
                if (option) {
                    if (option.dataset.allergens) {
                        try {
                            const allergens = JSON.parse(option.dataset.allergens);
                            NUTRITION_CACHE.set(cacheKey, allergens);
                            return allergens;
                        } catch (e) {
                            console.error(`[MealModal] Failed to parse allergens for recipe ${recipeId}:`, e);
                        }
                    } else {
                        console.warn(`[MealModal] Recipe ${recipeId} option has no allergens data attribute`);
                    }
                }
            }
        }

        console.warn(`[MealModal] No allergen data found for recipe ${recipeId}`);
        return [];
    }

    async function saveWizardStep() {
        const form = document.getElementById(FORM_ID);
        if (!form) return;

        const submitBtn = document.getElementById('menuSubmitBtn');
        const submitLabel = document.querySelector('[data-menu-submit-label]');
        const originalLabel = submitLabel?.textContent || '';

        try {
            const mealId = form.querySelector('select[name="meal_period"]')?.value;
            const completed = getCompletedWizardSteps();
            if (mealId) {
                completed.push(String(mealId));
                setCompletedWizardSteps(completed);
            }

            const mealIds = getWizardMealIds();
            const currentIndex = Number(form.dataset.wizardStep || 0);
            const pendingMenus = storeCurrentWizardStep();

            if (currentIndex >= mealIds.length - 1) {
                if (submitBtn) submitBtn.disabled = true;
                if (submitLabel) submitLabel.textContent = 'Shranjujem...';

                for (let i = 0; i < mealIds.length; i++) {
                    if (!pendingMenus[i]?.meal_period) {
                        showWarningModal({
                            type: 'info',
                            title: 'Manjkajoči koraki',
                            message: 'Pred shranjevanjem izpolni vse korake jedilnika.',
                            confirmText: 'V redu'
                        });
                        return;
                    }
                }

                for (const menu of pendingMenus.slice(0, mealIds.length)) {
                    const payload = new FormData();
                    Object.entries(menu).forEach(([key, value]) => {
                        if (Array.isArray(value)) {
                            value.forEach(item => payload.append(`${key}[]`, item));
                            return;
                        }
                        payload.set(key, value);
                    });
                    payload.set('ajax', 'save_menu');

                    const response = await fetch(window.BASE_URL + 'e-jedilnik', {
                        method: 'POST',
                        credentials: 'same-origin',
                        body: payload
                    });

                    const result = await response.json();

                    if (!result.success) {
                        showWarningModal({
                            type: result.code === 'already_exists' ? 'warning' : 'info',
                            title: result.code === 'already_exists' ? 'Meni že obstaja' : 'Napaka',
                            message: result.message || 'Menija ni bilo mogoče shraniti.',
                            confirmText: 'V redu'
                        });
                        return;
                    }
                }

                updateMealStepper();
                showSuccessModal('Jedilniki so bili uspešno shranjeni!');
                setTimeout(() => {
                    const url = new URL(window.location.href);
                    url.searchParams.delete('add');
                    window.location.href = url.toString();
                }, 1000);
                return;
            }

            form.dataset.wizardStep = String(currentIndex + 1);
            const nextMealId = mealIds[currentIndex + 1];
            const mealSelect = form.querySelector('select[name="meal_period"]');
            if (mealSelect && nextMealId) {
                mealSelect.dataset.programmaticChange = 'true';
                mealSelect.value = nextMealId;
                delete mealSelect.dataset.programmaticChange;
            }

            if (pendingMenus[currentIndex + 1]) {
                applyFormSnapshot(pendingMenus[currentIndex + 1]);
            } else {
                resetDishFields();
                if (mealSelect && nextMealId) {
                    mealSelect.dataset.programmaticChange = 'true';
                    mealSelect.value = nextMealId;
                    mealSelect.dataset.previousValue = nextMealId;
                    delete mealSelect.dataset.programmaticChange;
                }
                updateMealLayout();
            }
            updateMealStepper();
            await calculateMenuNutrition();
        } catch (error) {
            console.error('[MealModal] Error saving wizard step:', error);
            showWarningModal({
                type: 'info',
                title: 'Napaka',
                message: 'Napaka pri shranjevanju jedilnika.',
                confirmText: 'V redu'
            });
        } finally {
            if (submitBtn) submitBtn.disabled = false;
            if (submitLabel && submitLabel.textContent === 'Shranjujem...') {
                submitLabel.textContent = originalLabel;
                updateSubmitButton();
            }
        }
    }

    async function goToPreviousWizardStep() {
        const form = document.getElementById(FORM_ID);
        if (!form || form.dataset.entryMode !== 'wizard') return;

        const mealIds = getWizardMealIds();
        const currentIndex = Number(form.dataset.wizardStep || 0);
        if (currentIndex <= 0) return;

        const pendingMenus = storeCurrentWizardStep();
        const previousIndex = currentIndex - 1;
        form.dataset.wizardStep = String(previousIndex);

        if (pendingMenus[previousIndex]) {
            applyFormSnapshot(pendingMenus[previousIndex]);
        } else {
            const mealSelect = form.querySelector('select[name="meal_period"]');
            resetDishFields();
            if (mealSelect && mealIds[previousIndex]) {
                mealSelect.dataset.programmaticChange = 'true';
                mealSelect.value = mealIds[previousIndex];
                mealSelect.dataset.previousValue = mealIds[previousIndex];
                delete mealSelect.dataset.programmaticChange;
            }
            updateMealLayout();
        }

        setCompletedWizardSteps(mealIds.slice(0, previousIndex));
        updateMealStepper();
        await calculateMenuNutrition();
    }

    function resetWizardDraft() {
        const form = document.getElementById(FORM_ID);
        if (!form) return;

        form.dataset.wizardStep = '0';
        form.dataset.completedSteps = '[]';
        form.dataset.pendingWizardMenus = '[]';
    }

    function handleCancelClick() {
        const form = document.getElementById(FORM_ID);
        const isWizard = form?.dataset.entryMode === 'wizard';

        if (!isWizard) {
            closeMealModal();
            return;
        }

        const discard = () => {
            resetWizardDraft();
            closeMealModal();
        };

        if (typeof showWarningModal === 'function') {
            showWarningModal({
                type: 'warning',
                title: 'Prekliči kreiranje menijev?',
                message: 'Ali želiš res preklicati kreiranje menijev za ta dan? Vsi jedilniki, ki si jih vpisal v tem postopku, bodo pobrisani.',
                confirmText: 'Da, pobriši',
                cancelText: 'Ne',
                onConfirm: discard
            });
            return;
        }

        if (window.confirm('Ali želiš res preklicati kreiranje menijev za ta dan?')) {
            discard();
        }
    }

    function handleMealTypeChange(mealTypeSelect) {
        const form = document.getElementById(FORM_ID);
        const previousValue = mealTypeSelect.dataset.previousValue || '';
        const nextValue = mealTypeSelect.value || '';

        if (mealTypeSelect.dataset.programmaticChange === 'true') {
            mealTypeSelect.dataset.previousValue = nextValue;
            updateMealLayout();
            updateMealStepper();
            clearTimeout(mealTypeSelect._nutritionTimeout);
            mealTypeSelect._nutritionTimeout = setTimeout(calculateMenuNutrition, DEBOUNCE_DELAY);
            return;
        }

        const previousWasSnack = SNACK_MEAL_SLUGS.includes(getMealSlugById(previousValue));
        const nextIsLunch = getMealSlugById(nextValue) === 'kosilo';

        const applyChange = () => {
            mealTypeSelect.dataset.previousValue = nextValue;
            updateMealLayout();
            updateMealStepper();
            clearTimeout(mealTypeSelect._nutritionTimeout);
            mealTypeSelect._nutritionTimeout = setTimeout(calculateMenuNutrition, DEBOUNCE_DELAY);
        };

        if (previousValue && previousWasSnack && nextIsLunch && hasEnteredDishes()) {
            const revertChange = () => {
                mealTypeSelect.value = previousValue;
                mealTypeSelect.dataset.previousValue = previousValue;
                updateMealLayout();
                updateMealStepper();
            };

            if (typeof showWarningModal === 'function') {
                showWarningModal({
                    type: 'warning',
                    title: 'Sprememba tipa obroka',
                    message: 'Ali želiš nadaljevati? Vnosi za malico bodo pobrisani.',
                    confirmText: 'Da, nadaljuj',
                    cancelText: 'Prekliči',
                    onConfirm: applyChange,
                    onCancel: revertChange
                });
                return;
            }

            if (!window.confirm('Ali želiš nadaljevati? Vnosi za malico bodo pobrisani.')) {
                revertChange();
                return;
            }
        }

        applyChange();
    }

    // ===== Event Handlers =====

    /**
     * Handle form submission
     */
    function handleFormSubmit(e) {
        const form = e.target;
        const isWizard = form.dataset.entryMode === 'wizard';
        const snackMode = isSnackMeal(form);

        if (snackMode && getSnackRecipeValues(form).length === 0) {
            e.preventDefault();
            showWarningModal({
                type: 'info',
                title: 'Obvezno polje',
                message: 'Dodaj vsaj eno jed za malico pred shranjevanjem.',
                confirmText: 'V redu'
            });
            return;
        }

        // Check if mandatory field "Glavna jed" (main dish) is filled
        const glavnaJed = form.querySelector('[name="glavna_jed"]')?.value;

        if (!snackMode && !glavnaJed) {
            e.preventDefault();
            showWarningModal({
                type: 'info',
                title: 'Obvezno polje',
                message: 'Glavna jed je obvezna. Prosimo, izberite glavno jed pred shranjevanjem.',
                confirmText: 'V redu'
            });
            return;
        }

        const duplicateSelectionMessage = getDuplicateDishSelectionMessage(form);
        if (duplicateSelectionMessage) {
            e.preventDefault();
            showWarningModal({
                type: 'info',
                title: 'Podvojeni recepti',
                message: duplicateSelectionMessage,
                confirmText: 'V redu'
            });
            return;
        }

        const invalidDishCategoryMessage = getInvalidDishCategoryMessage(form);
        if (invalidDishCategoryMessage) {
            e.preventDefault();
            showWarningModal({
                type: 'info',
                title: 'Nepravilna izbira jedi',
                message: invalidDishCategoryMessage,
                confirmText: 'V redu'
            });
            return;
        }

        // Check optional fields
        const missing = [];
        const optionalFields = ['predjed', 'priloga', 'solata', 'sladica'];

        for (const name of optionalFields) {
            const val = form.querySelector(`[name="${name}"]`)?.value;
            if (!val) missing.push(name);
        }

        // If optional fields are missing, ask for confirmation
        if (!snackMode && missing.length) {
            e.preventDefault();
            const confirmMsg = `Nisi vnesel: ${missing.join(', ')}. Želiš vseeno nadaljevati?`;
            showWarningModal({
                type: 'warning',
                title: 'Nepopolni podatki',
                message: confirmMsg,
                confirmText: 'Nadaljevanje',
                cancelText: 'Prekliči',
                onConfirm: () => {
                    unlockPresetFieldsForSubmit(form);
                    if (isWizard) {
                        saveWizardStep();
                    } else {
                        form.submit();
                    }
                }
            });
            return;
        }

        if (isWizard) {
            e.preventDefault();
            unlockPresetFieldsForSubmit(form);
            saveWizardStep();
            return;
        }

        unlockPresetFieldsForSubmit(form);
    }

    /**
     * Handle delete button click
     */
    async function handleDeleteClick() {
        const form = document.getElementById(FORM_ID);
        const menuData = form.dataset.menuData ? JSON.parse(form.dataset.menuData) : null;
        const menuIdField = document.getElementById('menuIdField');
        const menuId = menuIdField ? menuIdField.value : (menuData?.id || menuData?.menu_id || '');

        if (!menuId || !menuData) {
            showWarningModal({
                type: 'info',
                title: 'Napaka',
                message: 'Ni podatkov o meniju.',
                confirmText: 'V redu'
            });
            return;
        }

        showWarningModal({
            type: 'danger',
            title: 'Potrditev brisanja',
            message: 'Ali ste prepričani, da želite izbrisati ta meni?',
            confirmText: 'Izbriši',
            cancelText: 'Prekliči',
            onConfirm: async () => {
                try {
                    const response = await fetch(window.BASE_URL + 'e-jedilnik', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams({
                            ajax: 'delete_menu',
                            menu_id: menuId,
                            date: menuData.date || '',
                            meal_type: menuData.meal || menuData.meal_type || '',
                            cantina_id: menuData.cantina || menuData.cantina_id || ''
                        })
                    });

                    const result = await response.json();

                    if (result.success) {
                        showSuccessModal('Meni je bil uspešno izbrisan!');
                        setTimeout(() => {
                            closeMealModal();
                            window.location.reload();
                        }, 1500);
                    } else {
                        showWarningModal({
                            type: 'info',
                            title: 'Napaka',
                            message: result.message || 'Neznana napaka',
                            confirmText: 'V redu'
                        });
                    }
                } catch (error) {
                    console.error('[MealModal] Error deleting menu:', error);
                    showWarningModal({
                        type: 'info',
                        title: 'Napaka',
                        message: 'Napaka pri brisanju menija.',
                        confirmText: 'V redu'
                    });
                }
            }
        });
    }

    /**
     * Handle edit button click
     */
    function handleEditClick() {
        const form = document.getElementById(FORM_ID);
        const createActions = document.getElementById('formActionsCreate');
        const viewActions = document.getElementById('formActionsView');

        // Switch to edit mode
        form.dataset.currentMode = 'edit';
        setMealFormTitle('Uredi jedilnik');
        if (createActions) createActions.style.display = 'flex';
        if (viewActions) viewActions.style.display = 'none';

        // Enable all form fields including submit button
        form.querySelectorAll('input, select, button[type="submit"], .btn-add-snack-dish, .btn-remove-snack-dish').forEach(el => {
            el.disabled = false;
        });
        updateMealLayout();
    }

    // ===== Initialization =====

    /**
     * Initialize meal modal
     */
    function initMealModal() {
        const modal = document.getElementById(MODAL_ID);
        const form = document.getElementById(FORM_ID);

        if (!modal || !form) {
            console.warn('[MealModal] Modal or form not found, skipping initialization');
            return;
        }

        // Initialize Menu Nutrition Calculator
        if (typeof NutritionCalculator !== 'undefined') {
            window.menuNutritionCalculator = new NutritionCalculator('menu-nutrition-display', {
                mode: 'total',
                autoUpdate: false
            });
        }

        // Close button handlers
        const closeBtn = document.getElementById('closeMenuModal');
        const cancelBtn = document.getElementById('cancelMenuModal');

        if (closeBtn) {
            closeBtn.addEventListener('click', closeMealModal);
        }
        if (cancelBtn) {
            cancelBtn.addEventListener('click', handleCancelClick);
        }

        const previousWizardStepBtn = document.getElementById('previousWizardStepBtn');
        if (previousWizardStepBtn) {
            previousWizardStepBtn.addEventListener('click', goToPreviousWizardStep);
        }

        const addSnackDishBtn = document.getElementById('addSnackDishBtn');
        if (addSnackDishBtn) {
            addSnackDishBtn.addEventListener('click', () => {
                createSnackDishRow();
                calculateMenuNutrition();
            });
        }

        // Click outside to close (backdrop)
        modal.addEventListener('click', (e) => {
            if (!isInlineMealForm(modal) && e.target === modal) {
                closeMealModal();
            }
        });

        // ESC key to close
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isModalOpen()) {
                closeMealModal();
            }
        });

        // Edit button handler
        const editBtn = document.getElementById('editMenuBtn');
        if (editBtn) {
            editBtn.addEventListener('click', handleEditClick);
        }

        // Delete button handler
        const deleteBtn = document.getElementById('deleteMenuBtn');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', handleDeleteClick);
        }

        // Form submission handler
        form.addEventListener('submit', handleFormSubmit);

        // Add event listeners to recipe selects for nutrition calculation
        const selects = form.querySelectorAll('select[name="glavna_jed"], select[name="priloga"], select[name="solata"], select[name="predjed"], select[name="sladica"]');

        selects.forEach(select => {
            select.addEventListener('change', () => {
                sanitizeDishSelectionsByCategory(form);
                // Debounce the calculation to avoid too many requests
                clearTimeout(select._nutritionTimeout);
                select._nutritionTimeout = setTimeout(calculateMenuNutrition, DEBOUNCE_DELAY);
            });
        });

        // Add event listener to meal type select to trigger energy warning update
        const mealTypeSelect = form.querySelector('select[name="meal_period"]');
        if (mealTypeSelect) {
            mealTypeSelect.dataset.previousValue = mealTypeSelect.value || '';
            mealTypeSelect.addEventListener('change', () => {
                handleMealTypeChange(mealTypeSelect);
            });
        }

        // Watch for modal opening to trigger initial calculation
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                    if (isModalOpen()) {
                        sanitizeDishSelectionsByCategory(form);
                        // Modal opened, calculate nutrition
                        setTimeout(calculateMenuNutrition, 100);
                    }
                }
            });
        });

        observer.observe(modal, {
            attributes: true,
            attributeFilter: ['style']
        });
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMealModal);
    } else {
        initMealModal();
    }

})();
