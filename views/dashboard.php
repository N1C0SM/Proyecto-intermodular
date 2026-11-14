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

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/dashboard.css">

    <link rel="icon" type="image/svg+xml" href="favicon.svg">
</head>

<body>

<!-- SIDEBAR -->

<?php include_once __DIR__ . "/../components/sidebar.php"?>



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

                <?php if (!empty($severityValues)): ?>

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

                <?php if (!empty($assetValues)): ?>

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

                            <?php if (!empty($recentVulnerabilities)): ?>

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
                                            <?= str_starts_with((string)$vulnerability["id"], "CVE") ? "" : "#" ?><?= e($vulnerability["id"]) ?>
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

                            <?php if (!empty($recentAssets)): ?>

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

    <script id="dashboard-data" type="application/json"><?= json_encode($dashboardJsonData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
    <script src="js/dashboard.js"></script>
</body>
</html>
