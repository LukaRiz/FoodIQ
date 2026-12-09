<?php

$pageTitle = "Tedenski jedilnik - FoodIQ";
include_once __DIR__ . "/../components/head.php";

$days = $days ?? [];
$menusByDate = $menusByDate ?? [];
$recipeAllergens = $recipeAllergens ?? [];
$allergenLegend = $allergenLegend ?? [];
$minimumDishSlots = 5;

$mealTypes = [
    'malica' => [
        'label' => 'MALICA',
        'class' => 'weekly-menu-meal-malica',
    ],
    'kosilo' => [
        'label' => 'KOSILO',
        'class' => 'weekly-menu-meal-kosilo',
    ],
    'popoldanska_malica' => [
        'label' => 'POP. MALICA',
        'class' => 'weekly-menu-meal-pop',
    ],
];

$courseFields = [
    'predjed' => false,
    'glavna_jed' => true,
    'priloga' => false,
    'solata' => false,
    'sladica' => false,
];

$formatAllergens = static function (?int $recipeId) use ($recipeAllergens): string {
    if (!$recipeId || empty($recipeAllergens[$recipeId])) {
        return '';
    }

    $ids = array_map('intval', $recipeAllergens[$recipeId]);
    sort($ids);

    return implode(',', $ids);
};

$buildSnackItems = static function (array $menuEntry) use ($formatAllergens): array {
    $recipeIds = array_values(array_filter(array_map('intval', explode(',', (string)($menuEntry['recipe_ids'] ?? '')))));
    $recipeNames = array_values(array_filter(array_map('trim', explode(',', (string)($menuEntry['recipe_names'] ?? '')))));
    $items = [];

    foreach ($recipeNames as $index => $recipeName) {
        $recipeId = $recipeIds[$index] ?? null;
        $items[] = [
            'name' => $recipeName,
            'allergens' => $formatAllergens($recipeId),
            'main' => $index === 0,
        ];
    }

    return $items;
};

$buildLunchItems = static function (array $menuEntry) use ($courseFields, $formatAllergens): array {
    $items = [];

    foreach ($courseFields as $field => $isMainDish) {
        $name = trim((string)($menuEntry[$field . '_name'] ?? ''));
        if ($name === '') {
            continue;
        }

        $items[] = [
            'name' => $name,
            'allergens' => $formatAllergens((int)($menuEntry[$field] ?? 0)),
            'main' => $isMainDish,
        ];
    }

    return $items;
};

$renderMenuEntry = static function (array $menuEntry, string $mealType, bool $showVariantTitle) use ($buildSnackItems, $buildLunchItems): int {
    $items = $mealType === 'kosilo'
        ? $buildLunchItems($menuEntry)
        : $buildSnackItems($menuEntry);

    if (empty($items)) {
        return 0;
    }
    ?>
    <div class="weekly-menu-entry">
        <?php if ($showVariantTitle): ?>
            <div class="weekly-menu-variant-title"><?= htmlspecialchars($menuEntry['label'] ?? $menuEntry['menu_type'] ?? 'Meni', ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <ul class="weekly-menu-dish-list">
            <?php foreach ($items as $item): ?>
                <li class="weekly-menu-dish-item<?= !empty($item['main']) ? ' main-dish' : '' ?>">
                    <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($item['allergens'] !== ''): ?>
                        <span class="weekly-menu-allergens"><?= htmlspecialchars($item['allergens'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
    return count($items);
};
?>
<body class="page-weekly-menu-print">
    <button class="weekly-menu-print-btn no-print" type="button" onclick="window.print()">
        <i class="fa-solid fa-print" aria-hidden="true"></i>
        Natisni A4 (Ležeče)
    </button>

    <page size="A4" layout="landscape" class="weekly-menu-print-page">
        <div class="weekly-menu-print-header">
            <div class="weekly-menu-print-title">
                <h1>Tedenski jedilnik</h1>
                <p>
                    <?= htmlspecialchars($selectedCantinaName ?? 'Vse delilnice', ENT_QUOTES, 'UTF-8') ?>
                    | Obdobje: <?= htmlspecialchars($periodLabel ?? '', ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="weekly-menu-print-logo">
                <img src="<?= IMAGES_URL ?>foodiq.png" alt="FoodIQ Logo">
            </div>
        </div>

        <div class="weekly-menu-grid">
            <div class="weekly-menu-cell weekly-menu-day-header weekly-menu-empty-corner"></div>

            <?php foreach ($days as $day): ?>
                <div class="weekly-menu-cell weekly-menu-day-header">
                    <div class="weekly-menu-day-name"><?= htmlspecialchars($day['day_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="weekly-menu-day-date">
                        <?= htmlspecialchars(($day['day_number'] ?? '') . '. ' . mb_strtolower($day['month'] ?? '', 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php foreach ($mealTypes as $mealType => $mealConfig): ?>
                <div class="weekly-menu-cell weekly-menu-meal-label-cell <?= htmlspecialchars($mealConfig['class'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="weekly-menu-meal-label-text"><?= htmlspecialchars($mealConfig['label'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>

                <?php foreach ($days as $day): ?>
                    <?php
                    $date = $day['date'] ?? '';
                    $menuList = $menusByDate[$date][$mealType]['list'] ?? [];
                    $dishSlotCount = 0;
                    ?>
                    <div class="weekly-menu-cell">
                        <?php if (!empty($menuList)): ?>
                            <?php foreach ($menuList as $index => $menuEntry): ?>
                                <?php $dishSlotCount += $renderMenuEntry($menuEntry, $mealType, count($menuList) > 1 || $index > 0); ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="weekly-menu-empty">Ni vpisanega menija.</div>
                        <?php endif; ?>
                        <?php for ($slot = $dishSlotCount; $slot < $minimumDishSlots; $slot++): ?>
                            <div class="weekly-menu-dish-placeholder" aria-hidden="true"></div>
                        <?php endfor; ?>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>

        <div class="weekly-menu-footer-legend">
            <div class="weekly-menu-allergens-list">
                <strong>LEGENDA ALERGENOV:</strong>
                <?php if (!empty($allergenLegend)): ?>
                    <?php
                    usort($allergenLegend, static fn($a, $b) => (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0));
                    $legendItems = array_map(
                        static fn($allergen) => (int)($allergen['id'] ?? 0) . '-' . ($allergen['name'] ?? ''),
                        $allergenLegend
                    );
                    ?>
                    <?= htmlspecialchars(implode(', ', $legendItems), ENT_QUOTES, 'UTF-8') ?>
                <?php else: ?>
                    Ni podatkov o alergenih.
                <?php endif; ?>
            </div>
            <div class="weekly-menu-footer-branding">
                Ustvarjeno s pomočjo sistema <strong>FoodIQ</strong>
            </div>
        </div>
    </page>
</body>
</html>
