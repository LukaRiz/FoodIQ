<?php

$pageTitle = "Nadzorna plošča - Kuhinje";
include_once __DIR__ . "/../../components/head.php";
?>

<link rel="stylesheet" href="<?= CSS_URL ?>components/modals/success-modal.css">

<?php require_once __DIR__ . "/../../components/modals/success-modal.php"; ?>

<?php
$selectedMenuType = $menuType !== "" ? $menuType : "";
$selectedMealType = $mealType !== "" ? $mealType : "";
$selectedCantina = $cantina !== "" ? $cantina : "";
?>

<body class="page-vnos-porabe">
    <?php require_once __DIR__ . "/../../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('meal', 'kitchen'); ?>

        <?php if (!empty($errorMessage)) : ?>
            <div class="card">
                <div class="card-body">
                    <div class="form-alert">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <div><?= htmlspecialchars($errorMessage) ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" class="card manual-entry-card" id="form">
            <div class="card-header">
                <div class="card-title">Ročni vnos porabe</div>
                <i class="fa-solid fa-ellipsis dot-menu" aria-hidden="true"></i>
            </div>

            <div class="card-body">
                <h2 class="section-title">Izberi jedilnik</h2>

                <hr class="divider">

                <div class="form-row-2col">
                    <div class="form-group">
                        <label for="date" class="form-label">Datum</label>
                        <input
                            type="date"
                            id="date"
                            name="date"
                            class="form-control"
                            value="<?= htmlspecialchars(empty($date) ? date("Y-m-d") : $date) ?>"
                            oninput="checkInputs()"
                            required />
                    </div>

                    <div class="form-group">
                        <label for="new-cantina" class="form-label">Izberi delilnico</label>
                        <select id="new-cantina" name="new-cantina" class="form-control custom-select" oninput="checkInputs()">
                            <option value="">Izberi Delilnico</option>
                            <?php foreach ($cantinas as $c): ?>
                                <option value="<?= htmlspecialchars($c["id"]) ?>" <?= $c["id"] == $selectedCantina ? "selected" : "" ?>>
                                    <?= htmlspecialchars($c["name"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row-2col">
                    <div class="form-group">
                        <label for="new-menu-type" class="form-label">Izberi jedilnik</label>
                        <select id="new-menu-type" name="new-menu-type" class="form-control custom-select" oninput="checkInputs()">
                            <option value="">Izberi Vrsto Menija</option>
                            <?php foreach ($menuOptions as $m): ?>
                                <option value="<?= htmlspecialchars($m["id"]) ?>" <?= $m["id"] == $selectedMenuType ? "selected" : "" ?>>
                                    <?= htmlspecialchars($m["name"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="new-meal-type" class="form-label">Izberi obrok</label>
                        <select id="new-meal-type" name="new-meal-type" class="form-control custom-select" oninput="checkInputs()">
                            <option value="">Izberi Vrsto Obroka</option>
                            <?php foreach ($mealPeriods as $m): ?>
                                <option value="<?= htmlspecialchars($m["id"]) ?>" <?= $m["id"] == $selectedMealType ? "selected" : "" ?>>
                                    <?= htmlspecialchars($m["name"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <input type="hidden" id="menu-type" name="menu-type" value="<?= htmlspecialchars($selectedMenuType) ?>">
                <input type="hidden" id="meal-type" name="meal-type" value="<?= htmlspecialchars($selectedMealType) ?>">
                <input type="hidden" id="cantina" name="cantina" value="<?= htmlspecialchars($selectedCantina) ?>">

                <hr class="divider manual-entry-divider">

                <h2 class="section-title">Vnesite porabo</h2>

                <div class="form-row-2col">
                    <div class="form-group">
                        <label for="registered" class="form-label">Prijavljeni</label>
                        <input
                            type="number"
                            id="registered"
                            name="registered"
                            value="<?= htmlspecialchars($registered) ?>"
                            class="form-control" />
                    </div>

                    <div class="form-group">
                        <label for="scanned" class="form-label">Postreženi</label>
                        <input
                            type="number"
                            id="scanned"
                            name="scanned"
                            value="<?= htmlspecialchars($scanned) ?>"
                            class="form-control" />
                    </div>
                </div>

                <div class="form-row-2col">
                    <div class="form-group">
                        <label for="cooked" class="form-label">Količina pripravljene hrane</label>
                        <div class="input-group">
                            <input
                                type="number"
                                id="cooked"
                                name="cooked"
                                step="0.01"
                                min="0"
                                value="<?= htmlspecialchars($cooked) ?>"
                                class="quantity-field-input" />
                            <div class="input-group-suffix">Kg</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="unserved" class="form-label">Količina ostale hrane</label>
                        <div class="input-group">
                            <input
                                type="number"
                                id="unserved"
                                name="unserved"
                                step="0.01"
                                min="0"
                                value="<?= htmlspecialchars($unserved) ?>"
                                class="quantity-field-input" />
                            <div class="input-group-suffix">Kg</div>
                        </div>
                    </div>
                </div>

                <div class="form-actions-right">
                    <button type="reset" class="btn-outline">Zavrži</button>
                    <button type="submit" class="btn-primary">Potrdi</button>
                </div>
            </div>
        </form>

    </main>

    <div class="overlay"></div>
    <div class="loader"></div>

    <?php
    renderSuccessModal([
        "modalId" => "successModal",
        "message" => "Poraba je bila uspešno shranjena! Porabo lahko vidite v zgodovini jedilnikov."
    ]);
    ?>

    <script>
        document.querySelector("#form").addEventListener("submit", function() {
            const loader = document.querySelector(".loader");
            const overlay = document.querySelector(".overlay");

            loader.style.display = "grid";
            overlay.style.display = "block";
        });

        document.querySelectorAll(".quantity-field-input").forEach(input => {
            input.addEventListener("click", function() {
                if (this.value == 0) {
                    this.value = "";
                }
            });
        });

        function checkInputs() {
            const date = document.getElementById("date").value;
            const newMenuType = document.getElementById("new-menu-type").value;
            const newMealType = document.getElementById("new-meal-type").value;
            const newCantina = document.getElementById("new-cantina").value;

            document.getElementById("menu-type").value = newMenuType;
            document.getElementById("meal-type").value = newMealType;
            document.getElementById("cantina").value = newCantina;

            if (date.trim() !== "" && newCantina.trim() !== "" &&
                newMenuType.trim() !== "" && newMealType.trim() !== "") {
                const form = document.getElementById("form");

                if (form.dataset.loadingMenu === "1") {
                    return;
                }

                form.dataset.loadingMenu = "1";

                if (!form.querySelector("input[name='get-data']")) {
                    const hiddenInput = document.createElement("input");
                    hiddenInput.name = "get-data";
                    form.appendChild(hiddenInput);
                }

                form.submit();
            }
        }

    </script>
    <script src="<?= MODALS_URL ?>success-modal.js"></script>
</body>

</html>
