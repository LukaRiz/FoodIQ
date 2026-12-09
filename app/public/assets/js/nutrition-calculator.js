/**
 * Nutrition Calculator Module
 *
 * Reusable JavaScript module for nutrition calculations and display
 * Supports multiple modes: per100g, perPortion, total
 *
 * @version 1.0.0
 */

class NutritionCalculator {
    /**
     * Initialize nutrition calculator
     *
     * @param {string} containerId - ID of the nutrition-info container
     * @param {Object} options - Configuration options
     * @param {string} options.mode - Calculation mode: 'per100g', 'perPortion', 'total' (default: 'per100g')
     * @param {boolean} options.autoUpdate - Auto-update on data change (default: true)
     * @param {Object} options.referenceValues - Custom reference values for progress bars
     * @param {string} options.baseUrl - Base URL for API calls (default: window.location.origin)
     */
    constructor(containerId, options = {}) {
        this.containerId = containerId;
        this.container = document.getElementById(containerId);

        if (!this.container) {
            console.warn(`NutritionCalculator: Container with ID "${containerId}" not found`);
            return;
        }

        // Configuration
        this.options = {
            mode: options.mode || 'per100g',
            autoUpdate: options.autoUpdate !== false,
            baseUrl: options.baseUrl || window.location.origin,
            referenceValues: options.referenceValues || this.getDefaultReferenceValues()
        };

        // Cache for nutrition data
        this.nutritionCache = new Map();

        // Current nutrition data
        this.currentData = this.getEmptyNutritionData();

        // Initialize
        this.init();
    }

    /**
     * Initialize calculator
     */
    init() {
        // Set initial display
        this.updateDisplay(this.currentData);
    }

    /**
     * Get default reference values for progress bars
     */
    getDefaultReferenceValues() {
        return {
            energy_kcal: 2000,   // Daily recommended kcal
            protein: 50,         // Daily recommended protein (g)
            carbs: 300,          // Daily recommended carbs (g)
            fat: 70,             // Daily recommended fat (g)
            fiber: 25,           // Daily recommended fiber (g)
            sugar: 90,           // Daily maximum sugar (g)
            salt: 6              // Daily maximum salt (g)
        };
    }

    /**
     * Get empty nutrition data structure
     */
    getEmptyNutritionData() {
        return {
            energy_kcal: 0,
            energy_kj: 0,
            protein: 0,
            carbs: 0,
            fat: 0,
            fiber: 0,
            sugar: 0,
            salt: 0
        };
    }

    /**
     * Update display with nutrition data
     *
     * @param {Object} nutritionData - Nutrition values to display
     */
    updateDisplay(nutritionData) {
        if (!this.container) {
            console.warn('NutritionCalculator: Container not found');
            return;
        }

        this.currentData = { ...this.getEmptyNutritionData(), ...nutritionData };

        // Update energy
        const energyKcal = Math.round(this.currentData.energy_kcal);
        const energyKJ = Math.round(this.currentData.energy_kcal * 4.184);
        this.updateField('energy', `${energyKcal} kcal / ${energyKJ} kJ`);
        this.updateProgressBar('energy', energyKcal, this.options.referenceValues.energy_kcal);

        // Update protein
        this.updateField('protein', `${this.currentData.protein.toFixed(1)} g`);
        this.updateProgressBar('protein', this.currentData.protein, this.options.referenceValues.protein);

        // Update carbs
        this.updateField('carbs', `${this.currentData.carbs.toFixed(1)} g`);
        this.updateProgressBar('carbs', this.currentData.carbs, this.options.referenceValues.carbs);

        // Update fat
        this.updateField('fat', `${this.currentData.fat.toFixed(1)} g`);
        this.updateProgressBar('fat', this.currentData.fat, this.options.referenceValues.fat);

        // Update fiber
        this.updateField('fiber', `${this.currentData.fiber.toFixed(1)} g`);
        this.updateProgressBar('fiber', this.currentData.fiber, this.options.referenceValues.fiber);

        // Update sugar
        this.updateField('sugar', `${this.currentData.sugar.toFixed(1)} g`);
        this.updateProgressBar('sugar', this.currentData.sugar, this.options.referenceValues.sugar);

        // Update salt (convert to mg for display if needed)
        const saltDisplay = this.currentData.salt >= 1
            ? `${this.currentData.salt.toFixed(1)} g`
            : `${(this.currentData.salt * 1000).toFixed(1)} mg`;
        this.updateField('salt', saltDisplay);
        this.updateProgressBar('salt', this.currentData.salt, this.options.referenceValues.salt);
    }

    /**
     * Update a specific nutrition field value
     */
    updateField(fieldName, value) {
        const field = this.container.querySelector(`[data-nutrition-field="${fieldName}"]`);
        if (field) {
            field.textContent = value;
        }
    }

    /**
     * Update progress bar width
     */
    updateProgressBar(fieldName, value, referenceValue) {
        const bar = this.container.querySelector(`[data-nutrition-bar="${fieldName}"]`);
        if (bar) {
            const percentage = Math.min(100, (value / referenceValue) * 100);
            bar.style.width = `${percentage}%`;
        }
    }

    /**
     * Calculate nutrition from ingredients array
     *
     * @param {Array} ingredients - Array of ingredient objects with nutrition data
     * @param {number} portions - Number of portions (for perPortion mode)
     * @returns {Object} Calculated nutrition data
     */
    calculateFromIngredients(ingredients, portions = 1) {
        const totals = this.getEmptyNutritionData();
        let totalWeight = 0;

        ingredients.forEach(ingredient => {
            const quantity = parseFloat(ingredient.quantity) || 0;
            const unit = ingredient.unit || 'g';

            // Convert to grams
            let quantityInGrams = quantity;
            if (unit === 'kg' || unit === 'l') {
                quantityInGrams = quantity * 1000;
            } else if (unit === 'ml') {
                quantityInGrams = quantity; // Approximate 1ml = 1g
            }

            totalWeight += quantityInGrams;

            // Get nutrition per 100g and calculate proportional values
            const multiplier = quantityInGrams / 100;

            totals.energy_kcal += (parseFloat(ingredient.kcal) || 0) * multiplier;
            totals.protein += (parseFloat(ingredient.protein) || 0) * multiplier;
            totals.carbs += (parseFloat(ingredient.carbs) || 0) * multiplier;
            totals.fat += (parseFloat(ingredient.fat) || 0) * multiplier;
            totals.fiber += (parseFloat(ingredient.fiber) || 0) * multiplier;
            totals.sugar += (parseFloat(ingredient.sugar) || 0) * multiplier;
            totals.salt += (parseFloat(ingredient.salt) || 0) * multiplier;
        });

        // Apply mode-specific calculations
        let result = { ...totals };

        if (this.options.mode === 'per100g' && totalWeight > 0) {
            // Convert to per 100g
            const factor = 100 / totalWeight;
            Object.keys(result).forEach(key => {
                if (key !== 'energy_kj') {
                    result[key] *= factor;
                }
            });
        } else if (this.options.mode === 'perPortion' && portions > 0) {
            // Convert to per portion
            Object.keys(result).forEach(key => {
                if (key !== 'energy_kj') {
                    result[key] /= portions;
                }
            });
        }
        // 'total' mode uses raw totals, no conversion needed

        // Calculate energy in kJ
        result.energy_kj = result.energy_kcal * 4.184;

        if (this.options.autoUpdate) {
            this.updateDisplay(result);
        }

        return result;
    }

    /**
     * Fetch nutrition data for a recipe from API
     *
     * @param {number} recipeId - Recipe ID
     * @returns {Promise<Object>} Nutrition data
     */
    async fetchRecipeNutrition(recipeId) {
        if (!recipeId) return null;

        // Check cache first
        if (this.nutritionCache.has(recipeId)) {
            return this.nutritionCache.get(recipeId);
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
                this.nutritionCache.set(recipeId, result.data.nutrition);
                return result.data.nutrition;
            }
        } catch (error) {
            console.error('Error fetching recipe nutrition:', error);
        }

        return null;
    }

    /**
     * Calculate combined nutrition from multiple recipes
     *
     * @param {Array} recipeIds - Array of recipe IDs
     * @returns {Promise<Object>} Combined nutrition data
     */
    async calculateFromRecipes(recipeIds) {
        const totals = this.getEmptyNutritionData();

        for (const recipeId of recipeIds) {
            const nutrition = await this.fetchRecipeNutrition(recipeId);
            if (nutrition) {
                Object.keys(totals).forEach(key => {
                    if (key !== 'energy_kj') {
                        totals[key] += parseFloat(nutrition[key]) || 0;
                    }
                });
            }
        }

        totals.energy_kj = totals.energy_kcal * 4.184;

        if (this.options.autoUpdate) {
            this.updateDisplay(totals);
        }

        return totals;
    }

    /**
     * Update allergens display
     *
     * @param {Array} allergens - Array of allergen objects
     */
    updateAllergens(allergens) {
        const allergenContainer = document.getElementById(`${this.containerId}-allergens`);
        if (!allergenContainer) return;

        allergenContainer.innerHTML = '';

        allergens.forEach(allergen => {
            const div = document.createElement('div');
            div.className = 'allergen-icon';
            div.innerHTML = `
                <img src="${allergen.icon || ''}" alt="${allergen.name}" title="${allergen.description || allergen.name}">
                <div class="tooltip-text">${allergen.description || allergen.name}</div>
            `;
            allergenContainer.appendChild(div);
        });
    }

    /**
     * Reset calculator to empty state
     */
    reset() {
        this.currentData = this.getEmptyNutritionData();
        this.updateDisplay(this.currentData);
    }

    /**
     * Get current nutrition data
     */
    getData() {
        return { ...this.currentData };
    }

    /**
     * Set calculation mode
     */
    setMode(mode) {
        this.options.mode = mode;
    }
}

// Export to global scope
if (typeof window !== 'undefined') {
    window.NutritionCalculator = NutritionCalculator;
}
