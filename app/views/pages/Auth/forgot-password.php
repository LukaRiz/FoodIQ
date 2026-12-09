<?php

$pageTitle = "Pozabljeno geslo";
include_once __DIR__ . "/../../components/head.php";
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pozabljeno geslo - FoodIQ</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>login.css">
</head>
<body>

    <!-- Glavni kontejner za pozabljeno geslo -->
    <div class="app-container" style="display: flex;">
        <!-- Panel za obrazec -->
        <div class="form-panel" style="width: 50%; opacity: 1;">
            <div class="form-content-wrapper">
                <div class="form-header">
                    <img src="<?= IMAGES_URL ?>forcap.png" alt="Logotip" class="logo-form">
                    <button id="back-btn" title="Nazaj" onclick="window.location.href='<?= BASE_URL ?>login'">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 12H5"/>
                            <path d="m12 19-7-7 7-7"/>
                        </svg>
                        Nazaj
                    </button>
                </div>

                <!-- FORGOT PASSWORD FORM -->
                <div id="forgot-password-form" class="form-section">
                    <div class="login-header">
                        <h2>Pozabljeno geslo</h2>
                        <p>Vpišite vaš e-poštni naslov in poslali vam bomo navodila za ponastavitev gesla.</p>
                    </div>

                    <?php if (!empty($flash)) : ?>
                        <div class="success-box" style="background-color: #e9fbe9; color: #2d7f2d; border: 1px solid #a7d9a7; padding: 1rem; border-radius: 5px; font-size: 1rem; margin-bottom: 1.5rem; text-align: center;">
                            <?= htmlspecialchars($flash) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" novalidate>
                        <div class="input-group">
                            <label for="forgot-email">E-pošta</label>
                            <input type="email" name="email" id="forgot-email" placeholder="vnesite@vas.email" required>
                        </div>
                        <button type="submit" class="btn-primary-form">Pošlji navodila</button>
                    </form>

                    <div class="signup-link">
                        <p>Ste se spomnili gesla? <a href="<?= BASE_URL ?>login" id="back-to-login-from-forgot">Prijavite se</a></p>
                    </div>
                </div>

            </div>
        </div>

        <!-- Panel za sliko -->
        <div class="image-panel" style="width: 50%;">
            <div class="image-overlay-content" style="opacity: 1; transform: scale(0.5);">
                <img src="<?= IMAGES_URL ?>foodiq.png" alt="Logotip" class="logo-image" style="opacity: 1; transform: scale(0.5) translateY(0);">
            </div>
        </div>
    </div>

</body>

</html>
