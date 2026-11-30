import { NavLink, useNavigate } from 'react-router-dom';
import {
  LayoutDashboard, ShieldAlert, Boxes, Building2, FileInput, Users, ScrollText,
  Settings, LogOut, ShieldCheck, ChevronRight, Menu, X,
} from 'lucide-react';
import { useState } from 'react';
import { useAuth } from '../context/AuthContext.jsx';
import { ROLE_LABELS } from '../../shared/constants.js';
import { initials } from '../utils/format.js';

const NAV = [
  { to: '/dashboard', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/vulnerabilidades', label: 'Vulnerabilidades', icon: ShieldAlert },
  { to: '/activos', label: 'Activos', icon: Boxes },
  { to: '/proveedores', label: 'Proveedores TIC', icon: Building2 },
  { to: '/importar', label: 'Importar datos', icon: FileInput, divider: true, roles: ['ADMIN', 'ANALYST'] },
  { to: '/usuarios', label: 'Usuarios', icon: Users, admin: true },
  { to: '/auditoria', label: 'Auditoría', icon: ScrollText },
  { to: '/configuracion', label: 'Configuración', icon: Settings, admin: true },
];

export default function Sidebar() {
  const { user, logout, hasRole } = useAuth();
  const [open, setOpen] = useState(false);
  const navigate = useNavigate();

  const handleLogout = async () => {
    await logout();
    navigate('/login', { replace: true });
  };

  return (
    <>
      <button className="sidebar-toggle" onClick={() => setOpen(true)} aria-label="Abrir menú">
        <Menu size={20} />
      </button>
      {open && <button className="sidebar-backdrop" onClick={() => setOpen(false)} aria-label="Cerrar menú" />}
      <aside className={`sidebar ${open ? 'sidebar--open' : ''}`}>
        <div className="sidebar__brand">
          <div className="brand-mark"><ShieldCheck size={24} /></div>
          <div>
            <strong>VulnFollowUp</strong>
            <span>Gestión de vulnerabilidades</span>
          </div>
          <button className="sidebar__close" onClick={() => setOpen(false)} aria-label="Cerrar menú"><X size={18} /></button>
        </div>

        <nav className="sidebar__nav" aria-label="Navegación principal">
          {NAV.filter((item) => (!item.admin || hasRole('ADMIN')) && (!item.roles || hasRole(...item.roles))).map((item) => {
            const Icon = item.icon;
            return (
              <div key={item.to}>
                {item.divider && <div className="sidebar__divider" />}
                <NavLink
                  to={item.to}
                  className={({ isActive }) => `nav-link ${isActive ? 'nav-link--active' : ''}`}
                  onClick={() => setOpen(false)}
                >
                  <Icon size={19} />
                  <span>{item.label}</span>
                  <ChevronRight size={15} className="nav-link__arrow" />
                </NavLink>
              </div>
            );
          })}
        </nav>

        <div className="sidebar__footer">
          <div className="sidebar__user">
            <span className={`avatar avatar--${user?.color ?? 'purple'}`}>{initials(user?.name ?? '')}</span>
            <div className="sidebar__user-info">
              <strong>{user?.name}</strong>
              <span>{ROLE_LABELS[user?.role] ?? user?.role}</span>
            </div>
          </div>
          <button className="sidebar__logout" onClick={handleLogout} title="Cerrar sesión">
            <LogOut size={18} />
          </button>
        </div>
      </aside>
    </>
  );
}
