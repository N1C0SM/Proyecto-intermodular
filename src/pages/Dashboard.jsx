import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Bar, BarChart, Cell, Pie, PieChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { ShieldAlert, Flame, Boxes, Building2, ArrowRight, RefreshCw } from 'lucide-react';
import { api } from '../api/client.js';
import { PageHeader, StatCard, SeverityBadge, StatusBadge, Alert } from '../components/ui.jsx';
import { formatDate, formatNumber, severityClass } from '../utils/format.js';
import { SEVERITY_LABELS, VULN_STATUS_LABELS } from '../../shared/constants.js';

const COLORS = {
  CRITICA: '#ef4444', ALTA: '#fb923c', MEDIA: '#facc15', BAJA: '#55cf7b', NINGUNA: '#cbd2df',
};
const ASSET_COLORS = ['#5015e8', '#4788ed', '#55cf7b', '#fb923c', '#facc15', '#c084fc'];

export default function Dashboard() {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');

  const load = () => {
    setError('');
    api('/dashboard')
      .then(setData)
      .catch((err) => setError(err.message));
  };

  useEffect(load, []);

  if (error && !data) return <Alert type="error" title="No se pudo cargar el dashboard">{error} <button className="btn btn--ghost" onClick={load}><RefreshCw size={15} /> Reintentar</button></Alert>;
  if (!data) return <div className="loading-block">Cargando datos…</div>;

  const severityData = data.bySeverity.map((item) => ({
    ...item,
    name: SEVERITY_LABELS[item.name] ?? item.name,
    color: COLORS[item.name] ?? '#94a3b8',
  }));
  const statusData = data.byStatus.map((item) => ({ ...item, name: VULN_STATUS_LABELS[item.name] ?? item.name }));

  return (
    <div className="page">
      <PageHeader
        breadcrumb="Inicio / Dashboard"
        title="Dashboard"
        subtitle="Visión general del riesgo y del estado de la remediación"
        actions={<span className="data-source"><span className="data-source__dot" /> Datos en tiempo real · SQLite</span>}
      />

      {error && <Alert type="error" title="No se pudieron actualizar los datos">{error}</Alert>}

      <div className="stats-grid stats-grid--4">
        <StatCard label="Vulnerabilidades" value={formatNumber(data.totals.vulnerabilities)} icon={ShieldAlert} tone="purple" />
        <StatCard label="Críticas" value={formatNumber(data.totals.critical)} icon={Flame} tone="red" hint="Actuación inmediata" />
        <StatCard label="Activos" value={formatNumber(data.totals.assets)} icon={Boxes} tone="blue" />
        <StatCard label="Proveedores TIC" value={formatNumber(data.totals.providers)} icon={Building2} tone="green" hint={`${data.providerSummary.overdue} revisiones vencidas`} />
      </div>

      <div className="charts-grid">
        <section className="panel">
          <div className="panel__header">
            <div><h2>Vulnerabilidades por severidad</h2><p>Distribución según CVSS Base</p></div>
          </div>
          <div className="panel__body chart-donut">
            {severityData.length ? (
              <>
                <div className="donut-wrap">
                  <ResponsiveContainer width="100%" height={230}>
                    <PieChart>
                      <Pie data={severityData} dataKey="value" nameKey="name" innerRadius={62} outerRadius={94} paddingAngle={3} stroke="none">
                        {severityData.map((entry) => <Cell key={entry.name} fill={entry.color} />)}
                      </Pie>
                      <Tooltip formatter={(value, name) => [value, name]} />
                    </PieChart>
                  </ResponsiveContainer>
                  <div className="donut-center">
                    <strong>{data.totals.vulnerabilities}</strong>
                    <span>vulnerabilidades</span>
                  </div>
                </div>
                <ul className="chart-legend">
                  {severityData.map((entry) => (
                    <li key={entry.name}>
                      <i style={{ background: entry.color }} />
                      <span>{entry.name}</span>
                      <strong>{entry.value}</strong>
                    </li>
                  ))}
                </ul>
              </>
            ) : <p className="muted">Sin vulnerabilidades registradas.</p>}
          </div>
        </section>

        <section className="panel">
          <div className="panel__header">
            <div><h2>Estado de remediación</h2><p>Ciclo de vida de las vulnerabilidades</p></div>
          </div>
          <div className="panel__body">
            {statusData.length ? (
              <ResponsiveContainer width="100%" height={230}>
                <BarChart data={statusData} layout="vertical" margin={{ left: 8, right: 24 }}>
                  <XAxis type="number" allowDecimals={false} hide />
                  <YAxis type="category" dataKey="name" width={150} tick={{ fontSize: 12 }} axisLine={false} tickLine={false} />
                  <Tooltip />
                  <Bar dataKey="value" name="Vulnerabilidades" radius={[0, 6, 6, 0]}>
                    {statusData.map((entry) => <Cell key={entry.name} fill={COLORS[severityClass(entry.name)] ?? '#5015e8'} />)}
                  </Bar>
                </BarChart>
              </ResponsiveContainer>
            ) : <p className="muted">Sin datos de estado.</p>}
          </div>
        </section>
      </div>

      <div className="charts-grid charts-grid--bottom">
        <section className="panel">
          <div className="panel__header">
            <div><h2>Vulnerabilidades recientes</h2><p>Últimos registros publicados</p></div>
            <Link className="panel__link" to="/vulnerabilidades">Ver todas <ArrowRight size={15} /></Link>
          </div>
          <div className="table-scroll">
            <table className="table">
              <thead><tr><th>Identificador</th><th>Título</th><th>Severidad</th><th>CVSS</th></tr></thead>
              <tbody>
                {data.recentVulnerabilities.map((v) => (
                  <tr key={v.id}>
                    <td><strong>{v.identifier}</strong></td>
                    <td className="table__truncate" title={v.title}>{v.title}</td>
                    <td><SeverityBadge severity={v.severity} /></td>
                    <td><strong>{v.score.toFixed(1)}</strong></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>

        <section className="panel">
          <div className="panel__header">
            <div><h2>Activos recientes</h2><p>Últimos activos registrados</p></div>
            <Link className="panel__link" to="/activos">Ver todos <ArrowRight size={15} /></Link>
          </div>
          <div className="table-scroll">
            <table className="table">
              <thead><tr><th>Activo</th><th>Tipo</th><th>Estado</th></tr></thead>
              <tbody>
                {data.recentAssets.map((a) => (
                  <tr key={a.id}>
                    <td><strong>{a.name}</strong></td>
                    <td>{a.type}</td>
                    <td><StatusBadge status={a.status} kind="assetStatus" /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      </div>

      <section className="panel">
        <div className="panel__header"><div><h2>Activos por tipo</h2><p>Superficie de riesgo conocida</p></div></div>
        <div className="panel__body">
          <div className="mini-bars">
            {data.byAssetType.map((item, index) => (
              <div key={item.name} className="mini-bar">
                <span>{item.name}</span>
                <div className="mini-bar__track"><div style={{ width: `${(item.value / Math.max(...data.byAssetType.map((a) => a.value))) * 100}%`, background: ASSET_COLORS[index % ASSET_COLORS.length] }} /></div>
                <strong>{item.value}</strong>
              </div>
            ))}
          </div>
        </div>
      </section>

      <p className="page-footnote">Última actualización de la sesión: {formatDate(new Date().toISOString(), true)}</p>
    </div>
  );
}
