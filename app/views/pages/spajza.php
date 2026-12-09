<?php

$pageTitle = "eŠpajza";
include_once __DIR__ . "/../components/head.php";

$start_of_view = clone $current_date;
$start_of_view->modify('Monday this week');
$week_days = [];

$dnevi = ['Ponedeljek', 'Torek', 'Sreda', 'Četrtek', 'Petek', 'Sobota', 'Nedelja'];
$dneviKratko = ['Pon', 'Tor', 'Sre', 'Če', 'Pet', 'Sob', 'Ned'];
$meseci = [
    1 => 'januar', 'februar', 'marec', 'april', 'maj', 'junij',
    'julij', 'avgust', 'september', 'oktober', 'november', 'december'
];
$meseciKratko = [
    1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Maj', 'Jun',
    'Jul', 'Avg', 'Sep', 'Okt', 'Nov', 'Dec'
];

for ($i = 0; $i < 9; $i++) {
    $day = clone $start_of_view;
    $day->modify("+$i days");

    $day_index = ((int)$day->format('N')) - 1;
    $month_index = (int)$day->format('n');

    $week_days[] = [
        'date' => $day->format('Y-m-d'),
        'day_name' => $dnevi[$day_index],
        'day_short' => $dneviKratko[$day_index],
        'day_number' => $day->format('d'),
        'month_name' => $meseci[$month_index],
        'month_short' => $meseciKratko[$month_index],
        'is_selected' => ($day->format('Y-m-d') == $current_date->format('Y-m-d'))
    ];
}

$prev_day = clone $current_date;
$prev_day->modify('-1 day');
$next_day = clone $current_date;
$next_day->modify('+1 day');
?>

<body class="page-espajza page-erecepti page-spajza">
    <?php require_once __DIR__ . "/../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('planning', 'spajza'); ?>

        <div class="date-ribbon">
            <a href="?date=<?= $prev_day->format('Y-m-d') ?>" class="date-nav-btn" aria-label="Prejšnji dan">
                <i class="fa-solid fa-chevron-left" style="font-size: 12px;"></i>
            </a>

            <?php foreach ($week_days as $day) : ?>
                <a href="?date=<?= $day['date'] ?>" class="date-card <?= $day['is_selected'] ? 'active' : '' ?>">
                    <div class="d-day"><?= htmlspecialchars($day['day_short']) ?></div>
                    <div class="d-num"><?= htmlspecialchars($day['day_number']) ?></div>
                    <div class="d-month"><?= htmlspecialchars($day['month_short']) ?></div>
                </a>
            <?php endforeach; ?>

            <a href="?date=<?= $next_day->format('Y-m-d') ?>" class="date-nav-btn" aria-label="Naslednji dan">
                <i class="fa-solid fa-chevron-right" style="font-size: 12px;"></i>
            </a>
        </div>

        <div class="erecepti-stack">
            <div class="top-controls-bar erecepti-search-card">
                <div class="top-controls-left">
                    <div class="control-group">
                        <span class="control-label">Delilnica:</span>
                        <select class="form-control custom-select espajza-cantina-select" aria-label="Izberi delilnico">
                            <option>Vse delilnice</option>
                            <option>Centralna kuhinja</option>
                            <option>Podružnica Center</option>
                        </select>
                    </div>

                    <div class="control-group">
                        <span class="control-label muted-label">Porcije</span>
                        <input type="number" class="form-control espajza-portions-input" value="100" aria-label="Število porcij">
                    </div>
                </div>

                <a
                    class="btn-outline"
                    href="<?= BASE_URL ?>spajza/print?date=<?= urlencode($current_date->format('Y-m-d')) ?>"
                    target="_blank"
                    rel="noopener">
                    <i class="fa-solid fa-clipboard-list"></i>
                    Natisni plan za naročilo
                </a>
            </div>

            <div class="card erecepti-table-card">
                <div class="card-header">
                    <div class="card-title">Pregled sestavin in menijev</div>
                    <i class="fa-solid fa-ellipsis dot-menu" aria-hidden="true"></i>
                </div>

                <div class="erecepti-table-scroll">
                    <div class="espajza-grid">
                        <div class="card espajza-ingredients-card">
                            <div class="card-header espajza-card-header">
                                <div class="card-title espajza-icon-title">
                                    <i class="fa-solid fa-utensils"></i>
                                    Sestavine
                                </div>
                            </div>
                            <div class="card-body espajza-ingredients-body">
                                <div class="ingredient-check-item">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Avokadovo olje - 500.00 ml</span>
                                </div>
                                <div class="ingredient-check-item">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Česen - 25.00 kos</span>
                                </div>
                                <div class="ingredient-check-item">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Smetana, 35 % - 5000.00 ml</span>
                                </div>
                                <div class="ingredient-check-item">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Krušne drobtine, iz belega kruha, suhe, mlete - 250.00 g</span>
                                </div>
                                <div class="ingredient-check-item">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Gorčična semena - 500.00 g</span>
                                </div>
                                <div class="ingredient-check-item">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Mleko segreto 2.5 odstotkov vitamin D - 2500.00 ml</span>
                                </div>
                                <div class="ingredient-check-item">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Čebula - 12.50 kos</span>
                                </div>
                                <div class="ingredient-check-item">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Mleto goveje meso, surovo, 6% maščobe - 12510.00 g</span>
                                </div>
                                <div class="ingredient-check-item">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Cela jajca, sušena - 25.00 kos</span>
                                </div>
                            </div>
                        </div>

                        <div class="espajza-meal-column">
                            <div class="meal-tag malica">Malica</div>
                            <div class="card espajza-menu-card">
                                <div class="card-header espajza-card-header">
                                    <div class="card-title espajza-menu-title">Hladni Meni</div>
                                    <i class="fa-solid fa-xmark espajza-close-icon" aria-hidden="true"></i>
                                </div>
                                <div class="card-body espajza-menu-body">
                                    <div class="menu-list-item">Polnozrnat sendvič</div>
                                    <div class="menu-list-item">Čaj</div>

                                    <hr class="divider espajza-menu-divider">

                                    <div class="espajza-allergen-section">
                                        <div class="panel-icon-header">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                            <h4>Alergeni v meniju</h4>
                                        </div>
                                        <div class="allergen-grid">
                                            <div class="allergen-item"><i class="fa-solid fa-seedling main-icon"></i></div>
                                            <div class="allergen-item"><i class="fa-brands fa-pagelines main-icon"></i></div>
                                            <div class="allergen-item"><i class="fa-solid fa-egg main-icon"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="espajza-meal-column">
                            <div class="meal-tag kosilo">Kosilo</div>
                            <div class="card espajza-menu-card">
                                <div class="card-header espajza-card-header">
                                    <div class="card-title espajza-menu-title">Topli Meni</div>
                                    <i class="fa-solid fa-xmark espajza-close-icon" aria-hidden="true"></i>
                                </div>
                                <div class="card-body espajza-menu-body">
                                    <div class="menu-list-item">Brokolijeva kremna juha</div>
                                    <div class="menu-list-item">vsi alergeni</div>
                                    <div class="menu-list-item">Hladno mleko</div>
                                    <div class="menu-list-item">Krompirjeva solata s kumarami</div>

                                    <hr class="divider espajza-menu-divider">

                                    <div class="espajza-allergen-section">
                                        <div class="panel-icon-header">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                            <h4>Alergeni v meniju</h4>
                                        </div>
                                        <div class="allergen-grid">
                                            <div class="allergen-item"><i class="fa-solid fa-seedling main-icon"></i></div>
                                            <div class="allergen-item"><i class="fa-brands fa-pagelines main-icon"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card espajza-menu-card">
                                <div class="card-header espajza-card-header">
                                    <div class="card-title espajza-menu-title">Topli Meni</div>
                                    <i class="fa-solid fa-xmark espajza-close-icon" aria-hidden="true"></i>
                                </div>
                                <div class="card-body espajza-menu-body">
                                    <div class="menu-list-item">Brokolijeva kremna juha</div>
                                    <div class="menu-list-item">vsi alergeni</div>
                                    <div class="menu-list-item">Hladno mleko</div>
                                    <div class="menu-list-item">Krompirjeva solata s kumarami</div>

                                    <hr class="divider espajza-menu-divider">

                                    <div class="espajza-allergen-section">
                                        <div class="panel-icon-header">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                            <h4>Alergeni v meniju</h4>
                                        </div>
                                        <div class="allergen-grid">
                                            <div class="allergen-item"><i class="fa-solid fa-seedling main-icon"></i></div>
                                            <div class="allergen-item"><i class="fa-brands fa-pagelines main-icon"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card espajza-menu-card">
                                <div class="card-header espajza-card-header">
                                    <div class="card-title espajza-menu-title">Vegi Meni</div>
                                    <i class="fa-solid fa-xmark espajza-close-icon" aria-hidden="true"></i>
                                </div>
                                <div class="card-body espajza-menu-body">
                                    <div class="menu-list-item">Brokolijeva kremna juha</div>
                                    <div class="menu-list-item">vsi alergeni</div>
                                    <div class="menu-list-item">Hladno mleko</div>
                                    <div class="menu-list-item">Krompirjeva solata s kumarami</div>

                                    <hr class="divider espajza-menu-divider">

                                    <div class="espajza-allergen-section">
                                        <div class="panel-icon-header">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                            <h4>Alergeni v meniju</h4>
                                        </div>
                                        <div class="allergen-grid">
                                            <div class="allergen-item"><i class="fa-solid fa-seedling main-icon"></i></div>
                                            <div class="allergen-item"><i class="fa-brands fa-pagelines main-icon"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="espajza-meal-column">
                            <div class="meal-tag pop-malica">Pop. malica</div>
                            <div class="card espajza-menu-card">
                                <div class="card-header espajza-card-header">
                                    <div class="card-title espajza-menu-title">Vegi Meni</div>
                                    <i class="fa-solid fa-xmark espajza-close-icon" aria-hidden="true"></i>
                                </div>
                                <div class="card-body espajza-menu-body">
                                    <div class="menu-list-item">Prežganka</div>
                                    <div class="menu-list-item">Ribja štruca</div>
                                    <div class="menu-list-item">Hladno mleko</div>
                                    <div class="menu-list-item">zeljnata solata</div>

                                    <hr class="divider espajza-menu-divider">

                                    <div class="espajza-allergen-section">
                                        <div class="panel-icon-header">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                            <h4>Alergeni v meniju</h4>
                                        </div>
                                        <div class="allergen-grid">
                                            <div class="allergen-item"><i class="fa-solid fa-seedling main-icon"></i></div>
                                            <div class="allergen-item"><i class="fa-brands fa-pagelines main-icon"></i></div>
                                            <div class="allergen-item"><i class="fa-solid fa-egg main-icon"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
