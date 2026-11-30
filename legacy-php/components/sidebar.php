<?php
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$activePage = $activePage ?? $currentScript;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUser = $_SESSION['user'] ?? [
    'id' => 1,
    'name' => 'Nicolás San Marcos',
    'email' => 'admin@vulnfollowup.com',
    'role' => 'admin',
    'role_label' => 'Administrador',
    'avatar' => 'NS',
    'color' => 'purple'
];

$userRole = $currentUser['role'] ?? 'admin';
?>
<aside class="sidebar">

    <div class="brand">

        <svg class="brand-logo" viewBox="0 0 40 40">
            <path
                d="M20 3L34 9V18C34 27 28 33 20 37C12 33 6 27 6 18V9L20 3Z"
                stroke="currentColor"
                stroke-width="4"
                fill="none"
            />
        </svg>

        <span class="brand-name">VulnFollowUp</span>

    </div>

    <nav class="nav-menu">

        <a href="dashboard.php" class="nav-link <?= ($activePage === 'dashboard.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24">
                <path d="M3 10.5L12 3L21 10.5V21H14V14H10V21H3Z"/>
            </svg>
            Dashboard
        </a>

        <a href="vulnerabilities.php" class="nav-link <?= ($activePage === 'vulnerabilities.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24">
                <path d="M12 8V4M8 5L6 2M16 5L18 2M5 10H2M22 10H19M5 16H2M22 16H19M8 20L6 22M16 20L18 22"/>
                <circle cx="12" cy="13" r="7"/>
                <circle cx="9.5" cy="12" r=".5"/>
                <circle cx="14.5" cy="12" r=".5"/>
            </svg>
            Vulnerabilidades
        </a>

        <a href="assets.php" class="nav-link <?= ($activePage === 'assets.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24">
                <rect x="3" y="3" width="18" height="8" rx="2"/>
                <rect x="3" y="13" width="18" height="8" rx="2"/>
                <path d="M7 7H7.01M7 17H7.01"/>
            </svg>
            Activos
        </a>

        <a href="providers.php" class="nav-link <?= ($activePage === 'providers.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24">
                <rect x="3" y="7" width="18" height="14" rx="1"/>
                <path d="M8 7V3H16V7M7 11H9M7 15H9M15 11H17M15 15H17M10 21V17H14V21"/>
            </svg>
            Proveedores TIC
        </a>

        <a href="import.php" class="nav-link <?= ($activePage === 'import.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24">
                <path d="M12 16V3M7 8L12 3L17 8M4 15V20H20V15"/>
            </svg>
            Importar datos
        </a>

        <div class="nav-separator"></div>

        <a href="users.php" class="nav-link <?= ($activePage === 'users.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24">
                <circle cx="9" cy="8" r="4"/>
                <path d="M2 21V19C2 15 5 13 9 13C13 13 16 15 16 19V21M17 4C20 4 22 6 22 9C22 11 21 12 19 13M19 16C21 17 22 18 22 21"/>
            </svg>
            Usuarios
        </a>

        <a href="audit.php" class="nav-link <?= ($activePage === 'audit.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <path d="M12 6V12L16 15"/>
            </svg>
            Auditoría
        </a>

        <a href="settings.php" class="nav-link <?= ($activePage === 'settings.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="3"/>
                <path d="M19.4 15A1.7 1.7 0 0 0 20 17L18 20L15 19.5A1.7 1.7 0 0 0 13.5 21H10.5A1.7 1.7 0 0 0 9 19.5L6 20L4 17A1.7 1.7 0 0 0 4.6 15L3 12L4.6 9A1.7 1.7 0 0 0 4 7L6 4L9 4.5A1.7 1.7 0 0 0 10.5 3H13.5A1.7 1.7 0 0 0 15 4.5L18 4L20 7A1.7 1.7 0 0 0 19.4 9L21 12Z"/>
            </svg>
            Configuración
        </a>

    </nav>

    <div class="sidebar-user-container">
        <div class="sidebar-user">
            <div class="user-avatar <?= htmlspecialchars($currentUser['color'] ?? '') ?>">
                <?= htmlspecialchars($currentUser['avatar'] ?? 'AD') ?>
            </div>

            <div class="user-info">
                <strong><?= htmlspecialchars($currentUser['name'] ?? 'Administrador') ?></strong>
                <span class="user-role-badge role-<?= htmlspecialchars($currentUser['role'] ?? 'admin') ?>">
                    <?= htmlspecialchars($currentUser['role_label'] ?? 'Administrador') ?>
                </span>
            </div>

            <a href="logout.php" class="sidebar-logout" title="Cerrar sesión">
                <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" fill="none" stroke-width="2">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </a>
        </div>

        <div class="role-switcher-banner">
            <span>Rol: <strong><?= htmlspecialchars(ucfirst($currentUser['role'] ?? 'admin')) ?></strong></span>
            <a href="login.php" title="Cambiar a otro rol">Cambiar rol ⇄</a>
        </div>
    </div>

</aside>
