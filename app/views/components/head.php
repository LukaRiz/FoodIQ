<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?= IMAGES_URL ?>banana.svg" type="image/x-icon" />

    <!-- FoodIQ Design System - Load first for CSS variables -->
    <link rel="stylesheet" href="<?= CSS_URL ?>fonts.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>design-system.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>components/buttons.css">
    <!-- pobrisi -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <?php
    // Ne nalagamo style.css za auth strani ker majo zdj te svoj login.css
    $authPages = ['Prijava', 'Registracija', 'Pozabljeno geslo'];
    if (!in_array($pageTitle ?? '', $authPages)):
    ?>
    <link rel="stylesheet" href="<?= CSS_URL ?>style.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/style.css') ?>">
    <?php endif; ?>
    <title><?= htmlspecialchars($pageTitle ?? "Default Title") ?></title>
</head>
