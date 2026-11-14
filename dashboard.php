
<?php

require_once __DIR__ . "/config/conn.php";
require_once __DIR__ . "/functions/dashboard.php";

$dashboard = getDashboardData($conn);

// Función para escapar valores HTML
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Total de registros
$totalVulnerabilities = $dashboard["vulnerabilities"] ?? 0;
$totalAssets = $dashboard["assets"] ?? 0;
$totalUsers = $dashboard["users"] ?? 0;

// Severidades consideradas críticas
$criticalSeverities = ["crítica", "critica", "critical"];

// Calcular vulnerabilidades críticas usando los datos agrupados
$totalCritical = 0;

foreach (($dashboard["severity"] ?? []) as $item) {
    if (in_array(mb_strtolower($item["severity"]), $criticalSeverities, true)) {
        $totalCritical += (int) $item["total"];
    }
}

// Obtener activos agrupados por tipo
$assetTypes = [];

$result = $conn->query("
    SELECT type, COUNT(*) AS total
    FROM asset
    GROUP BY type
    ORDER BY total DESC
");

$assetTypes = $result->fetch_all(MYSQLI_ASSOC);

// Obtener activos recientes
$result = $conn->query("
    SELECT id, name, type, status
    FROM asset
    ORDER BY id DESC
    LIMIT 5
");

$recentAssets = $result->fetch_all(MYSQLI_ASSOC);

// Preparar datos de severidad para Chart.js
$severityLabels = [];
$severityValues = [];
$severityColors = [];

$severityColorMap = [
    "crítica" => "#ef4444",
    "critica" => "#ef4444",
    "critical" => "#ef4444",
    "alta" => "#fb923c",
    "high" => "#fb923c",
    "media" => "#facc15",
    "medium" => "#facc15",
    "baja" => "#55cf7b",
    "low" => "#55cf7b",
    "none" => "#cbd2df",
    "ninguna" => "#cbd2df"
];

foreach (($dashboard["severity"] ?? []) as $item) {
    $label = $item["severity"];
    $normalized = mb_strtolower($label);

    $severityLabels[] = $label;
    $severityValues[] = (int) $item["total"];
    $severityColors[] = $severityColorMap[$normalized] ?? "#8b83a8";
}

// Preparar datos de activos
$assetLabels = [];
$assetValues = [];

foreach ($assetTypes as $item) {
    $assetLabels[] = $item["type"];
    $assetValues[] = (int) $item["total"];
}

// Datos recientes
$recentVulnerabilities = $dashboard["recent"] ?? [];

// Serializar datos para JavaScript de forma segura
$severityLabelsJson = json_encode(
    $severityLabels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$severityValuesJson = json_encode(
    $severityValues,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$severityColorsJson = json_encode(
    $severityColors,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$assetLabelsJson = json_encode(
    $assetLabels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$assetValuesJson = json_encode(
    $assetValues,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | VulnFollowUp</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

        :root {
            --purple: #5015e8;
            --purple-light: #f0eaff;
            --text: #111827;
            --muted: #64748b;
            --border: #e1e5ed;
            --background: #ffffff;

            --critical: #ef4444;
            --high: #fb923c;
            --medium: #facc15;
            --low: #55cf7b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            color: var(--text);
            background: #fff;
            font-size: 14px;
        }

        /* SIDEBAR */

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 302px;
            display: flex;
            flex-direction: column;
            padding: 28px 13px 18px;
            background: #fff;
            border-right: 1px solid var(--border);
            z-index: 10;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 0 23px;
            margin-bottom: 48px;
        }

        .brand-logo {
            width: 39px;
            height: 39px;
            color: var(--purple);
        }

        .brand-name {
            font-size: 22px;
            font-weight: 750;
            letter-spacing: -.8px;
        }

        .nav-menu {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 16px;
            min-height: 49px;
            padding: 0 20px;
            border-radius: 11px;
            color: #17191f;
            font-size: 16px;
            font-weight: 500;
            text-decoration: none;
            transition: .2s;
        }

        .nav-link:hover {
            background: #f7f5ff;
            color: var(--purple);
        }

        .nav-link.active {
            background: #eee8ff;
            color: var(--purple);
            font-weight: 650;
        }

        .nav-link svg {
            width: 22px;
            height: 22px;
            stroke: currentColor;
            stroke-width: 1.8;
            fill: none;
        }

        .nav-separator {
            height: 1px;
            background: var(--border);
            margin: 13px 15px;
        }

        .sidebar-user {
            margin-top: auto;
            padding: 16px 12px 0;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #e9ebf1;
            font-weight: 600;
            font-size: 15px;
        }

        .user-info {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .user-info strong {
            font-size: 14px;
        }

        .user-info span {
            color: var(--muted);
            font-size: 12px;
        }

        /* MAIN */

        .main {
            margin-left: 302px;
            min-height: 100vh;
        }

        /* HEADER */

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 23px 30px 27px 37px;
        }

        .header h1 {
            font-size: 37px;
            font-weight: 750;
            letter-spacing: -1.5px;
        }

        .header p {
            margin-top: 4px;
            color: #475569;
            font-size: 17px;
        }

        .header-label {
            display: flex;
            align-items: center;
            gap: 9px;
            min-height: 45px;
            padding: 0 15px;
            border: 1px solid #d9deea;
            border-radius: 11px;
            color: #475569;
            font-size: 13px;
        }

        /* CONTENT */

        .content {
            padding: 0 22px 30px 27px;
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        /* KPI */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 17px;
        }

        .stat-card {
            display: flex;
            align-items: flex-start;
            gap: 19px;
            min-height: 161px;
            padding: 17px;
            border: 1px solid var(--border);
            border-radius: 13px;
            background: #fff;
        }

        .stat-icon {
            flex: 0 0 62px;
            width: 62px;
            height: 62px;
            display: grid;
            place-items: center;
            border-radius: 15px;
            background: #f3efff;
            color: var(--purple);
        }

        .stat-icon.red {
            background: #fff0f0;
            color: #ef2929;
        }

        .stat-icon.green {
            background: #e8f9ee;
            color: #159447;
        }

        .stat-icon.blue {
            background: #eaf1ff;
            color: #3976db;
        }

        .stat-icon svg {
            width: 29px;
            height: 29px;
            stroke: currentColor;
            stroke-width: 1.9;
            fill: none;
        }

        .stat-content {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding-top: 8px;
        }

        .stat-content span {
            color: #29354b;
            font-size: 14px;
            white-space: nowrap;
        }

        .stat-content strong {
            font-size: 31px;
            font-weight: 750;
            letter-spacing: -1px;
        }

        .stat-content small {
            color: var(--muted);
            font-size: 12px;
        }

        /* PANELS */

        .panel {
            min-width: 0;
            padding: 17px 20px;
            border: 1px solid var(--border);
            border-radius: 13px;
            background: #fff;
        }

        .panel h2 {
            margin-bottom: 17px;
            font-size: 17px;
            font-weight: 700;
            letter-spacing: -.3px;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
        }

        .chart-panel {
            min-height: 290px;
        }

        .donut-layout {
            display: flex;
            align-items: center;
            justify-content: space-around;
            gap: 20px;
            min-height: 220px;
        }

        .donut-container {
            position: relative;
            flex: 0 1 205px;
            width: 205px;
            height: 205px;
        }

        .donut-center {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }

        .donut-center strong {
            font-size: 27px;
            font-weight: 750;
            letter-spacing: -1px;
        }

        .donut-center span {
            margin-top: 2px;
            color: #29354b;
            font-size: 13px;
        }

        .chart-legend {
            flex: 1;
            min-width: 130px;
            display: flex;
            flex-direction: column;
            gap: 17px;
        }

        .chart-legend div {
            display: grid;
            grid-template-columns: 12px minmax(60px, 1fr) auto;
            align-items: center;
            gap: 9px;
            color: #172033;
            font-size: 13px;
        }

        .chart-legend strong {
            font-size: 12px;
            font-weight: 500;
        }

        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .chart-empty {
            min-height: 200px;
            display: grid;
            place-items: center;
            color: var(--muted);
            text-align: center;
            font-size: 13px;
        }

        /* BOTTOM */

        .bottom-grid {
            display: grid;
            grid-template-columns: 1.2fr .9fr;
            gap: 22px;
        }

        .panel-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .panel-heading a {
            margin-bottom: 14px;
            color: var(--purple);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
        }

        .panel-heading a:hover {
            text-decoration: underline;
        }

        /* TABLE */

        .table-wrapper {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            white-space: nowrap;
        }

        th {
            padding: 10px 8px;
            border-bottom: 1px solid #e8ebf1;
            color: #475569;
            font-size: 11px;
            font-weight: 650;
        }

        td {
            padding: 11px 8px;
            border-bottom: 1px solid #e8ebf1;
            font-size: 11px;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .record-id {
            color: var(--purple);
            font-weight: 600;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 68px;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 600;
        }

        .badge.critical {
            background: #ffe0e0;
            color: #d71920;
        }

        .badge.high {
            background: #ffead8;
            color: #d65b00;
        }

        .badge.medium {
            background: #fff5cf;
            color: #946900;
        }

        .badge.low {
            background: #d8f7e2;
            color: #15803d;
        }

        .badge.neutral {
            background: #eef0f5;
            color: #475569;
        }

        .empty-row {
            padding: 25px;
            text-align: center;
            color: var(--muted);
        }

        /* RESPONSIVE */

        @media (max-width: 1250px) {
            .sidebar {
                width: 245px;
            }

            .main {
                margin-left: 245px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .bottom-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 900px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 650px) {
            .sidebar {
                position: static;
                width: 100%;
                padding: 16px;
                border-right: 0;
                border-bottom: 1px solid var(--border);
            }

            .brand {
                margin-bottom: 18px;
            }

            .nav-menu {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
            }

            .sidebar-user {
                display: none;
            }

            .main {
                margin-left: 0;
            }

            .header {
                align-items: flex-start;
                flex-direction: column;
                gap: 15px;
                padding: 23px 18px;
            }

            .header h1 {
                font-size: 29px;
            }

            .header p {
                font-size: 13px;
            }

            .content {
                padding: 0 14px 25px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                min-height: 125px;
                flex-direction: column;
                gap: 8px;
                padding: 13px;
            }

            .stat-icon {
                width: 42px;
                height: 42px;
                flex-basis: 42px;
            }

            .stat-content {
                gap: 3px;
                padding-top: 0;
            }

            .stat-content strong {
                font-size: 25px;
            }

            .stat-content span {
                font-size: 11px;
            }

            .donut-layout {
                flex-direction: column;
                padding: 10px 0;
            }

            .chart-legend {
                width: 100%;
            }
        }

    </style>

</head>

<body>

<!-- SIDEBAR -->

<?php include_once "./components/sidebar.php"?>



<!-- MAIN -->

<main class="main">

    <header class="header">

        <div>
            <h1>Dashboard</h1>
            <p>Resumen del estado de seguridad de la organización</p>
        </div>

        <div class="header-label">
            <span>●</span>
            Datos de MySQL
        </div>

    </header>


    <div class="content">

        <!-- KPI -->

        <section class="stats-grid">

            <article class="stat-card">

                <div class="stat-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 8V4M8 5L6 2M16 5L18 2M5 10H2M22 10H19M5 16H2M22 16H19M8 20L6 22M16 20L18 22"/>
                        <circle cx="12" cy="13" r="7"/>
                    </svg>
                </div>

                <div class="stat-content">
                    <span>Vulnerabilidades</span>
                    <strong><?= number_format($totalVulnerabilities) ?></strong>
                    <small>Total registrado</small>
                </div>

            </article>


            <article class="stat-card">

                <div class="stat-icon red">
                    <svg viewBox="0 0 24 24">
                        <path d="M10.3 3.8L2.5 18A2 2 0 0 0 4.3 21H19.7A2 2 0 0 0 21.5 18L13.7 3.8A2 2 0 0 0 10.3 3.8Z"/>
                        <path d="M12 9V14M12 17H12.01"/>
                    </svg>
                </div>

                <div class="stat-content">
                    <span>Críticas</span>
                    <strong><?= number_format($totalCritical) ?></strong>
                    <small>Según severidad registrada</small>
                </div>

            </article>


            <article class="stat-card">

                <div class="stat-icon blue">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="3" width="18" height="8" rx="2"/>
                        <rect x="3" y="13" width="18" height="8" rx="2"/>
                        <path d="M7 7H7.01M7 17H7.01"/>
                    </svg>
                </div>

                <div class="stat-content">
                    <span>Activos</span>
                    <strong><?= number_format($totalAssets) ?></strong>
                    <small>Total registrado</small>
                </div>

            </article>


            <article class="stat-card">

                <div class="stat-icon green">
                    <svg viewBox="0 0 24 24">
                        <circle cx="9" cy="8" r="4"/>
                        <path d="M2 21V19C2 15 5 13 9 13C13 13 16 15 16 19V21M17 4C20 4 22 6 22 9C22 11 21 12 19 13"/>
                    </svg>
                </div>

                <div class="stat-content">
                    <span>Usuarios</span>
                    <strong><?= number_format($totalUsers) ?></strong>
                    <small>Total registrado</small>
                </div>

            </article>

        </section>


        <!-- CHARTS -->

        <section class="charts-grid">

            <!-- SEVERITY -->

            <article class="panel chart-panel">

                <h2>Vulnerabilidades por severidad</h2>

                <?php if (count($severityValues) > 0): ?>

                    <div class="donut-layout">

                        <div class="donut-container">

                            <canvas id="severityChart"></canvas>

                            <div class="donut-center">
                                <strong><?= number_format($totalVulnerabilities) ?></strong>
                                <span>Total</span>
                            </div>

                        </div>

                        <div class="chart-legend">

                            <?php foreach ($severityLabels as $index => $label): ?>

                                <div>

                                    <span
                                        class="legend-dot"
                                        style="background: <?= e($severityColors[$index]) ?>"
                                    ></span>

                                    <span><?= e($label) ?></span>

                                    <strong>
                                        <?= number_format($severityValues[$index]) ?>
                                    </strong>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>

                <?php else: ?>

                    <div class="chart-empty">
                        No hay vulnerabilidades registradas.
                    </div>

                <?php endif; ?>

            </article>


            <!-- ASSETS BY TYPE -->

            <article class="panel chart-panel">

                <h2>Activos por tipo</h2>

                <?php if (count($assetValues) > 0): ?>

                    <div class="donut-layout">

                        <div class="donut-container">

                            <canvas id="assetChart"></canvas>

                            <div class="donut-center">
                                <strong><?= number_format($totalAssets) ?></strong>
                                <span>Activos</span>
                            </div>

                        </div>

                        <div class="chart-legend">

                            <?php foreach ($assetLabels as $index => $label): ?>

                                <div>

                                    <span
                                        class="legend-dot"
                                        style="background: <?= e([
                                            "#5015e8",
                                            "#4788ed",
                                            "#55cf7b",
                                            "#fb923c",
                                            "#facc15",
                                            "#c084fc"
                                        ][$index % 6]) ?>"
                                    ></span>

                                    <span><?= e($label) ?></span>

                                    <strong>
                                        <?= number_format($assetValues[$index]) ?>
                                    </strong>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>

                <?php else: ?>

                    <div class="chart-empty">
                        No hay activos registrados.
                    </div>

                <?php endif; ?>

            </article>

        </section>


        <!-- TABLES -->

        <section class="bottom-grid">

            <!-- RECENT VULNERABILITIES -->

            <article class="panel">

                <div class="panel-heading">

                    <h2>Vulnerabilidades recientes</h2>

                    <a href="vulnerabilities.php">Ver todas →</a>

                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Título</th>
                                <th>Severidad</th>
                                <th>CVSS</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($recentVulnerabilities) > 0): ?>

                                <?php foreach ($recentVulnerabilities as $vulnerability): ?>

                                    <?php
                                        $severity = mb_strtolower($vulnerability["severity"] ?? "");

                                        $severityClass = match ($severity) {
                                            "crítica", "critica", "critical" => "critical",
                                            "alta", "high" => "high",
                                            "media", "medium" => "medium",
                                            "baja", "low" => "low",
                                            default => "neutral"
                                        };
                                    ?>

                                    <tr>

                                        <td class="record-id">
                                            #<?= e($vulnerability["id"]) ?>
                                        </td>

                                        <td>
                                            <?= e($vulnerability["title"]) ?>
                                        </td>

                                        <td>
                                            <span class="badge <?= $severityClass ?>">
                                                <?= e($vulnerability["severity"]) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= number_format((float) $vulnerability["score"], 1) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="4" class="empty-row">
                                        No hay vulnerabilidades registradas.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </article>


            <!-- RECENT ASSETS -->

            <article class="panel">

                <div class="panel-heading">

                    <h2>Activos recientes</h2>

                    <a href="assets.php">Ver todos →</a>

                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th>Estado</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($recentAssets) > 0): ?>

                                <?php foreach ($recentAssets as $asset): ?>

                                    <tr>

                                        <td class="record-id">
                                            <?= e($asset["name"]) ?>
                                        </td>

                                        <td>
                                            <?= e($asset["type"]) ?>
                                        </td>

                                        <td>
                                            <span class="badge neutral">
                                                <?= e($asset["status"]) ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="3" class="empty-row">
                                        No hay activos registrados.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </article>

        </section>

    </div>

</main>


<script>

// DATOS PROCEDENTES DE MYSQL

const severityLabels = <?= $severityLabelsJson ?: "[]" ?>;
const severityValues = <?= $severityValuesJson ?: "[]" ?>;
const severityColors = <?= $severityColorsJson ?: "[]" ?>;

const assetLabels = <?= $assetLabelsJson ?: "[]" ?>;
const assetValues = <?= $assetValuesJson ?: "[]" ?>;


// GRÁFICO DE SEVERIDAD

const severityCanvas = document.getElementById("severityChart");

if (severityCanvas && severityValues.length > 0) {

    new Chart(severityCanvas, {

        type: "doughnut",

        data: {
            labels: severityLabels,

            datasets: [{
                data: severityValues,
                backgroundColor: severityColors,
                borderWidth: 0,
                spacing: 3,
                hoverOffset: 5
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "67%",

            plugins: {
                legend: {
                    display: false
                }
            }
        }

    });

}


// GRÁFICO DE ACTIVOS

const assetCanvas = document.getElementById("assetChart");

if (assetCanvas && assetValues.length > 0) {

    new Chart(assetCanvas, {

        type: "doughnut",

        data: {
            labels: assetLabels,

            datasets: [{
                data: assetValues,

                backgroundColor: [
                    "#5015e8",
                    "#4788ed",
                    "#55cf7b",
                    "#fb923c",
                    "#facc15",
                    "#c084fc"
                ],

                borderWidth: 0,
                spacing: 3,
                hoverOffset: 5
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "67%",

            plugins: {
                legend: {
                    display: false
                }
            }
        }

    });

}

</script>

</body>
</html>
