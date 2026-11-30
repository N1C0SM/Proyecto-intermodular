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
