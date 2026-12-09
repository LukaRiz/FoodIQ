<?php

namespace App\Controllers;

use App\Helpers\ViewHelper;
use App\Helpers\Session;
use App\Models\AnalysisModel;

class AnalysisController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
        if (!$this->session->hasOrganization()) {
            echo "No organization selected";
        } else {
            $this->renderAnalysisPage();
        }
    }

    private function renderAnalysisPage(): void {
        $org = $this->session->get("org");

        $inlineChartData = AnalysisModel::getPreparedServedFoodLast14DaysForInlineCharts();
        $foodStatistics = AnalysisModel::getStatistic($org);

        $data = [
            "fullName" => $this->session->get("fullName"),
            "servedTotal" => $foodStatistics['servedTotal'], // Extract specific values
            "wastedTotal" => $foodStatistics['wastedTotal'],
            "averageWasted" => $foodStatistics['averageWasted'],
            "unservedFoodByCategory" => AnalysisModel::getTotalUnservedByCategory($org),
            "usedFoodByMonths" => AnalysisModel::getUsedFoodByMonths($org),
            "monthlyConsumptionData" => AnalysisModel::getMonthlyFoodConsumptionData(),
            "monthlyServedFoodData" => AnalysisModel::getMonthlyServedFoodData(),
            "preparedServedFoodData" => AnalysisModel::getPreparedServedFoodLast14Days(),
            "inlineChartServedData" => $inlineChartData["served"],
            "inlineChartWastedData" => $inlineChartData["wasted"],
            "inlineChartAverageData" => $inlineChartData["averageWaste"],
            "foodConsumptionStats" => AnalysisModel::getFoodConsumptionStatistics($org),
        ];

        echo ViewHelper::render(__DIR__ . "/../views/pages/analysis.php", $data);
    }
        // AnalysisController.php

    public function showTrends() {
        // Pridobi podatke iz modela
        $servedData = AnalysisModel::getServedData();
        $wastedData = AnalysisModel::getWastedData();

        // Izračunaj dnevno povprečje (npr. deliš vsak ostanek s 7)
        $averageData = array_map(function($val) {
            return $val / 7;
        }, $wastedData);

        // Predaj podatke v view
        include 'views/analysis.php';
    }

}