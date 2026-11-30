<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | VulnFollowUp</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/login.css">
    <link rel="icon" type="image/svg+xml" href="favicon.ico">
</head>

<body class="login-page">

<div class="login-container">

    <div class="login-brand">
        <svg class="login-logo" viewBox="0 0 40 40">
            <path
                d="M20 3L34 9V18C34 27 28 33 20 37C12 33 6 27 6 18V9L20 3Z"
                stroke="currentColor"
                stroke-width="3.5"
                fill="none"
            />
        </svg>
        <h1>VulnFollowUp</h1>
        <p>Plataforma de Gestión y Seguimiento de Vulnerabilidades</p>
    </div>

    <div class="login-card">

        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-error">
                <span>⚠️</span>
                <span><?= e($errorMessage) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success">
                <span>✓</span>
                <span><?= e($successMessage) ?></span>
            </div>
        <?php endif; ?>

        <div class="section-label">
            Acceso Rápido por Rol <span>1-click demo</span>
        </div>

        <div class="role-cards">
            <?php foreach ($demoRoles as $key => $demo): ?>
                <a href="login.php?role=<?= e($key) ?>" class="role-card" title="Entrar como <?= e($demo['role_label']) ?>">
                    <div class="role-avatar <?= e($demo['color']) ?>">
                        <?= e($demo['avatar']) ?>
                    </div>
                    <div class="role-details">
                        <div class="role-details-header">
                            <span class="role-name"><?= e($demo['name']) ?></span>
                            <span class="role-tag <?= e($demo['color']) ?>"><?= e($demo['badge']) ?></span>
                        </div>
                        <div class="role-desc"><?= e($demo['description']) ?></div>
                    </div>
                    <div class="role-action-arrow">→</div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="login-divider">o inicia sesión manualmente</div>

        <form method="POST" action="login.php" class="login-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="form-group">
                <label for="role">Rol de acceso</label>
                <select name="role" id="role" class="form-select" required>
                    <option value="admin">Administrador (Control total)</option>
                    <option value="analyst">Analista (Remediación técnica)</option>
                    <option value="viewer">Visualizador (Solo lectura)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    class="form-input"
                    placeholder="ejemplo@vulnfollowup.com"
                    value="admin@vulnfollowup.com"
                >
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input
                    type="password"
                    name="password"
                    id="password"
                    class="form-input"
                    placeholder="••••••••"
                    value="password123"
                >
            </div>

            <button type="submit" class="btn-primary">
                Iniciar Sesión con este Rol →
            </button>
        </form>

    </div>

    <div class="login-footer-info">
        VulnFollowUp · Sistema RBAC con roles de Administrador, Analista y Visualizador
    </div>

</div>

<script>
    // Al cambiar de rol en el select, actualizar el email por defecto para facilitar pruebas
    const roleSelect = document.getElementById('role');
    const emailInput = document.getElementById('email');

    const roleEmails = {
        admin: 'admin@vulnfollowup.com',
        analyst: 'analista@vulnfollowup.com',
        viewer: 'viewer@vulnfollowup.com'
    };

    if (roleSelect && emailInput) {
        roleSelect.addEventListener('change', () => {
            emailInput.value = roleEmails[roleSelect.value] || '';
        });
    }
</script>

</body>
</html>
