<?php

$pageTitle = "eRecepti";
include_once __DIR__ . "/../../components/head.php";
?>
<link rel="stylesheet" href="<?= CSS_URL ?>components/modals/warning-modal.css">
<script>
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.DRAFT_DATA = {
        hasDraft: <?= json_encode($hasDraft ?? false) ?>,
        draftStep: <?= json_encode($draftStep ?? null) ?>,
        draftName: <?= json_encode($draftName ?? '') ?>,
        addUrl: <?= json_encode(BASE_URL . 'e-recipes/add') ?>,
        stepsUrl: <?= json_encode(BASE_URL . 'e-recipes/steps') ?>,
        discardUrl: <?= json_encode(BASE_URL . 'e-recipes/discard-draft') ?>
    };
</script>
<script src="<?= SCRIPT_URL ?>modals/warning-modal.js"></script>
<?php

$rowsPerPage = 10;
$totalRecipes = count($recipes ?? []);
$totalPages = (int) ceil($totalRecipes / $rowsPerPage);
$currentPage = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$startIndex = ($currentPage - 1) * $rowsPerPage;
$paginatedRecipes = array_slice($recipes ?? [], $startIndex, $rowsPerPage);

function recipeSortIcon(string $column, string $currentSort, string $currentOrder): string {
    if ($currentSort !== $column) {
        return 'fa-solid fa-arrow-down';
    }

    return $currentOrder === 'asc' ? 'fa-solid fa-arrow-up' : 'fa-solid fa-arrow-down';
}

function recipeBadgeTone(?string $label, string $fallback = 'yellow'): string {
    $normalized = mb_strtolower($label ?? '');

    if (str_contains($normalized, 'pop')) {
        return 'blue';
    }

    if (str_contains($normalized, 'malica') && !str_contains($normalized, 'pop')) {
        return 'red';
    }

    if (str_contains($normalized, 'kosilo')) {
        return 'yellow';
    }

    return $fallback;
}

function recipePageUrl(int $page): string {
    $params = $_GET;
    $params['page'] = $page;

    return BASE_URL . 'e-recipes?' . http_build_query($params);
}

$savedRecipeIds = array_column($savedRecipes ?? [], 'id');
?>

<body class="page-erecepti">
    <?php require_once __DIR__ . "/../../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('recipes', 'list'); ?>

        <div class="erecepti-stack">
            <div class="card erecepti-search-card">
                <div class="card-header">
                    <div class="card-title">eRecepti</div>
                    <i class="fa-solid fa-ellipsis dot-menu" aria-hidden="true"></i>
                </div>
                <div class="search-section">
                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input
                            type="text"
                            id="searchInput"
                            placeholder="Najdi recept"
                            value="<?= htmlspecialchars($currentSearch ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            onkeydown="handleSearchKeydown(event)"
                            oninput="searchRecipesDebounced()"
                        >
                    </div>
                    <a href="<?= BASE_URL ?>e-recipes/add" class="btn-primary">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Ustvari recept
                    </a>
                </div>
            </div>

            <div class="card erecepti-table-card">
                <div class="card-header">
                    <div class="card-title">Na zadnje odprti recepti</div>
                    <i class="fa-solid fa-ellipsis dot-menu" aria-hidden="true"></i>
                </div>

                <?php if (empty($recipes)): ?>
                    <div class="table-empty-state">Ni receptov za prikaz.</div>
                <?php else: ?>
                    <div class="erecepti-table-scroll recipe-list-body">
                        <div class="table-grid table-header">
                            <span onclick="sortTable('popularity')">Shrani <i class="<?= recipeSortIcon('popularity', $currentSort ?? '', $currentOrder ?? '') ?>"></i></span>
                            <span onclick="sortTable('name')">Ime <i class="<?= recipeSortIcon('name', $currentSort ?? '', $currentOrder ?? '') ?>"></i></span>
                            <span onclick="sortTable('time')">Čas priprave <i class="<?= recipeSortIcon('time', $currentSort ?? '', $currentOrder ?? '') ?>"></i></span>
                            <span onclick="sortTable('category')">Tip <i class="fa-solid fa-filter"></i></span>
                            <span onclick="sortTable('dish')">Obrok <i class="fa-solid fa-filter"></i></span>
                            <span onclick="sortTable('popularity')">Popularnost recepta <i class="<?= recipeSortIcon('popularity', $currentSort ?? '', $currentOrder ?? '') ?>"></i></span>
                        </div>

                        <?php foreach ($paginatedRecipes as $recipe): ?>
                            <?php
                                $recipeId = (int) ($recipe['id'] ?? 0);
                                $isLiked = in_array($recipeId, array_map('intval', $savedRecipeIds), true);
                                $prep = (int) ($recipe["preparation_time"] ?? 0);
                                $cook = (int) ($recipe["cooking_time"] ?? 0);
                                $totalTime = $prep + $cook;
                                $mealPeriodName = $recipe['meal_period_name'] ?? '';
                                $categoryName = $recipe['category_name'] ?? '';
                                $mealTone = recipeBadgeTone($mealPeriodName, 'yellow');
                                $categoryTone = recipeBadgeTone($categoryName, $mealTone);
                                $popularity = max(0, min(100, (int) ($recipe["popularity"] ?? 0)));
                            ?>
                            <div class="table-grid table-row clickable-row recipe-row"
                                role="button"
                                tabindex="0"
                                data-id="<?= $recipeId ?>"
                                onclick="openRecipePage(this)"
                                onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); openRecipePage(this); }"
                                data-name="<?= htmlspecialchars($recipe['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                data-prep="<?= $prep ?>"
                                data-cook="<?= $cook ?>"
                                data-owned="<?= (int)($recipe['author_id'] ?? 0) === (int)($_SESSION['user'] ?? 0) ? '1' : '0' ?>"
                                data-category_name="<?= htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8') ?>"
                                data-category-name="<?= htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8') ?>"
                                data-meal-period-id="<?= (int)($recipe['meal_period_id'] ?? 0) ?>"
                                data-category-id="<?= (int)($recipe['category_id'] ?? 0) ?>"
                                data-meal-period-name="<?= htmlspecialchars($mealPeriodName, ENT_QUOTES, 'UTF-8') ?>"
                                data-portion="<?= isset($recipe['portion']) ? (int)$recipe['portion'] : 0 ?>"
                                data-ingredients='<?= htmlspecialchars(json_encode($recipe['ingredients'] ?? []), ENT_QUOTES, 'UTF-8') ?>'
                                data-energy="<?= (float)($recipe['energy_kj'] ?? 0) ?>"
                                data-kcal="<?= (float)($recipe['energy_kcal'] ?? 0) ?>"
                                data-protein="<?= (float)($recipe['protein'] ?? 0) ?>"
                                data-carbs="<?= (float)($recipe['carbs'] ?? 0) ?>"
                                data-fat="<?= (float)($recipe['fat'] ?? 0) ?>"
                                data-fiber="<?= (float)($recipe['fiber'] ?? 0) ?>"
                                data-sugar="<?= (float)($recipe['sugar'] ?? 0) ?>"
                                data-salt="<?= (float)($recipe['salt'] ?? 0) ?>"
                                data-steps='<?= htmlspecialchars(json_encode($recipe['steps'] ?? []), ENT_QUOTES, 'UTF-8') ?>'
                                data-author="<?= htmlspecialchars($recipe['author_username'] ?? 'Neznano', ENT_QUOTES, 'UTF-8') ?>"
                                data-org="<?= htmlspecialchars($recipe['author_org'] ?? 'Neznana organizacija', ENT_QUOTES, 'UTF-8') ?>"
                                data-author-image="<?= htmlspecialchars($recipe['author_image'] ?? 'default.png', ENT_QUOTES, 'UTF-8') ?>"
                                data-allergens='<?= htmlspecialchars(json_encode($recipe["allergens"] ?? []), ENT_QUOTES, 'UTF-8') ?>'>
                                <div class="col-karma" onclick="event.stopPropagation()">
                                    <label class="ui-bookmark" title="<?= $isLiked ? 'Odstrani iz shranjenih' : 'Shrani recept' ?>">
                                        <input type="checkbox"
                                            <?= $isLiked ? 'checked' : '' ?>
                                            onchange="toggleBookmark(event, this)"
                                            data-id="<?= $recipeId ?>">
                                        <span class="bookmark <?= $isLiked ? 'active' : '' ?>">
                                            <svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                <path d="M27 4v27a1 1 0 0 1-1.625.781L16 24.281l-9.375 7.5A1 1 0 0 1 5 31V4a4 4 0 0 1 4-4h14a4 4 0 0 1 4 4z" class="bookmark-path"></path>
                                            </svg>
                                        </span>
                                    </label>
                                    <?= $popularity ?>
                                </div>
                                <div class="col-name recipe-name"><?= htmlspecialchars($recipe["name"] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="col-time"><span class="time-display" data-minutes="<?= $totalTime ?>"></span></div>
                                <div>
                                    <span class="badge badge-meal-type <?= $mealTone ?>"><span class="dot"></span><?= htmlspecialchars($mealPeriodName ?: '-', ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div>
                                    <span class="badge badge-dish-type <?= $categoryTone ?>"><span class="dot"></span><?= htmlspecialchars($categoryName ?: '-', ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="progress-wrapper">
                                    <div class="progress-bar-bg">
                                        <div class="progress-fill" style="width: <?= $popularity ?>%; background-color: <?= $popularity >= 70 ? 'var(--prog-green)' : ($popularity >= 40 ? 'var(--prog-orange)' : 'var(--prog-red)') ?>;"></div>
                                    </div>
                                    <div class="progress-text"><?= $popularity ?>%</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($currentPage > 1): ?>
                                <a class="page-btn" href="<?= htmlspecialchars(recipePageUrl($currentPage - 1), ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-arrow-left"></i> Nazaj
                                </a>
                            <?php else: ?>
                                <div class="page-btn disabled"><i class="fa-solid fa-arrow-left"></i> Nazaj</div>
                            <?php endif; ?>

                            <div class="page-numbers">
                                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                    <a href="<?= htmlspecialchars(recipePageUrl($p), ENT_QUOTES, 'UTF-8') ?>" class="page-num <?= $p === $currentPage ? 'active' : '' ?>"><?= $p ?></a>
                                <?php endfor; ?>
                            </div>

                            <?php if ($currentPage < $totalPages): ?>
                                <a class="page-btn" href="<?= htmlspecialchars(recipePageUrl($currentPage + 1), ENT_QUOTES, 'UTF-8') ?>">
                                    Naprej <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            <?php else: ?>
                                <div class="page-btn disabled">Naprej <i class="fa-solid fa-arrow-right"></i></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
        include_once __DIR__ . '/../../components/modals/warning-modal.php';
        renderWarningModal();

        ?>
    </main>

    <script>
        let searchDebounceTimer;

        function formatTimeInSlovenian(totalMinutes) {
            const minutes = Math.max(0, Number(totalMinutes) || 0);
            const hours = Math.floor(minutes / 60);
            const remainingMinutes = minutes % 60;

            if (hours <= 0) {
                return `${remainingMinutes}min`;
            }

            if (remainingMinutes === 0) {
                return `${hours}h`;
            }

            return `${hours}h ${remainingMinutes}min`;
        }

        function openRecipePage(row) {
            const recipeId = row?.dataset?.id;
            if (!recipeId) {
                return;
            }

            window.location.href = `${window.BASE_URL}e-recipes/edit?id=${encodeURIComponent(recipeId)}`;
        }

        function sortTable(column) {
            const currentSort = new URLSearchParams(window.location.search).get('sort') || 'newest';
            const currentOrder = new URLSearchParams(window.location.search).get('order') || 'desc';
            let newOrder = 'desc';

            if (currentSort === column) {
                newOrder = currentOrder === 'asc' ? 'desc' : 'asc';
            }

            const url = new URL(window.location);
            url.searchParams.set('sort', column);
            url.searchParams.set('order', newOrder);
            window.location.href = url.toString();
        }

        function toggleBookmark(event, checkbox) {
            event.stopPropagation();

            const recipeId = checkbox.dataset.id;
            const isChecked = checkbox.checked;

            if (!isChecked) {
                showWarningModal({
                    type: 'warning',
                    title: 'Odstrani recept?',
                    message: 'Ali ste prepričani, da želite odstraniti recept iz shranjenih receptov? Recept bo še vedno na voljo v centralni bazi.',
                    confirmText: 'Odstrani',
                    cancelText: 'Prekliči',
                    onConfirm: () => updateBookmark(checkbox, recipeId, isChecked),
                    onCancel: () => {
                        checkbox.checked = true;
                    }
                });
                return;
            }

            updateBookmark(checkbox, recipeId, isChecked);
        }

        function updateBookmark(checkbox, recipeId, isChecked) {
            const url = `${window.BASE_URL}e-recipes/toggleLike`;

            fetch(url, {
                method: "POST",
                credentials: 'include',
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    recipeId: recipeId,
                    action: isChecked ? "like" : "unlike"
                })
            })
            .then(res => res.text())
            .then(text => {
                let data;

                try {
                    data = JSON.parse(text);
                } catch (err) {
                    console.error("JSON parse napaka:", err, "\nServer vrnil:", text);
                    checkbox.checked = !isChecked;
                    return;
                }

                if (!data.success) {
                    console.warn("Napaka pri shranjevanju:", data.message);
                    checkbox.checked = !isChecked;
                    return;
                }

                const bookmark = checkbox.closest('.ui-bookmark')?.querySelector('.bookmark');
                if (bookmark) {
                    bookmark.classList.toggle('active', isChecked);
                }
            })
            .catch(err => {
                console.error("Fetch napaka:", err);
                checkbox.checked = !isChecked;
            });
        }

        function submitRecipeSearch() {
            const searchInput = document.getElementById('searchInput');
            const searchTerm = (searchInput?.value || '').trim();

            const url = new URL(window.location);

            if (searchTerm === '') {
                url.searchParams.delete('search');
            } else {
                url.searchParams.set('search', searchTerm);
            }

            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        }

        function searchRecipesDebounced() {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                submitRecipeSearch();
            }, 500);
        }

        function handleSearchKeydown(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                clearTimeout(searchDebounceTimer);
                submitRecipeSearch();
            }
        }

        document.addEventListener("DOMContentLoaded", () => {
            if (window.DRAFT_DATA && window.DRAFT_DATA.hasDraft) {
                const nameHint = window.DRAFT_DATA.draftName
                    ? `"${window.DRAFT_DATA.draftName}"`
                    : 'brez naslova';
                const continueUrl = window.DRAFT_DATA.draftStep === 'steps'
                    ? window.DRAFT_DATA.stepsUrl
                    : window.DRAFT_DATA.addUrl;

                showWarningModal({
                    type: 'confirm',
                    title: 'Nedokončan recept',
                    message: `Imate nedokončan recept (${nameHint}). Ali želite nadaljevati z ustvarjanjem?`,
                    confirmText: 'Nadaljuj',
                    cancelText: 'Zavrzi',
                    onConfirm: () => {
                        window.location.href = continueUrl;
                    },
                    onCancel: () => {
                        fetch(window.DRAFT_DATA.discardUrl, {
                            method: 'POST',
                            credentials: 'include'
                        }).catch(() => {});
                    }
                });
            }

            document.querySelectorAll('.time-display').forEach(element => {
                const minutes = parseInt(element.dataset.minutes, 10) || 0;
                element.textContent = formatTimeInSlovenian(minutes);
            });
        });
    </script>
</body>
</html>
