<?php

namespace App\Models;

use App\Database\Repositories\FoodDB;
use \DateTime;

class AnalysisModel {
    public static function getStatistic(string $org): array {
        $rawStats = FoodDB::getFoodStatisticsByOrg($org)[0] ?? [];
        $servedTotal = $rawStats['total_served'] ?? 0;
        $wastedTotal = $rawStats['total_wasted'] ?? 0;
        $numDays = $rawStats['num_days'] ?? 0;
        $averageWasted = $numDays > 0 ? $wastedTotal / $numDays : 0;

        return [
            'servedTotal' => $servedTotal,
            'wastedTotal' => $wastedTotal,
            'averageWasted' => $averageWasted,
        ];
    }

    public static function getTotalUnservedByCategory(string $org): array {
        $rawData = FoodDB::getTotalUnservedByCategory($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $labels[] = $item["name"];
            $data[] = $item["total_unserved"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getUsedFoodByMonths(string $org): array {
        $rawData = FoodDB::getTotalUsedFoodByMonths($org);

        $months = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedMonth = date("M", strtotime($item["month"] . "-01"));
            $months[] = $formattedMonth;
            $data[] = $item["total_food_used"];
        }

        return [
            "months" => $months,
            "data" => $data,
        ];
    }
        // AnalysisModel.php

    public static function getServedData() {
        // Prilagodi po potrebi – spodnji primer je le orientacijski
        $query = "SELECT served_amount FROM meals ORDER BY meal_date ASC";
        $result = $this->db->query($query);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = (float)$row['served_amount'];
        }
        return $data;
    }

    public static function getWastedData() {
        $query = "SELECT wasted_amount FROM meals ORDER BY meal_date ASC";
        $result = $this->db->query($query);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = (float)$row['wasted_amount'];
        }
        return $data;
    }


    public static function getMonthlyFoodConsumptionData(): array { // Keep this for chart2
        $rawData = FoodDB::getMonthlyFoodConsumption();

        $months = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedMonth = date("M", strtotime($item["month"] . "-01"));
            $months[] = $formattedMonth;
            $data[] = $item["total_monthly_consumption"];
        }

        return [
            "labels" => $months,
            "data" => $data,
        ];
    }

    public static function getMonthlyServedFoodData(): array { // New function for chart1
        $rawData = FoodDB::getMonthlyServedFood();

        $months = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedMonth = date("M", strtotime($item["month"] . "-01"));
            $months[] = $formattedMonth;
            $data[] = $item["total_monthly_served"];
        }

        return [
            "labels" => $months,
            "data" => $data,
        ];
    }


    public static function getPreparedServedFoodLast14Days(): array {
        $rawData = FoodDB::getPreparedServedFoodLast14Days();

        $labels = [];
        $preparedData = [];
        $servedData = [];

        foreach ($rawData as $item) {
            $labels[] = date("j F", strtotime($item["date"])); // Format date as '11 April'
            $preparedData[] = $item["total_prepared"];
            $servedData[] = $item["total_served"];
        }

        // Ensure labels are sorted chronologically
        usort($labels, function($a, $b) {
            $dateA = DateTime::createFromFormat('j F', $a);
            $dateB = DateTime::createFromFormat('j F', $b);
            return $dateA <=> $dateB;
        });

        return [
            "labels" => $labels,
            "datasets" => [
                "prepared" => $preparedData,
                "served" => $servedData,
            ]
        ];
    }

    public static function getPreparedServedFoodLast14DaysForInlineCharts(): array {
        $rawData = FoodDB::getPreparedServedFoodLast14Days();
        $servedData = [];
        $wastedData = [];
        $averageWasteData = [];
        foreach ($rawData as $item) {
            $served = $item["total_served"];
            $wasted = $item["total_prepared"] - $served; // enako kot SUM(unserved)
            $averageWaste = $wasted; // dnevna zavržena hrana v Kg
            $servedData[] = $served;
            $wastedData[] = $wasted;
            $averageWasteData[] = $averageWaste;
        }
        return [
            "served" => $servedData,
            "wasted" => $wastedData,
            "averageWaste" => $averageWasteData,
        ];
    }

    public static function getFoodConsumptionStatistics(string $org): array {
        return FoodDB::getFoodConsumptionStatistics($org);
    }
}
