<?php

namespace App\Controllers\Scale;

use App\Helpers\ViewHelper;
use App\Helpers\Session;
use App\Models\Food\ScaleModel;
use App\Database\Repositories\EjedilnikDB;
use App\Database\Repositories\CantinasDB;
use DateTime;

class ScaleController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
        $currentDate = isset($_GET['date'])
            ? new DateTime($_GET['date'])
            : new DateTime();

        $currentDate->setTime(0, 0, 0);

        $orgId = $this->session->get("org");

        $waste = ScaleModel::getWasteForLunch($currentDate->format("Y-m-d"));

        $menus = [];
        $menusByCantina = [];

        if ($orgId) {
            $params = [
                "from" => $currentDate->format("Y-m-d"),
                "to"   => $currentDate->format("Y-m-d"),
                "oid"  => $orgId
            ];
            $menus = EjedilnikDB::getMenusForRange($params);

            $lunchMenus = [];
            foreach ($menus as $menu) {
                if (strtolower($menu["meal"]) === "kosilo") {
                    $lunchMenus[] = $menu;
                }
            }

            $cantinas = CantinasDB::getAllCantinas($orgId);
            $cantinaMap = [];
            foreach ($cantinas as $cantina) {
                $cantinaMap[$cantina["id"]] = $cantina["name"];
            }

            foreach ($lunchMenus as $menu) {
                $cantinaId = $menu["cantina"] ?? null;
                $cantinaName = $cantinaMap[$cantinaId] ?? "Neznana delilnica";

                if (!isset($menusByCantina[$cantinaId])) {
                    $menusByCantina[$cantinaId] = [
                        "cantina_id" => $cantinaId,
                        "cantina_name" => $cantinaName,
                        "menus" => []
                    ];
                }
                $menusByCantina[$cantinaId]["menus"][] = $menu;
            }
        }

        $status = ScaleModel::getScaleStatusForDay(($currentDate->format("Y-m-d")));

        echo ViewHelper::render(__DIR__ . "/../../views/pages/scale/scale.php", [
            "current_date" => $currentDate,
            "waste" => $waste,
            "menus_by_cantina" => $menusByCantina,
            "status" => $status
        ]);
    }
}
