/**
 * Real-Time Guidelines Warnings for Meal Creation Form
 *
 * Shows energy warnings as user selects recipes in "Dodaj nov jedilnik" modal
 *
 * Features:
 * - Fetches nutrition data for selected recipes
 * - Calculates total energy per meal
 * - Compares against guideline limits per meal type
 * - Updates nutrition calculator with warning colors (green/orange/red)
 * - Non-blocking warnings (user can still save)
 */

(function() {
  'use strict';

  // Energy limits per meal type (from pogoji.php)
  const ENERGY_LIMITS = {
    'Zajtrk': { min: 295, max: 327 },
    'Malica': { min: 295, max: 437 },
    'Dopoldanska malica': { min: 295, max: 437 },
    'Kosilo': { min: 590, max: 764 },
    'Popoldanska malica': { min: 196, max: 218 }
  };

  // Meal type ID to name mapping (will be populated from form options)
  let mealTypeNames = {};

  // Cache for recipe nutrition data
  const nutritionCache = new Map();

  /**
   * Initialize the guidelines warnings system
   */
  function init() {
    // Build meal type mapping
    buildMealTypeMapping();

    // Attach event listeners to recipe selects
    attachRecipeSelectionListeners();

    // Also listen for meal type changes
    const mealTypeSelect = document.getElementById('modalMealType');
    if (mealTypeSelect) {
      mealTypeSelect.addEventListener('change', handleMealTypeChange);
    }
  }

  /**
   * Build mapping of meal type IDs to names
   */
  function buildMealTypeMapping() {
    const mealTypeSelect = document.getElementById('modalMealType');
    if (!mealTypeSelect) return;

    mealTypeNames = {};
    Array.from(mealTypeSelect.options).forEach(option => {
      if (option.value) {
        mealTypeNames[option.value] = option.textContent.trim();
      }
    });
  }

  /**
   * Attach change listeners to all recipe select elements
   */
  function attachRecipeSelectionListeners() {
    const recipeSelects = [
      'predjed',
      'glavna_jed',
      'priloga',
      'solata',
      'sladica'
    ];

    recipeSelects.forEach(fieldName => {
      const select = document.querySelector(`select[name="${fieldName}"]`);
      if (select) {
        select.addEventListener('change', handleRecipeChange);
      }
    });
  }

  /**
   * Handle when user changes meal type
   */
  function handleMealTypeChange() {
    updateGuidelinesDisplay();
    recalculateEnergy();
  }

  /**
   * Handle when user selects/changes a recipe
   */
  function handleRecipeChange(event) {
    recalculateEnergy();
  }

  /**
   * Update the guidelines display (show limits for selected meal type)
   */
  function updateGuidelinesDisplay() {
    const mealTypeSelect = document.getElementById('modalMealType');
    if (!mealTypeSelect || !mealTypeSelect.value) {
      hideGuidelines();
      return;
    }

    const mealTypeName = mealTypeNames[mealTypeSelect.value];
    const limits = ENERGY_LIMITS[mealTypeName];

    if (!limits) {
      hideGuidelines();
      return;
    }

    // Show guideline limits in the calculator
    const limitsContainer = document.querySelector('[data-guideline-limits]');
    if (limitsContainer) {
      limitsContainer.style.display = 'inline-block';
      limitsContainer.querySelector('.guideline-min').textContent = limits.min;
      limitsContainer.querySelector('.guideline-max').textContent = limits.max;
    }
  }

  /**
   * Hide guidelines when no meal type selected
   */
  function hideGuidelines() {
    const limitsContainer = document.querySelector('[data-guideline-limits]');
    if (limitsContainer) {
      limitsContainer.style.display = 'none';
    }

    const statusContainer = document.querySelector('[data-guideline-status]');
    if (statusContainer) {
      statusContainer.style.display = 'none';
    }

    // Reset energy bar to default blue color
    const energyBar = document.querySelector('[data-nutrition-bar="energy"]');
    if (energyBar) {
      energyBar.classList.remove('guideline-success', 'guideline-warning', 'guideline-error');
    }
  }

  /**
   * Recalculate total energy from all selected recipes
   */
  async function recalculateEnergy() {
    // Get selected recipe IDs
    const selectedRecipes = getSelectedRecipes();
    if (selectedRecipes.length === 0) {
      updateEnergyDisplay(0);
      return;
    }

    // Fetch nutrition data for all recipes
    const nutritionDataList = await Promise.all(
      selectedRecipes.map(recipeId => fetchRecipeNutrition(recipeId))
    );

    // Sum up total energy
    let totalEnergy = 0;
    nutritionDataList.forEach(data => {
      if (data && data.energy_kcal) {
        totalEnergy += parseFloat(data.energy_kcal);
      }
    });

    // Update display
    updateEnergyDisplay(totalEnergy);
  }

  /**
   * Get array of selected recipe IDs
   */
  function getSelectedRecipes() {
    const recipes = [];
    const recipeSelects = document.querySelectorAll('select[name="predjed"], select[name="glavna_jed"], select[name="priloga"], select[name="solata"], select[name="sladica"]');

    recipeSelects.forEach(select => {
      if (select.value) {
        recipes.push(select.value);
      }
    });

    return recipes;
  }

  /**
   * Fetch nutrition data for a recipe (with caching)
   */
  async function fetchRecipeNutrition(recipeId) {
    // Check cache first
    if (nutritionCache.has(recipeId)) {
      return nutritionCache.get(recipeId);
    }

    try {
      const response = await fetch(`/FoodIQ/api/recipes/${recipeId}/nutrition`);
      if (!response.ok) {
        console.error(`[Meal Guidelines] Failed to fetch nutrition for recipe ${recipeId}`);
        return null;
      }

      const data = await response.json();

      // Cache the result
      nutritionCache.set(recipeId, data);

      return data;
    } catch (error) {
      console.error(`[Meal Guidelines] Error fetching nutrition for recipe ${recipeId}:`, error);
      return null;
    }
  }

  /**
   * Update the energy display with guidelines validation
   */
  function updateEnergyDisplay(totalEnergy) {
    const mealTypeSelect = document.getElementById('modalMealType');
    const mealTypeName = mealTypeSelect ? mealTypeNames[mealTypeSelect.value] : null;
    const limits = mealTypeName ? ENERGY_LIMITS[mealTypeName] : null;

    // Update the energy value
    const energyValue = document.querySelector('[data-nutrition-field="energy"]');
    if (energyValue) {
      const kj = Math.round(totalEnergy * 4.184);
      energyValue.textContent = `${Math.round(totalEnergy)} kcal / ${kj} kJ`;
    }

    // Update the progress bar
    const energyBar = document.querySelector('[data-nutrition-bar="energy"]');
    if (energyBar && limits) {
      // Calculate percentage (use max as 100%)
      const maxForBar = limits.max * 1.2; // 120% of max = 100% of bar
      const percentage = Math.min((totalEnergy / maxForBar) * 100, 100);
      energyBar.style.width = `${percentage}%`;

      // Determine status
      let status = 'success';
      let statusText = '';
      let statusClass = '';

      if (totalEnergy < limits.min) {
        status = 'warning';
        statusText = `Premalo energije (priporočeno vsaj ${limits.min} kcal)`;
        statusClass = 'guideline-warning';
      } else if (totalEnergy > limits.max) {
        status = 'error';
        statusText = `Preveč energije (priporočeno največ ${limits.max} kcal)`;
        statusClass = 'guideline-error';
      } else {
        status = 'success';
        statusText = `Znotraj smernic (${limits.min}-${limits.max} kcal)`;
        statusClass = 'guideline-success';
      }

      // Apply color class to bar
      energyBar.classList.remove('guideline-success', 'guideline-warning', 'guideline-error');
      energyBar.classList.add(statusClass);

      // Show status message
      const statusContainer = document.querySelector('[data-guideline-status]');
      if (statusContainer) {
        statusContainer.style.display = 'flex';
        statusContainer.className = `nutrition-guideline-status status-${status}`;
        statusContainer.querySelector('.guideline-status-text').textContent = statusText;
      }
    } else if (energyBar) {
      // No limits - just show energy without colors
      const percentage = Math.min((totalEnergy / 1000) * 100, 100);
      energyBar.style.width = `${percentage}%`;
      energyBar.classList.remove('guideline-success', 'guideline-warning', 'guideline-error');
    }
  }

  // Initialize when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

})();
