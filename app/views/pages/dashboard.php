<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Pregled - Nadzorna plošča</title>
    <link rel="stylesheet" href="<?= CSS_URL ?>style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>dashboard.css" />
    <!-- pobrisi -->
</head>
<body>
    <div class="layout-wrapper">
    <?php require_once __DIR__ . '/../components/sidebar.php'; ?>
    <div class="main dashboard-wrapper">
        <h1>Dobrodošli, <?= htmlspecialchars($fullName) ?>!</h1>
        <div class="org-info-box card">
            <h2><?= htmlspecialchars($organization['name']) ?></h2>
            <p><strong>Naslov:</strong> <?= htmlspecialchars($organization['address']) ?></p>
            <p><strong>Število menz:</strong> <?= count($cantinas ?? []) ?></p>
        </div>

         <div class="card">
        <h3>Uporabniki v organizaciji</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Ime</th>
                    <th>Priimek</th>
                    <th>E-pošta</th>
                    <th>Tip</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($users, 0, 5) as $user): ?>
                    <tr onclick="window.location.href='<?= BASE_URL ?>users'">
                        <td><?= htmlspecialchars($user['name']) ?></td>
                        <td><?= htmlspecialchars($user['surname']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><span class="badge badge-<?= strtolower($roles[$user['role']]['name']) ?>"><?= htmlspecialchars($roles[$user['role']]['name']) ?></span></td>
                        <td><span class="status <?= $user['active'] ? 'active' : 'inactive' ?>"><?= $user['active'] ? 'Omogočeno' : 'Onemogočeno' ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="dashboard-visuals">
        <div class="stats-row">
            <div class="stat-box card green" onclick="window.location.href='served-food-detail'">
                <span class="stat-title">Postreženo</span>
                <canvas class="mini-chart" id="chartServed"></canvas>
                <div class="stat-value"><?= number_format($servedTotal ?? 0, 2, ',', '.') ?> kg</div>
            </div>
            <div class="stat-box card red" onclick="window.location.href='wasted-food-detail'">
                <span class="stat-title">Zavrženo</span>
                <canvas class="mini-chart" id="chartWasted"></canvas>
                <div class="stat-value"><?= number_format($wastedTotal ?? 0, 2, ',', '.') ?> kg</div>
            </div>
            <div class="stat-box card blue" onclick="window.location.href='average-waste-detail'">
                <span class="stat-title">Povp. ostankov</span>
                <canvas class="mini-chart" id="chartAverage"></canvas>
                <div class="stat-value"><?= number_format($averageWasted ?? 0, 2, ',', '.') ?> kg</div>
            </div>
        </div>

        <div class="card chart-card">
            <h3>Neporabljena hrana po kategorijah</h3>
            <div class="chart-legend-wrapper">
                <canvas id="unusedFoodChart"></canvas>
                <div id="legend-box" class="custom-legend"></div>
            </div>
        </div>
        <div class="activity-log">
            <h3>Dnevnik aktivnosti: <?= htmlspecialchars($organization['name']) ?></h3>
            <p>(Brez vnosov za zdaj)</p>
        </div>
        <div class="recipe-preview">
                <h3>Novi recepti</h3>
                <p>(Brez vnosov za zdaj)</p>
            <canvas id="newRecipeCanvas"></canvas>
        </div>
    </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const inlineServed = <?= json_encode($inlineServed ?? []) ?>;
const inlineWasted = <?= json_encode($inlineWasted ?? []) ?>;
const inlineAverage = <?= json_encode($inlineAverage ?? []) ?>;
const unusedFoodLabels = <?= json_encode($unservedFoodByCategory["labels"] ?? []) ?>;
const unusedFoodData = <?= json_encode($unservedFoodByCategory["data"] ?? []) ?>;

new Chart(document.getElementById("unusedFoodChart"), {
    type: "pie",
    data: {
        labels: unusedFoodLabels,
        datasets: [{
            data: unusedFoodData,
            backgroundColor: ["#4CAF50", "#FFC107", "#F44336", "#2196F3", "#7A49A5", "#FF5722", "#009688", "#E91E63"],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { display: false } },
        
    },
    plugins: [{
            id: 'custom_legend',
            afterUpdate(chart) {
                const legendContainer = document.getElementById('legend-box');
                legendContainer.innerHTML = '';
                const items = chart.options.plugins.legend.labels.generateLabels(chart);
                items.forEach(item => {
                    const div = document.createElement('div');
                    const box = document.createElement('span');
                    box.style.backgroundColor = item.fillStyle;
                    box.style.width = '12px';
                    box.style.height = '12px';
                    box.style.marginRight = '8px';
                    div.appendChild(box);
                    div.appendChild(document.createTextNode(item.text));
                    div.classList.toggle('inactive', !chart.getDataVisibility(item.index));
                    div.onclick = () => {
                        chart.toggleDataVisibility(item.index);
                        chart.update();
                    };
                    legendContainer.appendChild(div);
                });
            }
        }]
    });

const sparklineConfig = (data, color) => ({
    type: 'line',
    data: {
        labels: data.map(() => ""), // or dates if you want
        datasets: [{
            data: data,
            borderColor: color,
            backgroundColor: color + '22',
            fill: true,
            tension: 0.4,
            pointRadius: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: { x: { display: false }, y: { display: false } },
        plugins: { legend: { display: false } }
    }
});

new Chart(document.getElementById('chartServed'), sparklineConfig(inlineServed, '#4CAF50'));
new Chart(document.getElementById('chartWasted'), sparklineConfig(inlineWasted, '#F44336'));
new Chart(document.getElementById('chartAverage'), sparklineConfig(inlineAverage, '#2196F3'));

</script>
</body>
</html>
