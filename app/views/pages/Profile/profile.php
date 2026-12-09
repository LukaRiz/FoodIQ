<?php

$pageTitle = "Nastavitve racuna";
$currentRoleTitle = $roles[$role] ?? "";
$allowPasswordEdit = $allowPasswordEdit ?? $allowEdit;

include_once __DIR__ . "/../../components/head.php";
?>
<body class="page-erecepti page-profile">
    <?php require_once __DIR__ . "/../../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('admin', 'profile'); ?>

        <?php if (!empty($errorMessage)) : ?>
            <div class="profile-alert">
                <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>

        <div class="profile-center-wrapper">
            <form method="POST" class="profile-card-split">
                <div class="profile-col">
                    <h3 class="profile-section-title">Osebni podatki</h3>

                    <div class="profile-avatar-row">
                        <div class="profile-avatar-circle">
                            <img
                                src="<?= IMAGES_URL ?>/pfp_images/<?= htmlspecialchars($profile_image) ?>"
                                alt="<?= htmlspecialchars(trim($name . " " . $surname)) ?>"
                                id="profile-photo-preview">
                        </div>
                        <div class="profile-avatar-info">
                            <h4><?= htmlspecialchars(trim($name . " " . $surname)) ?></h4>
                            <p><?= htmlspecialchars($currentRoleTitle) ?></p>
                        </div>
                    </div>

                    <?php if ($allowEdit): ?>
                        <div class="photo-selection-grid">
                            <?php foreach (["pfp1.png", "pfp2.png", "pfp3.png", "pfp4.png", "pfp5.png", "pfp6.png"] as $img): ?>
                                <div class="avatar-option <?= $profile_image === $img ? 'selected' : '' ?>" data-img="<?= htmlspecialchars($img) ?>">
                                    <img src="<?= IMAGES_URL ?>/pfp_images/<?= htmlspecialchars($img) ?>" alt="Avatar">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="profile_image" id="profile_image" value="<?= htmlspecialchars($profile_image) ?>">
                        <p class="form-hint">Izberite profilno sliko.</p>
                    <?php endif; ?>

                    <div class="form-row-2col" style="gap: 16px; margin-bottom: 16px;">
                        <div class="custom-input-box" style="margin-bottom: 0;">
                            <span class="input-label">Ime</span>
                            <input
                                type="text"
                                name="name"
                                id="name"
                                value="<?= htmlspecialchars($name) ?>"
                                spellcheck="false"
                                required
                                <?= $allowEdit ? '' : 'disabled' ?>>
                        </div>

                        <div class="custom-input-box" style="margin-bottom: 0;">
                            <span class="input-label">Priimek</span>
                            <input
                                type="text"
                                name="surname"
                                id="surname"
                                value="<?= htmlspecialchars($surname) ?>"
                                spellcheck="false"
                                required
                                <?= $allowEdit ? '' : 'disabled' ?>>
                        </div>
                    </div>

                    <div class="custom-input-box">
                        <span class="input-label">Telefon</span>
                        <input
                            type="tel"
                            name="phone"
                            id="phone"
                            value="<?= htmlspecialchars($phone) ?>"
                            spellcheck="false"
                            <?= $allowEdit ? '' : 'disabled' ?>>
                    </div>

                    <div class="custom-input-box">
                        <span class="input-label">E-naslov</span>
                        <input type="email" id="email" value="<?= htmlspecialchars($email) ?>" spellcheck="false" disabled>
                    </div>

                    <div class="custom-input-box disabled">
                        <span class="input-label">Organizacija</span>
                        <input type="text" id="organisation" value="<?= htmlspecialchars($org_name) ?>" readonly>
                    </div>

                    <?php if ($allowEditRole): ?>
                        <div class="custom-input-box select-box" style="margin-bottom: 0;">
                            <span class="input-label">Vloga uporabnika</span>
                            <select name="role" id="role" required>
                                <?php foreach ($roles as $role_id => $role_title): ?>
                                    <option value="<?= htmlspecialchars($role_id) ?>" <?= $role_id == $role ? 'selected' : '' ?>><?= htmlspecialchars($role_title) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <div class="custom-input-box disabled" style="margin-bottom: 0;">
                            <span class="input-label">Vloga uporabnika</span>
                            <input type="text" id="role" value="<?= htmlspecialchars($currentRoleTitle) ?>" readonly>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="profile-col profile-col-right">
                    <h3 class="profile-section-title">Varnost in geslo</h3>

                    <div class="custom-input-box empty-state">
                        <input
                            type="password"
                            name="new_password"
                            id="new_password"
                            placeholder="Novo geslo"
                            <?= $allowPasswordEdit ? '' : 'disabled' ?>>
                    </div>

                    <div class="custom-input-box empty-state">
                        <input
                            type="password"
                            name="confirm_password"
                            id="confirm_password"
                            placeholder="Potrdi novo geslo"
                            <?= $allowPasswordEdit ? '' : 'disabled' ?>>
                    </div>

                    <p class="profile-help-text">
                        Geslo mora vsebovati vsaj 8 znakov in vsaj eno stevilko.
                    </p>

                    <?php if ($allowEdit || $allowPasswordEdit): ?>
                        <div class="profile-actions">
                            <button type="button" class="btn-outline" id="clear-password-fields">Prekliči</button>
                            <button type="submit" class="btn-primary">Shrani spremembe</button>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </main>

    <script>
        document.querySelectorAll('.avatar-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.avatar-option').forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');

                const imageField = document.getElementById('profile_image');
                const preview = document.getElementById('profile-photo-preview');

                if (imageField) {
                    imageField.value = this.dataset.img;
                }

                if (preview) {
                    preview.src = this.querySelector('img').src;
                }
            });
        });

        const clearPasswordFieldsButton = document.getElementById('clear-password-fields');

        if (clearPasswordFieldsButton) {
            clearPasswordFieldsButton.addEventListener('click', () => {
                document.getElementById('new_password').value = '';
                document.getElementById('confirm_password').value = '';
            });
        }
    </script>
</body>

</html>
