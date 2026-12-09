<?php

$pageTitle = "Povezava ni veljavna";
include_once __DIR__ . "/../../components/head.php";
?>
<link rel="stylesheet" href="<?= CSS_URL ?>reset-password-invalid.css">

<body class="welcome-page">
    <div class="welcome-container">
        <div class="welcome-wrapper">
            <div class="login-card card">
                <div class="card-header">
                    <h1>Povezava je potekla ali neveljavna</h1>
                </div>
                <p class="helper">Videti je, da je povezava za ponastavitev gesla potekla ali pa ni pravilna.</p>
                <p class="helper">Prosim, začni postopek znova in zahtevaj novo povezavo.</p>
                <div>
                    <a href="<?= BASE_URL ?>forgot-password" class="btn-primary">Zahtevaj novo povezavo</a>
                </div>
                <div style="margin-top:.75rem;">
                    <a href="<?= BASE_URL ?>login">Nazaj na prijavo</a>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
