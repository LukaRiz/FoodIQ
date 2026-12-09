<?php

namespace App\Controllers\Food;

use App\Models\Food\InsertModel;
use App\Models\HistoryModel;
use App\Helpers\ViewHelper;
use App\Helpers\Session;

class InsertController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function menu(): void {
        header("Location: " . BASE_URL . "kitchen", true, $_SERVER["REQUEST_METHOD"] === "POST" ? 307 : 302);
        exit();
    }

    public function kitchen(): void {
        if (!$this->session->hasOrganization()) {
            echo "No organization selected";
        } else {
            if ($this->isPostRequest()) {
                $this->handleKitchen();
            } else {
                $this->showKitchenForm();
            }
        }
    }

    private function isPostRequest(): bool {
        return $_SERVER["REQUEST_METHOD"] == "POST";
    }

    private function showKitchenForm(
        string $errorMessage = "",
        string $date = "",
        string $menuType = "",
        string $mealType = "",
        string $cantina = "",
        string $registered = "",
        string $scanned = "",
        string $cooked = "",
        string $unserved = ""
    ): void {
        echo ViewHelper::render(__DIR__ . "/../../views/pages/Food/kitchen.php", [
            "errorMessage" => $errorMessage,
            "fullName" => $this->session->get("fullName"),
            "menuOptions" => InsertModel::getMenuOptions(),
            "mealPeriods" => InsertModel::getMealPeriods(),
            "cantinas" => InsertModel::getCantinas($this->session->get("org")),
            "menus" => HistoryModel::getAllMenus($this->session->get("org")),
            "date" => $date,
            "menuType" => $menuType,
            "mealType" => $mealType,
            "cantina" => $cantina,
            "registered" => $registered,
            "scanned" => $scanned,
            "cooked" => $cooked,
            "unserved" => $unserved
        ]);
    }

    private function handleKitchen(): void {
        if (isset($_POST["get-data"]) && isset($_POST["new-menu-type"])
            && isset($_POST["new-meal-type"]) && isset($_POST["new-cantina"])) {
            $date = $_POST["date"];
            $menuType = (int) $_POST["new-menu-type"];
            $mealType = (int) $_POST["new-meal-type"];
            $cantina = (int) $_POST["new-cantina"];

            $data = InsertModel::getMenuData($cantina, $date, $menuType, $mealType);

            if (!$data) {
                $this->showKitchenForm("Meni s temi parametri ne obstaja");
                return;
            }

            $totalCooked = 0;
            $totalUnserved = 0;

            foreach (["Predjed", "Glavna Jed", "Priloga", "Solata", "Sladica"] as $course) {
                $totalCooked += ($data[$course]["cooked"] ?? 0);
                $totalUnserved += ($data[$course]["unserved"] ?? 0);
            }

            $this->showKitchenForm("", $data["menu_date"] ?? "", $data["menu_type"] ?? "", $data["meal_type"] ?? "",
                $cantina, $data["registered"] ?? "", $data["scanned"] ?? "", $totalCooked, $totalUnserved);
        } else {
            $data = $this->collectKitchenData();

            $errorMessage = $this->checkInputData($data);

            if ($errorMessage !== "") {
                $this->showKitchenForm($errorMessage, $data["date"], $data["menu-type"], $data["meal-type"], $data["cantina"],
                    $data["registered"], $data["scanned"], $data["cooked"], $data["unserved"]);
                return;
            }

            InsertModel::updateMenu($data);

            $successMessage = rawurlencode(
                "Poraba je bila uspešno shranjena! Porabo lahko vidite v zgodovini jedilnikov."
            );

            header("Location: " . BASE_URL . "kitchen?success=1&message={$successMessage}");
            exit();
        }
    }

    private function collectKitchenData(): array {
        return [
            "date" => $_POST["date"],
            "menu-type" => (int) $_POST["menu-type"],
            "meal-type" => (int) $_POST["meal-type"],
            "cantina" => (int) $_POST["cantina"],
            "registered" => (int) $_POST["registered"],
            "scanned" => (int) $_POST["scanned"],
            "cooked" => $_POST["cooked"],
            "unserved" => $_POST["unserved"]
        ];
    }

    private function checkInputData(array $data): string {
        if (($data["scanned"] ?? 0) > ($data["registered"] ?? 0)) {
            return "Napaka. Stevilo postrezenih otrok ne more biti vecje od prijavljenih";
        }

        foreach ($data as $key => $value) {
            if (!is_numeric($value)) {
                continue;
            }

            if ($value < 0) {
                return $key === "scanned"
                    ? "Napaka. Stevilo postrezenih otrok ne more biti negativno."
                    : "Napaka. Vrednost za $key ne more biti negativna.";
            }
        }

        return "";
    }
}
