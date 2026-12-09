<?php

namespace App\Controllers;

use App\Models\CantinasModel;
use App\Helpers\ViewHelper;
use App\Helpers\Session;

class CantinasController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index(): void {
        if ($this->session->hasOrganization()) {
            if ($this->isPostRequest()) {
                $this->handleCantina();
            } else {
                $this->showCantinas();
            }
        } else {
            echo "No organization selected";
        }
    }

    private function showCantinas(
        string $errorMessage = "",
        string $name = "",
    ): void {
        echo ViewHelper::render(
            __DIR__ . "/../views/pages/cantinas.php",
            [
                "cantinas" => CantinasModel::getAllCantinas($this->session->get("org")),
                "errorMessage" => $errorMessage,
                "name" => $name,
            ]
        );
    }

    private function handleCantina(): void {
    $errorMessage = "";

    // NEW: Handle deletion
    if (isset($_POST["delete_id"])) {
        $id = (int) $_POST["delete_id"];
        CantinasModel::deleteCantina($id, $this->session->get("org"));
        header("Location: " . BASE_URL . "cantinas");
        exit();
    }

    // Otherwise, handle create/update
    $name = trim($_POST["name"] ?? "");
    $id = $_POST["id"] ?? null;

    if (empty($name) || strlen($name) < 2) {
        $errorMessage = "Ime mora biti dolgo vsaj 2 znaka.";
        $this->showCantinas($errorMessage, $name);
        return;
    }

    if ($id) {
        CantinasModel::updateCantina((int)$id, $name, $this->session->get("org"));
    } else {
        $data = ["name" => $name];
        CantinasModel::insertCantina($data, $this->session->get("org"));
    }

    header("Location: " . BASE_URL . "cantinas");
    exit();
}

    public function delete($id): void {
    if (!$id || !is_numeric($id)) {
        http_response_code(400);
        echo "Neveljaven ID delilnice.";
        return;
    }

    CantinasModel::deleteCantina((int)$id, $this->session->get("org"));

    header("Location: " . BASE_URL . "cantinas");
    exit();
}


    private function isPostRequest(): bool {
        return $_SERVER["REQUEST_METHOD"] == "POST";
    }
}
