<?php

$pageTitle = "Mesečni jedilnik - FoodIQ";
include_once __DIR__ . "/../components/head.php";

$days = $days ?? [];
$menusByDate = $menusByDate ?? [];
$recipeAllergens = $recipeAllergens ?? [];
$allergenLegend = $allergenLegend ?? [];

$mealTypes = [
    'malica' => 'MALICA',
    'kosilo' => 'KOSILO',
    'popoldanska_malica' => 'POPOLDANSKA MALICA',
];

$courseFields = [
    'predjed',
    'glavna_jed',
    'priloga',
    'solata',
    'sladica',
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
        ];
    }

    return $items;
};

$buildLunchItems = static function (array $menuEntry) use ($courseFields, $formatAllergens): array {
    $items = [];

    foreach ($courseFields as $field) {
        $name = trim((string)($menuEntry[$field . '_name'] ?? ''));
        if ($name === '') {
            continue;
        }

        $items[] = [
            'name' => $name,
            'allergens' => $formatAllergens((int)($menuEntry[$field] ?? 0)),
        ];
    }

    return $items;
};

$renderMealCell = static function (array $menuList, string $mealType) use ($buildSnackItems, $buildLunchItems): void {
    if (empty($menuList)) {
        ?>
        <span class="monthly-menu-empty">Ni vpisanega menija.</span>
        <?php
        return;
    }

    foreach ($menuList as $index => $menuEntry) {
        $items = $mealType === 'kosilo'
            ? $buildLunchItems($menuEntry)
            : $buildSnackItems($menuEntry);

        if (empty($items)) {
            continue;
        }
        ?>
        <div class="monthly-menu-entry">
            <?php if (count($menuList) > 1): ?>
                <span class="monthly-menu-variant-title"><?= htmlspecialchars($menuEntry['label'] ?? $menuEntry['menu_type'] ?? ('Meni ' . ($index + 1)), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <?php foreach ($items as $itemIndex => $item): ?>
                <?= $itemIndex > 0 ? ', ' : '' ?><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?><?php if ($item['allergens'] !== ''): ?> <span class="monthly-menu-allergens"><?= htmlspecialchars($item['allergens'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php
    }
};
?>
<body class="page-monthly-menu-print">
    <button class="monthly-menu-print-btn no-print" type="button" onclick="window.print()">
        <i class="fa-solid fa-print" aria-hidden="true"></i>
        Natisni A4 (Ležeče)
    </button>

    <page size="A4" layout="landscape" class="monthly-menu-print-page">
        <div class="monthly-menu-print-header">
            <div class="monthly-menu-print-title">
                <h1>Mesečni jedilnik</h1>
                <p>
                    <?= htmlspecialchars($selectedCantinaName ?? 'Vse delilnice', ENT_QUOTES, 'UTF-8') ?>
                    | Obdobje: <?= htmlspecialchars($periodLabel ?? '', ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="monthly-menu-print-logo">
                <img src="<?= IMAGES_URL ?>foodiq.png" alt="FoodIQ Logo">
            </div>
        </div>

        <table class="monthly-menu-table">
            <thead>
                <tr>
                    <th class="monthly-menu-col-day">DAN</th>
                    <th class="monthly-menu-col-date">DATUM</th>
                    <?php foreach ($mealTypes as $mealLabel): ?>
                        <th><?= htmlspecialchars($mealLabel, ENT_QUOTES, 'UTF-8') ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($days as $day): ?>
                    <?php $date = $day['date'] ?? ''; ?>
                    <tr>
                        <td class="monthly-menu-col-day"><?= htmlspecialchars($day['day_short'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="monthly-menu-col-date"><?= htmlspecialchars(($day['day_number'] ?? '') . '. ' . mb_strtolower($day['month'] ?? '', 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></td>
                        <?php foreach ($mealTypes as $mealType => $mealLabel): ?>
                            <?php $menuList = $menusByDate[$date][$mealType]['list'] ?? []; ?>
                            <td><?php $renderMealCell($menuList, $mealType); ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="monthly-menu-footer-legend">
            <div class="monthly-menu-allergens-list">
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
            <div class="monthly-menu-footer-branding">
                Ustvarjeno s pomočjo sistema <strong>FoodIQ</strong>
            </div>
        </div>
    </page>
</body>
</html>
