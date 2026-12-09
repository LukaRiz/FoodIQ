<?php

$pageTitle = "Izpis recepta - FoodIQ";
include_once __DIR__ . "/../../components/head.php";
include_once __DIR__ . "/../../components/allergens.php";

$ingredients = $ingredients ?? [];
$steps = array_values(array_filter($steps ?? [], static fn($step) => trim(strip_tags((string)$step)) !== ''));
$selected_allergens = $selected_allergens ?? [];

$formatNumber = static function ($value, int $decimals = 1): string {
    $formatted = number_format((float)$value, $decimals, '.', '');
    return rtrim(rtrim($formatted, '0'), '.') ?: '0';
};

$formatMinutes = static function ($minutes): string {
    $minutes = max(0, (int)$minutes);

    if ($minutes >= 60) {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;
        return $remainingMinutes > 0 ? "{$hours} h {$remainingMinutes} min" : "{$hours} h";
    }

    return "{$minutes} min";
};

$nutritionBarWidth = static function ($value, float $reference): int {
    $value = max(0, (float)$value);

    if ($value <= 0 || $reference <= 0) {
        return 0;
    }

    return (int)min(100, max(4, round(($value / $reference) * 100)));
};

$nutritionRows = [
    [
        'label' => 'Energija',
        'value' => $formatNumber($energy_kj ?? 0) . ' kJ / ' . $formatNumber($energy_kcal ?? 0) . ' kcal',
        'bar' => $nutritionBarWidth($energy_kcal ?? 0, 700),
        'color' => 'var(--primary-green)',
        'muted' => false,
    ],
    [
        'label' => 'Beljakovine',
        'value' => $formatNumber($protein ?? 0) . ' g',
        'bar' => $nutritionBarWidth($protein ?? 0, 30),
        'color' => 'var(--primary-green)',
        'muted' => false,
    ],
    [
        'label' => 'Ogljikovi hidrati',
        'value' => $formatNumber($carbs ?? 0) . ' g',
        'bar' => $nutritionBarWidth($carbs ?? 0, 90),
        'color' => 'var(--prog-orange)',
        'muted' => false,
    ],
    [
        'label' => '- od tega sladkorji',
        'value' => $formatNumber($sugar ?? 0) . ' g',
        'bar' => $nutritionBarWidth($sugar ?? 0, 30),
        'color' => 'var(--primary-green)',
        'muted' => true,
    ],
    [
        'label' => 'Maščobe',
        'value' => $formatNumber($fat ?? 0) . ' g',
        'bar' => $nutritionBarWidth($fat ?? 0, 35),
        'color' => 'var(--prog-orange)',
        'muted' => false,
    ],
    [
        'label' => 'Vlaknine',
        'value' => $formatNumber($fiber ?? 0) . ' g',
        'bar' => $nutritionBarWidth($fiber ?? 0, 15),
        'color' => 'var(--primary-green)',
        'muted' => false,
    ],
    [
        'label' => 'Sol',
        'value' => $formatNumber($salt ?? 0) . ' g',
        'bar' => $nutritionBarWidth($salt ?? 0, 5),
        'color' => 'var(--prog-orange)',
        'muted' => false,
    ],
];

$subtitleParts = array_filter([$category ?? '', $meal_period ?? ''], static fn($value) => trim((string)$value) !== '');
?>
<link rel="stylesheet" href="<?= CSS_URL ?>allergens.css">
<body class="page-recipe-print">
    <button class="recipe-print-btn no-print" type="button" onclick="window.print()">
        <i class="fa-solid fa-print" aria-hidden="true"></i>
        Natisni / Shrani kot PDF
    </button>

    <page size="A4" class="recipe-print-page">
        <div class="recipe-print-header">
            <div class="recipe-print-header-content">
                <h1><?= htmlspecialchars($title ?? 'Neimenovan recept', ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if (!empty($subtitleParts)): ?>
                    <p><?= htmlspecialchars(implode(' • ', $subtitleParts), ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>
            <div class="recipe-print-logo">
                <img src="<?= IMAGES_URL ?>foodiq.png" alt="FoodIQ Logo">
            </div>
        </div>

        <div class="recipe-print-meta-grid">
            <div class="recipe-print-meta-box">
                <span class="recipe-print-meta-label">Porcije</span>
                <span class="recipe-print-meta-value"><i class="fa-solid fa-users" aria-hidden="true"></i> <?= (int)($portion ?? 0) ?> učencev</span>
            </div>
            <div class="recipe-print-meta-box">
                <span class="recipe-print-meta-label">Priprava</span>
                <span class="recipe-print-meta-value"><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= htmlspecialchars($formatMinutes($preparation_time ?? 0), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="recipe-print-meta-box">
                <span class="recipe-print-meta-label">Kuhanje</span>
                <span class="recipe-print-meta-value"><i class="fa-solid fa-fire-burner" aria-hidden="true"></i> <?= htmlspecialchars($formatMinutes($cooking_time ?? 0), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="recipe-print-meta-box">
                <span class="recipe-print-meta-label">Skupaj</span>
                <span class="recipe-print-meta-value"><i class="fa-solid fa-stopwatch" aria-hidden="true"></i> <?= htmlspecialchars($formatMinutes($total_time ?? 0), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>

        <div class="recipe-print-main-grid">
            <div>
                <div class="recipe-print-ingredient-list recipe-print-avoid-break">
                    <h2 class="recipe-print-section-title">Sestavine</h2>
                    <?php if (!empty($ingredients)): ?>
                        <?php foreach ($ingredients as $ingredient): ?>
                            <div class="recipe-print-ing-row">
                                <span class="recipe-print-ing-name"><?= htmlspecialchars($ingredient["name"] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="recipe-print-ing-qty">
                                    <?= htmlspecialchars($formatNumber($ingredient["quantity"] ?? 0, 2), ENT_QUOTES, 'UTF-8') ?>
                                    <?= htmlspecialchars($ingredient["unit"] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="recipe-print-empty">Ni dodanih sestavin.</div>
                    <?php endif; ?>
                </div>

                <div class="recipe-print-allergen-section recipe-print-avoid-break">
                    <h2 class="recipe-print-section-title">Alergeni</h2>
                    <?php if (!empty($selected_allergens)): ?>
                        <?php renderAllergens([
                            'mode' => 'display',
                            'containerId' => 'recipePrintAllergenIcons',
                            'allergens' => $selected_allergens,
                            'bare' => true,
                            'iconSize' => 36,
                        ]); ?>
                    <?php else: ?>
                        <div class="recipe-print-empty">Ni predvidenih alergenov.</div>
                    <?php endif; ?>
                </div>

                <div class="recipe-print-nutrition-section recipe-print-avoid-break">
                    <h2 class="recipe-print-section-title">Hranilna vrednost</h2>
                    <p class="recipe-print-nutrition-subtitle">Na 1 porcijo</p>

                    <?php foreach ($nutritionRows as $row): ?>
                        <div class="recipe-print-nut-row<?= $row['muted'] ? ' muted' : '' ?>">
                            <span><?= htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="recipe-print-nut-val"><?= htmlspecialchars($row['value'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="recipe-print-progress-bg">
                            <div class="recipe-print-progress-fill" style="width: <?= (int)$row['bar'] ?>%; background-color: <?= htmlspecialchars($row['color'], ENT_QUOTES, 'UTF-8') ?>;"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <h2 class="recipe-print-section-title">Postopek priprave</h2>
                <?php if (!empty($steps)): ?>
                    <?php foreach ($steps as $index => $step): ?>
                        <div class="recipe-print-step-row recipe-print-avoid-break">
                            <div class="recipe-print-step-left">
                                <div class="recipe-print-step-circle"><?= $index + 1 ?></div>
                                <div class="recipe-print-step-line"></div>
                            </div>
                            <div class="recipe-print-step-right">
                                <?= nl2br(htmlspecialchars(strip_tags((string)$step), ENT_QUOTES, 'UTF-8')) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="recipe-print-empty">Ni definiranih korakov priprave.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="recipe-print-footer">
            <span>Izvoženo iz sistema FoodIQ</span>
            <span>foodiq.si</span>
        </div>
    </page>
</body>
</html>
