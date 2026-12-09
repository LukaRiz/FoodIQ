<?php

namespace App\Controllers;

use App\Helpers\ViewHelper;
use App\Helpers\Session;
use App\Models\UsersModel;
use App\Models\CantinasModel;
use App\Models\AnalysisModel;
use App\Models\DashboardModel;

class DashboardController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
    $orgId = $this->session->get("org");

    if (!$orgId) {
        echo '<div style="padding: 1rem; background-color:rgb(47, 49, 45); border: 1px rgb(46, 48, 49); margin: 2rem; border-radius: 0.5rem;">
                <p style="color:rgb(255, 255, 255); font-weight: 500; margin: 0 0 0.5rem 0;">
                    Ni dodeljene organizacije. 
                    <a href="' . BASE_URL . 'logout" style="color:rgb(255, 139, 139); text-decoration: underline;">Odjava</a>
                </p>
                <p style="color:rgb(255, 255, 255); font-size: 0.9rem; margin: 0;">
                    Potrebujete pomoč? Obrnite se na 
                    <a href="..." target="_blank" style="color:rgb(250, 220, 129); text-decoration: underline;">podporo</a>.
                </p>
              </div>';
        return;
    }

    $rawRoles = UsersModel::getRoles();
    $roles = [];
    foreach ($rawRoles as $role) {
        $roles[$role['id']] = $role;
    }

    $data = [
        "fullName" => $this->session->get("fullName"),
        "organization" => UsersModel::getOrganizationById($orgId),
        "cantinas" => CantinasModel::getAllCantinas($orgId),
        "unservedFoodByCategory" => AnalysisModel::getTotalUnservedByCategory($orgId),
        "users" => UsersModel::getUsersByOrganization($orgId),
        "roles" => $roles
    ];

    // Summary stats
    $stats = AnalysisModel::getStatistic($orgId);
    $data["servedTotal"] = $stats["servedTotal"] ?? 0;
    $data["wastedTotal"] = $stats["wastedTotal"] ?? 0;
    $data["averageWasted"] = $stats["averageWasted"] ?? 0;

    // Mini charts
    $miniChartData = DashboardModel::getMiniChartData($orgId);
    $data["inlineServed"] = $miniChartData["served"];
    $data["inlineWasted"] = $miniChartData["wasted"];
    $data["inlineAverage"] = $miniChartData["averageWaste"];

    echo ViewHelper::render(__DIR__ . "/../views/pages/dashboard.php", $data);
}
}
