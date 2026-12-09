<?php
$pageTitle = "Zgodovina jedilnikov";

$rowsPerPage = 10;
$sortBy = $_GET['sort'] ?? 'date';
$sortOrder = $_GET['order'] ?? 'desc';
$searchQuery = trim($_GET['q'] ?? '');

$allowedSorts = ['date', 'registered', 'scanned', 'menu', 'cantina', 'consumption'];
$sortBy = in_array($sortBy, $allowedSorts, true) ? $sortBy : 'date';
$sortOrder = $sortOrder === 'asc' ? 'asc' : 'desc';

function historyNumberSum($value): float {
    $values = array_filter(explode(",", (string) $value), static fn($item) => trim($item) !== "");
    return array_sum(array_map('floatval', $values));
}

function historyConsumedPercentage(array $menu): int {
    $cooked = historyNumberSum($menu["cooked"] ?? "");
    $unserved = historyNumberSum($menu["unserved"] ?? "");

    if ($cooked <= 0) {
        return 0;
    }

    return max(0, min(100, (int) round((1 - ($unserved / $cooked)) * 100)));
}

function historyHasConsumption(array $menu): bool {
    return historyNumberSum($menu["cooked"] ?? "") > 0
        || historyNumberSum($menu["unserved"] ?? "") > 0
        || historyNumberSum($menu["scanned"] ?? "") > 0;
}

function historyMenuDate(array $menu): string {
    $date = explode(",", (string) ($menu["menu_date"] ?? ""))[0];
    return explode(" ", $date)[0];
}

function historyFormatDate(string $date): string {
    if ($date === "") {
        return "";
    }

    $timestamp = strtotime($date);
    return $timestamp ? date("d. m. Y", $timestamp) : $date;
}

function historyBadgeColor(string $type): string {
    $firstWord = strtolower(explode(" ", trim($type))[0] ?? "");

    return match ($firstWord) {
        "malica", "zajtrk" => "blue",
        "večerja", "vecerja" => "red",
        default => "yellow",
    };
}

function historySortUrl(string $column, string $currentSort, string $currentOrder, string $searchQuery): string {
    $newOrder = ($currentSort === $column && $currentOrder === 'asc') ? 'desc' : 'asc';
    $params = [
        'tab' => 'seznam',
        'sort' => $column,
        'order' => $newOrder,
    ];

    if ($searchQuery !== "") {
        $params['q'] = $searchQuery;
    }

    return BASE_URL . "history?" . http_build_query($params);
}

function historyPageUrl(int $page, string $sortBy, string $sortOrder, string $searchQuery): string {
    $params = [
        'tab' => 'seznam',
        'page' => $page,
        'sort' => $sortBy,
        'order' => $sortOrder,
    ];

    if ($searchQuery !== "") {
        $params['q'] = $searchQuery;
    }

    return BASE_URL . "history?" . http_build_query($params);
}

function historySortIcon(string $column, string $sortBy, string $sortOrder): string {
    if ($sortBy !== $column) {
        return $column === 'menu' || $column === 'cantina' ? 'fa-filter' : 'fa-arrow-down';
    }

    return $sortOrder === 'asc' ? 'fa-arrow-up' : 'fa-arrow-down';
}

if ($searchQuery !== "") {
    $menus = array_values(array_filter($menus, static function ($menu) use ($searchQuery) {
        $haystack = implode(" ", [
            $menu["menu_date"] ?? "",
            $menu["name"] ?? "",
            $menu["type"] ?? "",
            $menu["starter"] ?? "",
            $menu["main_dish"] ?? "",
            $menu["side_dish"] ?? "",
            $menu["salad"] ?? "",
            $menu["dessert"] ?? "",
            $menu["registered"] ?? "",
            $menu["scanned"] ?? "",
        ]);

        return stripos($haystack, $searchQuery) !== false;
    }));
}

usort($menus, static function ($a, $b) use ($sortBy, $sortOrder) {
    $direction = $sortOrder === 'asc' ? 1 : -1;

    $comparison = match ($sortBy) {
        'consumption' => (historyConsumedPercentage($a) <=> historyConsumedPercentage($b)),
        'date' => (strtotime(historyMenuDate($a)) ?: 0) <=> (strtotime(historyMenuDate($b)) ?: 0),
        'menu' => strcmp((string) ($a["type"] ?? ""), (string) ($b["type"] ?? "")),
        'cantina' => strcmp((string) ($a["name"] ?? ""), (string) ($b["name"] ?? "")),
        'registered' => historyNumberSum($a["registered"] ?? "") <=> historyNumberSum($b["registered"] ?? ""),
        'scanned' => historyNumberSum($a["scanned"] ?? "") <=> historyNumberSum($b["scanned"] ?? ""),
        default => 0,
    };

    return $comparison * $direction;
});

$totalMenus = count($menus);
$totalPages = max(1, (int) ceil($totalMenus / $rowsPerPage));
$currentPage = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$currentPage = min($currentPage, $totalPages);
$startIndex = ($currentPage - 1) * $rowsPerPage;
$paginatedMenus = array_slice($menus, $startIndex, $rowsPerPage);

include_once __DIR__ . "/../components/head.php";
?>
<link rel="stylesheet" href="<?= CSS_URL ?>nutrition-calculator.css">
<link rel="stylesheet" href="<?= CSS_URL ?>allergens.css">
<link rel="stylesheet" href="<?= CSS_URL ?>components/modals/warning-modal.css">
<link rel="stylesheet" href="<?= CSS_URL ?>components/modals/success-modal.css">
<script>
    window.IMAGES_URL = <?= json_encode(IMAGES_URL) ?>;
</script>
<script src="<?= SCRIPT_URL ?>nutrition-calculator.js"></script>
<script src="<?= SCRIPT_URL ?>allergens.js"></script>
</head>

<body class="page-erecepti page-zgodovina">
    <?php require_once __DIR__ . "/../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('meal', 'history'); ?>

        <div class="erecepti-stack" id="historyListView">
            <div class="card erecepti-search-card">
                <div class="card-header">
                    <div class="card-title">Zgodovina jedilnikov</div>
                    <i class="fa-solid fa-ellipsis dot-menu"></i>
                </div>
                <form class="search-section" method="GET" action="<?= BASE_URL ?>history">
                    <input type="hidden" name="tab" value="seznam">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sortBy) ?>">
                    <input type="hidden" name="order" value="<?= htmlspecialchars($sortOrder) ?>">
                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Najdi jedilnik">
                    </div>
                    <a class="btn-primary" href="<?= BASE_URL ?>e-jedilnik">
                        <i class="fa-solid fa-plus"></i> Ustvari jedilnik
                    </a>
                </form>
            </div>

            <div class="card erecepti-table-card history-table-card">
                <div class="card-header">
                    <div class="card-title">Zadnji jedilniki</div>
                    <i class="fa-solid fa-ellipsis dot-menu"></i>
                </div>

                <div class="erecepti-table-scroll erecepti-table-jedilniki-zgodovina">
                    <div class="table-grid-zgodovina table-header table-header-jedilniki">
                        <?php
                        $columns = [
                            'date' => 'Datum',
                            'registered' => 'Število obrokov',
                            'scanned' => 'Število postreženih',
                            'menu' => 'Tip',
                            'cantina' => 'Delilnica',
                            'consumption' => 'Porabljena hrana',
                        ];
                        foreach ($columns as $column => $label):
                            $isActiveSort = $sortBy === $column;
                        ?>
                            <a
                                href="<?= historySortUrl($column, $sortBy, $sortOrder, $searchQuery) ?>"
                                class="<?= $isActiveSort ? 'th-active-bg' : '' ?>">
                                <?= htmlspecialchars($label) ?> <i class="fa-solid <?= historySortIcon($column, $sortBy, $sortOrder) ?>"></i>
                            </a>
                        <?php endforeach; ?>
                        <span class="history-edit-header">Uredi porabo</span>
                    </div>

                    <?php if (empty($paginatedMenus)): ?>
                        <div class="table-empty-state">Trenutno ni vnosov v zgodovini.</div>
                    <?php endif; ?>

                    <?php foreach ($paginatedMenus as $menu):
                        $menuDate = historyMenuDate($menu);
                        $used = historyConsumedPercentage($menu);
                        $hasConsumption = historyHasConsumption($menu);
                        $badgeColor = historyBadgeColor($menu["type"] ?? "");
                        $menuPayload = [
                            'id' => (int)($menu['id'] ?? 0),
                            'date' => $menuDate,
                            'meal' => (string)($menu['meal_period_id'] ?? ''),
                            'menu_option' => (string)($menu['menu_option_id'] ?? ''),
                            'cantina' => (string)($menu['cantina_id'] ?? ''),
                            'predjed' => (string)($menu['predjed'] ?? ''),
                            'glavna_jed' => (string)($menu['glavna_jed'] ?? ''),
                            'priloga' => (string)($menu['priloga'] ?? ''),
                            'solata' => (string)($menu['solata'] ?? ''),
                            'sladica' => (string)($menu['sladica'] ?? ''),
                            'recipe_ids' => array_values(array_filter(array_map('trim', explode(',', (string)($menu['recipe_ids'] ?? ''))))),
                            'recipe_names' => (string)($menu['recipe_names'] ?? ''),
                            'has_consumption' => $hasConsumption,
                        ];
                    ?>
                        <div
                            class="table-grid-zgodovina table-row history-menu-row"
                            role="button"
                            tabindex="0"
                            onclick="openHistoryMenu(this)"
                            data-menu='<?= htmlspecialchars(json_encode($menuPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>'>
                            <div class="col-name"><?= htmlspecialchars(historyFormatDate($menuDate)) ?></div>
                            <div class="col-time"><?= htmlspecialchars($menu["registered"] ?? "") ?></div>
                            <div class="col-time"><?= htmlspecialchars($menu["scanned"] ?? "") ?></div>
                            <div>
                                <span class="badge <?= $badgeColor ?>">
                                    <span class="dot"></span>
                                    <?= htmlspecialchars($menu["type"] ?? "") ?>
                                </span>
                            </div>
                            <div class="col-time"><?= htmlspecialchars($menu["name"] ?? "") ?></div>
                            <div class="progress-wrapper">
                                <div class="progress-bar-bg">
                                    <div class="progress-fill" style="width: <?= $used ?>%; background-color: var(--prog-green);"></div>
                                </div>
                                <span class="progress-text"><?= $used ?>%</span>
                            </div>
                            <div class="history-edit-cell" onclick="event.stopPropagation()">
                                <form action="<?= BASE_URL; ?>kitchen" method="post">
                                    <input type="hidden" name="get-data">
                                    <input type="hidden" name="new-menu-type" value="<?= htmlspecialchars($menu["menu_option_id"] ?? ""); ?>">
                                    <input type="hidden" name="new-meal-type" value="<?= htmlspecialchars($menu["meal_period_id"] ?? ""); ?>">
                                    <input type="hidden" name="date" value="<?= htmlspecialchars($menuDate); ?>">
                                    <input type="hidden" name="new-cantina" value="<?= htmlspecialchars($menu["cantina_id"] ?? ""); ?>">
                                    <button class="btn-edit-square" title="Uredi porabo hrane" aria-label="Uredi porabo hrane" type="submit">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="pagination">
                    <?php if ($currentPage > 1): ?>
                        <a class="page-btn" href="<?= historyPageUrl($currentPage - 1, $sortBy, $sortOrder, $searchQuery) ?>">
                            <i class="fa-solid fa-arrow-left"></i> Nazaj
                        </a>
                    <?php else: ?>
                        <span class="page-btn disabled"><i class="fa-solid fa-arrow-left"></i> Nazaj</span>
                    <?php endif; ?>

                    <div class="page-numbers">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a
                                href="<?= historyPageUrl($p, $sortBy, $sortOrder, $searchQuery) ?>"
                                class="page-num <?= $p === $currentPage ? 'active' : '' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                    </div>

                    <?php if ($currentPage < $totalPages): ?>
                        <a class="page-btn" href="<?= historyPageUrl($currentPage + 1, $sortBy, $sortOrder, $searchQuery) ?>">
                            Naprej <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="page-btn disabled">Naprej <i class="fa-solid fa-arrow-right"></i></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php
        include __DIR__ . '/../components/modals/meal-modal.php';
        renderMealModal([
            'modalId' => 'createMenuModal',
            'formData' => $formData,
            'savedRecipes' => $savedRecipes,
            'showNutritionCalculator' => true,
            'calculatorId' => 'menu-nutrition-display',
            'calculatorTitle' => 'Hranilna vrednost',
            'calculatorSubtitle' => 'Izračunano na podlagi izbranih jedi',
            'formAction' => BASE_URL . 'e-jedilnik',
            'variant' => 'inline'
        ]);

        include __DIR__ . '/../components/modals/warning-modal.php';
        renderWarningModal();

        include __DIR__ . '/../components/modals/success-modal.php';
        renderSuccessModal();
        ?>
    </main>

    <script>
        window.BASE_URL = <?= json_encode(BASE_URL) ?>;
        window.MEAL_PERIOD_BY_SLUG = <?php
            $map = [];
            if (!empty($formData['meal_periods'])) {
                foreach ($formData['meal_periods'] as $mp) {
                    $nm = isset($mp['name']) ? mb_strtolower($mp['name'], 'UTF-8') : '';
                    $nm = strtr($nm, ['č'=>'c','š'=>'s','ž'=>'z','ć'=>'c','đ'=>'dj','á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ä'=>'a','ö'=>'o','ü'=>'u']);
                    $slug = preg_replace('/\s+/', '_', trim($nm));
                    if ($slug !== '' && isset($mp['id'])) {
                        $map[$slug] = (string)$mp['id'];
                    }
                }
            }
            echo json_encode($map, JSON_UNESCAPED_UNICODE);
        ?>;
    </script>
    <script src="<?= MODALS_URL ?>warning-modal.js"></script>
    <script src="<?= MODALS_URL ?>success-modal.js"></script>
    <script src="<?= MODALS_URL ?>meal-modal.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/modals/meal-modal.js') ?>"></script>
    <script>
        const historyListView = document.getElementById("historyListView");

        function showHistoryList() {
            if (historyListView) {
                historyListView.style.display = "";
            }
        }

        function hideHistoryList() {
            if (historyListView) {
                historyListView.style.display = "none";
            }
        }

        const originalCloseMealModal = window.closeMealModal;
        window.closeMealModal = function() {
            if (typeof originalCloseMealModal === "function") {
                originalCloseMealModal();
            }
            showHistoryList();
        };

        async function openHistoryMenu(row) {
            if (typeof window.openMealModal !== "function") {
                return;
            }

            let menuData = {};
            try {
                menuData = JSON.parse(row.dataset.menu || "{}");
            } catch (error) {
                menuData = {};
            }

            hideHistoryList();
            await window.openMealModal("view", menuData);
        }

        document.querySelectorAll(".history-menu-row").forEach(row => {
            row.addEventListener("keydown", event => {
                if (event.target.closest("button, a, input, select, textarea")) {
                    return;
                }

                if (event.key === "Enter" || event.key === " ") {
                    event.preventDefault();
                    row.click();
                }
            });
        });
    </script>
</body>

</html>
