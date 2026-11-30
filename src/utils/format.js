import { SEVERITY_LABELS, VULN_STATUS_LABELS, ASSET_STATUS_LABELS, CRITICALITY_LABELS, ROLE_LABELS, USER_STATUS_LABELS, PROVIDER_STATUS_LABELS } from '../../shared/constants.js';

export function initials(name = '') {
  return name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0].toUpperCase()).join('') || 'US';
}

export function formatDate(value, withTime = false) {
  if (!value) return '—';
  const date = new Date(String(value).replace(' ', 'T'));
  if (Number.isNaN(date.getTime())) return String(value);
  const formatted = new Intl.DateTimeFormat('es-ES', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
  }).format(date);
  return formatted;
}

export function formatNumber(value) {
  return new Intl.NumberFormat('es-ES').format(value ?? 0);
}

export const labels = {
  severity: SEVERITY_LABELS,
  vulnerabilityStatus: VULN_STATUS_LABELS,
  assetStatus: ASSET_STATUS_LABELS,
  criticality: CRITICALITY_LABELS,
  providerStatus: PROVIDER_STATUS_LABELS,
  role: ROLE_LABELS,
  userStatus: USER_STATUS_LABELS,
};

export function severityClass(severity) {
  return String(severity ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

export function errorMessages(error) {
  const payload = error?.payload ?? {};
  if (Array.isArray(payload.errors)) return payload.errors;
  if (payload.detail) return [payload.detail];
  return [error?.message ?? 'Ha ocurrido un error inesperado.'];
}

export function todayISO() {
  return new Date().toISOString().slice(0, 10);
}
