import { useEffect, useState } from 'react';
import { Settings as SettingsIcon, Clock, Database, RotateCcw, Save, RefreshCw } from 'lucide-react';
import { api } from '../api/client.js';
import { useToast } from '../context/ToastContext.jsx';
import { PageHeader, Field, Alert } from '../components/ui.jsx';
import { DATE_FORMATS, PAGE_SIZES } from '../../shared/constants.js';
import { errorMessages } from '../utils/format.js';

const FALLBACK_TIMEZONES = ['Europe/Madrid', 'UTC', 'America/Mexico_City', 'America/Bogota', 'America/Argentina/Buenos_Aires'];

function timezones() {
  try {
    return Intl.supportedValuesOf('timeZone').filter((tz) => tz.includes('/') || tz === 'UTC');
  } catch {
    return FALLBACK_TIMEZONES;
  }
}

function currentTime(timezone) {
  try {
    return new Intl.DateTimeFormat('es-ES', { timeZone: timezone, dateStyle: 'full', timeStyle: 'medium' }).format(new Date());
  } catch {
    return '—';
  }
}

export default function Settings() {
  const { showToast } = useToast();
  const [settings, setSettings] = useState(null);
  const [form, setForm] = useState(null);
  const [errors, setErrors] = useState([]);
  const [saving, setSaving] = useState(false);
  const [loading, setLoading] = useState(true);

  const load = () => {
    setLoading(true);
    api('/settings')
      .then((data) => { setSettings(data); setForm({ ...data }); })
      .catch((err) => setErrors(errorMessages(err)))
      .finally(() => setLoading(false));
  };

  useEffect(load, []);

  const save = async (event) => {
    event.preventDefault();
    setSaving(true);
    setErrors([]);
    try {
      const updated = await api('/settings', { method: 'PUT', body: form });
      setSettings(updated);
      setForm({ ...updated });
      showToast('Preferencias guardadas correctamente.');
    } catch (err) {
      setErrors(errorMessages(err));
    } finally {
      setSaving(false);
    }
  };

  const resetDemo = async () => {
    if (!window.confirm('¿Restablecer todos los datos a la carga inicial? Se perderán los cambios realizados.')) return;
    try {
      await api('/demo/reset', { method: 'POST' });
      showToast('Datos de demostración restablecidos.');
      window.location.reload();
    } catch (err) {
      showToast(err.message, 'error');
    }
  };

  if (loading) return <div className="loading-block">Cargando configuración…</div>;
  if (!form) return <Alert type="error" title="No se pudo cargar la configuración">{errors.join(' ')} <button className="btn btn--ghost" onClick={load}>Reintentar</button></Alert>;

  return (
    <div className="page">
      <PageHeader breadcrumb="Gestión / Configuración" title="Configuración" subtitle="Preferencias de la organización, formato regional y datos" />
      {errors.length > 0 && <Alert type="error" title="Revisa los datos">{errors.map((e, i) => <p key={i}>{e}</p>)}</Alert>}

      <div className="settings-layout">
        <nav className="settings-nav" aria-label="Secciones de configuración">
          <a href="#general"><SettingsIcon size={16} /> General</a>
          <a href="#regional"><Clock size={16} /> Regional</a>
          <a href="#datos"><Database size={16} /> Datos</a>
        </nav>

        <form onSubmit={save} className="settings-form">
          <section className="panel" id="general">
            <div className="panel__header"><div><h2>General</h2><p>Identidad de la organización en los informes</p></div></div>
            <div className="panel__body form-grid">
              <div className="field--full"><Field label="Nombre de la organización" required><input value={form.organization_name} onChange={(e) => setForm({ ...form, organization_name: e.target.value })} /></Field></div>
            </div>
          </section>

          <section className="panel" id="regional">
            <div className="panel__header"><div><h2>Preferencias regionales</h2><p>Zona horaria y formato de presentación</p></div></div>
            <div className="panel__body form-grid">
              <Field label="Zona horaria"><select value={form.timezone} onChange={(e) => setForm({ ...form, timezone: e.target.value })}>{timezones().map((tz) => <option key={tz}>{tz}</option>)}</select></Field>
              <Field label="Formato de fecha"><select value={form.date_format} onChange={(e) => setForm({ ...form, date_format: e.target.value })}>{DATE_FORMATS.map((f) => <option key={f} value={f}>{f}</option>)}</select></Field>
              <Field label="Registros por página"><select value={form.items_per_page} onChange={(e) => setForm({ ...form, items_per_page: Number(e.target.value) })}>{PAGE_SIZES.map((n) => <option key={n} value={n}>{n}</option>)}</select></Field>
              <div className="readonly-field readonly-field--boxed"><Clock size={17} /><span>Hora actual: <strong>{currentTime(form.timezone)}</strong></span></div>
            </div>
          </section>

          <section className="panel" id="datos">
            <div className="panel__header"><div><h2>Datos de demostración</h2><p>Restaura la carga inicial de activos, usuarios y vulnerabilidades</p></div></div>
            <div className="panel__body">
              <p className="muted">El dataset incluye 8 activos, 8 usuarios, 5 proveedores y 24 vulnerabilidades sintéticas. También puedes importar tus propios datos desde <a href="/importar">Importar datos</a>.</p>
              <button type="button" className="btn btn--ghost" onClick={resetDemo}><RotateCcw size={16} /> Restablecer datos iniciales</button>
            </div>
          </section>

          <div className="settings-footer">
            <span className="muted small">VulnFollowUp 1.0 · Última actualización: {settings.updated_at}</span>
            <button className="btn btn--primary" type="submit" disabled={saving}>{saving ? 'Guardando…' : <><Save size={16} /> Guardar cambios</>}</button>
          </div>
        </form>
      </div>
    </div>
  );
}
