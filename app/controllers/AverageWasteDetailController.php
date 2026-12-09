<?php

namespace App\Controllers;

use App\Helpers\ViewHelper;
use App\Helpers\Session;
use App\Models\AverageWasteDetailModel;

class AverageWasteDetailController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
        if (!$this->session->hasOrganization()) {
            echo "No organization selected";
        } else {
            $this->renderAverageWasteDetailPage();
        }
    }

    private function renderAverageWasteDetailPage(): void {
        $org = $this->session->get("org");

        // Pridobi različne vrste podatkov za povprečje ostankov
        $monthlyData = AverageWasteDetailModel::getMonthlyAverageWasteData($org);
        $categoryData = AverageWasteDetailModel::getAverageWasteByCategory($org);
        $weeklyData = AverageWasteDetailModel::getWeeklyAverageWasteData($org);
        $yearlyData = AverageWasteDetailModel::getYearlyAverageWasteData($org);
        $trendData = AverageWasteDetailModel::getWasteTrendData($org);
        $efficiencyData = AverageWasteDetailModel::getEfficiencyData($org);

        // Izračunaj osnovne statistike
        $overallAverage = AverageWasteDetailModel::getOverallAverage($org);
        $bestDay = AverageWasteDetailModel::getBestDay($org);
        $worstDay = AverageWasteDetailModel::getWorstDay($org);
        $improvementTrend = AverageWasteDetailModel::getImprovementTrend($org);
        $wastePercentage = AverageWasteDetailModel::getWastePercentage($org);

        $data = [
            "fullName" => $this->session->get("fullName"),
            "monthlyData" => $monthlyData,
            "categoryData" => $categoryData,
            "weeklyData" => $weeklyData,
            "yearlyData" => $yearlyData,
            "trendData" => $trendData,
            "efficiencyData" => $efficiencyData,
            "overallAverage" => $overallAverage,
            "bestDay" => $bestDay,
            "worstDay" => $worstDay,
            "improvementTrend" => $improvementTrend,
            "wastePercentage" => $wastePercentage,
        ];

        echo ViewHelper::render(__DIR__ . "/../views/pages/average-waste-detail.php", $data);
    }
}