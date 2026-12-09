<?php

$activeTab = $activeTab ?? 'koledar';
include __DIR__ . "/../components/head.php";
?>

<link rel="stylesheet" href="<?= CSS_URL ?>nutrition-calculator.css">
<link rel="stylesheet" href="<?= CSS_URL ?>allergens.css">
<link rel="stylesheet" href="<?= CSS_URL ?>components/modals/warning-modal.css">
<link rel="stylesheet" href="<?= CSS_URL ?>components/modals/success-modal.css">
<link rel="stylesheet" href="<?= CSS_URL ?>components/guidelines-modal.css">
<link rel="stylesheet" href="<?= CSS_URL ?>components/guidelines-indicators.css">
<link rel="stylesheet" href="<?= CSS_URL ?>components/guidelines-warnings.css">
<link rel="stylesheet" href="<?= CSS_URL ?>components/daily-energy-badges.css">
<link rel="stylesheet" href="<?= CSS_URL ?>ejedilnik-copy.css">
<script>
    window.IMAGES_URL = <?= json_encode(IMAGES_URL) ?>;
</script>
<script src="<?= SCRIPT_URL ?>nutrition-calculator.js"></script>
<script src="<?= SCRIPT_URL  ?>allergens.js"></script>
<body class="page-erecepti page-ejedilnik">
  <?php include __DIR__ . "/../components/sidebar.php"; ?>
  <?php require_once __DIR__ . "/../components/top-tabs.php"; ?>

  <main class="main main-content">
    <?php renderTopTabs('meal', ($_GET['add'] ?? '') === 'meal' ? 'add-meal' : (($viewType ?? 'week') === 'month' ? 'month' : 'week')); ?>

    <?php if (!empty($errorMessages)) : ?>
      <div style="margin-bottom: 24px; padding: 14px 16px; border: 1px solid #fde68a; border-left: 4px solid #f59e0b; border-radius: 8px; background: #fffbeb; color: #92400e; font-size: 14px;">
        <?php foreach ($errorMessages as $error): ?>
          <div><?= htmlspecialchars($error) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
      <div style="margin-bottom: 24px; padding: 14px 16px; border: 1px solid #bbf7d0; border-left: 4px solid #16a34a; border-radius: 8px; background: #f0fdf4; color: #166534; font-size: 14px;">Jedilnik je bil uspešno shranjen!</div>
    <?php endif; ?>

    <?php
      $calendarMonthNames = [
        1 => 'Januar',
        2 => 'Februar',
        3 => 'Marec',
        4 => 'April',
        5 => 'Maj',
        6 => 'Junij',
        7 => 'Julij',
        8 => 'Avgust',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'December',
      ];
      $calendarTimestamp = strtotime($currentDate ?? date('Y-m-d')) ?: time();
      $calendarMonthTitle = $calendarMonthNames[(int) date('n', $calendarTimestamp)] ?? date('F', $calendarTimestamp);
      $requiredExportMealTypes = [
        'malica' => 'malica',
        'kosilo' => 'kosilo',
      ];
      $exportMissingMenus = [];
      $exportDayNames = ['Ponedeljek', 'Torek', 'Sreda', 'Četrtek', 'Petek'];
      $exportDates = [];

      if (($viewType ?? 'week') === 'month') {
        $exportMonthStart = strtotime(date('Y-m-01', $calendarTimestamp)) ?: $calendarTimestamp;
        $exportMonthEnd = strtotime(date('Y-m-t', $calendarTimestamp)) ?: $exportMonthStart;

        for ($exportDayTimestamp = $exportMonthStart; $exportDayTimestamp <= $exportMonthEnd; $exportDayTimestamp = strtotime('+1 day', $exportDayTimestamp)) {
          if ((int) date('N', $exportDayTimestamp) > 5) {
            continue;
          }

          $exportDates[] = $exportDayTimestamp;
        }
      } else {
        $exportWeekMonday = strtotime('monday this week', $calendarTimestamp) ?: $calendarTimestamp;

        for ($i = 0; $i < 5; $i++) {
          $exportDates[] = strtotime("+$i day", $exportWeekMonday) ?: $exportWeekMonday;
        }
      }

      foreach ($exportDates as $exportDayTimestamp) {
        $exportDate = date('Y-m-d', $exportDayTimestamp);
        $missingMealLabels = [];

        foreach ($requiredExportMealTypes as $mealSlug => $mealLabel) {
          $menuList = $menusByDate[$exportDate][$mealSlug]['list'] ?? [];
          if (empty($menuList)) {
            $missingMealLabels[] = $mealLabel;
          }
        }

        if (!empty($missingMealLabels)) {
          $exportMissingMenus[] = [
            'date' => $exportDate,
            'dayName' => $exportDayNames[((int) date('N', $exportDayTimestamp)) - 1] ?? date('d.m.', $exportDayTimestamp),
            'dateLabel' => date('j. n.', $exportDayTimestamp),
            'missingLabels' => $missingMealLabels,
          ];
        }
      }
    ?>

    <div class="card ejedilnik-card" id="ejedilnikCalendarCard" style="margin-bottom: 0;">
      <div class="card-header ejedilnik-calendar-header">
        <div class="card-title">Sestavi svoj jedilnik</div>

        <div class="ejedilnik-month-nav">
          <button class="date-nav-btn" id="prevPeriod" type="button" aria-label="Prejšnje obdobje"><i class="fa-solid fa-arrow-left"></i></button>
          <span class="date-nav-center" id="currentTitle"><?= htmlspecialchars($calendarMonthTitle) ?></span>
          <button class="date-nav-btn" id="nextPeriod" type="button" aria-label="Naslednje obdobje"><i class="fa-solid fa-arrow-right"></i></button>
        </div>

        <button class="ejedilnik-help-btn" type="button" id="ejedilnikHelpBtn" aria-label="Pomoč">
          <i class="fa-regular fa-circle-question"></i>
        </button>
      </div>

      <div class="ejedilnik-action-row">
        <div class="toolbar-group guidelines-check-container">
          <button class="btn btn-guidelines" id="checkGuidelinesBtn" type="button" aria-label="Preveri skladnost jedilnika s smernicami">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span id="checkGuidelinesText">Preveri smernice</span>
          </button>
        </div>

        <div class="ejedilnik-action-buttons">
          <button class="btn-outline ejedilnik-action-btn" id="exportMenuBtn" type="button">
            <i class="fa-solid fa-download"></i>
            Izvozi jedilnik
          </button>
          <button class="btn-outline ejedilnik-action-btn" id="printMenuBtn" type="button">
            <i class="fa-solid fa-print"></i>
            Natisni jedilnik
          </button>
          <button class="btn-outline ejedilnik-action-btn" id="importMenuBtn" type="button">
            <i class="fa-solid fa-upload"></i>
            Uvozi jedilnik
          </button>
          <button class="btn-primary ejedilnik-add-btn" id="addMealGlobalBtn" type="button">
            <i class="fa-solid fa-plus"></i>
            Dodaj obrok
          </button>
        </div>
      </div>

      <div class="ejedilnik-filter-row">
        <div class="delilnica-wrap">
          <label for="cantinaFilter">Delilnica:</label>
          <select id="cantinaFilter" class="form-control custom-select" style="min-width: 190px; padding-top: 8px; padding-bottom: 8px;">
            <option value="">Vse delilnice</option>
            <?php if (!empty($formData['cantinas'])): ?>
              <?php foreach ($formData['cantinas'] as $cantina): ?>
                <option value="<?= htmlspecialchars($cantina['id']) ?>" <?= (isset($_GET['cantina']) && $_GET['cantina'] == $cantina['id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($cantina['name']) ?>
                </option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>

        <div class="calendar-actions" style="display: flex; gap: 8px;">
          <button class="btn-outline btn-delete-mode" type="button" title="Izbriši jedilnike">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 6h18"></path>
              <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
              <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
            </svg>
            Izbriši
          </button>
          <button class="btn-outline btn-copy-mode" type="button" title="Kopiraj jedilnike">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
              <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
            </svg>
            Kopiraj
          </button>
        </div>
      </div>

      <div class="card-body" style="padding: 24px;">
        <?php if (($viewType ?? 'week') === 'week'): ?>
        <div class="calendar-grid week-view">
          <?php foreach (($calendarData ?? []) as $day): ?>
            <?php
            if (!is_array($day)) continue;
            $dayDate = $day['date'] ?? null;
            if ($dayDate === null) continue;
            $isToday = !empty($day['is_today']);
            $ts      = strtotime($dayDate);
            $SLO_MON = ['JAN', 'FEB', 'MAR', 'APR', 'MAJ', 'JUN', 'JUL', 'AVG', 'SEP', 'OKT', 'NOV', 'DEC'];
            $SLO_DOW = ['NED', 'PON', 'TOR', 'SRE', 'ČET', 'PET', 'SOB'];
            $dayName   = $day['day_short']  ?? $SLO_DOW[(int)date('w', $ts)];
            $dayNumber = $day['day_number'] ?? date('j', $ts);
            $dayMonth  = $day['month']      ?? $SLO_MON[(int)date('n', $ts) - 1];
            $mealTypes = ['malica', 'kosilo', 'popoldanska_malica'];
            ?>
            <div class="day-column calendar-day <?= $isToday ? 'today active-day' : '' ?>" data-date="<?= htmlspecialchars($dayDate) ?>">
              <div class="day-header">
                <div class="d-day"><?= htmlspecialchars($dayName) ?></div>
                <div class="d-num"><?= htmlspecialchars($dayNumber) ?></div>
                <div class="d-month"><?= htmlspecialchars($dayMonth) ?></div>
              </div>

              <?php foreach ($mealTypes as $mealType): ?>
                <?php
                $mealData = $menusByDate[$dayDate][$mealType] ?? ($day['menus'][$mealType] ?? null);
                $menuList = $mealData['list'] ?? [];
                $count = count($menuList);
                $slotClass = match ($mealType) {
                  'malica' => 'slot-malica',
                  'kosilo' => 'slot-kosilo',
                  default => 'slot-pop-malica',
                };
                $slotLabel = match ($mealType) {
                  'malica' => 'MALICA',
                  'kosilo' => 'KOSILO',
                  default => 'POP. MALICA',
                };
                ?>
                <div class="meal-slot <?= $slotClass ?> <?= $mealType ?>-slot" data-meal-type="<?= htmlspecialchars($mealType) ?>">
                  <div class="slot-header">
                    <div class="slot-accent"></div>
                    <?= $slotLabel ?>
                  </div>

                  <div class="slot-dropdown" <?= $count ? '' : 'style="display:none;"' ?>>
                    <button class="slot-dropdown-btn" type="button" title="Možnosti" aria-haspopup="true" aria-expanded="false">&#x22EE;</button>
                    <div class="slot-dropdown-menu">
                      <button
                        type="button"
                        class="slot-add-menu"
                        data-date="<?= htmlspecialchars($dayDate) ?>"
                        data-meal="<?= htmlspecialchars($mealType) ?>">Ustvari meni</button>
                    </div>
                  </div>

                  <?php if ($count > 0): ?>
                    <div class="meal-content" id="<?= htmlspecialchars($mealType . '-' . $dayDate) ?>">
                      <?php foreach ($menuList as $menuEntry): ?>
                        <?php
                        $singleMenuData = htmlspecialchars(json_encode(['list' => [$menuEntry]], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        $rawLabel = $menuEntry['label'] ?? $menuEntry['menu_type'] ?? 'Meni';
                        $menuLabel = preg_replace('/\s+\d+$/', '', $rawLabel);
                        $isSnackMenu = in_array($mealType, ['malica', 'popoldanska_malica'], true);
                        $dishNames = $isSnackMenu && !empty($menuEntry['recipe_names'])
                          ? array_filter(array_map('trim', explode(',', (string)$menuEntry['recipe_names'])))
                          : array_values(array_filter([
                            $menuEntry['predjed_name'] ?? null,
                            $menuEntry['glavna_jed_name'] ?? null,
                            $menuEntry['priloga_name'] ?? null,
                            $menuEntry['solata_name'] ?? null,
                            $menuEntry['sladica_name'] ?? null,
                          ], static fn($dishName) => trim((string) $dishName) !== ''));
                        $menuPreviewParts = array_slice($dishNames, 0, 2);
                        $hasMoreDishes = count($dishNames) > count($menuPreviewParts);
                        $menuPreview = !empty($menuPreviewParts)
                          ? implode(', ', $menuPreviewParts) . ($hasMoreDishes ? ' ...' : '')
                          : $menuLabel;
                        $menuPreviewTitle = !empty($dishNames) ? implode(', ', $dishNames) : $menuLabel;
                        $menuPreviewShort = mb_strimwidth($menuPreview, 0, 110, '..', 'UTF-8');
                        ?>
                        <button
                          type="button"
                          class="menu-bookmark <?= htmlspecialchars($mealType) ?>"
                          title="<?= htmlspecialchars($menuPreviewTitle) ?>"
                          data-role="menu-open"
                          data-date="<?= htmlspecialchars($dayDate) ?>"
                          data-meal="<?= htmlspecialchars($mealType) ?>"
                          data-all='<?= $singleMenuData ?>'>
                          <span class="label"><span class="dot"></span><span class="menu-bookmark-text"><?= htmlspecialchars($menuPreviewShort) ?></span></span>
                        </button>
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <button type="button" class="btn-add-meal">+ Dodaj</button>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="calendar-scroll-area">
          <div class="calendar-month-grid month-view">
            <?php foreach (($calendarData ?? []) as $week): ?>
              <?php foreach ($week as $day): ?>
                <?php
                if (!is_array($day)) {
                  echo '<div class="month-cell-empty"></div>';
                  continue;
                }

                $dayDate = $day['date'] ?? null;
                if ($dayDate === null) {
                  echo '<div class="month-cell-empty"></div>';
                  continue;
                }

                $ts = strtotime($dayDate);
                $SLO_DOW = ['NED', 'PON', 'TOR', 'SRE', 'ČET', 'PET', 'SOB'];
                $mealTypes = ['malica', 'kosilo', 'popoldanska_malica'];
                $isToday = !empty($day['is_today']);
                $isOtherMonth = !empty($day['is_other_month']);
                $isWeekend = in_array((int) date('w', $ts), [0, 6], true);
                ?>
                <div
                  class="month-cell calendar-day month-day <?= $isToday ? 'today active-day' : '' ?> <?= $isOtherMonth ? 'out-of-month other-month' : '' ?> <?= $isWeekend ? 'weekend' : '' ?>"
                  data-date="<?= htmlspecialchars($dayDate) ?>">
                  <div class="month-day-header day-header-small">
                    <div class="m-day-name day-name-small"><?= $SLO_DOW[(int) date('w', $ts)] ?></div>
                    <div class="m-day-num day-number-small"><?= date('j', $ts) ?></div>
                  </div>

                  <div class="meal-slots-small">
                    <?php foreach ($mealTypes as $mealType): ?>
                      <?php
                      $mealData = $menusByDate[$dayDate][$mealType] ?? ($day['menus'][$mealType] ?? null);
                      $menuList = $mealData['list'] ?? [];
                      if (empty($menuList) && is_array($mealData) && !isset($mealData['list'])) {
                        $menuList = $mealData;
                      }

                      $count = count($menuList);
                      $dataAll = htmlspecialchars(json_encode(['list' => $menuList], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                      $markerColorClass = match ($mealType) {
                        'malica' => 'm-malica',
                        'kosilo' => 'm-kosilo',
                        default => 'm-pop',
                      };
                      ?>
                      <div class="meal-slot-small <?= htmlspecialchars($mealType) ?>-slot" data-meal-type="<?= htmlspecialchars($mealType) ?>">
                        <div class="slot-dropdown" style="<?= $count ? 'top:2px; right:2px;' : 'display:none; top:2px; right:2px;' ?>">
                          <button class="slot-dropdown-btn" type="button" title="Možnosti" aria-haspopup="true" aria-expanded="false">&#x22EE;</button>
                          <div class="slot-dropdown-menu">
                            <button
                              type="button"
                              class="slot-add-menu"
                              data-date="<?= htmlspecialchars($dayDate) ?>"
                              data-meal="<?= htmlspecialchars($mealType) ?>">Ustvari meni</button>
                          </div>
                        </div>

                        <?php if ($count > 0): ?>
                          <div class="month-menu-list">
                            <?php foreach ($menuList as $menuEntry): ?>
                              <?php
                              $singleMenuData = htmlspecialchars(json_encode(['list' => [$menuEntry]], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                              $isSnackMenu = in_array($mealType, ['malica', 'popoldanska_malica'], true);
                              $snackDishPreview = $isSnackMenu && !empty($menuEntry['recipe_names'])
                                ? array_filter(array_map('trim', explode(',', (string)$menuEntry['recipe_names'])))
                                : [];

                              $primaryDishPreview = $isSnackMenu ? $snackDishPreview : array_values(array_filter([
                                $menuEntry['predjed_name'] ?? null,
                                $menuEntry['glavna_jed_name'] ?? null,
                              ], static fn($dishName) => trim((string) $dishName) !== ''));

                              $fallbackDishPreview = $isSnackMenu ? $snackDishPreview : array_values(array_filter([
                                $menuEntry['predjed_name'] ?? null,
                                $menuEntry['glavna_jed_name'] ?? null,
                                $menuEntry['priloga_name'] ?? null,
                                $menuEntry['solata_name'] ?? null,
                                $menuEntry['sladica_name'] ?? null,
                              ], static fn($dishName) => trim((string) $dishName) !== ''));

                              $menuPreviewParts = !empty($primaryDishPreview)
                                ? array_slice($primaryDishPreview, 0, 2)
                                : array_slice($fallbackDishPreview, 0, 2);
                              $hasMoreDishes = count($fallbackDishPreview) > count($menuPreviewParts);

                              $rawLabel = $menuEntry['label'] ?? $menuEntry['menu_type'] ?? 'Meni';
                              $menuPreview = !empty($menuPreviewParts)
                                ? implode(', ', $menuPreviewParts) . ($hasMoreDishes ? ' ...' : '')
                                : preg_replace('/\s+\d+$/', '', $rawLabel);
                              $menuPreviewShort = mb_strimwidth($menuPreview, 0, 52, '...', 'UTF-8');
                              ?>
                              <button
                                type="button"
                                class="month-meal-btn month-marker filled <?= htmlspecialchars($mealType) ?> <?= $markerColorClass ?>"
                                title="<?= htmlspecialchars($menuPreview) ?>"
                                aria-label="<?= htmlspecialchars($menuPreview) ?>"
                                data-role="menu-open"
                                data-date="<?= htmlspecialchars($dayDate) ?>"
                                data-meal="<?= htmlspecialchars($mealType) ?>"
                                data-all='<?= $singleMenuData ?>'>
                                <span class="mm-dot"></span>
                                <span class="mm-label"><?= htmlspecialchars($menuPreviewShort) ?></span>
                              </button>
                            <?php endforeach; ?>
                          </div>
                        <?php else: ?>
                          <button type="button" class="month-meal-btn <?= $markerColorClass ?>">Dodaj</button>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      </div>
    </div>

    <!-- ========== Inline Meal Entry Component ========== -->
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
    ?>
  </main>

  <div id="guidelinesInfoModal" class="modal-overlay" style="display: none;" aria-hidden="true">
    <div class="modal-container modal-info" role="dialog" aria-modal="true" aria-labelledby="guidelinesInfoModalTitle">
      <div class="modal-header">
        <h2 id="guidelinesInfoModalTitle">Kako sledite smernicam za šolsko prehrano?</h2>
        <button class="guidelines-modal-close" type="button" data-guidelines-info-close aria-label="Zapri" title="Zapri">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>

      <div class="modal-body" style="display: block;">
        <div class="guideline-list">
          <div class="guideline-item">
            <div class="guideline-badge status-red">4/16</div>
            <div class="guideline-text"><strong>Zelenjava</strong> vključena vsaj 16x v mesecu</div>
          </div>

          <div class="guideline-item">
            <div class="guideline-badge status-orange">3/4</div>
            <div class="guideline-text"><strong>Ribe in izdelki iz rib</strong> vsaj 4x v mesecu</div>
          </div>

          <div class="guideline-item">
            <div class="guideline-badge status-green">10/16</div>
            <div class="guideline-text"><strong>Belo meso</strong> vsaj 4x v mesecu</div>
          </div>

          <div class="guideline-item">
            <div class="guideline-badge status-green">22/16</div>
            <div class="guideline-text"><strong>Goveje meso</strong> vsaj 4x v mesecu</div>
          </div>

          <div class="guideline-item">
            <div class="guideline-badge status-green">10/16</div>
            <div class="guideline-text"><strong>Cvrtje</strong> manj kot 4x v mesecu</div>
          </div>

          <div class="guideline-item">
            <div class="guideline-badge status-green">10/16</div>
            <div class="guideline-text"><strong>Belo meso</strong> vsaj 4x v mesecu</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    window.RECIPE_NAMES = <?= json_encode(array_column($savedRecipes, 'name', 'id'), JSON_UNESCAPED_UNICODE) ?>;
    window.MENU_TYPES = <?php
                        $mt = [];
                        if (!empty($formData['menu_types'])) {
                          foreach ($formData['menu_types'] as $t) {
                            $mt[$t['id']] = $t['name'];
                          }
                        }
                        echo json_encode($mt, JSON_UNESCAPED_UNICODE);
                        ?>;
    window.CANTINAS = <?php
                      $cm = [];
                      if (!empty($formData['cantinas'])) {
                        foreach ($formData['cantinas'] as $c) {
                          $cm[$c['id']] = $c['name'];
                        }
                      }
                      echo json_encode($cm, JSON_UNESCAPED_UNICODE);
                      ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
  </script>
  <script>
  window.RECIPE_NAMES = <?= json_encode(array_column($savedRecipes, 'name', 'id'), JSON_UNESCAPED_UNICODE) ?>;
  window.MENU_TYPES   = <?php
    $mt = [];
    if (!empty($formData['menu_types'])) {
      foreach ($formData['menu_types'] as $t) { $mt[$t['id']] = $t['name']; }
    }
    echo json_encode($mt, JSON_UNESCAPED_UNICODE);
  ?>;
  window.CANTINAS     = <?php
    $cm = [];
    if (!empty($formData['cantinas'])) {
      foreach ($formData['cantinas'] as $c) { $cm[$c['id']] = $c['name']; }
    }
    echo json_encode($cm, JSON_UNESCAPED_UNICODE);
  ?>;
  window.EXPORT_MISSING_MENUS = <?= json_encode($exportMissingMenus, JSON_UNESCAPED_UNICODE) ?>;

  // NEW: slug -> ID mapping for meal periods (e.g. "malica" => 1)
  window.MEAL_PERIOD_BY_SLUG = <?php
    $map = [];
    if (!empty($formData['meal_periods'])) {
      foreach ($formData['meal_periods'] as $mp) {
        $nm   = isset($mp['name']) ? mb_strtolower($mp['name'], 'UTF-8') : '';
        // normalize: remove diacritics and replace spaces with underscores
        $nm   = strtr($nm, ['č'=>'c','š'=>'s','ž'=>'z','ć'=>'c','đ'=>'dj','á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ä'=>'a','ö'=>'o','ü'=>'u']);
        $slug = preg_replace('/\s+/', '_', trim($nm)); // "Popoldanska malica" -> "popoldanska_malica"
        if ($slug !== '' && isset($mp['id'])) {
          $map[$slug] = (string)$mp['id']; // keep as string to match <option value="">
        }
      }
    }
    echo json_encode($map, JSON_UNESCAPED_UNICODE);
  ?>;

  window.BASE_URL     = <?= json_encode(BASE_URL) ?>;
</script>

  <script>
    (() => {
      if (window.__ejedilnikBound) return;
      window.__ejedilnikBound = true;

      const CURRENT_DATE = <?= json_encode($currentDate ?? date('Y-m-d')) ?>;
      const CURRENT_VIEW = <?= json_encode($viewType ?? 'week') ?>;
      const BASE_URL = <?= json_encode(BASE_URL) ?>;
      window.CURRENT_VIEW = CURRENT_VIEW;
      window.CURRENT_DATE = CURRENT_DATE;

      const fmtISO = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;

      const urlParams = new URLSearchParams(window.location.search);
      const currentCantina = urlParams.get('cantina') || '';

      const cantinaFilter = document.getElementById('cantinaFilter');
      if (cantinaFilter) {
        cantinaFilter.addEventListener('change', (e) => {
          const cantinaId = e.target.value;
          const params = new URLSearchParams(window.location.search);

          if (cantinaId) {
            params.set('cantina', cantinaId);
          } else {
            params.delete('cantina');
          }

          params.set('view', CURRENT_VIEW);
          params.set('date', CURRENT_DATE);

          window.location.href = `${BASE_URL}e-jedilnik?${params.toString()}`;
        });
      }

      const prevBtn = document.getElementById('prevPeriod');
      const nextBtn = document.getElementById('nextPeriod');

      function navigatePeriod(direction) {
        const cur = new Date(CURRENT_DATE + 'T00:00:00');

        if (CURRENT_VIEW === 'week') {
          cur.setDate(cur.getDate() + (direction * 7));
        } else {
          const originalDay = cur.getDate();
          cur.setDate(1);
          cur.setMonth(cur.getMonth() + direction);
          const daysInTargetMonth = new Date(cur.getFullYear(), cur.getMonth() + 1, 0).getDate();
          cur.setDate(Math.min(originalDay, daysInTargetMonth));
        }

        const params = new URLSearchParams(window.location.search);
        params.set('view', CURRENT_VIEW);
        params.set('date', fmtISO(cur));
        if (currentCantina) {
          params.set('cantina', currentCantina);
        }
        location.href = `${BASE_URL}e-jedilnik?${params.toString()}`;
      }
      prevBtn?.addEventListener('click', () => {
        navigatePeriod(-1);
      });
      nextBtn?.addEventListener('click', () => {
        navigatePeriod(1);
      });

      const createMenuModal = document.getElementById('createMenuModal');
      const modalDateInput = document.getElementById('modalDate');
      const modalMealTypeSelect = document.getElementById('modalMealType');

      function resetMenuForm(date = CURRENT_DATE, mealSlug = '') {
        const mealId = mealSlug && window.MEAL_PERIOD_BY_SLUG ? (window.MEAL_PERIOD_BY_SLUG[mealSlug] || '') : '';
        const form = document.getElementById('menuForm');

        if (form) {
          form.reset();
          form.querySelectorAll('input, select, button[type="submit"]').forEach(el => el.disabled = false);

          const menuIdField = document.getElementById('menuIdField');
          if (menuIdField) menuIdField.value = '';

          const createActions = document.getElementById('formActionsCreate');
          const viewActions = document.getElementById('formActionsView');
          if (createActions) createActions.style.display = 'flex';
          if (viewActions) viewActions.style.display = 'none';

          const titleEl = document.querySelector('#createMenuModal .modal-header h2, #createMenuModal .meal-entry-title');
          if (titleEl) titleEl.textContent = 'Dodaj nov jedilnik';
        }

        if (modalDateInput) modalDateInput.value = date;
        if (modalMealTypeSelect) {
          modalMealTypeSelect.value = mealId;

          if (!modalMealTypeSelect.value && mealSlug) {
            const wanted = mealSlug.replace(/_/g, ' ');
            const opt = Array.from(modalMealTypeSelect.options)
              .find(o => o.textContent.trim().toLowerCase() === wanted.toLowerCase());
            if (opt) modalMealTypeSelect.value = opt.value;
          }
        }
      }

      function openCreateMenu(date = CURRENT_DATE, mealSlug = '', wizard = false) {
        if (typeof window.openMealModal === 'function') {
          window.openMealModal('create', {
            date,
            mealType: mealSlug,
            cantina: currentCantina || '',
            wizard
          });
          return;
        }

        resetMenuForm(date, mealSlug);
        if (createMenuModal) {
          createMenuModal.style.display = createMenuModal.dataset.inlineMealForm ? 'block' : 'flex';
        }
        document.getElementById('ejedilnikCalendarCard')?.style.setProperty('display', 'none');
      }

      const guidelinesInfoModal = document.getElementById('guidelinesInfoModal');

      function openGuidelinesInfoModal() {
        if (!guidelinesInfoModal) return;
        guidelinesInfoModal.style.display = 'flex';
        guidelinesInfoModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        guidelinesInfoModal.querySelector('[data-guidelines-info-close]')?.focus();
      }

      function closeGuidelinesInfoModal() {
        if (!guidelinesInfoModal) return;
        guidelinesInfoModal.style.display = 'none';
        guidelinesInfoModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
      }

      function showComingSoon(title, message) {
        if (typeof showWarningModal === 'function') {
          showWarningModal({
            type: 'info',
            title,
            message,
            confirmText: 'V redu'
          });
          return;
        }

        window.alert(title);
      }

      document.getElementById('addMealGlobalBtn')?.addEventListener('click', () => openCreateMenu(CURRENT_DATE, '', true));
      document.querySelectorAll('.top-tabs .tab').forEach(tab => {
        const url = new URL(tab.href, window.location.origin);
        if (url.searchParams.get('add') === 'meal') {
          tab.addEventListener('click', event => {
            event.preventDefault();
            openCreateMenu(CURRENT_DATE, '', true);
          });
        }
      });
      if (new URLSearchParams(window.location.search).get('add') === 'meal') {
        setTimeout(() => openCreateMenu(CURRENT_DATE, '', true), 0);
      }
      function openMenuPrint() {
        const params = new URLSearchParams();
        params.set('date', CURRENT_DATE);
        params.set('view', CURRENT_VIEW);
        if (currentCantina) {
          params.set('cantina', currentCantina);
        }
        window.open(`${BASE_URL}e-jedilnik/export?${params.toString()}`, '_blank', 'noopener');
      }

      function getExportMissingMenusMessage(missingMenus) {
        const missingSummary = missingMenus
          .map(day => `${day.dayName} (${day.dateLabel}: ${day.missingLabels.join(', ')})`)
          .join('; ');

        return `V izbranem tednu manjkajo meniji za malico ali kosilo: ${missingSummary}. Ali želite vseeno nadaljevati z natisom? Prazna polja bodo ostala prazna.`;
      }

      document.getElementById('printMenuBtn')?.addEventListener('click', () => {
        const missingMenus = Array.isArray(window.EXPORT_MISSING_MENUS)
          ? window.EXPORT_MISSING_MENUS
          : [];

        if (missingMenus.length === 0) {
          openMenuPrint();
          return;
        }

        const message = getExportMissingMenusMessage(missingMenus);
        const periodLabel = CURRENT_VIEW === 'month' ? 'mesecu' : 'tednu';

        if (typeof showWarningModal === 'function') {
          showWarningModal({
            type: 'warning',
            title: `Manjkajoči meniji v ${periodLabel}`,
            message: message.replace('izbranem tednu', `izbranem ${periodLabel}`),
            confirmText: 'Da, natisni',
            cancelText: 'Ne, prekliči',
            onConfirm: openMenuPrint
          });
          return;
        }

        if (window.confirm(message.replace('izbranem tednu', `izbranem ${periodLabel}`))) {
          openMenuPrint();
        }
      });
      document.getElementById('importMenuBtn')?.addEventListener('click', () => showComingSoon('Uvozi jedilnik', 'Gumb je pripravljen v vmesniku. Povezavo z uvozom lahko priklopimo, ko bo endpoint pripravljen.'));
      document.getElementById('ejedilnikHelpBtn')?.addEventListener('click', openGuidelinesInfoModal);
      guidelinesInfoModal?.addEventListener('click', (e) => {
        if (e.target === guidelinesInfoModal || e.target.closest('[data-guidelines-info-close]')) {
          closeGuidelinesInfoModal();
        }
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && guidelinesInfoModal?.getAttribute('aria-hidden') === 'false') {
          closeGuidelinesInfoModal();
        }
      });

      function closeAllDropdowns() {
        document.querySelectorAll('.slot-dropdown.open').forEach(el => el.classList.remove('open'));
      }
      document.addEventListener('click', e => {
        if (!e.target || !e.target.closest) return closeAllDropdowns();
        if (!e.target.closest('.slot-dropdown')) closeAllDropdowns();
      });
      document.querySelectorAll('.slot-dropdown-btn').forEach(btn => {
        btn.addEventListener('click', e => {
          e.stopPropagation();
          const wrap = btn.closest('.slot-dropdown');
          const open = wrap?.classList.contains('open');
          closeAllDropdowns();
          if (wrap && !open) wrap.classList.add('open');
        });
      });

      function updateSlotStates() {
        document.querySelectorAll('.meal-slot, .meal-slot-small').forEach(slot => {
          const hasMenu = !!slot.querySelector('.menu-bookmark, .month-marker');
          slot.classList.toggle('slot-empty', !hasMenu);
          slot.classList.toggle('slot-has-menu', hasMenu);
          const dd = slot.querySelector('.slot-dropdown');
          if (dd) dd.style.display = hasMenu ? '' : 'none';
        });
      }
      updateSlotStates();

      // Empty slot click = open create modal
      document.addEventListener('click', (e) => {
        if (!e.target || !e.target.closest) return;
        // Don't handle clicks when copy mode is active
        if (document.body.classList.contains('copy-mode-active')) return;
        const slot = e.target.closest('.meal-slot.slot-empty, .meal-slot-small.slot-empty');
        if (!slot) return;
        if (e.target.closest('.slot-dropdown')) return;
        const day = slot.closest('[data-date]');
        const date = day ? day.getAttribute('data-date') : '';
        const mealSlug = slot.getAttribute('data-meal-type') || slot.dataset.mealType || '';
        openCreateMenu(date, mealSlug);
      });

      // "Ustvari meni" in ⋯
      document.querySelectorAll('.slot-add-menu').forEach(btn => {
        btn.addEventListener('click', e => {
          e.stopPropagation();

          const date = btn.dataset.date;
          const mealSlug = btn.dataset.meal || '';
          openCreateMenu(date, mealSlug);
          closeAllDropdowns();
        });
      });
      document.getElementById('closeMenuModal')?.addEventListener('click', () => {
        if (typeof window.closeMealModal === 'function') {
          window.closeMealModal();
        } else if (createMenuModal) {
          createMenuModal.style.display = 'none';
          document.getElementById('ejedilnikCalendarCard')?.style.removeProperty('display');
        }
      });
    })();
  </script>

  <script>
    // Modal open/close/edit/delete handlers are now in meal-modal.js

    // DIRECT CLICK HANDLER FOR MENU BOOKMARKS AND MONTH MARKERS
    document.addEventListener('DOMContentLoaded', () => {
      const menuOpenButtons = document.querySelectorAll('[data-role="menu-open"]');

      menuOpenButtons.forEach((btn) => {
        btn.addEventListener('click', async (e) => {
          // Check if copy mode is active - if so, let copy mode handle it
          if (document.body.classList.contains('copy-mode-active')) {
            return;
          }
          e.preventDefault();
          e.stopPropagation();

          const dataAll = btn.getAttribute('data-all');

          if (dataAll) {
            try {
              const parsed = JSON.parse(dataAll);

              let menuData = null;
              if (parsed.list && Array.isArray(parsed.list) && parsed.list.length > 0) {
                menuData = parsed.list[0];
              } else if (parsed) {
                menuData = parsed;
              }

              if (menuData) {
                await openCreateMenuModalWithData(menuData);
              }
            } catch (err) {
              console.error('Error parsing menu data:', err);
            }
          }
        });
      });
    });

    async function openCreateMenuModalWithData(menu) {
      if (typeof window.openMealModal === 'function') {
        await window.openMealModal('view', menu);
        return;
      }

      const modal = document.getElementById('createMenuModal');
      const form = document.getElementById('menuForm');
      if (!modal || !form || !menu) {
        console.warn('[openCreateMenuModalWithData] Missing required element or data. modal:', modal, 'form:', form, 'menu:', menu);
        return;
      }

      modal.style.display = modal.dataset.inlineMealForm ? 'block' : 'flex';
      document.getElementById('ejedilnikCalendarCard')?.style.setProperty('display', 'none');

      const titleEl = modal.querySelector('.modal-header h2, .meal-entry-title');
      if (titleEl) titleEl.textContent = 'Pregled jedilnika';

      // Hide create actions, show view actions
      const createActions = document.getElementById('formActionsCreate');
      const viewActions = document.getElementById('formActionsView');
      if (createActions) createActions.style.display = 'none';
      if (viewActions) viewActions.style.display = 'flex';

      // Store menu data for later use (edit/delete)
      form.dataset.menuData = JSON.stringify(menu);

      // Set menu_id in hidden field (if available)
      const menuIdField = document.getElementById('menuIdField');
      if (menuIdField) {
        menuIdField.value = menu.id || menu.menu_id || '';
      }

      // Disable all form fields (view-only mode)
      form.querySelectorAll('input, select, button[type="submit"]').forEach(el => {
        el.disabled = true;
      });

      const date = menu.date || '';
      const meal = menu.meal || menu.meal_type || '';
      const cantina = menu.cantina || menu.cantina_id || '';
      const menuOption = menu.menu_type || menu.menu_option || '';

      form.querySelector('[name="date"]').value = date;

      function setSelectValueByTextOrValue(select, value) {
        if (!select || !value) return;
        select.value = value;
        if (select.value !== value) {
          const match = Array.from(select.options).find(
            opt => opt.textContent.trim().toLowerCase() === String(value).trim().toLowerCase()
          );
          if (match) select.value = match.value;
        }
      }

      setSelectValueByTextOrValue(form.querySelector('[name="meal_period"]'), meal);
      setSelectValueByTextOrValue(form.querySelector('[name="cantina"]'), cantina);
      setSelectValueByTextOrValue(form.querySelector('[name="menu_option"]'), menuOption);

      const dishFields = ['predjed', 'glavna_jed', 'priloga', 'solata', 'sladica'];
      dishFields.forEach(field => {
        const select = form.querySelector(`[name="${field}"]`);
        if (!select) return;

        const recipeId = menu[field];
        if (recipeId) {
          select.value = recipeId;
        } else if (menu[field + '_name']) {
          const match = Array.from(select.options).find(
            o => o.textContent.trim().toLowerCase() === menu[field + '_name'].trim().toLowerCase()
          );
          if (match) select.value = match.value;
        } else {
          select.value = '';
        }
      });

      if (typeof calculateMenuNutrition === 'function') {
        await calculateMenuNutrition();
      }
    }
  </script>

  <?php
  // Render warning modal component
  include __DIR__ . '/../components/modals/warning-modal.php';
  renderWarningModal();

  // Render success modal component
  include __DIR__ . '/../components/modals/success-modal.php';
  renderSuccessModal();

  // Render guidelines modal component
  include __DIR__ . '/../components/modals/guidelines-modal.php';
  renderGuidelinesModal();
  ?>

  <!-- Include Meal Modal JavaScript Module -->
  <script src="<?= MODALS_URL ?>warning-modal.js"></script>
  <script src="<?= MODALS_URL ?>success-modal.js"></script>
  <script src="<?= MODALS_URL ?>meal-modal.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/modals/meal-modal.js') ?>"></script>
  <script src="<?= MODALS_URL ?>guidelines-modal.js"></script>
  <script src="<?= SCRIPT_URL ?>ejedilnik-guidelines.js"></script>
  <script src="<?= SCRIPT_URL ?>daily-energy-validation.js"></script>
  <script src="<?= SCRIPT_URL ?>ejedilnik-copy.js"></script>
  <script src="<?= SCRIPT_URL ?>ejedilnik-delete.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/ejedilnik-delete.js') ?>"></script>
</body>

</html>
