import { useCallback, useEffect, useMemo, useState } from 'react';
import { Plus, Search, Pencil, Trash2, RefreshCw, Save, SlidersHorizontal, UserCog } from 'lucide-react';
import { api } from '../api/client.js';
import { useAuth } from '../context/AuthContext.jsx';
import { useToast } from '../context/ToastContext.jsx';
import { PageHeader, StatCard, RoleBadge, Badge, EmptyState, Modal, Field, Alert } from '../components/ui.jsx';
import { ROLES, ROLE_LABELS, USER_STATUSES, USER_STATUS_LABELS } from '../../shared/constants.js';
import { errorMessages, formatDate, initials } from '../utils/format.js';

const emptyUser = () => ({ name: '', email: '', password: '', role: 'ANALYST', active: true });

export default function Users() {
  const { user: currentUser } = useAuth();
  const { showToast } = useToast();
  const [users, setUsers] = useState([]);
  const [filters, setFilters] = useState({ search: '', role: '', status: '' });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(emptyUser());
  const [formErrors, setFormErrors] = useState([]);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const data = await api('/users');
      setUsers(data.users);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { load(); }, [load]);

  const filtered = useMemo(() => users.filter((u) => {
    const search = filters.search.toLowerCase();
    return (!search || `${u.name} ${u.email}`.toLowerCase().includes(search))
      && (!filters.role || u.role === filters.role)
      && (!filters.status || (filters.status === 'ACTIVE') === Boolean(u.active));
  }), [users, filters]);

  const stats = useMemo(() => ({
    total: users.length,
    ADMIN: users.filter((u) => u.role === 'ADMIN').length,
    ANALYST: users.filter((u) => u.role === 'ANALYST').length,
    VIEWER: users.filter((u) => u.role === 'VIEWER').length,
  }), [users]);

  const openCreate = () => { setEditing(null); setForm(emptyUser()); setFormErrors([]); setFormOpen(true); };
  const openEdit = (user) => { setEditing(user); setForm({ name: user.name, email: user.email, password: '', role: user.role, active: Boolean(user.active) }); setFormErrors([]); setFormOpen(true); };

  const submit = async (event) => {
    event.preventDefault();
    setSaving(true);
    setFormErrors([]);
    try {
      if (editing) await api(`/users/${editing.id}`, { method: 'PUT', body: form });
      else await api('/users', { method: 'POST', body: form });
      showToast(editing ? 'Usuario actualizado.' : 'Usuario creado.');
      setFormOpen(false);
      await load();
    } catch (err) {
      setFormErrors(errorMessages(err));
    } finally {
      setSaving(false);
    }
  };

  const toggle = async (user) => {
    try {
      await api(`/users/${user.id}`, { method: 'PUT', body: { ...user, active: !user.active } });
      showToast(user.active ? 'Usuario desactivado.' : 'Usuario activado.');
      await load();
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  const remove = async (user) => {
    if (!window.confirm(`¿Eliminar al usuario "${user.name}"?`)) return;
    try {
      await api(`/users/${user.id}`, { method: 'DELETE' });
      showToast('Usuario eliminado.');
      await load();
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  return (
    <div className="page">
      <PageHeader breadcrumb="Gestión / Usuarios" title="Usuarios" subtitle="Perfiles de acceso y permisos de la plataforma" actions={<button className="btn btn--primary" onClick={openCreate}><Plus size={17} /> Nuevo usuario</button>} />

      {error && <Alert type="error" title="No se pudo cargar el listado">{error} <button className="btn btn--ghost" onClick={load}><RefreshCw size={15} /> Reintentar</button></Alert>}

      <div className="stats-grid stats-grid--4">
        <StatCard label="Total usuarios" value={stats.total} icon={UserCog} tone="purple" />
        <StatCard label="Administradores" value={stats.ADMIN} tone="red" />
        <StatCard label="Analistas" value={stats.ANALYST} tone="blue" />
        <StatCard label="Visualizadores" value={stats.VIEWER} tone="green" />
      </div>

      <section className="panel">
        <div className="filter-panel">
          <div className="filter-panel__head"><SlidersHorizontal size={17} /><strong>Filtros</strong><button className="btn btn--link" onClick={() => setFilters({ search: '', role: '', status: '' })}>Limpiar</button></div>
          <div className="filter-grid filter-grid--3">
            <label className="field"><span className="field__label">Buscar</span><div className="input-with-icon"><Search size={16} /><input placeholder="Nombre o correo" value={filters.search} onChange={(e) => setFilters({ ...filters, search: e.target.value })} /></div></label>
            <label className="field"><span className="field__label">Perfil</span><select value={filters.role} onChange={(e) => setFilters({ ...filters, role: e.target.value })}><option value="">Todos</option>{ROLES.map((r) => <option key={r} value={r}>{ROLE_LABELS[r]}</option>)}</select></label>
            <label className="field"><span className="field__label">Estado</span><select value={filters.status} onChange={(e) => setFilters({ ...filters, status: e.target.value })}><option value="">Todos</option>{USER_STATUSES.map((s) => <option key={s} value={s}>{USER_STATUS_LABELS[s]}</option>)}</select></label>
          </div>
        </div>
        <div className="table-scroll">
          <table className="table">
            <thead><tr><th>Usuario</th><th>Perfil</th><th>Estado</th><th>Último acceso</th><th>Acciones</th></tr></thead>
            <tbody>
              {loading ? <tr><td colSpan={5} className="table__loading">Cargando usuarios…</td></tr>
                : filtered.length === 0 ? <tr><td colSpan={5}><EmptyState /></td></tr>
                  : filtered.map((u) => (
                    <tr key={u.id}>
                      <td><div className="user-cell"><span className={`avatar avatar--${u.color}`}>{initials(u.name)}</span><div><strong>{u.name}</strong>{currentUser?.id === u.id && <small className="cell-sub">Tú</small>}<small className="cell-sub">{u.email}</small></div></div></td>
                      <td><RoleBadge role={u.role} /></td>
                      <td><Badge tone={u.active ? 'green' : 'slate'} dot>{u.active ? 'Activo' : 'Inactivo'}</Badge></td>
                      <td>{formatDate(u.last_login, true)}</td>
                      <td><div className="row-actions"><button className="btn btn--icon" title="Editar" onClick={() => openEdit(u)}><Pencil size={16} /></button><button className="btn btn--icon" title={u.active ? 'Desactivar' : 'Activar'} onClick={() => toggle(u)}><UserCog size={16} /></button><button className="btn btn--icon btn--danger" title="Eliminar" onClick={() => remove(u)}><Trash2 size={16} /></button></div></td>
                    </tr>
                  ))}
            </tbody>
          </table>
        </div>
        <div className="table-footer">Mostrando {filtered.length} de {users.length} usuarios</div>
      </section>

      <Modal
        open={formOpen}
        title={editing ? `Editar ${editing.name}` : 'Nuevo usuario'}
        subtitle="Los perfiles determinan los permisos en la plataforma"
        onClose={() => setFormOpen(false)}
        footer={<><button className="btn btn--ghost" onClick={() => setFormOpen(false)}>Cancelar</button><button className="btn btn--primary" onClick={submit} disabled={saving}>{saving ? 'Guardando…' : <><Save size={16} /> Guardar</>}</button></>}
      >
        <form onSubmit={submit} className="form-grid">
          {formErrors.length > 0 && <div className="form-errors">{formErrors.map((e, i) => <p key={i}>{e}</p>)}</div>}
          <Field label="Nombre" required><input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} /></Field>
          <Field label="Correo electrónico" required><input type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} /></Field>
          <Field label="Perfil" required><select value={form.role} onChange={(e) => setForm({ ...form, role: e.target.value })}>{ROLES.map((r) => <option key={r} value={r}>{ROLE_LABELS[r]}</option>)}</select></Field>
          <Field label={editing ? 'Nueva contraseña (dejar vacío para mantener)' : 'Contraseña'} required={!editing}><input type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} placeholder={editing ? '••••••••' : 'Mínimo 6 caracteres recomendados'} /></Field>
          <Field label="Estado"><select value={form.active ? 'ACTIVE' : 'INACTIVE'} onChange={(e) => setForm({ ...form, active: e.target.value === 'ACTIVE' })}>{USER_STATUSES.map((s) => <option key={s} value={s}>{USER_STATUS_LABELS[s]}</option>)}</select></Field>
        </form>
      </Modal>
    </div>
  );
}
