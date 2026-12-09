import { useCallback, useEffect, useState } from 'react';
import { Search, RotateCcw, ScrollText, SlidersHorizontal, RefreshCw } from 'lucide-react';
import { api } from '../api/client.js';
import { useToast } from '../context/ToastContext.jsx';
import { PageHeader, StatCard, Badge, EmptyState, Alert } from '../components/ui.jsx';
import { errorMessages, formatDate, initials } from '../utils/format.js';

const ACTION_LABELS = {
  CREATE: 'Creación', UPDATE: 'Actualización', DELETE: 'Eliminación', LOGIN: 'Inicio de sesión',
  LOGOUT: 'Cierre de sesión', IMPORT: 'Importación',
};
const ACTION_TONES = {
  CREATE: 'green', UPDATE: 'blue', DELETE: 'red', LOGIN: 'purple', LOGOUT: 'slate', IMPORT: 'orange',
};
const ENTITY_LABELS = {
  VULNERABILIDAD: 'Vulnerabilidad', ACTIVO: 'Activo', PROVEEDOR: 'Proveedor', USUARIO: 'Usuario',
  CONFIGURACIÓN: 'Configuración', COMENTARIO: 'Comentario', INFORME: 'Informe',
};

export default function Audit() {
  const { showToast } = useToast();
  const [data, setData] = useState({ logs: [], total: 0, entityTypes: [], actions: [] });
  const [filters, setFilters] = useState({ search: '', entity_type: '', action: '' });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const query = new URLSearchParams();
      Object.entries(filters).forEach(([key, value]) => { if (value) query.set(key, value); });
      setData(await api(`/audit?${query}`));
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => { load(); }, [load]);

  const exportJson = () => {
    const blob = new Blob([JSON.stringify(data.logs, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'auditoria-vulnfollowup.json';
    link.click();
    URL.revokeObjectURL(url);
    showToast('Registro de auditoría exportado.');
  };

  return (
    <div className="page">
      <PageHeader breadcrumb="Gestión / Auditoría" title="Auditoría" subtitle="Trazabilidad de altas, cambios, importaciones y accesos" actions={<button className="btn btn--ghost" onClick={exportJson}>Exportar JSON</button>} />

      {error && <Alert type="error" title="No se pudo cargar la auditoría">{error} <button className="btn btn--ghost" onClick={load}><RefreshCw size={15} /> Reintentar</button></Alert>}

      <div className="stats-grid stats-grid--3">
        <StatCard label="Eventos registrados" value={data.total} icon={ScrollText} tone="purple" />
        <StatCard label="Acciones distintas" value={data.actions.length || new Set(data.logs.map((l) => l.action)).size} tone="blue" />
        <StatCard label="Entidades afectadas" value={data.entityTypes.length || new Set(data.logs.map((l) => l.entity_type)).size} tone="green" />
      </div>

      <section className="panel">
        <div className="filter-panel">
          <div className="filter-panel__head"><SlidersHorizontal size={17} /><strong>Filtros</strong><button className="btn btn--link" onClick={() => setFilters({ search: '', entity_type: '', action: '' })}><RotateCcw size={14} /> Limpiar</button></div>
          <div className="filter-grid filter-grid--3">
            <label className="field"><span className="field__label">Buscar</span><div className="input-with-icon"><Search size={16} /><input placeholder="Usuario, entidad o detalle" value={filters.search} onChange={(e) => setFilters({ ...filters, search: e.target.value })} /></div></label>
            <label className="field"><span className="field__label">Entidad</span><select value={filters.entity_type} onChange={(e) => setFilters({ ...filters, entity_type: e.target.value })}><option value="">Todas</option>{(data.entityTypes.length ? data.entityTypes : ['VULNERABILIDAD', 'ACTIVO', 'PROVEEDOR', 'USUARIO']).map((t) => <option key={t} value={t}>{ENTITY_LABELS[t] ?? t}</option>)}</select></label>
            <label className="field"><span className="field__label">Acción</span><select value={filters.action} onChange={(e) => setFilters({ ...filters, action: e.target.value })}><option value="">Todas</option>{(data.actions.length ? data.actions : ['CREATE', 'UPDATE', 'DELETE', 'LOGIN', 'IMPORT']).map((a) => <option key={a} value={a}>{ACTION_LABELS[a] ?? a}</option>)}</select></label>
          </div>
        </div>
        <div className="table-scroll">
          <table className="table table--audit">
            <thead><tr><th>Usuario</th><th>Acción</th><th>Entidad</th><th>Detalles</th><th>Fecha y hora</th></tr></thead>
            <tbody>
              {loading ? <tr><td colSpan={5} className="table__loading">Cargando eventos…</td></tr>
                : data.logs.length === 0 ? <tr><td colSpan={5}><EmptyState message="No hay eventos que coincidan con los filtros." /></td></tr>
                  : data.logs.map((log) => (
                    <tr key={log.id}>
                      <td><div className="user-cell"><span className="avatar avatar--small">{initials(log.user_name ?? 'Sistema')}</span><strong>{log.user_name ?? 'Usuario eliminado'}</strong></div></td>
                      <td><Badge tone={ACTION_TONES[log.action] ?? 'neutral'}>{ACTION_LABELS[log.action] ?? log.action}</Badge></td>
                      <td>{ENTITY_LABELS[log.entity_type] ?? log.entity_type}{log.entity_id ? <small className="cell-sub">#{log.entity_id}</small> : null}</td>
                      <td className="table__details" title={log.details}>{log.details || '—'}</td>
                      <td className="table__date">{formatDate(log.created_at, true)}</td>
                    </tr>
                  ))}
            </tbody>
          </table>
        </div>
        <div className="table-footer">Mostrando {data.logs.length} de {data.total} eventos</div>
      </section>
    </div>
  );
}
