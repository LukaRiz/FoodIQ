<?php
use App\Helpers\Session;

$session = new Session();

$basePath = "/" . explode("/", trim($_SERVER["SCRIPT_NAME"] ?? "", "/"))[0];
$requestPath = parse_url($_SERVER["REQUEST_URI"] ?? "", PHP_URL_PATH) ?: "";
$rawPath = trim(preg_replace("#^" . preg_quote($basePath, "#") . "#", "", $requestPath), "/") ?: "home";
$segments = array_values(array_filter(explode("/", $rawPath)));
$path = $segments[0] ?? "home";

$fullName = $session->get("fullName") ?: "Uporabnik";
$email = $session->get("email") ?: "";
$displayEmail = mb_strlen($email) > 24 ? mb_substr($email, 0, 24) . "..." : $email;
$profileImage = $session->get("profile_image") ?: "default.png";

$isActive = static fn(array $routes): string => in_array($path, $routes, true) ? " active" : "";
?>

<aside class="sidebar" id="sidebar">
    <div class="profile-menu-wrapper">
        <button class="user-profile profile-menu-trigger" id="profileToggle" type="button" aria-expanded="false" aria-controls="profileDropdown">
            <img src="<?= IMAGES_URL ?>pfp_images/<?= htmlspecialchars($profileImage, ENT_QUOTES, "UTF-8") ?>" alt="<?= htmlspecialchars($fullName, ENT_QUOTES, "UTF-8") ?>">
            <span class="user-info">
                <h4><?= htmlspecialchars($fullName, ENT_QUOTES, "UTF-8") ?></h4>
                <?php if ($email !== ""): ?>
                    <p title="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($displayEmail, ENT_QUOTES, "UTF-8") ?></p>
                <?php endif; ?>
            </span>
        </button>

        <div class="profile-dropdown-popover" id="profileDropdown" hidden>
            <div class="profile-dropdown-box">
                <div class="pd-avatar">
                    <img src="<?= IMAGES_URL ?>pfp_images/<?= htmlspecialchars($profileImage, ENT_QUOTES, "UTF-8") ?>" alt="<?= htmlspecialchars($fullName, ENT_QUOTES, "UTF-8") ?>">
                </div>
                <h3 class="pd-name"><?= htmlspecialchars($fullName, ENT_QUOTES, "UTF-8") ?></h3>
                <?php if ($email !== ""): ?>
                    <p class="pd-email" title="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($displayEmail, ENT_QUOTES, "UTF-8") ?></p>
                <?php endif; ?>
                <a class="btn-primary pd-btn" href="<?= BASE_URL ?>profile">Ogled Profila</a>
            </div>
        </div>
    </div>

    <div class="nav-section">
        <div class="nav-title">Načrtovanje obrokov</div>
        <ul class="nav-list">
            <li>
                <a href="<?= BASE_URL ?>e-jedilnik" class="nav-item<?= $isActive(["e-jedilnik"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-calendar-days"></i> eJedilnik</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>e-recipes" class="nav-item<?= $isActive(["e-recipes"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-book-open"></i> eRecepti</span>
                </a>
            </li>
            <!-- <li>
                <a href="<?= BASE_URL ?>spajza" class="nav-item<?= $isActive(["spajza"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-cart-flatbed"></i> eŠpajza</span>
                </a>
            </li> -->
        </ul>
    </div>

    <div class="nav-section">
        <div class="nav-title">Poraba in vnosi</div>
        <ul class="nav-list">
            <li>
                <a href="<?= BASE_URL ?>scale" class="nav-item<?= $isActive(["scale"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-scale-balanced"></i> Pametna tehtnica</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>history" class="nav-item<?= $isActive(["history"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-clock-rotate-left"></i> Zgodovina</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>kitchen" class="nav-item<?= $isActive(["kitchen"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-pen-to-square"></i> Ročni vnos porabe</span>
                </a>
            </li>
        </ul>
    </div>
    <!-- 
    <div class="nav-section">
        <div class="nav-title">Analitika in napovedni model</div>
        <ul class="nav-list">
            <li>
                <a href="<?= BASE_URL ?>statistika-porabe" class="nav-item<?= $isActive(["statistika-porabe"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-chart-line"></i> Statistika porabe</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>predictabite" class="nav-item<?= $isActive(["predictabite"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-brain"></i> PredictaBite (beta)</span>
                </a>
            </li>
        </ul>
    </div>
    -->

    <div class="nav-section sidebar-admin-section">
        <div class="nav-title">Administracija</div>
        <ul class="nav-list">
            <li>
                <a href="<?= BASE_URL ?>users" class="nav-item<?= $isActive(["users"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-user"></i> Uporabniki</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>cantinas" class="nav-item<?= $isActive(["cantinas"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-shop"></i> Delilnice</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>profile" class="nav-item<?= $isActive(["profile"]) ?>">
                    <span class="nav-item-left"><i class="fa-solid fa-gear"></i> Nastavitve</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>logout" class="nav-item nav-item-logout">
                    <span class="nav-item-left"><i class="fa-solid fa-arrow-right-from-bracket"></i> Izpis</span>
                </a>
            </li>
        </ul>
    </div>
</aside>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const toggle = document.getElementById("profileToggle");
    const dropdown = document.getElementById("profileDropdown");
    if (!toggle || !dropdown) return;

    function closeDropdown() {
        dropdown.hidden = true;
        dropdown.classList.remove("is-open");
        toggle.setAttribute("aria-expanded", "false");
    }

    function openDropdown() {
        dropdown.hidden = false;
        dropdown.classList.add("is-open");
        toggle.setAttribute("aria-expanded", "true");
    }

    toggle.addEventListener("click", function (event) {
        event.stopPropagation();
        if (dropdown.hidden) {
            openDropdown();
        } else {
            closeDropdown();
        }
    });

    dropdown.addEventListener("click", function (event) {
        event.stopPropagation();
    });

    document.addEventListener("click", closeDropdown);
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeDropdown();
        }
    });
});
</script>
