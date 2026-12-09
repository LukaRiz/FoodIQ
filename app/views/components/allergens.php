<?php
/**
 * Allergen Display Component
 *
 * Centralized allergen display with 3 modes:
 * - 'selector': Interactive allergen selector with auto-detection (add.php)
 * - 'display': Read-only allergen icons with tooltips (upload.php)
 * - 'aggregator': Dynamic allergen aggregator for multiple recipes (meal-modal.php)
 *
 * @param array $config Configuration options:
 *   - mode (string) - Display mode: 'selector', 'display', or 'aggregator' (required)
 *   - containerId (string) - Unique container ID (required)
 *   - allergens (array) - Allergen data array (required for 'display' mode)
 *   - title (string) - Section title (default varies by mode)
 *   - showHeader (bool) - Show header with warning icon (default: true for display/aggregator, false for selector)
 *   - iconSize (int) - Icon size in pixels (default: 28 for selector, 48 for others)
 *   - enableTooltips (bool) - Show tooltips on hover (default: false for selector, true for others)
 *   - enableSelection (bool) - Allow click selection (default: true for selector, false for others)
 *   - selectedAllergenIds (array) - Selected allergen IDs for selectable display mode
 *   - enableDragScroll (bool) - Enable drag-to-scroll (default: true for selector, false for others)
 *   - jsVariableName (string) - JavaScript variable name for allergen data (for selector mode)
 *
 * Usage Examples:
 *
 * // Mode 1: Interactive Selector (add.php)
 * include __DIR__ . '/allergens.php';
 * renderAllergens([
 *     'mode' => 'selector',
 *     'containerId' => 'recipe-allergen-selector',
 *     'jsVariableName' => 'allergensData'
 * ]);
 *
 * // Mode 2: Static Display (upload.php)
 * include __DIR__ . '/allergens.php';
 * renderAllergens([
 *     'mode' => 'display',
 *     'containerId' => 'upload-allergens',
 *     'allergens' => $selected_allergens,
 *     'title' => 'Predvideni alergeni'
 * ]);
 *
 * // Mode 3: Dynamic Aggregator (meal-modal.php)
 * include __DIR__ . '/allergens.php';
 * renderAllergens([
 *     'mode' => 'aggregator',
 *     'containerId' => 'menu-allergens',
 *     'title' => 'Alergeni v meniju'
 * ]);
 */

function renderAllergens($config = []) {
    // Validate required parameters
    if (empty($config['mode']) || !in_array($config['mode'], ['selector', 'display', 'aggregator'])) {
        error_log('Allergen component error: Invalid or missing mode');
        return;
    }

    if (empty($config['containerId'])) {
        error_log('Allergen component error: Missing containerId');
        return;
    }

    // Extract configuration with defaults
    $mode = $config['mode'];
    $containerId = $config['containerId'];
    $allergens = $config['allergens'] ?? [];
    $jsVariableName = $config['jsVariableName'] ?? 'allergensData';

    // Mode-specific defaults
    $defaults = [
        'selector' => [
            'title' => 'Izberite alergene:',
            'showHeader' => false,
            'iconSize' => 28,
            'enableTooltips' => false,
            'enableSelection' => true,
            'enableDragScroll' => true
        ],
        'display' => [
            'title' => 'Alergeni',
            'showHeader' => true,
            'iconSize' => 48,
            'enableTooltips' => true,
            'enableSelection' => false,
            'enableDragScroll' => false
        ],
        'aggregator' => [
            'title' => 'Alergeni v meniju',
            'showHeader' => true,
            'iconSize' => 48,
            'enableTooltips' => true,
            'enableSelection' => false,
            'enableDragScroll' => false
        ]
    ];

    // Merge with mode defaults
    $config = array_merge($defaults[$mode], $config);

    // Icon mapping (database slug -> actual filename)
    $iconMapping = [
        'gluten' => 'gluten',
        'mleko' => 'mleko',
        'jajca' => 'jajca',
        'oreski' => 'oreščki',
        'arasidi' => 'arasidi',
        'soja' => 'soja',
        'ribe' => 'ribe',
        'raki' => 'školjke',
        'mehkujci' => 'mehkujci',
        'zelena' => 'zelena',
        'volcji_bob' => 'volcji_bob',
        'sezam' => 'sezam',
        'gorcica' => 'gorčica',
        'sulfiti' => 'sulfiti',
        'laktoza' => 'laktoza'
    ];

    // Render based on mode
    switch ($mode) {
        case 'selector':
            renderAllergenSelector($containerId, $config, $jsVariableName);
            break;
        case 'display':
            renderAllergenDisplay($containerId, $config, $allergens, $iconMapping);
            break;
        case 'aggregator':
            renderAllergenAggregator($containerId, $config);
            break;
    }
}

/**
 * Render interactive allergen selector
 */
function renderAllergenSelector($containerId, $config, $jsVariableName) {
    ?>
    <div class="allergen-selector-container">
        <?php if ($config['showHeader']): ?>
        <h3 class="allergen-selector-title"><?= htmlspecialchars($config['title']) ?></h3>
        <?php endif; ?>
        <div id="<?= htmlspecialchars($containerId) ?>"
             class="allergen-container <?= $config['enableDragScroll'] ? 'drag-scroll' : '' ?>"
             data-enable-selection="<?= $config['enableSelection'] ? 'true' : 'false' ?>">
            <!-- Populated by JavaScript -->
        </div>
    </div>
    <?php
}

/**
 * Render static allergen display
 */
function renderAllergenDisplay($containerId, $config, $allergens, $iconMapping) {
    if (empty($allergens)) {
        return;
    }

    $selectedAllergenIds = array_map('intval', $config['selectedAllergenIds'] ?? array_column($allergens, 'id'));

    usort($allergens, static function ($a, $b) {
        return strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
    });

    $renderIconGrid = static function () use ($containerId, $config, $allergens, $iconMapping, $selectedAllergenIds) {
        ?>
        <div id="<?= htmlspecialchars($containerId) ?>" class="allergen-display-grid<?= !empty($config['enableSelection']) ? ' selectable-allergen-grid' : '' ?>">
            <?php foreach ($allergens as $allergen): ?>
                <?php
                $allergenId = (int)($allergen['id'] ?? 0);
                $slug = $allergen['slug'] ?? '';
                $iconFilename = $iconMapping[$slug] ?? $slug;
                $name = $allergen['name'] ?? '';
                $description = trim((string)($allergen['description'] ?? '')) !== '' ? $allergen['description'] : $name;
                $isSelected = in_array($allergenId, $selectedAllergenIds, true);
                ?>
                <div
                    class="allergen-icon-wrapper<?= !empty($config['enableSelection']) ? ' selectable-allergen' : '' ?><?= $isSelected ? ' is-selected' : ' is-muted' ?>"
                    data-allergen-id="<?= $allergenId ?>"
                    data-selected="<?= $isSelected ? 'true' : 'false' ?>"
                    <?php if (!empty($config['enableSelection'])): ?>
                    role="button"
                    tabindex="0"
                    aria-pressed="<?= $isSelected ? 'true' : 'false' ?>"
                    <?php endif; ?>
                    style="width: <?= $config['iconSize'] ?>px; height: <?= $config['iconSize'] ?>px;">
                    <img src="<?= IMAGES_URL ?>icons/<?= htmlspecialchars($iconFilename) ?>.svg"
                         alt="<?= htmlspecialchars($name) ?>">
                    <?php if ($config['enableTooltips']): ?>
                    <div class="allergen-tooltip"><?= htmlspecialchars($description) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    };

    if (!empty($config['bare'])) {
        $renderIconGrid();
        return;
    }
    ?>
    <div class="allergen-display-container">
        <?php if ($config['showHeader']): ?>
        <div class="allergen-display-header">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                <line x1="12" y1="9" x2="12" y2="13"></line>
                <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
            <h3><?= htmlspecialchars($config['title']) ?></h3>
        </div>
        <?php endif; ?>
        <?php $renderIconGrid(); ?>
    </div>
    <?php
}

/**
 * Render dynamic allergen aggregator
 */
function renderAllergenAggregator($containerId, $config) {
    ?>
    <div class="allergen-display-container">
        <?php if ($config['showHeader']): ?>
        <div class="allergen-display-header">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                <line x1="12" y1="9" x2="12" y2="13"></line>
                <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
            <h3><?= htmlspecialchars($config['title']) ?></h3>
        </div>
        <?php endif; ?>
        <div id="<?= htmlspecialchars($containerId) ?>"
             class="allergen-display-grid"
             data-mode="aggregator"
             data-icon-size="<?= $config['iconSize'] ?>">
            <p style="color: #6b7280; font-size: 0.875rem; margin: 0;">Izberite jedi za prikaz alergenov</p>
        </div>
    </div>
    <?php
}
?>
