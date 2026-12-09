<?php

$pageTitle = "Prijava";
include_once __DIR__ . "/../components/head.php";
?>

<body class="welcome-page">
    <div class="welcome-container">
        <div class="welcome-wrapper">
            <div class="login-container">
                <div class="logo-container">
                    <img src="<?= IMAGES_URL ?>crn_foodiq.png" alt="Logo" class="logo">
                </div>

                <div class="login-card card">
                    <div class="card-header">
                        <h1>Prva registracija šole</h1>
                    </div>

                    <form>
                        <div class="form-group">
                            <label class="form-label">ID šole:</label>
                            <input
                                type="email"
                                class="form-control"
                                placeholder="Vnesite ID šole"
                                required />
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Registracija</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="welcome-background">
                <div class="welcome-circle c1"></div>
                <div class="welcome-circle c2"></div>
                <div class="welcome-circle c3"></div>
            </div>
        </div>
    </div>

    <div class="loader"></div>
    <div class="overlay"></div>

    <script>
        document.querySelector("form").addEventListener("submit", function(e) {
            e.preventDefault();
            const loader = document.querySelector(".loader");
            const overlay = document.querySelector(".overlay");
            loader.style.display = "grid";
            overlay.style.display = "block";
            setTimeout(() => {
                window.location.href = "org-register";
            }, 3000);
        });
    </script>
</body>

</html>
