import { useCallback, useEffect, useState } from 'react';
import { Plus, Search, RotateCcw, Pencil, Trash2, RefreshCw, Save, FileBarChart, Building2, AlertTriangle, CalendarClock, SlidersHorizontal } from 'lucide-react';
import { api } from '../api/client.js';
import { useAuth } from '../context/AuthContext.jsx';
import { useToast } from '../context/ToastContext.jsx';
import { PageHeader, StatCard, CriticalityBadge, StatusBadge, Badge, EmptyState, Modal, Field, Alert } from '../components/ui.jsx';
import { CRITICALITIES, CRITICALITY_LABELS, PROVIDER_STATUSES, PROVIDER_STATUS_LABELS } from '../../shared/constants.js';
import { errorMessages, formatDate } from '../utils/format.js';

const emptyProvider = () => ({ name: '', service: '', criticality: 'MEDIUM', contract_reference: '', review_date: '', contact_name: '', contact_email: '', status: 'ACTIVE', assetIds: [] });

export default function Providers() {
  const { hasRole } = useAuth();
  const { showToast } = useToast();
  const canEdit = hasRole('ADMIN');

  const [data, setData] = useState({ providers: [], total: 0 });
  const [assets, setAssets] = useState([]);
  const [filters, setFilters] = useState({ search: '', criticality: '' });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(emptyProvider());
  const [formErrors, setFormErrors] = useState([]);
  const [saving, setSaving] = useState(false);
  const [report, setReport] = useState(null);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const query = new URLSearchParams();
      Object.entries(filters).forEach(([key, value]) => { if (value) query.set(key, value); });
      const [providerData, assetData] = await Promise.all([api(`/providers?${query}`), api('/assets')]);
      setData(providerData);
      setAssets(assetData.assets);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => { load(); }, [load]);

  const openCreate = () => { setEditing(null); setForm(emptyProvider()); setFormErrors([]); setFormOpen(true); };
  const openEdit = (provider) => {
    setEditing(provider);
    setForm({
      name: provider.name, service: provider.service, criticality: provider.criticality,
      contract_reference: provider.contract_reference ?? '', review_date: provider.review_date ?? '',
      contact_name: provider.contact_name ?? '', contact_email: provider.contact_email ?? '',
      status: provider.status, assetIds: provider.assetIds,
    });
    setFormErrors([]);
    setFormOpen(true);
  };

  const submit = async (event) => {
    event.preventDefault();
    setSaving(true);
    setFormErrors([]);
    try {
      if (editing) await api(`/providers/${editing.id}`, { method: 'PUT', body: form });
      else await api('/providers', { method: 'POST', body: form });
      showToast(editing ? 'Proveedor actualizado.' : 'Proveedor registrado.');
      setFormOpen(false);
      await load();
    } catch (err) {
      setFormErrors(errorMessages(err));
    } finally {
      setSaving(false);
    }
  };

  const remove = async (provider) => {
    if (!window.confirm(`¿Eliminar el proveedor "${provider.name}"?`)) return;
    try {
      await api(`/providers/${provider.id}`, { method: 'DELETE' });
      showToast('Proveedor eliminado.');
      await load();
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  const openReport = async () => {
    try {
      setReport(await api('/reports/providers'));
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  const openProviderReport = async (provider) => {
    try {
      const data = await api(`/providers/${provider.id}/report`);
      setReport({ providers: [{ ...data, assets: data.assetNames, reviewDate: data.review_date }] });
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  const summary = {
    total: data.total,
    critical: data.providers.filter((p) => p.criticality === 'CRITICAL').length,
    overdue: data.providers.filter((p) => p.overdue).length,
    pending: data.providers.reduce((sum, p) => sum + p.pendingCount, 0),
  };

  return (
    <div className="page">
      <PageHeader
        breadcrumb="Gestión empresarial / Proveedores TIC"
        title="Proveedores TIC"
        subtitle="Registro DORA de proveedores, contratos y activos vinculados"
        actions={<>
          <button className="btn btn--ghost" onClick={openReport}><FileBarChart size={16} /> Informe por proveedor</button>
          {canEdit && <button className="btn btn--primary" onClick={openCreate}><Plus size={17} /> Nuevo proveedor</button>}
        </>}
      />

      {error && <Alert type="error" title="No se pudo cargar el registro">{error} <button className="btn btn--ghost" onClick={load}><RefreshCw size={15} /> Reintentar</button></Alert>}

      <div className="stats-grid stats-grid--4">
        <StatCard label="Proveedores" value={summary.total} icon={Building2} tone="purple" />
        <StatCard label="Críticos" value={summary.critical} icon={AlertTriangle} tone="red" />
        <StatCard label="Revisiones vencidas" value={summary.overdue} icon={CalendarClock} tone="orange" />
        <StatCard label="Vulnerabilidades pendientes" value={summary.pending} tone="blue" />
      </div>

      <section className="panel">
        <div className="filter-panel">
          <div className="filter-panel__head"><SlidersHorizontal size={17} /><strong>Filtros</strong><button className="btn btn--link" onClick={() => setFilters({ search: '', criticality: '' })}><RotateCcw size={14} /> Limpiar</button></div>
          <div className="filter-grid filter-grid--3">
            <label className="field"><span className="field__label">Buscar</span><div className="input-with-icon"><Search size={16} /><input placeholder="Proveedor, servicio o contacto" value={filters.search} onChange={(e) => setFilters({ ...filters, search: e.target.value })} /></div></label>
            <label className="field"><span className="field__label">Criticidad</span><select value={filters.criticality} onChange={(e) => setFilters({ ...filters, criticality: e.target.value })}><option value="">Todas</option>{CRITICALITIES.map((c) => <option key={c} value={c}>{CRITICALITY_LABELS[c]}</option>)}</select></label>
          </div>
        </div>
        <div className="table-scroll">
          <table className="table table--providers">
            <thead><tr><th>Proveedor</th><th>Servicio</th><th>Criticidad</th><th>Activos vinculados</th><th>Pendientes</th><th>Revisión</th><th>Estado</th><th>Informes</th></tr></thead>
            <tbody>
              {loading ? <tr><td colSpan={8} className="table__loading">Cargando proveedores…</td></tr>
                : data.providers.length === 0 ? <tr><td colSpan={8}><EmptyState message="No hay proveedores que coincidan con los filtros." /></td></tr>
                  : data.providers.map((p) => (
                    <tr key={p.id}>
                      <td><strong>{p.name}</strong><small className="cell-sub">{p.contact_name} · {p.contact_email}</small></td>
                      <td>{p.service}<small className="cell-sub">{p.contract_reference || 'Sin contrato'}</small></td>
                      <td><CriticalityBadge criticality={p.criticality} /></td>
                      <td className="table__truncate" title={p.assetNames}>{p.assetNames || '—'}</td>
                      <td><span className={`count-pill ${p.pendingCount ? 'count-pill--alert' : ''}`}>{p.pendingCount}</span>{p.criticalPendingCount > 0 && <small className="cell-sub cell-sub--danger">{p.criticalPendingCount} críticas</small>}</td>
                      <td className={p.overdue ? 'overdue' : ''}>{formatDate(p.review_date)}{p.overdue && <small className="cell-sub cell-sub--danger">Vencida</small>}</td>
                      <td><StatusBadge status={p.status} kind="providerStatus" /></td>
                      <td><div className="row-actions"><button className="btn btn--icon" title="Informe del proveedor" onClick={() => openProviderReport(p)}><FileBarChart size={16} /></button>{canEdit && <><button className="btn btn--icon" title="Editar" onClick={() => openEdit(p)}><Pencil size={16} /></button><button className="btn btn--icon btn--danger" title="Eliminar" onClick={() => remove(p)}><Trash2 size={16} /></button></>}</div></td>
                    </tr>
                  ))}
            </tbody>
          </table>
        </div>
        <div className="table-footer">Mostrando {data.providers.length} de {data.total} proveedores</div>
      </section>

      <Modal
        open={formOpen}
        title={editing ? `Editar ${editing.name}` : 'Nuevo proveedor'}
        subtitle="Datos del proveedor, contrato y activos vinculados"
        onClose={() => setFormOpen(false)}
        size="modal--wide"
        footer={<><button className="btn btn--ghost" onClick={() => setFormOpen(false)}>Cancelar</button><button className="btn btn--primary" onClick={submit} disabled={saving}>{saving ? 'Guardando…' : <><Save size={16} /> Guardar</>}</button></>}
      >
        <form onSubmit={submit} className="form-grid">
          {formErrors.length > 0 && <div className="form-errors">{formErrors.map((e, i) => <p key={i}>{e}</p>)}</div>}
          <Field label="Nombre" required><input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} /></Field>
          <Field label="Servicio" required><input value={form.service} onChange={(e) => setForm({ ...form, service: e.target.value })} placeholder="p. ej. Infraestructura cloud" /></Field>
          <Field label="Criticidad" required><select value={form.criticality} onChange={(e) => setForm({ ...form, criticality: e.target.value })}>{CRITICALITIES.map((c) => <option key={c} value={c}>{CRITICALITY_LABELS[c]}</option>)}</select></Field>
          <Field label="Estado"><select value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>{PROVIDER_STATUSES.map((s) => <option key={s} value={s}>{PROVIDER_STATUS_LABELS[s]}</option>)}</select></Field>
          <Field label="Referencia de contrato"><input value={form.contract_reference} onChange={(e) => setForm({ ...form, contract_reference: e.target.value })} /></Field>
          <Field label="Fecha de revisión"><input type="date" value={form.review_date} onChange={(e) => setForm({ ...form, review_date: e.target.value })} /></Field>
          <Field label="Persona de contacto"><input value={form.contact_name} onChange={(e) => setForm({ ...form, contact_name: e.target.value })} /></Field>
          <Field label="Correo de contacto"><input type="email" value={form.contact_email} onChange={(e) => setForm({ ...form, contact_email: e.target.value })} /></Field>
          <div className="field--full">
            <span className="field__label">Activos vinculados</span>
            <div className="checkbox-grid">
              {assets.map((a) => (
                <label key={a.id} className="checkbox-item">
                  <input type="checkbox" checked={form.assetIds.includes(a.id)} onChange={(e) => setForm({ ...form, assetIds: e.target.checked ? [...form.assetIds, a.id] : form.assetIds.filter((id) => id !== a.id) })} />
                  <span>{a.name}</span>
                </label>
              ))}
            </div>
          </div>
        </form>
      </Modal>

      <Modal
        open={Boolean(report)}
        title="Informe de vulnerabilidades pendientes por proveedor"
        subtitle="Evidencia DORA: dependencias TIC con riesgos abiertos"
        onClose={() => setReport(null)}
        size="modal--wide"
        footer={<button className="btn btn--ghost" onClick={() => setReport(null)}>Cerrar</button>}
      >
        {report && <div className="report-list">
          {report.providers.map((p) => (
            <section key={p.id} className="report-block">
              <div className="report-block__head"><h3>{p.name}</h3><CriticalityBadge criticality={p.criticality} />{p.atRisk && <Badge tone="red">En riesgo</Badge>}<span className="muted">{p.service}</span></div>
              <p className="muted small">Activos: {p.assets || '—'} · Pendientes: {p.pendingCount} ({p.criticalPendingCount} críticas) · Revisión: {formatDate(p.reviewDate)}</p>
              {p.pendingVulnerabilities.length === 0 ? <p className="small">Sin vulnerabilidades pendientes.</p> : (
                <div className="table-scroll"><table className="table table--compact"><thead><tr><th>ID</th><th>Título</th><th>Severidad</th><th>Puntuación</th><th>Responsable</th></tr></thead><tbody>{p.pendingVulnerabilities.map((v) => <tr key={v.identifier}><td>{v.identifier}</td><td>{v.title}</td><td>{v.severity}</td><td>{v.score.toFixed(1)}</td><td>{v.owner || '—'}</td></tr>)}</tbody></table></div>
              )}
            </section>
          ))}
        </div>}
      </Modal>
    </div>
  );
}
