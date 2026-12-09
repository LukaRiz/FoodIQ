<?php
namespace App\Controllers\Food;

use App\Models\Food\ReceiptModel;
use App\Helpers\ViewHelper;
use App\Helpers\Session;

class ReceiptController {
    private $session;

    public function __construct() {
        $this->session = new Session();
        $this->session->checkSession();
    }

    public function index() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->handlePost();
        } else {
            $this->showForm();
        }
    }

    private function showForm($dishName = '', $dishType = '', $portions = '', $ingredients = []) {
        $dishTypes = ReceiptModel::getDishTypes();
        $processingTypes = ReceiptModel::getProcessingTypes();
        $popularRecipes = ReceiptModel::getPopularRecipes();
        $schools = ReceiptModel::getSchools(); // Dodano za deljenje receptov

        echo ViewHelper::render(__DIR__ . '/../../views/pages/Food/receipt.php', [
            'fullName' => $this->session->get('fullName'),
            'dishTypes' => $dishTypes,
            'processingTypes' => $processingTypes,
            'dishName' => $dishName,
            'dishType' => $dishType,
            'portions' => $portions,
            'ingredients' => $ingredients,
            'popularRecipes' => $popularRecipes,
            'schools' => $schools
        ]);
    }

    private function handlePost() {
        $data = [
            'dish-name' => trim($_POST['dish-name']),
            'dish-type' => (int)$_POST['dish-type'],
            'portions' => (int)$_POST['portions'],
            'ingredient-name' => $_POST['ingredient-name'] ?? [],
            'ingredient-quantity' => $_POST['ingredient-quantity'] ?? [],
            'ingredient-processing' => $_POST['ingredient-processing'] ?? []
        ];

        if (empty($data['dish-name']) || empty($data['portions']) || empty($data['ingredient-name'])) {
            $ingredients = [];
            for ($i = 0; $i < count($data['ingredient-name']); $i++) {
                $ingredients[] = [
                    'name' => $data['ingredient-name'][$i],
                    'quantity' => $data['ingredient-quantity'][$i],
                    'processing' => $data['ingredient-processing'][$i]
                ];
            }
            $this->showForm($data['dish-name'], $data['dish-type'], $data['portions'], $ingredients);
            return;
        }

        ReceiptModel::saveRecipe($data);
        header('Location: ' . BASE_URL . 'receipt');
        exit();
    }
}