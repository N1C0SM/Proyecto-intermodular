import { ChevronLeft, ChevronRight, Inbox, X } from 'lucide-react';
import { labels, severityClass } from '../utils/format.js';

export function PageHeader({ title, subtitle, breadcrumb, actions }) {
  return (
    <header className="page-header">
      <div>
        {breadcrumb && <div className="breadcrumb">{breadcrumb}</div>}
        <h1>{title}</h1>
        {subtitle && <p>{subtitle}</p>}
      </div>
      {actions && <div className="page-header__actions">{actions}</div>}
    </header>
  );
}

export function StatCard({ label, value, icon: Icon, tone = 'purple', hint }) {
  return (
    <div className={`stat-card stat-card--${tone}`}>
      <div className="stat-card__icon">{Icon && <Icon size={20} />}</div>
      <div>
        <span className="stat-card__label">{label}</span>
        <strong className="stat-card__value">{value}</strong>
        {hint && <span className="stat-card__hint">{hint}</span>}
      </div>
    </div>
  );
}

export function Badge({ children, tone = 'neutral', dot = false }) {
  return <span className={`badge badge--${tone}`}>{dot && <i className="badge__dot" />}{children}</span>;
}

export function SeverityBadge({ severity }) {
  return <Badge tone={severityClass(severity)} dot>{labels.severity[severity] ?? severity ?? '—'}</Badge>;
}

export function StatusBadge({ status, kind = 'vulnerabilityStatus' }) {
  const toneMap = {
    ABIERTA: 'red', PENDIENTE_DE_REMEDIACION: 'amber', RESUELTA: 'green', CERRADA: 'slate',
    ACTIVO: 'green', ACTIVE: 'green', INACTIVO: 'slate', INACTIVE: 'slate', PENDIENTE: 'amber',
  };
  return <Badge tone={toneMap[status] ?? 'neutral'} dot>{labels[kind]?.[status] ?? status ?? '—'}</Badge>;
}

export function CriticalityBadge({ criticality }) {
  const toneMap = { LOW: 'slate', MEDIUM: 'amber', HIGH: 'orange', CRITICAL: 'red' };
  return <Badge tone={toneMap[criticality] ?? 'neutral'} dot>{labels.criticality[criticality] ?? criticality}</Badge>;
}

export function RoleBadge({ role }) {
  const toneMap = { ADMIN: 'purple', ANALYST: 'blue', VIEWER: 'green' };
  return <Badge tone={toneMap[role] ?? 'neutral'}>{labels.role[role] ?? role}</Badge>;
}

export function Alert({ type = 'info', title, children }) {
  return (
    <div className={`alert alert--${type}`} role="alert">
      <div>
        {title && <strong>{title}</strong>}
        {children && <div className="alert__body">{children}</div>}
      </div>
    </div>
  );
}

export function EmptyState({ message = 'No hay resultados para los filtros seleccionados.' }) {
  return (
    <div className="empty-state">
      <Inbox size={30} />
      <p>{message}</p>
    </div>
  );
}

export function Pagination({ page, pageCount, pageSize, onPage, onPageSize, total, pageSizeOptions = [8, 10, 20] }) {
  if (!pageCount) return null;
  return (
    <div className="pagination">
      <span>
        Página <strong>{page}</strong> de {pageCount} · {total} registros
      </span>
      <div className="pagination__controls">
        <label>
          Por página
          <select value={pageSize} onChange={(event) => onPageSize(Number(event.target.value))}>
            {pageSizeOptions.map((size) => <option key={size} value={size}>{size}</option>)}
          </select>
        </label>
        <button className="btn btn--icon" disabled={page <= 1} onClick={() => onPage(page - 1)} aria-label="Página anterior"><ChevronLeft size={18} /></button>
        <button className="btn btn--icon" disabled={page >= pageCount} onClick={() => onPage(page + 1)} aria-label="Página siguiente"><ChevronRight size={18} /></button>
      </div>
    </div>
  );
}

export function Modal({ open, title, subtitle, onClose, children, footer, size = '' }) {
  if (!open) return null;
  return (
    <div className="modal-overlay" onMouseDown={(event) => event.target === event.currentTarget && onClose()}>
      <div className={`modal ${size}`} role="dialog" aria-modal="true" aria-label={title}>
        <div className="modal__header">
          <div>
            <h2>{title}</h2>
            {subtitle && <p>{subtitle}</p>}
          </div>
          <button className="btn btn--icon" onClick={onClose} aria-label="Cerrar"><X size={18} /></button>
        </div>
        <div className="modal__body">{children}</div>
        {footer && <div className="modal__footer">{footer}</div>}
      </div>
    </div>
  );
}

export function Field({ label, hint, error, required, children }) {
  return (
    <label className="field">
      <span className="field__label">{label}{required && <em>*</em>}</span>
      {children}
      {hint && !error && <small className="field__hint">{hint}</small>}
      {error && <small className="field__error">{error}</small>}
    </label>
  );
}
