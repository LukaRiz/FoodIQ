<?php

namespace App\Models\Food;

use App\Database\Repositories\ScaleDB;

class ScaleModel {
    public static function getWasteForLunch(string $date, ?int $cantinaId = null): ?array {
        return ScaleDB::getWasteForLunch($date, $cantinaId);
    }

    public static function getScaleStatusForDay(string $date, ?int $cantinaId = null): string {
        $event = ScaleDB::getLastScaleEventForDay($date, $cantinaId);

        return match ($event) {
            "finish" => "finished",
            "weight" => "weighing",
            "ready"  => "ready",
            default  => "idle",
        };
    }
}
