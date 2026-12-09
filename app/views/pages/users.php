<?php

use App\Enums\Roles;

$pageTitle = "Seznam uporabnikov";

$roleId = $_SESSION["role"] ?? Roles::USER;
$isUser = $roleId == Roles::USER;
$canSeeSensitiveInfo = in_array($roleId, [Roles::ADMIN, Roles::MANAGER, Roles::MODERATOR]);

$rowsPerPage = 10;
$searchQuery = trim($_GET['q'] ?? '');

if ($searchQuery !== "") {
    $users = array_values(array_filter($users, static function ($user) use ($searchQuery, $canSeeSensitiveInfo) {
        $searchableFields = [
            $user["name"] ?? "",
            $user["surname"] ?? "",
            $user["created_at"] ?? "",
        ];

        if ($canSeeSensitiveInfo) {
            $searchableFields[] = $user["email"] ?? "";
            $searchableFields[] = $user["phone"] ?? "";
        }

        $haystack = implode(" ", $searchableFields);

        return stripos($haystack, $searchQuery) !== false;
    }));
}

$totalUsers = count($users);
$totalPages = max(1, (int) ceil($totalUsers / $rowsPerPage));
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$currentPage = min($currentPage, $totalPages);
$startIndex = ($currentPage - 1) * $rowsPerPage;
$paginatedUsers = array_slice($users, $startIndex, $rowsPerPage);

function usersPageUrl(int $page, string $searchQuery): string {
    $params = ['page' => $page];

    if ($searchQuery !== "") {
        $params['q'] = $searchQuery;
    }

    return BASE_URL . "users?" . http_build_query($params);
}

function userRoleClass(string $roleName): string {
    return match (strtolower($roleName)) {
        'admin' => 'badge-role-red',
        'moderator' => 'badge-role-orange',
        'user' => 'badge-role-blue',
        default => 'badge-light-green',
    };
}
?>
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?= IMAGES_URL ?>banana.svg" type="image/x-icon" />
    <link rel="stylesheet" href="<?= CSS_URL ?>fonts.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>design-system.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>components/buttons.css">
    <!-- pobrisi -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>style.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>components/modals/warning-modal.css">
    <title><?= htmlspecialchars($pageTitle) ?></title>
</head>

<body class="page-erecepti page-users">
    <?php require_once __DIR__ . "/../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('admin', 'users'); ?>

        <div class="erecepti-stack">
            <div class="card erecepti-search-card">
                <div class="card-header">
                    <div class="card-title">Seznam uporabnikov<?= !empty($orgName) ? " - " . htmlspecialchars($orgName) : "" ?></div>
                    <i class="fa-solid fa-ellipsis dot-menu"></i>
                </div>
                <form class="search-section" method="GET" action="<?= BASE_URL ?>users">
                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Išči po imenu, priimku, e-pošti...">
                    </div>
                    <?php if (!$isUser): ?>
                        <a class="btn-primary" href="<?= BASE_URL ?>register">
                            <i class="fa-solid fa-plus"></i> Dodaj uporabnika
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="card erecepti-table-card users-table-card">
                <div class="users-table-scroll">
                    <div class="table-grid-users table-header">
                        <span>#</span>
                        <span>Ime</span>
                        <span>Priimek</span>
                        <span>E-pošta</span>
                        <span>Telefon</span>
                        <span>Tip</span>
                        <span>Status</span>
                        <span>Ustvarjen</span>
                        <span>Akcija</span>
                    </div>

                    <?php if (empty($paginatedUsers)): ?>
                        <div class="table-empty-state">Trenutno ni uporabnikov za prikaz.</div>
                    <?php endif; ?>

                    <?php foreach ($paginatedUsers as $index => $user): ?>
                        <?php
                        $roleName = $roles[$user["role_id"]] ?? "User";
                        $canUseActions = !$isUser || ($_SESSION["user"] ?? null) == $user["id"];
                        ?>
                        <div class="table-grid-users table-row">
                            <div class="col-time"><?= $startIndex + $index + 1 ?></div>
                            <div class="col-name"><?= htmlspecialchars($user["name"]) ?></div>
                            <div class="col-name"><?= htmlspecialchars($user["surname"]) ?></div>
                            <div class="col-time"><?= $canSeeSensitiveInfo ? htmlspecialchars($user["email"] ?? "N/A") : "N/A" ?></div>
                            <div class="col-time"><?= $canSeeSensitiveInfo ? htmlspecialchars($user["phone"] ?? "N/A") : "N/A" ?></div>
                            <div><span class="<?= userRoleClass((string) $roleName) ?>"><?= htmlspecialchars($roleName) ?></span></div>
                            <div>
                                <?php if ($user["active"] == 1): ?>
                                    <span class="text-status-green">Omogočeno</span>
                                <?php else: ?>
                                    <span class="text-status-muted">Onemogočeno</span>
                                <?php endif; ?>
                            </div>
                            <div class="col-time"><?= htmlspecialchars($user["created_at"]) ?></div>
                            <div>
                                <?php if ($canUseActions): ?>
                                    <div class="dropdown users-action-dropdown">
                                        <button class="btn-action-dropdown" type="button">
                                            Akcije <i class="fa-solid fa-chevron-down"></i>
                                        </button>
                                        <div class="dropdown-content">
                                            <a href="<?= BASE_URL ?>profile/<?= htmlspecialchars($user["id"]) ?>">Ogled</a>

                                            <?php if ($canUseActions): ?>
                                                <a href="<?= BASE_URL ?>profile/<?= htmlspecialchars($user["id"]) ?>?edit=1">Uredi</a>
                                            <?php endif; ?>

                                            <?php if (!$isUser): ?>
                                                <a href="#" onclick="deleteUser(event, '<?= htmlspecialchars($user["id"]) ?>')">Odstrani</a>
                                                <?php if (!$user["active"]): ?>
                                                    <a href="<?= BASE_URL ?>activate-user/<?= htmlspecialchars($user["id"]) ?>">Omogoči</a>
                                                <?php else: ?>
                                                    <a href="<?= BASE_URL ?>deactivate-user/<?= htmlspecialchars($user["id"]) ?>">Onemogoči</a>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="pagination">
                    <?php if ($currentPage > 1): ?>
                        <a class="page-btn" href="<?= usersPageUrl($currentPage - 1, $searchQuery) ?>">
                            <i class="fa-solid fa-arrow-left"></i> Nazaj
                        </a>
                    <?php else: ?>
                        <span class="page-btn disabled"><i class="fa-solid fa-arrow-left"></i> Nazaj</span>
                    <?php endif; ?>

                    <div class="page-numbers">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a
                                href="<?= usersPageUrl($p, $searchQuery) ?>"
                                class="page-num <?= $p === $currentPage ? 'active' : '' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                    </div>

                    <?php if ($currentPage < $totalPages): ?>
                        <a class="page-btn" href="<?= usersPageUrl($currentPage + 1, $searchQuery) ?>">
                            Naprej <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="page-btn disabled">Naprej <i class="fa-solid fa-arrow-right"></i></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php
    include __DIR__ . '/../components/modals/warning-modal.php';
    renderWarningModal();
    ?>

    <script src="<?= MODALS_URL ?>warning-modal.js"></script>
    <script src="<?= SCRIPT_URL ?>table-action-dropdown.js"></script>
    <script>
        function deleteUser(event, userId) {
            event.preventDefault();
            showWarningModal({
                type: 'danger',
                title: 'Potrditev brisanja',
                message: 'Ali res želite izbrisati tega uporabnika?',
                confirmText: 'Izbriši',
                cancelText: 'Prekliči',
                onConfirm: () => {
                    window.location.href = '<?= BASE_URL ?>delete-user/' + userId;
                }
            });
        }
    </script>
</body>

</html>
