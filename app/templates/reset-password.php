<?php

/** @var string $firstName */
/** @var string $resetUrl */
?>
<!doctype html>
<html lang="sl">

<head>
    <meta charset="utf-8">
    <title>Ponastavitev gesla</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #222;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            background: #2d7f2d;
            color: #fff !important;
            border-radius: 6px;
            text-decoration: none;
        }

        .card {
            max-width: 600px;
            margin: 0 auto;
            border: 1px solid #eee;
            border-radius: 10px;
            padding: 24px;
        }

        p {
            line-height: 1.5;
        }

        .muted {
            color: #666;
            font-size: .9rem;
        }
    </style>
</head>

<body>
    <div class="card">
        <p>Pozdravljen <?= htmlspecialchars($firstName) ?>,</p>
        <p>prejeli smo zahtevo za ponastavitev tvojega gesla. Za nadaljevanje klikni spodnji gumb.</p>
        <p style="text-align:center; margin:24px 0;">
            <a class="btn" href="<?= htmlspecialchars($resetUrl) ?>" target="_blank" rel="noopener">Ponastavi geslo</a>
        </p>
        <p>Če gumb ne deluje, odpri naslednjo povezavo v brskalniku:</p>
        <p><a href="<?= htmlspecialchars($resetUrl) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($resetUrl) ?></a></p>
        <p class="muted">Povezava poteče v 60 minutah. Če zahteve nisi sprožil ti, lahko to sporočilo varno ignoriraš.</p>
        <p>Lep pozdrav,<br>Ekipa FoodIQ</p>
    </div>
</body>

</html>
