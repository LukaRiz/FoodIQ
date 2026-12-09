<?php

$recipeFlow = $recipeFlow ?? [];
$pageTitle = !empty($recipeFlow['isEditMode']) ? "Uredi recept - Pregled" : "Dodaj nov recept - Pregled";
include_once __DIR__ . "/../../components/head.php";
include_once __DIR__ . "/../../components/allergens.php";

$energy_kcal = $energy_kcal ?? 0;
$energy_kj = $energy_kj ?? 0;
$protein = $protein ?? 0;
$carbs = $carbs ?? 0;
$fat = $fat ?? 0;
$fiber = $fiber ?? 0;
$sugar = $sugar ?? 0;
$salt = $salt ?? 0;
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
        'value' => $formatNumber($energy_kj) . ' kJ / ' . $formatNumber($energy_kcal) . ' kcal',
        'bar' => $nutritionBarWidth($energy_kcal, 700),
        'color' => 'var(--primary-green)',
        'muted' => false,
    ],
    [
        'label' => 'Beljakovine',
        'value' => $formatNumber($protein) . ' g',
        'bar' => $nutritionBarWidth($protein, 30),
        'color' => 'var(--primary-green)',
        'muted' => false,
    ],
    [
        'label' => 'Ogljikovi hidrati',
        'value' => $formatNumber($carbs) . ' g',
        'bar' => $nutritionBarWidth($carbs, 90),
        'color' => 'var(--prog-orange)',
        'muted' => false,
    ],
    [
        'label' => '- od tega sladkorji',
        'value' => $formatNumber($sugar) . ' g',
        'bar' => $nutritionBarWidth($sugar, 30),
        'color' => 'var(--primary-green)',
        'muted' => true,
    ],
    [
        'label' => 'Maščobe',
        'value' => $formatNumber($fat) . ' g',
        'bar' => $nutritionBarWidth($fat, 35),
        'color' => 'var(--prog-orange)',
        'muted' => false,
    ],
    [
        'label' => 'Vlaknine',
        'value' => $formatNumber($fiber) . ' g',
        'bar' => $nutritionBarWidth($fiber, 15),
        'color' => 'var(--primary-green)',
        'muted' => false,
    ],
    [
        'label' => 'Sol',
        'value' => $formatNumber($salt) . ' g',
        'bar' => $nutritionBarWidth($salt, 5),
        'color' => 'var(--prog-orange)',
        'muted' => false,
    ],
];
?>
<link rel="stylesheet" href="<?= CSS_URL ?>allergens.css">
<script>
    const DRAFT_DISCARD_URL = <?= json_encode(BASE_URL . "e-recipes/discard-draft") ?>;
    const RECIPES_URL = <?= json_encode(BASE_URL . "e-recipes") ?>;
</script>

<body class="page-dodaj-recept">
    <?php require_once __DIR__ . "/../../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('recipes', 'owned'); ?>

        <div class="card add-recipe-card">
            <div class="card-header">
                <div class="card-title"><?= htmlspecialchars($recipeFlow['previewCardTitle'] ?? 'Predogled recepta') ?></div>
                <i class="fa-solid fa-ellipsis dot-menu" aria-hidden="true"></i>
            </div>

            <div class="card-body">
                <?php if (!isset($recipeFlow['showStepper']) || $recipeFlow['showStepper']): ?>
                    <div class="stepper">
                        <div class="step completed">
                            <div class="step-num"><i class="fa-solid fa-check" aria-hidden="true"></i></div>
                            <span>Sestavine</span>
                        </div>
                        <div class="step-line active"></div>

                        <div class="step completed">
                            <div class="step-num"><i class="fa-solid fa-check" aria-hidden="true"></i></div>
                            <span>Postopek</span>
                        </div>
                        <div class="step-line active"></div>

                        <div class="step active">
                            <div class="step-num">3</div>
                            <span>Pregled</span>
                        </div>
                    </div>
                <?php endif; ?>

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

                <hr class="divider preview-divider">

                <div class="new-preview-layout">
                    <div class="new-preview-left">
                        <h1 class="new-preview-title"><?= htmlspecialchars($title ?? 'Neimenovan recept') ?></h1>
                        <p class="new-preview-subtitle"><?= htmlspecialchars($category ?? '') ?></p>

                        <div class="new-preview-times">
                            <div class="npt-box">
                                <div class="npt-label">Čas priprave</div>
                                <div class="npt-val"><?= htmlspecialchars($formatMinutes($preparation_time ?? 0)) ?></div>
                            </div>
                            <div class="npt-box">
                                <div class="npt-label">Čas kuhanja</div>
                                <div class="npt-val"><?= htmlspecialchars($formatMinutes($cooking_time ?? 0)) ?></div>
                            </div>
                            <div class="npt-box">
                                <div class="npt-label">Skupni čas</div>
                                <div class="npt-val"><?= htmlspecialchars($formatMinutes($total_time ?? 0)) ?></div>
                            </div>
                        </div>

                        <div class="new-preview-allergens">
                            <div class="npa-label">Predvideni alergeni</div>
                            <?php if (!empty($selected_allergens)): ?>
                                <?php renderAllergens([
                                    'mode' => 'display',
                                    'containerId' => 'uploadAllergenIcons',
                                    'allergens' => $selected_allergens,
                                    'bare' => true,
                                ]); ?>
                            <?php else: ?>
                                <div class="table-empty-state">Ni predvidenih alergenov.</div>
                            <?php endif; ?>
                        </div>

                        <div class="new-preview-ing-header">
                            <div class="npi-label">Sestavine za</div>
                            <div class="npi-input-group">
                                <input type="text" value="<?= htmlspecialchars($portion ?? 0) ?>" readonly aria-label="Število porcij">
                                <div class="npi-unit">Učencev</div>
                            </div>
                        </div>

                        <div class="new-preview-ing-list">
                            <?php if (!empty($ingredients)): ?>
                                <?php foreach ($ingredients as $ingredient): ?>
                                    <div class="np-ing-row">
                                        <span><?= htmlspecialchars($ingredient["name"] ?? '') ?></span>
                                        <span>
                                            <?= htmlspecialchars($formatNumber($ingredient["quantity"] ?? 0, 2)) ?>
                                            <?= htmlspecialchars($ingredient["unit"] ?? '') ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="table-empty-state">Ni dodanih sestavin.</div>
                            <?php endif; ?>
                        </div>

                        <div class="new-preview-nutrition">
                            <div class="npn-title">Hranilna vrednost na porcijo</div>
                            <div class="npn-subtitle">Predvideno</div>

                            <?php foreach ($nutritionRows as $row): ?>
                                <div class="npn-row">
                                    <span<?= $row['muted'] ? ' style="padding-left: 8px; color: var(--text-muted);"' : '' ?>><?= htmlspecialchars($row['label']) ?></span>
                                    <span><?= htmlspecialchars($row['value']) ?></span>
                                </div>
                                <div class="progress-bar-bg" style="height: 6px; margin-bottom: 16px;">
                                    <div class="progress-fill" style="width: <?= (int)$row['bar'] ?>%; background-color: <?= htmlspecialchars($row['color']) ?>;"></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="new-preview-right">
                        <?php if (!empty($steps)): ?>
                            <?php foreach ($steps as $index => $step): ?>
                                <div class="new-step-row">
                                    <div class="ns-left">
                                        <div class="ns-circle"><?= $index + 1 ?></div>
                                        <div class="ns-line"></div>
                                    </div>
                                    <div class="ns-right">
                                        <?= $step ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="table-empty-state">Ni definiranih korakov priprave.</div>
                        <?php endif; ?>

                        <div class="add-recipe-background-state" aria-hidden="true">
                            <span data-preview-nutrition="energy"><?= htmlspecialchars($energy_kcal) ?> kcal / <?= htmlspecialchars($energy_kj) ?> kJ</span>
                            <span data-preview-nutrition="protein"><?= htmlspecialchars($protein) ?> g</span>
                            <span data-preview-nutrition="carbs"><?= htmlspecialchars($carbs) ?> g</span>
                            <span data-preview-nutrition="fat"><?= htmlspecialchars($fat) ?> g</span>
                            <span data-preview-nutrition="fiber"><?= htmlspecialchars($fiber) ?> g</span>
                            <span data-preview-nutrition="sugar"><?= htmlspecialchars($sugar) ?> g</span>
                            <span data-preview-nutrition="salt"><?= htmlspecialchars($salt) ?> g</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <div class="footer-center">
                    <a href="<?= htmlspecialchars($recipeFlow['previewBackUrl'] ?? (BASE_URL . 'e-recipes/steps')) ?>" class="btn-ghost">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        <?= htmlspecialchars($recipeFlow['previewBackLabel'] ?? 'Nazaj') ?>
                    </a>
                    <?php if (!isset($recipeFlow['showPreviewSubmit']) || $recipeFlow['showPreviewSubmit']): ?>
                        <?php if (($recipeFlow['previewActionMethod'] ?? 'post') === 'get'): ?>
                            <a href="<?= htmlspecialchars($recipeFlow['previewActionUrl'] ?? '#') ?>" class="btn-primary">
                                <?= htmlspecialchars($recipeFlow['previewButtonLabel'] ?? 'Uredi recept') ?>
                            </a>
                        <?php else: ?>
                            <form method="POST" class="preview-create-form">
                                <button type="submit" class="btn-primary">
                                    <?= htmlspecialchars($recipeFlow['previewButtonLabel'] ?? 'Ustvari recept') ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (!empty($recipeFlow['printActionUrl'])): ?>
                        <a href="<?= htmlspecialchars($recipeFlow['printActionUrl'], ENT_QUOTES, 'UTF-8') ?>" class="btn-outline" target="_blank" rel="noopener">
                            <i class="fa-solid fa-print" aria-hidden="true"></i>
                            Natisni recept
                        </a>
                    <?php endif; ?>
                </div>
                <?php if (!isset($recipeFlow['showSecondaryAction']) || $recipeFlow['showSecondaryAction']): ?>
                    <div class="footer-right">
                        <button type="button" class="btn-outline" onclick="discardRecipeDraft()">
                            <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                            <?= htmlspecialchars($recipeFlow['secondaryActionLabel'] ?? 'Prekliči') ?>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <script>
        function discardRecipeDraft() {
            fetch(DRAFT_DISCARD_URL, { method: "POST" })
                .finally(() => {
                    window.location.href = RECIPES_URL;
                });
        }
    </script>
</body>
</html>
