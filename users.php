
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Usuarios | VulnFollowUp</title>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

:root {
    --purple: #5015e8;
    --purple-light: #eee8ff;
    --text: #111827;
    --muted: #64748b;
    --border: #e1e5ed;
    --green: #16a34a;
    --red: #dc2626;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Inter, sans-serif;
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
    padding: 28px 13px 18px;
    display: flex;
    flex-direction: column;
    background: white;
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

.brand svg {
    width: 39px;
    height: 39px;
    color: var(--purple);
}

.brand strong {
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

.nav-link:hover,
.nav-link.active {
    background: var(--purple-light);
    color: var(--purple);
}

.nav-link.active {
    font-weight: 650;
}

.nav-link svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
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

.avatar-admin {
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

.user-info span {
    color: var(--muted);
    font-size: 12px;
}

/* MAIN */

.main {
    margin-left: 302px;
    min-height: 100vh;
}

.header {
    padding: 24px 32px 27px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
}

.header h1 {
    font-size: 37px;
    font-weight: 750;
    letter-spacing: -1.5px;
}

.header p {
    margin-top: 6px;
    color: #344266;
    font-size: 17px;
}

.primary-button {
    height: 46px;
    padding: 0 20px;
    border: none;
    border-radius: 10px;
    background: var(--purple);
    color: white;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 9px;
    white-space: nowrap;
    transition: .2s;
}

.primary-button:hover {
    background: #3e0fc2;
}

.primary-button svg {
    width: 19px;
    height: 19px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
}

/* CONTENT */

.content {
    padding: 0 23px 35px 32px;
    display: flex;
    flex-direction: column;
    gap: 25px;
}

/* SUMMARY */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}

.stat-card {
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 17px;
    min-height: 116px;
}

.stat-icon {
    width: 53px;
    height: 53px;
    border-radius: 15px;
    display: grid;
    place-items: center;
    background: #f1ebff;
    color: var(--purple);
    flex-shrink: 0;
}

.stat-icon.green {
    color: #16a34a;
    background: #e8f9ed;
}

.stat-icon.orange {
    color: #e58a13;
    background: #fff4e5;
}

.stat-icon.blue {
    color: #2563eb;
    background: #eaf1ff;
}

.stat-icon svg {
    width: 26px;
    height: 26px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.stat-label {
    color: #344266;
    font-size: 13px;
    margin-bottom: 7px;
}

.stat-value {
    font-size: 29px;
    font-weight: 750;
    letter-spacing: -.8px;
}

/* TOOLBAR */

.toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.filters {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.search-box {
    position: relative;
    width: 300px;
}

.search-box svg {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    width: 19px;
    height: 19px;
    color: #8792a6;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
}

.search-box input {
    width: 100%;
    height: 43px;
    padding: 0 14px 0 42px;
    border: 1px solid var(--border);
    border-radius: 9px;
    outline: none;
}

.search-box input:focus,
.filters select:focus {
    border-color: var(--purple);
}

.filters select {
    height: 43px;
    padding: 0 35px 0 13px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: white;
    color: #344266;
    outline: none;
}

/* TABLE */

.table-panel {
    border: 1px solid var(--border);
    border-radius: 15px;
    overflow: hidden;
    background: white;
}

.table-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px;
}

.table-heading h2 {
    font-size: 19px;
    letter-spacing: -.4px;
}

.table-heading span {
    color: var(--muted);
    font-size: 13px;
}

.table-wrapper {
    overflow-x: auto;
    padding: 0 22px;
}

table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
    text-align: left;
}

th {
    height: 45px;
    border-bottom: 1px solid var(--border);
    color: #344266;
    font-size: 12px;
    font-weight: 650;
}

td {
    height: 70px;
    border-bottom: 1px solid #e9ecf2;
    font-size: 13px;
}

tbody tr:last-child td {
    border-bottom: none;
}

tbody tr:hover {
    background: #faf9ff;
}

/* USER CELL */

.user-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-avatar {
    width: 39px;
    height: 39px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-size: 12px;
    font-weight: 700;
    color: #5015e8;
    background: #eee8ff;
    flex-shrink: 0;
}

.user-avatar.green {
    color: #15803d;
    background: #dcfce7;
}

.user-avatar.orange {
    color: #b45309;
    background: #ffedd5;
}

.user-avatar.blue {
    color: #1d4ed8;
    background: #dbeafe;
}

.user-name {
    font-weight: 650;
    margin-bottom: 4px;
}

.user-email {
    color: var(--muted);
    font-size: 12px;
}

/* BADGES */

.role-badge,
.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 11px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
}

.role-admin {
    color: #5015e8;
    background: #eee8ff;
}

.role-analyst {
    color: #1d4ed8;
    background: #e8efff;
}

.role-viewer {
    color: #475569;
    background: #eef1f5;
}

.status-active {
    color: #15803d;
    background: #dcfce7;
}

.status-inactive {
    color: #64748b;
    background: #eef1f5;
}

.last-access {
    color: #344266;
    font-size: 12px;
}

/* ACTIONS */

.actions {
    display: flex;
    align-items: center;
    gap: 5px;
}

.icon-button {
    width: 33px;
    height: 33px;
    border: none;
    background: transparent;
    border-radius: 8px;
    display: grid;
    place-items: center;
    color: #64748b;
}

.icon-button:hover {
    background: #f1edff;
    color: var(--purple);
}

.icon-button.delete:hover {
    background: #fff0f0;
    color: var(--red);
}

.icon-button svg {
    width: 17px;
    height: 17px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.empty-state {
    text-align: center;
    padding: 45px 15px;
    color: var(--muted);
}

/* MODAL */

.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, .38);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    z-index: 50;
}

.modal-overlay.show {
    display: flex;
}

.modal {
    width: 100%;
    max-width: 490px;
    background: white;
    border-radius: 17px;
    padding: 27px;
    box-shadow: 0 20px 60px rgba(0,0,0,.15);
    animation: appear .2s ease;
}

@keyframes appear {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 23px;
}

.modal-header h2 {
    font-size: 22px;
}

.close-modal {
    border: none;
    background: none;
    color: #64748b;
    font-size: 25px;
}

.form-group {
    margin-bottom: 17px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 13px;
}

.form-group input,
.form-group select {
    width: 100%;
    height: 45px;
    border: 1px solid var(--border);
    border-radius: 9px;
    padding: 0 12px;
    outline: none;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: var(--purple);
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 24px;
}

.secondary-button {
    height: 44px;
    padding: 0 17px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: white;
    color: #344266;
    font-weight: 600;
}

/* TOAST */

.toast {
    position: fixed;
    right: 25px;
    bottom: 25px;
    z-index: 100;
    padding: 14px 19px;
    border-radius: 10px;
    background: #172033;
    color: white;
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

@media(max-width: 1250px) {
    .sidebar {
        width: 245px;
    }

    .main {
        margin-left: 245px;
    }

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 850px) {
    .toolbar {
        align-items: stretch;
    }

    .filters {
        width: 100%;
    }

    .search-box {
        flex: 1;
        min-width: 200px;
    }
}

@media(max-width: 600px) {
    .sidebar {
        position: static;
        width: 100%;
        padding: 16px;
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
        padding: 22px 17px;
        align-items: flex-start;
        flex-direction: column;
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

    .stats {
        gap: 10px;
    }

    .stat-card {
        padding: 13px;
        gap: 10px;
    }

    .stat-icon {
        width: 42px;
        height: 42px;
    }

    .stat-value {
        font-size: 23px;
    }

    .filters select {
        flex: 1;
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
            <h1>Usuarios</h1>
            <p>Gestiona los usuarios, roles y permisos de la organización</p>
        </div>

        <button class="primary-button" id="newUserButton">
            <svg viewBox="0 0 24 24">
                <path d="M12 5V19M5 12H19"/>
            </svg>
            Nuevo usuario
        </button>
    </header>

    <div class="content">

        <!-- SUMMARY -->

        <section class="stats">

            <article class="stat-card">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="9" cy="8" r="4"/>
                        <path d="M2 21V19C2 15 5 13 9 13C13 13 16 15 16 19V21"/>
                        <path d="M16 4C19 4 21 6 21 9"/>
                    </svg>
                </div>
                <div>
                    <div class="stat-label">Total usuarios</div>
                    <div class="stat-value" id="totalUsers">8</div>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 3L20 6V12C20 17 16 20 12 22C8 20 4 17 4 12V6Z"/>
                        <path d="M9 12L11 14L15 10"/>
                    </svg>
                </div>
                <div>
                    <div class="stat-label">Administradores</div>
                    <div class="stat-value" id="adminUsers">2</div>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon blue">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21V19C4 15 7 13 12 13C17 13 20 15 20 19V21"/>
                    </svg>
                </div>
                <div>
                    <div class="stat-label">Analistas</div>
                    <div class="stat-value" id="analystUsers">4</div>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon green">
                    <svg viewBox="0 0 24 24">
                        <path d="M2 12S6 5 12 5S22 12 22 12S18 19 12 19S2 12 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </div>
                <div>
                    <div class="stat-label">Visualizadores</div>
                    <div class="stat-value" id="viewerUsers">2</div>
                </div>
            </article>

        </section>

        <!-- FILTERS -->

        <section class="toolbar">

            <div class="filters">

                <div class="search-box">
                    <svg viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="M16 16L21 21"/>
                    </svg>
                    <input type="search" id="searchInput"
                        placeholder="Buscar por nombre o email...">
                </div>

                <select id="roleFilter">
                    <option value="">Todos los roles</option>
                    <option value="admin">Administrador</option>
                    <option value="analyst">Analista</option>
                    <option value="viewer">Visualizador</option>
                </select>

                <select id="statusFilter">
                    <option value="">Todos los estados</option>
                    <option value="active">Activo</option>
                    <option value="inactive">Inactivo</option>
                </select>

            </div>

        </section>

        <!-- TABLE -->

        <section class="table-panel">

            <div class="table-heading">
                <h2>Todos los usuarios</h2>
                <span id="resultCount">8 usuarios</span>
            </div>

            <div class="table-wrapper">

                <table>
                    <thead>
                        <tr>
                            <th>USUARIO</th>
                            <th>ROL</th>
                            <th>ESTADO</th>
                            <th>ÚLTIMO ACCESO</th>
                            <th>ACCIONES</th>
                        </tr>
                    </thead>

                    <tbody id="usersTable"></tbody>
                </table>

                <div class="empty-state" id="emptyState" hidden>
                    No se han encontrado usuarios.
                </div>

            </div>

        </section>

    </div>

</main>

<!-- MODAL -->

<div class="modal-overlay" id="userModal">

    <div class="modal">

        <div class="modal-header">
            <h2 id="modalTitle">Nuevo usuario</h2>
            <button class="close-modal" id="closeModal">×</button>
        </div>

        <form id="userForm">

            <input type="hidden" id="userId">

            <div class="form-group">
                <label for="name">Nombre completo</label>
                <input type="text" id="name" required
                    placeholder="Ej. María García">
            </div>

            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" required
                    placeholder="usuario@empresa.com">
            </div>

            <div class="form-group">
                <label for="role">Rol</label>
                <select id="role" required>
                    <option value="admin">Administrador</option>
                    <option value="analyst">Analista</option>
                    <option value="viewer">Visualizador</option>
                </select>
            </div>

            <div class="form-group">
                <label for="status">Estado</label>
                <select id="status">
                    <option value="active">Activo</option>
                    <option value="inactive">Inactivo</option>
                </select>
            </div>

            <div class="modal-actions">
                <button type="button" class="secondary-button" id="cancelModal">
                    Cancelar
                </button>
                <button type="submit" class="primary-button">
                    Guardar usuario
                </button>
            </div>

        </form>

    </div>

</div>

<div class="toast" id="toast"></div>

<script>

// DATOS DE DEMOSTRACIÓN

let users = [
    {
        id: 1,
        name: 'Nicolás San Marcos',
        email: 'nicolas@vulnfollowup.com',
        role: 'admin',
        status: 'active',
        lastAccess: 'Hoy, 09:42',
        color: ''
    },
    {
        id: 2,
        name: 'María García',
        email: 'maria.garcia@empresa.com',
        role: 'admin',
        status: 'active',
        lastAccess: 'Hoy, 08:15',
        color: 'green'
    },
    {
        id: 3,
        name: 'Carlos Rodríguez',
        email: 'carlos.rodriguez@empresa.com',
        role: 'analyst',
        status: 'active',
        lastAccess: 'Hoy, 09:10',
        color: 'blue'
    },
    {
        id: 4,
        name: 'Laura Martínez',
        email: 'laura.martinez@empresa.com',
        role: 'analyst',
        status: 'active',
        lastAccess: 'Ayer, 17:32',
        color: 'orange'
    },
    {
        id: 5,
        name: 'Javier López',
        email: 'javier.lopez@empresa.com',
        role: 'analyst',
        status: 'active',
        lastAccess: 'Ayer, 15:20',
        color: 'green'
    },
    {
        id: 6,
        name: 'Ana Fernández',
        email: 'ana.fernandez@empresa.com',
        role: 'analyst',
        status: 'inactive',
        lastAccess: 'Hace 5 días',
        color: 'orange'
    },
    {
        id: 7,
        name: 'David Sánchez',
        email: 'david.sanchez@empresa.com',
        role: 'viewer',
        status: 'active',
        lastAccess: 'Hoy, 07:50',
        color: 'blue'
    },
    {
        id: 8,
        name: 'Elena Torres',
        email: 'elena.torres@empresa.com',
        role: 'viewer',
        status: 'inactive',
        lastAccess: 'Hace 12 días',
        color: ''
    }
];

const $ = id => document.getElementById(id);

let toastTimer;

const roleNames = {
    admin: 'Administrador',
    analyst: 'Analista',
    viewer: 'Visualizador'
};

// INICIALES

function initials(name) {
    return name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(part => part[0].toUpperCase())
        .join('');
}

// ESCAPAR HTML

function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}

// RENDERIZAR TABLA

function renderUsers() {

    const search = $('searchInput').value.toLowerCase().trim();
    const role = $('roleFilter').value;
    const status = $('statusFilter').value;

    const filtered = users.filter(user => {

        const matchesSearch =
            user.name.toLowerCase().includes(search) ||
            user.email.toLowerCase().includes(search);

        const matchesRole = !role || user.role === role;
        const matchesStatus = !status || user.status === status;

        return matchesSearch && matchesRole && matchesStatus;

    });

    $('usersTable').innerHTML = '';

    filtered.forEach(user => {

        const row = document.createElement('tr');

        row.innerHTML = `
            <td>
                <div class="user-cell">
                    <div class="user-avatar ${escapeHTML(user.color)}">
                        ${escapeHTML(initials(user.name))}
                    </div>
                    <div>
                        <div class="user-name">${escapeHTML(user.name)}</div>
                        <div class="user-email">${escapeHTML(user.email)}</div>
                    </div>
                </div>
            </td>

            <td>
                <span class="role-badge role-${user.role}">
                    ${roleNames[user.role]}
                </span>
            </td>

            <td>
                <span class="status-badge status-${user.status}">
                    ${user.status === 'active' ? 'Activo' : 'Inactivo'}
                </span>
            </td>

            <td>
                <span class="last-access">${escapeHTML(user.lastAccess)}</span>
            </td>

            <td>
                <div class="actions">

                    <button class="icon-button"
                        data-action="edit"
                        data-id="${user.id}"
                        title="Editar usuario">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 20H21"/>
                            <path d="M16.5 3.5A2.1 2.1 0 0 1 19.5 6.5L9 17L5 18L6 14Z"/>
                        </svg>
                    </button>

                    <button class="icon-button"
                        data-action="toggle"
                        data-id="${user.id}"
                        title="${user.status === 'active' ? 'Desactivar' : 'Activar'} usuario">
                        <svg viewBox="0 0 24 24">
                            <path d="${user.status === 'active'
                                ? 'M3 12S6 5 12 5S21 12 21 12S18 19 12 19S3 12 3 12Z'
                                : 'M3 12S6 5 12 5S21 12 21 12S18 19 12 19S3 12 3 12Z'}"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>

                    <button class="icon-button delete"
                        data-action="delete"
                        data-id="${user.id}"
                        title="Eliminar usuario">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 6H21M8 6V4H16V6M19 6L18 20H6L5 6"/>
                            <path d="M10 11V16M14 11V16"/>
                        </svg>
                    </button>

                </div>
            </td>
        `;

        $('usersTable').appendChild(row);

    });

    $('emptyState').hidden = filtered.length !== 0;

    $('resultCount').textContent =
        `${filtered.length} ${filtered.length === 1 ? 'usuario' : 'usuarios'}`;

    updateStats();

}

// ACTUALIZAR TARJETAS

function updateStats() {

    $('totalUsers').textContent = users.length;

    $('adminUsers').textContent =
        users.filter(user => user.role === 'admin').length;

    $('analystUsers').textContent =
        users.filter(user => user.role === 'analyst').length;

    $('viewerUsers').textContent =
        users.filter(user => user.role === 'viewer').length;

}

// BUSCADOR Y FILTROS

$('searchInput').addEventListener('input', renderUsers);
$('roleFilter').addEventListener('change', renderUsers);
$('statusFilter').addEventListener('change', renderUsers);

// ABRIR MODAL

function openModal(user = null) {

    $('userForm').reset();

    $('userId').value = user ? user.id : '';
    $('modalTitle').textContent = user ? 'Editar usuario' : 'Nuevo usuario';

    if (user) {
        $('name').value = user.name;
        $('email').value = user.email;
        $('role').value = user.role;
        $('status').value = user.status;
    } else {
        $('role').value = 'analyst';
        $('status').value = 'active';
    }

    $('userModal').classList.add('show');

    $('name').focus();

}

// CERRAR MODAL

function closeModal() {
    $('userModal').classList.remove('show');
}

$('newUserButton').addEventListener('click', () => openModal());

$('closeModal').addEventListener('click', closeModal);
$('cancelModal').addEventListener('click', closeModal);

$('userModal').addEventListener('click', event => {
    if (event.target === $('userModal')) closeModal();
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeModal();
});

// GUARDAR USUARIO

$('userForm').addEventListener('submit', event => {

    event.preventDefault();

    const id = $('userId').value;
    const email = $('email').value.trim().toLowerCase();

    const duplicate = users.some(user =>
        user.email.toLowerCase() === email &&
        String(user.id) !== id
    );

    if (duplicate) {
        showToast('Ya existe un usuario con ese correo');
        return;
    }

    const data = {
        name: $('name').value.trim(),
        email,
        role: $('role').value,
        status: $('status').value
    };

    if (id) {

        const index = users.findIndex(user => user.id === Number(id));

        if (index !== -1) {
            users[index] = {
                ...users[index],
                ...data
            };
        }

        showToast('Usuario actualizado correctamente');

    } else {

        users.push({
            id: Date.now(),
            ...data,
            lastAccess: 'Nunca',
            color: 'blue'
        });

        showToast('Usuario creado correctamente');

    }

    closeModal();
    renderUsers();

});

// ACCIONES DE TABLA

$('usersTable').addEventListener('click', event => {

    const button = event.target.closest('[data-action]');

    if (!button) return;

    const id = Number(button.dataset.id);
    const action = button.dataset.action;

    const user = users.find(item => item.id === id);

    if (!user) return;

    if (action === 'edit') {
        openModal(user);
        return;
    }

    if (action === 'toggle') {

        const nextStatus =
            user.status === 'active' ? 'inactive' : 'active';

        const confirmation = confirm(
            `¿Quieres ${nextStatus === 'active' ? 'activar' : 'desactivar'} a ${user.name}?`
        );

        if (!confirmation) return;

        user.status = nextStatus;

        showToast(
            nextStatus === 'active'
                ? 'Usuario activado'
                : 'Usuario desactivado'
        );

        renderUsers();
        return;

    }

    if (action === 'delete') {

        const confirmation = confirm(
            `¿Seguro que quieres eliminar a ${user.name}? Esta acción no se puede deshacer.`
        );

        if (!confirmation) return;

        users = users.filter(item => item.id !== id);

        showToast('Usuario eliminado');

        renderUsers();

    }

});

// NOTIFICACIONES

function showToast(message) {

    const toast = $('toast');

    toast.textContent = message;
    toast.classList.add('show');

    clearTimeout(toastTimer);

    toastTimer = setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);

}

// INICIO

renderUsers();

</script>

</body>
</html>
