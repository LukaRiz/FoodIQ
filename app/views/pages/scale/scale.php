<?php

$pageTitle = "Pametna Tehtnica";
include_once __DIR__ . "/../../components/head.php";

function scaleStatusUI(string $status): array {
    return match ($status) {
        'ready' => [
            'class' => 'status-green',
            'icon'  => '<svg fill="currentColor" viewBox="0 0 24 24"><path d="M20.707 5.293a1 1 0 0 0-1.414 0L9 15.586 4.707 11.293a1 1 0 0 0-1.414 1.414l5 5a1 1 0 0 0 1.414 0l11-11a1 1 0 0 0 0-1.414z"/></svg>',
            'title' => 'Pripravljena',
            'desc'  => 'Tehtnica je pripravljena za začetek tehtanja.'
        ],
        'weighing' => [
            'class' => 'status-yellow',
            'icon'  => '<svg fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10.01 10.01 0 0 0 12 2z"/></svg>',
            'title' => 'Tehtanje v teku',
            'desc'  => 'Tehtanje je v teku. Podatki se sproti beležijo.'
        ],
        'finished' => [
            'class' => 'status-grey',
            'icon'  => '<svg fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10.01 10.01 0 0 0 12 2z"/></svg>',
            'title' => 'Tehtanje zaključeno',
            'desc'  => 'Meritve za ta dan so zaključene in shranjene.'
        ],
        default => [
            'class' => 'status-yellow',
            'icon'  => '<svg fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10.01 10.01 0 0 0 12 2z"/></svg>',
            'title' => 'Ni podatkov',
            'desc'  => 'Za ta dan ni zaznanih dogodkov tehtanja.'
        ]
    };
}

// --- Logika za datume ---
$today = new DateTime('today');
$current_date->setTime(0, 0, 0); // normalizacija za primerjavo

$day_status = '';
if ($current_date < $today) {
    $day_status = 'past';
} elseif ($current_date == $today) {
    $day_status = 'today';
} else {
    $day_status = 'future';
}

// --- Logika za koledar ---
$start_of_view = clone $current_date;
$start_of_view->modify('Monday this week');
$week_days = [];

// Slovenski dnevi in meseci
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
    $day_name = $dnevi[$day_index];
    $month_name = $meseci[$month_index];

    $week_days[] = [
        'date' => $day->format('Y-m-d'),
        'day_name' => $day_name,
        'day_short' => $dneviKratko[$day_index],
        'day_number' => $day->format('d'),
        'month_name' => $month_name,
        'month_short' => $meseciKratko[$month_index],
        'is_selected' => ($day->format('Y-m-d') == $current_date->format('Y-m-d'))
    ];
}

$prev_day = clone $current_date;
$prev_day->modify('-1 day');
$next_day = clone $current_date;
$next_day->modify('+1 day');

$scale_status = [];

if ($day_status === 'future') {
    $scale_status = [
        'class' => 'status-green',
        'icon'  => '<svg fill="currentColor" viewBox="0 0 24 24"><path d="M20.707 5.293a1 1 0 0 0-1.414 0L9 15.586 4.707 11.293a1 1 0 0 0-1.414 1.414l5 5a1 1 0 0 0 1.414 0l11-11a1 1 0 0 0 0-1.414z"/></svg>',
        'title' => 'Pripravljena za tehtanje',
        'desc'  => 'Tehtanje za ta dan še ni bilo začeto.'
    ];
} else {
    $scale_status = scaleStatusUI($status);
}
?>

<body class="page-tehtnica">
    <?php require_once __DIR__ . "/../../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('meal', 'scale'); ?>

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

        <?php if ($current_date instanceof DateTime): ?>
            <div class="card warning-banner <?= htmlspecialchars($scale_status['class']) ?>">
                <div class="wb-icon-donut"></div>
                <div class="wb-content">
                    <div class="wb-title"><?= htmlspecialchars($scale_status['title']) ?></div>
                    <div class="wb-desc"><?= htmlspecialchars($scale_status['desc']) ?></div>
                </div>
                <?php if ($day_status === 'today' && $status !== 'finished'): ?>
                    <div class="wb-action">
                        <a href="?date=<?= $current_date->format('Y-m-d') ?>" class="btn-refresh" title="Osveži status">
                            <i class="fa-solid fa-rotate-right" style="font-size: 14px;"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($day_status === 'future'): ?>
                <div class="card">
                    <div class="empty-state-wrapper">
                        <div class="empty-state-title">Tehtanje še ni bilo opravljeno</div>
                        <div class="empty-state-desc">Podatki o zavrženi hrani za ta dan bodo na voljo po zaključenem merjenju.</div>
                    </div>
                </div>
            <?php else: ?>
                <?php if (!empty($menus_by_cantina) && is_array($menus_by_cantina)): ?>
                    <?php foreach ($menus_by_cantina as $cantinaData): ?>
                        <div class="card scale-menu-card">
                            <div class="card-header">
                                <div class="card-title"><?= htmlspecialchars($cantinaData['cantina_name']) ?> - Jedilnik za <?= $current_date->format('d.m.Y') ?></div>
                            </div>
                            <div class="scale-menu-body">
                                <?php foreach ($cantinaData['menus'] as $menu): ?>
                                    <div class="scale-menu-block">
                                        <?php if (!empty($menu['menu_type'])): ?>
                                            <div class="scale-menu-type">
                                                <span class="badge yellow"><span class="dot"></span><?= htmlspecialchars($menu['menu_type']) ?></span>
                                            </div>
                                        <?php endif; ?>

                                        <div class="scale-menu-grid">
                                            <div class="scale-menu-item">
                                                <span>Glavna jed</span>
                                                <strong><?= htmlspecialchars($menu['glavna_jed_name'] ?? '-') ?></strong>
                                            </div>
                                            <div class="scale-menu-item">
                                                <span>Priloga</span>
                                                <strong><?= htmlspecialchars($menu['priloga_name'] ?? '-') ?></strong>
                                            </div>
                                            <div class="scale-menu-item">
                                                <span>Solata</span>
                                                <strong><?= htmlspecialchars($menu['solata_name'] ?? '-') ?></strong>
                                            </div>
                                            <div class="scale-menu-item">
                                                <span>Predjed</span>
                                                <strong><?= htmlspecialchars($menu['predjed_name'] ?? '-') ?></strong>
                                            </div>
                                            <div class="scale-menu-item">
                                                <span>Sladica</span>
                                                <strong><?= htmlspecialchars($menu['sladica_name'] ?? '-') ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="card" style="margin-bottom: 24px;">
                        <div class="empty-state-wrapper">
                            <div class="empty-state-title">Ni jedilnika</div>
                            <div class="empty-state-desc">Za izbrani dan ni bilo zabeleženega kosila.</div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($waste): ?>
                    <div class="card scale-waste-card">
                        <div class="scale-waste-content">
                            <div>
                                <div class="empty-state-title">Zavržena hrana (Kosilo)</div>
                                <div class="empty-state-desc">Skupna količina evidentirane zavržene hrane.</div>
                            </div>
                            <div class="scale-waste-amount">
                                <?= number_format($waste['total_waste_portions'], 3) ?> g
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty-state-wrapper" style="padding-top: 40px;">
                        <div class="empty-state-title">Ni podatkov o zavrženi hrani</div>
                        <div class="empty-state-desc">Za izbrani dan ni bilo kosila ali meritev.</div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        <?php else : ?>
            <div class="empty-state-wrapper">
                <div class="empty-state-title">Ni podatkov o tehtanju</div>
                <div class="empty-state-desc">Za ogled podatkov izberite dan v koledarju.</div>
            </div>
        <?php endif; ?>
</main>
</body>
</html>
