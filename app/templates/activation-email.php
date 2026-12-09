<?php

/** @var string $firstName */
/** @var string $activationCode */
/** @var string $activationUrl */
?>
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivacija računa</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .container {
            background-color: #f9f9f9;
            padding: 30px;
            border-radius: 10px;
            border: 1px solid #ddd;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .activation-code {
            background-color: #fff;
            border: 2px dashed #4CAF50;
            padding: 20px;
            text-align: center;
            font-size: 32px;
            font-weight: bold;
            letter-spacing: 5px;
            color: #4CAF50;
            margin: 30px 0;
            border-radius: 5px;
        }
        .button {
            display: inline-block;
            background-color: #4CAF50;
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
        }
        .footer {
            margin-top: 30px;
            font-size: 12px;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Dobrodošli v FoodIQ!</h1>
        </div>

        <p>Pozdravljen <?= htmlspecialchars($firstName) ?>,</p>

        <p>Hvala za registracijo! Za aktivacijo računa potrebujete aktivacijsko kodo.</p>

        <div class="activation-code">
            <?= htmlspecialchars($activationCode) ?>
        </div>

        <p>Vnesite to kodo na strani za aktivacijo ali kliknite na spodnjo povezavo:</p>

        <p style="text-align: center;">
            <a href="<?= htmlspecialchars($activationUrl) ?>" class="button">
                Aktiviraj račun
            </a>
        </p>

        <p>Če nisi zahteval registracije, to sporočilo ignoriraj.</p>

        <div class="footer">
            <p>Lep pozdrav,<br>Ekipa FoodIQ</p>
        </div>
    </div>
</body>
</html>

