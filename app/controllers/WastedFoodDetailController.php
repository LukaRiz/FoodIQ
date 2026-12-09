<?php

namespace App\Controllers;

use App\Helpers\ViewHelper;
use App\Helpers\Session;
use App\Models\WastedFoodDetailModel;

class WastedFoodDetailController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
        if (!$this->session->hasOrganization()) {
            echo "No organization selected";
        } else {
            $this->renderWastedFoodDetailPage();
        }
    }

    private function renderWastedFoodDetailPage(): void {
        $org = $this->session->get("org");

        // Pridobi različne vrste podatkov za zavrženo hrano
        $monthlyData = WastedFoodDetailModel::getMonthlyWastedData($org);
        $categoryData = WastedFoodDetailModel::getWastedDataByCategory($org);
        $weeklyData = WastedFoodDetailModel::getWeeklyWastedData($org);
        $yearlyData = WastedFoodDetailModel::getYearlyWastedData($org);

        // Izračunaj osnovne statistike
        $totalWasted = WastedFoodDetailModel::getTotalWasted($org);
        $averageDaily = WastedFoodDetailModel::getAverageDaily($org);
        $worstMonth = WastedFoodDetailModel::getWorstMonth($org);

        $data = [
            "fullName" => $this->session->get("fullName"),
            "monthlyData" => $monthlyData,
            "categoryData" => $categoryData,
            "weeklyData" => $weeklyData,
            "yearlyData" => $yearlyData,
            "totalWasted" => $totalWasted,
            "averageDaily" => $averageDaily,
            "worstMonth" => $worstMonth,
        ];

        echo ViewHelper::render(__DIR__ . "/../views/pages/wasted-food-detail.php", $data);
    }
}