import { useCallback, useEffect, useMemo, useState } from 'react';
import {
  Plus, Search, SlidersHorizontal, RotateCcw, Download, Eye, Pencil, Trash2,
  MessageSquare, ClipboardCheck, Save, RefreshCw, FileJson, FileText,
  Bug, Flame, AlertTriangle, Gauge, Info,
} from 'lucide-react';
import { api, download } from '../api/client.js';
import { useAuth } from '../context/AuthContext.jsx';
import { useToast } from '../context/ToastContext.jsx';
import {
  PageHeader, StatCard, SeverityBadge, StatusBadge, EmptyState, Pagination, Modal, Field, Alert,
} from '../components/ui.jsx';
import {
  VULN_STATUSES, SEVERITIES, SEVERITY_LABELS, VULN_STATUS_LABELS, VULN_TYPES,
} from '../../shared/constants.js';
import { validateCvss, severityFromScore } from '../../shared/cvss.js';
import { errorMessages, formatDate, todayISO } from '../utils/format.js';

const VECTOR_PRESETS = {
  '3.1': 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H',
  '4.0': 'CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/S:U/C:H/I:H/A:H',
};

const emptyForm = () => ({
  identifier: '', title: '', description: '', type: 'Otro', source: 'NVD',
  published_date: todayISO(), cvss_version: '3.1', vector: VECTOR_PRESETS['3.1'], score: '9.8',
  status: 'ABIERTA', owner: '', due_date: '', assetIds: [],
});

export default function Vulnerabilities() {
  const { hasRole } = useAuth();
  const { showToast } = useToast();
  const canWrite = hasRole('ADMIN', 'ANALYST');
  const canDelete = hasRole('ADMIN');

  const [items, setItems] = useState([]);
  const [assets, setAssets] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [filters, setFilters] = useState({ search: '', severity: '', status: '', assetId: '', owner: '', minScore: '', maxScore: '', sort: 'score_desc' });
  const [page, setPage] = useState(1);
  const [pageSize, setPageSize] = useState(10);
  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(emptyForm());
  const [formErrors, setFormErrors] = useState([]);
  const [saving, setSaving] = useState(false);
  const [detail, setDetail] = useState(null);
  const [remediation, setRemediation] = useState({ status: 'ABIERTA', owner: '', due_date: '', evidence: '', comment: '' });
  const [detailError, setDetailError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const query = new URLSearchParams();
      Object.entries(filters).forEach(([key, value]) => { if (value !== '') query.set(key, value); });
      const [vulnData, assetData] = await Promise.all([
        api(`/vulnerabilities?${query}`),
        api('/assets'),
      ]);
      setItems(vulnData.vulnerabilities);
      setAssets(assetData.assets);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => { load(); }, [load]);
  useEffect(() => { setPage(1); }, [filters, pageSize]);

  const stats = useMemo(() => ({
    total: items.length,
    CRITICA: items.filter((v) => v.severity === 'CRITICA').length,
    ALTA: items.filter((v) => v.severity === 'ALTA').length,
    MEDIA: items.filter((v) => v.severity === 'MEDIA').length,
    BAJA: items.filter((v) => v.severity === 'BAJA').length,
  }), [items]);

  const pageCount = Math.max(1, Math.ceil(items.length / pageSize));
  const visible = items.slice((page - 1) * pageSize, page * pageSize);
  const predictedSeverity = severityFromScore(form.score);
  const cvssCheck = validateCvss({ cvssVersion: form.cvss_version, vector: form.vector, score: form.score });

  const setField = (key, value) => setForm((current) => ({ ...current, [key]: value }));

  const openCreate = () => {
    setEditing(null);
    setForm(emptyForm());
    setFormErrors([]);
    setFormOpen(true);
  };

  const openEdit = async (item) => {
    try {
      const full = await api(`/vulnerabilities/${item.id}`);
      setEditing(full);
      setForm({
        identifier: full.identifier, title: full.title, description: full.description, type: full.type,
        source: full.source, published_date: full.published_date ?? '', cvss_version: full.cvss_version,
        vector: full.vector, score: String(full.score), status: full.status, owner: full.owner ?? '',
        due_date: full.due_date ?? '', assetIds: full.assetIds,
      });
      setFormErrors([]);
      setFormOpen(true);
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  const submitForm = async (event) => {
    event.preventDefault();
    const errors = [];
    if (!form.identifier.trim()) errors.push('El identificador es obligatorio.');
    if (!form.title.trim()) errors.push('El título es obligatorio.');
    if (!form.assetIds.length) errors.push('Selecciona al menos un activo afectado.');
    errors.push(...cvssCheck.errors);
    if (errors.length) { setFormErrors(errors); return; }

    setSaving(true);
    setFormErrors([]);
    const payload = {
      ...form,
      score: Number(form.score),
      severity: predictedSeverity,
      version: editing?.version ?? 1,
      published_date: form.published_date || null,
      due_date: form.due_date || null,
    };
    try {
      if (editing) await api(`/vulnerabilities/${editing.id}`, { method: 'PUT', body: payload });
      else await api('/vulnerabilities', { method: 'POST', body: payload });
      showToast(editing ? 'Vulnerabilidad actualizada correctamente.' : 'Vulnerabilidad registrada correctamente.');
      setFormOpen(false);
      await load();
    } catch (err) {
      setFormErrors(errorMessages(err));
    } finally {
      setSaving(false);
    }
  };

  const openDetail = async (item) => {
    try {
      const full = await api(`/vulnerabilities/${item.id}`);
      setDetail(full);
      setRemediation({
        status: full.status, owner: full.owner ?? '', due_date: full.due_date ?? '',
        evidence: full.evidence ?? '', comment: '',
      });
      setDetailError('');
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  const saveRemediation = async () => {
    setDetailError('');
    try {
      const updated = await api(`/vulnerabilities/${detail.id}/status`, {
        method: 'PATCH',
        body: { ...remediation, dueDate: remediation.due_date, version: detail.version },
      });
      setDetail(updated);
      showToast('Estado de remediación actualizado.');
      await load();
    } catch (err) {
      setDetailError(err.message);
      if (err.payload?.current) setDetail(err.payload.current);
    }
  };

  const addComment = async () => {
    if (!remediation.comment.trim()) return;
    try {
      await api(`/vulnerabilities/${detail.id}/comments`, { method: 'POST', body: { body: remediation.comment } });
      const updated = await api(`/vulnerabilities/${detail.id}`);
      setDetail(updated);
      setRemediation((current) => ({ ...current, comment: '' }));
      showToast('Comentario añadido.');
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  const remove = async (item) => {
    if (!window.confirm(`¿Eliminar la vulnerabilidad ${item.identifier}? Esta acción no se puede deshacer.`)) return;
    try {
      await api(`/vulnerabilities/${item.id}`, { method: 'DELETE' });
      showToast('Vulnerabilidad eliminada.');
      if (detail?.id === item.id) setDetail(null);
      await load();
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  const exportReport = async (format) => {
    try {
      await download(`/reports/vulnerabilities?format=${format}`, `informe-vulnerabilidades.${format}`);
      showToast(`Informe ${format.toUpperCase()} generado.`);
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  const generateHtmlReport = async () => {
    try {
      showToast('Generando informe HTML con un proceso externo…', 'info');
      const generated = await api('/reports/generate', { method: 'POST', body: { format: 'html' } });
      await download(`/reports/generated/${generated.file}`, generated.file);
      showToast(`Informe HTML generado (${generated.count} registros).`);
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  return (
    <div className="page">
      <PageHeader
        breadcrumb="Gestión / Vulnerabilidades"
        title="Vulnerabilidades"
        subtitle="Registro, priorización y seguimiento del ciclo de remediación"
        actions={
          <>
            <button className="btn btn--ghost" onClick={() => exportReport('csv')}><Download size={16} /> Informe CSV</button>
            <button className="btn btn--ghost" onClick={() => exportReport('json')}><FileJson size={16} /> Informe JSON</button>
            <button className="btn btn--ghost" onClick={generateHtmlReport}><FileText size={16} /> Informe HTML</button>
            {canWrite && <button className="btn btn--primary" onClick={openCreate}><Plus size={17} /> Nueva vulnerabilidad</button>}
          </>
        }
      />

      {error && <Alert type="error" title="No se pudo cargar el listado">{error} <button className="btn btn--ghost" onClick={load}><RefreshCw size={15} /> Reintentar</button></Alert>}

      <div className="stats-grid stats-grid--5">
        <StatCard label="Total" value={stats.total} icon={Bug} tone="purple" />
        <StatCard label="Críticas" value={stats.CRITICA} icon={Flame} tone="red" />
        <StatCard label="Altas" value={stats.ALTA} icon={AlertTriangle} tone="orange" />
        <StatCard label="Medias" value={stats.MEDIA} icon={Gauge} tone="yellow" />
        <StatCard label="Bajas" value={stats.BAJA} icon={Info} tone="green" />
      </div>

      <section className="panel">
        <div className="filter-panel">
          <div className="filter-panel__head"><SlidersHorizontal size={17} /><strong>Filtros</strong><button className="btn btn--link" onClick={() => setFilters({ search: '', severity: '', status: '', assetId: '', owner: '', minScore: '', maxScore: '', sort: 'score_desc' })}><RotateCcw size={14} /> Limpiar</button></div>
          <div className="filter-grid">
            <label className="field"><span className="field__label">Buscar</span><div className="input-with-icon"><Search size={16} /><input placeholder="CVE, título o descripción" value={filters.search} onChange={(e) => setFilters({ ...filters, search: e.target.value })} /></div></label>
            <label className="field"><span className="field__label">Severidad</span><select value={filters.severity} onChange={(e) => setFilters({ ...filters, severity: e.target.value })}><option value="">Todas</option>{SEVERITIES.map((s) => <option key={s} value={s}>{SEVERITY_LABELS[s]}</option>)}</select></label>
            <label className="field"><span className="field__label">Estado</span><select value={filters.status} onChange={(e) => setFilters({ ...filters, status: e.target.value })}><option value="">Todos</option>{VULN_STATUSES.map((s) => <option key={s} value={s}>{VULN_STATUS_LABELS[s]}</option>)}</select></label>
            <label className="field"><span className="field__label">Activo</span><select value={filters.assetId} onChange={(e) => setFilters({ ...filters, assetId: e.target.value })}><option value="">Todos</option>{assets.map((a) => <option key={a.id} value={a.id}>{a.name}</option>)}</select></label>
            <label className="field"><span className="field__label">Responsable</span><input placeholder="Nombre" value={filters.owner} onChange={(e) => setFilters({ ...filters, owner: e.target.value })} /></label>
            <label className="field"><span className="field__label">Puntuación mín.</span><input type="number" min="0" max="10" step="0.1" placeholder="0" value={filters.minScore} onChange={(e) => setFilters({ ...filters, minScore: e.target.value })} /></label>
            <label className="field"><span className="field__label">Puntuación máx.</span><input type="number" min="0" max="10" step="0.1" placeholder="10" value={filters.maxScore} onChange={(e) => setFilters({ ...filters, maxScore: e.target.value })} /></label>
            <label className="field"><span className="field__label">Ordenar</span><select value={filters.sort} onChange={(e) => setFilters({ ...filters, sort: e.target.value })}><option value="score_desc">Mayor puntuación</option><option value="score_asc">Menor puntuación</option><option value="date_desc">Fecha más reciente</option><option value="date_asc">Fecha más antigua</option><option value="id_desc">Últimos registros</option></select></label>
          </div>
        </div>

        <div className="table-scroll">
          <table className="table table--vulnerabilities">
            <thead><tr><th>Identificador</th><th>Título / activos</th><th>Severidad</th><th>Estado</th><th>Fecha</th><th>Acciones</th></tr></thead>
            <tbody>
              {loading ? (
                <tr><td colSpan={6} className="table__loading">Cargando vulnerabilidades…</td></tr>
              ) : visible.length === 0 ? (
                <tr><td colSpan={6}><EmptyState /></td></tr>
              ) : visible.map((v) => (
                <tr key={v.id}>
                  <td><strong>{v.identifier}</strong><small className="cell-sub">#{v.id} · {v.type}</small></td>
                  <td className="table__title" title={v.title}>
                    <strong>{v.title}</strong>
                    <small className="cell-sub">{v.assets.map((a) => a.name).join(', ') || 'Sin activos'}</small>
                  </td>
                  <td><SeverityBadge severity={v.severity} /><small className="cell-sub">CVSS {v.score.toFixed(1)}</small></td>
                  <td><StatusBadge status={v.status} /></td>
                  <td>{formatDate(v.published_date)}</td>
                  <td>
                    <div className="row-actions">
                      <button className="btn btn--icon" title="Ver detalle" onClick={() => openDetail(v)}><Eye size={16} /></button>
                      {canWrite && <button className="btn btn--icon" title="Editar" onClick={() => openEdit(v)}><Pencil size={16} /></button>}
                      {canDelete && <button className="btn btn--icon btn--danger" title="Eliminar" onClick={() => remove(v)}><Trash2 size={16} /></button>}
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <Pagination page={page} pageCount={pageCount} pageSize={pageSize} total={items.length} onPage={setPage} onPageSize={setPageSize} />
      </section>

      <Modal
        open={formOpen}
        title={editing ? `Editar ${editing.identifier}` : 'Nueva vulnerabilidad'}
        subtitle={editing ? 'Actualiza la valoración y los activos afectados' : 'La vulnerabilidad se registra en estado ABIERTA'}
        onClose={() => setFormOpen(false)}
        size="modal--wide"
        footer={<>
          <button className="btn btn--ghost" onClick={() => setFormOpen(false)}>Cancelar</button>
          <button className="btn btn--primary" onClick={submitForm} disabled={saving}>{saving ? 'Guardando…' : <><Save size={16} /> Guardar</>}</button>
        </>}
      >
        <form onSubmit={submitForm} className="form-grid">
          {formErrors.length > 0 && <div className="form-errors">{formErrors.map((e, i) => <p key={i}>{e}</p>)}</div>}
          <Field label="Identificador (CVE o interno)" required><input value={form.identifier} onChange={(e) => setField('identifier', e.target.value.toUpperCase())} placeholder="CVE-2026-0001" /></Field>
          <Field label="Título" required><input value={form.title} onChange={(e) => setField('title', e.target.value)} placeholder="Descripción breve del riesgo" /></Field>
          <Field label="Estado inicial"><select value={form.status} onChange={(e) => setField('status', e.target.value)}>{VULN_STATUSES.map((s) => <option key={s} value={s}>{VULN_STATUS_LABELS[s]}</option>)}</select></Field>
          <Field label="Fecha de publicación"><input type="date" value={form.published_date} onChange={(e) => setField('published_date', e.target.value)} /></Field>
          <div className="field--full"><Field label="Descripción"><textarea rows={3} value={form.description} onChange={(e) => setField('description', e.target.value)} placeholder="Explica el riesgo técnico y el impacto potencial" /></Field></div>
          <Field label="Tipo"><select value={form.type} onChange={(e) => setField('type', e.target.value)}>{VULN_TYPES.map((t) => <option key={t}>{t}</option>)}</select></Field>
          <Field label="Origen / referencia"><input value={form.source} onChange={(e) => setField('source', e.target.value)} placeholder="NVD, INCIDENTE-INTERNO-…" /></Field>
          <Field label="Versión CVSS" required><select value={form.cvss_version} onChange={(e) => { const v = e.target.value; setForm((c) => ({ ...c, cvss_version: v, vector: VECTOR_PRESETS[v] })); }}><option value="3.1">CVSS v3.1</option><option value="4.0">CVSS v4.0</option></select></Field>
          <Field label="Puntuación Base" required error={cvssCheck.errors.find((e) => e.includes('puntuación'))}><input type="number" min="0" max="10" step="0.1" value={form.score} onChange={(e) => setField('score', e.target.value)} /></Field>
          <div className="field--full"><Field label="Vector Base" required hint="El vector debe corresponder a la versión seleccionada" error={cvssCheck.errors.find((e) => e.includes('vector'))}><input value={form.vector} onChange={(e) => setField('vector', e.target.value)} /></Field></div>
          <Field label="Severidad (calculada)"><div className="readonly-field"><SeverityBadge severity={predictedSeverity} /><span>{predictedSeverity ? `${SEVERITY_LABELS[predictedSeverity]} · coherente con la puntuación` : 'Introduce una puntuación válida'}</span></div></Field>
          <Field label="Responsable"><input value={form.owner} onChange={(e) => setField('owner', e.target.value)} placeholder="Persona que gestionará la remediación" /></Field>
          <Field label="Fecha objetivo"><input type="date" value={form.due_date} onChange={(e) => setField('due_date', e.target.value)} /></Field>
          <div className="field--full">
            <span className="field__label">Activos afectados <em>*</em></span>
            <div className="checkbox-grid">
              {assets.map((a) => (
                <label key={a.id} className="checkbox-item">
                  <input type="checkbox" checked={form.assetIds.includes(a.id)} onChange={(e) => setField('assetIds', e.target.checked ? [...form.assetIds, a.id] : form.assetIds.filter((id) => id !== a.id))} />
                  <span>{a.name}</span>
                </label>
              ))}
            </div>
          </div>
        </form>
      </Modal>

      <Modal
        open={Boolean(detail)}
        title={detail?.identifier ?? 'Detalle'}
        subtitle={detail?.title}
        onClose={() => setDetail(null)}
        size="modal--wide"
        footer={<button className="btn btn--ghost" onClick={() => setDetail(null)}>Cerrar</button>}
      >
        {detail && (
          <div className="detail-layout">
            <div className="detail-main">
              <div className="detail-badges"><SeverityBadge severity={detail.severity} /><StatusBadge status={detail.status} /><span className="badge badge--neutral">CVSS {detail.score.toFixed(1)}</span></div>
              <h3>Descripción</h3>
              <p className="detail-text">{detail.description || 'Sin descripción.'}</p>
              <h3>Datos CVSS</h3>
              <dl className="detail-list">
                <div><dt>Versión</dt><dd>v{detail.cvss_version}</dd></div>
                <div><dt>Puntuación Base</dt><dd>{detail.score.toFixed(1)}</dd></div>
                <div><dt>Severidad</dt><dd>{SEVERITY_LABELS[detail.severity]}</dd></div>
                <div><dt>Origen</dt><dd>{detail.source || '—'}</dd></div>
              </dl>
              <code className="vector-code">{detail.vector}</code>
              <h3>Activos afectados</h3>
              <div className="chip-row">{detail.assets.map((a) => <span key={a.id} className="chip">{a.name}</span>)}</div>
              {detail.evidence && <><h3>Evidencia de remediación</h3><p className="evidence-text">{detail.evidence}</p></>}
              <h3><MessageSquare size={16} /> Comentarios</h3>
              {detail.comments.length === 0 ? <p className="muted">Todavía no hay comentarios.</p> : (
                <ul className="comment-list">
                  {detail.comments.map((c) => <li key={c.id}><div><strong>{c.author}</strong><small>{formatDate(c.created_at, true)}</small></div><p>{c.body}</p></li>)}
                </ul>
              )}
              {hasRole('ADMIN', 'ANALYST') && <div className="comment-form"><input placeholder="Añadir un comentario de seguimiento…" value={remediation.comment} onChange={(e) => setRemediation({ ...remediation, comment: e.target.value })} /><button className="btn btn--ghost" onClick={addComment}>Añadir</button></div>}
            </div>
            <aside className="detail-side">
              <h3><ClipboardCheck size={16} /> Remediación</h3>
              {detailError && <Alert type="error">{detailError}</Alert>}
              <Field label="Estado"><select value={remediation.status} onChange={(e) => setRemediation({ ...remediation, status: e.target.value })} disabled={!canWrite}>{VULN_STATUSES.map((s) => <option key={s} value={s}>{VULN_STATUS_LABELS[s]}</option>)}</select></Field>
              <Field label="Responsable"><input value={remediation.owner} onChange={(e) => setRemediation({ ...remediation, owner: e.target.value })} disabled={!canWrite} /></Field>
              <Field label="Fecha objetivo"><input type="date" value={remediation.due_date} onChange={(e) => setRemediation({ ...remediation, due_date: e.target.value })} disabled={!canWrite} /></Field>
              <Field label="Evidencia breve"><textarea rows={4} value={remediation.evidence} onChange={(e) => setRemediation({ ...remediation, evidence: e.target.value })} disabled={!canWrite} placeholder="Acción realizada, ticket, commit o captura de la corrección" /></Field>
              {canWrite && <button className="btn btn--primary btn--block" onClick={saveRemediation}><Save size={16} /> Guardar remediación</button>}
              <p className="muted small">Versión del registro: {detail.version}. Si otra persona modifica el registro, se detectará el conflicto.</p>
            </aside>
          </div>
        )}
      </Modal>
    </div>
  );
}
