<?php

namespace App\Controllers;

use App\Helpers\ViewHelper;

class HomeController {
    public function index(): void {
        // Po novem naj bo base kar direkt login, ker sem dal neko novo animacijo, pač 
        //dvakrat bi rabu kliknt na login gumb da se dejansk odpre obrazc. Ce ma kdo bols idejo naj poprav.
        header("Location: " . BASE_URL . "login");
        exit();
    }
}
