<?php

namespace App\Models\Food;

class ReceiptModel {
    public static function getDishTypes() {
        return [
            ['id' => 1, 'name' => 'Glavna jed'],
            ['id' => 2, 'name' => 'Priloga'],
            ['id' => 3, 'name' => 'Predjed']
        ];
    }

    public static function getPopularRecipes() {
        return [
            ['id' => 1, 'name' => 'Pica', 'popularity' => 90, 'usage' => 150],
            ['id' => 2, 'name' => 'Lazanja', 'popularity' => 85, 'usage' => 120],
            ['id' => 3, 'name' => 'Rižota', 'popularity' => 80, 'usage' => 100]
        ];
    }

    public static function getSchools() {
        return [
            ['id' => 1, 'name' => 'OŠ Ljubljana'],
            ['id' => 2, 'name' => 'OŠ Maribor'],
            ['id' => 3, 'name' => 'OŠ Celje']
        ];
    }
}