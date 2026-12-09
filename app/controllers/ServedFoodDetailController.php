<?php

namespace App\Controllers;

use App\Helpers\ViewHelper;
use App\Helpers\Session;
use App\Models\ServedFoodDetailModel;

class ServedFoodDetailController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
        if (!$this->session->hasOrganization()) {
            echo "No organization selected";
        } else {
            $this->renderServedFoodDetailPage();
        }
    }

    private function renderServedFoodDetailPage(): void {
        $org = $this->session->get("org");

        // Pridobi različne vrste podatkov
        $monthlyData = ServedFoodDetailModel::getMonthlyServedData($org);
        $categoryData = ServedFoodDetailModel::getServedDataByCategory($org);
        $weeklyData = ServedFoodDetailModel::getWeeklyServedData($org);
        $yearlyData = ServedFoodDetailModel::getYearlyServedData($org);

        // Izračunaj osnovne statistike
        $totalServed = ServedFoodDetailModel::getTotalServed($org);
        $averageDaily = ServedFoodDetailModel::getAverageDaily($org);
        $bestMonth = ServedFoodDetailModel::getBestMonth($org);

        $data = [
            "fullName" => $this->session->get("fullName"),
            "monthlyData" => $monthlyData,
            "categoryData" => $categoryData,
            "weeklyData" => $weeklyData,
            "yearlyData" => $yearlyData,
            "totalServed" => $totalServed,
            "averageDaily" => $averageDaily,
            "bestMonth" => $bestMonth,
        ];

        echo ViewHelper::render(__DIR__ . "/../views/pages/served-food-detail.php", $data);
    }
}