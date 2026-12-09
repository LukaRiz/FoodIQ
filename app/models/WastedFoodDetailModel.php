<?php

namespace App\Models;

use App\Database\Repositories\FoodDB;

class WastedFoodDetailModel {

    public static function getMonthlyWastedData(string $org): array {
        $rawData = FoodDB::getMonthlyWastedFoodByOrg($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedMonth = date("M Y", strtotime($item["month"] . "-01"));
            $labels[] = $formattedMonth;
            $data[] = (float) $item["total_wasted"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getWastedDataByCategory(string $org): array {
        $rawData = FoodDB::getWastedFoodByCategory($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $labels[] = $item["name"];
            $data[] = (float) $item["total_wasted"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getWeeklyWastedData(string $org): array {
        $rawData = FoodDB::getWastedFoodLastWeek($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedDate = date("D, j M", strtotime($item["date"]));
            $labels[] = $formattedDate;
            $data[] = (float) $item["total_wasted"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getYearlyWastedData(string $org): array {
        $rawData = FoodDB::getWastedFoodByYear($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $labels[] = $item["year"];
            $data[] = (float) $item["total_wasted"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getTotalWasted(string $org): float {
        $result = FoodDB::getTotalWastedByOrg($org);
        return (float) ($result[0]['total_wasted'] ?? 0);
    }

    public static function getAverageDaily(string $org): float {
        $result = FoodDB::getAverageDailyWasted($org);
        return (float) ($result[0]['average_daily'] ?? 0);
    }

    public static function getWorstMonth(string $org): string {
        $result = FoodDB::getWorstMonthWasted($org);
        if (!empty($result)) {
            return date("F Y", strtotime($result[0]['month'] . "-01"));
        }
        return "N/A";
    }
}