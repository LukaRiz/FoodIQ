<?php

$pageTitle = "Nastavi novo geslo";
include_once __DIR__ . "/../../components/head.php";
$token = $token ?? "";
?>
<link rel="stylesheet" href="<?= CSS_URL ?>reset-password.css">

<body class="welcome-page">
    <div class="welcome-container">
        <div class="welcome-wrapper">
            <div class="login-card card">
                <div class="card-header">
                    <h1>Nastavi novo geslo</h1>
                </div>

                <?php if (!empty($errorMessage)) : ?>
                    <div class="alert"><?= htmlspecialchars($errorMessage) ?></div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>" />

                    <div class="form-group input-field">
                        <input type="password" name="password" id="password" minlength="8" required />
                        <label for="password">Novo geslo</label>
                    </div>

                    <div class="form-group input-field">
                        <input type="password" name="password_confirm" id="password_confirm" minlength="8" required />
                        <label for="password_confirm">Potrdi novo geslo</label>
                    </div>

                    <div class="form-actions" style="margin-top:1rem;">
                        <button type="submit" class="btn-primary">Shrani geslo</button>
                    </div>
                </form>

                <p class="helper">Geslo naj bo dolgo vsaj 8 znakov. Po uspešni spremembi te preusmerimo na prijavo.</p>
            </div>
        </div>
    </div>

    <script>
        const inputs = document.querySelectorAll(".input-field input");
        inputs.forEach(input => {
            input.classList.toggle("has-value", input.value.trim() !== "");
            input.addEventListener("input", () => {
                input.classList.toggle("has-value", input.value.trim() !== "");
            });
        });
    </script>
</body>

</html>
