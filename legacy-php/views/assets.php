<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Activos | VulnFollowUp</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/assets.css">

    <link rel="icon" type="image/svg+xml" href="favicon.ico">
</head>

<body>

<!-- SIDEBAR -->
<?php include_once __DIR__ . "/../components/sidebar.php"?>




<!-- MAIN -->

<main class="main">

    <header class="header">

        <div>
            <h1>Activos</h1>
            <p>Gestiona y consulta los activos de tu organización</p>
        </div>

    </header>


    <div class="content">

        <!-- SUMMARY -->

        <section class="summary-card">

            <div class="summary-icon">

                <svg viewBox="0 0 24 24">
                    <rect x="3" y="3" width="18" height="8" rx="2"/>
                    <rect x="3" y="13" width="18" height="8" rx="2"/>
                    <path d="M7 7H7.01M7 17H7.01"/>
                </svg>

            </div>

            <div class="summary-info">
                <span>Total de activos registrados</span>
                <strong><?= number_format($totalAssets) ?></strong>
            </div>

        </section>


        <!-- TOOLBAR -->

        <section class="toolbar">

            <form method="GET" action="assets.php" class="filters">

                <div class="search-box">

                    <svg viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="M16 16L21 21"/>
                    </svg>

                    <input
                        type="search"
                        name="search"
                        placeholder="Buscar activos..."
                        value="<?= e($search) ?>"
                    >

                </div>


                <select name="type" class="filter-select">

                    <option value="">Todos los tipos</option>

                    <?php foreach ($assetTypes as $assetType): ?>

                        <option
                            value="<?= e($assetType["type"]) ?>"
                            <?= $type === $assetType["type"] ? "selected" : "" ?>
                        >
                            <?= e($assetType["type"]) ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <select name="status" class="filter-select">

                    <option value="">Todos los estados</option>

                    <?php foreach ($assetStatuses as $assetStatus): ?>

                        <option
                            value="<?= e($assetStatus["status"]) ?>"
                            <?= $status === $assetStatus["status"] ? "selected" : "" ?>
                        >
                            <?= e($assetStatus["status"]) ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <button type="submit" class="button">
                    Filtrar
                </button>

                <?php if ($search !== "" || $type !== "" || $status !== ""): ?>

                    <a href="assets.php" class="clear-link">
                        Limpiar filtros
                    </a>

                <?php endif; ?>

            </form>


            <a href="asset-create.php" class="button">

                <svg viewBox="0 0 24 24">
                    <path d="M12 5V19M5 12H19"/>
                </svg>

                Nuevo activo

            </a>

        </section>


        <!-- ASSETS TABLE -->

        <section class="panel">

            <div class="panel-header">

                <h2>Listado de activos</h2>

                <span>
                    <?= number_format($totalFiltered) ?> resultados
                </span>

            </div>


            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Activo</th>
                            <th>Tipo</th>
                            <th>Vulnerabilidades</th>
                            <th>Estado</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if (!empty($assets)): ?>

                            <?php foreach ($assets as $asset): ?>

                                <?php

                                    $normalizedStatus = mb_strtolower($asset["status"]);

                                    $statusClass = match ($normalizedStatus) {
                                        "activo", "active", "operativo" => "active",
                                        "inactivo", "inactive" => "inactive",
                                        "pendiente", "pending" => "pending",
                                        default => ""
                                    };

                                ?>

                                <tr>

                                    <td>

                                        <div class="asset-name">

                                            <div class="asset-icon">

                                                <svg viewBox="0 0 24 24">
                                                    <rect x="3" y="3" width="18" height="8" rx="2"/>
                                                    <rect x="3" y="13" width="18" height="8" rx="2"/>
                                                    <path d="M7 7H7.01M7 17H7.01"/>
                                                </svg>

                                            </div>

                                            <div>
                                                <?= e($asset["name"]) ?>
                                                <div class="asset-id">
                                                    ID #<?= e($asset["id"]) ?>
                                                </div>
                                            </div>

                                        </div>

                                    </td>


                                    <td>
                                        <span class="type-label">
                                            <?= e($asset["type"]) ?>
                                        </span>
                                    </td>


                                    <td>
                                        <span class="affected">
                                            <?= e($asset["vulnerabilty_affects"]) ?>
                                        </span>
                                    </td>


                                    <td>
                                        <span class="badge <?= e($statusClass) ?>">
                                            <?= e($asset["status"]) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="4">

                                    <div class="empty-state">

                                        <strong>No se encontraron activos</strong>

                                        <p>
                                            Prueba a cambiar los filtros o registra un nuevo activo.
                                        </p>

                                    </div>

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <div class="table-footer">

                <span>
                    Mostrando <?= number_format($totalFiltered) ?>
                    de <?= number_format($totalAssets) ?> activos
                </span>

                <span>
                    VulnFollowUp
                </span>

            </div>

        </section>

    </div>

</main>

</body>
</html>
