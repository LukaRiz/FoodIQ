<?php

$pageTitle = "Registracija";
include_once __DIR__ . "/../../components/head.php";
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registracija - FoodIQ</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>login.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>components/modals/warning-modal.css">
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
                        <h2>Registracija uporabnika za organizacijo</h2>
                        <p><?= isset($orgName) ? "Organizacija: " . htmlspecialchars($orgName) : "Izpolnite vsa polja za registracijo v sistem." ?></p>
                    </div>

                    <?php if (!empty($errorMessage)) : ?>
                        <div class="alert" style="background-color: #ffe5e5; padding: 0.9rem 1rem; color: #a00; border-radius: 5px; font-size: 0.95rem; margin-bottom: 1rem;">
                            <?= htmlspecialchars($errorMessage) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="register-form">
                        <input type="hidden" name="action" id="formAction" value="" />

                        <!-- ID organizacije z gumbom za preverjanje -->
                        <div class="input-group">
                            <label for="org-id">ID organizacije</label>
                            <div class="input-with-button">
                                <input type="text" name="org" id="org-id" placeholder="ID organizacije" value="<?= $org ?? "" ?>" required>
                                <button type="button" id="check-org-btn" class="btn-check">Preveri</button>
                            </div>
                        </div>

                        <!-- Izbira avatarja -->
                        <div class="input-group">
                            <label>Izberite sliko:</label>
                            <div class="avatar-selection">
                                <input type="hidden" name="profile_image" id="selectedAvatar" value="">
                                <div class="avatar-option" data-avatar="1">
                                    <div class="avatar avatar-pink"></div>
                                </div>
                                <div class="avatar-option" data-avatar="2">
                                    <div class="avatar avatar-cyan"></div>
                                </div>
                                <div class="avatar-option" data-avatar="3">
                                    <div class="avatar avatar-yellow"></div>
                                </div>
                                <div class="avatar-option" data-avatar="4">
                                    <div class="avatar avatar-green"></div>
                                </div>
                                <div class="avatar-option" data-avatar="5">
                                    <div class="avatar avatar-gray"></div>
                                </div>
                                <div class="avatar-option" data-avatar="6">
                                    <div class="avatar avatar-brown"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Ime in priimek -->
                        <div class="input-row">
                            <div class="input-group">
                                <label for="reg-name">Ime</label>
                                <input type="text" name="name" id="reg-name" placeholder="Ime" value="<?= htmlspecialchars($name ?? '') ?>" required>
                            </div>
                            <div class="input-group">
                                <label for="reg-surname">Priimek</label>
                                <input type="text" name="surname" id="reg-surname" placeholder="Priimek" value="<?= htmlspecialchars($surname ?? '') ?>" required>
                            </div>
                        </div>

                        <!-- Email in telefon -->
                        <div class="input-row">
                            <div class="input-group">
                                <label for="reg-email">E-pošta</label>
                                <input type="email" name="email" id="reg-email" placeholder="E-pošta" value="<?= htmlspecialchars($email ?? '') ?>" required>
                            </div>
                            <div class="input-group">
                                <label for="reg-phone">Telefon</label>
                                <input type="tel" name="phone" id="reg-phone" placeholder="Telefon" value="<?= htmlspecialchars($phone ?? '') ?>">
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
        document.addEventListener('DOMContentLoaded', () => {
            // AVATAR selection
            const avatarOptions = document.querySelectorAll('.avatar-option');
            let selectedAvatar = null;

            avatarOptions.forEach(opt => {
                opt.addEventListener('click', () => {
                    avatarOptions.forEach(o => o.classList.remove('selected'));
                    opt.classList.add('selected');
                    selectedAvatar = opt.dataset.avatar;

                    // Map avatar number to pfp filename
                    const pfpMapping = {
                        '1': 'pfp1.png',
                        '2': 'pfp2.png',
                        '3': 'pfp3.png',
                        '4': 'pfp4.png',
                        '5': 'pfp5.png',
                        '6': 'pfp6.png'
                    };

                    document.getElementById('selectedAvatar').value = pfpMapping[selectedAvatar] || 'pfp5.png';
                });
            });

            // Check organization button
            document.getElementById('check-org-btn').addEventListener('click', (event) => {
                event.preventDefault();
                document.getElementById('formAction').value = 'checkOrg';

                // Temporarily remove required from all fields except org
                const form = document.getElementById('register-form');
                const requiredFields = form.querySelectorAll('[required]');
                requiredFields.forEach(field => {
                    if (field.name !== 'org') {
                        field.removeAttribute('required');
                    }
                });

                form.submit();
            });

            // Form submit validation
            document.getElementById('register-form').addEventListener('submit', (event) => {
                const action = document.getElementById('formAction').value;
                if (action === 'checkOrg') return; // Skip validation for org check

                const name = document.getElementById('reg-name').value.trim();
                const surname = document.getElementById('reg-surname').value.trim();
                const email = document.getElementById('reg-email').value.trim();
                const phone = document.getElementById('reg-phone').value.trim();
                const password = document.getElementById('reg-password').value;
                const passwordConfirm = document.getElementById('reg-password-confirm').value;
                const orgId = document.getElementById('org-id').value.trim();

                if (!orgId || !name || !surname || !email || !password || !passwordConfirm) {
                    event.preventDefault();
                    showWarningModal({
                        type: 'info',
                        title: 'Manjkajoči podatki',
                        message: 'Prosimo, izpolnite vsa polja.',
                        confirmText: 'V redu'
                    });
                    return;
                }

                if (!selectedAvatar) {
                    event.preventDefault();
                    showWarningModal({
                        type: 'info',
                        title: 'Manjkajoča slika',
                        message: 'Prosimo, izberite sliko.',
                        confirmText: 'V redu'
                    });
                    return;
                }

                if (password !== passwordConfirm) {
                    event.preventDefault();
                    showWarningModal({
                        type: 'info',
                        title: 'Napaka pri geslu',
                        message: 'Gesli se ne ujemata.',
                        confirmText: 'V redu'
                    });
                    return;
                }

                if (password.length < 8 || !/[A-ZČŠŽ]/.test(password) || !/\d/.test(password)) {
                    event.preventDefault();
                    showWarningModal({
                        type: 'warning',
                        title: 'Šibko geslo',
                        message: 'Geslo naj vsebuje vsaj 8 znakov, veliko črko in številko.',
                        confirmText: 'V redu'
                    });
                    return;
                }
            });
        });
    </script>

    <?php
    // Render warning modal component
    include __DIR__ . '/../../components/modals/warning-modal.php';
    renderWarningModal();
    ?>

    <script src="<?= SCRIPT_URL ?>modals/warning-modal.js"></script>
</body>

</html>