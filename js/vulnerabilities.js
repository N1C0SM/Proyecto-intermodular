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
