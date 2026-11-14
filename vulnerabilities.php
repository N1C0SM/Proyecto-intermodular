
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vulnerabilidades | VulnFollowUp</title>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

:root {
    --purple: #5015e8;
    --purple-light: #f0eaff;
    --text: #111827;
    --muted: #64748b;
    --border: #e1e5ed;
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

button, input, select {
    font: inherit;
}

button {
    cursor: pointer;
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
    padding: 24px 27px 28px 37px;
}

.header h1 {
    font-size: 37px;
    font-weight: 750;
    letter-spacing: -1.5px;
}

.header p {
    margin-top: 5px;
    color: #475569;
    font-size: 17px;
}

.primary-button {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 46px;
    padding: 0 20px;
    border: 0;
    border-radius: 11px;
    background: var(--purple);
    color: white;
    font-weight: 600;
    transition: .2s;
}

.primary-button:hover {
    background: #3e0fc2;
    transform: translateY(-1px);
}

.primary-button span {
    font-size: 21px;
}

/* CONTENT */

.content {
    padding: 0 22px 30px 27px;
    display: flex;
    flex-direction: column;
    gap: 27px;
}

/* SUMMARY CARDS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 16px;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 15px;
    min-height: 101px;
    padding: 14px 16px;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: white;
}

.stat-icon {
    flex: 0 0 55px;
    width: 55px;
    height: 55px;
    display: grid;
    place-items: center;
    border-radius: 14px;
}

.stat-icon svg {
    width: 27px;
    height: 27px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
}

.stat-icon.purple {
    color: var(--purple);
    background: #f3efff;
}

.stat-icon.red {
    color: #ef2929;
    background: #fff0f0;
}

.stat-icon.orange {
    color: #f97316;
    background: #fff1e9;
}

.stat-icon.yellow {
    color: #eab308;
    background: #fff9e8;
}

.stat-icon.green {
    color: #16a34a;
    background: #eaf9ef;
}

.stat-info {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.stat-info span {
    color: #29354b;
    font-size: 13px;
}

.stat-info strong {
    font-size: 27px;
    font-weight: 750;
    letter-spacing: -.8px;
}

/* FILTERS */

.filter-panel {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: #fff;
}

.search-box {
    position: relative;
    flex: 1;
    min-width: 180px;
}

.search-box svg {
    position: absolute;
    top: 50%;
    left: 15px;
    width: 19px;
    height: 19px;
    transform: translateY(-50%);
    stroke: #475569;
    fill: none;
    stroke-width: 2;
    pointer-events: none;
}

.search-box input {
    width: 100%;
    height: 44px;
    padding: 0 14px 0 43px;
    border: 1px solid #dce1eb;
    border-radius: 10px;
    outline: none;
    color: var(--text);
}

.search-box input:focus,
.filter-select:focus {
    border-color: var(--purple);
    box-shadow: 0 0 0 3px rgba(80,21,232,.08);
}

.search-box input::placeholder {
    color: #8490a5;
}

.filter-select {
    min-width: 150px;
    height: 44px;
    padding: 0 12px;
    border: 1px solid #dce1eb;
    border-radius: 10px;
    background: #fff;
    color: #172033;
    outline: none;
}

.filter-button {
    display: flex;
    align-items: center;
    gap: 9px;
    height: 44px;
    padding: 0 15px;
    border: 1px solid #dce1eb;
    border-radius: 10px;
    background: #f8f9fc;
    color: #172033;
    white-space: nowrap;
}

.filter-button svg {
    width: 18px;
    height: 18px;
    stroke: currentColor;
    fill: none;
    stroke-width: 1.8;
}

/* TABLE */

.table-panel {
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: white;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
    text-align: left;
    white-space: nowrap;
}

thead {
    background: #fff;
}

th {
    height: 49px;
    padding: 0 13px;
    border-bottom: 1px solid var(--border);
    color: #475569;
    font-size: 12px;
    font-weight: 650;
}

td {
    height: 47px;
    padding: 0 13px;
    border-bottom: 1px solid #e9ecf2;
    color: #17191f;
    font-size: 12px;
}

tbody tr:last-child td {
    border-bottom: 0;
}

tbody tr:hover {
    background: #faf9ff;
}

.checkbox {
    width: 17px;
    height: 17px;
    accent-color: var(--purple);
    cursor: pointer;
}

.cve-id {
    color: var(--purple);
    font-weight: 600;
}

.asset-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.asset-cell svg {
    width: 20px;
    height: 20px;
    color: #475569;
    stroke: currentColor;
    fill: none;
    stroke-width: 1.8;
}

.badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 74px;
    padding: 6px 10px;
    border-radius: 9px;
    font-size: 11px;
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
    color: #b77900;
}

.badge.low {
    background: #d8f7e2;
    color: #15803d;
}

.badge.open {
    background: #e8efff;
    color: #2446c5;
}

.badge.pending {
    background: #fff4cf;
    color: #946200;
}

.badge.resolved {
    background: #d8f7e2;
    color: #15803d;
}

.badge.closed {
    background: #edf0f5;
    color: #475569;
}

/* ACTIONS */

.actions {
    display: flex;
    align-items: center;
    gap: 13px;
}

.icon-button {
    display: grid;
    place-items: center;
    width: 22px;
    height: 28px;
    border: 0;
    background: transparent;
    color: #34435f;
    transition: .2s;
}

.icon-button:hover {
    color: var(--purple);
}

.icon-button.delete:hover {
    color: #dc2626;
}

.icon-button svg {
    width: 19px;
    height: 19px;
    stroke: currentColor;
    stroke-width: 1.9;
    fill: none;
}

/* PAGINATION */

.pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 18px 5px;
}

.results-text {
    color: #475569;
    font-size: 13px;
}

.pagination-controls {
    display: flex;
    align-items: center;
    gap: 8px;
}

.page-size {
    height: 42px;
    min-width: 145px;
    margin-right: 32px;
    padding: 0 12px;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: white;
    color: #172033;
}

.page-button {
    width: 40px;
    height: 40px;
    display: grid;
    place-items: center;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: white;
    color: #172033;
}

.page-button:hover {
    border-color: var(--purple);
    color: var(--purple);
}

.page-button.active {
    border-color: var(--purple);
    background: var(--purple);
    color: white;
}

.page-button:disabled {
    opacity: .4;
    cursor: not-allowed;
}

/* MODAL */

.modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 50;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 23, 42, .42);
}

.modal-overlay.show {
    display: flex;
}

.modal {
    width: 100%;
    max-width: 560px;
    max-height: 90vh;
    overflow-y: auto;
    padding: 27px;
    border-radius: 16px;
    background: white;
    box-shadow: 0 20px 60px rgba(0,0,0,.15);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.modal-header h2 {
    font-size: 21px;
    letter-spacing: -.5px;
}

.close-modal {
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 8px;
    background: #f1f2f6;
    font-size: 20px;
    color: #475569;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 17px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    color: #344054;
    font-size: 12px;
    font-weight: 600;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    min-height: 43px;
    padding: 10px 12px;
    border: 1px solid #dce1eb;
    border-radius: 9px;
    outline: none;
    background: white;
}

.form-group textarea {
    min-height: 85px;
    resize: vertical;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--purple);
}

.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 25px;
}

.secondary-button {
    min-height: 43px;
    padding: 0 17px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: white;
    color: #344054;
}

.toast {
    position: fixed;
    right: 25px;
    bottom: 25px;
    z-index: 100;
    padding: 14px 19px;
    border-radius: 10px;
    background: #172033;
    color: white;
    box-shadow: 0 5px 20px rgba(0,0,0,.15);
    opacity: 0;
    transform: translateY(10px);
    pointer-events: none;
    transition: .25s;
}

.toast.show {
    opacity: 1;
    transform: translateY(0);
}

/* RESPONSIVE */

@media (max-width: 1300px) {
    .sidebar {
        width: 245px;
    }

    .main {
        margin-left: 245px;
    }

    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }

    .filter-panel {
        flex-wrap: wrap;
    }

    .search-box {
        flex-basis: 100%;
    }
}

@media (max-width: 850px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .header {
        align-items: flex-start;
        gap: 15px;
    }

    .header h1 {
        font-size: 30px;
    }

    .header p {
        font-size: 13px;
    }

    .pagination {
        align-items: flex-start;
        flex-direction: column;
    }

    .page-size {
        margin-right: 5px;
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
        flex-direction: column;
        padding: 22px 17px;
    }

    .content {
        padding: 0 14px 25px;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .stat-card {
        padding: 12px;
        gap: 10px;
    }

    .stat-icon {
        width: 42px;
        height: 42px;
        flex-basis: 42px;
    }

    .stat-info strong {
        font-size: 23px;
    }

    .filter-panel {
        align-items: stretch;
        flex-direction: column;
    }

    .filter-select,
    .filter-button {
        width: 100%;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .pagination-controls {
        flex-wrap: wrap;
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

<script>
// ======================================================
// DATOS DE DEMOSTRACIÓN
// Sustituir posteriormente por datos de la base de datos.
// ======================================================

let vulnerabilities = [
    {cve:'CVE-2025-0001',title:'Remote Code Execution',asset:'WEB-01',severity:'Crítica',status:'Abierta',date:'2025-01-31'},
    {cve:'CVE-2025-0002',title:'SQL Injection',asset:'APP-02',severity:'Alta',status:'Pendiente',date:'2025-01-30'},
    {cve:'CVE-2025-0003',title:'Cross-Site Scripting (XSS)',asset:'WEB-01',severity:'Media',status:'Abierta',date:'2025-01-29'},
    {cve:'CVE-2025-0004',title:'Privilege Escalation',asset:'SRV-01',severity:'Alta',status:'Pendiente',date:'2025-01-28'},
    {cve:'CVE-2025-0005',title:'Information Disclosure',asset:'DB-01',severity:'Baja',status:'Resuelta',date:'2025-01-27'},
    {cve:'CVE-2025-0006',title:'Insecure Configuration',asset:'SRV-02',severity:'Media',status:'Abierta',date:'2025-01-26'},
    {cve:'CVE-2025-0007',title:'Path Traversal',asset:'WEB-02',severity:'Alta',status:'Abierta',date:'2025-01-25'},
    {cve:'CVE-2025-0008',title:'Denial of Service (DoS)',asset:'APP-01',severity:'Baja',status:'Cerrada',date:'2025-01-24'},
    {cve:'CVE-2025-0009',title:'Broken Authentication',asset:'APP-02',severity:'Crítica',status:'Abierta',date:'2025-01-23'},
    {cve:'CVE-2025-0010',title:'Sensitive Data Exposure',asset:'DB-01',severity:'Media',status:'Pendiente',date:'2025-01-22'},
    {cve:'CVE-2025-0011',title:'Security Misconfiguration',asset:'SRV-01',severity:'Baja',status:'Resuelta',date:'2025-01-21'},
    {cve:'CVE-2025-0012',title:'XML External Entity',asset:'WEB-02',severity:'Alta',status:'Abierta',date:'2025-01-20'}
];

let currentPage = 1;
let pageSize = 8;
let selectedIds = new Set();

const tableBody = document.getElementById('vulnerabilityTable');
const searchInput = document.getElementById('searchInput');
const severityFilter = document.getElementById('severityFilter');
const statusFilter = document.getElementById('statusFilter');
const assetFilter = document.getElementById('assetFilter');

// ======================================================
// HELPERS
// ======================================================

function escapeHTML(value) {
    return String(value).replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}

function severityClass(severity) {
    return {
        'Crítica':'critical',
        'Alta':'high',
        'Media':'medium',
        'Baja':'low'
    }[severity] || '';
}

function statusClass(status) {
    return {
        'Abierta':'open',
        'Pendiente':'pending',
        'Resuelta':'resolved',
        'Cerrada':'closed'
    }[status] || '';
}

function formatDate(date) {
    if (!date) return '—';
    const [year, month, day] = date.split('-');
    return `${day} ene ${year}`;
}

function getFilteredData() {
    const search = searchInput.value.trim().toLowerCase();

    return vulnerabilities.filter(v => {
        const matchesSearch =
            v.cve.toLowerCase().includes(search) ||
            v.title.toLowerCase().includes(search) ||
            v.asset.toLowerCase().includes(search);

        const matchesSeverity =
            !severityFilter.value || v.severity === severityFilter.value;

        const matchesStatus =
            !statusFilter.value || v.status === statusFilter.value;

        const matchesAsset =
            !assetFilter.value || v.asset === assetFilter.value;

        return matchesSearch &&
            matchesSeverity &&
            matchesStatus &&
            matchesAsset;
    });
}

// ======================================================
// TABLE
// ======================================================

function renderTable() {
    const filtered = getFilteredData();
    const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));

    currentPage = Math.min(currentPage, totalPages);

    const start = (currentPage - 1) * pageSize;
    const pageData = filtered.slice(start, start + pageSize);

    tableBody.innerHTML = '';

    if (pageData.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="8" style="text-align:center;padding:35px;color:#64748b">
                    No se encontraron vulnerabilidades.
                </td>
            </tr>`;
    }

    pageData.forEach(v => {
        const row = document.createElement('tr');

        row.innerHTML = `
            <td>
                <input type="checkbox" class="checkbox row-checkbox"
                    data-cve="${escapeHTML(v.cve)}"
                    ${selectedIds.has(v.cve) ? 'checked' : ''}>
            </td>
            <td class="cve-id">${escapeHTML(v.cve)}</td>
            <td>${escapeHTML(v.title)}</td>
            <td>
                <div class="asset-cell">
                    ${assetIcon(v.asset)}
                    ${escapeHTML(v.asset)}
                </div>
            </td>
            <td><span class="badge ${severityClass(v.severity)}">${escapeHTML(v.severity)}</span></td>
            <td><span class="badge ${statusClass(v.status)}">${escapeHTML(v.status)}</span></td>
            <td>${formatDate(v.date)}</td>
            <td>
                <div class="actions">
                    <button class="icon-button" title="Ver" data-action="view" data-cve="${escapeHTML(v.cve)}">
                        ${eyeIcon()}
                    </button>
                    <button class="icon-button" title="Editar" data-action="edit" data-cve="${escapeHTML(v.cve)}">
                        ${editIcon()}
                    </button>
                    <button class="icon-button delete" title="Eliminar" data-action="delete" data-cve="${escapeHTML(v.cve)}">
                        ${trashIcon()}
                    </button>
                </div>
            </td>
        `;

        tableBody.appendChild(row);
    });

    document.getElementById('resultsText').textContent =
        `Mostrando ${pageData.length} de ${filtered.length} resultados`;

    document.getElementById('currentPage').textContent = currentPage;
    document.getElementById('previousPage').disabled = currentPage === 1;
    document.getElementById('nextPage').disabled = currentPage >= totalPages;

    updateSelectAll(pageData);
    updateCounters();
}

function assetIcon(asset) {
    const database = asset.startsWith('DB');
    const laptop = asset.startsWith('WEB');

    if (database) {
        return `<svg viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5V19C4 21 20 21 20 19V5M4 12C4 14 20 14 20 12"/></svg>`;
    }

    if (laptop) {
        return `<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M2 21H22L20 18H4Z"/></svg>`;
    }

    return `<svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="8" rx="2"/><rect x="3" y="13" width="18" height="8" rx="2"/><path d="M7 7H7.01M7 17H7.01"/></svg>`;
}

function eyeIcon() {
    return `<svg viewBox="0 0 24 24"><path d="M2 12S5.5 5 12 5S22 12 22 12S18.5 19 12 19S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>`;
}

function editIcon() {
    return `<svg viewBox="0 0 24 24"><path d="M12 20H21"/><path d="M16.5 3.5A2.1 2.1 0 0 1 19.5 6.5L8 18L4 20L6 16Z"/></svg>`;
}

function trashIcon() {
    return `<svg viewBox="0 0 24 24"><path d="M3 6H21M8 6V4H16V6M19 6L18 21H6L5 6M10 11V17M14 11V17"/></svg>`;
}

// ======================================================
// COUNTERS
// ======================================================

function updateCounters() {
    document.getElementById('totalCount').textContent = vulnerabilities.length;

    document.getElementById('criticalCount').textContent =
        vulnerabilities.filter(v => v.severity === 'Crítica').length;

    document.getElementById('highCount').textContent =
        vulnerabilities.filter(v => v.severity === 'Alta').length;

    document.getElementById('mediumCount').textContent =
        vulnerabilities.filter(v => v.severity === 'Media').length;

    document.getElementById('lowCount').textContent =
        vulnerabilities.filter(v => v.severity === 'Baja').length;
}

// ======================================================
// FILTER EVENTS
// ======================================================

[searchInput, severityFilter, statusFilter, assetFilter].forEach(input => {
    input.addEventListener('input', () => {
        currentPage = 1;
        renderTable();
    });
});

document.getElementById('clearFilters').addEventListener('click', () => {
    searchInput.value = '';
    severityFilter.value = '';
    statusFilter.value = '';
    assetFilter.value = '';
    currentPage = 1;
    renderTable();
});

// ======================================================
// PAGINATION
// ======================================================

document.getElementById('pageSize').addEventListener('change', e => {
    pageSize = Number(e.target.value);
    currentPage = 1;
    renderTable();
});

document.getElementById('previousPage').addEventListener('click', () => {
    if (currentPage > 1) {
        currentPage--;
        renderTable();
    }
});

document.getElementById('nextPage').addEventListener('click', () => {
    const totalPages = Math.ceil(getFilteredData().length / pageSize);

    if (currentPage < totalPages) {
        currentPage++;
        renderTable();
    }
});

// ======================================================
// CHECKBOXES
// ======================================================

function updateSelectAll(pageData) {
    const selectAll = document.getElementById('selectAll');

    selectAll.checked =
        pageData.length > 0 &&
        pageData.every(v => selectedIds.has(v.cve));

    selectAll.indeterminate =
        pageData.some(v => selectedIds.has(v.cve)) &&
        !selectAll.checked;
}

document.getElementById('selectAll').addEventListener('change', e => {
    const filtered = getFilteredData();
    const start = (currentPage - 1) * pageSize;
    const pageData = filtered.slice(start, start + pageSize);

    pageData.forEach(v => {
        if (e.target.checked) selectedIds.add(v.cve);
        else selectedIds.delete(v.cve);
    });

    renderTable();
});

tableBody.addEventListener('change', e => {
    if (e.target.classList.contains('row-checkbox')) {
        const cve = e.target.dataset.cve;

        if (e.target.checked) selectedIds.add(cve);
        else selectedIds.delete(cve);

        renderTable();
    }
});

// ======================================================
// ROW ACTIONS
// ======================================================

tableBody.addEventListener('click', e => {
    const button = e.target.closest('[data-action]');
    if (!button) return;

    const cve = button.dataset.cve;
    const vulnerability = vulnerabilities.find(v => v.cve === cve);

    if (!vulnerability) return;

    if (button.dataset.action === 'view') {
        alert(
            `Vulnerabilidad: ${vulnerability.cve}\n` +
            `Título: ${vulnerability.title}\n` +
            `Activo: ${vulnerability.asset}\n` +
            `Severidad: ${vulnerability.severity}\n` +
            `Estado: ${vulnerability.status}`
        );
    }

    if (button.dataset.action === 'edit') {
        openModal(vulnerability);
    }

    if (button.dataset.action === 'delete') {
        if (confirm(`¿Quieres eliminar ${cve}?`)) {
            vulnerabilities = vulnerabilities.filter(v => v.cve !== cve);
            selectedIds.delete(cve);
            renderTable();
            showToast('Vulnerabilidad eliminada');
        }
    }
});

// ======================================================
// MODAL
// ======================================================

const modalOverlay = document.getElementById('modalOverlay');
const form = document.getElementById('vulnerabilityForm');

let editingCve = null;

function openModal(vulnerability = null) {
    form.reset();
    editingCve = vulnerability ? vulnerability.cve : null;

    document.querySelector('.modal-header h2').textContent =
        vulnerability ? 'Editar vulnerabilidad' : 'Nueva vulnerabilidad';

    if (vulnerability) {
        document.getElementById('cveInput').value = vulnerability.cve;
        document.getElementById('titleInput').value = vulnerability.title;
        document.getElementById('assetInput').value = vulnerability.asset;
        document.getElementById('severityInput').value = vulnerability.severity;
        document.getElementById('statusInput').value = vulnerability.status;
        document.getElementById('dateInput').value = vulnerability.date;
    } else {
        document.getElementById('dateInput').value =
            new Date().toISOString().slice(0, 10);
    }

    modalOverlay.classList.add('show');
}

function closeModal() {
    modalOverlay.classList.remove('show');
    editingCve = null;
    form.reset();
}

document.getElementById('newButton').addEventListener('click', () => {
    openModal();
});

document.getElementById('closeModal').addEventListener('click', closeModal);
document.getElementById('cancelModal').addEventListener('click', closeModal);

modalOverlay.addEventListener('click', e => {
    if (e.target === modalOverlay) closeModal();
});

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeModal();
});

// ======================================================
// SAVE
// ======================================================

form.addEventListener('submit', e => {
    e.preventDefault();

    const cve = document.getElementById('cveInput').value.trim().toUpperCase();

    const newVulnerability = {
        cve,
        title: document.getElementById('titleInput').value.trim(),
        asset: document.getElementById('assetInput').value,
        severity: document.getElementById('severityInput').value,
        status: document.getElementById('statusInput').value,
        date: document.getElementById('dateInput').value
    };

    const duplicate = vulnerabilities.some(v =>
        v.cve === cve && v.cve !== editingCve
    );

    if (duplicate) {
        showToast('Ese identificador CVE ya existe');
        return;
    }

    if (editingCve) {
        const index = vulnerabilities.findIndex(v => v.cve === editingCve);
        if (index !== -1) vulnerabilities[index] = newVulnerability;
        showToast('Vulnerabilidad actualizada');
    } else {
        vulnerabilities.unshift(newVulnerability);
        showToast('Vulnerabilidad añadida');
    }

    closeModal();

    searchInput.value = '';
    severityFilter.value = '';
    statusFilter.value = '';
    assetFilter.value = '';
    currentPage = 1;

    renderTable();
});

// ======================================================
// TOAST
// ======================================================

let toastTimeout;

function showToast(message) {
    const toast = document.getElementById('toast');
    toast.textContent = message;
    toast.classList.add('show');

    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => {
        toast.classList.remove('show');
    }, 2500);
}

// INITIAL RENDER
renderTable();
</script>

</body>
</html>
