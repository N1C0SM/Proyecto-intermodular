import { useCallback, useEffect, useState } from 'react';
import { Plus, Search, RotateCcw, Pencil, Trash2, RefreshCw, Save, SlidersHorizontal, Boxes, ShieldCheck, ShieldAlert } from 'lucide-react';
import { api } from '../api/client.js';
import { useAuth } from '../context/AuthContext.jsx';
import { useToast } from '../context/ToastContext.jsx';
import { PageHeader, StatCard, StatusBadge, EmptyState, Modal, Field, Alert } from '../components/ui.jsx';
import { ASSET_STATUSES, ASSET_STATUS_LABELS, ASSET_TYPES, ENVIRONMENTS } from '../../shared/constants.js';
import { errorMessages, formatNumber } from '../utils/format.js';

const emptyAsset = () => ({ name: '', type: 'API', owner: '', environment: 'Producción', status: 'ACTIVO' });

export default function Assets() {
  const { hasRole } = useAuth();
  const { showToast } = useToast();
  const canWrite = hasRole('ADMIN', 'ANALYST');
  const canDelete = hasRole('ADMIN');

  const [data, setData] = useState({ assets: [], types: [], statuses: [], total: 0 });
  const [filters, setFilters] = useState({ search: '', type: '', status: '' });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(emptyAsset());
  const [formErrors, setFormErrors] = useState([]);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const query = new URLSearchParams();
      Object.entries(filters).forEach(([key, value]) => { if (value) query.set(key, value); });
      setData(await api(`/assets?${query}`));
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => { load(); }, [load]);

  const openCreate = () => { setEditing(null); setForm(emptyAsset()); setFormErrors([]); setFormOpen(true); };
  const openEdit = (asset) => { setEditing(asset); setForm({ name: asset.name, type: asset.type, owner: asset.owner, environment: asset.environment, status: asset.status }); setFormErrors([]); setFormOpen(true); };

  const submit = async (event) => {
    event.preventDefault();
    setSaving(true);
    setFormErrors([]);
    try {
      if (editing) await api(`/assets/${editing.id}`, { method: 'PUT', body: form });
      else await api('/assets', { method: 'POST', body: form });
      showToast(editing ? 'Activo actualizado correctamente.' : 'Activo registrado correctamente.');
      setFormOpen(false);
      await load();
    } catch (err) {
      setFormErrors(errorMessages(err));
    } finally {
      setSaving(false);
    }
  };

  const remove = async (asset) => {
    if (!window.confirm(`¿Eliminar el activo "${asset.name}"? Se desvinculará de vulnerabilidades y proveedores.`)) return;
    try {
      await api(`/assets/${asset.id}`, { method: 'DELETE' });
      showToast('Activo eliminado.');
      await load();
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  return (
    <div className="page">
      <PageHeader
        breadcrumb="Gestión / Activos"
        title="Activos"
        subtitle="Inventario de sistemas, aplicaciones y servicios monitorizados"
        actions={canWrite && <button className="btn btn--primary" onClick={openCreate}><Plus size={17} /> Nuevo activo</button>}
      />

      {error && <Alert type="error" title="No se pudo cargar el inventario">{error} <button className="btn btn--ghost" onClick={load}><RefreshCw size={15} /> Reintentar</button></Alert>}

      <div className="stats-grid stats-grid--3">
        <StatCard label="Activos registrados" value={formatNumber(data.total)} icon={Boxes} tone="purple" />
        <StatCard label="Activos activos" value={formatNumber(data.assets.filter((a) => a.status === 'ACTIVO').length)} icon={ShieldCheck} tone="green" />
        <StatCard label="Con vulnerabilidades" value={formatNumber(data.assets.filter((a) => a.vulnerabilityCount > 0).length)} icon={ShieldAlert} tone="red" />
      </div>

      <section className="panel">
        <div className="filter-panel">
          <div className="filter-panel__head"><SlidersHorizontal size={17} /><strong>Filtros</strong><button className="btn btn--link" onClick={() => setFilters({ search: '', type: '', status: '' })}><RotateCcw size={14} /> Limpiar</button></div>
          <div className="filter-grid filter-grid--3">
            <label className="field"><span className="field__label">Buscar</span><div className="input-with-icon"><Search size={16} /><input placeholder="Nombre, tipo o responsable" value={filters.search} onChange={(e) => setFilters({ ...filters, search: e.target.value })} /></div></label>
            <label className="field"><span className="field__label">Tipo</span><select value={filters.type} onChange={(e) => setFilters({ ...filters, type: e.target.value })}><option value="">Todos</option>{(data.types.length ? data.types : ASSET_TYPES).map((t) => <option key={t}>{t}</option>)}</select></label>
            <label className="field"><span className="field__label">Estado</span><select value={filters.status} onChange={(e) => setFilters({ ...filters, status: e.target.value })}><option value="">Todos</option>{(data.statuses.length ? data.statuses : ASSET_STATUSES).map((s) => <option key={s} value={s}>{ASSET_STATUS_LABELS[s] ?? s}</option>)}</select></label>
          </div>
        </div>
        <div className="table-scroll">
          <table className="table">
            <thead><tr><th>Activo</th><th>Tipo</th><th>Responsable</th><th>Entorno</th><th>Vulnerabilidades</th><th>Estado</th>{canWrite && <th>Acciones</th>}</tr></thead>
            <tbody>
              {loading ? <tr><td colSpan={7} className="table__loading">Cargando activos…</td></tr>
                : data.assets.length === 0 ? <tr><td colSpan={7}><EmptyState message="No hay activos que coincidan con los filtros." /></td></tr>
                  : data.assets.map((a) => (
                    <tr key={a.id}>
                      <td><strong>{a.name}</strong><small className="cell-sub">#{a.id}</small></td>
                      <td>{a.type}</td>
                      <td>{a.owner}</td>
                      <td>{a.environment}</td>
                      <td><span className={`count-pill ${a.vulnerabilityCount ? 'count-pill--alert' : ''}`}>{a.vulnerabilityCount}</span></td>
                      <td><StatusBadge status={a.status} kind="assetStatus" /></td>
                      {canWrite && <td><div className="row-actions"><button className="btn btn--icon" title="Editar" onClick={() => openEdit(a)}><Pencil size={16} /></button>{canDelete && <button className="btn btn--icon btn--danger" title="Eliminar" onClick={() => remove(a)}><Trash2 size={16} /></button>}</div></td>}
                    </tr>
                  ))}
            </tbody>
          </table>
        </div>
        <div className="table-footer">Mostrando {data.assets.length} de {data.total} activos</div>
      </section>

      <Modal
        open={formOpen}
        title={editing ? `Editar ${editing.name}` : 'Nuevo activo'}
        subtitle="Nombre, tipo, responsable, entorno y estado"
        onClose={() => setFormOpen(false)}
        footer={<><button className="btn btn--ghost" onClick={() => setFormOpen(false)}>Cancelar</button><button className="btn btn--primary" onClick={submit} disabled={saving}>{saving ? 'Guardando…' : <><Save size={16} /> Guardar</>}</button></>}
      >
        <form onSubmit={submit} className="form-grid">
          {formErrors.length > 0 && <div className="form-errors">{formErrors.map((e, i) => <p key={i}>{e}</p>)}</div>}
          <div className="field--full"><Field label="Nombre" required><input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} placeholder="p. ej. API de pagos" /></Field></div>
          <Field label="Tipo" required><select value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })}>{ASSET_TYPES.map((t) => <option key={t}>{t}</option>)}</select></Field>
          <Field label="Responsable" required><input value={form.owner} onChange={(e) => setForm({ ...form, owner: e.target.value })} placeholder="Nombre de la persona responsable" /></Field>
          <Field label="Entorno" required><select value={form.environment} onChange={(e) => setForm({ ...form, environment: e.target.value })}>{ENVIRONMENTS.map((env) => <option key={env}>{env}</option>)}</select></Field>
          <Field label="Estado" required><select value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>{ASSET_STATUSES.map((s) => <option key={s} value={s}>{ASSET_STATUS_LABELS[s]}</option>)}</select></Field>
        </form>
      </Modal>
    </div>
  );
}
