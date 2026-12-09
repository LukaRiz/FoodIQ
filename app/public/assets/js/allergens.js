/**
 * Allergen Management Module
 *
 * Centralized JavaScript for allergen functionality across the FoodIQ application.
 * Supports:
 * - Interactive allergen selection (add.php)
 * - Static allergen display (upload.php)
 * - Dynamic allergen aggregation (meal-modal.php)
 */

class AllergenManager {
    constructor() {
        // Icon mapping (database slug -> actual filename without extension)
        this.iconMapping = {
            'gluten': 'gluten',
            'mleko': 'mleko',
            'jajca': 'jajca',
            'oreski': 'oreščki',
            'arasidi': 'arasidi',
            'soja': 'soja',
            'ribe': 'ribe',
            'raki': 'školjke',
            'mehkujci': 'mehkujci',
            'zelena': 'zelena',
            'volcji_bob': 'volcji_bob',
            'sezam': 'sezam',
            'gorcica': 'gorčica',
            'sulfiti': 'sulfiti',
            'laktoza': 'laktoza'
        };

        this.imagesUrl = window.IMAGES_URL || '/assets/images/';
    }

    /**
     * Get icon filename for a given slug
     * @param {string} slug - Allergen slug
     * @returns {string} Icon filename
     */
    getIconFilename(slug) {
        return this.iconMapping[slug] || slug;
    }

    /**
     * Get full icon URL for a given slug
     * @param {string} slug - Allergen slug
     * @returns {string} Full icon URL
     */
    getIconUrl(slug) {
        const filename = this.getIconFilename(slug);
        return `${this.imagesUrl}icons/${filename}.svg`;
    }

    /**
     * Initialize interactive allergen selector
     * @param {string} containerId - Container element ID
     * @param {Array} allergensData - Array of allergen objects
     * @param {Object} options - Configuration options
     */
    initializeSelector(containerId, allergensData, options = {}) {
        const container = document.getElementById(containerId);
        if (!container) {
            console.error('AllergenManager: Container not found:', containerId);
            return;
        }
        if (!allergensData || !Array.isArray(allergensData)) {
            console.error('AllergenManager: Invalid allergens data:', allergensData);
            return;
        }

        const defaults = {
            enableDragScroll: true,
            enableSelection: true,
            onSelectionChange: null
        };

        const config = { ...defaults, ...options };

        // Clear container
        container.innerHTML = '';

        // Create allergen list
        const allergenList = document.createElement('div');
        allergenList.className = 'allergen-list';

        allergensData.forEach(allergen => {
            const allergenItem = this.createSelectorItem(allergen);
            allergenList.appendChild(allergenItem);
        });

        container.appendChild(allergenList);

        // Add drag-to-scroll if enabled
        if (config.enableDragScroll) {
            this.addDragToScroll(container);
        }

        // Return utility functions
        return {
            selectAllergen: (allergenId) => this.selectAllergen(containerId, allergenId),
            deselectAllergen: (allergenId) => this.deselectAllergen(containerId, allergenId),
            getSelectedAllergens: () => this.getSelectedAllergens(containerId),
            refreshFromIngredients: (ingredients) => this.refreshFromIngredients(containerId, ingredients)
        };
    }

    /**
     * Create selector item element
     * @param {Object} allergen - Allergen data
     * @returns {HTMLElement} Allergen item element
     */
    createSelectorItem(allergen) {
        const allergenItem = document.createElement('div');
        allergenItem.className = 'allergen-item';
        allergenItem.dataset.id = allergen.id;

        const iconUrl = this.getIconUrl(allergen.slug);

        allergenItem.innerHTML = `
            <div class="allergen-icon">
                <img src="${iconUrl}" alt="${allergen.name}">
            </div>
            <div class="allergen-name">${allergen.name}</div>
        `;

        allergenItem.addEventListener('click', () => {
            this.toggleAllergen(allergenItem);
        });

        return allergenItem;
    }

    /**
     * Toggle allergen selection
     * @param {HTMLElement} allergenItem - Allergen item element
     */
    toggleAllergen(allergenItem) {
        if (allergenItem.classList.contains('selected')) {
            this.deselectAllergen(null, allergenItem.dataset.id, allergenItem);
        } else {
            this.selectAllergen(null, allergenItem.dataset.id, allergenItem);
        }
    }

    /**
     * Select an allergen
     * @param {string} containerId - Container ID (optional if element provided)
     * @param {string} allergenId - Allergen ID
     * @param {HTMLElement} element - Allergen element (optional)
     */
    selectAllergen(containerId, allergenId, element = null) {
        if (!element && containerId) {
            element = document.querySelector(`#${containerId} .allergen-item[data-id="${allergenId}"]`);
        }
        if (element) {
            element.classList.add('selected');
            element.dataset.selected = 'true';
        }
    }

    /**
     * Deselect an allergen
     * @param {string} containerId - Container ID (optional if element provided)
     * @param {string} allergenId - Allergen ID
     * @param {HTMLElement} element - Allergen element (optional)
     */
    deselectAllergen(containerId, allergenId, element = null) {
        if (!element && containerId) {
            element = document.querySelector(`#${containerId} .allergen-item[data-id="${allergenId}"]`);
        }
        if (element) {
            element.classList.remove('selected');
            delete element.dataset.selected;
        }
    }

    /**
     * Get all selected allergen IDs
     * @param {string} containerId - Container ID
     * @returns {Array} Array of selected allergen IDs
     */
    getSelectedAllergens(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return [];

        return Array.from(container.querySelectorAll('.allergen-item.selected'))
            .map(el => el.dataset.id)
            .filter(Boolean);
    }

    /**
     * Refresh allergen selection based on ingredients
     * @param {string} containerId - Container ID
     * @param {Array} ingredients - Array of ingredient rows or elements
     */
    refreshFromIngredients(containerId, ingredients) {
        const container = document.getElementById(containerId);
        if (!container) return;

        // Clear all selections
        container.querySelectorAll('.allergen-item').forEach(item => {
            this.deselectAllergen(null, item.dataset.id, item);
        });

        // Collect unique allergen IDs from ingredients
        const usedAllergens = new Set();

        ingredients.forEach(ingredient => {
            let allergenData;

            // Support both DOM elements and data objects
            if (ingredient instanceof HTMLElement) {
                allergenData = ingredient.dataset.allergens;
            } else if (ingredient.allergens) {
                allergenData = ingredient.allergens;
            }

            if (!allergenData) return;

            // Parse allergen data (comma-separated IDs or JSON)
            let allergenIds = [];
            if (typeof allergenData === 'string') {
                if (allergenData.startsWith('[')) {
                    try {
                        allergenIds = JSON.parse(allergenData);
                    } catch (e) {
                        allergenIds = allergenData.split(',').map(id => id.trim()).filter(id => id !== '');
                    }
                } else {
                    allergenIds = allergenData.split(',').map(id => id.trim()).filter(id => id !== '');
                }
            } else if (Array.isArray(allergenData)) {
                allergenIds = allergenData;
            }

            allergenIds.forEach(id => usedAllergens.add(String(id)));
        });

        // Select allergens found in ingredients
        usedAllergens.forEach(id => {
            this.selectAllergen(containerId, id);
        });
    }

    /**
     * Add drag-to-scroll functionality
     * @param {HTMLElement} container - Container element
     */
    addDragToScroll(container) {
        let isDown = false;
        let startX;
        let scrollLeft;

        container.addEventListener('mousedown', (e) => {
            isDown = true;
            container.classList.add('active');
            startX = e.pageX - container.offsetLeft;
            scrollLeft = container.scrollLeft;
        });

        container.addEventListener('mouseleave', () => {
            isDown = false;
            container.classList.remove('active');
        });

        container.addEventListener('mouseup', () => {
            isDown = false;
            container.classList.remove('active');
        });

        container.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - container.offsetLeft;
            const walk = (x - startX) * 2; // Scroll speed multiplier
            container.scrollLeft = scrollLeft - walk;
        });
    }

    /**
     * Render allergen icons in a container (for display/aggregator modes)
     * @param {string} containerId - Container element ID
     * @param {Array} allergens - Array of allergen objects
     * @param {Object} options - Configuration options
     */
    renderAllergenIcons(containerId, allergens, options = {}) {
        const container = document.getElementById(containerId);
        if (!container) {
            console.error('AllergenManager: Container not found:', containerId);
            return;
        }

        const defaults = {
            iconSize: 48,
            enableTooltips: true,
            emptyMessage: 'Brez označenih alergenov'
        };

        const config = { ...defaults, ...options };

        // Clear container
        container.innerHTML = '';

        // Check if allergens exist
        if (!allergens || allergens.length === 0) {
            container.innerHTML = `<p style="color: #6b7280; font-size: 0.875rem; margin: 0;">${config.emptyMessage}</p>`;
            return;
        }

        // Sort allergens alphabetically
        const sortedAllergens = [...allergens].sort((a, b) =>
            (a.name || '').localeCompare(b.name || '')
        );

        // Render allergen icons
        sortedAllergens.forEach(allergen => {
            const iconWrapper = document.createElement('div');
            iconWrapper.className = 'allergen-icon-wrapper';
            iconWrapper.style.width = `${config.iconSize}px`;
            iconWrapper.style.height = `${config.iconSize}px`;

            const iconUrl = this.getIconUrl(allergen.slug);
            const name = allergen.name || '';
            const description = allergen.description || name;

            iconWrapper.innerHTML = `
                <img src="${iconUrl}" alt="${name}">
                ${config.enableTooltips ? `<div class="allergen-tooltip">${description}</div>` : ''}
            `;

            container.appendChild(iconWrapper);
        });
    }

    /**
     * Aggregate allergens from multiple data sources
     * @param {Array} dataSources - Array of allergen data sources
     * @returns {Array} Unique allergens
     */
    aggregateAllergens(dataSources) {
        const allergenMap = new Map();

        dataSources.forEach(allergens => {
            if (!Array.isArray(allergens)) return;

            allergens.forEach(allergen => {
                if (allergen && allergen.id && !allergenMap.has(allergen.id)) {
                    allergenMap.set(allergen.id, allergen);
                }
            });
        });

        return Array.from(allergenMap.values());
    }
}

// Create global instance
window.allergenManager = new AllergenManager();

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AllergenManager;
}
