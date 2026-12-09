<?php

$pageTitle = "Aktivacija računa";
include_once __DIR__ . "/../../components/head.php";
?>

<head>
    <link rel="stylesheet" href="<?= BASE_URL ?>login.css">
</head>
<body>

    <div class="app-container" style="display: flex;">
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

                <div id="activation-form" class="form-section">
                    <div class="login-header">
                        <h2>Aktivacija računa</h2>
                    </div>

                    <?php if (!empty($successMessage)) : ?>
                        <div class="alert" style="background-color: #e5f5e5; padding: 0.9rem 1rem; color: #0a5; border-radius: 5px; font-size: 0.95rem; margin-bottom: 1rem;">
                            <?= htmlspecialchars($successMessage) ?>
                        </div>
                        <div style="text-align: center; margin-top: 1.5rem;">
                            <a href="<?= BASE_URL ?>login" class="btn-primary-form" style="display: inline-block; text-decoration: none; padding: 0.75rem 2rem;">
                                Prijava
                            </a>
                        </div>
                    <?php elseif (!empty($errorMessage)) : ?>
                        <div class="alert" style="background-color: #ffe5e5; padding: 0.9rem 1rem; color: #a00; border-radius: 5px; font-size: 0.95rem; margin-bottom: 1rem;">
                            <?= htmlspecialchars($errorMessage) ?>
                        </div>
                        <div style="text-align: center; margin-top: 1.5rem;">
                            <a href="<?= BASE_URL ?>login" class="btn-primary-form" style="display: inline-block; text-decoration: none; padding: 0.75rem 2rem;">
                                Nazaj na prijavo
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <div class="image-panel" style="width: 50%;">
            <div class="image-overlay-content" style="opacity: 1; transform: scale(0.5);">
                <img src="<?= IMAGES_URL ?>foodiq.png" alt="Logotip" class="logo-image" style="opacity: 1; transform: scale(0.5) translateY(0);">
            </div>
        </div>
    </div>
</body>

</html>
