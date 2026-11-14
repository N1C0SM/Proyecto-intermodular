
<?php

require_once __DIR__ . "/config/conn.php";
require_once __DIR__ . "/functions/assets.php";

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Filtros
$search = trim($_GET["search"] ?? "");
$type = trim($_GET["type"] ?? "");
$status = trim($_GET["status"] ?? "");

// Datos
$assets = getAllAssets($conn, $search, $type, $status);
$assetTypes = getAssetTypes($conn);
$assetStatuses = getAssetStatuses($conn);
$totalAssets = getTotalAssets($conn);
$totalFiltered = count($assets);

?>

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

    <style>

        :root {
            --purple: #5015e8;
            --purple-light: #f0eaff;
            --text: #111827;
            --muted: #64748b;
            --border: #e1e5ed;
            --background: #ffffff;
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

        /* CONTENT */

        .content {
            padding: 0 27px 35px;
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        /* SUMMARY */

        .summary-card {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 20px;
            border: 1px solid var(--border);
            border-radius: 13px;
        }

        .summary-icon {
            width: 58px;
            height: 58px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: var(--purple-light);
            color: var(--purple);
        }

        .summary-icon svg {
            width: 28px;
            height: 28px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
        }

        .summary-info {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .summary-info span {
            color: var(--muted);
            font-size: 13px;
        }

        .summary-info strong {
            font-size: 28px;
            letter-spacing: -1px;
        }

        /* TOOLBAR */

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filters {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            width: 280px;
        }

        .search-box input {
            width: 100%;
            height: 43px;
            padding: 0 14px 0 40px;
            border: 1px solid var(--border);
            border-radius: 9px;
            outline: none;
            font-family: inherit;
            font-size: 13px;
        }

        .search-box input:focus,
        .filter-select:focus {
            border-color: var(--purple);
        }

        .search-box svg {
            position: absolute;
            top: 12px;
            left: 13px;
            width: 18px;
            height: 18px;
            stroke: var(--muted);
            fill: none;
            stroke-width: 2;
        }

        .filter-select {
            height: 43px;
            min-width: 140px;
            padding: 0 12px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: white;
            color: #334155;
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 43px;
            padding: 0 16px;
            border: 0;
            border-radius: 9px;
            background: var(--purple);
            color: white;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .button:hover {
            background: #3f0fc0;
        }

        .button svg {
            width: 17px;
            height: 17px;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
        }

        .clear-link {
            color: var(--muted);
            font-size: 12px;
            text-decoration: none;
        }

        .clear-link:hover {
            color: var(--purple);
        }

        /* TABLE PANEL */

        .panel {
            min-width: 0;
            border: 1px solid var(--border);
            border-radius: 13px;
            background: white;
            overflow: hidden;
        }

        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 19px 21px;
            border-bottom: 1px solid var(--border);
        }

        .panel-header h2 {
            font-size: 16px;
            font-weight: 700;
        }

        .panel-header span {
            color: var(--muted);
            font-size: 12px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            white-space: nowrap;
        }

        th {
            padding: 14px 18px;
            border-bottom: 1px solid #e8ebf1;
            background: #fcfcfd;
            color: #64748b;
            font-size: 11px;
            font-weight: 650;
            text-transform: uppercase;
            letter-spacing: .3px;
        }

        td {
            padding: 16px 18px;
            border-bottom: 1px solid #edf0f4;
            font-size: 13px;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        tbody tr:hover {
            background: #fcfbff;
        }

        .asset-name {
            display: flex;
            align-items: center;
            gap: 11px;
            font-weight: 600;
            color: #172033;
        }

        .asset-icon {
            width: 35px;
            height: 35px;
            display: grid;
            place-items: center;
            border-radius: 9px;
            background: #f1edff;
            color: var(--purple);
        }

        .asset-icon svg {
            width: 18px;
            height: 18px;
            stroke: currentColor;
            stroke-width: 1.8;
            fill: none;
        }

        .asset-id {
            color: var(--muted);
            font-size: 12px;
        }

        .type-label {
            color: #475569;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 10px;
            border-radius: 7px;
            background: #eef0f5;
            color: #475569;
            font-size: 11px;
            font-weight: 600;
        }

        .badge.active {
            background: #dcfce7;
            color: #15803d;
        }

        .badge.inactive {
            background: #fee2e2;
            color: #b91c1c;
        }

        .badge.pending {
            background: #fff4cf;
            color: #946200;
        }

        .affected {
            color: #334155;
        }

        .empty-state {
            padding: 55px 20px;
            text-align: center;
        }

        .empty-state strong {
            display: block;
            margin-bottom: 7px;
            font-size: 15px;
        }

        .empty-state p {
            color: var(--muted);
            font-size: 13px;
        }

        /* FOOTER */

        .table-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 20px;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 12px;
        }

        /* RESPONSIVE */

        @media (max-width: 1250px) {
            .sidebar {
                width: 245px;
            }

            .main {
                margin-left: 245px;
            }
        }

        @media (max-width: 750px) {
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

            .toolbar {
                align-items: stretch;
                flex-direction: column;
            }

            .filters {
                align-items: stretch;
                flex-direction: column;
            }

            .search-box {
                width: 100%;
            }

            .filter-select {
                width: 100%;
            }

            .toolbar > .button {
                width: 100%;
            }

            .table-footer {
                align-items: flex-start;
                flex-direction: column;
                gap: 6px;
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
