<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vulnerabilidades | VulnFollowUp</title>

<link rel="stylesheet" href="css/common.css">
<link rel="stylesheet" href="css/vulnerabilities.css">
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
</head>

<body>

<!-- SIDEBAR -->
<?php include_once __DIR__ . "/../components/sidebar.php"?>


<!-- MAIN -->
<main class="main">

    <header class="header">
        <div>
            <h1>Vulnerabilidades</h1>
            <p>Gestión y seguimiento de vulnerabilidades de seguridad</p>
        </div>

        <button class="primary-button" id="newButton">
            <span>+</span>
            Nueva vulnerabilidad
        </button>
    </header>

    <div class="content">

        <!-- SUMMARY -->
        <section class="stats-grid">

            <article class="stat-card">
                <div class="stat-icon purple">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 8V4M8 5L6 2M16 5L18 2M5 10H2M22 10H19M5 16H2M22 16H19"/>
                        <circle cx="12" cy="13" r="7"/>
                    </svg>
                </div>
                <div class="stat-info">
                    <span>Total</span>
                    <strong id="totalCount">128</strong>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon red">
                    <svg viewBox="0 0 24 24">
                        <path d="M10.3 3.8L2.5 18A2 2 0 0 0 4.3 21H19.7A2 2 0 0 0 21.5 18L13.7 3.8A2 2 0 0 0 10.3 3.8Z"/>
                        <path d="M12 9V14M12 17H12.01"/>
                    </svg>
                </div>
                <div class="stat-info">
                    <span>Críticas</span>
                    <strong id="criticalCount">12</strong>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon orange">
                    <svg viewBox="0 0 24 24">
                        <path d="M10.3 3.8L2.5 18A2 2 0 0 0 4.3 21H19.7A2 2 0 0 0 21.5 18L13.7 3.8A2 2 0 0 0 10.3 3.8Z"/>
                        <path d="M12 9V14M12 17H12.01"/>
                    </svg>
                </div>
                <div class="stat-info">
                    <span>Altas</span>
                    <strong id="highCount">28</strong>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon yellow">
                    <svg viewBox="0 0 24 24">
                        <path d="M10.3 3.8L2.5 18A2 2 0 0 0 4.3 21H19.7A2 2 0 0 0 21.5 18L13.7 3.8A2 2 0 0 0 10.3 3.8Z"/>
                        <path d="M12 9V14M12 17H12.01"/>
                    </svg>
                </div>
                <div class="stat-info">
                    <span>Medias</span>
                    <strong id="mediumCount">46</strong>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon green">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 11V16M12 7H12.01"/>
                    </svg>
                </div>
                <div class="stat-info">
                    <span>Bajas</span>
                    <strong id="lowCount">42</strong>
                </div>
            </article>

        </section>

        <!-- FILTERS -->
        <section class="filter-panel">

            <div class="search-box">
                <svg viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="M16 16L21 21"/>
                </svg>
                <input type="search" id="searchInput"
                    placeholder="Buscar por CVE, título o activo...">
            </div>

            <select class="filter-select" id="severityFilter">
                <option value="">Severidad: Todas</option>
                <option value="Crítica">Crítica</option>
                <option value="Alta">Alta</option>
                <option value="Media">Media</option>
                <option value="Baja">Baja</option>
            </select>

            <select class="filter-select" id="statusFilter">
                <option value="">Estado: Todos</option>
                <option value="Abierta">Abierta</option>
                <option value="Pendiente">Pendiente</option>
                <option value="Resuelta">Resuelta</option>
                <option value="Cerrada">Cerrada</option>
            </select>

            <select class="filter-select" id="assetFilter">
                <option value="">Activo: Todos</option>
                <option value="WEB-01">WEB-01</option>
                <option value="WEB-02">WEB-02</option>
                <option value="APP-01">APP-01</option>
                <option value="APP-02">APP-02</option>
                <option value="SRV-01">SRV-01</option>
                <option value="SRV-02">SRV-02</option>
                <option value="DB-01">DB-01</option>
            </select>

            <button class="filter-button" id="clearFilters">
                Limpiar filtros
            </button>

        </section>

        <!-- TABLE -->
        <section class="table-panel">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th><input type="checkbox" class="checkbox" id="selectAll"></th>
                            <th>CVE</th>
                            <th>Título</th>
                            <th>Activo</th>
                            <th>Severidad</th>
                            <th>Estado</th>
                            <th>Fecha detección</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="vulnerabilityTable"></tbody>
                </table>
            </div>
        </section>

        <!-- PAGINATION -->
        <section class="pagination">
            <span class="results-text" id="resultsText">
                Mostrando 8 resultados
            </span>

            <div class="pagination-controls">
                <select class="page-size" id="pageSize">
                    <option value="8">8 por página</option>
                    <option value="10">10 por página</option>
                    <option value="20">20 por página</option>
                </select>

                <button class="page-button" id="previousPage">‹</button>
                <button class="page-button active" id="currentPage">1</button>
                <button class="page-button" id="nextPage">›</button>
            </div>
        </section>

    </div>
</main>

<!-- MODAL -->
<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <div class="modal-header">
            <h2>Nueva vulnerabilidad</h2>
            <button class="close-modal" id="closeModal">×</button>
        </div>

        <form id="vulnerabilityForm">
            <div class="form-grid">

                <div class="form-group">
                    <label for="cveInput">Identificador CVE *</label>
                    <input id="cveInput" required
                        placeholder="CVE-2025-0009"
                        pattern="CVE-[0-9]{4}-[0-9]{4,}">
                </div>

                <div class="form-group">
                    <label for="titleInput">Título *</label>
                    <input id="titleInput" required
                        placeholder="Nombre de la vulnerabilidad">
                </div>

                <div class="form-group full">
                    <label for="descriptionInput">Descripción</label>
                    <textarea id="descriptionInput"
                        placeholder="Descripción de la vulnerabilidad..."></textarea>
                </div>

                <div class="form-group">
                    <label for="assetInput">Activo *</label>
                    <select id="assetInput" required>
                        <option value="">Seleccionar activo</option>
                        <option>WEB-01</option>
                        <option>WEB-02</option>
                        <option>APP-01</option>
                        <option>APP-02</option>
                        <option>SRV-01</option>
                        <option>SRV-02</option>
                        <option>DB-01</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="severityInput">Severidad *</label>
                    <select id="severityInput" required>
                        <option value="">Seleccionar severidad</option>
                        <option>Crítica</option>
                        <option>Alta</option>
                        <option>Media</option>
                        <option>Baja</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="statusInput">Estado</label>
                    <select id="statusInput">
                        <option>Abierta</option>
                        <option>Pendiente</option>
                        <option>Resuelta</option>
                        <option>Cerrada</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="dateInput">Fecha de detección *</label>
                    <input type="date" id="dateInput" required>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="secondary-button" id="cancelModal">
                    Cancelar
                </button>
                <button type="submit" class="primary-button">
                    Guardar vulnerabilidad
                </button>
            </div>
        </form>
    </div>
</div>

<div class="toast" id="toast"></div>

<script src="js/vulnerabilities.js"></script>
</body>
</html>
