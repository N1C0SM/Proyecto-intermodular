import { useEffect, useState } from 'react';
import { Navigate, useNavigate } from 'react-router-dom';
import {
  ShieldCheck, ShieldAlert, ClipboardCheck, Building2, ArrowRight,
  LockKeyhole, Mail, UserRound, Eye, EyeOff,
} from 'lucide-react';
import { useAuth } from '../context/AuthContext.jsx';
import { Alert, RoleBadge } from '../components/ui.jsx';
import { ROLES, ROLE_LABELS } from '../../shared/constants.js';

const DEMO = {
  ADMIN: { name: 'Nicolás San Marcos', email: 'admin@vulnfollowup.com', password: 'admin123', avatar: 'NS', description: 'Control total de la plataforma', color: 'purple' },
  ANALYST: { name: 'Carlos Rodríguez', email: 'analista@vulnfollowup.com', password: 'analista123', avatar: 'CR', description: 'Gestión técnica y remediación', color: 'blue' },
  VIEWER: { name: 'Elena Torres', email: 'viewer@vulnfollowup.com', password: 'viewer123', avatar: 'ET', description: 'Solo lectura y consulta de evidencias', color: 'green' },
};

export default function Login() {
  const { login, user } = useAuth();
  const navigate = useNavigate();
  const [role, setRole] = useState('ADMIN');
  const [email, setEmail] = useState(DEMO.ADMIN.email);
  const [password, setPassword] = useState(DEMO.ADMIN.password);
  const [showPassword, setShowPassword] = useState(false);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (user) navigate('/dashboard', { replace: true });
  }, [user, navigate]);

  if (user) return <Navigate to="/dashboard" replace />;

  const chooseRole = (selected) => {
    setRole(selected);
    setEmail(DEMO[selected].email);
    setPassword(DEMO[selected].password);
    setError('');
  };

  const submit = async (event) => {
    event.preventDefault();
    setBusy(true);
    setError('');
    try {
      await login({ role, email, password });
      navigate('/dashboard', { replace: true });
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  };

  const quickLogin = async (selected) => {
    setBusy(true);
    setError('');
    try {
      await login({ email: DEMO[selected].email, password: DEMO[selected].password });
      navigate('/dashboard', { replace: true });
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="login-page">
      <div className="login-shell">
        <aside className="login-aside">
          <div className="login-aside__brand">
            <div className="brand-mark brand-mark--lg"><ShieldCheck size={30} /></div>
            <strong>VulnFollowUp</strong>
          </div>
          <div className="login-aside__copy">
            <span className="login-aside__eyebrow">Gestión de riesgos · DORA</span>
            <h1>Ten bajo control cada vulnerabilidad</h1>
            <p>Inventario de activos, priorización CVSS y seguimiento de la remediación con evidencias y trazabilidad.</p>
          </div>
          <ul className="login-features">
            <li><ShieldAlert size={17} /> Priorización automática por severidad CVSS</li>
            <li><ClipboardCheck size={17} /> Remediación con evidencias y comentarios</li>
            <li><Building2 size={17} /> Proveedores TIC y registro de auditoría</li>
          </ul>
          <p className="login-aside__foot">Entorno de demostración · Datos sintéticos</p>
        </aside>

        <section className="login-panel">
          <div className="login-panel__head">
            <div className="login-panel__mobile-brand"><div className="brand-mark"><ShieldCheck size={20} /></div><strong>VulnFollowUp</strong></div>
            <h2>Iniciar sesión</h2>
            <p>Entra al instante con un perfil o introduce tus credenciales.</p>
          </div>

          {error && <Alert type="error" title="No se pudo iniciar sesión">{error}</Alert>}

          <section className="login-section">
            <h3>Acceso rápido por rol</h3>
            <div className="role-grid">
              {ROLES.map((item) => (
                <button
                  key={item}
                  className={`role-card role-card--${DEMO[item].color}`}
                  onClick={() => quickLogin(item)}
                  disabled={busy}
                  title={`${DEMO[item].name} · ${DEMO[item].description}`}
                >
                  <span className={`avatar avatar--large avatar--${DEMO[item].color}`}>{DEMO[item].avatar}</span>
                  <strong>{DEMO[item].name.split(' ')[0]}</strong>
                  <RoleBadge role={item} />
                </button>
              ))}
            </div>
          </section>

          <div className="login-separator"><span>o introduce tus credenciales</span></div>

          <form className="login-form" onSubmit={submit}>
            <label className="field">
              <span className="field__label">Correo electrónico</span>
              <div className="input-with-icon">
                <Mail size={17} />
                <input type="email" value={email} onChange={(event) => setEmail(event.target.value)} autoComplete="username" required />
              </div>
            </label>
            <label className="field">
              <span className="field__label">Contraseña</span>
              <div className="input-with-icon">
                <LockKeyhole size={17} />
                <input type={showPassword ? 'text' : 'password'} value={password} onChange={(event) => setPassword(event.target.value)} autoComplete="current-password" required />
                <button type="button" className="input-with-icon__action" onClick={() => setShowPassword((v) => !v)} aria-label={showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}>
                  {showPassword ? <EyeOff size={17} /> : <Eye size={17} />}
                </button>
              </div>
            </label>
            <div className="login-profile-row">
              <label htmlFor="login-role">Perfil de ejemplo</label>
              <select id="login-role" value={role} onChange={(event) => chooseRole(event.target.value)} aria-label="Perfil de ejemplo">
                {ROLES.map((item) => <option key={item} value={item}>{ROLE_LABELS[item]}</option>)}
              </select>
            </div>
            <button className="btn btn--primary btn--block" type="submit" disabled={busy}>
              {busy ? 'Entrando…' : 'Entrar en la plataforma'} <ArrowRight size={18} />
            </button>
          </form>

          <p className="login-note">Datos sintéticos de demostración. No se escanean sistemas reales.</p>
        </section>
      </div>
    </div>
  );
}
