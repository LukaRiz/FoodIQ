<?php

$pageTitle = "eRecepti";
include_once __DIR__ . "/../../components/head.php";
?>
<link rel="stylesheet" href="<?= CSS_URL ?>components/modals/warning-modal.css">
<script>
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
</script>
<script src="<?= SCRIPT_URL ?>modals/warning-modal.js"></script>
<?php

$rowsPerPage = 10;
$totalRecipes = count($savedRecipes ?? []);
$totalPages = (int) ceil($totalRecipes / $rowsPerPage);
$currentPage = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$startIndex = ($currentPage - 1) * $rowsPerPage;
$paginatedRecipes = array_slice($savedRecipes ?? [], $startIndex, $rowsPerPage);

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

    return BASE_URL . 'e-recipes/saved?' . http_build_query($params);
}

?>

<body class="page-erecepti">
    <?php require_once __DIR__ . "/../../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('recipes', 'saved'); ?>

        <div class="erecepti-stack">
            <div class="card erecepti-search-card">
                <div class="card-header">
                    <div class="card-title">Shranjeni recepti</div>
                    <i class="fa-solid fa-ellipsis dot-menu" aria-hidden="true"></i>
                </div>
                <div class="search-section">
                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="text" id="searchInput" placeholder="Najdi recept" onkeyup="filterRecipesDebounced()">
                    </div>
                    <a href="<?= BASE_URL ?>e-recipes/add" class="btn-primary">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Ustvari recept
                    </a>
                </div>
            </div>

            <div class="card erecepti-table-card">
                <div class="card-header">
                    <div class="card-title">Shranjeni eRecepti</div>
                    <i class="fa-solid fa-ellipsis dot-menu" aria-hidden="true"></i>
                </div>

                <?php if (empty($savedRecipes)): ?>
                    <div class="table-empty-state">Ni shranjenih receptov.</div>
                <?php else: ?>
                    <div class="erecepti-table-scroll recipe-list-body">
                        <div class="table-grid table-header">
                            <span>Shrani</span>
                            <span onclick="sortTable('name')">Ime <i class="<?= recipeSortIcon('name', $currentSort ?? '', $currentOrder ?? '') ?>"></i></span>
                            <span onclick="sortTable('time')">Čas priprave <i class="<?= recipeSortIcon('time', $currentSort ?? '', $currentOrder ?? '') ?>"></i></span>
                            <span onclick="sortTable('category')">Tip <i class="fa-solid fa-filter"></i></span>
                            <span onclick="sortTable('dish')">Obrok <i class="fa-solid fa-filter"></i></span>
                            <span onclick="sortTable('popularity')">Popularnost recepta <i class="<?= recipeSortIcon('popularity', $currentSort ?? '', $currentOrder ?? '') ?>"></i></span>
                        </div>

                        <?php foreach ($paginatedRecipes as $recipe): ?>
                            <?php
                                $recipeId = (int) ($recipe['id'] ?? 0);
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
                                    <button type="button" class="remove-bookmark" title="Odstrani iz shranjenih" onclick="confirmRemoveBookmark(<?= $recipeId ?>)" aria-label="Odstrani iz shranjenih">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    </button>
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

        function confirmRemoveBookmark(recipeId) {
            showWarningModal({
                type: 'warning',
                title: 'Odstrani recept?',
                message: 'Ali ste prepričani, da želite odstraniti recept iz shranjenih receptov? Recept bo še vedno na voljo v centralni bazi.',
                confirmText: 'Odstrani',
                cancelText: 'Prekliči',
                onConfirm: () => removeBookmark(recipeId)
            });
        }

        function removeBookmark(recipeId) {
            const url = `${window.BASE_URL}e-recipes/toggleLike`;

            fetch(url, {
                method: "POST",
                credentials: 'include',
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    recipeId: recipeId,
                    action: "unlike"
                })
            })
            .then(res => res.text())
            .then(text => {
                let data;

                try {
                    data = JSON.parse(text);
                } catch (err) {
                    console.error("JSON parse napaka:", err, "\nServer vrnil:", text);
                    showWarningModal({
                        type: 'info',
                        title: 'Napaka',
                        message: 'Prišlo je do napake.',
                        confirmText: 'V redu'
                    });
                    return;
                }

                if (!data.success) {
                    showWarningModal({
                        type: 'info',
                        title: 'Napaka',
                        message: 'Napaka pri odstranitvi: ' + data.message,
                        confirmText: 'V redu'
                    });
                    return;
                }

                const row = document.querySelector(`.recipe-row[data-id='${recipeId}']`);
                if (row) {
                    row.classList.add("fade-out");
                    setTimeout(() => row.remove(), 200);
                }
            })
            .catch(err => {
                console.error("Fetch napaka:", err);
                showWarningModal({
                    type: 'info',
                    title: 'Napaka',
                    message: 'Napaka pri pošiljanju zahteve.',
                    confirmText: 'V redu'
                });
            });
        }

        function filterRecipes() {
            const searchInput = document.getElementById('searchInput');
            const searchTerm = (searchInput?.value || '').toLowerCase().trim();

            const container = document.querySelector('.recipe-list-body');
            const rows = Array.from(document.querySelectorAll('.recipe-row'));

            let results = [];

            rows.forEach(row => {
                const recipeName = (row.dataset.name || '').toLowerCase();

                let ingredients = [];
                try {
                    ingredients = JSON.parse(row.dataset.ingredients || '[]');
                } catch {
                    ingredients = [];
                }

                const ingredientNames = ingredients
                    .map(i => (i.name || '').toLowerCase())
                    .join(' ');

                const nameScore = scoreItem(recipeName, searchTerm) * 2;
                const ingredientScore = scoreItem(ingredientNames, searchTerm);

                const score = nameScore + ingredientScore;

                if (!searchTerm || score > 0) {
                    results.push({ row, score });
                }
            });

            results.sort((a, b) => b.score - a.score);
            rows.forEach(r => r.style.display = 'none');

            results.forEach(({ row }) => {
                row.style.display = '';
                container.appendChild(row);
            });

            let noResults = document.getElementById('noSearchResults');

            if (results.length === 0 && searchTerm !== '') {
                if (!noResults) {
                    noResults = document.createElement('div');
                    noResults.id = 'noSearchResults';
                    noResults.className = 'table-empty-state';
                    noResults.textContent = 'Ni receptov, ki bi ustrezali iskalnemu nizu.';
                    container.appendChild(noResults);
                }
            } else if (noResults) {
                noResults.remove();
            }
        }

        function filterRecipesDebounced() {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                filterRecipes();
            }, 200);
        }

        function scoreItem(itemText, searchValue) {
            const text = itemText.toLowerCase();
            const query = searchValue.toLowerCase().trim();

            if (!query) return 0;

            let score = 0;
            const words = text.split(/\s+/);

            if (text === query) return 1000;
            if (text.startsWith(query)) score += 500;
            let matchCount = 0;

            words.forEach((word, index) => {
                if (word.includes(query)) {
                    matchCount++;

                    if (matchCount === 1) {
                        score += index === 0 ? 300 : 150;
                    } else {
                        score += 10;
                    }
                }
            });

            score -= words.length * 10;

            const firstIndex = words.findIndex(w => w.includes(query));
            if (firstIndex > 0) {
                score -= firstIndex * 20;
            }

            return score;
        }

        document.addEventListener("DOMContentLoaded", () => {
            document.querySelectorAll('.time-display').forEach(element => {
                const minutes = parseInt(element.dataset.minutes, 10) || 0;
                element.textContent = formatTimeInSlovenian(minutes);
            });
        });
    </script>
</body>
</html>
