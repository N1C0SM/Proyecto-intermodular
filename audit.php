
<?php

require_once __DIR__ . "/config/conn.php";
require_once __DIR__ . "/functions/audit.php";

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

$search = trim($_GET["search"] ?? "");
$entityType = trim($_GET["entity_type"] ?? "");
$action = trim($_GET["action"] ?? "");

$logs = getAllAuditLogs($conn, $search, $entityType, $action);
$totalLogs = getTotalAuditLogs($conn);
$entityTypes = getAuditEntityTypes($conn);
$actions = getAuditActions($conn);

function actionLabel(string $action): string
{
    return match (strtolower($action)) {
        "create", "created" => "Creación",
        "update", "updated" => "Actualización",
        "delete", "deleted" => "Eliminación",
        "login" => "Inicio de sesión",
        "logout" => "Cierre de sesión",
        "import" => "Importación",
        default => $action
    };
}

function actionClass(string $action): string
{
    return match (strtolower($action)) {
        "create", "created" => "created",
        "update", "updated" => "updated",
        "delete", "deleted" => "deleted",
        "login" => "login",
        "logout" => "logout",
        "import" => "import",
        default => ""
    };
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Auditoría | VulnFollowUp</title>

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

        /* FILTERS */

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
            min-width: 150px;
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

        .clear-link {
            color: var(--muted);
            font-size: 12px;
            text-decoration: none;
        }

        .clear-link:hover {
            color: var(--purple);
        }

        /* TABLE */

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
            font-size: 12px;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        tbody tr:hover {
            background: #fcfbff;
        }

        .user-cell {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }

        .user-initial {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #f0eaff;
            color: var(--purple);
            font-size: 11px;
            font-weight: 700;
        }

        .system-user {
            color: var(--muted);
            font-weight: 500;
        }

        .action-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 9px;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 650;
        }

        .action-badge.created {
            background: #dcfce7;
            color: #15803d;
        }

        .action-badge.updated {
            background: #e8efff;
            color: #2446c5;
        }

        .action-badge.deleted {
            background: #fee2e2;
            color: #b91c1c;
        }

        .action-badge.login,
        .action-badge.logout {
            background: #f0eaff;
            color: #5015e8;
        }

        .action-badge.import {
            background: #fff4cf;
            color: #946200;
        }

        .entity-label {
            color: #475569;
        }

        .entity-id {
            color: var(--purple);
            font-weight: 600;
        }

        .details {
            max-width: 280px;
            overflow: hidden;
            color: #64748b;
            text-overflow: ellipsis;
        }

        .date {
            color: #475569;
            font-variant-numeric: tabular-nums;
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

            .toolbar,
            .filters {
                align-items: stretch;
                flex-direction: column;
            }

            .search-box,
            .filter-select,
            .filters .button {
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
            <h1>Auditoría</h1>
            <p>Consulta la actividad y los cambios realizados en el sistema</p>
        </div>

    </header>


    <div class="content">

        <!-- SUMMARY -->

        <section class="summary-card">

            <div class="summary-icon">

                <svg viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 6V12L16 15"/>
                </svg>

            </div>

            <div class="summary-info">
                <span>Total de registros de auditoría</span>
                <strong><?= number_format($totalLogs) ?></strong>
            </div>

        </section>


        <!-- FILTERS -->

        <section class="toolbar">

            <form method="GET" action="audit.php" class="filters">

                <div class="search-box">

                    <svg viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="M16 16L21 21"/>
                    </svg>

                    <input
                        type="search"
                        name="search"
                        placeholder="Buscar en el registro..."
                        value="<?= e($search) ?>"
                    >

                </div>


                <select name="entity_type" class="filter-select">

                    <option value="">Todas las entidades</option>

                    <?php foreach ($entityTypes as $entity): ?>

                        <option
                            value="<?= e($entity["entity_type"]) ?>"
                            <?= $entityType === $entity["entity_type"] ? "selected" : "" ?>
                        >
                            <?= e($entity["entity_type"]) ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <select name="action" class="filter-select">

                    <option value="">Todas las acciones</option>

                    <?php foreach ($actions as $auditAction): ?>

                        <option
                            value="<?= e($auditAction["action"]) ?>"
                            <?= $action === $auditAction["action"] ? "selected" : "" ?>
                        >
                            <?= e(actionLabel($auditAction["action"])) ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <button type="submit" class="button">
                    Filtrar
                </button>


                <?php if ($search !== "" || $entityType !== "" || $action !== ""): ?>

                    <a href="audit.php" class="clear-link">
                        Limpiar filtros
                    </a>

                <?php endif; ?>

            </form>

        </section>


        <!-- AUDIT TABLE -->

        <section class="panel">

            <div class="panel-header">

                <h2>Registro de actividad</h2>

                <span>
                    <?= number_format(count($logs)) ?> resultados
                </span>

            </div>


            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Usuario</th>
                            <th>Acción</th>
                            <th>Entidad</th>
                            <th>Detalles</th>
                            <th>Fecha y hora</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if (!empty($logs)): ?>

                            <?php foreach ($logs as $log): ?>

                                <?php

                                    $userName = $log["user_name"] ?? "Usuario eliminado";

                                    $initials = mb_strtoupper(
                                        mb_substr($userName, 0, 2)
                                    );

                                ?>

                                <tr>

                                    <td>

                                        <?php if ($log["user_name"] !== null): ?>

                                            <div class="user-cell">

                                                <div class="user-initial">
                                                    <?= e($initials) ?>
                                                </div>

                                                <?= e($userName) ?>

                                            </div>

                                        <?php else: ?>

                                            <span class="system-user">
                                                <?= e($userName) ?>
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <span class="action-badge <?= e(actionClass($log["action"])) ?>">
                                            <?= e(actionLabel($log["action"])) ?>
                                        </span>

                                    </td>


                                    <td>

                                        <span class="entity-label">
                                            <?= e($log["entity_type"]) ?>
                                        </span>

                                        <?php if ($log["entity_id"] !== null): ?>

                                            <span class="entity-id">
                                                #<?= e($log["entity_id"]) ?>
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>
                                        <div class="details" title="<?= e($log["details"]) ?>">
                                            <?= e($log["details"] ?: "Sin detalles") ?>
                                        </div>
                                    </td>


                                    <td class="date">
                                        <?= e(date(
                                            "d/m/Y H:i",
                                            strtotime($log["created_at"])
                                        )) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="5">

                                    <div class="empty-state">

                                        <strong>No hay registros de auditoría</strong>

                                        <p>
                                            Cuando se registren acciones en el sistema,
                                            aparecerán aquí.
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
                    Mostrando <?= number_format(count($logs)) ?>
                    de <?= number_format($totalLogs) ?> registros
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
