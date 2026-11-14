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

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/audit.css">

    <link rel="icon" type="image/svg+xml" href="favicon.svg">
</head>

<body>

<!-- SIDEBAR -->

<?php include_once __DIR__ . "/../components/sidebar.php"?>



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
