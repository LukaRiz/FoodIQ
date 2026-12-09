<?php

$pageTitle = "Registracija";
include_once __DIR__ . "/../../components/head.php";
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registracija - FoodIQ</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>login.css">
</head>
<body>

    <!-- Glavni kontejner za registracijo -->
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

                <!-- REGISTRATION FORM -->
                <div id="registration-form" class="form-section">
                    <div class="login-header">
                        <h2>Registracija uporabnika</h2>
                        <p>Izpolnite vsa polja za registracijo v sistem.</p>
                    </div>

                    <?php if (!empty($errorMessage)) : ?>
                        <div class="alert" style="background-color: #ffe5e5; padding: 0.9rem 1rem; color: #a00; border-radius: 5px; font-size: 0.95rem; margin-bottom: 1rem;">
                            <?= htmlspecialchars($errorMessage) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <!-- Izbira profilne slike (poenostavno, brez avatarjev iz novega dizajna) -->
                        <div class="input-group">
                            <label>Profilna slika:</label>
                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                <img src="<?= IMAGES_URL ?>/pfp_images/default.png" alt="Profile Photo" id="profile-photo-preview" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover;">
                                <input type="file" name="profile_image" id="profile_image" accept=".jpg, .jpeg, .png, .gif" style="font-size: 14px;">
                                <small style="color: var(--text-color-light); font-size: 12px;">Dovoljene datoteke: JPG, GIF ali PNG. Največja velikost: 800KB.</small>
                            </div>
                        </div>

                        <!-- Ime in priimek -->
                        <div class="input-row">
                            <div class="input-group">
                                <label for="reg-name">Ime</label>
                                <input type="text" name="name" id="reg-name" placeholder="Ime" value="<?= htmlspecialchars($name) ?>" required>
                            </div>
                            <div class="input-group">
                                <label for="reg-surname">Priimek</label>
                                <input type="text" name="surname" id="reg-surname" placeholder="Priimek" value="<?= htmlspecialchars($surname) ?>" required>
                            </div>
                        </div>

                        <!-- Email in telefon -->
                        <div class="input-row">
                            <div class="input-group">
                                <label for="reg-email">E-pošta</label>
                                <input type="email" name="email" id="reg-email" placeholder="E-pošta" value="<?= htmlspecialchars($email) ?>" required>
                            </div>
                            <div class="input-group">
                                <label for="reg-phone">Telefon</label>
                                <input type="tel" name="phone" id="reg-phone" placeholder="Telefon" value="<?= htmlspecialchars($phone) ?>">
                            </div>
                        </div>

                        <!-- Geslo in ponovi geslo -->
                        <div class="input-row">
                            <div class="input-group">
                                <label for="reg-password">Geslo</label>
                                <input type="password" name="passwd" id="reg-password" placeholder="Geslo" required>
                            </div>
                            <div class="input-group">
                                <label for="reg-password-confirm">Ponovi geslo</label>
                                <input type="password" name="confirmPasswd" id="reg-password-confirm" placeholder="Ponovi geslo" required>
                            </div>
                        </div>

                        <!-- Opozorilo za geslo -->
                        <div class="password-requirements">
                            <p>Geslo naj vsebuje vsaj 8 znakov, vključno z veliko črko in številko.</p>
                        </div>

                        <!-- Gumba -->
                        <div class="form-buttons">
                            <button type="button" onclick="window.location.href='<?= BASE_URL ?>login'" class="btn-secondary-form">Nazaj</button>
                            <button type="submit" class="btn-primary-form">Registracija</button>
                        </div>
                    </form>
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

    <script>
        document.getElementById("profile_image").addEventListener("change", function(event) {
            const file = event.target.files[0];
            const preview = document.getElementById("profile-photo-preview");

            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = "block";
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>

</html>
