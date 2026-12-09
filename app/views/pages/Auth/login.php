<?php

$pageTitle = "Prijava";
include_once __DIR__ . "/../../components/head.php";
?>

<head>
    <link rel="stylesheet" href="<?= BASE_URL ?>login.css">
</head>

<body>

    <div id="landing-panel">
        <div class="landing-container">
            <img src="<?= IMAGES_URL ?>foodiq.png" alt="FoodIQ Logotip" class="landing-logo">
            <h1>Dobrodošli!</h1>
            <h2>Testna različica.</h2>
            <p></p>
            <div class="buttons">
                <button id="login-btn-landing" class="btn-primary">Prijava</button>
                <button id="register-btn-landing" class="btn-secondary">Registracija</button>
            </div>
        </div>
    </div>

    <div class="app-container">
        <div class="form-panel">
            <div class="form-content-wrapper">
                <div class="form-header">
                    <img src="<?= IMAGES_URL ?>forcap.png" alt="Logotip" class="logo-form">
                    <button id="back-btn" title="Nazaj">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 12H5" />
                            <path d="m12 19-7-7 7-7" />
                        </svg>
                        Nazaj
                    </button>
                </div>

                <div id="login-form" class="form-section">
                    <div class="login-header">
                        <h2>Dobrodošli nazaj</h2>
                        <p>Za uporabo portala vpišite uporabniško ime in geslo posredovano od vašega ravnatelja.</p>
                    </div>

                    <?php if (!empty($registrationMessage)) : ?>
                        <div class="alert" style="background-color: #e5f5e5; padding: 0.9rem 1rem; color: #0a5; border-radius: 5px; font-size: 0.95rem; margin-bottom: 1rem;">
                            <?= htmlspecialchars($registrationMessage) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errorMessage)) : ?>
                        <div class="alert" style="background-color: #ffe5e5; padding: 0.9rem 1rem; color: #a00; border-radius: 5px; font-size: 0.95rem; margin-bottom: 1rem;">
                            <?= $errorMessage ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="input-group">
                            <label for="email">Email</label>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                placeholder="vaš@email.com"
                                value="<?= htmlspecialchars($email ?? '') ?>"
                                required>
                        </div>
                        <div class="input-group">
                            <label for="password">Geslo</label>
                            <input type="password" name="passwd" id="password" placeholder="Vnesite geslo" required>
                        </div>
                        <div class="options">
                            <div class="remember-me">
                                <input type="checkbox" id="remember">
                                <label for="remember">Zapomni si me</label>
                            </div>
                            <a href="<?= BASE_URL ?>forgot-password" class="forgot-password">Ste pozabili geslo?</a>
                        </div>
                        <button type="submit" class="btn-primary-form">Prijava</button>
                    </form>

                    <div class="signup-link">
                        <p>Nimate računa? <a href="<?= BASE_URL ?>register" id="register-link">Registrirajte se</a></p>
                    </div>
                </div>

            </div>
        </div>

        <div class="image-panel">
            <div class="image-overlay-content">
                <img src="<?= IMAGES_URL ?>foodiq.png" alt="Logotip" class="logo-image">
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const body = document.body;
            const loginBtnLanding = document.getElementById('login-btn-landing');
            const registerBtnLanding = document.getElementById('register-btn-landing');
            const backBtn = document.getElementById('back-btn');

            const loginFormSection = document.getElementById('login-form');

            function showLogin() {
                loginFormSection.style.display = '';
                document.querySelector('.form-panel').scrollTop = 0;

                if (<?= empty($email) ? 'true' : 'false' ?>) {
                    setTimeout(() => {
                        document.getElementById('email')?.focus();
                    }, 100);
                } else {
                    setTimeout(() => {
                        document.getElementById('password')?.focus();
                    }, 100);
                }
            }

            const errorAlert = document.querySelector('.alert');
            if (errorAlert) {
                body.classList.add('login-active');
                showLogin();
            }


            loginBtnLanding.addEventListener('click', (event) => {
                event.preventDefault();
                body.classList.add('login-active');
                showLogin();
            });

            registerBtnLanding.addEventListener('click', (event) => {
                event.preventDefault();
                window.location.href = '<?= BASE_URL ?>register';
            });

            backBtn.addEventListener('click', (event) => {
                event.preventDefault();
                body.classList.remove('login-active');
                setTimeout(showLogin, 500);
            });
        });
    </script>
</body>
</html>