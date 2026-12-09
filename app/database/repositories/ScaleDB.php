<?php

namespace App\Database\Repositories;

use App\Models\Abstracts\AbstractDB;
use Exception;

class ScaleDB extends AbstractDB {
    public static function getWasteForLunch(string $date, ?int $cantinaId = null): ?array {
        $sql = "SELECT SUM(mr.unserved_portions) AS total_waste_portions
                FROM menu m JOIN menu_recipe mr ON m.id = mr.menu_id
                WHERE m.menu_date = :date AND m.meal_period_id = 2
                AND m.cantina_id = COALESCE(:cid, m.cantina_id)
                GROUP BY m.menu_date";

        try {
            $rows = parent::query($sql, [ "date" => $date, "cid" => $cantinaId ]);
            return $rows[0] ?? null;
        } catch (Exception $e) {
            error_log("Error in getWasteForLunch. " . $e->getMessage());
            return null;
        }
    }

    public static function getLastScaleEventForDay(string $date, ?int $cantinaId = null): ?string {
        $startTs = (new \DateTime($date . ' 00:00:00'))->getTimestamp();
        $endTs   = (new \DateTime($date . ' 23:59:59'))->getTimestamp();

        $sql = "SELECT se.event_type
            FROM scale_event se
            JOIN device d ON se.device_id = d.id
            WHERE se.ts BETWEEN :startTs AND :endTs";

        $params = [ "startTs" => $startTs, "endTs"   => $endTs ];

        if ($cantinaId !== null) {
            $sql .= " AND d.cantina_id = :cid";
            $params["cid"] = $cantinaId;
        }

        $sql .= " ORDER BY se.ts DESC LIMIT 1";

        try {
            $rows = parent::query($sql, $params);
            return $rows[0]["event_type"] ?? null;
        } catch (\Exception $e) {
            error_log("Error in getLastScaleEventForDay: " . $e->getMessage());
            return null;
        }
    }
}
