<?php

$pageTitle = "eŠpajza - Izvoz sestavin";
include_once __DIR__ . "/../components/head.php";
?>
<body class="page-recipe-print page-espajza spajza-print-template">
    <button class="recipe-print-btn no-print" type="button" onclick="window.print()">
        <i class="fa-solid fa-print" aria-hidden="true"></i>
        Natisni / Shrani kot PDF
    </button>

    <page size="A4" class="recipe-print-page">
        <div class="recipe-print-header">
            <div class="recipe-print-header-content">
                <h1>Plan nabave sestavin</h1>
                <p>eŠpajza | Pregled za kuhinjo | Ponedeljek, 12. maj 2026</p>
            </div>
            <div class="recipe-print-logo">
                <img src="<?= IMAGES_URL ?>foodiq.png" alt="FoodIQ Logo">
            </div>
        </div>

        <div class="recipe-print-meta-grid spajza-print-summary">
            <div class="recipe-print-meta-box">
                <span class="recipe-print-meta-label">Delilnica</span>
                <span class="recipe-print-meta-value"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Centralna kuhinja</span>
            </div>
            <div class="recipe-print-meta-box">
                <span class="recipe-print-meta-label">Porcije</span>
                <span class="recipe-print-meta-value"><i class="fa-solid fa-users" aria-hidden="true"></i> 100 učencev</span>
            </div>
            <div class="recipe-print-meta-box">
                <span class="recipe-print-meta-label">Obroki</span>
                <span class="recipe-print-meta-value"><i class="fa-solid fa-utensils" aria-hidden="true"></i> Malica, kosilo, pop. malica</span>
            </div>
            <div class="recipe-print-meta-box">
                <span class="recipe-print-meta-label">Pripravil</span>
                <span class="recipe-print-meta-value"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> FoodIQ</span>
            </div>
        </div>

        <div class="spajza-print-stack">
            <section class="spajza-print-section">
                <h2 class="recipe-print-section-title">Izbrani jedilniki</h2>

                <div class="spajza-print-order-list spajza-print-menu-list">
                    <div class="spajza-print-order-row spajza-print-order-head">
                        <span>Obrok</span>
                        <span>Meni</span>
                        <span>Jedi</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Malica</span>
                        <span class="spajza-print-menu-type">Hladni meni</span>
                        <span class="spajza-print-menu-dishes">Polnozrnat sendvič, čaj</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Kosilo</span>
                        <span class="spajza-print-menu-type">Topli meni</span>
                        <span class="spajza-print-menu-dishes">Brokolijeva kremna juha, mesne kroglice v omaki, krompirjeva solata</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Pop. malica</span>
                        <span class="spajza-print-menu-type">Vegi meni</span>
                        <span class="spajza-print-menu-dishes">Prežganka, zeljnata solata</span>
                    </div>
                </div>
            </section>

            <section class="spajza-print-section">
                <h2 class="recipe-print-section-title">Skupen seznam za naročilo</h2>

                <div class="spajza-print-order-list">
                    <div class="spajza-print-order-row spajza-print-order-head">
                        <span>Živilo</span>
                        <span>Količina</span>
                        <span>Prevzeto</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Čebula</span>
                        <span class="spajza-print-order-qty">12,50 kos</span>
                        <span class="spajza-print-order-check">________</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Česen</span>
                        <span class="spajza-print-order-qty">25,00 kos</span>
                        <span class="spajza-print-order-check">________</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Kumare za solato</span>
                        <span class="spajza-print-order-qty">8,00 kg</span>
                        <span class="spajza-print-order-check">________</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Mleto goveje meso, surovo, 6 % maščobe</span>
                        <span class="spajza-print-order-qty">12,51 kg</span>
                        <span class="spajza-print-order-check">________</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Mleko 2,5 %</span>
                        <span class="spajza-print-order-qty">2,50 l</span>
                        <span class="spajza-print-order-check">________</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Cela jajca</span>
                        <span class="spajza-print-order-qty">25,00 kos</span>
                        <span class="spajza-print-order-check">________</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Smetana, 35 %</span>
                        <span class="spajza-print-order-qty">5,00 l</span>
                        <span class="spajza-print-order-check">________</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Krušne drobtine, suhe, mlete</span>
                        <span class="spajza-print-order-qty">250,00 g</span>
                        <span class="spajza-print-order-check">________</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Gorčična semena</span>
                        <span class="spajza-print-order-qty">500,00 g</span>
                        <span class="spajza-print-order-check">________</span>
                    </div>
                    <div class="spajza-print-order-row">
                        <span class="spajza-print-order-name">Avokadovo olje</span>
                        <span class="spajza-print-order-qty">500,00 ml</span>
                        <span class="spajza-print-order-check">________</span>
                    </div>
                </div>
            </section>

            <div class="spajza-print-bottom spajza-print-section">
                <section>
                    <h2 class="recipe-print-section-title">Kontrola nabave</h2>
                    <table class="spajza-print-order-table">
                        <thead>
                            <tr>
                                <th>Postavka</th>
                                <th>Količina</th>
                                <th>Dobavljeno</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Hladilnik / sveže</td>
                                <td>4 postavke</td>
                                <td>____ / ____</td>
                            </tr>
                            <tr>
                                <td>Suha shramba</td>
                                <td>3 postavke</td>
                                <td>____ / ____</td>
                            </tr>
                            <tr>
                                <td>Posebni alergeni</td>
                                <td>mleko, jajca, gorčica, gluten</td>
                                <td>preverjeno</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <section>
                    <h2 class="recipe-print-section-title">Opombe za kuhinjo</h2>
                    <div class="spajza-print-note">
                        Količine so demonstracijski template za 100 učencev. Kasneje se bodo izračunale iz datuma,
                        jedilnikov, receptov in števila porcij.
                    </div>
                </section>
            </div>

            <div class="spajza-print-signature">
                <div class="spajza-print-signature-box">Prevzel / naročil</div>
                <div class="spajza-print-signature-box">Datum in podpis</div>
            </div>
        </div>

        <div class="recipe-print-footer">
            <span>Izvoženo iz sistema FoodIQ</span>
            <span>foodiq.si</span>
        </div>
    </page>
</body>
</html>
