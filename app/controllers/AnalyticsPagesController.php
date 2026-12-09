<?php

namespace App\Controllers;

use App\Helpers\Session;
use App\Helpers\ViewHelper;

class AnalyticsPagesController {
    private Session $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function statistics(): void {
        echo ViewHelper::render(__DIR__ . "/../views/pages/statistika-porabe.php");
    }

    public function predictabite(): void {
        echo ViewHelper::render(__DIR__ . "/../views/pages/predictabite.php");
    }
}
