<?php

namespace App\Models;

use App\Database\Repositories\FoodDB;

class DashboardModel {
    public static function getMiniChartData(string $orgId): array {
        $rawData = FoodDB::getPreparedServedFoodLast14Days($orgId);

        $servedData = [];
        $wastedData = [];
        $averageWasteData = [];

        foreach ($rawData as $row) {
            $served = (float)$row["total_served"];
            $prepared = (float)$row["total_prepared"];
            $wasted = $prepared - $served;
            $averageWaste = $wasted;

            $servedData[] = $served;
            $wastedData[] = $wasted;
            $averageWasteData[] = $averageWaste;
        }

        return [
            'served' => $servedData,
            'wasted' => $wastedData,
            'averageWaste' => $averageWasteData,
        ];
    }
}
