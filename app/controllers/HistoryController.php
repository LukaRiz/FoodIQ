<?php

namespace App\Controllers;

use App\Models\HistoryModel;
use App\Models\EjedilnikModel;
use App\Models\ErecipesModel;
use App\Helpers\ViewHelper;
use App\Helpers\Session;

class HistoryController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
        if ($this->session->hasOrganization()) {
            $this->renderHistoryPage();
        } else {
            echo "No organization selected";
        }
    }

    public function menu(): void {
        echo ViewHelper::render(__DIR__ . "/../views/pages/menu-history.php");
    }

    public function delete(string $extraPath = ""): void {
        $menuId = (int) substr($extraPath, 1);
        $orgId = $this->session->get("org");

        $deleted = HistoryModel::removeFood($menuId, $orgId);

        if ($deleted) {
            header("Location: " . BASE_URL . "history");
            exit();
        } else {
            echo "<!DOCTYPE html>
            <html lang='sl'>
            <head>
                <meta charset='UTF-8'>
                <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                <meta http-equiv='refresh' content='3;url=" . BASE_URL . "history'>
                <title>Error</title>
            </head>
            <body>
                <div style='text-align:center; margin-top:50px;'>
                    <h1 style='color:red;'>Error: Failed to delete the menu.</h1>
                    <p>You will be redirected to the history page in 3 seconds.</p>
                    <p>If you are not redirected, <a href='" . BASE_URL . "history'>click here</a>.</p>
                </div>
            </body>
            </html>";
            exit();
        }
    }

    private function renderHistoryPage(): void {
        $viewType = $_GET['view'] ?? 'list';
        $activeTab = $_GET['tab'] ?? 'seznam';
        $userId = (int)$this->session->get("user");

        $menus = HistoryModel::getAllMenus($this->session->get("org"));
        $savedRecipes = ErecipesModel::getLatestRecipes(1000);

        foreach ($savedRecipes as &$recipe) {
            $recipe['allergens'] = ErecipesModel::getAllergensForRecipe((int)$recipe['id']);
        }
        unset($recipe);

        $viewData = [
            "menus" => $menus,
            "activeTab" => $activeTab,
            "viewType" => $viewType,
            "formData" => EjedilnikModel::getFormData($userId),
            "savedRecipes" => $savedRecipes,
        ];

        if ($viewType === 'calendar' || $activeTab === 'koledar') {
            // Get calendar specific parameters
            $calendarViewType = $_GET['calendar_view'] ?? 'week';
            $date = $_GET['date'] ?? date('Y-m-d');

            if ($calendarViewType === 'month') {
                $calendarData = $this->getMonthCalendarData($date);
                $viewTitle = $this->getMonthTitle($date);
            } else {
                $calendarData = $this->getWeekCalendarData($date);
                $viewTitle = "Tekoči teden";
            }

            // Process menus for calendar display
            $calendarMenus = $this->processMenusForCalendar($menus, $calendarData, $calendarViewType);

            $viewData = array_merge($viewData, [
                "calendarData" => $calendarData,
                "calendarMenus" => $calendarMenus,
                "calendarViewType" => $calendarViewType,
                "viewTitle" => $viewTitle,
                "currentDate" => $date
            ]);
        }

        echo ViewHelper::render(__DIR__ . "/../views/pages/history.php", $viewData);
    }

    private function processMenusForCalendar(array $menus, array $calendarData, string $viewType): array {
        $calendarMenus = [];

        // Create a flat list of dates from calendar data
        $dates = [];
        if ($viewType === 'month') {
            foreach ($calendarData as $week) {
                foreach ($week as $day) {
                    $dates[] = $day['date'];
                }
            }
        } else {
            foreach ($calendarData as $day) {
                $dates[] = $day['date'];
            }
        }

        // Group menus by date and categorize them
        foreach ($menus as $menu) {
            $menuDate = explode(" ", $menu["created_at"])[0]; // Get date part only

            if (in_array($menuDate, $dates)) {
                if (!isset($calendarMenus[$menuDate])) {
                    $calendarMenus[$menuDate] = [
                        'topli' => [],
                        'mesni' => []
                    ];
                }

                // Categorize menu based on type - for now simple categorization
                $menuType = strtolower($menu['type']);
                if (strpos($menuType, 'mes') !== false || strpos($menuType, 'meat') !== false) {
                    $calendarMenus[$menuDate]['mesni'][] = $menu;
                } else {
                    $calendarMenus[$menuDate]['topli'][] = $menu;
                }
            }
        }

        return $calendarMenus;
    }

    private function getWeekCalendarData(string $date): array {
        $currentWeek = [];
        $timestamp = strtotime($date);
        $monday = strtotime('monday this week', $timestamp);

        for ($i = 0; $i < 5; $i++) { // Monday to Friday
            $day = strtotime("+$i day", $monday);
            $currentWeek[] = [
                'date' => date('Y-m-d', $day),
                'day_name' => $this->getSlovenianDayName(date('N', $day)),
                'day_short' => $this->getSlovenianDayShort(date('N', $day)),
                'day_number' => date('j', $day),
                'month' => $this->getSlovenianMonth(date('n', $day)),
                'is_today' => date('Y-m-d', $day) === date('Y-m-d')
            ];
        }

        return $currentWeek;
    }

    private function getMonthCalendarData(string $date): array {
        $timestamp = strtotime($date);
        $year = date('Y', $timestamp);
        $month = date('n', $timestamp);

        // Get first Monday of the month view (might be from previous month)
        $firstDay = strtotime("$year-$month-01");
        $firstMonday = strtotime('monday this week', $firstDay);

        // If first day of month is Monday, start from that Monday
        if (date('N', $firstDay) == 1) {
            $firstMonday = $firstDay;
        }

        $monthData = [];

        // Generate 4 weeks × 5 days = 20 days
        for ($week = 0; $week < 4; $week++) {
            $weekData = [];
            for ($day = 0; $day < 5; $day++) {
                $currentDay = strtotime("+".($week * 7 + $day)." day", $firstMonday);
                $dayMonth = date('n', $currentDay);

                $weekData[] = [
                    'date' => date('Y-m-d', $currentDay),
                    'day_name' => $this->getSlovenianDayName(date('N', $currentDay)),
                    'day_short' => $this->getSlovenianDayShort(date('N', $currentDay)),
                    'day_number' => date('j', $currentDay),
                    'month' => $this->getSlovenianMonth($dayMonth),
                    'is_today' => date('Y-m-d', $currentDay) === date('Y-m-d'),
                    'is_current_month' => $dayMonth == $month,
                    'is_other_month' => $dayMonth != $month
                ];
            }
            $monthData[] = $weekData;
        }

        return $monthData;
    }

    private function getMonthTitle(string $date): string {
        $timestamp = strtotime($date);
        $month = $this->getSlovenianMonth(date('n', $timestamp));
        $year = date('Y', $timestamp);
        return ucfirst($month) . " " . $year;
    }

    private function getSlovenianDayName($dayNumber): string {
        $days = [
            1 => 'Ponedeljek',
            2 => 'Torek',
            3 => 'Sreda',
            4 => 'Četrtek',
            5 => 'Petek'
        ];
        return $days[$dayNumber] ?? '';
    }

    private function getSlovenianDayShort($dayNumber): string {
        $days = [
            1 => 'PON',
            2 => 'TOR',
            3 => 'SRE',
            4 => 'ČET',
            5 => 'PET'
        ];
        return $days[$dayNumber] ?? '';
    }

    private function getSlovenianMonth($monthNumber): string {
        $months = [
            1 => 'januar', 2 => 'februar', 3 => 'marec', 4 => 'april',
            5 => 'maj', 6 => 'junij', 7 => 'julij', 8 => 'avgust',
            9 => 'september', 10 => 'oktober', 11 => 'november', 12 => 'december'
        ];
        return $months[$monthNumber] ?? '';
    }
}
