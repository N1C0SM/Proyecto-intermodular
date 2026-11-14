<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Usuarios | VulnFollowUp</title>

<link rel="stylesheet" href="css/common.css">
<link rel="stylesheet" href="css/users.css">
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
</head>

<body>

<!-- SIDEBAR -->

<?php include_once __DIR__ . "/../components/sidebar.php"?>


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

<script src="js/users.js"></script>
</body>
</html>
