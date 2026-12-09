<?php
/**
 * Nutrition Calculator Component
 *
 * Reusable nutrition display component with progress bars
 *
 * @param string $calculatorId - Unique ID for this calculator instance (default: 'nutrition-display')
 * @param string $calculatorTitle - Title text (default: 'Hranilna vrednost na 100g')
 * @param string $calculatorSubtitle - Subtitle text (default: 'Izračunano na podlagi sestavin')
 * @param bool $showAllergens - Whether to show allergens section (default: false)
 * @param string $calculatorClass - Additional CSS classes (default: '')
 */

$calculatorId = $calculatorId ?? 'nutrition-display';
$calculatorTitle = $calculatorTitle ?? 'Hranilna vrednost na 100g';
$calculatorSubtitle = $calculatorSubtitle ?? 'Izračunano na podlagi sestavin';
$showAllergens = $showAllergens ?? false;
$calculatorClass = $calculatorClass ?? '';
?>

<div class="nutrition-calculator-wrapper <?= htmlspecialchars($calculatorClass) ?>">
    <?php if ($showAllergens): ?>
        <div class="card" style="margin-bottom: 0.75rem;">
            <h3>Alergeni</h3>
            <div id="<?= htmlspecialchars($calculatorId) ?>-allergens" class="allergen-display" style="display: flex; flex-wrap: wrap; gap: 0.4rem;"></div>
        </div>
    <?php endif; ?>

    <div class="card">
        <h3><?= htmlspecialchars($calculatorTitle) ?></h3>
        <p style="color: #6b7280; font-size: 0.8rem; margin-bottom: 1rem;"><?= htmlspecialchars($calculatorSubtitle) ?></p>

        <div class="nutrition-info" id="<?= htmlspecialchars($calculatorId) ?>">
            <!-- Energy -->
            <div class="nutrition-item">
                <div class="nutrition-label">Energija</div>
                <div class="nutrition-value" data-nutrition-field="energy">0 kcal / 0 kJ</div>
                <div class="nutrition-bar">
                    <div class="nutrition-progress" data-nutrition-bar="energy"></div>
                </div>
            </div>

            <!-- Protein -->
            <div class="nutrition-item">
                <div class="nutrition-label">Beljakovine</div>
                <div class="nutrition-value" data-nutrition-field="protein">0 g</div>
                <div class="nutrition-bar">
                    <div class="nutrition-progress" data-nutrition-bar="protein"></div>
                </div>
            </div>

            <!-- Carbs -->
            <div class="nutrition-item">
                <div class="nutrition-label">Ogljikovi hidrati</div>
                <div class="nutrition-value" data-nutrition-field="carbs">0 g</div>
                <div class="nutrition-bar">
                    <div class="nutrition-progress" data-nutrition-bar="carbs"></div>
                </div>
            </div>

            <!-- Fat -->
            <div class="nutrition-item">
                <div class="nutrition-label">Maščobe</div>
                <div class="nutrition-value" data-nutrition-field="fat">0 g</div>
                <div class="nutrition-bar">
                    <div class="nutrition-progress" data-nutrition-bar="fat"></div>
                </div>
            </div>

            <!-- Fiber -->
            <div class="nutrition-item">
                <div class="nutrition-label">Vlaknine</div>
                <div class="nutrition-value" data-nutrition-field="fiber">0 g</div>
                <div class="nutrition-bar">
                    <div class="nutrition-progress" data-nutrition-bar="fiber"></div>
                </div>
            </div>

            <!-- Sugar -->
            <div class="nutrition-item">
                <div class="nutrition-label">Sladkor</div>
                <div class="nutrition-value" data-nutrition-field="sugar">0 g</div>
                <div class="nutrition-bar">
                    <div class="nutrition-progress" data-nutrition-bar="sugar"></div>
                </div>
            </div>

            <!-- Salt -->
            <div class="nutrition-item">
                <div class="nutrition-label">Sol</div>
                <div class="nutrition-value" data-nutrition-field="salt">0 g</div>
                <div class="nutrition-bar">
                    <div class="nutrition-progress" data-nutrition-bar="salt"></div>
                </div>
            </div>
        </div>
    </div>
</div>
