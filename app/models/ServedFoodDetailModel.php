<?php

namespace App\Models;

use App\Database\Repositories\FoodDB;

class ServedFoodDetailModel {

    public static function getMonthlyServedData(string $org): array {
        $rawData = FoodDB::getMonthlyServedFoodByOrg($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedMonth = date("M Y", strtotime($item["month"] . "-01"));
            $labels[] = $formattedMonth;
            $data[] = (float) $item["total_served"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getServedDataByCategory(string $org): array {
        $rawData = FoodDB::getServedFoodByCategory($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $labels[] = $item["name"];
            $data[] = (float) $item["total_served"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getWeeklyServedData(string $org): array {
        $rawData = FoodDB::getServedFoodLastWeek($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedDate = date("D, j M", strtotime($item["date"]));
            $labels[] = $formattedDate;
            $data[] = (float) $item["total_served"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getYearlyServedData(string $org): array {
        $rawData = FoodDB::getServedFoodByYear($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $labels[] = $item["year"];
            $data[] = (float) $item["total_served"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getTotalServed(string $org): float {
        $result = FoodDB::getTotalServedByOrg($org);
        return (float) ($result[0]['total_served'] ?? 0);
    }

    public static function getAverageDaily(string $org): float {
        $result = FoodDB::getAverageDailyServed($org);
        return (float) ($result[0]['average_daily'] ?? 0);
    }

    public static function getBestMonth(string $org): string {
        $result = FoodDB::getBestMonthServed($org);
        if (!empty($result)) {
            return date("F Y", strtotime($result[0]['month'] . "-01"));
        }
        return "N/A";
    }
}