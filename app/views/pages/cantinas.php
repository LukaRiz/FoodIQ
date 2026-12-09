<?php
$pageTitle = "Seznam delilnic";

include_once __DIR__ . "/../components/head.php";
?>
<?php
$rowsPerPage = 10;
$searchQuery = trim($_GET['q'] ?? '');

if ($searchQuery !== '') {
    $cantinas = array_values(array_filter($cantinas, static function ($cantina) use ($searchQuery) {
        return stripos($cantina['name'] ?? '', $searchQuery) !== false;
    }));
}

$totalCantinas = count($cantinas);
$totalPages = max(1, (int) ceil($totalCantinas / $rowsPerPage));
$currentPage = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$currentPage = min($currentPage, $totalPages);
$startIndex = ($currentPage - 1) * $rowsPerPage;
$paginatedCantinas = array_slice($cantinas, $startIndex, $rowsPerPage);

function cantinasPageUrl(int $page, string $searchQuery): string {
    $params = ['page' => $page];

    if ($searchQuery !== '') {
        $params['q'] = $searchQuery;
    }

    return BASE_URL . "cantinas?" . http_build_query($params);
}
?>
<link rel="stylesheet" href="<?= CSS_URL ?>components/modals/cantina-modal.css">
<link rel="stylesheet" href="<?= CSS_URL ?>components/modals/warning-modal.css">
</head>

<body class="page-erecepti page-cantinas">
    <?php require_once __DIR__ . "/../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('admin', 'cantinas'); ?>

        <div class="erecepti-stack">
            <div class="card erecepti-search-card">
                <div class="card-header">
                    <div class="card-title">Seznam delilnic</div>
                    <i class="fa-solid fa-ellipsis dot-menu"></i>
                </div>
                <form class="search-section" method="GET" action="<?= BASE_URL ?>cantinas">
                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Iskanje delilnic po imenu...">
                    </div>
                    <button class="btn-primary" type="button" onclick="openCantinaModal()">
                        <i class="fa-solid fa-plus"></i> Dodaj delilnico
                    </button>
                </form>
            </div>

            <div class="card erecepti-table-card cantinas-table-card">
                <div class="cantinas-table-scroll" id="cantinasTable">
                    <div class="table-grid-delilnice table-header">
                        <span>#</span>
                        <span>Ime delilnice</span>
                        <span>Akcija</span>
                    </div>

                    <?php if (empty($paginatedCantinas)): ?>
                        <div class="table-empty-state" id="emptyState">
                            <?= $searchQuery !== '' ? "Ni rezultatov iskanja." : "Trenutno ni delilnic za prikaz." ?>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($paginatedCantinas as $key => $cantina): ?>
                        <div class="table-grid-delilnice table-row cantina-row" data-name="<?= htmlspecialchars($cantina["name"]) ?>">
                            <div class="col-time"><?= $startIndex + $key + 1 ?></div>
                            <div class="col-name"><?= htmlspecialchars($cantina["name"]) ?></div>
                            <div>
                                <div class="dropdown cantinas-action-dropdown">
                                    <button class="btn-action-dropdown" type="button">
                                        Akcije <i class="fa-solid fa-chevron-down"></i>
                                    </button>
                                    <div class="dropdown-content">
                                        <a href="#" onclick='openEditCantinaModal(<?= json_encode($cantina) ?>); return false;'>Uredi</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="pagination">
                    <?php if ($currentPage > 1): ?>
                        <a class="page-btn" href="<?= htmlspecialchars(cantinasPageUrl($currentPage - 1, $searchQuery), ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fa-solid fa-arrow-left"></i> Nazaj
                        </a>
                    <?php else: ?>
                        <span class="page-btn disabled"><i class="fa-solid fa-arrow-left"></i> Nazaj</span>
                    <?php endif; ?>

                    <div class="page-numbers">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a href="<?= htmlspecialchars(cantinasPageUrl($p, $searchQuery), ENT_QUOTES, 'UTF-8') ?>" class="page-num <?= $p === $currentPage ? 'active' : '' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                    </div>

                    <?php if ($currentPage < $totalPages): ?>
                        <a class="page-btn" href="<?= htmlspecialchars(cantinasPageUrl($currentPage + 1, $searchQuery), ENT_QUOTES, 'UTF-8') ?>">
                            Naprej <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="page-btn disabled">Naprej <i class="fa-solid fa-arrow-right"></i></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($errorMessage)) : ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>

        <?php
        include __DIR__ . '/../components/modals/cantina-modal.php';
        renderCantinaModal([
            'modalId' => 'cantinaModal',
            'formAction' => BASE_URL . 'cantinas',
            'cantinaName' => $name ?? ''
        ]);

        include __DIR__ . '/../components/modals/warning-modal.php';
        renderWarningModal();
        ?>
    </main>

    <script>
        window.BASE_URL = <?= json_encode(BASE_URL) ?>;
    </script>
    <script src="<?= MODALS_URL ?>warning-modal.js"></script>
    <script src="<?= MODALS_URL ?>cantina-modal.js"></script>
    <script src="<?= SCRIPT_URL ?>table-action-dropdown.js"></script>
</body>

</html>
