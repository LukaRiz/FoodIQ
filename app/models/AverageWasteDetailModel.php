<?php

namespace App\Models;

use App\Database\Repositories\FoodDB;

class AverageWasteDetailModel {

    public static function getMonthlyAverageWasteData(string $org): array {
        $rawData = FoodDB::getMonthlyAverageWasteByOrg($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedMonth = date("M Y", strtotime($item["month"] . "-01"));
            $labels[] = $formattedMonth;
            $data[] = (float) $item["average_waste"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getAverageWasteByCategory(string $org): array {
        $rawData = FoodDB::getAverageWasteByCategory($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $labels[] = $item["name"];
            $data[] = (float) $item["average_waste"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getWeeklyAverageWasteData(string $org): array {
        $rawData = FoodDB::getAverageWasteLastWeek($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedDate = date("D, j M", strtotime($item["date"]));
            $labels[] = $formattedDate;
            $data[] = (float) $item["average_waste"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getYearlyAverageWasteData(string $org): array {
        $rawData = FoodDB::getAverageWasteByYear($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $labels[] = $item["year"];
            $data[] = (float) $item["average_waste"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getWasteTrendData(string $org): array {
        $rawData = FoodDB::getWasteTrendLast30Days($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedDate = date("j M", strtotime($item["date"]));
            $labels[] = $formattedDate;
            $data[] = (float) $item["daily_average"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getEfficiencyData(string $org): array {
        $rawData = FoodDB::getEfficiencyByMonth($org);

        $labels = [];
        $data = [];

        foreach ($rawData as $item) {
            $formattedMonth = date("M Y", strtotime($item["month"] . "-01"));
            $labels[] = $formattedMonth;
            $data[] = (float) $item["efficiency_percentage"];
        }

        return [
            "labels" => $labels,
            "data" => $data,
        ];
    }

    public static function getOverallAverage(string $org): float {
        $result = FoodDB::getOverallAverageWaste($org);
        return (float) ($result[0]['overall_average'] ?? 0);
    }

    public static function getBestDay(string $org): string {
        $result = FoodDB::getBestWasteDay($org);
        if (!empty($result)) {
            return date("j F Y", strtotime($result[0]['date']));
        }
        return "N/A";
    }

    public static function getWorstDay(string $org): string {
        $result = FoodDB::getWorstWasteDay($org);
        if (!empty($result)) {
            return date("j F Y", strtotime($result[0]['date']));
        }
        return "N/A";
    }

    public static function getImprovementTrend(string $org): string {
        $result = FoodDB::getImprovementTrend($org);
        if (!empty($result) && isset($result[0]['trend_percentage']) && $result[0]['trend_percentage'] !== null) {
            $trend = (float) $result[0]['trend_percentage'];
            if ($trend > 0) {
                return "+" . number_format($trend, 1) . "%";
            } else {
                return number_format($trend, 1) . "%";
            }
        }
        return "N/A";
    }

    public static function getWastePercentage(string $org): float {
        $result = FoodDB::getWastePercentage($org);
        return (float) ($result[0]['waste_percentage'] ?? 0);
    }
}