<?php

namespace App\Controllers;

use App\Helpers\Session;
use App\Helpers\ViewHelper;
use DateTime;

class SpajzaController {
    private Session $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
        $currentDate = isset($_GET['date'])
            ? new DateTime($_GET['date'])
            : new DateTime();

        $currentDate->setTime(0, 0, 0);

        echo ViewHelper::render(__DIR__ . "/../views/pages/spajza.php", [
            "current_date" => $currentDate,
        ]);
    }

    public function printOrderPlan(): void {
        echo ViewHelper::render(__DIR__ . "/../views/pages/spajza-print.php");
    }
}
